<?php
/**
 * Clear dangling parent/sponsor references in mlm_network_tree (2026-12-22)
 *
 * One node (associate 78) points to user 77, who no longer exists. A dangling
 * parent makes the node unreachable as a child anyway; storing NULL is the
 * honest representation. The affected rows are dumped to backups/db first.
 *
 * Idempotent.
 */

require_once __DIR__ . '/../../config/bootstrap.php';

use App\Core\Database\Database;

$pdo = Database::getInstance()->getConnection();

$rows = $pdo->query(
    "SELECT mnt.* FROM mlm_network_tree mnt
      WHERE (mnt.parent_id IS NOT NULL AND NOT EXISTS (SELECT 1 FROM users p WHERE p.id = mnt.parent_id))
         OR (mnt.sponsor_id IS NOT NULL AND NOT EXISTS (SELECT 1 FROM users s WHERE s.id = mnt.sponsor_id))"
)->fetchAll(PDO::FETCH_ASSOC) ?: [];

if ($rows === []) {
    echo "no dangling references - nothing to do\n";
    exit(0);
}
echo "rows with dangling references: " . count($rows) . "\n";

$dir = dirname(__DIR__, 2) . '/backups/db';
if (!is_dir($dir)) {
    mkdir($dir, 0775, true);
}
$backup = $dir . '/dangling_mlm_tree_refs_' . date('Ymd_His') . '.json';
file_put_contents($backup, json_encode($rows, JSON_PRETTY_PRINT));
echo "backup: " . basename($backup) . "\n";

$ids = implode(',', array_map(static fn($r) => (int)$r['id'], $rows));
$pdo->beginTransaction();
try {
    $pdo->exec("
        UPDATE mlm_network_tree mnt
           SET mnt.parent_id = CASE WHEN mnt.parent_id IS NOT NULL AND NOT EXISTS (SELECT 1 FROM users p WHERE p.id = mnt.parent_id) THEN NULL ELSE mnt.parent_id END,
               mnt.sponsor_id = CASE WHEN mnt.sponsor_id IS NOT NULL AND NOT EXISTS (SELECT 1 FROM users s WHERE s.id = mnt.sponsor_id) THEN NULL ELSE mnt.sponsor_id END
         WHERE mnt.id IN ({$ids})
    ");
    $left = (int)$pdo->query(
        "SELECT COUNT(*) FROM mlm_network_tree mnt
          WHERE (mnt.parent_id IS NOT NULL AND NOT EXISTS (SELECT 1 FROM users p WHERE p.id = mnt.parent_id))
             OR (mnt.sponsor_id IS NOT NULL AND NOT EXISTS (SELECT 1 FROM users s WHERE s.id = mnt.sponsor_id))"
    )->fetchColumn();
    if ($left !== 0) {
        throw new RuntimeException("dangling references remain: {$left}");
    }
    $pdo->commit();
    echo "cleared references on " . count($rows) . " row(s)\n";
} catch (\Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    echo "ROLLED BACK: " . $e->getMessage() . "\n";
    exit(1);
}
