<?php
/**
 * Migration: Add adjustment_ledger_id to commission_disputes
 * Tracks the commission ledger entry posted when a dispute is approved/rejected.
 */
require_once __DIR__ . '/../config/bootstrap_cli.php';

use App\Core\Database\Database;

$db = Database::getInstance();
$pdo = $db->getConnection();

// Check if column already exists
$cols = $pdo->query("SHOW COLUMNS FROM commission_disputes")->fetchAll(PDO::FETCH_COLUMN);
if (in_array('adjustment_ledger_id', $cols)) {
    echo "Column adjustment_ledger_id already exists in commission_disputes. Skipping.\n";
    exit(0);
}

$pdo->exec("ALTER TABLE commission_disputes ADD COLUMN adjustment_ledger_id BIGINT UNSIGNED NULL AFTER ledger_id");
echo "Added adjustment_ledger_id column to commission_disputes.\n";

// Verify
$cols = $pdo->query("SHOW COLUMNS FROM commission_disputes WHERE Field = 'adjustment_ledger_id'")->fetch();
if ($cols) {
    echo "Verification OK: adjustment_ledger_id added.\n";
} else {
    echo "ERROR: Column not found after migration.\n";
    exit(1);
}
