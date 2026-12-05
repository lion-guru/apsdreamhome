<?php

/**
 * Migration: create_bhulekh_system_20261205.php
 * ============================================================
 * Bhulekh auto-fetch system (owner order 2026-12-05):
 *  - bhulekh_records : per-gata CACHE of land-record data fetched from
 *    UP Bhulekh (or manually uploaded), plus honest "candidate" rows for
 *    sequence-neighbour gatas that are NOT yet fetched. A candidate is
 *    never presented as verified data.
 *  - bhulekh_fetch_jobs : queue of fetch requests handled by
 *    scripts/bhulekh_worker.php + scripts/bhulekh_fetch.mjs.
 *  - land_parcels gains partial-acquisition columns: a farmer often sells
 *    only PART of a gata, so total gata area (bhulekh rakba) and the area
 *    actually acquired/shares bought are tracked separately.
 *
 * Additive-only + idempotent: re-run is a safe SKIP.
 */

return [
    'up' => function (PDO $pdo) {
        $dbStmt = $pdo->query("SELECT DATABASE()");
        $db = $dbStmt->fetchColumn();

        $colExists = function (string $table, string $col) use ($pdo, $db): bool {
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = ? AND table_name = ? AND column_name = ?");
            $stmt->execute([$db, $table, $col]);
            return (int)$stmt->fetchColumn() > 0;
        };
        $tableExists = function (string $table) use ($pdo, $db): bool {
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = ? AND table_name = ?");
            $stmt->execute([$db, $table]);
            return (int)$stmt->fetchColumn() > 0;
        };

        if (!$tableExists('bhulekh_records')) {
            $pdo->exec("CREATE TABLE bhulekh_records (
                id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                tenant_id INT UNSIGNED NOT NULL DEFAULT 1,
                colony_id INT NULL DEFAULT NULL,
                district VARCHAR(100) NOT NULL DEFAULT '',
                tehsil VARCHAR(100) NOT NULL DEFAULT '',
                village VARCHAR(150) NOT NULL DEFAULT '',
                gata_number VARCHAR(50) NOT NULL DEFAULT '',
                fasli_year VARCHAR(20) NOT NULL DEFAULT '',
                khata_number VARCHAR(50) NULL DEFAULT NULL,
                khatauni_no VARCHAR(50) NULL DEFAULT NULL,
                total_area_acres DECIMAL(10,4) NULL DEFAULT NULL,
                total_area_sqft DECIMAL(14,2) NULL DEFAULT NULL,
                lagan VARCHAR(50) NULL DEFAULT NULL,
                owners_json TEXT NULL,
                mutation_status VARCHAR(100) NULL DEFAULT NULL,
                source ENUM('candidate','bhulekh_auto','manual_upload','manual_entry') NOT NULL DEFAULT 'candidate',
                relation_type VARCHAR(50) NULL DEFAULT NULL,
                related_gata VARCHAR(50) NULL DEFAULT NULL,
                fetch_status ENUM('candidate','queued','awaiting_captcha','fetching','fetched','parsed','failed','verified') NOT NULL DEFAULT 'candidate',
                evidence_path VARCHAR(500) NULL DEFAULT NULL,
                raw_json LONGTEXT NULL,
                last_error TEXT NULL,
                fetched_at DATETIME NULL DEFAULT NULL,
                verified_at DATETIME NULL DEFAULT NULL,
                verified_by INT NULL DEFAULT NULL,
                notes TEXT NULL,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                UNIQUE KEY uq_bhulekh_tenant_gata (tenant_id, district, tehsil, village, gata_number, fasli_year),
                KEY idx_bhulekh_colony (colony_id),
                KEY idx_bhulekh_status (fetch_status),
                KEY idx_bhulekh_gata (gata_number)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
            echo "CREATE bhulekh_records\n";
        } else {
            echo "SKIP bhulekh_records (exists)\n";
        }

        if (!$tableExists('bhulekh_fetch_jobs')) {
            $pdo->exec("CREATE TABLE bhulekh_fetch_jobs (
                id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                tenant_id INT UNSIGNED NOT NULL DEFAULT 1,
                record_id BIGINT UNSIGNED NULL DEFAULT NULL,
                colony_id INT NULL DEFAULT NULL,
                district VARCHAR(100) NOT NULL DEFAULT '',
                tehsil VARCHAR(100) NOT NULL DEFAULT '',
                village VARCHAR(150) NOT NULL DEFAULT '',
                gata_number VARCHAR(50) NOT NULL DEFAULT '',
                fasli_year VARCHAR(20) NOT NULL DEFAULT '',
                mode ENUM('auto','manual_upload','candidate_seed') NOT NULL DEFAULT 'auto',
                status ENUM('queued','awaiting_captcha','running','succeeded','failed','cancelled') NOT NULL DEFAULT 'queued',
                requested_by INT NULL DEFAULT NULL,
                evidence_path VARCHAR(500) NULL DEFAULT NULL,
                output_json_path VARCHAR(500) NULL DEFAULT NULL,
                error_message TEXT NULL,
                started_at DATETIME NULL DEFAULT NULL,
                finished_at DATETIME NULL DEFAULT NULL,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                KEY idx_bhulekh_jobs_status (status),
                KEY idx_bhulekh_jobs_record (record_id),
                KEY idx_bhulekh_jobs_colony (colony_id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
            echo "CREATE bhulekh_fetch_jobs\n";
        } else {
            echo "SKIP bhulekh_fetch_jobs (exists)\n";
        }

        $addCol = function (string $table, string $col, string $def) use ($pdo, $colExists): void {
            if ($colExists($table, $col)) {
                echo "SKIP $table.$col (exists)\n";
                return;
            }
            $pdo->exec("ALTER TABLE `$table` ADD COLUMN `$col` $def");
            echo "ADD $table.$col $def\n";
        };

        // Partial-gata support on the existing parcel row: the parcel is the
        // company's acquired interest; bhulekh_records carries the full gata.
        $addCol('land_parcels', 'bhulekh_record_id', 'bigint unsigned NULL DEFAULT NULL');
        $addCol('land_parcels', 'total_gata_area_acres', 'decimal(10,4) NULL DEFAULT NULL');
        $addCol('land_parcels', 'acquired_area_acres', 'decimal(10,4) NULL DEFAULT NULL');
        $addCol('land_parcels', 'acquired_area_sqft', 'decimal(14,2) NULL DEFAULT NULL');
        $addCol('land_parcels', 'share_pct', 'decimal(6,2) NULL DEFAULT NULL');
    },
    'down' => function (PDO $pdo) {
        // Additive-only system; dropping would lose fetched evidence cache.
        // Manual rollback: DROP TABLE bhulekh_fetch_jobs; DROP TABLE bhulekh_records;
        // (and drop the five land_parcels columns) only on explicit owner order.
    },
];
