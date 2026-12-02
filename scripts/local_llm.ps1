# Direct Ollama text helper — zero API tokens, no OpenCode session, no tools.
# The local model is SLOW and cannot tool-call reliably through an agent, so
# this script calls Ollama's raw HTTP API for narrow TEXT-ONLY jobs.
#
#   pwsh scripts/local_llm.ps1 -Prompt 'Summarize: ...'
#   pwsh scripts/local_llm.ps1 -PromptFile path\to\diff.txt
#
# Not for code edits, browser work, money decisions or tenant-scoping calls.

param(
    [string]$Prompt,
    [string]$PromptFile,
    [string]$Model = 'qwen2.5-coder:1.5b',
    [int]$TimeoutSec = 180
)
$ErrorActionPreference = 'Stop'

if ($PromptFile) {
    if (-not (Test-Path $PromptFile)) { throw "Prompt file not found: $PromptFile" }
    $Prompt = Get-Content $PromptFile -Raw
}
if ([string]::IsNullOrWhiteSpace($Prompt)) { throw 'Provide -Prompt or -PromptFile.' }

$body = @{
    model  = $Model
    prompt = $Prompt
    stream = $false
} | ConvertTo-Json -Compress

try {
    $r = Invoke-RestMethod -Uri 'http://127.0.0.1:11434/api/generate' -Method Post `
        -Body $body -ContentType 'application/json' -TimeoutSec $TimeoutSec
    Write-Output ($r.response -replace '\s+$','').Trim()
} catch {
    Write-Error "Ollama call failed: $($_.Exception.Message)"
    exit 1
}
