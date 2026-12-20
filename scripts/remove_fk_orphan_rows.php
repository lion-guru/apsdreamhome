<?php

if (php_sapi_name() !== 'cli') { http_response_code(403); exit('CLI only'); }

/**
 * remove_fk_orphan_rows.php — delete child rows whose FK value matches no parent row.
 *
 * Enumerates every FK constraint in information_schema.KEY_COLUMN_USAGE
 * (deduped, same key as db_integrity_check.php section 3b) and deletes
 * child rows where the FK value is non-null and matches no parent row.
 * Dry-run by default; --execute deletes.
 *
 * Usage:
 *   php scripts/remove_fk_orphan_rows.php            (dry-run report)
 *   php scripts/remove_fk_orphan_rows.php --execute  (delete the listed orphans)
 */

require __DIR__ . '/../config/bootstrap.php';

use App\Core\Database\Database;

$execute = in_array('--execute', $argv ?? [], true);

$db = Database::getInstance();
$pdo = $db->getConnection();

echo $execute ? "=== FK ORPHAN REMOVAL (EXECUTE) ===\n" : "=== FK ORPHAN REMOVAL (DRY-RUN) ===\n";

// Enumerate FKs (deduped the same way as db_integrity_check.php 3b)
$stmt = $pdo->query(
    "SELECT TABLE_NAME, COLUMN_NAME, REFERENCED_TABLE_NAME, REFERENCED_COLUMN_NAME
     FROM information_schema.KEY_COLUMN_USAGE
     WHERE TABLE_SCHEMA = 'apsdreamhome'
     AND REFERENCED_TABLE_NAME IS NOT NULL"
);
$fks = $stmt->fetchAll(PDO::FETCH_ASSOC);
$seen = [];
$fks = array_values(array_filter($fks, function ($fk) use (&$seen) {
    $key = $fk['TABLE_NAME'] . '|' . $fk['COLUMN_NAME'] . '|' . $fk['REFERENCED_TABLE_NAME'] . '|' . ($fk['REFERENCED_COLUMN_NAME'] ?? '');
    if (isset($seen[$key])) {
        return false;
    }
    $seen[$key] = true;
    return true;
}));

// Phase 1: count orphans per constraint (before any delete, so the report
// reflects the full pre-cleanup state even if one row has two broken FKs)
$targets = [];
foreach ($fks as $fk) {
    $child = $fk['TABLE_NAME'];
    $childCol = $fk['COLUMN_NAME'];
    $parent = $fk['REFERENCED_TABLE_NAME'];
    $parentCol = $fk['REFERENCED_COLUMN_NAME'] ?? 'id';

    $sql = sprintf(
        'SELECT COUNT(*) FROM `%s` t LEFT JOIN `%s` r ON t.`%s` = r.`%s` WHERE t.`%s` IS NOT NULL AND r.`%s` IS NULL',
        $child,
        $parent,
        $childCol,
        $parentCol,
        $childCol,
        $parentCol
    );
    try {
        $stmt = $pdo->query($sql);
        $count = (int)$stmt->fetchColumn();
    } catch (\Throwable $e) {
        echo "   SKIP: {$child}.{$childCol} -> {$parent}.{$parentCol} (query failed)\n";
        continue;
    }
    if ($count > 0) {
        echo "   {$count} orphaned: {$child}.{$childCol} -> {$parent}.{$parentCol}\n";
        $targets[] = [$child, $childCol, $parent, $parentCol, $count];
    }
}

$total = array_sum(array_column($targets, 4));
echo "Total orphaned rows: $total\n";

// Phase 2: delete (only with --execute)
if ($execute) {
    foreach ($targets as [$child, $childCol, $parent, $parentCol, $count]) {
        $delSql = sprintf(
            'DELETE t FROM `%s` t LEFT JOIN `%s` r ON t.`%s` = r.`%s` WHERE t.`%s` IS NOT NULL AND r.`%s` IS NULL',
            $child,
            $parent,
            $childCol,
            $parentCol,
            $childCol,
            $parentCol
        );
        $pdo->exec($delSql);
    }
    echo "=== FK ORPHAN REMOVAL (EXECUTE) done\n";
} else {
    echo "=== FK ORPHAN REMOVAL (DRY-RUN) done (re-run with --execute)\n";
}
