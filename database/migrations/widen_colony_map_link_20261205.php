<?php

/**
 * Migration: widen_colony_map_link_20261205.php
 * ============================================================
 * colonies.map_link is varchar(500), too short for full Google Place
 * URLs (owner-supplied place links for Suryoday Colony / Raghunath
 * Nagri are ~330-510 chars; the Suryoday link exceeds 500 and its
 * UPDATE failed with 1406 on 2026-12-05). Widen to varchar(1000).
 * Additive-only widening, idempotent: re-run is a safe SKIP.
 */

return [
    'up' => function (PDO $pdo) {
        $dbStmt = $pdo->query("SELECT DATABASE()");
        $db = $dbStmt->fetchColumn();

        $stmt = $pdo->prepare("SELECT COLUMN_TYPE FROM information_schema.columns WHERE table_schema = ? AND table_name = 'colonies' AND column_name = 'map_link'");
        $stmt->execute([$db]);
        $type = (string)$stmt->fetchColumn();
        if (preg_match('/varchar\((\d+)\)/i', $type, $m) && (int)$m[1] >= 1000) {
            echo "SKIP colonies.map_link already $type\n";
            return;
        }
        $pdo->exec("ALTER TABLE `colonies` MODIFY `map_link` varchar(1000) NULL DEFAULT NULL");
        echo "WIDEN colonies.map_link $type -> varchar(1000)\n";
    },
    'down' => function (PDO $pdo) {
        // Widening only; narrowing back could truncate stored place URLs.
    },
];
