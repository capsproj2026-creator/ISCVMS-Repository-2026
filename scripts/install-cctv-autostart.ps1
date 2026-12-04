#Requires -Version 5.1
<#
.SYNOPSIS
  Install Windows Scheduled Task so CCTV starts at user logon.

.DESCRIPTION
  Registers task "ISCVMS-CCTV-Autostart" for the current Windows user.
  At logon it runs start-cctv-at-logon.ps1 (waits for network, then start-cctv.ps1).

  Requirements:
    - Stay signed in on this campus PC (task runs in your session so SSH key + windows work)
    - SSH key at %USERPROFILE%\.ssh\iscvms_vps
    - Project path must stay where it is (OneDrive path is fine if always available)

.EXAMPLE
  powershell -ExecutionPolicy Bypass -File .\scripts\install-cctv-autostart.ps1

.EXAMPLE
  .\scripts\install-cctv-autostart.ps1 -DelaySeconds 60
#>
param(
    [int]$DelaySeconds = 45
)

$ErrorActionPreference = "Stop"
$Root = Split-Path -Parent $PSScriptRoot
$Wrapper = Join-Path $PSScriptRoot "start-cctv-at-logon.ps1"
$StartCctv = Join-Path $PSScriptRoot "start-cctv.ps1"
$TaskName = "ISCVMS-CCTV-Autostart"
$PsExe = Join-Path $env:SystemRoot "System32\WindowsPowerShell\v1.0\powershell.exe"

if (-not (Test-Path -LiteralPath $Wrapper)) {
    Write-Host "Missing $Wrapper" -ForegroundColor Red
    exit 1
}
if (-not (Test-Path -LiteralPath $StartCctv)) {
    Write-Host "Missing $StartCctv" -ForegroundColor Red
    exit 1
}

# Keep DelaySeconds available to the wrapper via a tiny sidecar config
$cfg = Join-Path $PSScriptRoot "cctv-autostart.config.psd1"
@"
@{
    DelaySeconds = $DelaySeconds
}
"@ | Set-Content -LiteralPath $cfg -Encoding UTF8

# Patch delay into wrapper call is already default 45; optional: set env for task
$arg = "-NoProfile -ExecutionPolicy Bypass -File `"$Wrapper`""

$action = New-ScheduledTaskAction -Execute $PsExe -Argument $arg -WorkingDirectory $Root
# Current user at logon - needs interactive session for console windows + SSH agent/key files
$trigger = New-ScheduledTaskTrigger -AtLogOn -User $env:USERNAME
$settings = New-ScheduledTaskSettingsSet `
    -AllowStartIfOnBatteries `
    -DontStopIfGoingOnBatteries `
    -StartWhenAvailable `
    -MultipleInstances IgnoreNew `
    -ExecutionTimeLimit (New-TimeSpan -Hours 3) `
    -RestartCount 1 `
    -RestartInterval (New-TimeSpan -Minutes 2)

$principal = New-ScheduledTaskPrincipal -UserId $env:USERNAME -LogonType Interactive -RunLevel Limited

Unregister-ScheduledTask -TaskName $TaskName -Confirm:$false -ErrorAction SilentlyContinue

Register-ScheduledTask `
    -TaskName $TaskName `
    -Action $action `
    -Trigger $trigger `
    -Settings $settings `
    -Principal $principal `
    -Description "ISCVMS: start campus CCTV AI + SSH tunnel + uplink after logon (see scripts/start-cctv.ps1)" |
    Out-Null

Write-Host ""
Write-Host "Installed scheduled task: $TaskName" -ForegroundColor Green
Write-Host "  User:    $env:USERNAME (at logon)"
Write-Host "  Runs:    $Wrapper"
Write-Host "  Then:    $StartCctv"
Write-Host "  Log:     storage\logs\cctv-autostart.log"
Write-Host ""
Write-Host "Test without reboot:" -ForegroundColor Cyan
Write-Host "  Start-ScheduledTask -TaskName '$TaskName'"
Write-Host "Remove later:" -ForegroundColor Cyan
Write-Host "  .\scripts\uninstall-cctv-autostart.ps1"
Write-Host ""
Write-Host "Note: sign in on this PC after boot. Locked session is OK; signed-out is not." -ForegroundColor DarkGray
Write-Host ""
