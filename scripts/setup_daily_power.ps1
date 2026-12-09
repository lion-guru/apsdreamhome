<#
.SYNOPSIS
    Daily PC power schedule: hibernate at 04:00, auto-wake at 09:10.
.DESCRIPTION
    Owner-run installer (run in an elevated PowerShell if the script does
    not self-elevate). Enables full hibernation, allows wake timers on
    AC+DC, and creates two SYSTEM scheduled tasks:
      APS-PC-Hibernate-4AM  daily 04:00  shutdown /h
      APS-PC-Wake-9AM       daily 09:10  WakeToRun=true, writes a wake log line
    Hibernate (not shutdown) is used so open apps/state survive the night
    and Windows wake timers can bring the machine back without relying on
    BIOS RTC power-on. Re-running is safe (tasks are replaced with /F).
    Remove with: schtasks /Delete /TN "APS-PC-Hibernate-4AM" /F
                 schtasks /Delete /TN "APS-PC-Wake-9AM" /F
#>
param([switch]$Elevated)

$ErrorActionPreference = 'Stop'

$isAdmin = ([Security.Principal.WindowsPrincipal][Security.Principal.WindowsIdentity]::GetCurrent()).IsInRole([Security.Principal.WindowsBuiltInRole]::Administrator)
if (-not $isAdmin -and -not $Elevated) {
    Write-Host "Not elevated - relaunching with UAC prompt..." -ForegroundColor Yellow
    $argsList = "-NoProfile -ExecutionPolicy Bypass -File `"$PSCommandPath`" -Elevated"
    Start-Process pwsh -Verb RunAs -ArgumentList $argsList -Wait
    exit
}

Write-Host "== Enabling full hibernation ==" -ForegroundColor Cyan
powercfg /hibernate /type full

Write-Host "== Allowing wake timers (AC + DC) ==" -ForegroundColor Cyan
powercfg /SETACVALUEINDEX SCHEME_CURRENT SUB_SLEEP RTCWAKE 1
powercfg /SETDCVALUEINDEX SCHEME_CURRENT SUB_SLEEP RTCWAKE 1
powercfg /SETACTIVE SCHEME_CURRENT

function Next-Occurrence([datetime]$today) {
    $now = Get-Date
    if ($today -le $now) { $today = $today.AddDays(1) }
    return $today.ToString('yyyy-MM-ddTHH:mm:ss')
}
$sleepAt = Next-Occurrence ((Get-Date).Date.AddHours(4))
$wakeAt = Next-Occurrence ((Get-Date).Date.AddHours(9).AddMinutes(10))

$commonSettings = @'
    <DisallowStartIfOnBatteries>false</DisallowStartIfOnBatteries>
    <StopIfGoingOnBatteries>false</StopIfGoingOnBatteries>
    <AllowHardTerminate>true</AllowHardTerminate>
    <IdleSettings>
      <StopOnIdleEnd>false</StopOnIdleEnd>
      <RestartOnIdle>false</RestartOnIdle>
    </IdleSettings>
    <UseUnifiedSchedulingEngine>true</UseUnifiedSchedulingEngine>
    <WakeToRun>{WAKE}</WakeToRun>
    <ExecutionTimeLimit>PT10M</ExecutionTimeLimit>
    <Priority>7</Priority>
    <MultipleInstancesPolicy>IgnoreNew</MultipleInstancesPolicy>
    <StartWhenAvailable>true</StartWhenAvailable>
    <AllowStartOnDemand>true</AllowStartOnDemand>
    <Enabled>true</Enabled>
    <Hidden>false</Hidden>
'@

$sleepXml = @"
<?xml version="1.0" encoding="UTF-16"?>
<Task version="1.2" xmlns="http://schemas.microsoft.com/windows/2004/02/mit/task">
  <RegistrationInfo>
    <Description>Daily 04:00 hibernate (APS dev machine power schedule)</Description>
  </RegistrationInfo>
  <Triggers>
    <CalendarTrigger>
      <StartBoundary>$sleepAt</StartBoundary>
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
$($commonSettings -replace '\{WAKE\}', 'false')
  </Settings>
  <Actions Context="Author">
    <Exec>
      <Command>shutdown.exe</Command>
      <Arguments>/h</Arguments>
    </Exec>
  </Actions>
</Task>
"@

$wakeXml = @"
<?xml version="1.0" encoding="UTF-16"?>
<Task version="1.2" xmlns="http://schemas.microsoft.com/windows/2004/02/mit/task">
  <RegistrationInfo>
    <Description>Daily 09:10 wake from hibernate (APS dev machine power schedule). The action only writes a log line; waking is the point.</Description>
  </RegistrationInfo>
  <Triggers>
    <CalendarTrigger>
      <StartBoundary>$wakeAt</StartBoundary>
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
$($commonSettings -replace '\{WAKE\}', 'true')
  </Settings>
  <Actions Context="Author">
    <Exec>
      <Command>cmd.exe</Command>
      <Arguments>/c echo wake &gt;&gt; %TEMP%\pc_wake_log.txt</Arguments>
    </Exec>
  </Actions>
</Task>
"@

$sleepPath = Join-Path $env:TEMP 'aps_sleep.xml'
$wakePath = Join-Path $env:TEMP 'aps_wake.xml'
$sleepXml | Set-Content -Path $sleepPath -Encoding Unicode
$wakeXml | Set-Content -Path $wakePath -Encoding Unicode

Write-Host "== Creating scheduled tasks ==" -ForegroundColor Cyan
schtasks /Create /TN "APS-PC-Hibernate-4AM" /XML $sleepPath /F
schtasks /Create /TN "APS-PC-Wake-9AM" /XML $wakePath /F

Write-Host "`n== Verification ==" -ForegroundColor Cyan
powercfg /a | Select-String -Pattern 'Hibernate|Standby \(S3\)'
powercfg /Q SCHEME_CURRENT SUB_SLEEP RTCWAKE | Select-String -Pattern 'Current (AC|DC)'
schtasks /Query /TN "APS-PC-Hibernate-4AM" /V /FO LIST | Select-String -Pattern 'TaskName|Next Run Time|Wake to Run|Status:'
schtasks /Query /TN "APS-PC-Wake-9AM" /V /FO LIST | Select-String -Pattern 'TaskName|Next Run Time|Wake to Run|Status:'
Write-Host "`nDone. Hibernate 04:00 daily, wake 09:10 daily (SYSTEM tasks, logged-on not required)." -ForegroundColor Green
Write-Host "Cancel anytime: schtasks /Delete /TN `"APS-PC-Hibernate-4AM`" /F ; schtasks /Delete /TN `"APS-PC-Wake-9AM`" /F"
