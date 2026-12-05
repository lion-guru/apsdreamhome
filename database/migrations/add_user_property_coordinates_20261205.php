<?php

/**
 * Migration: add_user_property_coordinates_20261205.php
 * ============================================================
 * Owner/posted listings (user_properties) had NO latitude/longitude
 * columns, so the map picker + GPS buttons on the posting form filled
 * fields that were then discarded — a property's location could never
 * be saved or shown on the public detail page (2026-12-05).
 *
 * Additive-only: two nullable decimal(10,8) columns, same type/shape as
 * colonies.latitude/longitude and properties.latitude/longitude.
 * Idempotent: re-run is a safe SKIP.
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
        $addCol = function (string $table, string $col, string $def) use ($pdo, $colExists): void {
            if ($colExists($table, $col)) {
                echo "SKIP $table.$col (exists)\n";
                return;
            }
            $pdo->exec("ALTER TABLE `$table` ADD COLUMN `$col` $def");
            echo "ADD $table.$col $def\n";
        };

        $addCol('user_properties', 'latitude', 'decimal(10,8) NULL DEFAULT NULL');
        $addCol('user_properties', 'longitude', 'decimal(10,8) NULL DEFAULT NULL');
    },
    'down' => function (PDO $pdo) {
        // Additive-only migration; rollback would drop owner pins — use
        // ALTER TABLE user_properties DROP COLUMN latitude/longitude manually if ever needed.
    },
];
