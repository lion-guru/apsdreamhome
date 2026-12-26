<#
.SYNOPSIS
Registers/removes the APS Agentic Dev Loop Windows Scheduled Task (durable, no OpenCode session dependency).

Usage:
  pwsh -NoProfile -ExecutionPolicy Bypass -File scripts/register_agentic_loop_task.ps1 -Install
  pwsh -NoProfile -ExecutionPolicy Bypass -File scripts/register_agentic_loop_task.ps1 -Uninstall
  pwsh -NoProfile -ExecutionPolicy Bypass -File scripts/register_agentic_loop_task.ps1 -Status

Notes:
- Runs scripts/agentic_loop.php locally (safe: 1 low-risk task/run, gates+rollback, no commit/push/DB/deploy/money).
- Default schedule: every 45 minutes while PC is on.
- Requires PHP available (XAMPP default path used, override with -PhpExe).
#>
param(
  [switch]$Install,
  [switch]$Uninstall,
  [switch]$Status,
  [string]$TaskName = 'APS-Agentic-Dev-Loop',
  [string]$PhpExe = 'C:\xampp\php\php.exe',
  [int]$Minutes = 45
)

$ErrorActionPreference = 'Stop'
$root = Split-Path -Parent $PSScriptRoot
$loop = Join-Path $root 'scripts\agentic_loop.php'
$runner = Join-Path $root 'scripts\run_agentic_loop_task.cmd'

if (-not $Install -and -not $Uninstall -and -not $Status) { $Install = $true }

if (-not (Test-Path $PhpExe)) {
  throw "PHP not found at $PhpExe. Pass -PhpExe <path-to-php.exe>."
}
if (-not (Test-Path $loop)) {
  throw "Loop script not found: $loop"
}

$runnerContent = "@echo off`r`ncd /d `"$root`"`r`n`"$PhpExe`" `"$loop`" >> `"$root\storage\app\tmp\agentic_task.log`" 2>&1`r`n"
Set-Content -Path $runner -Value $runnerContent -Encoding ASCII

if ($Status) {
  schtasks /Query /TN $TaskName /V /FO LIST
  exit $LASTEXITCODE
}

if ($Uninstall) {
  schtasks /Delete /TN $TaskName /F
  Write-Host "Removed scheduled task: $TaskName"
  exit $LASTEXITCODE
}

# Create/replace task. Runs every N minutes, starts when available, runs as current user.
$action = "`"$runner`""
schtasks /Create /TN $TaskName /SC MINUTE /MO $Minutes /TR $action /F /RL LIMITED
if ($LASTEXITCODE -ne 0) { exit $LASTEXITCODE }
schtasks /Query /TN $TaskName /V /FO LIST | Select-String "TaskName|Status|Next Run Time|Last Run Time|Task To Run|Schedule Type|Repeat: Every"
Write-Host "Installed scheduled task: $TaskName (every $Minutes minutes). Runner: $runner"
