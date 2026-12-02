# Backward-compatible 1-click wrapper. Kept for the old `.\switch_opencode_key.ps1 aps`
# muscle memory; the real logic (and all key handling) lives in scripts/switch_opencode_account.ps1.
$real = Join-Path $PSScriptRoot 'scripts\switch_opencode_account.ps1'
if ($args.Count -ge 1 -and $args[0] -in @('aps','techguru')) {
    & $real -To $args[0]
} else {
    & $real @args
}
