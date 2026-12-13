<#
.SYNOPSIS
    Convert morning cron tasks from InteractiveToken to S4U logon (owner-approved fix, 2026-12-13).
.DESCRIPTION
    Root cause found 2026-12-13: APS_Automation_Messaging (10:15),
    APS_DailySearchAlerts (10:15) and APS_DailyCompliance (10:20) missed
    their runs on 11/12/13-Dec because InteractiveToken tasks need an
    interactive logon session, which only exists well after the 10:00 RTC
    boot on this box (and StartWhenAvailable catch-up proved unreliable).
    S4U lets the same user tasks run whether or not anyone is logged on,
    with no stored password. Scripts only use local DB/files + app-level
    credentials, so S4U (no network credentials) is sufficient.
    Also converts APS_MasterCron for the same robustness (its 01:00 slot
    missed on 13-Dec while the machine was awake but not logged on).
    Run elevated (script relaunches itself via UAC). Logs to
    storage/logs/s4u_fix.log. Idempotent.
#>
param([switch]$Elevated)

$ErrorActionPreference = 'Continue'
$Root = Split-Path -Parent $PSScriptRoot
$LogFile = Join-Path $Root 'storage\logs\s4u_fix.log'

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

Log "S4U conversion started (admin)"
foreach ($t in 'APS_Automation_Messaging','APS_DailySearchAlerts','APS_DailyCompliance','APS_MasterCron') {
    try {
        $xml = Export-ScheduledTask -TaskName $t
        $cnt = ([regex]::Matches($xml, '<LogonType>InteractiveToken</LogonType>')).Count
        if ($cnt -eq 1) {
            Register-ScheduledTask -TaskName $t -Xml $xml.Replace('<LogonType>InteractiveToken</LogonType>','<LogonType>S4U</LogonType>') -Force -ErrorAction Stop | Out-Null
            Log "$t -> S4U REGISTERED"
        } else {
            Log "$t SKIPPED count=$cnt"
        }
    } catch {
        Log "$t FAIL: $($_.Exception.Message)"
    }
}
foreach ($t in 'APS_Automation_Messaging','APS_DailySearchAlerts','APS_DailyCompliance','APS_MasterCron','APS_DailyBackup') {
    $xml = Export-ScheduledTask -TaskName $t
    $lt = [regex]::Match($xml, '<LogonType>([^<]+)</LogonType>').Groups[1].Value
    Log "$t LogonType=$lt"
}
Log "S4U conversion finished"
