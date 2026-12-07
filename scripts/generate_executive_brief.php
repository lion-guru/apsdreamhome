<?php

/**
 * generate_executive_brief.php — dry-run executive digest (backlog #18).
 *
 * Read-only SELECTs summarised into storage/logs/executive_brief_<date>.md.
 * Nothing is sent (SMTP delivery stays owner-gated behind --live decisions
 * elsewhere); this is the report-file half only.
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
