# OpenCode account switcher (2-account round robin, env-only key storage).
# Keys are read from User-scope env vars; NO secret is written into this file.
# The env var OPENCODE_API_KEY shadows the stored v2 credential, so DB value,
# auth.json and the env var must all be updated together.
#
#   pwsh scripts/switch_opencode_account.ps1 -Status
#   pwsh scripts/switch_opencode_account.ps1 -To aps
#   pwsh scripts/switch_opencode_account.ps1          # toggle

param(
    [ValidateSet('aps','techguru')][string]$To,
    [switch]$Status
)
$ErrorActionPreference = 'Stop'
$dbPath = "$env:USERPROFILE\.local\share\opencode\opencode.db"
$py = "C:\Users\abhay\AppData\Local\Programs\Python\Python312\python.exe"

$accounts = [ordered]@{
    techguru = [PSCustomObject]@{ Id='opencode-techguru'; Label='techguruabhay@gmail.com'; Env='OPENCODE_ZEN_KEY_TECHGURU' }
    aps      = [PSCustomObject]@{ Id='opencode-aps';      Label='apsdreamhomes44@gmail.com'; Env='OPENCODE_ZEN_KEY_APS' }
}
$keys = @{}
foreach ($n in $accounts.Keys) {
    $k = [System.Environment]::GetEnvironmentVariable($accounts[$n].Env, 'User')
    if ([string]::IsNullOrWhiteSpace($k)) { $k = [System.Environment]::GetEnvironmentVariable($accounts[$n].Env, 'Process') }
    if ([string]::IsNullOrWhiteSpace($k)) { throw "Missing env var: $($accounts[$n].Env)" }
    $keys[$n] = $k
}
function Suf($k) { if ($k.Length -ge 4) { return '...' + $k.Substring($k.Length-4) } return '...?' }

$pyRead = @'
import sqlite3
db = r"__DB__"
con = sqlite3.connect(db)
rows = con.execute("SELECT id,active FROM credential WHERE integration_id='opencode'").fetchall()
a = next((r for r in rows if r[1]==1), None)
print(a[0] if a else "NONE")
'@
$activeId = ($pyRead.Replace('__DB__', $dbPath) | & $py -).Trim()
$activeName = ($accounts.GetEnumerator() | Where-Object { $_.Value.Id -eq $activeId } | Select-Object -First 1).Key
if (-not $activeName) { $activeName = 'aps' }

Write-Host '============================================================' -ForegroundColor Cyan
Write-Host '  OPENCODE ACCOUNT SWITCHER (keys masked)' -ForegroundColor Yellow
Write-Host '============================================================' -ForegroundColor Cyan
Write-Host ("  Active : {0}" -f $accounts[$activeName].Label) -ForegroundColor Gray
foreach ($n in $accounts.Keys) { Write-Host ("  {0,-9}: {1}" -f $n, (Suf $keys[$n])) -ForegroundColor DarkGray }
if ($Status) { exit 0 }

if ($To) { $target = $To } elseif ($activeName -eq 'aps') { $target = 'techguru' } else { $target = 'aps' }
$t = $accounts[$target]; $tk = $keys[$target]
Write-Host ("  Target : {0}" -f $t.Label) -ForegroundColor Green

# 1. v2 SQLite credential store: sync key value + active flag (also re-imports if absent).
$pyUpd = @'
import sqlite3, json, sys
db, tid, tkey = r"__DB__", "__TID__", "__KEY__"
label = "__LABEL__"
con = sqlite3.connect(db)
val = json.dumps({"type":"key","key":tkey})
exists = con.execute("SELECT 1 FROM credential WHERE id=?", (tid,)).fetchone()
if not exists:
    con.execute("INSERT INTO credential(id,integration_id,label,active,value,time_created,time_updated) VALUES(?,?,?,?,?,strftime('%s','now'),strftime('%s','now'))", (tid,"opencode",label,0,val))
else:
    con.execute("UPDATE credential SET value=?, label=? WHERE id=?", (val,label,tid))
con.execute("UPDATE credential SET active=0 WHERE integration_id='opencode'")
con.execute("UPDATE credential SET active=1 WHERE id=?", (tid,))
con.commit()
print("DB_OK", tid)
'@
$pyUpd = $pyUpd.Replace('__DB__',$dbPath).Replace('__TID__',$t.Id).Replace('__LABEL__',$t.Label).Replace('__KEY__',$tk)
$pyUpd | & $py - | ForEach-Object { Write-Host "  $_" -ForegroundColor DarkGray }

# 2. legacy auth.json (single active key)
$ap = "$env:USERPROFILE\.local\share\opencode\auth.json"
if (Test-Path $ap) {
    try {
        $aj = Get-Content $ap -Raw | ConvertFrom-Json
        if ($null -eq $aj.opencode) { $aj | Add-Member -NotePropertyName opencode -NotePropertyValue ([PSCustomObject]@{type='api';key=$tk}) }
        else { $aj.opencode.key = $tk }
        $aj | ConvertTo-Json -Depth 10 | Set-Content $ap -Encoding UTF8
    } catch { Write-Host "  auth.json skipped: $_" -ForegroundColor DarkYellow }
}

# 3. Deliberately DO NOT set an OPENCODE_API_KEY shadow.
#    An env var is inherited at PROCESS START, so a running IDE keeps the OLD
#    key forever and ignores every later sweep. OpenCode v2 authenticates from
#    the credential store, which this script updates above — that is the single
#    source of truth for the CLI and the IDE alike.
[System.Environment]::SetEnvironmentVariable('OPENCODE_API_KEY', $null, 'User')
[System.Environment]::SetEnvironmentVariable('OPENCODE_API_KEY', $null, 'Process')

try { $null = opencode auth switch opencode $t.Id 2>$null } catch {}

Write-Host ("  [OK] NOW ACTIVE: {0}  ({1})" -f $t.Label, (Suf $tk)) -ForegroundColor Green
Write-Host '  DB credential updated; no env shadow. Relaunch the IDE ONCE to drop its old env.' -ForegroundColor Cyan
