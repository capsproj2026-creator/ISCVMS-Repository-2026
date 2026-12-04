#Requires -Version 5.1
<#
.SYNOPSIS
  One command for campus CCTV → iscvms.com (AI + SSH tunnel + HTTPS uplink).

.DESCRIPTION
  Hardened starter that avoids the usual black-tile failures:
    - Always uses AI_STREAM_PORT from .env (never hardcodes 8090)
    - Starts ai_parking_service.py if /health is down
    - Starts SSH -R 18090 → that same local port (start-camera-tunnel.ps1 frees stale VPS 18090)
    - Starts camera_uplink.py as backup when the tunnel is down
    - Stops tunnels that still point at the wrong local port
    - Prints a short verify checklist

  Leave the opened windows open during demos.
  Survive reboot: .\scripts\install-cctv-autostart.ps1  (Scheduled Task at logon)

.EXAMPLE
  powershell -ExecutionPolicy Bypass -File .\scripts\start-cctv.ps1

.EXAMPLE
  .\scripts\start-cctv.ps1 -SkipTunnel
#>
param(
    [switch]$SkipTunnel,
    [switch]$SkipUplink,
    [switch]$SkipAi,
    [int]$HealthWaitSec = 90
)

$ErrorActionPreference = "Stop"
. (Join-Path $PSScriptRoot "iscvms-common.ps1")
$Root = Get-IscvmsRoot
$PsExe = Join-Path $env:SystemRoot "System32\WindowsPowerShell\v1.0\powershell.exe"
$AiPort = Get-IscvmsAiStreamPort
$HealthUrl = "http://127.0.0.1:${AiPort}/health"
$AiScript = Join-Path $PSScriptRoot "start-ai-parking.ps1"
$TunnelScript = Join-Path $PSScriptRoot "start-camera-tunnel.ps1"
$UplinkScript = Join-Path $PSScriptRoot "start-camera-uplink.ps1"

function Write-Step([string]$Message, [string]$Color = "Cyan") {
    Write-Host $Message -ForegroundColor $Color
}

function Test-AiHealthOk {
    $r = Test-HttpOk -Url $HealthUrl -TimeoutSec 3
    return [bool]$r.Ok
}

function Get-CameraTunnelProcesses {
    return @(Get-CimInstance Win32_Process -ErrorAction SilentlyContinue |
        Where-Object {
            $_.Name -eq "ssh.exe" -and
            $_.CommandLine -and
            $_.CommandLine -like "*18090:127.0.0.1:*"
        })
}

function Get-CameraUplinkProcesses {
    return @(Get-CimInstance Win32_Process -ErrorAction SilentlyContinue |
        Where-Object { $_.CommandLine -and $_.CommandLine -like "*camera_uplink.py*" })
}

function Get-AiParkingProcesses {
    return @(Get-CimInstance Win32_Process -ErrorAction SilentlyContinue |
        Where-Object { $_.CommandLine -and $_.CommandLine -like "*ai_parking_service.py*" })
}

function Stop-WrongPortTunnels([int]$ExpectedPort) {
    $needle = "18090:127.0.0.1:$ExpectedPort"
    foreach ($proc in Get-CameraTunnelProcesses) {
        $cmd = [string]$proc.CommandLine
        if ($cmd -notlike "*$needle*") {
            Write-Step "  Stopping wrong-port tunnel PID $($proc.ProcessId) (must target :$ExpectedPort)" "Yellow"
            Stop-Process -Id $proc.ProcessId -Force -ErrorAction SilentlyContinue
        }
    }
}

Write-Host ""
Write-Step "ISCVMS CCTV start"
Write-Host ("  Root: {0}" -f $Root)
Write-Host ("  AI_STREAM_PORT: {0}  (SSH must forward 18090 → this port)" -f $AiPort)
Write-Host ""

# --- 1) AI parking / MJPEG ---
if ($SkipAi) {
    Write-Step "[1/3] AI skipped (-SkipAi)" "DarkGray"
} elseif (Test-AiHealthOk) {
    Write-Step "[1/3] AI already healthy on :$AiPort" "Green"
} else {
    Write-Step "[1/3] Starting AI parking on :$AiPort ..."
    if (-not (Test-Path -LiteralPath $AiScript)) {
        Write-Step "  Missing $AiScript" "Red"
        exit 1
    }
    if (-not (Get-AiParkingProcesses).Count) {
        Start-Process -FilePath $PsExe -ArgumentList @(
            "-NoExit",
            "-ExecutionPolicy", "Bypass",
            "-File", $AiScript,
            "-SkipWebStack"
        ) -WorkingDirectory $Root | Out-Null
        Write-Step "  Opened AI window (start-ai-parking.ps1 -SkipWebStack)" "Green"
    } else {
        Write-Step "  ai_parking_service.py already running; waiting for /health ..." "Yellow"
    }

    $deadline = (Get-Date).AddSeconds([Math]::Max(15, $HealthWaitSec))
    $ok = $false
    while ((Get-Date) -lt $deadline) {
        Start-Sleep -Seconds 3
        if (Test-AiHealthOk) { $ok = $true; break }
        Write-Host "  waiting for $HealthUrl ..." -ForegroundColor DarkGray
    }
    if ($ok) {
        Write-Step "  AI /health OK" "Green"
    } else {
        Write-Step "  AI /health not ready yet. Leave the AI window open; check camera IPs/PoE." "Yellow"
    }
}

# --- 2) SSH reverse tunnel ---
if ($SkipTunnel) {
    Write-Step "[2/3] Tunnel skipped (-SkipTunnel)" "DarkGray"
} else {
    Write-Step "[2/3] Camera SSH tunnel (18090 → 127.0.0.1:$AiPort)"
    Stop-WrongPortTunnels -ExpectedPort $AiPort
    $good = @(Get-CameraTunnelProcesses | Where-Object {
        $_.CommandLine -like "*18090:127.0.0.1:$AiPort*"
    })
    if ($good.Count -gt 0) {
        Write-Step "  Tunnel already running to :$AiPort" "Green"
    } else {
        if (-not (Test-Path -LiteralPath $TunnelScript)) {
            Write-Step "  Missing $TunnelScript" "Red"
        } else {
            Start-Process -FilePath $PsExe -ArgumentList @(
                "-NoExit",
                "-ExecutionPolicy", "Bypass",
                "-File", $TunnelScript
            ) -WorkingDirectory $Root | Out-Null
            Write-Step "  Opened tunnel window (start-camera-tunnel.ps1)" "Green"
            Start-Sleep -Seconds 5
            $good = @(Get-CameraTunnelProcesses | Where-Object {
                $_.CommandLine -like "*18090:127.0.0.1:$AiPort*"
            })
            if ($good.Count -gt 0) {
                Write-Step "  Tunnel process confirmed" "Green"
            } else {
                Write-Step "  Tunnel window opened - if it exits, check SSH key or VPS port 18090" "Yellow"
            }
        }
    }
}

# --- 3) HTTPS uplink backup ---
if ($SkipUplink) {
    Write-Step "[3/3] Uplink skipped (-SkipUplink)" "DarkGray"
} else {
    Write-Step "[3/3] Camera HTTPS uplink (backup when tunnel is down)"
    if ((Get-CameraUplinkProcesses).Count -gt 0) {
        Write-Step "  Uplink already running" "Green"
    } else {
        if (-not (Test-Path -LiteralPath $UplinkScript)) {
            Write-Step "  Missing $UplinkScript" "Red"
        } else {
            Start-Process -FilePath $PsExe -ArgumentList @(
                "-NoExit",
                "-ExecutionPolicy", "Bypass",
                "-File", $UplinkScript
            ) -WorkingDirectory $Root | Out-Null
            Write-Step "  Opened uplink window (start-camera-uplink.ps1)" "Green"
            Start-Sleep -Seconds 2
            if ((Get-CameraUplinkProcesses).Count -gt 0) {
                Write-Step "  Uplink process confirmed" "Green"
            } else {
                Write-Step "  Uplink window opened - confirm AI_PARKING_API_TOKEN matches VPS" "Yellow"
            }
        }
    }
}

Write-Host ""
Write-Step "Verify" "Cyan"
Write-Host "  Local:  curl.exe -s $HealthUrl"
Write-Host "  Public: curl.exe -sL -o NUL -w `"%{http_code}`" https://iscvms.com/cctv/stream.mjpg"
Write-Host "  Page:   https://www.iscvms.com/guard/live-cameras"
Write-Host "  Status: .\scripts\status-system.ps1"
Write-Host ""

try {
    # -L follows www → apex redirects so we don't treat 301 as failure
    $pub = & curl.exe -sL -m 12 -o NUL -w "%{http_code}" "https://iscvms.com/cctv/stream.mjpg" 2>$null
    if ($pub -eq "200") {
        Write-Step "Public /cctv returned HTTP 200" "Green"
    } elseif ($pub) {
        Write-Step "Public /cctv returned HTTP $pub (tunnel/uplink may still be warming up)" "Yellow"
    }
} catch { }

$local = Test-HttpOk -Url $HealthUrl -TimeoutSec 4
if ($local.Ok) {
    try {
        $j = $local.Body | ConvertFrom-Json
        Write-Step ("Local health: any_online={0} cameras={1}" -f $j.any_online, (($j.cameras) -join ",")) "Green"
    } catch {
        Write-Step "Local /health HTTP OK" "Green"
    }
} else {
    Write-Step "Local /health not OK yet - fix AI/cameras before expecting iscvms.com video" "Yellow"
}

Write-Host ""
Write-Step "Done. Keep the AI / tunnel / uplink windows open." "Cyan"
Write-Host "  Autostart at logon: .\scripts\install-cctv-autostart.ps1" -ForegroundColor DarkGray
Write-Host ""
