<?php

/**
 * validate_production_readiness.php — pre-flight readiness audit (Phase 3 Unit 4).
 *
 * READ-ONLY. Checks: PHP version/extensions, DB connectivity, schema drift
 * (delegates to testing/scan_schema_mismatches.php), storage writability,
 * assetlinks presence, master cron log recency.
 *
 * Exit code: 0 = no FAILs (WARNs allowed), 1 = at least one FAIL.
 * Owner-gated production items (assetlinks SHA-256 from Play Console,
 * the deploy itself, Task Scheduler firing) are reported as WARN, never
 * silently passed. Schema delegation can be skipped with --skip-schema.
 *
 * Usage:
 *   php scripts/validate_production_readiness.php
 *   php scripts/validate_production_readiness.php --skip-schema
 */

require __DIR__ . '/../config/bootstrap.php';

$root = dirname(__DIR__);
$skipSchema = in_array('--skip-schema', $argv, true);
$failures = 0;
$warnings = 0;

$report = function (string $level, string $label, string $detail = '') use (&$failures, &$warnings): void {
    if ($level === 'FAIL') {
        $failures++;
    } elseif ($level === 'WARN') {
        $warnings++;
    }
    echo sprintf("[%s] %s%s\n", $level, $label, $detail !== '' ? " — $detail" : '');
};

// 1. PHP version + extensions -------------------------------------------------
$report(PHP_VERSION_ID >= 80100 ? 'PASS' : 'FAIL', 'PHP version >= 8.1', PHP_VERSION);
foreach (['pdo', 'pdo_mysql', 'mbstring', 'curl', 'json'] as $ext) {
    $report(extension_loaded($ext) ? 'PASS' : 'FAIL', "extension $ext");
}

// 2. Database connectivity ----------------------------------------------------
$db = null;
$dbName = '';
try {
    $db = App\Core\Database\Database::getInstance();
    $row = $db->fetchOne("SELECT DATABASE() AS dbname");
    $dbName = (string) ($row['dbname'] ?? '');
    $report($dbName !== '' ? 'PASS' : 'FAIL', 'database connection', $dbName !== '' ? "database=$dbName" : 'no database selected');
} catch (\Throwable $e) {
    $report('FAIL', 'database connection', 'bootstrap/DB unavailable (local MySQL may be offline): ' . $e->getMessage());
}
$report('PASS', 'APP_ENV', defined('APP_ENV') ? (string) APP_ENV : '(not defined — treated as non-production)');

// 3. Schema drift (delegated) --------------------------------------------------
if ($skipSchema) {
    $report('WARN', 'schema drift', 'skipped via --skip-schema');
} elseif ($db !== null) {
    $scanScript = $root . '/testing/scan_schema_mismatches.php';
    if (!is_file($scanScript)) {
        $report('WARN', 'schema drift', 'scanner script not found, skipped');
    } else {
        $cmd = '"' . PHP_BINARY . '" ' . escapeshellarg($scanScript) . ' --report 2>&1';
        $out = (string) shell_exec($cmd);
        if (preg_match('/TOTAL MISMATCHES:\s*(\d+)/i', $out, $m) === 1) {
            $report((int) $m[1] === 0 ? 'PASS' : 'FAIL', 'schema drift', "TOTAL MISMATCHES: {$m[1]}");
        } else {
            $report('WARN', 'schema drift', 'scanner output unparseable (see testing/scan_schema_mismatches.php --report)');
        }
    }
}

// 4. Storage writability -------------------------------------------------------
foreach (['storage', 'storage/logs'] as $dir) {
    $path = $root . '/' . $dir;
    if (!is_dir($path)) {
        $report('WARN', "dir $dir", 'missing (cron runner creates storage/logs on first run)');
    } else {
        $report(is_writable($path) ? 'PASS' : 'FAIL', "dir $dir writable");
    }
}

// 5. assetlinks (owner-gated SHA from Play Console) ---------------------------
$assetlinks = $root . '/public/.well-known/assetlinks.json';
if (!is_file($assetlinks)) {
    $report('WARN', 'assetlinks.json', 'missing — owner must supply production SHA-256 from Play Console');
} else {
    $decoded = json_decode((string) file_get_contents($assetlinks), true);
    $report(is_array($decoded) ? 'PASS' : 'WARN', 'assetlinks.json', is_array($decoded) ? 'valid JSON (content correctness owner-gated)' : 'invalid JSON');
}

// 6. Master cron recency -------------------------------------------------------
$cronLog = $root . '/storage/logs/master_cron.log';
if (!is_file($cronLog)) {
    $report('WARN', 'master_cron.log', 'missing — daily runner has not written here yet (owner Task Scheduler)');
} else {
    $lastDaily = null;
    $lines = array_reverse(file($cronLog) ?: []);
    foreach ($lines as $line) {
        $parts = explode(' | ', trim($line), 4);
        if (count($parts) < 3) {
            continue;
        }
        $data = json_decode((string) end($parts), true);
        $mode = strtoupper($parts[1]);
        if ($mode === '' && is_array($data) && isset($data['mode'])) {
            $mode = strtoupper((string) $data['mode']);
        }
        if ($mode === 'DAILY') {
            $lastDaily = $parts[0];
            break;
        }
    }
    if ($lastDaily === null) {
        $report('WARN', 'master_cron.log', 'no DAILY entry yet (owner Task Scheduler)');
    } else {
        $ts = strtotime($lastDaily);
        $stale = $ts !== false && $ts < time() - 36 * 3600;
        $report($stale ? 'WARN' : 'PASS', 'master_cron.log DAILY recency', "last=$lastDaily" . ($stale ? ' (STALE >36h — scheduler may not be firing)' : ''));
    }
}

echo "\n=== SUMMARY: FAIL=$failures WARN=$warnings ===\n";
exit($failures > 0 ? 1 : 0);
