<?php
/**
 * Align the public cancellation-policy page with the live slab (2026-12-22)
 *
 * The page (pages.slug = 'cancellation-policy') still showed the old
 * 25 / 10 / 5 / 0% matrix while the system applies 25 / 20 / 15 / 10 / 5%.
 * The slab table inside the prose is replaced with one generated from
 * CancellationPolicyService, keeping the surrounding legal text untouched.
 *
 * Backup of the old content goes to backups/db/ first. Idempotent: if the old
 * table marker is gone, nothing is changed.
 */

require_once __DIR__ . '/../../config/bootstrap.php';

use App\Core\Database\Database;
use App\Services\Finance\CancellationPolicyService;

$pdo = Database::getInstance()->getConnection();

$row = $pdo->query("SELECT id, content FROM pages WHERE slug = 'cancellation-policy' LIMIT 1")->fetch(PDO::FETCH_ASSOC);
if (!$row) {
    echo "page not found\n";
    exit(0);
}
$content = (string)$row['content'];
$marker = strpos($content, 'Within 1 Year of Agreement');
if ($marker === false) {
    echo "old slab table not present - nothing to do\n";
    exit(0);
}

$start = strrpos(substr($content, 0, $marker), '<table');
$end = strpos($content, '</table>', strpos($content, 'After 5 Years of Agreement'));
if ($start === false || $end === false) {
    echo "could not locate the slab table - nothing changed\n";
    exit(1);
}
$oldTable = substr($content, $start, $end + 8 - $start);

// Backup
$dir = dirname(__DIR__, 2) . '/backups/db';
if (!is_dir($dir)) {
    mkdir($dir, 0775, true);
}
$backup = $dir . '/cancellation_policy_page_' . date('Ymd_His') . '.html';
file_put_contents($backup, $content);
echo "backup: " . basename($backup) . "\n";

// New table from the single source of truth
$td = 'padding: 12px 15px; border: 1px solid #e2e8f0;';
$rowsHtml = '';
foreach ((new CancellationPolicyService($pdo))->tiers() as $i => $tier) {
    $pct = (int)$tier['pct'];
    $color = $pct > 15 ? '#c0392b' : ($pct > 5 ? '#d35400' : '#27ae60');
    $bg = $i % 2 === 1 ? ' style="background-color: #f8fafc;"' : '';
    $rowsHtml .= "                    <tr{$bg}>\n"
        . "                        <td style=\"{$td}\"><strong>{$tier['label']}</strong></td>\n"
        . "                        <td style=\"{$td} color: {$color}; font-weight: bold;\">{$pct}% Administrative Deduction</td>\n"
        . "                        <td style=\"{$td}\">Balance " . (100 - $pct) . "% of eligible deposited cash</td>\n"
        . "                    </tr>\n";
}
$newTable = '<table style="width: 100%; border-collapse: collapse; margin-top: 15px; margin-bottom: 20px; font-size: 14.5px;">
                <thead>
                    <tr style="background-color: #f1f5f9; color: #1e293b; text-align: left;">
                        <th style="padding: 12px 15px; border: 1px solid #cbd5e1;">Agreement Timeline</th>
                        <th style="padding: 12px 15px; border: 1px solid #cbd5e1;">Administrative Deduction</th>
                        <th style="padding: 12px 15px; border: 1px solid #cbd5e1;">Refund Entitlement</th>
                    </tr>
                </thead>
                <tbody>
' . $rowsHtml . '                </tbody>
            </table>';

$newContent = str_replace($oldTable, $newTable, $content);
if ($newContent === $content) {
    echo "replacement produced no change\n";
    exit(1);
}

$upd = $pdo->prepare("UPDATE pages SET content = ?, updated_at = NOW() WHERE id = ? AND content = ?");
$upd->execute([$newContent, (int)$row['id'], $content]);
echo "rows updated: " . $upd->rowCount() . "\n";
