<?php
/**
 * Seed the interest-free plot-EMI switch (2026-12-22)
 *
 * emi_policy.plot_emi_interest_free = 0 (OFF). The owner approved the scheme;
 * flipping this to 1 enables it for schedules generated afterwards. Existing
 * schedules are never rebuilt automatically.
 *
 * Idempotent.
 */

require_once __DIR__ . '/../../config/bootstrap.php';

use App\Core\Database\Database;

$pdo = Database::getInstance()->getConnection();

$exists = $pdo->query("SELECT id FROM service_configs WHERE service_name = 'emi_policy' AND group_name = 'emi_policy' AND config_key = 'plot_emi_interest_free' AND tenant_id = 1 LIMIT 1")->fetchColumn();
if ($exists) {
    echo "plot_emi_interest_free already exists (#{$exists})\n";
    exit(0);
}

$stmt = $pdo->prepare("INSERT INTO service_configs (tenant_id, service_name, group_name, config_key, config_value, is_secret, created_at) VALUES (1, 'emi_policy', 'emi_policy', 'plot_emi_interest_free', '0', 0, NOW())");
$stmt->execute();
echo "seeded plot_emi_interest_free = 0 (#" . $pdo->lastInsertId() . ")\n";
