<?php
/**
 * CI Migration Runner
 *
 * Runs the migration scripts that ship with the project to bring a fresh
 * test database up to the same shape as production. Idempotent - safe to
 * run repeatedly; each underlying script uses CREATE TABLE IF NOT EXISTS
 * and the _migrations table tracks what was applied.
 *
 * Pipeline:
 *   1. Create the _migrations tracking table
 *   2. Run each scripts/migrate_*.php, scripts/create_*.php, scripts/add_*.php,
 *      scripts/fix_*.php, scripts/consolidate_*.php, scripts/apply_*.php
 *   3. Run scripts/seed_*.php for reference data
 *   4. Record a CI marker so re-runs are no-ops
 *
 * Usage:
 *   php tests/migrate.php
 *
 * Environment overrides (for CI):
 *   DB_HOST, DB_PORT, DB_DATABASE, DB_USERNAME, DB_PASSWORD
 *
 * Exit code 0 = success, 1 = any step failed.
 */

declare(strict_types=1);

define('APP_ROOT', dirname(__DIR__));
define('MIGRATION_STEP_TIMEOUT', 120);

$root = APP_ROOT;
$reportsDir = $root . '/tests/reports';
if (!is_dir($reportsDir)) {
    @mkdir($reportsDir, 0775, true);
}

$log = static function (string $msg) use ($reportsDir): void {
    echo $msg . PHP_EOL;
    @file_put_contents($reportsDir . '/migrate.log', $msg . PHP_EOL, FILE_APPEND);
};

$log('');
$log('=== CI MIGRATION RUNNER ===');
$log('Started: ' . date('c'));
$log('PHP: ' . PHP_VERSION);
$log('DB: ' . (getenv('DB_HOST') ?: '127.0.0.1') . ':' . (getenv('DB_PORT') ?: '3306') . '/' . (getenv('DB_DATABASE') ?: 'apsdreamhome_test'));

$totalStart = microtime(true);
$pass = 0;
$fail = 0;
$skipped = 0;
$failures = [];

// Step 0: import the base structure dump when the DB is empty. Fresh
// CI databases start with no tables; the migration/seed scripts below
// assume the production schema shape already exists. Structure-only
// dump (no data): database/schema_structure.sql.
$log('');
$importedBase = false;
$log('[0/3] Base schema check...');
try {
    $cfg0 = [];
    if (is_file($root . '/config/database.php')) {
        $maybeCfg = require $root . '/config/database.php';
        if (is_array($maybeCfg)) $cfg0 = $maybeCfg;
    }
    $dbName0 = getenv('DB_DATABASE') ?: ($cfg0['database'] ?? 'apsdreamhome_test');
    $dsn0 = 'mysql:host=' . (getenv('DB_HOST') ?: ($cfg0['host'] ?? '127.0.0.1'))
        . ';port=' . (getenv('DB_PORT') ?: ($cfg0['port'] ?? '3306'))
        . ';dbname=' . $dbName0 . ';charset=utf8mb4';
    $user0 = getenv('DB_USERNAME') ?: ($cfg0['username'] ?? 'root');
    $pass0 = getenv('DB_PASSWORD') !== false ? getenv('DB_PASSWORD') : ($cfg0['password'] ?? '');
    $pdo0 = new PDO($dsn0, $user0, $pass0, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::MYSQL_ATTR_MULTI_STATEMENTS => true,
    ]);
    $hasUsers = (bool)$pdo0->query("SHOW TABLES LIKE 'users'")->fetch();
    if (!$hasUsers) {
        $dump0 = $root . '/database/schema_structure.sql';
        if (is_file($dump0)) {
            $log('  Importing base structure from database/schema_structure.sql ...');
            $sql0 = file_get_contents($dump0);
            // Portability safety net: the dump is generated from a local
            // MariaDB, which accepts bare function defaults such as
            // DEFAULT curdate() and literal defaults on TEXT columns.
            // MySQL 8 (the CI service image) rejects both; the only
            // valid form there is a parenthesized expression default.
            // Normalizing at import time keeps a regenerated dump from
            // silently breaking CI again. (current_timestamp() is
            // deliberately untouched: MySQL 8 accepts it bare.)
            $sql0 = preg_replace(
                '/DEFAULT (curdate|current_date|now|sysdate|uuid|json_array|json_object)\(\)/i',
                'DEFAULT ($1())',
                $sql0
            );
            $sql0 = preg_replace(
                "/(`\\w+`\\s+(?:tinytext|text|mediumtext|longtext|tinyblob|blob|mediumblob|longblob)\\b[^,\\n]*?)DEFAULT ''/i",
                "$1DEFAULT ('')",
                $sql0
            );
            $pdo0->exec($sql0);
            $importedBase = true;
            $log('  Base structure imported.');
            $pass++;
        } else {
            $log('  ! schema dump missing - migrations will likely fail');
            $skipped++;
        }
    } else {
        $log('  Base tables present - skipping import.');
        $skipped++;
    }
} catch (\Throwable $e) {
    $log('  ! base schema step failed: ' . $e->getMessage());
    $fail++;
    $failures[] = 'base_schema_import';
}

// Step 1: bootstrap the migration tracking table
$log('');
$log('[1/3] Creating _migrations tracking table...');
$createMigrations = $root . '/scripts/create_migrations_table.php';
if (is_file($createMigrations)) {
    $code = runStep($createMigrations, $log);
    $code === 0 ? $pass++ : ($fail++ + ($failures[] = 'create_migrations_table.php'));
} else {
    $log('  ! scripts/create_migrations_table.php missing - skipping');
    $skipped++;
}

// Step 2: run all migration-shaped scripts in lexical order
$log('');
$log('[2/3] Running migration scripts...');
$patterns = [
    'migrate_*.php',
    'create_*.php',
    'add_*.php',
    'fix_*.php',
    'consolidate_*.php',
    'apply_*.php',
];
$excluded = ['create_migrations_table.php'];
$scripts = [];
foreach ($patterns as $p) {
    foreach (glob($root . '/scripts/' . $p) ?: [] as $f) {
        $base = basename($f);
        if (in_array($base, $excluded, true)) continue;
        // Dated one-off production data fixes (fix_*_YYYYMMDD.php) are not
        // schema migrations and must never run against a fresh CI database.
        if (preg_match('/_20\d{6}\.php$/', $base)) { $skipped++; continue; }
        $scripts[$base] = $f;
    }
}
ksort($scripts);
foreach ($scripts as $name => $path) {
    $log("  - $name");
    $code = runStep($path, $log);
    if ($code === 0) {
        $pass++;
    } else {
        $fail++;
        $failures[] = $name;
    }
}

// Step 3: seed reference data
$log('');
$log('[3/3] Running seed scripts...');
foreach (glob($root . '/scripts/seed_*.php') ?: [] as $f) {
    $name = basename($f);
    if (preg_match('/_20\d{6}\.php$/', $name)) { $skipped++; continue; }
    $log("  - $name");
    $code = runStep($f, $log);
    if ($code === 0) {
        $pass++;
    } else {
        $fail++;
        $failures[] = $name;
    }
}

// Step 4: minimal fixture rows, ONLY when this run imported the base
// structure into an empty database. The lifecycle tests in testing/
// (maker-checker, wallet payments, customer portal) exercise real
// booking flows and need an admin, an associate, a customer and an
// available plot to exist; on a developer database those come from
// real data and this step is skipped entirely. Clearly-labelled CI
// rows (ci-*@example.com, "CI Test Colony", CI- plots) — never seeded
// into a pre-existing database.
if ($importedBase && isset($pdo0) && $pdo0 instanceof PDO) {
    $log('');
    $log('[4/4] Seeding CI fixture rows (fresh database only)...');
    try {
        // INSERT IGNORE throughout: the step-3 seed scripts already
        // insert reference rows (e.g. district id=1) into a fresh DB.
        $pdo0->exec(
            "INSERT IGNORE INTO districts (id, code, name) VALUES (1, 'GRK', 'Gorakhpur');"
            . "INSERT IGNORE INTO colonies (id, tenant_id, district_id, name, is_active) VALUES (1, 1, 1, 'CI Test Colony', 1);"
            . "INSERT IGNORE INTO users (id, tenant_id, name, email, phone, password, role, status) VALUES "
            . "(1, 1, 'CI Admin', 'ci-admin@example.com', '9000000001', 'x', 'admin', 'active'),"
            . "(2, 1, 'CI Associate', 'ci-assoc@example.com', '9000000002', 'x', 'associate', 'active'),"
            . "(3, 1, 'CI Customer', 'ci-customer@example.com', '9000000003', 'x', 'customer', 'active');"
            . "INSERT IGNORE INTO associates (user_id, tenant_id) VALUES (2, 1);"
            . "INSERT IGNORE INTO plots (colony_id, tenant_id, plot_number, status, is_active, total_price) VALUES "
            . "(1, 1, 'CI-1', 'available', 1, 500000),"
            . "(1, 1, 'CI-2', 'available', 1, 600000),"
            . "(1, 1, 'CI-3', 'available', 1, 700000);"
        );
        $log('  Fixture rows inserted (district/colony/users/associate/plots).');
        $pass++;
    } catch (\Throwable $e) {
        $log('  ! fixture seed failed: ' . $e->getMessage());
        $fail++;
        $failures[] = 'ci_fixture_seed';
    }
}

$elapsed = round(microtime(true) - $totalStart, 2);
$log('');
$log('=== MIGRATION SUMMARY ===');
$log("Passed:  $pass");
$log("Failed:  $fail");
$log("Skipped: $skipped");
$log('Elapsed: ' . $elapsed . 's');
if ($fail > 0) {
    $log('Failed scripts: ' . implode(', ', $failures));
    $log('Migration run FAILED');
    exit(1);
}
$log('Migration run PASSED');
exit(0);

/**
 * Execute a single migration script in a child process with a timeout.
 * Returns the exit code (0 = success). stderr is captured and logged.
 */
function runStep(string $script, callable $log): int
{
    $real = realpath($script);
    if ($real === false) {
        $log('    ! script not found: ' . $script);
        return 1;
    }
    $cmd = escapeshellcmd(PHP_BINARY)
        . ' -d display_errors=stderr'
        . ' ' . escapeshellarg($real)
        . ' 2>&1';
    $descriptors = [
        0 => ['pipe', 'r'],
        1 => ['pipe', 'w'],
        2 => ['pipe', 'w'],
    ];
    $proc = @proc_open($cmd, $descriptors, $pipes, dirname($real));
    if (!is_resource($proc)) {
        $log('    ! failed to start: ' . $script);
        return 1;
    }
    fclose($pipes[0]);
    stream_set_blocking($pipes[1], false);
    stream_set_blocking($pipes[2], false);
    $output = '';
    $deadline = microtime(true) + MIGRATION_STEP_TIMEOUT;
    $exitCode = -1;
    while (true) {
        $status = proc_get_status($proc);
        $output .= (stream_get_contents($pipes[1]) ?: '');
        $output .= (stream_get_contents($pipes[2]) ?: '');
        if (!$status['running']) {
            $exitCode = $status['exitcode'];
            break;
        }
        if (microtime(true) > $deadline) {
            proc_terminate($proc, 9);
            $log('    ! TIMEOUT after ' . MIGRATION_STEP_TIMEOUT . 's');
            $output .= "\n[CI: killed after timeout]";
            $exitCode = 124;
            break;
        }
        usleep(50_000);
    }
    foreach (['1' => true, '2' => true] as $idx => $_) {
        if (is_resource($pipes[(int)$idx] ?? null)) {
            $output .= stream_get_contents($pipes[(int)$idx]) ?: '';
            fclose($pipes[(int)$idx]);
        }
    }
    $closeCode = proc_close($proc);
    $exit = ($exitCode !== -1) ? $exitCode : $closeCode;
    $trimmed = trim($output);
    if ($trimmed !== '') {
        $maxLines = 6;
        $lines = explode("\n", $trimmed);
        if (count($lines) > $maxLines) {
            $shown = array_slice($lines, 0, $maxLines);
            $shown[] = '    ... (' . (count($lines) - $maxLines) . ' more lines)';
            $trimmed = implode("\n", $shown);
        }
        foreach (explode("\n", $trimmed) as $line) {
            $log('    | ' . $line);
        }
    }
    if ($exit !== 0) {
        $log('    x exit ' . $exit);
    }
    return (int)$exit;
}?>