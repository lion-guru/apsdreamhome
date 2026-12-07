<?php

if (php_sapi_name() !== 'cli') { http_response_code(403); exit('CLI only'); }

/**
 * migrate_disbursement.php — disbursement dual-approval core tables (idempotent).
 *
 * Implements docs/DISBURSEMENT_DESIGN.md §5 (requests / transitions / releases).
 * FKs: transitions/releases -> requests (both BIGINT, types match by design).
 * Links to progress/work-orders/colonies/plots/vendors are indexed columns
 * without FKs in v1 (app-level integrity, per design Phase A caution).
 *
 * Usage: php scripts/migrate_disbursement.php
 */

require __DIR__ . '/../config/bootstrap.php';

$db = App\Core\Database\Database::getInstance();
$pdo = $db->getConnection();

$pdo->exec(
    "CREATE TABLE IF NOT EXISTS disbursement_requests (
        id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
        tenant_id INT UNSIGNED NOT NULL DEFAULT 1,
        disbursement_ref VARCHAR(40) NOT NULL,
        idempotency_key CHAR(64) NOT NULL,
        request_cycle INT NOT NULL DEFAULT 1,
        construction_progress_id BIGINT UNSIGNED NULL,
        work_order_id INT NULL,
        contractor_bill_id INT NULL,
        vendor_id INT NULL,
        colony_id INT NOT NULL,
        plot_id INT NULL,
        stage VARCHAR(50) NOT NULL,
        progress_pct_snapshot DECIMAL(5,2) NULL,
        gross_amount DECIMAL(15,2) NOT NULL,
        retention_amount DECIMAL(15,2) NOT NULL DEFAULT 0,
        tds_amount DECIMAL(15,2) NOT NULL DEFAULT 0,
        other_deductions_amount DECIMAL(15,2) NOT NULL DEFAULT 0,
        net_payable_amount DECIMAL(15,2) NOT NULL,
        currency CHAR(3) NOT NULL DEFAULT 'INR',
        payee_name VARCHAR(255) NOT NULL,
        payee_pan VARCHAR(20) NULL,
        payee_gstin VARCHAR(30) NULL,
        threshold_band VARCHAR(20) NOT NULL,
        required_checker2 TINYINT(1) NOT NULL DEFAULT 0,
        is_band_c INT NOT NULL DEFAULT 0,
        status ENUM('submitted','verified','pending_checker1','pending_checker2','approved_for_payment','returned','rejected','cancelled','released') NOT NULL DEFAULT 'submitted',
        requested_by INT NOT NULL,
        requested_at DATETIME NULL,
        verified_by INT NULL, verified_at DATETIME NULL,
        checker1_by INT NULL, checker1_at DATETIME NULL, checker1_note VARCHAR(1000) NULL,
        checker2_by INT NULL, checker2_at DATETIME NULL, checker2_note VARCHAR(1000) NULL,
        final_by INT NULL, final_at DATETIME NULL, final_note VARCHAR(1000) NULL,
        return_reason VARCHAR(1000) NULL, rejection_reason VARCHAR(1000) NULL,
        evidence_photo_path VARCHAR(500) NULL,
        evidence_photo_sha256 CHAR(64) NULL,
        geo_lat DECIMAL(10,8) NULL, geo_lng DECIMAL(11,8) NULL, geo_accuracy_m DECIMAL(8,1) NULL,
        geo_distance_m DECIMAL(10,1) NULL, geo_note VARCHAR(500) NULL,
        notes TEXT NULL,
        created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        PRIMARY KEY (id),
        UNIQUE KEY uk_disb_ref (tenant_id, disbursement_ref),
        UNIQUE KEY uk_disb_idem (tenant_id, idempotency_key),
        KEY idx_disb_bill (tenant_id, contractor_bill_id),
        KEY idx_disb_status (tenant_id, status),
        KEY idx_disb_colony (tenant_id, colony_id),
        KEY idx_disb_wo (tenant_id, work_order_id),
        KEY idx_disb_maker (tenant_id, requested_by),
        KEY idx_disb_progress (tenant_id, construction_progress_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
);

$pdo->exec(
    "CREATE TABLE IF NOT EXISTS disbursement_transitions (
        id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
        tenant_id INT UNSIGNED NOT NULL DEFAULT 1,
        disbursement_id BIGINT UNSIGNED NOT NULL,
        from_status VARCHAR(40) NULL,
        to_status VARCHAR(40) NOT NULL,
        action VARCHAR(40) NOT NULL,
        actor_id INT NOT NULL,
        actor_role VARCHAR(50) NULL,
        note VARCHAR(1000) NULL,
        ip_address VARCHAR(45) NULL,
        created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (id),
        KEY idx_dt_disb (disbursement_id),
        KEY idx_dt_actor (tenant_id, actor_id),
        CONSTRAINT fk_dt_request FOREIGN KEY (disbursement_id) REFERENCES disbursement_requests (id) ON DELETE RESTRICT
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
);

$pdo->exec(
    "CREATE TABLE IF NOT EXISTS disbursement_releases (
        id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
        tenant_id INT UNSIGNED NOT NULL DEFAULT 1,
        disbursement_id BIGINT UNSIGNED NOT NULL,
        amount DECIMAL(15,2) NOT NULL,
        utr_ref VARCHAR(100) NOT NULL,
        released_by INT NOT NULL,
        released_at DATETIME NOT NULL,
        vendor_payment_id BIGINT UNSIGNED NULL,
        created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (id),
        UNIQUE KEY uk_disb_release_req (disbursement_id),
        UNIQUE KEY uk_disb_release_utr (tenant_id, utr_ref),
        CONSTRAINT fk_drel_request FOREIGN KEY (disbursement_id) REFERENCES disbursement_requests (id) ON DELETE RESTRICT
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
);

echo "disbursement tables ready\n";
