# FILE MAP — where this file lives and which classes it connects to
# Location : scripts/calibrate-cam1.ps1
# Type: script outside the website (run in a terminal, not in the browser).
# The web app lives in app/ and routes/. Camera and RFID hardware live in hardware/.
﻿# Calibrate CAM-1 (Duran Front 1) parking slots on the LIVE YOLO main RTSP frame.
# Draw EACH bay (D1-1 .. D1-5) along the painted lines — not one big row.
#
#   powershell -ExecutionPolicy Bypass -File .\scripts\calibrate-cam1.ps1
#   powershell -ExecutionPolicy Bypass -File .\scripts\calibrate-cam1.ps1 -Fresh

param(
    [switch]$Fresh
)

$Root = Split-Path -Parent $PSScriptRoot
$AiDir = Join-Path $Root "hardware\ai_parking"
Set-Location $AiDir

$pyArgs = @(
    "calibrate_zones.py",
    "--zones", "zones_duran1.json",
    "--live",
    "--camera", "1",
    "--slots", "5"
)
if ($Fresh) { $pyArgs += "--fresh" }

$env:PYTHONUNBUFFERED = "1"
Write-Host "CAM-1 live calibration - click corners for each Duran Front 1 bay (D1-1..D1-5)." -ForegroundColor Cyan
Write-Host "Keys: click=add  U=undo  C=commit  N/P=next/prev  F=refresh  S=save  Q=quit" -ForegroundColor DarkGray
python @pyArgs
