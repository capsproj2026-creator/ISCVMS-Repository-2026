# FILE MAP - where this file lives and which classes it connects to
# Location : scripts/start-camera-tunnel.ps1
# Type: script outside the website (run in a terminal, not in the browser).
#Requires -Version 5.1
# Opens the SSH tunnel the public site uses for live video.
# A dead SSH session can keep port 18090 on the server, which blocks this command.
# This script frees that port only when that session is already gone.
# Leave this window open. The camera uplink can stay open at the same time.
$ErrorActionPreference = "Stop"
$Root = Split-Path -Parent $PSScriptRoot
$Key = Join-Path $env:USERPROFILE ".ssh\iscvms_vps"
$Vps = "root@187.127.96.201"

function Read-EnvValue([string]$Name, [string]$Default) {
    $envFile = Join-Path $Root ".env"
    if (-not (Test-Path -LiteralPath $envFile)) { return $Default }
    foreach ($line in [System.IO.File]::ReadAllLines($envFile)) {
        if ($line.StartsWith($Name + "=")) {
            $value = $line.Substring($Name.Length + 1).Trim().Trim('"').Trim("'")
            if ($value) { return $value }
        }
    }
    return $Default
}

function Invoke-SshRemote([string]$RemoteCommand) {
    # Do not let ssh stderr become a terminating error under $ErrorActionPreference=Stop.
    $prev = $ErrorActionPreference
    $ErrorActionPreference = "Continue"
    try {
        $out = & ssh -i $Key -o BatchMode=yes -o ConnectTimeout=12 $Vps $RemoteCommand 2>&1
        $code = $LASTEXITCODE
        $text = ($out | ForEach-Object { "$_" }) -join "`n"
        return @{ Code = $code; Text = $text.Trim() }
    } finally {
        $ErrorActionPreference = $prev
    }
}

if (-not (Test-Path -LiteralPath $Key)) {
    Write-Host "SSH key not found: $Key" -ForegroundColor Red
    exit 1
}

$LocalPort = Read-EnvValue "AI_STREAM_PORT" "8091"

# Bash-only probe (no Python heredoc). Avoids Windows CRLF breaking remote stdin scripts.
# Prints: up | busy | stale | closed | error
$probe = @'
set +e
if ! ss -ltn 2>/dev/null | grep -q ":18090"; then
  echo closed
  exit 0
fi
code=$(curl -s -m 2 -o /dev/null -w "%{http_code}" http://127.0.0.1:18090/health 2>/dev/null || true)
if [ "$code" = "200" ]; then
  echo up
  exit 0
fi
# Listener exists but no healthy /health: treat as stale (safe to free) unless
# an ESTAB ssh client still holds it - then busy.
if ss -tn 2>/dev/null | grep -q ":18090"; then
  echo busy
  exit 0
fi
echo stale
'@
$probe = $probe -replace "`r`n", "`n" -replace "`r", "`n"

$probeResult = Invoke-SshRemote -RemoteCommand $probe
$state = ($probeResult.Text -split "`n" | Where-Object { $_ -match '^(up|busy|stale|closed)$' } | Select-Object -Last 1)
if (-not $state) {
    # Fallback: if probe output is messy, try opening the tunnel anyway after a soft free attempt
    Write-Host "Could not parse tunnel probe on the server. Raw output:" -ForegroundColor Yellow
    Write-Host $probeResult.Text
    $state = "closed"
}

if ($state -eq "up" -or $state -eq "busy") {
    Write-Host "The camera tunnel is already running. Leave the existing window open." -ForegroundColor Green
    exit 0
}

if ($state -eq "stale") {
    Write-Host "Port 18090 is held by a tunnel that is not sending video. Releasing it." -ForegroundColor Yellow
    $release = 'pid=$(ss -ltnp 2>/dev/null | sed -n "s/.*:18090 .*pid=\([0-9]*\).*/\1/p" | head -n 1); if [ -n "$pid" ]; then kill "$pid"; sleep 1; fi; echo done'
    $release = $release -replace "`r`n", "`n" -replace "`r", "`n"
    $null = Invoke-SshRemote -RemoteCommand $release
}

Write-Host "Camera tunnel is running to local port $LocalPort. Leave this window open." -ForegroundColor Cyan
$ErrorActionPreference = "Continue"
& ssh -i $Key -N -o ServerAliveInterval=15 -o ServerAliveCountMax=3 -o ExitOnForwardFailure=yes -R "127.0.0.1:18090:127.0.0.1:${LocalPort}" $Vps
Write-Host "Camera tunnel stopped (exit $LASTEXITCODE)." -ForegroundColor Yellow
exit $LASTEXITCODE
