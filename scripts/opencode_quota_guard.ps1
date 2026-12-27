# OpenCode Quota Guard — account + model failover.
#
# Two different failures exist and the guard handles both:
#   1. Account exhausted / models unavailable -> sweep the v2 credential to the other account.
#   2. One MODEL exhausted ("Free usage limit") while others still work -> use a working model.
#
# Usage:
#   pwsh scripts/opencode_quota_guard.ps1            # check, sweep + verify if needed
#   pwsh scripts/opencode_quota_guard.ps1 -Status    # report account + model matrix only
#
# Exit 0 = a working model exists (possibly after a sweep), 2 = both accounts exhausted.

param([switch]$Status)
$ErrorActionPreference = 'Stop'
$switcher = Join-Path $PSScriptRoot 'switch_opencode_account.ps1'

# A stale OPENCODE_API_KEY in this process would shadow the DB credential.
[System.Environment]::SetEnvironmentVariable('OPENCODE_API_KEY', $null, 'Process')

$models = @(
    'opencode/deepseek-v4.1-flash-free',
    'opencode/hy4-flash-free',
    'opencode/beam-free'
)

function Probe([string]$model) {
    $out = & opencode run --archived --model $model 'Reply with exactly: GUARD_OK' 2>&1 | Out-String
    $out = $out -replace 'oc_sk_[A-Za-z0-9_]+','oc_sk_***' -replace 'AQ\.[A-Za-z0-9_-]+','AQ_***'
    if ($out -match 'GUARD_OK') { return 'OK' }
    if ($out -match 'Free usage limit|limit reached|quota|429|403|rate.?limit') { return 'LIMIT' }
    if ($out -match 'Model unavailable') { return 'UNAVAILABLE' }
    return 'ERR'
}

function Matrix {
    param([string]$tag)
    $r = @{}
    foreach ($m in $models) { $r[$m] = Probe $m }
    Write-Host ("  [{0}]" -f $tag) -ForegroundColor DarkGray
    foreach ($m in $models) { Write-Host ("    {0,-38} {1}" -f $m, $r[$m]) -ForegroundColor $(if($r[$m] -eq 'OK'){'Green'}else{'DarkYellow'}) }
    return $r
}

Write-Host '=== OpenCode quota guard (keys masked) ===' -ForegroundColor Cyan
$first = Matrix 'current account'
$working = ($first.GetEnumerator() | Where-Object { $_.Value -eq 'OK' } | Select-Object -First 1).Key
if ($Status) {
    $envState = if ([System.Environment]::GetEnvironmentVariable('OPENCODE_API_KEY','User')) { 'SET (stale shadow risk)' } else { 'absent (good)' }
    Write-Host ("  OPENCODE_API_KEY User scope : {0}" -f $envState)
    if ($working) { Write-Host "WORKING_MODEL=$working" -ForegroundColor Green; exit 0 } else { exit 2 }
}
if ($working) { Write-Host "Working model found - no sweep needed." -ForegroundColor Green; Write-Host "WORKING_MODEL=$working"; exit 0 }

Write-Host 'No working model on this account — sweeping credential to the other account...' -ForegroundColor Yellow
& $switcher
$second = Matrix 'after sweep'
$working2 = ($second.GetEnumerator() | Where-Object { $_.Value -eq 'OK' } | Select-Object -First 1).Key
if ($working2) { Write-Host 'Failover successful - coding can continue.' -ForegroundColor Green; Write-Host "WORKING_MODEL=$working2"; exit 0 }
Write-Host 'BOTH accounts exhausted for all listed models. Wait for quota reset or connect another provider.' -ForegroundColor Red
exit 2
