<#
.SYNOPSIS
    One-time MariaDB service conversion for the APS dev machine (owner-ordered 2026-12-11).
.DESCRIPTION
    1. Defender exclusion for C:\xampp\mysql\data
    2. Registers MariaDB as an auto-start Windows service (XAMPP my.ini)
    3. Graceful swap: stops the manual mysqld, starts the service, verifies :3306
    4. Fallback: if the service fails to start, relaunches manual mysqld so the DB is never left down.
    Logs every step to storage/logs/mysql_service_setup.log. Idempotent.
    Run: the script relaunches itself elevated (UAC prompt) when needed.
#>
param([switch]$Elevated)

$ErrorActionPreference = 'Continue'
$Root = Split-Path -Parent $PSScriptRoot
$LogFile = Join-Path $Root 'storage\logs\mysql_service_setup.log'
$MySqlBin = 'C:\xampp\mysql\bin'
$MyIni = Join-Path $MySqlBin 'my.ini'

function Log([string]$Msg) {
    $line = "[{0}] {1}" -f (Get-Date -Format 'yyyy-MM-dd HH:mm:ss'), $Msg
    Write-Host $line
    try { Add-Content -Path $LogFile -Value $line -ErrorAction Stop } catch {}
}

$isAdmin = ([Security.Principal.WindowsPrincipal][Security.Principal.WindowsIdentity]::GetCurrent()).IsInRole([Security.Principal.WindowsBuiltInRole]::Administrator)
if (-not $isAdmin -and -not $Elevated) {
    Log "Not elevated - relaunching with UAC prompt..."
    $argsList = "-NoProfile -ExecutionPolicy Bypass -File `"$PSCommandPath`" -Elevated"
    Start-Process pwsh -Verb RunAs -ArgumentList $argsList -Wait
    exit
}

Log "=== MariaDB service conversion started (admin) ==="

# 1. Defender exclusion
try {
    Add-MpPreference -ExclusionPath 'C:\xampp\mysql\data' -ErrorAction Stop
    Log "Defender exclusion added for C:\xampp\mysql\data"
} catch {
    Log "Defender exclusion FAILED: $($_.Exception.Message)"
}

# 2. Register service if missing
$svc = Get-Service -Name 'MariaDB' -ErrorAction SilentlyContinue
if (-not $svc) {
    if (-not (Test-Path $MyIni)) { Log "FATAL my.ini not found at $MyIni - aborting"; exit 3 }
    & (Join-Path $MySqlBin 'mysqld.exe') --install MariaDB "--defaults-file=$MyIni" 2>&1 | ForEach-Object { Log "mysqld-install: $_" }
    $svc = Get-Service -Name 'MariaDB' -ErrorAction SilentlyContinue
}
if ($svc) {
    Log "Service MariaDB exists (status: $($svc.Status))"
    & sc.exe config MariaDB start= auto | Out-Null
    Log "Service set to auto-start"
} else {
    Log "FATAL service registration failed - aborting before any swap"
    exit 4
}

# 3. Graceful swap manual -> service
Log "Stopping manual mysqld gracefully..."
& (Join-Path $MySqlBin 'mysqladmin.exe') -u root shutdown 2>&1 | ForEach-Object { Log "mysqladmin: $_" }
$free = $false
for ($i = 0; $i -lt 30; $i++) {
    Start-Sleep -Seconds 1
    $inUse = Get-NetTCPConnection -LocalPort 3306 -State Listen -ErrorAction SilentlyContinue
    if (-not $inUse) { $free = $true; break }
}
if (-not $free) {
    Log "ABORT swap: port 3306 still in use after graceful shutdown attempt (manual mysqld still running) - service registered but not started; manual instance untouched thereafter."
    exit 5
}
Log "Port 3306 free - starting MariaDB service..."
& sc.exe start MariaDB | Out-Null
$up = $false
for ($i = 0; $i -lt 60; $i++) {
    Start-Sleep -Seconds 1
    $inUse = Get-NetTCPConnection -LocalPort 3306 -State Listen -ErrorAction SilentlyContinue
    if ($inUse) { $up = $true; break }
}
if ($up) {
    $ping = & (Join-Path $MySqlBin 'mysqladmin.exe') -u root ping 2>&1
    Log "SUCCESS service up on 3306 (ping: $ping)"
} else {
    Log "SERVICE START FAILED - falling back to manual mysqld"
    Start-Process -FilePath (Join-Path $MySqlBin 'mysqld.exe') -ArgumentList "--defaults-file=`"$MyIni`"" -WindowStyle Hidden
    Start-Sleep -Seconds 5
    $ping = & (Join-Path $MySqlBin 'mysqladmin.exe') -u root ping 2>&1
    Log "Fallback manual mysqld ping: $ping"
}
Log "=== MariaDB service conversion finished ==="
