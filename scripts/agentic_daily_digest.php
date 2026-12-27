<?php
/**
 * Daily digest (DRY-RUN ONLY). Builds owner digest from local status files.
 * No Telegram/WhatsApp/email sending. Owner-gated delivery can be added later.
 */
$root = dirname(__DIR__);
$tmp = $root . '/storage/app/tmp';
$latest = is_file($tmp . '/agentic_latest.json') ? (json_decode((string)file_get_contents($tmp . '/agentic_latest.json'), true) ?: []) : [];
$wd = is_file($tmp . '/agentic_watchdog.json') ? (json_decode((string)file_get_contents($tmp . '/agentic_watchdog.json'), true) ?: []) : [];
$disc = is_file($tmp . '/agentic_discovery.json') ? (json_decode((string)file_get_contents($tmp . '/agentic_discovery.json'), true) ?: []) : [];
$smoke = is_file($tmp . '/agentic_browser_smoke.json') ? (json_decode((string)file_get_contents($tmp . '/agentic_browser_smoke.json'), true) ?: []) : [];
$lines = [];
$lines[] = 'APS Agentic Daily Digest (dry-run) ' . date('Y-m-d H:i:s');
$lines[] = 'watchdog=' . strtoupper((string)($wd['status'] ?? 'unknown')) . ' | ' . ($wd['reason'] ?? '');
$lines[] = 'last_run task=' . ($latest['task'] ?? 'none') . ' result=' . ($latest['result'] ?? 'unknown') . ' gates=' . ($latest['gates_post'] ?? $latest['gates_pre'] ?? 'n/a');
$lines[] = 'backlog_ready=' . (int)($disc['ready'] ?? 0) . ' dirty=' . (int)($disc['dirty_entries'] ?? 0);
if ($smoke) $lines[] = 'browser_smoke=' . (($smoke['summary']['ok'] ?? 0) . '/' . ($smoke['summary']['total'] ?? 0));
$lines[] = 'delivery=DRY_RUN (no send). Owner-gated channel can be wired later.';
$msg = implode("\n", $lines) . "\n";
@mkdir($tmp, 0777, true);
file_put_contents($tmp . '/agentic_daily_digest.txt', $msg);
file_put_contents($tmp . '/agentic_daily_digest.json', json_encode(['at'=>date('c'),'dry_run'=>true,'message'=>$msg], JSON_PRETTY_PRINT|JSON_UNESCAPED_SLASHES));
echo $msg;
