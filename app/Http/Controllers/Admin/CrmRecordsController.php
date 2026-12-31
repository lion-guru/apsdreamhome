<?php

namespace App\Http\Controllers\Admin;

use App\Traits\TenantAwareTrait;

/**
 * Read-only web admin pages for CRM/registry modules that do not yet have a
 * bespoke screen. Data shape comes from config/admin_modules.php (code-owned).
 * Tenant isolation: tenant-scoped tables are always constrained via
 * TenantAwareTrait; global_table modules are explicitly marked in the registry.
 */
class CrmRecordsController extends AdminController
{
    use TenantAwareTrait;

    /** @var array<string, mixed>|null */
    private ?array $registryCache = null;

    /** @var array<string, array<int, string>> */
    private array $tableColumnsCache = [];

    public function index(string $slug)
    {
        $this->requireAdmin();
        $module = $this->moduleOr404($slug);
        if (!is_array($module)) {
            return null;
        }

        try {
            $source = $module['source'];
            $table = $this->assertTable((string)($source['table'] ?? ''));
            $columns = $this->tableColumns($table);

            $list = is_array($module['list'] ?? null) ? $module['list'] : [];
            $select = $this->assertColumns($columns, is_array($list['columns'] ?? null) ? $list['columns'] : ['id']);
            if ($select === []) {
                $select = $this->assertColumns($columns, [(string)($source['pk'] ?? 'id')]);
            }

            $page = min(100000, max(1, (int)($_GET['page'] ?? 1)));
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
            $rows = $stmt->fetchAll(\PDO::FETCH_ASSOC) ?: [];

            $filters = [];
            foreach ((array)($list['filters'] ?? []) as $col => $options) {
                if (in_array($col, $columns, true) && is_array($options)) {
                    $filters[$col] = $options;
                }
            }

            return $this->render('admin/crm/records/index', [
                'page_title' => (string)($module['label'] ?? $slug),
                'slug' => $slug,
                'module' => $module,
                'rows' => $rows,
                'columns' => $select,
                'filters' => $filters,
                'search' => (string)($_GET['q'] ?? ''),
                'active_filters' => $this->activeFilters($module, $columns),
                'pagination' => [
                    'page' => $page,
                    'limit' => $limit,
                    'total' => $total,
                    'total_pages' => max(1, (int)ceil($total / $limit)),
                ],
            ]);
        } catch (\Throwable $e) {
            error_log('CrmRecordsController::index error: ' . $e->getMessage());
            $this->setFlash('error', 'Record list could not be loaded.');
            return $this->render('admin/crm/records/index', [
                'page_title' => (string)($module['label'] ?? $slug),
                'slug' => $slug,
                'module' => $module,
                'rows' => [],
                'columns' => [],
                'filters' => [],
                'search' => '',
                'active_filters' => [],
                'pagination' => ['page' => 1, 'limit' => 25, 'total' => 0, 'total_pages' => 1],
            ]);
        }
    }

    public function show(string $slug, $id)
    {
        $this->requireAdmin();
        $module = $this->moduleOr404($slug);
        if (!is_array($module)) {
            return null;
        }

        $id = (int)$id;
        if ($id <= 0) {
            http_response_code(404);
            echo 'Not found';
            return null;
        }

        try {
            $source = $module['source'];
            $table = $this->assertTable((string)($source['table'] ?? ''));
            $columns = $this->tableColumns($table);
            $pk = $this->assertColumns($columns, [(string)($source['pk'] ?? 'id')])[0] ?? 'id';
            $detailCols = $this->assertColumns($columns, is_array($module['detail']['columns'] ?? null) ? $module['detail']['columns'] : ($module['list']['columns'] ?? ['id']));
            if ($detailCols === []) {
                $detailCols = [$pk];
            }

            [$where, $params] = $this->buildWhere($module, $columns);
            $where .= ' AND ' . $this->quoteIdent($pk) . ' = ?';
            $params[] = $id;

            $selectSql = implode(', ', array_map([$this, 'quoteIdent'], $detailCols));
            $stmt = $this->db->prepare(
                'SELECT ' . $selectSql . ' FROM ' . $this->quoteIdent($table) . ' WHERE ' . $where . ' LIMIT 1'
            );
            $stmt->execute($params);
            $row = $stmt->fetch(\PDO::FETCH_ASSOC);
            if (!$row) {
                http_response_code(404);
                echo 'Not found';
                return null;
            }

            return $this->render('admin/crm/records/show', [
                'page_title' => (string)($module['label'] ?? $slug) . ' #' . $id,
                'slug' => $slug,
                'module' => $module,
                'row' => $row,
                'pk' => $pk,
            ]);
        } catch (\Throwable $e) {
            error_log('CrmRecordsController::show error: ' . $e->getMessage());
            $this->setFlash('error', 'Record could not be loaded.');
            header('Location: ' . BASE_URL . '/admin/crm/records/' . rawurlencode($slug));
            exit;
        }
    }

    /** @return array<string, mixed>|null */
    private function moduleOr404(string $slug): ?array
    {
        $slug = trim($slug);
        $module = $this->registry()[$slug] ?? null;
        if (!is_array($module)) {
            http_response_code(404);
            echo 'Module not found';
            return null;
        }
        return $module;
    }

    /** @return array<string, mixed> */
    private function registry(): array
    {
        if ($this->registryCache !== null) {
            return $this->registryCache;
        }
        $path = dirname(__DIR__, 4) . '/config/admin_modules.php';
        if (!is_file($path)) {
            $path = dirname(__DIR__, 3) . '/config/admin_modules.php';
        }
        $data = is_file($path) ? require $path : [];
        $this->registryCache = is_array($data) ? $data : [];
        return $this->registryCache;
    }

    private function assertTable(string $table): string
    {
        if (!preg_match('/^[a-zA-Z0-9_]+$/', $table)) {
            throw new \InvalidArgumentException('Invalid module table');
        }
        $stmt = $this->db->prepare(
            'SELECT 1 FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = ? LIMIT 1'
        );
        $stmt->execute([$table]);
        if (!$stmt->fetchColumn()) {
            throw new \RuntimeException('Module table missing');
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
            'SELECT column_name FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = ? ORDER BY ordinal_position'
        );
        $stmt->execute([$table]);
        $cols = $stmt->fetchAll(\PDO::FETCH_COLUMN) ?: [];
        $this->tableColumnsCache[$table] = array_values(array_filter($cols, static fn($c) => is_string($c) && $c !== ''));
        return $this->tableColumnsCache[$table];
    }

    /**
     * @param array<int, string> $columns
     * @param array<int, mixed> $wanted
     * @return array<int, string>
     */
    private function assertColumns(array $columns, array $wanted): array
    {
        $out = [];
        foreach ($wanted as $col) {
            if (!is_string($col) || !preg_match('/^[a-zA-Z0-9_]+$/', $col)) {
                continue;
            }
            if (in_array($col, $columns, true) && !in_array($col, $out, true)) {
                $out[] = $col;
            }
        }
        return $out;
    }

    private function quoteIdent(string $name): string
    {
        return '`' . str_replace('`', '``', $name) . '`';
    }

    /**
     * @param array<string, mixed> $module
     * @param array<int, string> $columns
     * @return array{0:string,1:array<int,mixed>}
     */
    private function buildWhere(array $module, array $columns): array
    {
        $source = is_array($module['source'] ?? null) ? $module['source'] : [];
        $global = (bool)($source['global_table'] ?? $module['global_table'] ?? false);
        $tenantColumn = (string)($source['tenant_column'] ?? 'tenant_id');
        if (!$global && in_array($tenantColumn, $columns, true)) {
            return [$this->quoteIdent($tenantColumn) . ' = ?', [(int)$this->tenantId()]];
        }
        return ['1=1', []];
    }

    /**
     * @param array<string, mixed> $module
     * @param array<int, string> $columns
     * @param array<int, mixed> $params
     * @return array{0:string,1:array<int,mixed>}
     */
    private function applySearch(array $module, array $columns, string $where, array $params): array
    {
        $q = trim((string)($_GET['q'] ?? ''));
        if ($q === '') {
            return [$where, $params];
        }
        $list = is_array($module['list'] ?? null) ? $module['list'] : [];
        $searchCols = $this->assertColumns($columns, is_array($list['search'] ?? null) ? $list['search'] : []);
        if ($searchCols === []) {
            return [$where, $params];
        }
        $parts = [];
        foreach ($searchCols as $col) {
            $parts[] = $this->quoteIdent($col) . ' LIKE ?';
            $params[] = '%' . $q . '%';
        }
        $where .= ' AND (' . implode(' OR ', $parts) . ')';
        return [$where, $params];
    }

    /**
     * @param array<string, mixed> $module
     * @param array<int, string> $columns
     * @param array<int, mixed> $params
     * @return array{0:string,1:array<int,mixed>}
     */
    private function applyFilters(array $module, array $columns, string $where, array $params): array
    {
        $list = is_array($module['list'] ?? null) ? $module['list'] : [];
        $filters = is_array($list['filters'] ?? null) ? $list['filters'] : [];
        foreach ($filters as $col => $options) {
            if (!is_string($col) || !in_array($col, $columns, true) || !is_array($options)) {
                continue;
            }
            if (!isset($_GET[$col]) || (string)$_GET[$col] === '') {
                continue;
            }
            $val = (string)$_GET[$col];
            $allowed = array_map('strval', array_keys($options));
            if (!in_array($val, $allowed, true)) {
                continue;
            }
            $where .= ' AND ' . $this->quoteIdent($col) . ' = ?';
            $params[] = $val;
        }
        return [$where, $params];
    }

    /**
     * @param array<string, mixed> $module
     * @param array<int, string> $columns
     * @return array<string, string>
     */
    private function activeFilters(array $module, array $columns): array
    {
        $active = [];
        $list = is_array($module['list'] ?? null) ? $module['list'] : [];
        $filters = is_array($list['filters'] ?? null) ? $list['filters'] : [];
        foreach ($filters as $col => $options) {
            if (!is_string($col) || !in_array($col, $columns, true) || !is_array($options)) {
                continue;
            }
            if (isset($_GET[$col]) && (string)$_GET[$col] !== '') {
                $active[$col] = (string)$_GET[$col];
            }
        }
        return $active;
    }

    /**
     * @param array<string, mixed> $module
     * @param array<int, string> $columns
     */
    private function orderBy(array $module, array $columns): string
    {
        $list = is_array($module['list'] ?? null) ? $module['list'] : [];
        $order = is_array($list['order'] ?? null) ? $list['order'] : [];
        $col = is_string($order[0] ?? null) ? $order[0] : 'id';
        $dir = strtoupper((string)($order[1] ?? 'DESC')) === 'ASC' ? 'ASC' : 'DESC';
        if (!in_array($col, $columns, true)) {
            $col = in_array('id', $columns, true) ? 'id' : ($columns[0] ?? 'id');
        }
        return $this->quoteIdent($col) . ' ' . $dir;
    }
}
