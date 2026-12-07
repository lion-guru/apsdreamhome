<?php

namespace App\Traits;

/**
 * DataScopeTrait — Role-based data isolation for queries.
 *
 * Scopes a query by:
 *   1. tenant_id   — canonical convention (tenant > 1 scoped; tenant 1 is
 *                    the platform owner and unscoped, exactly like
 *                    ServiceTenantTrait::tenantSql() / TenantAwareTrait::
 *                    tenantWhere() elsewhere). Role scoping below still
 *                    applies for tenant 1. Tenant id is resolved locally
 *                    (TenantContext → session → 1) instead of composing
 *                    ServiceTenantTrait, so this trait can be used in ANY
 *                    class without trait-method collisions (controllers
 *                    commonly already use TenantAwareTrait, which defines
 *                    tenantId()/tenantWhere()/tenantInsertData() itself).
 *   2. user_id     — own-data-only for telecaller, agent, employee roles
 *   3. department  — department managers / employees (only when the caller
 *                    passes a $deptCol that exists on the target table)
 *   4. team        — managers see their own + team members' rows
 *                    (team = distinct crm_assignments.assigned_to where
 *                    assigned_by = manager; there is NO manager_id column
 *                    on employee_profiles — verified via SHOW COLUMNS)
 *
 * Usage in any controller/service:
 *   use App\Traits\DataScopeTrait;
 *
 *   $query = "SELECT * FROM leads WHERE status = ?";
 *   $params = [$status];
 *   $this->applyDataScope($query, $params, 'leads', 'assigned_to');
 *   // $query now has the scope fragment right after WHERE, and the scope
 *   // params are PREPENDED to $params so positional ? order stays correct.
 *
 * LIMITATIONS (read before wiring into a controller):
 *  - Designed for flat single-table queries. The fragment is inserted after
 *    the FIRST WHERE keyword; do not use on JOIN/subquery-heavy SQL without
 *    verifying the generated statement by hand.
 *  - $userCol/$deptCol are interpolated as identifiers, so they are
 *    validated against a strict identifier whitelist (fallback + error_log
 *    on anything else). Callers must still pass a column that EXISTS on
 *    the target table (verify with SHOW COLUMNS) or the query will 1054.
 *  - Wire one controller at a time and probe the live route; this trait is
 *    deliberately not applied globally.
 *
 * Roles and their data scope:
 *   super_admin / admin / ceo / cfo / cto / cmo / chro / director / *_director / *_head
 *                → tenant only (sees all within tenant)
 *   department_manager → tenant + department (requires $deptCol)
 *   manager / team_lead / *_manager → tenant + own/team user ids
 *   telecaller / telecalling_executive / support_executive / backoffice_staff
 *                → tenant + assigned_to = user_id
 *   agent / senior_agent / associate / senior_associate / franchise_owner
 *                → tenant + assigned_to = user_id (callers with an existing
 *                  "(assigned OR created)" manual scope pass $createdCol to
 *                  widen back to "(assigned = ? OR created = ?)")
 *   employee     → tenant + department (requires $deptCol), else own rows
 *   customer (and variants) → tenant + user_id = user_id
 */
trait DataScopeTrait
{
    /**
     * Tenant id with TenantAwareTrait/ServiceTenantTrait-identical semantics:
     * TenantContext first, then session, default 1 (platform owner).
     * Self-contained on purpose — see docblock (trait collision avoidance).
     */
    private function dataScopeTenantId(): int
    {
        try {
            if (class_exists('\App\Core\Middleware\TenantContext')) {
                return (int)\App\Core\Middleware\TenantContext::getId();
            }
        } catch (\Throwable $e) {
            // fall through to session/default
        }
        return (int)($_SESSION['tenant_id'] ?? 1);
    }

    /**
     * Current user's role from session.
     */
    protected function currentUserRole(): string
    {
        return (string)($_SESSION['role'] ?? $_SESSION['admin_role'] ?? 'guest');
    }

    /**
     * Current user's id from session.
     */
    protected function currentUserId(): int
    {
        return (int)($_SESSION['user_id'] ?? $_SESSION['admin_id'] ?? $_SESSION['associate_id'] ?? $_SESSION['agent_id'] ?? $_SESSION['employee_id'] ?? 0);
    }

    /**
     * Manager-type roles that see their team's rows.
     *
     * @return string[]
     */
    private function managerRoles(): array
    {
        return [
            'manager', 'team_lead', 'sales_manager', 'hr_manager', 'marketing_manager',
            'finance_manager', 'operations_manager', 'it_manager', 'property_manager',
            'land_manager', 'department_manager',
        ];
    }

    /**
     * Current user's department from employee_profiles (if a profile row exists).
     *
     * Deliberately NOT gated on users.role = 'employee': staff hold ~57
     * historic role strings (telecaller, hr_manager, …) and are normalized
     * to portals elsewhere. The profile row itself is the employee record.
     */
    protected function currentUserDepartment(): ?string
    {
        $userId = $this->currentUserId();
        if (!$userId) {
            return null;
        }

        $cacheKey = 'datascope_dept_' . $userId;
        $cached = \App\Core\Cache::remember($cacheKey, function () use ($userId) {
            try {
                $row = \App\Core\Database\Database::getInstance()->fetch(
                    "SELECT department FROM employee_profiles WHERE user_id = ? LIMIT 1",
                    [$userId]
                );
                return ($row && !empty($row['department'])) ? (string)$row['department'] : null;
            } catch (\Throwable $e) {
                return null;
            }
        }, 3600);

        return ($cached !== null && $cached !== '') ? (string)$cached : null;
    }

    /**
     * Validate an identifier that will be interpolated into SQL.
     * Falls back to a safe default (and logs) for anything non-identifier.
     */
    private function scopeColumn(string $col, string $fallback): string
    {
        if ($col === '') {
            return $fallback;
        }
        if (preg_match('/^[a-zA-Z_][a-zA-Z0-9_]*(\.[a-zA-Z_][a-zA-Z0-9_]*)?$/', $col) === 1) {
            return $col;
        }
        error_log('DataScopeTrait: rejected unsafe column name ' . $col . ', using ' . $fallback);
        return $fallback;
    }

    /**
     * Get the SQL WHERE fragment and params for the current user's data scope.
     *
     * @param string $table      Table name (documentary; column choice is caller's)
     * @param string $userCol    Owner column (default guessed per role; alias.column allowed)
     * @param string $deptCol    Department column ('' = no department scoping)
     * @param string $createdCol Optional creator column: own-scope branches widen to
     *                           "(owner = current OR creator = current)" — for callers whose
     *                           existing manual scope is already that OR (e.g. associate CRM),
     *                           so layering stays redundant instead of narrowing to assigned-only.
     *                           Ignored by privileged/manager/department branches.
     * @param string $associateCol Optional second-id-space column (dual-ID OR, precedence
     *                           over $createdCol). @param int $associateId Its id value
     *                           (e.g. associates.id); 0 falls back to single-owner scope.
     * @return array{where: string, params: array<int, mixed>}
     */
    public function getDataScope(string $table = '', string $userCol = '', string $deptCol = '', string $createdCol = '', string $associateCol = '', int $associateId = 0): array
    {
        $role = $this->currentUserRole();
        $userId = $this->currentUserId();
        $tenantId = $this->dataScopeTenantId();

        $where = [];
        $params = [];

        // Tenant scoping follows the canonical ServiceTenantTrait convention:
        // tenant 1 is the platform owner and is not tenant-filtered.
        if ($tenantId > 1) {
            $where[] = 'tenant_id = ?';
            $params[] = $tenantId;
        }

        $finish = function () use (&$where, &$params): array {
            return ['where' => $where ? implode(' AND ', $where) : '1=1', 'params' => $params];
        };

        // Own-row scope for own-data branches; widens to
        // "(owner = current OR creator = current)" when $createdCol is
        // passed and valid. Invalid createdCol falls back to owner-only.
        // Dual-ID mode (Phase 3 Unit 1): when $associateCol + $associateId
        // are given, the second operand uses that DIFFERENT id space
        // (e.g. plot_bookings: created_by=users.id OR associate_id=
        // associates.id) and takes precedence over $createdCol.
        $ownScope = function (string $fallbackCol) use (&$where, &$params, $userCol, $createdCol, $associateCol, $associateId, $userId): void {
            $col = $this->scopeColumn($userCol, $fallbackCol);
            $assoc = $associateCol !== '' ? $this->scopeColumn($associateCol, '') : '';
            if ($assoc !== '' && $associateId > 0) {
                $where[] = "({$col} = ? OR {$assoc} = ?)";
                $params[] = $userId;
                $params[] = $associateId;
                return;
            }
            $created = $createdCol !== '' ? $this->scopeColumn($createdCol, '') : '';
            if ($created !== '') {
                $where[] = "({$col} = ? OR {$created} = ?)";
                $params[] = $userId;
                $params[] = $userId;
            } else {
                $where[] = $col . ' = ?';
                $params[] = $userId;
            }
        };

        // Privileged roles see everything within the tenant.
        if (in_array($role, ['super_admin', 'admin', 'ceo', 'cfo', 'cto', 'cmo', 'chro', 'director'], true)
            || str_ends_with($role, '_director')
            || str_ends_with($role, '_head')) {
            return $finish();
        }

        // Department manager — own department's data (requires $deptCol).
        if ($role === 'department_manager') {
            $dept = $this->currentUserDepartment();
            if ($dept && $deptCol !== '') {
                $where[] = $this->scopeColumn($deptCol, 'department') . ' = ?';
                $params[] = $dept;
            }
            return $finish();
        }

        // Manager / team lead — own + team's data.
        if (in_array($role, $this->managerRoles(), true)) {
            $teamIds = $this->getTeamMemberIds($userId);
            $col = $this->scopeColumn($userCol, 'assigned_to');
            if (!empty($teamIds)) {
                $placeholders = implode(',', array_fill(0, count($teamIds), '?'));
                $where[] = $col . " IN ({$placeholders})";
                $params = array_merge($params, $teamIds);
            } else {
                $where[] = $col . ' = ?';
                $params[] = $userId;
            }
            return $finish();
        }

        // Telecaller / support executive — own leads/tasks only.
        if (in_array($role, ['telecaller', 'telecalling_executive', 'support_executive', 'backoffice_staff'], true)) {
            $ownScope('assigned_to');
            return $finish();
        }

        // Agent / associate — own leads/tasks only.
        if (in_array($role, ['agent', 'senior_agent', 'associate', 'senior_associate', 'franchise_owner'], true)) {
            $ownScope('assigned_to');
            return $finish();
        }

        // Employee (general) — own department if a dept column was given, else own rows.
        if ($role === 'employee') {
            $dept = $this->currentUserDepartment();
            if ($dept && $deptCol !== '') {
                $where[] = $this->scopeColumn($deptCol, 'department') . ' = ?';
                $params[] = $dept;
            } else {
                $ownScope('assigned_to');
            }
            return $finish();
        }

        // Customer — own data only.
        if (in_array($role, ['customer', 'user', 'premium_customer', 'verified_customer', 'guest_customer', 'builder', 'investor', 'farmer'], true)) {
            $ownScope('user_id');
            return $finish();
        }

        // Default — tenant only.
        return $finish();
    }

    /**
     * Apply data scope to a SQL query string and params array by reference.
     *
     * The scope fragment is inserted immediately after the WHERE keyword
     * (or a new WHERE is placed before any GROUP BY/HAVING/ORDER BY/LIMIT
     * clause), and its params are PREPENDED to $params, so positional ?
     * placeholders stay aligned with the original params.
     *
     * @param string              $query    SQL query (modified in place)
     * @param array<int, mixed>   $params   Query params (modified in place)
     * @param string              $table    Table name (documentary)
     * @param string              $userCol    Owner column (optional; alias.column allowed)
     * @param string              $deptCol    Department column (optional)
     * @param string              $createdCol Optional creator column for OR-widening (see getDataScope)
     * @param string              $associateCol Optional dual-ID second column (see getDataScope)
     * @param int                 $associateId Dual-ID second value (0 = disabled)
     */
    public function applyDataScope(string &$query, array &$params, string $table = '', string $userCol = '', string $deptCol = '', string $createdCol = '', string $associateCol = '', int $associateId = 0): void
    {
        $scope = $this->getDataScope($table, $userCol, $deptCol, $createdCol, $associateCol, $associateId);
        $scopeWhere = $scope['where'];

        if ($scopeWhere === '' || $scopeWhere === '1=1') {
            return;
        }

        if (preg_match('/\bWHERE\b/i', $query, $m, PREG_OFFSET_CAPTURE) === 1) {
            $pos = $m[0][1] + strlen($m[0][0]);
            $query = substr($query, 0, $pos) . ' ' . $scopeWhere . ' AND' . substr($query, $pos);
        } elseif (preg_match('/\b(GROUP\s+BY|HAVING|ORDER\s+BY|LIMIT|OFFSET)\b/i', $query, $m, PREG_OFFSET_CAPTURE) === 1) {
            $pos = $m[0][1];
            $query = substr($query, 0, $pos) . 'WHERE ' . $scopeWhere . ' ' . substr($query, $pos);
        } else {
            $query .= ' WHERE ' . $scopeWhere;
        }

        // Fragment params sit ahead of every original placeholder.
        $params = array_merge($scope['params'], $params);
    }

    /**
     * Team member user_ids for a manager/team lead: self + everyone they
     * have assignments from in crm_assignments (assigned_by → assigned_to).
     * (employee_profiles has no manager_id column — do not query for one.)
     *
     * @return int[]
     */
    private function getTeamMemberIds(int $managerUserId): array
    {
        if ($managerUserId <= 0) {
            return [];
        }

        $cacheKey = 'datascope_team_' . $managerUserId;
        $ids = \App\Core\Cache::remember($cacheKey, function () use ($managerUserId) {
            try {
                $db = \App\Core\Database\Database::getInstance();
                $rows = $db->fetchAll(
                    "SELECT DISTINCT assigned_to FROM crm_assignments
                     WHERE assigned_by = ? AND assigned_to IS NOT NULL AND is_active = 1",
                    [$managerUserId]
                );
                return array_map('intval', array_column($rows ?? [], 'assigned_to'));
            } catch (\Throwable $e) {
                return [];
            }
        }, 3600);

        $merged = array_unique(array_merge([$managerUserId], is_array($ids) ? array_map('intval', $ids) : []));
        return array_values($merged);
    }

    /**
     * Check if current user can see a specific row's data.
     * Used for row-level access control on edit/view pages.
     */
    public function canAccessRow(array $row, string $userCol = 'assigned_to', string $deptCol = 'department'): bool
    {
        $role = $this->currentUserRole();

        // Super admin can access everything.
        if (in_array($role, ['super_admin', 'admin'], true)) {
            return true;
        }

        $col = $this->scopeColumn($userCol, 'assigned_to');

        // Own row.
        if (isset($row[$col]) && (int)$row[$col] === $this->currentUserId()) {
            return true;
        }

        // Manager and row belongs to a team member.
        if (in_array($role, $this->managerRoles(), true)) {
            $teamIds = $this->getTeamMemberIds($this->currentUserId());
            if (isset($row[$col]) && in_array((int)$row[$col], $teamIds, true)) {
                return true;
            }
        }

        // Employee in the same department.
        if ($role === 'employee' && isset($row[$deptCol])) {
            $dept = $this->currentUserDepartment();
            if ($dept && (string)$row[$deptCol] === $dept) {
                return true;
            }
        }

        return false;
    }
}
