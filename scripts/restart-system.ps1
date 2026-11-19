# FILE MAP — where this file lives and which classes it connects to
# Location : scripts/restart-system.ps1
# Type: script outside the website (run in a terminal, not in the browser).
# The web app lives in app/ and routes/. Camera and RFID hardware live in hardware/.
#Requires -Version 5.1
<#
.SYNOPSIS
  Restart ISCVMS: stop known stack ports, then start the web (+ optional AI) stack.

.EXAMPLE
  powershell -ExecutionPolicy Bypass -File .\scripts\restart-system.ps1

.EXAMPLE
  powershell -ExecutionPolicy Bypass -File .\scripts\restart-system.ps1 -SkipAi
#>
param(
    [switch]$SkipAi,
    [switch]$SeparateWindows
)

$ErrorActionPreference = 'Stop'
$Root = Split-Path -Parent $PSScriptRoot

Write-Host 'Restarting ISCVMS...' -ForegroundColor Cyan
& powershell -NoProfile -ExecutionPolicy Bypass -File (Join-Path $PSScriptRoot 'stop-system.ps1') @(
    $(if ($SkipAi) { '-SkipAi' } else { $null })
) | Out-Host

Start-Sleep -Seconds 2

$startArgs = @()
if ($SkipAi) { $startArgs += '-SkipAi' }
if ($SeparateWindows) { $startArgs += '-SeparateWindows' }

& powershell -NoProfile -ExecutionPolicy Bypass -File (Join-Path $PSScriptRoot 'start-system.ps1') @startArgs
