#Requires -Version 5.1
<#
.SYNOPSIS
  Logon wrapper for CCTV: wait for network, then run start-cctv.ps1.

.DESCRIPTION
  Used by the Windows Scheduled Task "ISCVMS-CCTV-Autostart".
  Do not schedule start-cctv.ps1 directly at logon without a delay - Wi-Fi/Ethernet
  and DNS are often not ready in the first few seconds after sign-in.

.EXAMPLE
  Installed via: .\scripts\install-cctv-autostart.ps1
#>
$ErrorActionPreference = "Continue"
$Root = Split-Path -Parent $PSScriptRoot
$LogDir = Join-Path $Root "storage\logs"
$LogFile = Join-Path $LogDir "cctv-autostart.log"
$StartCctv = Join-Path $PSScriptRoot "start-cctv.ps1"
$DelaySec = 45
$NetworkWaitSec = 120
$cfgPath = Join-Path $PSScriptRoot "cctv-autostart.config.psd1"
if (Test-Path -LiteralPath $cfgPath) {
    try {
        $cfg = Import-PowerShellDataFile -Path $cfgPath
        if ($cfg.DelaySeconds -gt 0) { $DelaySec = [int]$cfg.DelaySeconds }
    } catch { }
}

function Write-Log([string]$Message) {
    $line = "{0} {1}" -f (Get-Date -Format "yyyy-MM-dd HH:mm:ss"), $Message
    try {
        if (-not (Test-Path -LiteralPath $LogDir)) {
            New-Item -ItemType Directory -Force -Path $LogDir | Out-Null
        }
        Add-Content -LiteralPath $LogFile -Value $line -Encoding UTF8
    } catch { }
    Write-Host $line
}

Write-Log "CCTV autostart: waiting ${DelaySec}s after logon for network stack..."
Start-Sleep -Seconds $DelaySec

$deadline = (Get-Date).AddSeconds($NetworkWaitSec)
$online = $false
while ((Get-Date) -lt $deadline) {
    try {
        $r = Test-Connection -ComputerName "1.1.1.1" -Count 1 -Quiet -ErrorAction SilentlyContinue
        if (-not $r) {
            # Older Windows PowerShell may not support -Quiet the same way
            $null = Test-Connection -ComputerName "1.1.1.1" -Count 1 -ErrorAction Stop
            $r = $true
        }
        if ($r) { $online = $true; break }
    } catch { }
    Write-Log "  network not ready yet..."
    Start-Sleep -Seconds 5
}

if ($online) {
    Write-Log "Network looks up. Starting start-cctv.ps1"
} else {
    Write-Log "WARNING: network probe timed out; starting CCTV anyway"
}

if (-not (Test-Path -LiteralPath $StartCctv)) {
    Write-Log "ERROR: missing $StartCctv"
    exit 1
}

try {
    & $StartCctv
    Write-Log "start-cctv.ps1 finished (exit $LASTEXITCODE)"
    exit $LASTEXITCODE
} catch {
    Write-Log ("ERROR: {0}" -f $_.Exception.Message)
    exit 1
}
