<?php
/**
 * APS Agentic Notification Service - read-only, dry-run by default.
 * Builds alert messages from local status files and optionally sends them
 * via owner-gated channels (Telegram/WhatsApp/Email). No DB writes.
 *
 * Usage:
 *   php scripts/agentic_notify.php              # dry-run: print only
 *   php scripts/agentic_notify.php --send=telegram  # attempt telegram send (owner-gated)
 *   php scripts/agentic_notify.php --send=email     # attempt email send (owner-gated)
 *
 * Channels are only used if owner has configured credentials in config/app_config.json
 * or environment variables. Nothing is sent without explicit configuration.
 *
 * Writes: storage/app/tmp/agentic_notify.json + .txt
 */
$root = dirname(__DIR__);
$tmp = $root . '/storage/app/tmp';
if (!is_dir($tmp)) @mkdir($tmp, 0777, true);

$sendMode = 'dry-run';
foreach (array_slice($argv ?? [], 1) as $arg) {
    if (preg_match('/^--send=(telegram|email|whatsapp)$/', $arg, $m)) $sendMode = $m[1];
}

$latest = is_file($tmp . '/agentic_latest.json') ? (json_decode((string)file_get_contents($tmp . '/agentic_latest.json'), true) ?: []) : [];
$wd = is_file($tmp . '/agentic_watchdog.json') ? (json_decode((string)file_get_contents($tmp . '/agentic_watchdog.json'), true) ?: []) : [];
$disc = is_file($tmp . '/agentic_discovery.json') ? (json_decode((string)file_get_contents($tmp . '/agentic_discovery.json'), true) ?: []) : [];
$smoke = is_file($tmp . '/agentic_browser_smoke.json') ? (json_decode((string)file_get_contents($tmp . '/agentic_browser_smoke.json'), true) ?: []) : [];
$vis = is_file($tmp . '/agentic_visual_regression.json') ? (json_decode((string)file_get_contents($tmp . '/agentic_visual_regression.json'), true) ?: []) : [];
$auth = is_file($tmp . '/agentic_auth_survey.json') ? (json_decode((string)file_get_contents($tmp . '/agentic_auth_survey.json'), true) ?: []) : [];

$alerts = [];
$info = [];

// Watchdog alerts
$wdStatus = strtoupper((string)($wd['status'] ?? 'unknown'));
if ($wdStatus === 'RUNNING') {
    $info[] = '[RUNNING] Watchdog: ' . ($wd['reason'] ?? 'active run');
} elseif ($wdStatus === 'SUSPECT_STUCK') {
    $alerts[] = '[SUSPECT_STUCK] Watchdog: ' . ($wd['reason'] ?? 'agentic loop may be hung');
} elseif ($wdStatus === 'STALE') {
    $alerts[] = '[STALE] Watchdog: ' . ($wd['reason'] ?? 'no loop process running');
} else {
    $info[] = '[OK] Watchdog: ' . ($wd['reason'] ?? 'normal');
}

// Last run
$lastTask = (string)($latest['task'] ?? 'none');
$lastResult = (string)($latest['result'] ?? 'unknown');
if ($lastResult === 'ai_unavailable') {
    $alerts[] = '🟡 Last run AI unavailable: task=' . $lastTask . ' (' . substr((string)($latest['note'] ?? ''), 0, 100) . ')';
} elseif ($lastResult === 'blocked' || $lastResult === 'failed' || $lastResult === 'aborted') {
    $alerts[] = '🔴 Last run failed: task=' . $lastTask . ' result=' . $lastResult;
} elseif ($lastResult === 'done') {
    $info[] = '✅ Last run done: task=' . $lastTask;
}

// Backlog ready count
$ready = (int)($disc['ready'] ?? 0);
$dirty = (int)($disc['dirty_entries'] ?? 0);
if ($ready === 0) {
    $info[] = 'ℹ️ Backlog ready=0: add safe tasks to BACKLOG_FUEL.md';
} else {
    $info[] = 'ℹ️ Backlog ready=' . $ready;
}
if ($dirty > 20) {
    $alerts[] = '🟡 Dirty files=' . $dirty . ': parallel worktree may block loop tasks';
}

// Browser smoke
if ($smoke) {
    $ok = (int)($smoke['summary']['ok'] ?? 0);
    $total = (int)($smoke['summary']['total'] ?? 0);
    if ($ok < $total) {
        $alerts[] = '🔴 Browser smoke ' . $ok . '/' . $total . ' failed';
    } else {
        $info[] = '✅ Browser smoke ' . $ok . '/' . $total . ' OK';
    }
}

// Visual regression
if ($vis) {
    $failed = (int)($vis['summary']['failed'] ?? 0);
    $review = (int)($vis['summary']['review'] ?? 0);
    if ($failed > 0) {
        $alerts[] = '🔴 Visual regression ' . $failed . ' failed (threshold exceeded)';
    } elseif ($review > 0) {
        $info[] = 'ℹ️ Visual regression ' . $review . ' needs review';
    } else {
        $info[] = '✅ Visual regression OK';
    }
}

// Auth survey
if ($auth) {
    $authOk = (int)($auth['summary']['ok'] ?? 0);
    $authTotal = (int)($auth['summary']['total'] ?? 0);
    if ($authOk < $authTotal) {
        $badNames = [];
        foreach ((array)($auth['results'] ?? []) as $r) {
            if (empty($r['ok'])) $badNames[] = (string)($r['name'] ?? '?');
        }
        $alerts[] = '🔴 Auth survey ' . $authOk . '/' . $authTotal . ' not-ok' . ($badNames ? ' (' . implode(', ', array_slice($badNames, 0, 5)) . ')' : '');
    } else {
        $info[] = '✅ Auth survey ' . $authOk . '/' . $authTotal . ' OK';
    }
}

// Disk space
$disk = disk_free_space($root);
$total = disk_total_space($root);
if ($disk !== false && $total !== false) {
    $diskPct = round(($disk / $total) * 100, 1);
    if ($diskPct < 10) {
        $alerts[] = '🔴 Disk free ' . $diskPct . '% (' . round($disk / 1024 / 1024 / 1024, 1) . ' GB free)';
    } elseif ($diskPct < 20) {
        $info[] = 'ℹ️ Disk free ' . $diskPct . '%';
    } else {
        $info[] = '✅ Disk free ' . $diskPct . '%';
    }
}

// Build message
$lines = [];
$lines[] = 'APS Agentic Alert ' . date('Y-m-d H:i:s');
$lines[] = 'Mode=' . $sendMode;
$lines[] = '';
if (count($alerts) > 0) {
    $lines[] = 'ALERTS (' . count($alerts) . '):';
    foreach ($alerts as $a) $lines[] = '  - ' . $a;
    $lines[] = '';
}
if (count($info) > 0) {
    $lines[] = 'INFO (' . count($info) . '):';
    foreach ($info as $i) $lines[] = '  - ' . $i;
    $lines[] = '';
}
if (count($alerts) === 0) {
    $lines[] = 'No alerts. All systems nominal.';
}
$msg = implode("\n", $lines) . "\n";

// Owner-gated send (dry-run by default)
$sent = false;
$sendError = '';
if ($sendMode !== 'dry-run') {
    $cfg = is_file($root . '/config/app_config.json') ? (json_decode((string)file_get_contents($root . '/config/app_config.json'), true) ?: []) : [];
    $telegramBot = $cfg['telegram_bot_token'] ?? getenv('TELEGRAM_BOT_TOKEN') ?: '';
    $telegramChat = $cfg['telegram_chat_id'] ?? getenv('TELEGRAM_CHAT_ID') ?: '';
    $smtpHost = $cfg['smtp_host'] ?? getenv('SMTP_HOST') ?: '';
    $smtpUser = $cfg['smtp_user'] ?? getenv('SMTP_USER') ?: '';
    $smtpPass = $cfg['smtp_pass'] ?? getenv('SMTP_PASS') ?: '';
    $smtpTo = $cfg['alert_email'] ?? getenv('ALERT_EMAIL') ?: '';

    if ($sendMode === 'telegram' && $telegramBot && $telegramChat) {
        $url = 'https://api.telegram.org/bot' . urlencode($telegramBot) . '/sendMessage';
        $data = json_encode(['chat_id' => $telegramChat, 'text' => $msg, 'parse_mode' => 'HTML']);
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 15,
            CURLOPT_POST => true, CURLOPT_POSTFIELDS => $data,
            CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
        ]);
        $resp = curl_exec($ch);
        $http = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        if ($http === 200) { $sent = true; } else { $sendError = 'telegram HTTP ' . $http; }
    } elseif ($sendMode === 'email' && $smtpHost && $smtpUser && $smtpPass && $smtpTo) {
        $headers = 'From: ' . $smtpUser . "\r\n" . 'X-APS-Agentic: 1' . "\r\n";
        if (@mail($smtpTo, 'APS Agentic Alert ' . date('Y-m-d H:i:s'), $msg, $headers)) {
            $sent = true;
        } else {
            $sendError = 'mail() returned false';
        }
    } else {
        $sendError = 'no credentials configured for ' . $sendMode;
    }
}

$report = [
    'at' => date('c'), 'mode' => $sendMode, 'sent' => $sent,
    'send_error' => $sendError, 'alerts' => $alerts, 'info' => $info, 'message' => $msg,
];
file_put_contents($tmp . '/agentic_notify.json', json_encode($report, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
file_put_contents($tmp . '/agentic_notify.txt', $msg);
echo $msg;
if ($sendMode !== 'dry-run') {
    echo "\nSEND=" . ($sent ? 'OK' : 'FAILED: ' . $sendError) . "\n";
}
exit(count($alerts) > 0 ? 1 : 0);