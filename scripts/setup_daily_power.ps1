<#
.SYNOPSIS
    Daily PC power schedule for the solar-powered dev machine.
.DESCRIPTION
    Owner-verified plan (2026-12-10): BIOS RTC alarm powers the machine ON
    at 10:00 daily (dhoop tez = solar power achha). Windows side only has
    to switch it OFF at night so the solar battery is not drained:
      APS-PC-Shutdown-3AM  daily 03:00  shutdown /s /t 0   (SYSTEM task)
    Full shutdown (not hibernate) because BIOS RTC power-on is reliable
    from S5/off; hibernation is disabled so Fast Startup hybrid shutdown
    cannot muddy the state, and the hiberfile space is freed too.
    The earlier hibernate+9:10-wake variant (APS-PC-Hibernate-4AM /
    APS-PC-Wake-9AM) is removed by this script — waking at 09:10 would
    just burn 50 minutes of battery before the sun is strong.

    To change the night-off time: edit $OffHour/$OffMinute below and
    re-run (elevated). To cancel entirely:
      schtasks /Delete /TN "APS-PC-Shutdown-3AM" /F
#>
param([switch]$Elevated)

$ErrorActionPreference = 'Stop'

$OffHour = 3
$OffMinute = 0

$isAdmin = ([Security.Principal.WindowsPrincipal][Security.Principal.WindowsIdentity]::GetCurrent()).IsInRole([Security.Principal.WindowsBuiltInRole]::Administrator)
if (-not $isAdmin -and -not $Elevated) {
    Write-Host "Not elevated - relaunching with UAC prompt..." -ForegroundColor Yellow
    $argsList = "-NoProfile -ExecutionPolicy Bypass -File `"$PSCommandPath`" -Elevated"
    Start-Process pwsh -Verb RunAs -ArgumentList $argsList -Wait
    exit
}

Write-Host "== Removing previous hibernate/wake tasks (if any) ==" -ForegroundColor Cyan
schtasks /Delete /TN "APS-PC-Hibernate-4AM" /F 2>$null | Out-Null
schtasks /Delete /TN "APS-PC-Wake-9AM" /F 2>$null | Out-Null

Write-Host "== Disabling hibernation (clean S5 shutdown for BIOS RTC power-on) ==" -ForegroundColor Cyan
powercfg /hibernate off

function Next-Occurrence([datetime]$today) {
    $now = Get-Date
    if ($today -le $now) { $today = $today.AddDays(1) }
    return $today.ToString('yyyy-MM-ddTHH:mm:ss')
}
$offAt = Next-Occurrence ((Get-Date).Date.AddHours($OffHour).AddMinutes($OffMinute))

$shutdownXml = @"
<?xml version="1.0" encoding="UTF-16"?>
<Task version="1.2" xmlns="http://schemas.microsoft.com/windows/2004/02/mit/task">
  <RegistrationInfo>
    <Description>Daily 03:00 shutdown for solar saving; BIOS RTC powers on 10:00 (APS dev machine power schedule)</Description>
  </RegistrationInfo>
  <Triggers>
    <CalendarTrigger>
      <StartBoundary>$offAt</StartBoundary>
      <Enabled>true</Enabled>
      <ScheduleByDay><DaysInterval>1</DaysInterval></ScheduleByDay>
    </CalendarTrigger>
  </Triggers>
  <Principals>
    <Principal id="Author">
      <UserId>S-1-5-18</UserId>
      <RunLevel>HighestAvailable</RunLevel>
    </Principal>
  </Principals>
  <Settings>
    <DisallowStartIfOnBatteries>false</DisallowStartIfOnBatteries>
    <StopIfGoingOnBatteries>false</StopIfGoingOnBatteries>
    <AllowHardTerminate>true</AllowHardTerminate>
    <IdleSettings>
      <StopOnIdleEnd>false</StopOnIdleEnd>
      <RestartOnIdle>false</RestartOnIdle>
    </IdleSettings>
    <UseUnifiedSchedulingEngine>true</UseUnifiedSchedulingEngine>
    <WakeToRun>false</WakeToRun>
    <ExecutionTimeLimit>PT10M</ExecutionTimeLimit>
    <Priority>7</Priority>
    <MultipleInstancesPolicy>IgnoreNew</MultipleInstancesPolicy>
    <StartWhenAvailable>true</StartWhenAvailable>
    <AllowStartOnDemand>true</AllowStartOnDemand>
    <Enabled>true</Enabled>
    <Hidden>false</Hidden>
  </Settings>
  <Actions Context="Author">
    <Exec>
      <Command>shutdown.exe</Command>
      <Arguments>/s /t 0</Arguments>
    </Exec>
  </Actions>
</Task>
"@

$shutdownPath = Join-Path $env:TEMP 'aps_shutdown.xml'
$shutdownXml | Set-Content -Path $shutdownPath -Encoding Unicode

Write-Host "== Creating shutdown task (03:00 daily) ==" -ForegroundColor Cyan
schtasks /Create /TN "APS-PC-Shutdown-3AM" /XML $shutdownPath /F

Write-Host "`n== Verification ==" -ForegroundColor Cyan
powercfg /a | Select-String -Pattern 'Hibernate|has not been enabled'
schtasks /Query /TN "APS-PC-Shutdown-3AM" /V /FO LIST | Select-String -Pattern 'TaskName|Next Run Time|Status:'
Write-Host "`nDone. Shutdown 03:00 daily; BIOS RTC powers on 10:00. Nothing runs the machine between 03:00-10:00." -ForegroundColor Green
Write-Host "Change time: edit `$OffHour/`$OffMinute at top of this script and re-run elevated."
Write-Host "Cancel: schtasks /Delete /TN `"APS-PC-Shutdown-3AM`" /F"
