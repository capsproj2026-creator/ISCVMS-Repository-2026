#Requires -Version 5.1
<#
.SYNOPSIS
  Remove the ISCVMS CCTV logon Scheduled Task.

.EXAMPLE
  powershell -ExecutionPolicy Bypass -File .\scripts\uninstall-cctv-autostart.ps1
#>
$ErrorActionPreference = "Continue"
$TaskName = "ISCVMS-CCTV-Autostart"

$existing = Get-ScheduledTask -TaskName $TaskName -ErrorAction SilentlyContinue
if (-not $existing) {
    Write-Host "Task '$TaskName' is not installed." -ForegroundColor Yellow
    exit 0
}

Unregister-ScheduledTask -TaskName $TaskName -Confirm:$false
Write-Host "Removed scheduled task: $TaskName" -ForegroundColor Green

$cfg = Join-Path $PSScriptRoot "cctv-autostart.config.psd1"
if (Test-Path -LiteralPath $cfg) {
    Remove-Item -LiteralPath $cfg -Force -ErrorAction SilentlyContinue
}
