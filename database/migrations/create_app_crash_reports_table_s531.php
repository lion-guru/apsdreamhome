<?php
/**
 * Create app_crash_reports table for mobile app crash reporting.
 * Idempotent: CREATE TABLE IF NOT EXISTS. Safe to re-run.
 */
require_once 'config/bootstrap.php';

$pdo = \App\Core\Database\Database::getInstance()->getConnection();

$pdo->exec("
    CREATE TABLE IF NOT EXISTS `app_crash_reports` (
        `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
        `tenant_id` INT UNSIGNED NOT NULL DEFAULT 1,
        `user_id` BIGINT UNSIGNED NULL DEFAULT NULL,
        `device_id` VARCHAR(255) NULL DEFAULT NULL,
        `app_version` VARCHAR(50) NULL DEFAULT NULL,
        `platform` VARCHAR(50) NULL DEFAULT NULL,
        `os_version` VARCHAR(100) NULL DEFAULT NULL,
        `device_model` VARCHAR(100) NULL DEFAULT NULL,
        `error_type` VARCHAR(50) NULL DEFAULT NULL,
        `error_message` TEXT NULL DEFAULT NULL,
        `stack_trace` LONGTEXT NULL DEFAULT NULL,
        `error_context` VARCHAR(255) NULL DEFAULT NULL,
        `occurred_at` DATETIME NULL DEFAULT NULL,
        `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (`id`),
        KEY `idx_tenant` (`tenant_id`),
        KEY `idx_user` (`user_id`),
        KEY `idx_platform` (`platform`),
        KEY `idx_created_at` (`created_at`),
        KEY `idx_error_type` (`error_type`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci
");

echo "app_crash_reports table ready.\n";
