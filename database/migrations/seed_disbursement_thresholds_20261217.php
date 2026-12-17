<?php
/**
 * Seed disbursement threshold bands into service_configs.
 *
 * The design doc (docs/DISBURSEMENT_DESIGN.md section 5.3, decision D1)
 * proposes Band A <= ₹1,00,000, Band B <= ₹5,00,000, Band C above —
 * deliberately conservative, NO auto-approval at any amount. The
 * service already reads these values from service_configs
 * (service_name='disbursement', keys band_a_max / band_b_max) with
 * identical code defaults, but no DB rows existed, so the governing
 * numbers were invisible (buried in code constants) and not editable
 * without a deploy.
 *
 * This migration seeds the design's own v1 numbers (not the later
 * attached-plan suggestion of ₹2L/₹10L auto-approve, which the design
 * doc explicitly rejects) in the standard emi_policy row shape.
 * bandFor() evaluates net payable at submission and snapshots the
 * band on the request, so later config edits never alter in-flight
 * requests. Idempotent: INSERT IGNORE by (service_name, config_key)
 * unique key (verified in service_configs schema usage).
 *
 * Run: php database/migrations/seed_disbursement_thresholds_20261217.php
 * Owner delegation 2026-12-17 ("apne hisab se dekh lo jo karna hai kar do").
 */
require_once __DIR__ . '/../../config/bootstrap.php';

use App\Core\Database\Database;

$pdo = Database::getInstance()->getConnection();
if ($pdo === null) {
    fwrite(STDERR, "DB connection unavailable.\n");
    exit(1);
}

$rows = [
    ['band_a_max', '100000', 'Band A ceiling (INR, net payable). At/below: verify + checker-1. Design 5.3 / D1.'],
    ['band_b_max', '500000', 'Band B ceiling (INR, net payable). Above: checker-2 + final approver (Band C). Design 5.3 / D1.'],
];

$ins = $pdo->prepare(
    "INSERT IGNORE INTO service_configs
        (tenant_id, service_name, group_name, config_key, config_value, config_type, description, is_secret, created_at, updated_at)
     VALUES (1, 'disbursement', 'disbursement_thresholds', ?, ?, 'number', ?, 0, NOW(), NOW())"
);

foreach ($rows as [$key, $value, $desc]) {
    $ins->execute([$key, $value, $desc]);
    echo ($ins->rowCount() === 1 ? "SEEDED " : "SKIP(es) ") . $key . "=" . $value . "\n";
}

$check = $pdo->query(
    "SELECT config_key, config_value FROM service_configs
      WHERE service_name = 'disbursement' AND config_key IN ('band_a_max', 'band_b_max')
      ORDER BY config_key"
)->fetchAll(PDO::FETCH_ASSOC);
echo "READBACK: " . json_encode($check) . "\n";
echo "DONE\n";
