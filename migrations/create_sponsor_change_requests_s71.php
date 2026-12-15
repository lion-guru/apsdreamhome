<?php

/**
 * Migration: create_sponsor_change_requests_s71.php
 * ============================================================
 * Sponsor (upline) is NEVER changed silently or self-service. Every
 * transfer is a reasoned request (category + free-text reason, minimum
 * length enforced in SponsorChangeService) that an admin must approve;
 * execution moves the requester's whole subtree and recomputes sponsor
 * counters in one transaction. This table is also the permanent audit
 * trail of who moved, from whom, to whom, why, and who approved it.
 *
 * Anti-poaching safeguards enforced in the service layer:
 *  - one pending request per user
 *  - 30-day cooldown after a rejection, 90-day gap after an approved change
 *  - target sponsor must be active, not self, not a descendant (cycle check)
 *  - correction category ('wrong_code_at_registration') usable only before
 *    any approved change has happened
 *
 * Idempotent: re-run is a safe SKIP.
 */

use App\Core\Database\Database;

return [
    'up' => function (PDO $pdo) {
        $existing = (int)$pdo->query("
            SELECT COUNT(*) FROM information_schema.tables
            WHERE table_schema = DATABASE()
              AND table_name = 'sponsor_change_requests'
        ")->fetchColumn();

        if ($existing > 0) {
            echo "  sponsor_change_requests already exists — SKIP\n";
            return;
        }

        $pdo->exec("
            CREATE TABLE IF NOT EXISTS `sponsor_change_requests` (
                `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
                `tenant_id` int(10) unsigned NOT NULL DEFAULT 1,
                `user_id` bigint(20) unsigned NOT NULL,
                `from_sponsor_id` bigint(20) unsigned DEFAULT NULL,
                `from_sponsor_code` varchar(20) DEFAULT NULL,
                `to_sponsor_id` bigint(20) unsigned NOT NULL,
                `to_sponsor_code` varchar(20) NOT NULL,
                `category` varchar(50) NOT NULL,
                `reason` text NOT NULL,
                `status` enum('pending','approved','rejected','cancelled') NOT NULL DEFAULT 'pending',
                `reviewed_by` bigint(20) unsigned DEFAULT NULL,
                `review_note` varchar(500) DEFAULT NULL,
                `reviewed_at` timestamp NULL DEFAULT NULL,
                `executed_at` timestamp NULL DEFAULT NULL,
                `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
                `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
                PRIMARY KEY (`id`),
                KEY `idx_scr_user_status` (`user_id`,`status`),
                KEY `idx_scr_status_created` (`status`,`created_at`),
                KEY `idx_scr_to_sponsor` (`to_sponsor_id`),
                KEY `idx_scr_tenant` (`tenant_id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        ");

        echo "  sponsor_change_requests table created\n";
    },

    'down' => function (PDO $pdo) {
        $pdo->exec("DROP TABLE IF EXISTS `sponsor_change_requests`");
        echo "  sponsor_change_requests table dropped\n";
    },
];
