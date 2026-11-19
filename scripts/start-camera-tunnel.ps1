# FILE MAP — where this file lives and which classes it connects to
# Location : scripts/start-camera-tunnel.ps1
# Type: script outside the website (run in a terminal, not in the browser).
# The web app lives in app/ and routes/. Camera and RFID hardware live in hardware/.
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

if (-not (Test-Path -LiteralPath $Key)) {
    Write-Host "SSH key not found: $Key" -ForegroundColor Red
    exit 1
}

$LocalPort = Read-EnvValue "AI_STREAM_PORT" "8091"
$sshArgs = @(
    "-i", $Key,
    "-o", "BatchMode=yes",
    "-o", "ConnectTimeout=12",
    $Vps
)

$probe = @'
python3 - <<'PY'
import socket
import subprocess

def listener_has_client() -> bool:
    try:
        rows = subprocess.check_output(["ss", "-tnp"], text=True, errors="replace")
        listen = subprocess.check_output(["ss", "-ltnp"], text=True, errors="replace")
    except (OSError, subprocess.CalledProcessError):
        return True
    pid = ""
    for row in listen.splitlines():
        if ":18090" in row and "pid=" in row:
            pid = row.split("pid=", 1)[1].split(",", 1)[0]
            break
    if not pid:
        return False
    for row in rows.splitlines():
        if f"pid={pid}," in row and ":22" in row and row.startswith("ESTAB"):
            return True
    return False

try:
    sock = socket.create_connection(("127.0.0.1", 18090), timeout=2)
except OSError:
    print("closed")
    raise SystemExit
sock.settimeout(2)
try:
    sock.sendall(b"GET /health HTTP/1.0\r\nHost: 127.0.0.1\r\n\r\n")
    data = b""
    while b"\r\n" not in data and len(data) < 200:
        chunk = sock.recv(64)
        if not chunk:
            break
        data += chunk
except OSError:
    data = b""
finally:
    sock.close()
line = data.split(b"\r\n", 1)[0]
if line.startswith(b"HTTP/") and b" 200" in line:
    print("up")
elif listener_has_client():
    print("busy")
else:
    print("stale")
PY
'@

$state = (& ssh @sshArgs $probe 2>&1 | Out-String).Trim()
if ($state -eq "up" -or $state -eq "busy") {
    Write-Host "The camera tunnel is already running. Leave the existing window open." -ForegroundColor Green
    exit 0
}

if ($state -eq "stale") {
    Write-Host "Port 18090 is held by a tunnel that is not sending video. Releasing it." -ForegroundColor Yellow
    $release = @'
pid=$(ss -ltnp "sport = :18090" | sed -n "s/.*pid=\([0-9]*\).*/\1/p" | head -n 1)
if [ -n "$pid" ]; then kill "$pid"; sleep 1; fi
'@
    & ssh @sshArgs $release
    if ($LASTEXITCODE -ne 0) {
        Write-Host "Could not release port 18090 on the server." -ForegroundColor Red
        exit 1
    }
} elseif ($state -ne "closed") {
    Write-Host "Could not check the tunnel on the server." -ForegroundColor Red
    Write-Host $state
    exit 1
}

Write-Host "Camera tunnel is running to local port $LocalPort. Leave this window open." -ForegroundColor Cyan
$ErrorActionPreference = "Continue"
& ssh -i $Key -N -o ServerAliveInterval=15 -o ServerAliveCountMax=3 -o ExitOnForwardFailure=yes -R "127.0.0.1:18090:127.0.0.1:${LocalPort}" $Vps
Write-Host "Camera tunnel stopped (exit $LASTEXITCODE)." -ForegroundColor Yellow
exit $LASTEXITCODE
