<?php
/**
 * Seed the cancellation slab policy (2026-12-22)
 *
 * One source of truth for the cancellation deduction tiers, read by
 * App\Services\Finance\CancellationPolicyService. Editing these rows (admin
 * service-configs) changes the statement, cancel form, customer cancel page
 * and public policy table together - no code change.
 *
 * Current owner-confirmed slab: 25 / 20 / 15 / 10 / 5 % by booking age.
 * Idempotent.
 */

require_once __DIR__ . '/../../config/bootstrap.php';

use App\Core\Database\Database;

$pdo = Database::getInstance()->getConnection();

$rows = [
    'slab_tiers' => json_encode([
        ['label' => 'Within 1 year', 'pct' => 25, 'max_days' => 365],
        ['label' => '1 - 2 years', 'pct' => 20, 'max_days' => 730],
        ['label' => '2 - 3 years', 'pct' => 15, 'max_days' => 1095],
        ['label' => '3 - 5 years', 'pct' => 10, 'max_days' => 1825],
        ['label' => 'More than 5 years', 'pct' => 5, 'max_days' => null],
    ], JSON_UNESCAPED_UNICODE),
    'policy_version' => '2026-12-22',
    'effective_from' => '2026-12-22',
];

foreach ($rows as $key => $value) {
    $exists = $pdo->prepare("SELECT id FROM service_configs WHERE group_name = 'cancellation_policy' AND config_key = ? AND tenant_id = 1 LIMIT 1");
    $exists->execute([$key]);
    if ($exists->fetchColumn()) {
        echo "{$key} already exists\n";
        continue;
    }
    $stmt = $pdo->prepare("INSERT INTO service_configs (tenant_id, service_name, group_name, config_key, config_value, is_secret, created_at) VALUES (1, 'cancellation_policy', 'cancellation_policy', ?, ?, 0, NOW())");
    $stmt->execute([$key, $value]);
    echo "seeded {$key}\n";
}
