<?php
/**
 * seed_block_rates_from_plots.php - derive the block rate card from the
 * rates already stored on plots (one row per colony+block, plot_type 'any').
 *
 * This is NOT a pricing decision: it only mirrors the average of the
 * existing base_price_per_sqft of each block, rounded to ₹10, into
 * colony_block_rates so the rate card reflects reality. It never reprices a
 * plot - materializing rates onto plots stays a manual, previewed action on
 * /admin/plots/block-rates (which writes price_history rows).
 *
 * Idempotent: a rule for the same colony+block+''/''+any is never duplicated.
 *
 * Usage: php scripts/seed_block_rates_from_plots.php [--dry-run|--execute]
 */

if (php_sapi_name() !== 'cli') {
    http_response_code(403);
    exit("CLI only\n");
}

require_once dirname(__DIR__) . '/config/bootstrap_cli.php';

$live = in_array('--execute', $argv ?? [], true);
$db = \App\Core\Database\Database::getInstance();
$pdo = $db->getConnection();

$rows = $db->fetchAll(
    "SELECT colony_id, block, COUNT(*) n, AVG(base_price_per_sqft) avg_base,
            ROUND(AVG(base_price_per_sqft) / 10) * 10 AS card_rate
     FROM plots
     WHERE is_active = 1 AND block <> '' AND base_price_per_sqft > 0
     GROUP BY colony_id, block
     HAVING card_rate > 0
     ORDER BY colony_id, block"
) ?: [];

echo 'derived ' . count($rows) . ' colony+block rate(s)' . ($live ? ' (execute)' : ' (dry-run - nothing written)') . ':' . PHP_EOL;

$existsSt = $pdo->prepare("SELECT id FROM colony_block_rates WHERE colony_id = ? AND block = ? AND sector = '' AND phase = '' AND plot_type = 'any' LIMIT 1");
$ins = $pdo->prepare("INSERT INTO colony_block_rates (tenant_id, colony_id, block, sector, phase, plot_type, rate_per_sqft, is_active, notes, created_by, created_at, updated_at)
                      VALUES (1, ?, ?, '', '', 'any', ?, 1, ?, 1, NOW(), NOW())");

$created = 0;
$skipped = 0;
foreach ($rows as $r) {
    $colonyId = (int) $r['colony_id'];
    $block = (string) $r['block'];
    $rate = (float) $r['card_rate'];
    echo "  colony {$colonyId} block {$block}: avg " . round((float) $r['avg_base'], 2) . " over {$r['n']} plot(s) -> card ₹{$rate}" . PHP_EOL;
    if (!$live) {
        continue;
    }
    $existsSt->execute([$colonyId, $block]);
    if ($existsSt->fetch()) {
        $skipped++;
        continue;
    }
    $ins->execute([$colonyId, $block, $rate, 'Derived from stored plot base rates (average, rounded to ₹10) on ' . date('Y-m-d')]);
    $created++;
}
if ($live) {
    echo "created={$created} skipped(existing)={$skipped}" . PHP_EOL;
}
echo 'Done.' . PHP_EOL;
