<?php

/**
 * Migration: add_bhulekh_parcel_index_20261205.php
 * Index for land_parcels.bhulekh_record_id (added by
 * create_bhulekh_system_20261205) — the desk's per-record acquired-area
 * aggregation joins on it. Idempotent: re-run is a safe SKIP.
 */

return [
    'up' => function (PDO $pdo) {
        $dbStmt = $pdo->query("SELECT DATABASE()");
        $db = $dbStmt->fetchColumn();
        $stmt = $pdo->prepare(
            "SELECT COUNT(*) FROM information_schema.statistics
             WHERE table_schema = ? AND table_name = 'land_parcels' AND index_name = 'idx_parcels_bhulekh_record'"
        );
        $stmt->execute([$db]);
        if ((int)$stmt->fetchColumn() > 0) {
            echo "SKIP idx_parcels_bhulekh_record (exists)\n";
            return;
        }
        $pdo->exec("ALTER TABLE land_parcels ADD INDEX idx_parcels_bhulekh_record (bhulekh_record_id)");
        echo "ADD idx_parcels_bhulekh_record\n";
    },
    'down' => function (PDO $pdo) {
        // Index only; drop manually if ever needed.
    },
];
