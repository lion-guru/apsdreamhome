<?php
// Idempotent: equipment inventory (tools/devices issued to staff).
// Follows the create_*_table.php convention: bootstrap via config,
// Database singleton (env-aware credentials), CREATE TABLE IF NOT EXISTS.
// The CI migration runner (tests/migrate.php) picks this up via its
// scripts/create_*.php glob on fresh databases.
require_once __DIR__ . '/../config/bootstrap.php';
$db = \App\Core\Database\Database::getInstance();
try {
    $db->execute("
        CREATE TABLE IF NOT EXISTS equipment_inventory (
            id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            tenant_id INT UNSIGNED NOT NULL DEFAULT 1,
            name VARCHAR(150) NOT NULL,
            category VARCHAR(80) NULL,
            serial_no VARCHAR(80) NULL,
            status ENUM('available','assigned','maintenance','retired') NOT NULL DEFAULT 'available',
            assigned_to BIGINT UNSIGNED NULL,
            assigned_at DATETIME NULL,
            condition_notes VARCHAR(255) NULL,
            created_by INT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            KEY idx_tenant_status (tenant_id, status),
            KEY idx_assigned (assigned_to)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");
    echo "equipment_inventory table created/verified\n";
} catch (\Throwable $e) {
    echo "ERR: " . $e->getMessage() . "\n";
    exit(1);
}
