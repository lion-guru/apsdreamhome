<?php
/**
 * Remove phantom mlm_network_tree rows (2026-12-22)
 *
 * 42 tree rows had an associate_id that exists in no users row (and no
 * associate_profiles / associates row either) - seed/demo leftovers. The
 * script first proves that no real user is a descendant of any phantom node,
 * dumps the rows to backups/db, deletes them in a transaction and verifies.
 *
 * Idempotent: exits when no phantom rows remain.
 */

require_once __DIR__ . '/../../config/bootstrap.php';

use App\Core\Database\Database;

$pdo = Database::getInstance()->getConnection();

$rows = $pdo->query(
    "SELECT mnt.* FROM mlm_network_tree mnt
      WHERE NOT EXISTS (SELECT 1 FROM users u WHERE u.id = mnt.associate_id)
      ORDER BY mnt.id"
)->fetchAll(PDO::FETCH_ASSOC) ?: [];

if ($rows === []) {
    echo "no phantom rows - nothing to do\n";
    exit(0);
}
echo "phantom rows: " . count($rows) . "\n";

// --- Safety: no real user may be a descendant of a phantom node -----------
$all = $pdo->query("SELECT associate_id, parent_id FROM mlm_network_tree")->fetchAll(PDO::FETCH_ASSOC) ?: [];
$real = array_flip(array_map('intval', $pdo->query("SELECT id FROM users")->fetchAll(PDO::FETCH_COLUMN)));
$children = [];
foreach ($all as $r) {
    $children[(int)$r['parent_id']][] = (int)$r['associate_id'];
}
$isPhantom = static fn(int $aid): bool => !isset($real[$aid]);
$realDescendants = function (int $aid) use (&$realDescendants, $children, $isPhantom): int {
    $n = 0;
    foreach ($children[$aid] ?? [] as $child) {
        if (!$isPhantom($child)) {
            $n++;
        }
        $n += $realDescendants($child);
    }
    return $n;
};
$unsafe = 0;
foreach ($rows as $r) {
    $aid = (int)$r['associate_id'];
    if ($realDescendants($aid) > 0) {
        $unsafe++;
        echo "  REFUSED candidate {$aid}: has real descendants\n";
    }
}
if ($unsafe > 0) {
    echo "aborted - phantom nodes with real descendants must be reparented first\n";
    exit(1);
}

// --- Backup -----------------------------------------------------------------
$dir = dirname(__DIR__, 2) . '/backups/db';
if (!is_dir($dir)) {
    mkdir($dir, 0775, true);
}
$backup = $dir . '/phantom_mlm_tree_' . date('Ymd_His') . '.json';
file_put_contents($backup, json_encode($rows, JSON_PRETTY_PRINT));
echo "backup: " . basename($backup) . "\n";

// --- Delete + verify ----------------------------------------------------------
$ids = implode(',', array_map(static fn($r) => (int)$r['id'], $rows));
$beforeTotal = (int)$pdo->query("SELECT COUNT(*) FROM mlm_network_tree")->fetchColumn();

$pdo->beginTransaction();
try {
    $deleted = $pdo->exec("DELETE FROM mlm_network_tree WHERE id IN ({$ids})");
    $left = (int)$pdo->query(
        "SELECT COUNT(*) FROM mlm_network_tree mnt
          WHERE NOT EXISTS (SELECT 1 FROM users u WHERE u.id = mnt.associate_id)"
    )->fetchColumn();
    $afterTotal = (int)$pdo->query("SELECT COUNT(*) FROM mlm_network_tree")->fetchColumn();
    if ($left !== 0) {
        throw new RuntimeException("phantom rows remain after delete: {$left}");
    }
    if ($afterTotal !== $beforeTotal - count($rows)) {
        throw new RuntimeException("row count mismatch: {$beforeTotal} - " . count($rows) . " != {$afterTotal}");
    }
    $pdo->commit();
    echo "deleted {$deleted} rows; tree {$beforeTotal} -> {$afterTotal}\n";
} catch (\Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    echo "ROLLED BACK: " . $e->getMessage() . "\n";
    exit(1);
}
