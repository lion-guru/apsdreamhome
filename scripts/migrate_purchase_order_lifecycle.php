<?php

if (php_sapi_name() !== 'cli') { http_response_code(403); exit('CLI only'); }

/**
 * migrate_purchase_order_lifecycle.php — PO lifecycle hardening (idempotent).
 *
 * Backlog R2-23: purchase_orders/items already exist (0 rows live-checked
 * 2026-12-07, no duplicate order_numbers). This widens the status ENUM to
 * the full lifecycle, adds ordered/closed audit columns, a unique
 * (tenant_id, order_number) key, and the append-only transitions trail
 * (mirrors disbursement_transitions). Legacy 'pending' stays as the
 * pre-approval alias; new creates land in 'draft'.
 *
 * Usage: php scripts/migrate_purchase_order_lifecycle.php
 */

require __DIR__ . '/../config/bootstrap.php';

$db = App\Core\Database\Database::getInstance();
$pdo = $db->getConnection();
$hasColumn = static function (string $table, string $column) use ($pdo): bool {
    return (int) $pdo->query(
        "SELECT COUNT(*) FROM information_schema.COLUMNS
         WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = '" . $table . "' AND COLUMN_NAME = '" . $column . "'"
    )->fetchColumn() > 0;
};
$hasIndex = static function (string $table, string $index) use ($pdo): bool {
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND INDEX_NAME = ?");
    $stmt->execute([$table, $index]);
    return (int) $stmt->fetchColumn() > 0;
};

$pdo->exec("ALTER TABLE purchase_orders MODIFY status ENUM('draft','pending','approved','ordered','received','closed','cancelled') NOT NULL DEFAULT 'pending'");
echo "status enum widened\n";

foreach ([
    'ordered_by' => "ADD COLUMN ordered_by INT NULL",
    'ordered_at' => "ADD COLUMN ordered_at DATETIME NULL",
    'closed_by' => "ADD COLUMN closed_by INT NULL",
    'closed_at' => "ADD COLUMN closed_at DATETIME NULL",
    'cancel_reason' => "ADD COLUMN cancel_reason VARCHAR(1000) NULL",
    'approval_note' => "ADD COLUMN approval_note VARCHAR(1000) NULL",
] as $column => $definition) {
    if (!$hasColumn('purchase_orders', $column)) {
        $pdo->exec("ALTER TABLE purchase_orders " . $definition);
        echo "added $column\n";
    }
}

if (!$hasIndex('purchase_orders', 'uk_po_number')) {
    $pdo->exec("ALTER TABLE purchase_orders ADD UNIQUE KEY uk_po_number (tenant_id, order_number)");
    echo "added uk_po_number\n";
}
if (!$hasIndex('purchase_orders', 'idx_po_status')) {
    $pdo->exec("ALTER TABLE purchase_orders ADD KEY idx_po_status (tenant_id, status)");
    echo "added idx_po_status\n";
}
if (!$hasIndex('purchase_orders', 'idx_po_colony')) {
    $pdo->exec("ALTER TABLE purchase_orders ADD KEY idx_po_colony (tenant_id, colony_id)");
    echo "added idx_po_colony\n";
}

$pdo->exec(
    "CREATE TABLE IF NOT EXISTS purchase_order_transitions (
        id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
        tenant_id INT UNSIGNED NOT NULL DEFAULT 1,
        purchase_order_id INT UNSIGNED NOT NULL,
        from_status VARCHAR(40) NULL,
        to_status VARCHAR(40) NOT NULL,
        action VARCHAR(40) NOT NULL,
        actor_id INT NOT NULL,
        actor_role VARCHAR(50) NULL,
        note VARCHAR(1000) NULL,
        ip_address VARCHAR(45) NULL,
        created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (id),
        KEY idx_pot_po (purchase_order_id),
        KEY idx_pot_actor (tenant_id, actor_id),
        CONSTRAINT fk_pot_po FOREIGN KEY (purchase_order_id) REFERENCES purchase_orders (id) ON DELETE RESTRICT
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
);

echo "purchase_order_transitions ready\n";
