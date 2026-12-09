<?php
/**
 * Migration: Franchise portal v1 — franchises + franchise_applications
 * tables, users.franchise_id, QA franchise seed.
 * Date: 2026-12-09. Owner decisions (same day): Option A scoped partner
 * portal, own-team data boundary, BOTH onboarding paths (admin-create and
 * public apply -> desk approval). Idempotent: CREATE IF NOT EXISTS,
 * column-exists check, seed by natural key.
 */
require_once __DIR__ . '/../../config/bootstrap.php';

$pdo = \App\Core\Database\Database::getInstance()->getConnection();

$pdo->exec("CREATE TABLE IF NOT EXISTS `franchises` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `tenant_id` INT NOT NULL DEFAULT 1,
    `name` VARCHAR(255) NOT NULL,
    `city` VARCHAR(100) NULL,
    `territory` VARCHAR(255) NULL,
    `owner_user_id` INT NULL,
    `commission_terms` TEXT NULL,
    `status` ENUM('active','inactive') NOT NULL DEFAULT 'active',
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_franchises_tenant_status` (`tenant_id`, `status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
echo "franchises table ready\n";

$pdo->exec("CREATE TABLE IF NOT EXISTS `franchise_applications` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `tenant_id` INT NOT NULL DEFAULT 1,
    `firm_name` VARCHAR(255) NOT NULL,
    `contact_person` VARCHAR(120) NULL,
    `email` VARCHAR(190) NULL,
    `phone` VARCHAR(20) NOT NULL,
    `city` VARCHAR(100) NULL,
    `notes` TEXT NULL,
    `status` ENUM('pending','approved','rejected') NOT NULL DEFAULT 'pending',
    `franchise_id` INT NULL,
    `review_notes` VARCHAR(1000) NULL,
    `reviewed_by` INT NULL,
    `reviewed_at` DATETIME NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_franchise_applications_tenant_status` (`tenant_id`, `status`),
    KEY `idx_franchise_applications_phone` (`phone`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
echo "franchise_applications table ready\n";

$cols = $pdo->query("SHOW COLUMNS FROM `users` LIKE 'franchise_id'")->fetchAll(PDO::FETCH_ASSOC);
if (!$cols) {
    $pdo->exec("ALTER TABLE `users` ADD COLUMN `franchise_id` INT NULL DEFAULT NULL AFTER `tenant_id`, ADD KEY `idx_users_franchise` (`franchise_id`)");
    echo "users.franchise_id added\n";
} else {
    echo "users.franchise_id already exists - skipped\n";
}

// QA seed: one franchise, owner = QA seat 129225, team = 129222 + 129223
$qaName = 'QA Franchise (Gorakhpur)';
$s = $pdo->prepare("SELECT id FROM franchises WHERE tenant_id = 1 AND name = ? LIMIT 1");
$s->execute([$qaName]);
$row = $s->fetch(PDO::FETCH_ASSOC);
if ($row) {
    $franchiseId = (int)$row['id'];
    echo "QA franchise already exists id={$franchiseId} - skipped insert\n";
} else {
    $stmt = $pdo->prepare("INSERT INTO franchises (tenant_id, name, city, territory, owner_user_id, commission_terms, status) VALUES (1, ?, 'Gorakhpur', 'Gorakhpur (QA seat)', 129225, 'QA/test terms — replace with real commission agreement before production use', 'active')");
    $stmt->execute([$qaName]);
    $franchiseId = (int)$pdo->lastInsertId();
    echo "INSERTED QA franchise id={$franchiseId}\n";
}
$upd = $pdo->prepare("UPDATE users SET franchise_id = ? WHERE id IN (129225, 129222, 129223) AND franchise_id IS NULL");
$upd->execute([$franchiseId]);
echo "Linked QA users (owner 129225 + team 129222/129223): {$upd->rowCount()} row(s)\n";
echo "Create franchise portal migration completed.\n";
