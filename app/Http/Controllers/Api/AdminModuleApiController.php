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

    /** @var array<string, array{view: bool, edit: bool}>|null */
    private ?array $rolePermissionsCache = null;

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
                $canEdit = $this->roleCanView($module, true);
                $out[] = [
                    'slug' => $slug,
                    'label' => $module['label'] ?? $slug,
                    'section' => $module['section'] ?? 'main',
                    'web_url' => $module['web_url'] ?? '',
                    'can_edit' => $canEdit,
                    // Never advertise actions the caller cannot run (review #5).
                    'action_count' => $canEdit ? count($module['actions'] ?? []) : 0,
                    'searchable' => !empty($module['list']['search']),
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
                'schema' => $this->publicSchema($module, $slug, $this->roleCanView($module, true)),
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
                'schema' => $this->publicSchema($module, $slug, $this->roleCanView($module, true)),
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
            $module = $this->moduleOrFail($slug);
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
            // Writes need can_edit by default; an explicitly declared
            // read-only service may opt out (review INFO-13).
            $actionType = (string)($action['type'] ?? 'update');
            $requiresEdit = (bool)($action['requires_edit'] ?? true);
            if ($requiresEdit && !$this->roleCanView($module, true)) {
                $this->jsonResponse(['success' => false, 'error' => 'Not permitted for this role'], 403);
                return;
            }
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
            }

            // Audit every action attempt on an existing record - including a
            // no-op (already set) so "who tried what" is never lost.
            try {
                (new \App\Services\AuditService($this->db))->log(
                    'admin_module_action',
                    (int)($GLOBALS['api_user_id'] ?? 0),
                    (string)($GLOBALS['api_user_role'] ?? ''),
                    $table,
                    $id,
                    "{$actionKey} -> {$value} via mobile admin module '{$slug}'",
                    ['field' => $field, 'value' => $value, 'changed' => $changed > 0]
                );
            } catch (\Throwable $auditError) {
                error_log('AdminModuleApiController audit error: ' . $auditError->getMessage());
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
        $failed = is_array($result) && array_key_exists('success', $result) && $result['success'] === false;

        try {
            (new \App\Services\AuditService($this->db))->log(
                'admin_module_service_action',
                (int)($GLOBALS['api_user_id'] ?? 0),
                (string)($GLOBALS['api_user_role'] ?? ''),
                $table,
                $id,
                "{$actionKey} via mobile admin module '{$slug}'",
                ['service' => $class, 'method' => $method],
                $failed ? 'failed' : 'success'
            );
        } catch (\Throwable $auditError) {
            error_log('AdminModuleApiController service audit error: ' . $auditError->getMessage());
        }

        if ($failed) {
            $this->jsonResponse([
                'success' => false,
                // Services use either key; never hide the real reason.
                'error' => (string)($result['error'] ?? $result['message'] ?? 'Action failed'),
            ], 422);
            return;
        }
        $this->jsonResponse([
            'success' => true,
            'message' => ($action['label'] ?? 'Action') . ' done',
            'result' => $result,
        ]);
    }

    // ───────────────────────────── Forms (create/edit) ─────────────────────────────

    /**
     * GET /api/v2/mobile/admin/module/{slug}/form
     * Create/edit field schema for this module (registry-owned).
     */
    public function form(string $slug): void
    {
        try {
            $module = $this->moduleOrFail($slug);
            $createFields = $this->safeFormFields($this->formCreateFields($module));
            $editFields = $this->safeFormFields($this->formEditFields($module));
            $canEdit = $this->roleCanView($module, true);
            $this->jsonResponse([
                'success' => true,
                'data' => [
                    'slug' => $slug,
                    'label' => $module['label'] ?? $slug,
                    'can_create' => $canEdit && $createFields !== [],
                    'can_edit' => $canEdit && $editFields !== [],
                    'fields' => $this->publicFormFields($createFields),
                    'edit_fields' => array_keys($editFields),
                ],
            ]);
        } catch (\Throwable $e) {
            error_log('AdminModuleApiController::form error: ' . $e->getMessage());
            $this->jsonResponse(['success' => false, 'error' => 'Module form failed'], 500);
        }
    }

    /**
     * POST /api/v2/mobile/admin/module/{slug}
     * Body: {"fields": {"name": "value", ...}} - registry fields only.
     */
    public function create(string $slug): void
    {
        try {
            $module = $this->moduleOrFail($slug);
            if (!$this->roleCanView($module, true)) {
                $this->jsonResponse(['success' => false, 'error' => 'Not permitted for this role'], 403);
                return;
            }
            $createFields = $this->safeFormFields($this->formCreateFields($module));
            if ($createFields === []) {
                $this->jsonResponse(['success' => false, 'error' => 'This module has no create form'], 400);
                return;
            }
            $writer = new \App\Services\AdminModuleWriteService($this->pdoOrFail());
            [$values, $errors] = $writer->validate($createFields, $this->requestFields());
            if ($errors !== []) {
                $this->jsonResponse(['success' => false, 'error' => 'Validation failed', 'field_errors' => $errors], 400);
                return;
            }
            if ($values === []) {
                $this->jsonResponse(['success' => false, 'error' => 'Nothing to save'], 400);
                return;
            }

            $source = $module['source'];
            $table = $this->assertTable($source['table']);
            $columns = $this->tableColumns($table);
            if (!in_array('tenant_id', $columns, true)) {
                // Global reference tables are read-only: a write has no tenant
                // column to scope it, so it would be unsafe by construction.
                $this->jsonResponse(['success' => false, 'error' => 'This module is read-only (global table)'], 400);
                return;
            }
            $pk = $this->assertColumns($columns, [$source['pk'] ?? 'id'])[0];
            [$where, $params] = $this->buildWhere($module, $columns);
            $readColumns = $this->assertColumns($columns, $module['detail']['columns'] ?? $module['list']['columns'] ?? [$pk], true);

            try {
                $row = $writer->create($table, $pk, $values, (int)$this->tenantId(), $where, $params, $readColumns);
            } catch (\PDOException $e) {
                $sqlCode = (int)($e->errorInfo[1] ?? 0);
                if ($sqlCode === 1062) {
                    $this->jsonResponse(['success' => false, 'error' => 'Duplicate entry - a unique field (e.g. slug) already exists'], 409);
                    return;
                }
                if ($sqlCode === 1452) {
                    $this->jsonResponse(['success' => false, 'error' => 'Related record does not exist - check the linked ID'], 400);
                    return;
                }
                throw $e;
            }
            $this->auditModuleWrite('admin_module_create', $table, (int)($row[$pk] ?? 0), $slug, array_keys($values));
            $this->jsonResponse(['success' => true, 'message' => ($module['label'] ?? 'Record') . ' created', 'data' => $row]);
        } catch (\Throwable $e) {
            error_log('AdminModuleApiController::create error: ' . $e->getMessage());
            $this->jsonResponse(['success' => false, 'error' => 'Create failed'], 500);
        }
    }

    /**
     * POST /api/v2/mobile/admin/module/{slug}/{id}
     * Body: {"fields": {"name": "value", ...}} - registry edit fields only.
     */
    public function update(string $slug, $id): void
    {
        try {
            $module = $this->moduleOrFail($slug);
            if (!$this->roleCanView($module, true)) {
                $this->jsonResponse(['success' => false, 'error' => 'Not permitted for this role'], 403);
                return;
            }
            $id = (int)$id;
            if ($id <= 0) {
                $this->jsonResponse(['success' => false, 'error' => 'Invalid record id'], 400);
                return;
            }
            $editFields = $this->safeFormFields($this->formEditFields($module));
            if ($editFields === []) {
                $this->jsonResponse(['success' => false, 'error' => 'This module has no edit form'], 400);
                return;
            }
            $writer = new \App\Services\AdminModuleWriteService($this->pdoOrFail());
            [$values, $errors] = $writer->validate($editFields, $this->requestFields());
            if ($errors !== []) {
                $this->jsonResponse(['success' => false, 'error' => 'Validation failed', 'field_errors' => $errors], 400);
                return;
            }
            if ($values === []) {
                $this->jsonResponse(['success' => false, 'error' => 'Nothing to save'], 400);
                return;
            }

            $source = $module['source'];
            $table = $this->assertTable($source['table']);
            $columns = $this->tableColumns($table);
            if (!in_array('tenant_id', $columns, true)) {
                $this->jsonResponse(['success' => false, 'error' => 'This module is read-only (global table)'], 400);
                return;
            }
            $pk = $this->assertColumns($columns, [$source['pk'] ?? 'id'])[0];
            [$where, $params] = $this->buildWhere($module, $columns);
            $readColumns = $this->assertColumns($columns, $module['detail']['columns'] ?? $module['list']['columns'] ?? [$pk], true);

            try {
                $result = $writer->update($table, $pk, $id, $values, $where, $params, $readColumns);
            } catch (\PDOException $e) {
                $sqlCode = (int)($e->errorInfo[1] ?? 0);
                if ($sqlCode === 1062) {
                    $this->jsonResponse(['success' => false, 'error' => 'Duplicate entry - a unique field (e.g. slug) already exists'], 409);
                    return;
                }
                if ($sqlCode === 1452) {
                    $this->jsonResponse(['success' => false, 'error' => 'Related record does not exist - check the linked ID'], 400);
                    return;
                }
                throw $e;
            }
            if ($result['row'] === null) {
                $this->jsonResponse(['success' => false, 'error' => 'Record not found'], 404);
                return;
            }
            $this->auditModuleWrite('admin_module_update', $table, $id, $slug, array_keys($values));
            $this->jsonResponse([
                'success' => true,
                'message' => $result['changed'] ? 'Updated' : 'Already up to date',
                'data' => $result['row'],
            ]);
        } catch (\Throwable $e) {
            error_log('AdminModuleApiController::update error: ' . $e->getMessage());
            $this->jsonResponse(['success' => false, 'error' => 'Update failed'], 500);
        }
    }

    /** @param array<string, mixed> $module */
    private function formCreateFields(array $module): array
    {
        $form = is_array($module['form'] ?? null) ? $module['form'] : [];
        return is_array($form['create']['fields'] ?? null) ? $form['create']['fields'] : [];
    }

    /**
     * Defense in depth for the write path: a registry entry can never accept a
     * sensitive field, the tenant column or the primary key (review LOW-3).
     *
     * @param array<string, array<string, mixed>> $fields
     * @return array<string, array<string, mixed>>
     */
    private function safeFormFields(array $fields, string $pk = 'id'): array
    {
        $safe = [];
        foreach ($fields as $name => $field) {
            if ($name === 'tenant_id' || $name === $pk
                || preg_match(self::SENSITIVE_COLUMN_PATTERN, (string)$name)) {
                error_log('AdminModuleApiController dropped unsafe form field: ' . $name);
                continue;
            }
            $safe[$name] = $field;
        }
        return $safe;
    }

    /** @param array<string, mixed> $module */
    private function formEditFields(array $module): array
    {
        $form = is_array($module['form'] ?? null) ? $module['form'] : [];
        if (is_array($form['edit']['fields'] ?? null)) {
            return $form['edit']['fields'];
        }
        return $this->formCreateFields($module);
    }

    /**
     * @param array<string, array<string, mixed>> $fields
     * @return array<int, array<string, mixed>>
     */
    private function publicFormFields(array $fields): array
    {
        $out = [];
        foreach ($fields as $name => $field) {
            $out[] = [
                'name' => $name,
                'label' => $field['label'] ?? $name,
                'type' => $field['type'] ?? 'text',
                'required' => (bool)($field['required'] ?? false),
                'max' => $field['max'] ?? null,
                'min' => $field['min'] ?? null,
                'options' => $field['options'] ?? [],
                'default' => $field['default'] ?? null,
                'help' => $field['help'] ?? null,
            ];
        }
        return $out;
    }

    /** @return array<string, mixed> */
    private function requestFields(): array
    {
        $input = json_decode((string)(file_get_contents('php://input') ?: ''), true);
        if (!is_array($input)) {
            $input = $_POST;
        }
        $fields = $input['fields'] ?? $input;
        return is_array($fields) ? $fields : [];
    }

    private function pdoOrFail(): \PDO
    {
        $pdo = $this->db->getPdo();
        if (!$pdo instanceof \PDO) {
            throw new \RuntimeException('Database PDO unavailable');
        }
        return $pdo;
    }

    /** @param array<int, string> $fields */
    private function auditModuleWrite(string $action, string $table, int $entityId, string $slug, array $fields): void
    {
        try {
            (new \App\Services\AuditService($this->db))->log(
                $action,
                (int)($GLOBALS['api_user_id'] ?? 0),
                (string)($GLOBALS['api_user_role'] ?? ''),
                $table,
                $entityId,
                $action . " via mobile admin module '{$slug}'",
                ['fields' => $fields]
            );
        } catch (\Throwable $e) {
            error_log('AdminModuleApiController write audit error: ' . $e->getMessage());
        }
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
            $countStmt = $this->db->prepare("SELECT COUNT(*) FROM {$this->quoteIdent($table)} WHERE {$where}");
            $countStmt->execute($params);
            $totalRows = (int)$countStmt->fetchColumn();

            $stmt = $this->db->prepare(
                "SELECT {$selectSql} FROM {$this->quoteIdent($table)} WHERE {$where} ORDER BY {$orderBy} LIMIT 5000"
            );
            $stmt->execute($params);

            header('Content-Type: text/csv; charset=utf-8');
            header('Content-Disposition: attachment; filename="' . preg_replace('/[^a-z0-9-]/', '', $slug) . '-' . date('Ymd-His') . '.csv"');
            header('X-Content-Type-Options: nosniff');
            // Honest truncation signal: the client can tell the user.
            header('X-Export-Truncated: ' . ($totalRows > 5000 ? '1' : '0'));
            $out = fopen('php://output', 'w');
            // UTF-8 BOM: Excel on Windows otherwise garbles Hindi/non-ASCII names.
            fwrite($out, "\xEF\xBB\xBF");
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
        $url = (string)($module['web_url'] ?? '');
        if ($role === '' || $url === '') {
            return false;
        }
        // Exact URL only - the web gate checks the exact current URL, and a
        // single sub-page grant must not unlock the whole module (review #2).
        $perm = $this->rolePermissions()[$url] ?? null;
        if ($perm === null) {
            return false;
        }
        return $requireEdit ? $perm['edit'] : $perm['view'];
    }

    /**
     * All sidebar permissions for the current role, loaded once per request
     * (mirrors /admin/menu's tenant scoping).
     *
     * @return array<string, array{view: bool, edit: bool}>
     */
    private function rolePermissions(): array
    {
        if ($this->rolePermissionsCache !== null) {
            return $this->rolePermissionsCache;
        }
        $role = strtolower(trim((string)($GLOBALS['api_user_role'] ?? '')));
        $tenantId = (int)($GLOBALS['api_user_tenant_id'] ?? 1);
        $map = [];
        try {
            $stmt = $this->db->prepare(
                'SELECT i.url, MAX(p.can_view) AS can_view, MAX(p.can_edit) AS can_edit
                 FROM admin_menu_items i
                 JOIN admin_role_menu_permissions p ON p.menu_item_id = i.id
                 WHERE p.role = ? AND i.is_active = 1 AND p.tenant_id = ? AND i.tenant_id = ?
                 GROUP BY i.url'
            );
            $stmt->execute([$role, $tenantId, $tenantId]);
            foreach ($stmt->fetchAll(\PDO::FETCH_ASSOC) as $row) {
                $map[(string)$row['url']] = [
                    'view' => (int)$row['can_view'] > 0,
                    'edit' => (int)$row['can_edit'] > 0,
                ];
            }
        } catch (\Throwable $e) {
            error_log('AdminModuleApiController::rolePermissions error: ' . $e->getMessage());
        }
        return $this->rolePermissionsCache = $map;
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
        $isGlobal = (bool)($source['global_table'] ?? $module['global_table'] ?? false);
        if (is_string($tenantColumn) && $tenantColumn !== '') {
            $tenantColumn = $this->assertColumns($columns, [$tenantColumn])[0];
            $tenantId = (int)$this->tenantId();
            if ($tenantId > 1) {
                $where .= ' AND ' . $this->quoteIdent($tenantColumn) . ' = ?';
                $params[] = $tenantId;
            }
        } elseif (!$isGlobal) {
            // Fail closed: a registry entry that forgot its tenant column must
            // never serve every tenant's rows (review MEDIUM-1).
            throw new \RuntimeException('Registry module has no tenant_column');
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
    private function publicSchema(array $module, string $slug, bool $canEdit = false): array
    {
        $actions = [];
        if ($canEdit) {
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
        }
        // Advertise only what the data path can actually return: the same
        // sensitive-column filter is applied here (review #18).
        $safe = static fn(array $cols): array => array_values(array_filter(
            $cols,
            static fn($c) => !preg_match(self::SENSITIVE_COLUMN_PATTERN, (string)$c)
        ));
        return [
            'slug' => $slug,
            'label' => $module['label'] ?? $slug,
            'section' => $module['section'] ?? 'main',
            'web_url' => $module['web_url'] ?? '',
            'read_only_reason' => $module['read_only_reason'] ?? null,
            'can_edit' => $canEdit,
            'create_route' => $module['create_route'] ?? null,
            'list_columns' => $safe(array_values($module['list']['columns'] ?? [])),
            'detail_columns' => $safe(array_values($module['detail']['columns'] ?? [])),
            'searchable' => array_values($module['list']['search'] ?? []),
            'filters' => $module['list']['filters'] ?? [],
            'actions' => $actions,
        ];
    }
}
