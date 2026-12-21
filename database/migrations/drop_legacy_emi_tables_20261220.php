<?php
/**
 * Legacy EMI table retirement (2026-12-20)
 *
 * Dumps the retired EMI tables to backups/db/ and, only with --execute,
 * drops them. It refuses to drop while any live tree still references a
 * table, so the drop can never run ahead of the code cleanup.
 *
 * Usage:
 *   php database/migrations/drop_legacy_emi_tables_20261220.php            # dry-run (dump + report)
 *   php database/migrations/drop_legacy_emi_tables_20261220.php --execute  # drop (guarded)
 *
 * Kept on purpose: plot_emi_schedule (bookings-flow schedule, no UI yet),
 * emi_installments (mirror), emi_plans + booking_payment_schedules (live).
 */

require_once __DIR__ . '/../../config/bootstrap.php';

use App\Core\Database\Database;

$root = dirname(__DIR__, 2);
$execute = in_array('--execute', $argv ?? [], true);

$tables = ['emi_schedule', 'emi_payments', 'emi_schedules', 'emi_calculations'];

$pdo = Database::getInstance()->getConnection();

// --- 1. Reference scan over live trees (protocol step 1) ---------------------
$liveDirs = ['app', 'routes', 'scripts', 'config', 'public', 'tests'];
$files = [];
foreach ($liveDirs as $dir) {
    $base = $root . DIRECTORY_SEPARATOR . $dir;
    if (!is_dir($base)) {
        continue;
    }
    $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($base, FilesystemIterator::SKIP_DOTS));
    foreach ($it as $f) {
        $path = $f->getPathname();
        if (preg_match('/\.(php|js)$/', $path)) {
            $files[] = $path;
        }
    }
}
$self = __FILE__;
$refs = [];
foreach ($files as $path) {
    if (realpath($path) === realpath($self)) {
        continue;
    }
    $text = (string)file_get_contents($path);
    foreach ($tables as $t) {
        if (preg_match('/\b' . preg_quote($t, '/') . '\b/', $text)) {
            $refs[$t][] = str_replace($root . DIRECTORY_SEPARATOR, '', $path);
        }
    }
}

echo "=== reference scan (live trees only) ===\n";
$blocked = false;
foreach ($tables as $t) {
    $hits = array_values(array_unique($refs[$t] ?? []));
    printf("%-20s %s\n", $t, $hits ? count($hits) . ' file(s): ' . implode(', ', array_slice($hits, 0, 6)) : '0 references');
    if ($hits) {
        $blocked = true;
    }
}

// --- 2. Backup dump (always) --------------------------------------------------
$backupDir = $root . '/backups/db';
if (!is_dir($backupDir)) {
    mkdir($backupDir, 0775, true);
}
$backupFile = $backupDir . '/legacy_emi_tables_' . date('Ymd_His') . '.sql';
$dump = "-- Legacy EMI tables dump (before retirement)\n-- Generated: " . date('c') . "\n\n";
foreach ($tables as $t) {
    try {
        $rows = $pdo->query("SELECT * FROM `{$t}`")->fetchAll(PDO::FETCH_ASSOC);
    } catch (\Throwable $e) {
        $dump .= "-- {$t}: not present (" . $e->getMessage() . ")\n\n";
        continue;
    }
    $dump .= "-- {$t}: " . count($rows) . " row(s)\n";
    foreach ($rows as $row) {
        $cols = implode(', ', array_map(static fn($c) => '`' . $c . '`', array_keys($row)));
        $vals = implode(', ', array_map(static fn($v) => $v === null ? 'NULL' : $pdo->quote((string)$v), array_values($row)));
        $dump .= "INSERT INTO `{$t}` ({$cols}) VALUES ({$vals});\n";
    }
    $dump .= "\n";
}
file_put_contents($backupFile, $dump);
echo "\nbackup written: " . str_replace($root . DIRECTORY_SEPARATOR, '', $backupFile) . " (" . number_format(strlen($dump)) . " bytes)\n";

// --- 3. Drop (guarded) ---------------------------------------------------------
if (!$execute) {
    echo "\ndry-run: nothing dropped. Re-run with --execute once the references above are 0.\n";
    exit(0);
}
if ($blocked) {
    echo "\nREFUSED: live references remain - clean the code paths first, then re-run.\n";
    exit(1);
}
foreach ($tables as $t) {
    $pdo->exec("DROP TABLE IF EXISTS `{$t}`");
    echo "dropped: {$t}\n";
}
echo "done.\n";
