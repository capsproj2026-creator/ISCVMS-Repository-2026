# FILE MAP — where this file lives and which classes it connects to
# Location : scripts/select-parking-lot.ps1
# Type: script outside the website (run in a terminal, not in the browser).
# The web app lives in app/ and routes/. Camera and RFID hardware live in hardware/.
# Switch active parking lot for single-camera calibration (see hardware/ai_parking/CALIBRATION_ROLLOUT.md)
param(
    [Parameter(Position = 0)]
    [ValidateSet('acad1', 'duran', 'auditorium', 'list')]
    [string] $Lot = 'list'
)

$ErrorActionPreference = 'Stop'
$root = Split-Path -Parent (Split-Path -Parent $MyInvocation.MyCommand.Path)
Set-Location (Join-Path $root 'hardware\ai_parking')

if ($Lot -eq 'list') {
    python select_lot.py --list
} else {
    python select_lot.py $Lot
}
