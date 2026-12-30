<#
Registers APS agentic scheduled tasks (idempotent, local-only).
Usage:
  pwsh -NoProfile -ExecutionPolicy Bypass -File scripts/register_agentic_tasks.ps1 -Install
  pwsh -NoProfile -ExecutionPolicy Bypass -File scripts/register_agentic_tasks.ps1 -Status
#>
param(
  [switch]$Install,
  [switch]$Status,
  [string]$PhpExe = 'C:\xampp\php\php.exe'
)
$ErrorActionPreference = 'Continue'
$root = Split-Path -Parent $PSScriptRoot
if (-not $Install -and -not $Status) { $Install = $true }

function Ensure-Runner([string]$name, [string]$cmdLine) {
  $path = Join-Path $root "scripts\$name"
  Set-Content -Path $path -Value $cmdLine -Encoding ASCII
  return $path
}

$runners = @{}
$runners.loop = Ensure-Runner 'run_agentic_loop_task.cmd' "@echo off`r`ncd /d `"$root`"`r`n`"$PhpExe`" `"$root\scripts\agentic_loop.php`" >> `"$root\storage\app\tmp\agentic_task.log`" 2>&1`r`n"
$runners.watchdog = Ensure-Runner 'run_agentic_watchdog.cmd' "@echo off`r`ncd /d `"$root`"`r`n`"$PhpExe`" `"$root\scripts\agentic_watchdog.php`" > `"$root\storage\app\tmp\agentic_watchdog_latest.txt`" 2>&1`r`n"
$runners.discovery = Ensure-Runner 'run_agentic_discovery.cmd' "@echo off`r`ncd /d `"$root`"`r`n`"$PhpExe`" `"$root\scripts\agentic_discovery.php`" > `"$root\storage\app\tmp\agentic_discovery_latest.md`" 2>&1`r`n"
$runners.issue = Ensure-Runner 'run_agentic_issue_finder.cmd' "@echo off`r`ncd /d `"$root`"`r`n`"$PhpExe`" `"$root\scripts\agentic_issue_finder.php`" > `"$root\storage\app\tmp\agentic_issue_finder_latest.txt`" 2>&1`r`n"
$runners.smoke = Ensure-Runner 'run_agentic_smoke_qa.cmd' "@echo off`r`ncd /d `"$root`"`r`n`"$PhpExe`" `"$root\testing\production_smoke_runner.php`" > `"$root\storage\app\tmp\agentic_smoke_qa_latest.txt`" 2>&1`r`n"
$runners.status = Ensure-Runner 'run_agentic_status_report.cmd' "@echo off`r`ncd /d `"$root`"`r`n`"$PhpExe`" `"$root\scripts\agentic_status_report.php`" > `"$root\storage\app\tmp\agentic_status_report_latest.txt`" 2>&1`r`n"
$runners.browser = Ensure-Runner 'run_agentic_browser_smoke.cmd' "@echo off`r`ncd /d `"$root`"`r`n`"$PhpExe`" `"$root\scripts\agentic_browser_smoke.php`" > `"$root\storage\app\tmp\agentic_browser_smoke_latest.txt`" 2>&1`r`n"
$runners.health = Ensure-Runner 'run_agentic_health_check.cmd' "@echo off`r`ncd /d `"$root`"`r`n`"$PhpExe`" `"$root\scripts\agentic_health_check.php`" > `"$root\storage\app\tmp\agentic_health_latest.txt`" 2>&1`r`n"
$runners.notify = Ensure-Runner 'run_agentic_notify.cmd' "@echo off`r`ncd /d `"$root`"`r`n`"$PhpExe`" `"$root\scripts\agentic_notify.php`" > `"$root\storage\app\tmp\agentic_notify_latest.txt`" 2>&1`r`n"
$runners.visreg = Ensure-Runner 'run_agentic_visual_reg.cmd' "@echo off`r`ncd /d `"$root`"`r`n`"$PhpExe`" `"$root\scripts\agentic_visual_regression.php`" --shots-dir=`"$root\storage\app\tmp\agentic_browser_shots\`" --threshold=2 > `"$root\storage\app\tmp\agentic_visual_reg_latest.txt`" 2>&1`r`n"
$runners.auth = Ensure-Runner 'run_agentic_auth_survey.cmd' "@echo off`r`ncd /d `"$root`"`r`n`"$PhpExe`" `"$root\scripts\agentic_auth_survey.php`" > `"$root\storage\app\tmp\agentic_auth_survey_latest.txt`" 2>&1`r`n"
$runners.cleanup = Ensure-Runner 'run_agentic_cleanup.cmd' "@echo off`r`ncd /d `"$root`"`r`n`"$PhpExe`" `"$root\scripts\agentic_cleanup_runs.php`" --days=14 > `"$root\storage\app\tmp\agentic_cleanup_latest.txt`" 2>&1`r`n"

$tasks = @(
  @{ Name='APS-Agentic-Dev-Loop';      Tr=$runners.loop;     Args='/SC MINUTE /MO 30' },
  @{ Name='APS-Agentic-Watchdog';       Tr=$runners.watchdog;  Args='/SC MINUTE /MO 30' },
  @{ Name='APS-Agentic-Discovery';      Tr=$runners.discovery; Args='/SC HOURLY /MO 2' },
  @{ Name='APS-Agentic-Issue-Finder';   Tr=$runners.issue;     Args='/SC DAILY /ST 07:30' },
  @{ Name='APS-Agentic-Smoke-QA';       Tr=$runners.smoke;     Args='/SC DAILY /ST 09:00' },
  @{ Name='APS-Agentic-Status-Report';  Tr=$runners.status;    Args='/SC DAILY /ST 08:30' },
  @{ Name='APS-Agentic-Browser-Smoke';  Tr=$runners.browser;   Args='/SC DAILY /ST 09:15' },
  @{ Name='APS-Agentic-Health-Check';   Tr=$runners.health;    Args='/SC HOURLY' },
  @{ Name='APS-Agentic-Notify';         Tr=$runners.notify;    Args='/SC HOURLY /MO 4' },
  @{ Name='APS-Agentic-Visual-Reg';     Tr=$runners.visreg;    Args='/SC HOURLY /MO 4' },
  @{ Name='APS-Agentic-Auth-Survey';    Tr=$runners.auth;      Args='/SC HOURLY /MO 4' },
  @{ Name='APS-Agentic-Cleanup';        Tr=$runners.cleanup;   Args='/SC WEEKLY /D SUN /ST 03:00' }
)

if ($Status) {
  foreach ($t in $tasks) { Write-Host "=== $($t.Name) ==="; schtasks /Query /TN $t.Name /FO LIST 2>&1 | Select-String "TaskName|Status|Next Run Time|Last Run Time|Task To Run" }
  exit 0
}

foreach ($t in $tasks) {
  Write-Host "Installing $($t.Name)..."
  $cmd = "schtasks /Create /TN `"$($t.Name)`" $($t.Args) /TR `"$($t.Tr)`" /F /RL LIMITED"
  cmd /c $cmd | Out-Host
}

# Best-effort AtLogon watchdog (may require elevation)
Write-Host "Installing APS-Agentic-Watchdog-Logon (best effort)..."
cmd /c "schtasks /Create /TN `"APS-Agentic-Watchdog-Logon`" /SC ONLOGON /TR `"$($runners.watchdog)`" /F" 2>&1 | Out-Host

# Sleep/wake resilience: catch up missed runs after wake; allow on battery; do NOT wake on frequent intervals (battery safety).
# Use a dedicated AC-only wake task (APS-Auto-Wake-9AM) if auto-wake is needed.
$allTaskNames = @($tasks | ForEach-Object { $_.Name }) + @('APS-Agentic-Watchdog-Logon')
foreach ($name in $allTaskNames) {
  try {
    $task = Get-ScheduledTask -TaskName $name -ErrorAction Stop
    $settings = $task.Settings
    $settings.StartWhenAvailable = $true
    $settings.DisallowStartIfOnBatteries = $false
    $settings.StopIfGoingOnBatteries = $false
    $settings.WakeToRun = $false
    Set-ScheduledTask -TaskName $name -Settings $settings -ErrorAction Stop | Out-Null
    Write-Host "  settings: StartWhenAvailable=on battery-ok WakeToRun=off ($name)"
  } catch {
    Write-Host "  settings skipped ($name): $($_.Exception.Message)"
  }
}
Write-Host "Done. Use -Status to verify."
