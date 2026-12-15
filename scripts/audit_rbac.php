<?php
/**
 * audit_rbac.php — read-only RBAC surface audit.
 *
 * Reports: (1) grant breadth per role, (2) sensitive-URL grants held by
 * external-ish / junior roles, (3) admin GET routes with no admin_menu_items
 * row (these pass per-route RBAC by default in requireAdmin — fail-open
 * surface). Prints a compact report; writes nothing; always exits 0.
 *
 * Usage: php scripts/audit_rbac.php
 */

if (php_sapi_name() !== 'cli') {
    http_response_code(403);
    exit("CLI only\n");
}

require_once dirname(__DIR__) . '/config/bootstrap_cli.php';

use App\Core\Database\Database;

$db = Database::getInstance();
$root = dirname(__DIR__);

echo "=== RBAC AUDIT (read-only) " . date('Y-m-d H:i:s') . " ===\n";

// 1) Admin-key roles (canonical const)
try {
    $adminRoles = \App\Http\Controllers\BaseController::ADMIN_ROLES;
    echo 'ADMIN_ROLES (' . count($adminRoles) . '): ' . implode(', ', $adminRoles) . "\n";
} catch (\Throwable $e) {
    echo 'ADMIN_ROLES: unavailable (' . $e->getMessage() . ")\n";
    $adminRoles = [];
}

// 2) Grant breadth per role
try {
    $rows = $db->fetchAll(
        "SELECT role, SUM(can_view = 1) AS allow_rows, SUM(can_view = 0) AS deny_rows
         FROM admin_role_menu_permissions GROUP BY role ORDER BY allow_rows DESC"
    ) ?: [];
    echo "\nGrant breadth per role (can_view=1 rows):\n";
    foreach (array_slice($rows, 0, 10) as $r) {
        echo "  {$r['role']}: allow={$r['allow_rows']} deny={$r['deny_rows']}\n";
    }
    $denyTotal = 0;
    foreach ($rows as $r) {
        $denyTotal += (int)$r['deny_rows'];
    }
    echo "  total deny rows (can_view=0): {$denyTotal}\n";
} catch (\Throwable $e) {
    echo "\nGrant breadth: FAILED (" . $e->getMessage() . ")\n";
}

// 3) Sensitive-URL grants for external-ish / junior roles
$watchRoles = ['franchise_owner', 'chartered_accountant', 'accountant', 'senior_accountant',
               'data_entry_operator', 'backoffice_staff', 'content_writer', 'graphic_designer',
               'developer', 'telecaller', 'employee'];
$sensitivePatterns = ['disbursement', 'payout', 'withdraw', 'clawback', 'commission', 'settings',
                      'site-settings', 'whatsapp', 'bank', 'salary', 'payroll', 'users'];
try {
    $hits = [];
    foreach ($watchRoles as $role) {
        $list = $db->fetchAll(
            "SELECT mi.url FROM admin_role_menu_permissions rp
             JOIN admin_menu_items mi ON mi.id = rp.menu_item_id
             WHERE rp.role = ? AND rp.can_view = 1 AND mi.is_active = 1",
            [$role]
        ) ?: [];
        $urls = array_column($list, 'url');
        $flagged = [];
        foreach ($urls as $u) {
            foreach ($sensitivePatterns as $p) {
                if (stripos($u, $p) !== false) {
                    $flagged[] = $u;
                    break;
                }
            }
        }
        sort($flagged);
        $hits[$role] = $flagged;
    }
    echo "\nSensitive-URL grants for junior/external roles:\n";
    $any = false;
    foreach ($hits as $role => $flagged) {
        if ($flagged) {
            $any = true;
            echo "  {$role}: " . count($flagged) . " -> " . implode(', ', array_slice($flagged, 0, 14)) . (count($flagged) > 14 ? ' ...' : '') . "\n";
        }
    }
    if (!$any) {
        echo "  (none)\n";
    }
} catch (\Throwable $e) {
    echo "\nSensitive grants: FAILED (" . $e->getMessage() . ")\n";
}

// 4) Unregistered admin GET routes (fail-open surface)
try {
    $routeFiles = ['routes/web.php', 'routes/land.php', 'routes/rera.php', 'routes/ai.php', 'routes/employee.php', 'routes/gap_builds.php'];
    $concrete = [];
    foreach ($routeFiles as $rel) {
        $path = $root . '/' . $rel;
        if (!is_file($path)) {
            continue;
        }
        $src = (string)file_get_contents($path);
        if (preg_match_all("/\\\$router->get\\('(\/admin\/[^']*)'/", $src, $mm)) {
            foreach ($mm[1] as $u) {
                if (strpos($u, '{') === false) {
                    $concrete[$u] = true;
                }
            }
        }
    }
    $menuUrls = [];
    $menuRows = $db->fetchAll("SELECT url FROM admin_menu_items WHERE is_active = 1") ?: [];
    foreach ($menuRows as $r) {
        $menuUrls[$r['url']] = true;
    }
    $unregistered = [];
    foreach (array_keys($concrete) as $u) {
        if (!isset($menuUrls[$u])) {
            $unregistered[] = $u;
        }
    }
    sort($unregistered);
    echo "\nAdmin GET routes: " . count($concrete) . " concrete; without menu row (fail-open): " . count($unregistered) . "\n";
    foreach (array_slice($unregistered, 0, 25) as $u) {
        echo "  - {$u}\n";
    }
    if (count($unregistered) > 25) {
        echo "  ... and " . (count($unregistered) - 25) . " more\n";
    }
} catch (\Throwable $e) {
    echo "\nUnregistered routes: FAILED (" . $e->getMessage() . ")\n";
}

echo "\n=== END RBAC AUDIT ===\n";
exit(0);
