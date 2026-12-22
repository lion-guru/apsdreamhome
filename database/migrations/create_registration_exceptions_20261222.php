<?php
/**
 * Registration exception approvals (2026-12-22)
 *
 * Registration is normally blocked until a booking is fully paid. In special
 * cases the owner (admin / C-suite / director) may allow it before full
 * payment - that decision must be recorded with who requested, who approved,
 * their role and the reason, so responsibility is traceable later.
 *
 * Idempotent.
 */

require_once __DIR__ . '/../../config/bootstrap.php';

use App\Core\Database\Database;

$pdo = Database::getInstance()->getConnection();

if ($pdo->query("SHOW TABLES LIKE 'registration_exceptions'")->fetchColumn()) {
    echo "registration_exceptions already exists\n";
    exit(0);
}

$pdo->exec("
CREATE TABLE `registration_exceptions` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` int(10) unsigned NOT NULL DEFAULT 1,
  `booking_id` bigint(20) unsigned NOT NULL,
  `requested_by` bigint(20) unsigned DEFAULT NULL,
  `requested_role` varchar(50) DEFAULT NULL,
  `reason` text NOT NULL,
  `amount_due` decimal(15,2) NOT NULL DEFAULT 0.00,
  `status` enum('pending','approved','rejected','used') NOT NULL DEFAULT 'pending',
  `approved_by` bigint(20) unsigned DEFAULT NULL,
  `approver_role` varchar(50) DEFAULT NULL,
  `approved_at` datetime DEFAULT NULL,
  `rejected_by` bigint(20) unsigned DEFAULT NULL,
  `rejected_at` datetime DEFAULT NULL,
  `rejection_reason` text DEFAULT NULL,
  `used_at` datetime DEFAULT NULL,
  `used_by` bigint(20) unsigned DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_reg_exc_booking` (`booking_id`, `status`),
  KEY `idx_reg_exc_tenant` (`tenant_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci
");

echo "registration_exceptions created\n";
