<?php
// Migration: receipt/message delivery proof log
// Run: php database/migrations/create_receipt_delivery_logs_20270102.php

require_once __DIR__ . '/../../config/bootstrap.php';

use App\Core\Database\Database;

try {
    $db = Database::getInstance();
    $pdo = $db->getConnection();
    $pdo->exec("CREATE TABLE IF NOT EXISTS receipt_delivery_logs (
        id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        tenant_id INT UNSIGNED NULL,
        channel VARCHAR(30) NOT NULL DEFAULT 'whatsapp',
        recipient VARCHAR(120) NULL,
        subject VARCHAR(190) NULL,
        message TEXT NULL,
        reference_type VARCHAR(60) NULL,
        reference_id BIGINT UNSIGNED NULL,
        status VARCHAR(30) NOT NULL DEFAULT 'queued',
        provider_response TEXT NULL,
        created_by INT UNSIGNED NULL,
        created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        INDEX idx_rdl_ref (reference_type, reference_id),
        INDEX idx_rdl_tenant (tenant_id),
        INDEX idx_rdl_created (created_at)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    echo "OK: receipt_delivery_logs ready\n";
} catch (Throwable $e) {
    echo "ERROR: " . $e->getMessage() . "\n";
    exit(1);
}
