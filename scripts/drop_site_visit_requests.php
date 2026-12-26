<?php
/**
 * Safe plan/script for orphan site_visit_requests table.
 *
 * Evidence (2026-12-24):
 * - site_visit_requests: 0 rows, 0 runtime code refs found.
 * - real workflow uses site_visits (active table).
 * - table was created by create_absent_write_tables_s473.php as a safety placeholder.
 *
 * Default: DRY RUN (no DB changes).
 * Destructive drop requires explicit owner approval flags:
 *   php scripts/drop_site_visit_requests.php --execute --confirm=DROP_SITE_VISIT_REQUESTS
 */
declare(strict_types=1);
require_once __DIR__ . '/../config/bootstrap_cli.php';

use App\Core\Database\Database;

$execute = in_array('--execute', $argv, true);
$confirm = '';
foreach ($argv as $arg) {
    if (str_starts_with($arg, '--confirm=')) $confirm = substr($arg, 10);
}

$db = Database::getInstance();
$pdo = $db->getConnection();

$table = 'site_visit_requests';
$exists = (int)$db->fetchColumn(
    "SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = ?",
    [$table]
) > 0;
$count = $exists ? (int)$db->fetchColumn("SELECT COUNT(*) FROM `{$table}`") : 0;
$refs = [];
$roots = ['app', 'routes', 'public', 'scripts', 'config', 'tests'];
foreach ($roots as $root) {
    $dir = __DIR__ . '/../' . $root;
    if (!is_dir($dir)) continue;
    $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($dir));
    foreach ($it as $f) {
        if (!$f->isFile()) continue;
        $p = $f->getPathname();
        if (str_contains($p, 'drop_site_visit_requests.php')) continue;
        $ext = strtolower(pathinfo($p, PATHINFO_EXTENSION));
        if (!in_array($ext, ['php','md','js','ts','dart','sql','json'], true)) continue;
        $s = @file_get_contents($p);
        if ($s !== false && str_contains($s, $table)) $refs[] = ltrim(str_replace('\\', '/', substr($p, strlen(__DIR__ . '/..'))), '/');
    }
}
$refs = array_values(array_unique($refs));
sort($refs);

echo "table_exists=" . ($exists ? 'yes' : 'no') . PHP_EOL;
echo "row_count={$count}" . PHP_EOL;
echo "code_refs=" . count($refs) . PHP_EOL;
foreach ($refs as $r) echo " - {$r}" . PHP_EOL;

if (!$execute) {
    echo "DRY RUN: no changes made." . PHP_EOL;
    echo "To execute (owner approval required): php scripts/drop_site_visit_requests.php --execute --confirm=DROP_SITE_VISIT_REQUESTS" . PHP_EOL;
    exit(0);
}
if ($confirm !== 'DROP_SITE_VISIT_REQUESTS') {
    fwrite(STDERR, "REFUSED: missing --confirm=DROP_SITE_VISIT_REQUESTS" . PHP_EOL);
    exit(2);
}
if (!$exists) { echo "Nothing to do: table missing." . PHP_EOL; exit(0); }
if ($count !== 0) { fwrite(STDERR, "REFUSED: table not empty ({$count} rows)." . PHP_EOL); exit(3); }
if (count($refs) > 0) { fwrite(STDERR, "REFUSED: code refs still exist." . PHP_EOL); exit(4); }

$backupDir = __DIR__ . '/../storage/app/tmp';
if (!is_dir($backupDir)) mkdir($backupDir, 0777, true);
$backup = $backupDir . '/site_visit_requests_backup_' . date('Ymd_His') . '.sql';
$create = $db->fetchOne("SHOW CREATE TABLE `{$table}`");
$sql = ($create['Create Table'] ?? '') . ";\n";
file_put_contents($backup, $sql);
echo "backup={$backup}" . PHP_EOL;

$pdo->exec("DROP TABLE `{$table}`");
echo "DROPPED {$table}" . PHP_EOL;
