<?php

namespace App\Http\Controllers\Api;

use App\Traits\TenantAwareTrait;
require_once __DIR__ . '/../BaseController.php';

/**
 * AdminModuleApiController - data-driven admin screens for the Flutter app.
 *
 * Every query is built from config/admin_modules.php (code-owned): table,
 * columns, joins, order and allowed filters/actions can never be supplied by
 * the client. Request values are always bound with placeholders. Tenant
 * isolation follows the app-wide rule: a real tenant is always scoped; the
 * super-admin tenant (id 1) sees all tenants by design (TenantAwareTrait).
 *
 * Access mirrors the web sidebar RBAC: a role may open a module only when it
 * has a can_view row for that module's sidebar URL (super_admin bypasses).
 */
class AdminModuleApiController extends \App\Http\Controllers\BaseController
{
    use TenantAwareTrait;

    /**
     * Defense in depth: never expose these even if a registry entry is wrong.
     * Matched anywhere in the column name (not just a prefix) - the 2026-12-18
     * security audit proved a prefix-only rule missed bank_account, pan_document,
     * *_token, metadata blobs, etc.
     */
    private const SENSITIVE_COLUMN_PATTERN =
        '/password|passwd|secret|token|otp|api_key|private_key|aadhaar|aadhar|bank_account|bank_ifsc|ifsc|account_number|upi_id|card_number|cvv|two_factor|date_of_birth|(^|_)pan(_|$)|(^|_)dob($|_)|(^|_)metadata$|_data$/i';

    private ?array $registryCache = null;

    /** @var array<string, array<int, string>> */
    private array $tableColumnsCache = [];

    /**
     * Bearer-token API: stateless, no session CSRF token exists.
     */
    protected function skipCsrfProtection(): bool
    {
        return true;
    }

    // ───────────────────────────── Catalog ─────────────────────────────

    /**
     * GET /api/v2/mobile/admin/module-catalog
     * Modules this role may open, for the drawer / section hubs.
     */
    public function catalog(): void
    {
        try {
            $out = [];
            foreach ($this->registry() as $slug => $module) {
                if (!$this->roleCanView($module)) {
                    continue;
                }
                $out[] = [
                    'slug' => $slug,
                    'label' => $module['label'] ?? $slug,
                    'section' => $module['section'] ?? 'main',
                    'web_url' => $module['web_url'] ?? '',
                    'action_count' => count($module['actions'] ?? []),
                    'read_only_reason' => $module['read_only_reason'] ?? null,
                ];
            }
            $this->jsonResponse(['success' => true, 'count' => count($out), 'modules' => $out]);
        } catch (\Throwable $e) {
            error_log('AdminModuleApiController::catalog error: ' . $e->getMessage());
            $this->jsonResponse(['success' => false, 'error' => 'Catalog lookup failed'], 500);
        }
    }

    // ───────────────────────────── List ─────────────────────────────

    /**
     * GET /api/v2/mobile/admin/module/{slug}
     * Query params: page, limit, search, plus registry filter keys.
     */
    public function index(string $slug): void
    {
        try {
            $module = $this->moduleOrFail($slug);
            $source = $module['source'];
            $table = $this->assertTable($source['table']);
            $columns = $this->tableColumns($table);

            $list = $module['list'] ?? [];
            $select = $this->assertColumns($columns, $list['columns'] ?? ['id'], true);
            if ($select === []) {
                $select = $this->assertColumns($columns, [$source['pk'] ?? 'id']);
            }

            $page = min(1000000, max(1, (int)($_GET['page'] ?? 1)));
            $limit = min(100, max(1, (int)($_GET['limit'] ?? 25)));
            $offset = ($page - 1) * $limit;

            [$where, $params] = $this->buildWhere($module, $columns);
            [$where, $params] = $this->applySearch($module, $columns, $where, $params);
            [$where, $params] = $this->applyFilters($module, $columns, $where, $params);

            $orderBy = $this->orderBy($module, $columns);
            $quotedTable = $this->quoteIdent($table);
            $selectSql = implode(', ', array_map([$this, 'quoteIdent'], $select));

            $countStmt = $this->db->prepare("SELECT COUNT(*) FROM {$quotedTable} WHERE {$where}");
            $countStmt->execute($params);
            $total = (int)$countStmt->fetchColumn();

            $stmt = $this->db->prepare(
                "SELECT {$selectSql} FROM {$quotedTable} WHERE {$where} ORDER BY {$orderBy} LIMIT {$limit} OFFSET {$offset}"
            );
            $stmt->execute($params);
            $rows = $stmt->fetchAll(\PDO::FETCH_ASSOC);

            $this->jsonResponse([
                'success' => true,
                'schema' => $this->publicSchema($module, $slug),
                'data' => $rows,
                'pagination' => [
                    'page' => $page,
                    'limit' => $limit,
                    'total' => $total,
                    'pages' => (int)ceil($total / max(1, $limit)),
                ],
            ]);
        } catch (\Throwable $e) {
            error_log('AdminModuleApiController::index error: ' . $e->getMessage());
            $this->jsonResponse(['success' => false, 'error' => 'Module list failed'], 500);
        }
    }

    // ───────────────────────────── Detail ─────────────────────────────

    /**
     * GET /api/v2/mobile/admin/module/{slug}/{id}
     */
    public function detail(string $slug, $id): void
    {
        try {
            $module = $this->moduleOrFail($slug);
            $id = (int)$id;
            if ($id <= 0) {
                $this->jsonResponse(['success' => false, 'error' => 'Invalid record id'], 400);
                return;
            }
            $source = $module['source'];
            $table = $this->assertTable($source['table']);
            $columns = $this->tableColumns($table);
            $pk = $this->assertColumns($columns, [$source['pk'] ?? 'id'])[0];
            $detailCols = $this->assertColumns($columns, $module['detail']['columns'] ?? $module['list']['columns'] ?? ['id'], true);
            if ($detailCols === []) {
                $detailCols = [$pk];
            }

            [$where, $params] = $this->buildWhere($module, $columns);
            $where .= " AND {$this->quoteIdent($pk)} = ?";
            $params[] = $id;

            $selectSql = implode(', ', array_map([$this, 'quoteIdent'], $detailCols));
            $stmt = $this->db->prepare(
                "SELECT {$selectSql} FROM {$this->quoteIdent($table)} WHERE {$where} LIMIT 1"
            );
            $stmt->execute($params);
            $row = $stmt->fetch(\PDO::FETCH_ASSOC);
            if (!$row) {
                $this->jsonResponse(['success' => false, 'error' => 'Record not found'], 404);
                return;
            }

            $this->jsonResponse([
                'success' => true,
                'schema' => $this->publicSchema($module, $slug),
                'data' => $row,
            ]);
        } catch (\Throwable $e) {
            error_log('AdminModuleApiController::detail error: ' . $e->getMessage());
            $this->jsonResponse(['success' => false, 'error' => 'Module detail failed'], 500);
        }
    }

    // ───────────────────────────── Action ─────────────────────────────

    /**
     * POST /api/v2/mobile/admin/module/{slug}/{id}/action/{action}
     * Body: {"value": "<one of the registry options>"}
     */
    public function action(string $slug, $id, string $actionKey): void
    {
        try {
            // A write needs can_edit, not just can_view (security audit MEDIUM-1).
            $module = $this->moduleOrFail($slug, true);
            $id = (int)$id;
            if ($id <= 0) {
                $this->jsonResponse(['success' => false, 'error' => 'Invalid record id'], 400);
                return;
            }
            $action = $module['actions'][$actionKey] ?? null;
            if (!is_array($action)) {
                $this->jsonResponse(['success' => false, 'error' => 'Unknown action'], 404);
                return;
            }
            $actionType = (string)($action['type'] ?? 'update');
            if ($actionType === 'service') {
                $this->runServiceAction($module, $action, $slug, $actionKey, $id);
                return;
            }
            if ($actionType !== 'update') {
                $this->jsonResponse(['success' => false, 'error' => 'Action type not supported'], 400);
                return;
            }

            $source = $module['source'];
            $table = $this->assertTable($source['table']);
            $columns = $this->tableColumns($table);
            $pk = $this->assertColumns($columns, [$source['pk'] ?? 'id'])[0];
            $field = $this->assertColumns($columns, [$action['field']])[0];

            $input = json_decode((string)(file_get_contents('php://input') ?: ''), true);
            if (!is_array($input)) {
                $input = $_POST;
            }
            $value = isset($input['value']) ? (string)$input['value'] : '';
            $options = $action['options'] ?? [];
            if (!is_array($options) || !array_key_exists($value, $options)) {
                $this->jsonResponse(['success' => false, 'error' => 'Invalid value for this action'], 400);
                return;
            }

            [$where, $params] = $this->buildWhere($module, $columns);
            $where .= " AND {$this->quoteIdent($pk)} = ?";
            $params[] = $id;

            $set = "{$this->quoteIdent($field)} = ?";
            $updateParams = [$value];
            if (in_array('updated_at', $columns, true)) {
                $set .= ', `updated_at` = NOW()';
            }

            $quotedTable = $this->quoteIdent($table);
            $stmt = $this->db->prepare("UPDATE {$quotedTable} SET {$set} WHERE {$where}");
            $stmt->execute(array_merge($updateParams, $params));
            $changed = $stmt->rowCount();

            if ($changed < 1) {
                // MySQL reports 0 changed rows when the value is already set.
                // Only a row that is really absent (under the same tenant/scope
                // predicate) is a 404.
                $existsStmt = $this->db->prepare("SELECT COUNT(*) FROM {$quotedTable} WHERE {$where}");
                $existsStmt->execute($params);
                if ((int)$existsStmt->fetchColumn() < 1) {
                    $this->jsonResponse(['success' => false, 'error' => 'Record not found'], 404);
                    return;
                }
            } else {
                // Audit every state-changing action (best effort: an audit-table
                // problem must never turn a successful action into a 500).
                try {
                    (new \App\Services\AuditService($this->db))->log(
                        'admin_module_action',
                        (int)($GLOBALS['api_user_id'] ?? 0),
                        (string)($GLOBALS['api_user_role'] ?? ''),
                        $table,
                        $id,
                        "{$actionKey} -> {$value} via mobile admin module '{$slug}'",
                        ['field' => $field, 'value' => $value]
                    );
                } catch (\Throwable $auditError) {
                    error_log('AdminModuleApiController audit error: ' . $auditError->getMessage());
                }
            }

            // Read the row back with the detail allow-list AND the same
            // tenant/scope predicate (never pk-only) so the client renders the
            // true post-action state.
            $detailCols = $this->assertColumns($columns, $module['detail']['columns'] ?? $module['list']['columns'] ?? ['id'], true);
            if ($detailCols === []) {
                $detailCols = [$pk];
            }
            $readStmt = $this->db->prepare(
                'SELECT ' . implode(', ', array_map([$this, 'quoteIdent'], $detailCols))
                . " FROM {$quotedTable} WHERE {$where} LIMIT 1"
            );
            $readStmt->execute($params);

            $this->jsonResponse([
                'success' => true,
                'message' => $changed > 0
                    ? ($action['label'] ?? 'Action') . ' done'
                    : 'Already up to date',
                'changed' => $changed > 0,
                'data' => $readStmt->fetch(\PDO::FETCH_ASSOC) ?: null,
            ]);
        } catch (\Throwable $e) {
            error_log('AdminModuleApiController::action error: ' . $e->getMessage());
            $this->jsonResponse(['success' => false, 'error' => 'Module action failed'], 500);
        }
    }

    /**
     * Runs a registry-registered service callable (type => 'service').
     * The record must exist inside this module's tenant/scope predicate;
     * the class/method come only from the registry (never the request).
     *
     * @param array<string, mixed> $module
     * @param array<string, mixed> $action
     */
    private function runServiceAction(array $module, array $action, string $slug, string $actionKey, int $id): void
    {
        $class = (string)($action['service'] ?? '');
        $method = (string)($action['method'] ?? '');
        $args = $action['args'] ?? [];
        if ($class === '' || $method === '' || !is_array($args)) {
            throw new \RuntimeException('Invalid registry service action');
        }
        if (!class_exists($class) || !method_exists($class, $method)) {
            throw new \RuntimeException('Registry service action target missing');
        }
        $reflection = new \ReflectionMethod($class, $method);
        if (!$reflection->isPublic() || $reflection->isStatic()) {
            throw new \RuntimeException('Registry service action must be a public instance method');
        }
        $callArgs = [];
        foreach ($args as $arg) {
            if ($arg !== 'id') {
                throw new \RuntimeException('Unsupported service action argument');
            }
            $callArgs[] = $id;
        }

        // Same tenant/scope guard as every other read of this module.
        $source = $module['source'];
        $table = $this->assertTable($source['table']);
        $columns = $this->tableColumns($table);
        $pk = $this->assertColumns($columns, [$source['pk'] ?? 'id'])[0];
        [$where, $params] = $this->buildWhere($module, $columns);
        $where .= ' AND ' . $this->quoteIdent($pk) . ' = ?';
        $params[] = $id;
        $existsStmt = $this->db->prepare(
            'SELECT COUNT(*) FROM ' . $this->quoteIdent($table) . " WHERE {$where}"
        );
        $existsStmt->execute($params);
        if ((int)$existsStmt->fetchColumn() < 1) {
            $this->jsonResponse(['success' => false, 'error' => 'Record not found'], 404);
            return;
        }

        $reflectionClass = new \ReflectionClass($class);
        $constructor = $reflectionClass->getConstructor();
        // Convention: a service that needs dependencies takes the Database as
        // its first required constructor arg (LeadChurn takes none).
        $service = ($constructor !== null && $constructor->getNumberOfRequiredParameters() > 0)
            ? $reflectionClass->newInstance($this->db)
            : $reflectionClass->newInstance();
        $result = $reflection->invokeArgs($service, $callArgs);

        try {
            (new \App\Services\AuditService($this->db))->log(
                'admin_module_service_action',
                (int)($GLOBALS['api_user_id'] ?? 0),
                (string)($GLOBALS['api_user_role'] ?? ''),
                $table,
                $id,
                "{$actionKey} via mobile admin module '{$slug}'",
                ['service' => $class, 'method' => $method]
            );
        } catch (\Throwable $auditError) {
            error_log('AdminModuleApiController service audit error: ' . $auditError->getMessage());
        }

        if (is_array($result) && array_key_exists('success', $result) && $result['success'] === false) {
            $this->jsonResponse([
                'success' => false,
                'error' => (string)($result['error'] ?? 'Action failed'),
            ], 422);
            return;
        }
        $this->jsonResponse([
            'success' => true,
            'message' => ($action['label'] ?? 'Action') . ' done',
            'result' => $result,
        ]);
    }

    // ───────────────────────────── CSV export ─────────────────────────────

    /**
     * GET /api/v2/mobile/admin/module/{slug}/export
     * Streams the same filtered list as CSV (allow-listed columns only,
     * hard 5000-row cap, formula-injection guarded). Read-only.
     */
    public function export(string $slug): void
    {
        try {
            $module = $this->moduleOrFail($slug);
            $source = $module['source'];
            $table = $this->assertTable($source['table']);
            $columns = $this->tableColumns($table);
            $select = $this->assertColumns($columns, $module['list']['columns'] ?? ['id'], true);
            if ($select === []) {
                $select = $this->assertColumns($columns, [$source['pk'] ?? 'id']);
            }

            [$where, $params] = $this->buildWhere($module, $columns);
            [$where, $params] = $this->applySearch($module, $columns, $where, $params);
            [$where, $params] = $this->applyFilters($module, $columns, $where, $params);
            $orderBy = $this->orderBy($module, $columns);

            $selectSql = implode(', ', array_map([$this, 'quoteIdent'], $select));
            $stmt = $this->db->prepare(
                "SELECT {$selectSql} FROM {$this->quoteIdent($table)} WHERE {$where} ORDER BY {$orderBy} LIMIT 5000"
            );
            $stmt->execute($params);

            header('Content-Type: text/csv; charset=utf-8');
            header('Content-Disposition: attachment; filename="' . preg_replace('/[^a-z0-9-]/', '', $slug) . '-' . date('Ymd-His') . '.csv"');
            header('X-Content-Type-Options: nosniff');
            $out = fopen('php://output', 'w');
            fputcsv($out, $select);
            while ($row = $stmt->fetch(\PDO::FETCH_ASSOC)) {
                $line = [];
                foreach ($select as $col) {
                    $line[] = $this->csvCell($row[$col] ?? '');
                }
                fputcsv($out, $line);
            }
            fclose($out);
        } catch (\Throwable $e) {
            error_log('AdminModuleApiController::export error: ' . $e->getMessage());
            $this->jsonResponse(['success' => false, 'error' => 'Module export failed'], 500);
        }
    }

    /** CSV formula-injection guard: a leading =,+,-,@ (or tab/CR) is neutralized. */
    private function csvCell($value): string
    {
        $value = (string)$value;
        if ($value !== '' && preg_match('/^[=+\-@\t\r]/', $value)) {
            return "'" . $value;
        }
        return $value;
    }

    // ───────────────────────────── Registry / auth ─────────────────────────────

    /** @return array<string, array<string, mixed>> */
    private function registry(): array
    {
        if ($this->registryCache === null) {
            $root = defined('APP_ROOT') ? APP_ROOT : dirname(__DIR__, 4);
            $path = $root . '/config/admin_modules.php';
            $loaded = is_file($path) ? require $path : [];
            $this->registryCache = is_array($loaded) ? $loaded : [];
        }
        return $this->registryCache;
    }

    /** @return array<string, mixed> */
    private function moduleOrFail(string $slug, bool $requireEdit = false): array
    {
        if (!preg_match('/^[a-z0-9-]+$/', $slug)) {
            $this->jsonResponse(['success' => false, 'error' => 'Invalid module'], 400);
            exit;
        }
        $modules = $this->registry();
        if (!isset($modules[$slug]) || !is_array($modules[$slug])) {
            $this->jsonResponse(['success' => false, 'error' => 'Unknown module'], 404);
            exit;
        }
        if (!$this->roleCanView($modules[$slug], $requireEdit)) {
            $this->jsonResponse(['success' => false, 'error' => 'Not permitted for this role'], 403);
            exit;
        }
        return $modules[$slug];
    }

    /**
     * Mirrors the web admin gate: super_admin AND admin always pass; every
     * other role needs can_view on the module's sidebar URL (or a sub-page).
     * The web check has no tenant predicate on permission rows (they are
     * role+menu config, not tenant data), so neither does this one.
     *
     * @param array<string, mixed> $module
     */
    private function roleCanView(array $module, bool $requireEdit = false): bool
    {
        $role = strtolower(trim((string)($GLOBALS['api_user_role'] ?? '')));
        if (in_array($role, ['super_admin', 'admin'], true)) {
            return true;
        }
        if ($role === '' || empty($module['web_url'])) {
            return false;
        }
        $url = (string)$module['web_url'];
        $prefix = (string)($module['web_prefix'] ?? $url);
        $editClause = $requireEdit ? ' AND p.can_edit = 1' : '';
        try {
            $stmt = $this->db->prepare(
                'SELECT COUNT(*) FROM admin_menu_items i
                 JOIN admin_role_menu_permissions p ON p.menu_item_id = i.id
                 WHERE p.role = ? AND p.can_view = 1 AND i.is_active = 1' . $editClause . '
                   AND (i.url = ? OR i.url = ? OR i.url LIKE ?)'
            );
            $stmt->execute([$role, $url, $prefix, $prefix . '/%']);
            return (int)$stmt->fetchColumn() > 0;
        } catch (\Throwable $e) {
            error_log('AdminModuleApiController::roleCanView error: ' . $e->getMessage());
            return false;
        }
    }

    // ───────────────────────────── SQL building ─────────────────────────────

    /**
     * Base tenant + soft-delete + row-scope predicate.
     *
     * @param array<string, mixed> $module
     * @param array<int, string> $columns
     * @return array{0: string, 1: array<int, mixed>}
     */
    private function buildWhere(array $module, array $columns): array
    {
        $where = '1=1';
        $params = [];
        $source = $module['source'];
        $tenantColumn = $source['tenant_column'] ?? null;
        if (is_string($tenantColumn) && $tenantColumn !== '') {
            $tenantColumn = $this->assertColumns($columns, [$tenantColumn])[0];
            $tenantId = (int)$this->tenantId();
            if ($tenantId > 1) {
                $where .= ' AND ' . $this->quoteIdent($tenantColumn) . ' = ?';
                $params[] = $tenantId;
            }
        }
        $softDelete = $source['soft_delete'] ?? null;
        if (is_string($softDelete) && $softDelete !== '') {
            // Strict: a declared soft-delete column that disappeared must fail
            // loudly, never silently surface deleted rows (security audit LOW-4).
            $softDelete = $this->assertColumns($columns, [$softDelete])[0];
            $where .= ' AND ' . $this->quoteIdent($softDelete) . ' IS NULL';
        }
        // Row-level visibility mirror of the web desk's ownership filters
        // (e.g. Lead desk: non-admins see their own leads, managers their team).
        $scope = $source['scope'] ?? null;
        if (is_array($scope) && !empty($scope['column'])) {
            $role = strtolower((string)($GLOBALS['api_user_role'] ?? ''));
            if (!in_array($role, ['super_admin', 'admin'], true)) {
                $userId = (int)($GLOBALS['api_user_id'] ?? 0);
                if ($userId <= 0) {
                    throw new \RuntimeException('Scoped module without an authenticated user');
                }
                $scopeColumn = $this->assertColumns($columns, [(string)$scope['column']])[0];
                $quoted = $this->quoteIdent($scopeColumn);
                $teamColumnAvailable = in_array('reports_to', $this->tableColumns('users'), true);
                if (($scope['mode'] ?? 'self') === 'self_team' && $teamColumnAvailable) {
                    $where .= " AND ({$quoted} = ? OR {$quoted} IN (SELECT id FROM users WHERE reports_to = ?))";
                    $params[] = $userId;
                    $params[] = $userId;
                } else {
                    if (($scope['mode'] ?? 'self') === 'self_team') {
                        // Never widen for a missing column: fall back to self.
                        error_log('AdminModuleApiController: users.reports_to missing; self scope only');
                    }
                    $where .= " AND {$quoted} = ?";
                    $params[] = $userId;
                }
            }
        }
        return [$where, $params];
    }

    /**
     * @param array<string, mixed> $module
     * @param array<int, string> $columns
     * @param array<int, mixed> $params
     * @return array{0: string, 1: array<int, mixed>}
     */
    private function applySearch(array $module, array $columns, string $where, array $params): array
    {
        $search = trim((string)($_GET['search'] ?? ''));
        if ($search === '') {
            return [$where, $params];
        }
        $search = mb_substr($search, 0, 100);
        $searchable = $this->assertColumns($columns, $module['list']['search'] ?? []);
        if ($searchable === []) {
            return [$where, $params];
        }
        $parts = [];
        foreach ($searchable as $col) {
            $parts[] = $this->quoteIdent($col) . ' LIKE ?';
            $params[] = '%' . $search . '%';
        }
        return [$where . ' AND (' . implode(' OR ', $parts) . ')', $params];
    }

    /**
     * @param array<string, mixed> $module
     * @param array<int, string> $columns
     * @param array<int, mixed> $params
     * @return array{0: string, 1: array<int, mixed>}
     */
    private function applyFilters(array $module, array $columns, string $where, array $params): array
    {
        $declared = $module['list']['filters'] ?? [];
        if (!is_array($declared)) {
            return [$where, $params];
        }
        foreach ($declared as $column => $options) {
            if (!array_key_exists($column, $_GET)) {
                continue;
            }
            $value = trim((string)$_GET[$column]);
            if ($value === '') {
                continue;
            }
            $column = $this->assertColumns($columns, [$column])[0];
            if (is_array($options) && !array_key_exists($value, $options)) {
                continue; // unknown filter value: ignore, never inject
            }
            $where .= ' AND ' . $this->quoteIdent($column) . ' = ?';
            $params[] = $value;
        }
        return [$where, $params];
    }

    /**
     * @param array<string, mixed> $module
     * @param array<int, string> $columns
     */
    private function orderBy(array $module, array $columns): string
    {
        $order = $module['list']['order'] ?? null;
        if (is_array($order) && count($order) >= 1) {
            $column = $this->assertColumns($columns, [(string)$order[0]])[0];
            $dir = strtoupper((string)($order[1] ?? 'DESC')) === 'ASC' ? 'ASC' : 'DESC';
            return $this->quoteIdent($column) . ' ' . $dir;
        }
        $pk = (string)($module['source']['pk'] ?? 'id');
        return $this->quoteIdent((in_array($pk, $columns, true) ? $pk : 'id')) . ' DESC';
    }

    // ───────────────────────────── Schema guards ─────────────────────────────

    private function assertTable(string $table): string
    {
        if (!preg_match('/^[a-z0-9_]+$/', $table)) {
            throw new \RuntimeException('Invalid registry table');
        }
        if ($this->tableColumns($table) === []) {
            throw new \RuntimeException('Registry table does not exist: ' . $table);
        }
        return $table;
    }

    /** @return array<int, string> */
    private function tableColumns(string $table): array
    {
        if (isset($this->tableColumnsCache[$table])) {
            return $this->tableColumnsCache[$table];
        }
        $stmt = $this->db->prepare(
            'SELECT column_name FROM information_schema.columns
             WHERE table_schema = DATABASE() AND table_name = ? ORDER BY ordinal_position'
        );
        $stmt->execute([$table]);
        $cols = [];
        foreach ($stmt->fetchAll(\PDO::FETCH_ASSOC) as $row) {
            $cols[] = (string)($row['column_name'] ?? $row['COLUMN_NAME'] ?? '');
        }
        $cols = array_values(array_filter($cols, static fn($c) => $c !== ''));
        $this->tableColumnsCache[$table] = $cols;
        return $cols;
    }

    /**
     * @param array<int, string> $available
     * @param array<int, string> $wanted
     * @param bool $dropSensitive Output columns: keep going (logged) instead of
     *                            failing the whole screen; identifiers stay strict.
     * @return array<int, string>
     */
    private function assertColumns(array $available, array $wanted, bool $dropSensitive = false): array
    {
        $out = [];
        foreach ($wanted as $col) {
            if (!is_string($col) || !preg_match('/^[a-z0-9_]+$/', $col)) {
                throw new \RuntimeException('Invalid registry column');
            }
            if (preg_match(self::SENSITIVE_COLUMN_PATTERN, $col)) {
                if ($dropSensitive) {
                    error_log('AdminModuleApiController dropped sensitive registry column: ' . $col);
                    continue;
                }
                throw new \RuntimeException('Registry tried to expose a sensitive column: ' . $col);
            }
            if (!in_array($col, $available, true)) {
                throw new \RuntimeException('Registry column missing from table: ' . $col);
            }
            $out[] = $col;
        }
        return $out;
    }

    private function quoteIdent(string $ident): string
    {
        if (!preg_match('/^[a-z0-9_]+$/', $ident)) {
            throw new \RuntimeException('Invalid identifier');
        }
        return '`' . $ident . '`';
    }

    /**
     * Client-facing description of a module (no table names, no internals).
     *
     * @param array<string, mixed> $module
     * @return array<string, mixed>
     */
    private function publicSchema(array $module, string $slug): array
    {
        $actions = [];
        foreach (($module['actions'] ?? []) as $key => $action) {
            $type = (string)($action['type'] ?? 'update');
            if (!in_array($type, ['update', 'service'], true)) {
                continue;
            }
            $actions[] = [
                'key' => $key,
                'label' => $action['label'] ?? $key,
                'type' => $type,
                'options' => $action['options'] ?? [],
                'confirm' => (bool)($action['confirm'] ?? false),
            ];
        }
        return [
            'slug' => $slug,
            'label' => $module['label'] ?? $slug,
            'section' => $module['section'] ?? 'main',
            'web_url' => $module['web_url'] ?? '',
            'read_only_reason' => $module['read_only_reason'] ?? null,
            'list_columns' => array_values($module['list']['columns'] ?? []),
            'detail_columns' => array_values($module['detail']['columns'] ?? []),
            'searchable' => array_values($module['list']['search'] ?? []),
            'filters' => $module['list']['filters'] ?? [],
            'actions' => $actions,
        ];
    }
}
