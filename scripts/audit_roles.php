<?php
require_once 'C:/xampp/htdocs/apsdreamhome/vendor/autoload.php';
$db = \App\Core\Database\Database::getInstance();

echo "=== ALL USER ROLES + COUNTS ===\n";
$rows = $db->fetchAll("SELECT role, COUNT(*) as cnt FROM users GROUP BY role ORDER BY role");
foreach($rows as $r) {
    echo $r['role'] . ': ' . $r['cnt'] . " users\n";
}

echo "\n=== TEST USERS (one per role) ===\n";
$rows = $db->fetchAll("SELECT id, name, email, role, status FROM users WHERE status='active' ORDER BY role, id");
$seen = [];
foreach($rows as $r) {
    if (!isset($seen[$r['role']])) {
        echo $r['role'] . ' | id=' . $r['id'] . ' | ' . $r['email'] . ' | ' . $r['name'] . ' | status=' . $r['status'] . "\n";
        $seen[$r['role']] = true;
    }
}

echo "\n=== EMPLOYEE DESIGNATIONS + USER LINKS ===\n";
$rows = $db->fetchAll("SELECT e.user_id, e.designation, e.department, e.status, u.email, u.role 
    FROM employees e JOIN users u ON e.user_id = u.id 
    WHERE e.status='active' ORDER BY e.department, e.designation LIMIT 30");
foreach($rows as $r) {
    echo $r['department'] . ' | ' . $r['designation'] . ' | user_role=' . $r['role'] . ' | ' . $r['email'] . "\n";
}

echo "\n=== ROLES IN RBAC PERMISSIONS BUT NOT IN USERS ===\n";
$rbacRoles = $db->fetchAll("SELECT DISTINCT role FROM admin_role_menu_permissions");
$userRoles = $db->fetchAll("SELECT DISTINCT role FROM users");
$userRoleList = array_column($userRoles, 'role');
foreach($rbacRoles as $r) {
    if (!in_array($r['role'], $userRoleList)) {
        echo $r['role'] . " (no users with this role)\n";
    }
}

echo "\n=== USER ROLES BUT NOT IN RBAC PERMISSIONS ===\n";
foreach($userRoles as $r) {
    $found = false;
    foreach($rbacRoles as $rb) {
        if ($rb['role'] === $r['role']) { $found = true; break; }
    }
    if (!$found) {
        echo $r['role'] . " (no RBAC menu permissions)\n";
    }
}

echo "\n=== EXISTING TEST PASSWORDS CHECK ===\n";
$rows = $db->fetchAll("SELECT id, name, email, role, password FROM users WHERE status='active' ORDER BY role LIMIT 20");
foreach($rows as $r) {
    $verify = password_verify('Aps@2026', $r['password']);
    echo $r['role'] . ' | ' . $r['email'] . ' | Aps@206: ' . ($verify ? 'YES' : 'NO') . "\n";
}

echo "\n=== SENSITIVE MENU PERMISSIONS (can_view audit) ===\n";
// Allowlist per sensitive URL. super_admin/admin always pass the route
// guard (AdminController::requireAdmin), so their grants govern MENU
// VISIBILITY for admin; for every other role the grant is also the
// route guard (checkMenuPermission). A violation = a role that can
// both see and open a page it should not.
$sensitive = [
    '/admin/ceo-dashboard'   => ['super_admin', 'admin', 'ceo'],
    '/admin/cfo-dashboard'   => ['super_admin', 'admin', 'cfo'],
    '/admin/finance'         => ['super_admin', 'admin', 'cfo', 'finance_director', 'finance_manager', 'manager'],
    '/admin/sales-dashboard' => ['super_admin', 'admin', 'ceo', 'sales_director', 'sales_manager', 'manager'],
    '/admin/api-keys'        => ['super_admin', 'admin'],
];
$violations = 0;
foreach ($sensitive as $url => $allowed) {
    $rows = $db->fetchAll("SELECT DISTINCT rp.role FROM admin_role_menu_permissions rp JOIN admin_menu_items mi ON mi.id = rp.menu_item_id WHERE mi.url = ? AND rp.can_view = 1 ORDER BY rp.role", [$url]);
    $roles = array_column($rows, 'role');
    $bad = array_values(array_diff($roles, $allowed));
    $missing = array_values(array_diff($allowed, $roles));
    $violations += count($bad);
    echo $url . " granted=[" . implode(',', $roles) . "] violations=[" . implode(',', $bad) . "] missing_allowed=[" . implode(',', $missing) . "]\n";
}

echo "\n=== DUPLICATE MENU ITEMS (same name+url, active) ===\n";
$rows = $db->fetchAll("SELECT name, url, COUNT(*) AS c, GROUP_CONCAT(id ORDER BY id) AS ids FROM admin_menu_items WHERE is_active = 1 GROUP BY name, url HAVING c > 1 ORDER BY c DESC, url");
if (!$rows) {
    echo "  (none)\n";
}
foreach ($rows as $r) {
    echo "  {$r['name']} | {$r['url']} | count={$r['c']} | ids={$r['ids']}\n";
}

echo "\n=== EMPLOYEE DESIGNATION DASHBOARD VIEWS ===\n";
// Every dashboard_view in the designation map must resolve to a real view
// file, otherwise resolveDashboardRoute() silently falls back to the
// generic dashboard and the designation never reaches its specialist home.
$viewRows = $db->fetchAll("SELECT dashboard_view, COUNT(*) AS c FROM employee_designation_roles GROUP BY dashboard_view ORDER BY dashboard_view");
foreach ($viewRows as $r) {
    $path = dirname(__DIR__) . '/app/views/' . $r['dashboard_view'] . '.php';
    if (!is_file($path)) {
        $violations++;
        echo "  MISSING_VIEW {$r['dashboard_view']} (mappings={$r['c']})\n";
    }
}
echo "  checked=" . count($viewRows) . " distinct dashboard_views\n";

echo "\n=== DEAD-CLASS CANDIDATES (zero references; report only) ===\n";
// Classes under app/Services + app/Http/Controllers whose name appears in
// no other app/routes/config file. Dynamic instantiation (factories,
// middleware-by-string, messenger handlers) can hide real usages - verify
// manually before deleting anything listed here. See
// docs/ai-team/DO_NOT_DELETE.md for the dynamic-use categories.
$hay = '';
foreach (['app', 'routes', 'config'] as $d) {
    $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator(dirname(__DIR__) . '/' . $d));
    foreach ($it as $f) {
        if ($f->isDir() || $f->getExtension() !== 'php') continue;
        $c = @file_get_contents($f->getPathname());
        if ($c !== false) $hay .= $c . "\n";
    }
}
$cands = [];
foreach (['app/Services', 'app/Http/Controllers'] as $d) {
    $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator(dirname(__DIR__) . '/' . $d));
    foreach ($it as $f) {
        if ($f->isDir() || $f->getExtension() !== 'php') continue;
        $src = @file_get_contents($f->getPathname());
        if ($src === false || !preg_match('/^\s*(?:abstract\s+|final\s+)?class\s+(\w+)/m', $src, $m)) continue;
        $cls = $m[1];
        $own = substr_count($src, $cls);
        if (substr_count($hay, $cls) - $own === 0) {
            $cands[] = $cls . ' <= ' . str_replace('\\', '/', substr($f->getPathname(), strlen(dirname(__DIR__) . '/')));
        }
    }
}
sort($cands);
echo "  candidates=" . count($cands) . " (verify dynamic/string references before deleting any)\n";
foreach ($cands as $c) { echo "  $c\n"; }

echo "\n=== PRIVILEGED ACCOUNTS ON QA PASSWORD (rotate before production) ===\n";
// All seeded/QA accounts share the standard QA password so every role can
// be login-tested locally. That same sameness is a production risk: anyone
// who knows the convention can sign in as admin/ceo/cfo. This section is a
// WARNING inventory (does not affect the exit code) - rotate or deactivate
// every account listed here before any production deploy.
$rows = $db->fetchAll("SELECT id, name, email, role, password, two_factor_enabled FROM users WHERE status = 'active' AND role IN ('super_admin','admin','ceo','cfo','coo','cto','cmo','chro','director','finance_director','hr_director','operations_director','legal_head','finance_head','hr_head','operations_head','finance_manager','manager') ORDER BY role, id");
$risky = 0;
foreach ($rows as $r) {
    if (password_verify('Aps@2026', (string)$r['password'])) {
        $risky++;
        echo "  QA_PASSWORD id={$r['id']} {$r['name']} <{$r['email']}> role={$r['role']} 2fa=" . ((int)($r['two_factor_enabled'] ?? 0)) . "\n";
    }
}
echo "  privileged_active_on_qa_password=$risky (rotate/disable before production deploy)\n";

echo "\nSENSITIVE-URL VIOLATIONS: $violations\n";
exit($violations > 0 ? 1 : 0);?>