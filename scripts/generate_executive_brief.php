<?php

/**
 * generate_executive_brief.php — executive digest (backlog #18).
 *
 * Read-only SELECTs summarised into storage/logs/executive_brief_<date>.md,
 * plus an IN-APP notification to admin users (no email/SMS — SMTP delivery
 * stays owner-gated behind --live decisions elsewhere).
 *
 * Usage: php scripts/generate_executive_brief.php
 */

require __DIR__ . '/../config/bootstrap.php';

use App\Core\Database\Database;

$db = Database::getInstance();
$today = date('Y-m-d');

$count = static function (string $sql, array $params = []) use ($db): string {
    try {
        $row = $db->fetchOne($sql, $params);
        return (string) ($row['c'] ?? 'n/a');
    } catch (\Throwable $e) {
        return 'n/a (' . $e->getMessage() . ')';
    }
};

$lines = [];
$lines[] = '# Executive Brief (dry-run) — ' . date('Y-m-d H:i:s');
$lines[] = '';
$lines[] = 'Send: **none** (report file only). Counts are live SELECTs at generation time.';
$lines[] = '';
$lines[] = '| Metric | Count |';
$lines[] = '|---|---|';
$lines[] = '| Leads created today | ' . $count("SELECT COUNT(*) c FROM leads WHERE DATE(created_at) = ?", [$today]) . ' |';
$lines[] = '| Leads created last 7 days | ' . $count("SELECT COUNT(*) c FROM leads WHERE created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)") . ' |';
$lines[] = '| Open leads (not closed/lost) | ' . $count("SELECT COUNT(*) c FROM leads WHERE status NOT IN ('closed_won','closed_lost','converted') AND deleted_at IS NULL") . ' |';
$lines[] = '| Disbursements pending verification | ' . $count("SELECT COUNT(*) c FROM disbursement_requests WHERE status = 'submitted'") . ' |';
$lines[] = '| Disbursements pending approval | ' . $count("SELECT COUNT(*) c FROM disbursement_requests WHERE status IN ('pending_checker1','pending_checker2')") . ' |';
$lines[] = '| Disbursements approved for payment | ' . $count("SELECT COUNT(*) c FROM disbursement_requests WHERE status = 'approved_for_payment'") . ' |';
$lines[] = '| Media requests pending | ' . $count("SELECT COUNT(*) c FROM media_service_requests WHERE status = 'pending'") . ' |';
$lines[] = '| Open society grievances | ' . $count("SELECT COUNT(*) c FROM township_resident_grievances WHERE status IN ('open','reopened')") . ' |';
$lines[] = '| Open support tickets | ' . $count("SELECT COUNT(*) c FROM support_tickets WHERE status IN ('open','in_progress','waiting_customer')") . ' |';
$lines[] = '| Colonies with RERA number recorded | ' . $count("SELECT COUNT(*) c FROM colonies WHERE rera_number IS NOT NULL AND rera_number <> '' AND deleted_at IS NULL") . ' of ' . $count("SELECT COUNT(*) c FROM colonies WHERE deleted_at IS NULL") . ' |';
$lines[] = '| Plots available | ' . $count("SELECT COUNT(*) c FROM plots WHERE status = 'available' AND deleted_at IS NULL") . ' |';
$lines[] = '';

$outDir = __DIR__ . '/../storage/logs';
if (!is_dir($outDir)) {
    mkdir($outDir, 0775, true);
}
$outFile = $outDir . '/executive_brief_' . date('Y-m-d_His') . '.md';
file_put_contents($outFile, implode("\n", $lines) . "\n");
echo 'executive brief written (dry-run): ' . $outFile . PHP_EOL;
echo implode("\n", $lines) . PHP_EOL;

// In-app digest for admins (internal only — no email/SMS leaves the system).
try {
    $admins = $db->fetchAll("SELECT id FROM users WHERE role IN ('super_admin','admin') AND deleted_at IS NULL ORDER BY id ASC LIMIT 20") ?: [];
    if ($admins) {
        $leadsToday = $count("SELECT COUNT(*) c FROM leads WHERE DATE(created_at) = ?", [$today]);
        $openLeads = $count("SELECT COUNT(*) c FROM leads WHERE status NOT IN ('closed_won','closed_lost','converted') AND deleted_at IS NULL");
        $pendingDisb = $count("SELECT COUNT(*) c FROM disbursement_requests WHERE status IN ('submitted','pending_checker1','pending_checker2')");
        $message = "Executive brief generated: {$leadsToday} leads today, {$openLeads} open leads, {$pendingDisb} disbursements awaiting action. Full brief: storage/logs/" . basename($outFile);
        $notif = new \App\Services\NotificationService($db);
        $sent = 0;
        foreach ($admins as $admin) {
            if ($notif->notify('system', $message, (int) $admin['id'], '/admin/erp', 'Executive Brief')) {
                $sent++;
            }
        }
        echo "in-app notifications sent to {$sent} admin(s)" . PHP_EOL;
    } else {
        echo "in-app notifications skipped: no admin users found" . PHP_EOL;
    }
} catch (\Throwable $e) {
    error_log('generate_executive_brief notify failed: ' . $e->getMessage());
    echo 'in-app notification skipped: ' . $e->getMessage() . PHP_EOL;
}

// Optional email digest (OFF by default): pass --send-email AND set
// EXECUTIVE_BRIEF_EMAIL_TO (comma-separated). The nightly runner does not
// pass the flag, so scheduled runs stay file + in-app only until the owner
// enables email delivery deliberately.
if (in_array('--send-email', $argv ?? [], true)) {
    $toList = array_filter(array_map('trim', explode(',', (string) getenv('EXECUTIVE_BRIEF_EMAIL_TO'))), static fn ($v) => $v !== '');
    if ($toList === []) {
        echo "email skipped: EXECUTIVE_BRIEF_EMAIL_TO not set\n";
    } else {
        try {
            $svc = new \App\Services\Communication\EmailService();
            $subject = 'Executive Brief - ' . $today;
            $plain = implode("\n", $lines);
            $html = '<h2>' . htmlspecialchars($subject) . '</h2><pre>' . htmlspecialchars($plain) . '</pre>';
            $sent = 0;
            foreach ($toList as $to) {
                if ($svc->send($to, $subject, $html, $plain)) {
                    $sent++;
                }
            }
            echo "brief emailed to {$sent} recipient(s)\n";
        } catch (\Throwable $e) {
            error_log('generate_executive_brief email failed: ' . $e->getMessage());
            echo 'brief email skipped: ' . $e->getMessage() . PHP_EOL;
        }
    }
}
