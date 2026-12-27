# Guard: fail if demo/placeholder/raw-exception strings leak into Flutter UI source.
# Run from repo root: powershell -File scripts\check_mobile_claims.ps1
$ErrorActionPreference = 'Stop'
$root = Join-Path $PSScriptRoot '..\mobile\apsdreamhome_app_v2\lib'
if (-not (Test-Path $root)) { throw "Flutter lib not found: $root" }

$banned = @(
  'Unknown error occurred',
  'Exception: ',
  'Yahan aapka office number likhein',
  '98XXXXXXXX',
  'τ|Æ',
  'ghsvsjbbs',
  'mlm.l1a@test.com',
  'mlm.l1b@test.com',
  '8564978568',
  'No eligible booking found. NACH',
  'textPrimaryLight' # only allowed on light surfaces - reviewed manually via UI contrast lint
)
# textPrimaryLight is legitimate on light backgrounds, so exclude it from automated fail.
$banned = $banned | Where-Object { $_ -ne 'textPrimaryLight' }

$hits = @()
Get-ChildItem -Path $root -Recurse -Filter '*.dart' | ForEach-Object {
  $file = $_.FullName
  $lines = Get-Content -Path $file
  for ($i = 0; $i -lt $lines.Count; $i++) {
    $line = $lines[$i].Trim()
    if ($line.StartsWith('//') -or $line.StartsWith('*')) { continue }
    if ($line.Contains("replaceFirst('Exception: '") -or $line.Contains('developer.log(')) { continue }
    foreach ($needle in $banned) {
      if ($needle -eq 'No eligible booking found. NACH' -and $_.Name -eq 'app_localizations.dart') { continue }
      if ($line.Contains($needle)) {
        $rel = $file.Substring((Resolve-Path (Join-Path $PSScriptRoot '..')).Path.Length + 1)
        $hits += "${rel}:$($i + 1)  [$needle]  $line"
      }
    }
  }
}

if ($hits.Count -gt 0) {
  Write-Host "FAIL: $($hits.Count) placeholder/raw-error leak(s) in mobile UI:" -ForegroundColor Red
  $hits | ForEach-Object { Write-Host "  $_" }
  exit 1
}
Write-Host "PASS: no placeholder/raw-error leaks in mobile UI." -ForegroundColor Green
exit 0
