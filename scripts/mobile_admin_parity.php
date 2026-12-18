#!/usr/bin/env php
<?php
/**
 * Mobile admin parity ledger + registry validator.
 *
 * Cross-checks the LIVE web admin sidebar (admin_menu_items), the Flutter
 * bespoke-screen alias map (admin_menu_service.dart) and the Admin Module
 * Engine registry (config/admin_modules.php). Every sidebar URL must have a
 * native destination:
 *
 *   BESPOKE  - a bespoke Flutter page exists for it
 *   MODULE   - a registry module owns it (native list/detail engine)
 *   HUB      - native section hub fallback (menu only, no data view yet)
 *   EMPLOYEE - employee self-service URL, served by the employee portal
 *   PLACEHOLDER - '#' style entries with no target
 *
 * Usage:
 *   php scripts/mobile_admin_parity.php              # validate + summary, exit 1 on broken registry
 *   php scripts/mobile_admin_parity.php --strict-data # also fail while any /admin URL is HUB-only
 *   php scripts/mobile_admin_parity.php --report      # write docs/MOBILE_ADMIN_PARITY.md
 *
 * Read-only: SELECTs from information_schema/admin_menu_items, writes only the
 * optional markdown report.
 */

$root = dirname(__DIR__);
require_once $root . '/vendor/autoload.php';
$args = array_slice($argv, 1);
$writeReport = in_array('--report', $args, true);
$strictData = in_array('--strict-data', $args, true);

// ── DB ────────────────────────────────────────────────────────────────
$config = require $root . '/config/database.php';
$dsn = sprintf(
    'mysql:host=%s;port=%s;dbname=%s;charset=%s',
    $config['host'], $config['port'], $config['database'], $config['charset'] ?? 'utf8mb4'
);
$pdo = new PDO($dsn, $config['username'], $config['password'], [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
]);
$dbName = $config['database'];

// ── Registry ─────────────────────────────────────────────────────────
$registry = require $root . '/config/admin_modules.php';
$registry = is_array($registry) ? $registry : [];

$registryErrors = [];
$knownColumns = [];
$tableColumns = static function (string $table) use ($pdo, $dbName, &$knownColumns): array {
    if (isset($knownColumns[$table])) return $knownColumns[$table];
    $stmt = $pdo->prepare(
        'SELECT column_name FROM information_schema.columns
         WHERE table_schema = ? AND table_name = ? ORDER BY ordinal_position'
    );
    $stmt->execute([$dbName, $table]);
    return $knownColumns[$table] = $stmt->fetchAll(PDO::FETCH_COLUMN) ?: [];
};

foreach ($registry as $slug => $module) {
    if (!preg_match('/^[a-z0-9-]+$/', (string)$slug)) {
        $registryErrors[] = "{$slug}: invalid slug";
        continue;
    }
    $table = $module['source']['table'] ?? '';
    $cols = $tableColumns($table);
    if (!$cols) {
        $registryErrors[] = "{$slug}: table '{$table}' does not exist";
        continue;
    }
    if (empty($module['source']['tenant_column'])) {
        $registryErrors[] = "{$slug}: no tenant_column declared";
    } elseif (!in_array($module['source']['tenant_column'], $cols, true)) {
        $registryErrors[] = "{$slug}: tenant_column '{$module['source']['tenant_column']}' missing";
    }
    $pk = $module['source']['pk'] ?? 'id';
    if (!in_array($pk, $cols, true)) $registryErrors[] = "{$slug}: pk '{$pk}' missing";
    foreach (['list' => $module['list']['columns'] ?? [], 'detail' => $module['detail']['columns'] ?? []] as $part => $wanted) {
        foreach ($wanted as $col) {
            if (!in_array($col, $cols, true)) $registryErrors[] = "{$slug}: {$part} column '{$col}' missing";
        }
    }
    foreach (($module['list']['search'] ?? []) as $col) {
        if (!in_array($col, $cols, true)) $registryErrors[] = "{$slug}: search column '{$col}' missing";
    }
    foreach (array_keys($module['list']['filters'] ?? []) as $col) {
        if (!in_array($col, $cols, true)) $registryErrors[] = "{$slug}: filter column '{$col}' missing";
    }
    foreach (($module['actions'] ?? []) as $key => $action) {
        $type = (string)($action['type'] ?? 'update');
        if ($type === 'service') {
            $class = (string)($action['service'] ?? '');
            $method = (string)($action['method'] ?? '');
            if (!str_starts_with($class, 'App\\')) {
                $registryErrors[] = "{$slug}: service action '{$key}' class must be App\\*";
            } elseif (!class_exists($class)) {
                $registryErrors[] = "{$slug}: service action '{$key}' class missing: {$class}";
            } elseif (!method_exists($class, $method)) {
                $registryErrors[] = "{$slug}: service action '{$key}' method missing: {$method}";
            } else {
                $rm = new ReflectionMethod($class, $method);
                if (!$rm->isPublic() || $rm->isStatic()) {
                    $registryErrors[] = "{$slug}: service action '{$key}' must be a public instance method";
                }
            }
            foreach (($action['args'] ?? []) as $arg) {
                if ($arg !== 'id') {
                    $registryErrors[] = "{$slug}: service action '{$key}' unsupported arg '{$arg}'";
                }
            }
            continue;
        }
        if ($type !== 'update') {
            $registryErrors[] = "{$slug}: action '{$key}' type '{$type}' is not supported";
            continue;
        }
        if (!in_array($action['field'] ?? '', $cols, true)) {
            $registryErrors[] = "{$slug}: action '{$key}' field missing from table";
        }
    }
    $softDelete = $module['source']['soft_delete'] ?? null;
    if (is_string($softDelete) && $softDelete !== '' && !in_array($softDelete, $cols, true)) {
        $registryErrors[] = "{$slug}: soft_delete column '{$softDelete}' missing";
    }
    $orderColumn = $module['list']['order'][0] ?? null;
    if (is_string($orderColumn) && !in_array($orderColumn, $cols, true)) {
        $registryErrors[] = "{$slug}: order column '{$orderColumn}' missing";
    }
    // Keep in sync with AdminModuleApiController::SENSITIVE_COLUMN_PATTERN.
    $sensitivePattern = '/password|passwd|secret|token|otp|api_key|private_key|aadhaar|aadhar|bank_account|bank_ifsc|ifsc|account_number|upi_id|card_number|cvv|two_factor|date_of_birth|(^|_)pan(_|$)|(^|_)dob($|_)|(^|_)metadata$|_data$/i';
    foreach (array_merge($module['list']['columns'] ?? [], $module['detail']['columns'] ?? []) as $col) {
        if (preg_match($sensitivePattern, (string)$col)) {
            $registryErrors[] = "{$slug}: sensitive column '{$col}' must not be exposed";
        }
    }
}

// ── Flutter alias map (parsed from the Dart source) ──────────────────
$dart = (string)file_get_contents($root . '/mobile/apsdreamhome_app_v2/lib/core/services/admin_menu_service.dart');
preg_match_all("/'(\/admin[^']*)': AdminScreenAlias\('([^']+)'/", $dart, $exactMatches, PREG_SET_ORDER);
$aliasExact = [];
foreach ($exactMatches as $m) $aliasExact[$m[1]] = $m[2];
preg_match_all("/\('(\/admin[^']*)', '([^']+)', Icons\.[^)]+\)/", $dart, $prefixMatches, PREG_SET_ORDER);
$aliasPrefixes = [];
foreach ($prefixMatches as $m) $aliasPrefixes[$m[1]] = $m[2];
uksort($aliasPrefixes, fn($a, $b) => strlen($b) <=> strlen($a));

// ── Menu ─────────────────────────────────────────────────────────────
$menu = $pdo->query(
    "SELECT name, url, section
     FROM admin_menu_items
     WHERE is_active = 1 AND url IS NOT NULL AND url <> ''
     ORDER BY section, order_index, id"
)->fetchAll();

$seen = [];
$rows = [];
foreach ($menu as $item) {
    $url = trim((string)$item['url']);
    if (isset($seen[$url])) continue;
    $seen[$url] = true;
    $rows[$url] = $item;
}

$moduleFor = static function (string $url) use ($registry): ?string {
    $best = null;
    $bestLen = -1;
    foreach ($registry as $slug => $module) {
        $webUrl = (string)($module['web_url'] ?? '');
        if ($webUrl === '') continue;
        $prefix = (string)($module['web_prefix'] ?? $webUrl);
        if ($url === $webUrl || $url === $prefix || str_starts_with($url, $prefix . '/') || str_starts_with($url, $webUrl . '/')) {
            if (strlen($prefix) > $bestLen) {
                $best = $slug;
                $bestLen = strlen($prefix);
            }
        }
    }
    return $best;
};

$bespokeFor = static function (string $url) use ($aliasExact, $aliasPrefixes): ?string {
    if (isset($aliasExact[$url])) return $aliasExact[$url];
    foreach ($aliasPrefixes as $prefix => $route) {
        if ($url === $prefix || str_starts_with($url, $prefix . '/')) return $route;
    }
    return null;
};

$counts = ['BESPOKE' => 0, 'MODULE' => 0, 'HUB' => 0, 'EMPLOYEE' => 0, 'PLACEHOLDER' => 0, 'UNRESOLVED' => 0];
$ledger = [];
foreach ($rows as $url => $item) {
    if ($url === '#') {
        $status = 'PLACEHOLDER';
        $dest = '-';
    } elseif (str_starts_with($url, '/employee')) {
        $status = 'EMPLOYEE';
        $dest = 'employee portal screens';
    } elseif (!str_starts_with($url, '/')) {
        $status = 'UNRESOLVED';
        $dest = '-';
    } elseif (($route = $bespokeFor($url)) !== null) {
        $status = 'BESPOKE';
        $dest = $route;
    } elseif (($slug = $moduleFor($url)) !== null) {
        $status = 'MODULE';
        $dest = '/admin/modules/' . $slug;
    } else {
        $status = 'HUB';
        $dest = '/admin/sections/' . ($item['section'] ?? 'main');
    }
    $counts[$status]++;
    $ledger[] = [
        'url' => $url,
        'name' => (string)$item['name'],
        'section' => (string)($item['section'] ?? 'main'),
        'status' => $status,
        'dest' => $dest,
    ];
}

$adminUrls = array_filter($ledger, fn($r) => str_starts_with($r['url'], '/admin'));
$hubOnly = array_values(array_filter($adminUrls, fn($r) => $r['status'] === 'HUB'));

echo "Mobile admin parity\n";
echo "  distinct sidebar URLs : " . count($ledger) . "\n";
echo "  /admin URLs           : " . count($adminUrls) . "\n";
foreach ($counts as $status => $count) {
    echo str_pad("  {$status}", 24) . $count . "\n";
}
echo '  registry modules      : ' . count($registry) . "\n";

if ($registryErrors) {
    fwrite(STDERR, "\nREGISTRY ERRORS:\n  - " . implode("\n  - ", $registryErrors) . "\n");
}

if ($writeReport) {
    $lines = [];
    $lines[] = '# Mobile Admin Parity Ledger';
    $lines[] = '';
    $lines[] = 'Generated by `php scripts/mobile_admin_parity.php --report` on ' . date('Y-m-d H:i') . '. Read-only snapshot of the live sidebar.';
    $lines[] = '';
    $lines[] = '| Status | Count | Meaning |';
    $lines[] = '|---|---|---|';
    $lines[] = "| BESPOKE | {$counts['BESPOKE']} | Dedicated Flutter desk exists |";
    $lines[] = "| MODULE | {$counts['MODULE']} | Admin Module Engine screen (native list/detail) |";
    $lines[] = "| HUB | {$counts['HUB']} | Native section hub (menu only; data screen pending) |";
    $lines[] = "| EMPLOYEE | {$counts['EMPLOYEE']} | Employee self-service portal URL |";
    $lines[] = "| PLACEHOLDER | {$counts['PLACEHOLDER']} | '#' entry with no target |";
    $lines[] = '';
    $bySection = [];
    foreach ($ledger as $row) $bySection[$row['section']][] = $row;
    ksort($bySection);
    foreach ($bySection as $section => $items) {
        $lines[] = '## ' . $section;
        $lines[] = '';
        $lines[] = '| URL | Menu name | Status | Native destination |';
        $lines[] = '|---|---|---|---|';
        foreach ($items as $row) {
            $lines[] = "| `{$row['url']}` | {$row['name']} | {$row['status']} | `{$row['dest']}` |";
        }
        $lines[] = '';
    }
    file_put_contents($root . '/docs/MOBILE_ADMIN_PARITY.md', implode("\n", $lines) . "\n");
    echo "\nReport written: docs/MOBILE_ADMIN_PARITY.md\n";
}

$unresolved = array_filter($ledger, fn($r) => $r['status'] === 'UNRESOLVED');
if ($registryErrors || $unresolved) {
    fwrite(STDERR, "\nFAIL: registry errors and/or unresolved URLs.\n");
    exit(1);
}
if ($strictData && $hubOnly) {
    fwrite(STDERR, "\nSTRICT-DATA: " . count($hubOnly) . " /admin URL(s) still hub-only:\n");
    foreach (array_slice($hubOnly, 0, 30) as $row) {
        fwrite(STDERR, "  - {$row['url']} ({$row['name']})\n");
    }
    if (count($hubOnly) > 30) fwrite(STDERR, "  ... and " . (count($hubOnly) - 30) . " more\n");
    exit(1);
}
echo "\nOK\n";
