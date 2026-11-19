# FILE MAP — where this file lives and which classes it connects to
# Location : scripts/start-camera-uplink.ps1
# Type: script outside the website (run in a terminal, not in the browser).
# The web app lives in app/ and routes/. Camera and RFID hardware live in hardware/.
#Requires -Version 5.1
<#
.SYNOPSIS
  CCTV backup uplink to iscvms.com (when SSH reverse tunnel is down).

.DESCRIPTION
  Runs hardware/ai_parking/camera_uplink.py in a restart loop.
  Prefers SSH tunnel when it is up; only HTTPS-pushes MJPEG while tunnel=false.

  Prerequisites:
    - AI parking service listening on AI_STREAM_PORT (see .env, usually 8091)
    - AI_PARKING_API_TOKEN matches the VPS
    - Leave this window open during demos if you are not using SSH -R

  Debug:
    curl http://127.0.0.1:8091/health
    curl https://iscvms.com/cctv/stream.mjpg
    Watch this window for "Tunnel is down" / "Uplink paused"
#>
$ErrorActionPreference = "Stop"
$Root = Split-Path -Parent $PSScriptRoot
$AiDir = Join-Path $Root "hardware\ai_parking"
$candidates = @(
    (Join-Path $AiDir ".venv\Scripts\python.exe"),
    (Join-Path $Root ".venv\Scripts\python.exe"),
    "C:\Python312\python.exe",
    "C:\Python311\python.exe"
)
$PythonExe = $null
foreach ($c in $candidates) {
    if (Test-Path -LiteralPath $c) { $PythonExe = $c; break }
}
if (-not $PythonExe) {
    $cmd = Get-Command python -ErrorAction SilentlyContinue
    if ($cmd -and $cmd.Source -notlike "*\WindowsApps\*") { $PythonExe = $cmd.Source }
}
if (-not $PythonExe) {
    Write-Host "Python not found. Camera uplink did not start." -ForegroundColor Red
    exit 1
}
Set-Location $AiDir
$ErrorActionPreference = "Continue"
Write-Host "Camera uplink is running. Leave this window open." -ForegroundColor Cyan
while ($true) {
    & $PythonExe -u (Join-Path $AiDir "camera_uplink.py")
    Write-Host "Camera uplink stopped (exit $LASTEXITCODE). Restarting in 5 seconds..." -ForegroundColor Yellow
    Start-Sleep -Seconds 5
}
