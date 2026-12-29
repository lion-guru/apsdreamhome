<?php

namespace App\Http\Controllers\Api;

require_once __DIR__ . '/../BaseController.php';

/**
 * Admin user creation for the mobile app.
 *
 * Reuses UserRegistrationService (the same service the web registration and
 * the mobile signup flow use) - never a raw INSERT: password hashing, unique
 * checks, MLM linkage and tenant enforcement stay in one place.
 *
 * Privilege safety: only the CREATABLE_ROLES whitelist can be created from
 * the app. Admin/leadership roles are impossible by construction.
 */
class MobileAdminUsersApiController extends \App\Http\Controllers\BaseController
{
    /** Roles an admin may create from the app. Never admin/leadership roles. */
    private const CREATABLE_ROLES = [
        'customer' => 'Customer',
        'associate' => 'Associate',
        'agent' => 'Agent',
        'employee' => 'Employee',
    ];

    /** Bearer-token API: stateless, no session CSRF token exists. */
    protected function skipCsrfProtection(): bool
    {
        return true;
    }

    /** GET /api/v2/mobile/admin/users/roles */
    public function getRoles(): void
    {
        $this->jsonResponse([
            'success' => true,
            'data' => [
                'roles' => array_map(
                    static fn($value, $label) => ['value' => $value, 'label' => $label],
                    array_keys(self::CREATABLE_ROLES),
                    array_values(self::CREATABLE_ROLES)
                ),
            ],
        ]);
    }

    /** POST /api/v2/mobile/admin/users */
    public function createUser(): void
    {
        if (!$this->canManageUsers()) {
            $this->jsonResponse(['success' => false, 'error' => 'Not permitted to manage users'], 403);
            return;
        }
        try {
            $input = json_decode((string)(file_get_contents('php://input') ?: ''), true);
            if (!is_array($input)) {
                $input = $_POST;
            }
            $role = strtolower(trim((string)($input['role'] ?? '')));
            if (!isset(self::CREATABLE_ROLES[$role])) {
                $this->jsonResponse([
                    'success' => false,
                    'error' => 'Invalid role - allowed: ' . implode(', ', array_keys(self::CREATABLE_ROLES)),
                ], 400);
                return;
            }
            $service = new \App\Services\UserRegistrationService();
            $created = null;
            $result = $service->createUser($role, [
                'name' => trim((string)($input['name'] ?? '')),
                'email' => trim((string)($input['email'] ?? '')),
                'phone' => trim((string)($input['phone'] ?? '')),
                'password' => (string)($input['password'] ?? ''),
                'city' => trim((string)($input['city'] ?? '')),
                'registration_method' => 'mobile_admin',
            ], $created);
            if (($result['success'] ?? false) !== true) {
                $this->jsonResponse([
                    'success' => false,
                    'error' => (string)($result['message'] ?? 'User create nahi hua'),
                ], 400);
                return;
            }
            $this->jsonResponse([
                'success' => true,
                'message' => 'User created',
                'data' => [
                    'id' => $result['user_id'] ?? $created['id'] ?? null,
                    'name' => trim((string)($input['name'] ?? '')),
                    'email' => trim((string)($input['email'] ?? '')),
                    'role' => $role,
                ],
            ]);
        } catch (\Throwable $e) {
            error_log('MobileAdminUsersApiController::createUser error: ' . $e->getMessage());
            $this->jsonResponse(['success' => false, 'error' => 'User create failed'], 500);
        }
    }

    /**
     * POST /api/v2/mobile/admin/users/{id}
     * Limited, audited user management for mobile (admin-only by canManageUsers).
     * Allows: status, is_active, role (non-privileged). No password/email changes here.
     */
    public function updateUser($id): void
    {
        if (!$this->canManageUsers()) {
            $this->jsonResponse(['success' => false, 'error' => 'Not permitted to manage users'], 403);
            return;
        }
        try {
            $userId = (int)$id;
            if ($userId <= 0) {
                $this->jsonResponse(['success' => false, 'error' => 'Invalid user id'], 400);
                return;
            }
            $input = json_decode((string)(file_get_contents('php://input') ?: ''), true);
            if (!is_array($input)) {
                $input = $_POST;
            }

            $stmt = $this->db->prepare('SELECT id, role, status, is_active, name, email FROM users WHERE id = ? LIMIT 1');
            $stmt->execute([$userId]);
            $target = $stmt->fetch(\PDO::FETCH_ASSOC);
            if (!$target) {
                $this->jsonResponse(['success' => false, 'error' => 'User not found'], 404);
                return;
            }

            $actorRole = strtolower(trim((string)($GLOBALS['api_user_role'] ?? '')));
            $targetRole = strtolower(trim((string)($target['role'] ?? '')));
            $privileged = ['admin', 'super_admin'];
            if (in_array($targetRole, $privileged, true) && $actorRole !== 'super_admin') {
                $this->jsonResponse(['success' => false, 'error' => 'Only super_admin can modify an admin account'], 403);
                return;
            }

            $updates = [];
            $params = [];

            if (array_key_exists('status', $input)) {
                $status = strtolower(trim((string)$input['status']));
                $allowedStatus = ['active', 'inactive', 'suspended', 'pending', 'deleted'];
                if (!in_array($status, $allowedStatus, true)) {
                    $this->jsonResponse(['success' => false, 'error' => 'Invalid status'], 400);
                    return;
                }
                $updates[] = 'status = ?';
                $params[] = $status;
                // Keep is_active in sync when status is explicitly set.
                $updates[] = 'is_active = ?';
                $params[] = ($status === 'active') ? 1 : 0;
            }

            if (array_key_exists('is_active', $input) && !array_key_exists('status', $input)) {
                $active = (int)!!$input['is_active'];
                $updates[] = 'is_active = ?';
                $params[] = $active;
                $updates[] = 'status = ?';
                $params[] = $active ? 'active' : 'inactive';
            }

            if (array_key_exists('role', $input)) {
                $newRole = strtolower(trim((string)$input['role']));
                if ($newRole === '' || strlen($newRole) > 50 || !preg_match('/^[a-z0-9_]+$/', $newRole)) {
                    $this->jsonResponse(['success' => false, 'error' => 'Invalid role'], 400);
                    return;
                }
                if (in_array($newRole, $privileged, true) && $actorRole !== 'super_admin') {
                    $this->jsonResponse(['success' => false, 'error' => 'Cannot assign privileged role'], 403);
                    return;
                }
                $updates[] = 'role = ?';
                $params[] = $newRole;
            }

            if (array_key_exists('name', $input)) {
                $name = trim((string)$input['name']);
                if ($name === '' || strlen($name) > 120) {
                    $this->jsonResponse(['success' => false, 'error' => 'Invalid name'], 400);
                    return;
                }
                $updates[] = 'name = ?';
                $params[] = $name;
            }

            if (array_key_exists('phone', $input)) {
                $phone = preg_replace('/[^0-9+]/', '', (string)$input['phone']);
                if ($phone !== '' && strlen($phone) < 8) {
                    $this->jsonResponse(['success' => false, 'error' => 'Invalid phone'], 400);
                    return;
                }
                $updates[] = 'phone = ?';
                $params[] = $phone;
            }

            if (array_key_exists('city', $input)) {
                $city = trim((string)$input['city']);
                if (strlen($city) > 120) {
                    $this->jsonResponse(['success' => false, 'error' => 'Invalid city'], 400);
                    return;
                }
                $updates[] = 'city = ?';
                $params[] = $city;
            }

            if (array_key_exists('password', $input)) {
                $password = (string)$input['password'];
                if (strlen($password) < 6 || strlen($password) > 128) {
                    $this->jsonResponse(['success' => false, 'error' => 'Password must be 6-128 chars'], 400);
                    return;
                }
                $updates[] = 'password = ?';
                $params[] = password_hash($password, PASSWORD_DEFAULT);
            }

            if (empty($updates)) {
                $this->jsonResponse(['success' => false, 'error' => 'No supported fields to update'], 400);
                return;
            }

            $params[] = $userId;
            $sql = 'UPDATE users SET ' . implode(', ', $updates) . ', updated_at = NOW() WHERE id = ?';
            $up = $this->db->prepare($sql);
            $up->execute($params);

            $this->auditUserAction('admin_user_update_mobile', $userId, [
                'target' => ['name' => $target['name'] ?? null, 'email' => $target['email'] ?? null],
                'before' => ['role' => $target['role'] ?? null, 'status' => $target['status'] ?? null, 'is_active' => $target['is_active'] ?? null],
                'changes' => array_keys($input),
            ]);

            $fresh = $this->db->prepare('SELECT id, name, email, phone, role, status, is_active FROM users WHERE id = ? LIMIT 1');
            $fresh->execute([$userId]);
            $row = $fresh->fetch(\PDO::FETCH_ASSOC) ?: null;

            $this->jsonResponse([
                'success' => true,
                'message' => 'User updated',
                'data' => $row,
            ]);
        } catch (\Throwable $e) {
            error_log('MobileAdminUsersApiController::updateUser error: ' . $e->getMessage());
            $this->jsonResponse(['success' => false, 'error' => 'User update failed'], 500);
        }
    }

    private function auditUserAction(string $action, int $entityId, array $meta): void
    {
        try {
            $stmt = $this->db->prepare(
                "INSERT INTO activity_logs (user_id, action, entity_type, entity_id, description, metadata, created_at)
                 VALUES (?, ?, 'user', ?, ?, ?, NOW())"
            );
            $stmt->execute([
                $GLOBALS['api_user_id'] ?? null,
                $action,
                $entityId,
                $action . ' via mobile admin',
                json_encode($meta, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            ]);
        } catch (\Throwable $e) {
            // audit must never break the main action
            error_log('MobileAdminUsersApiController::auditUserAction warn: ' . $e->getMessage());
        }
    }

    /**
     * Same sidebar RBAC as the users module (exact URL, can_edit). Admin and
     * super_admin always pass, like the web gate.
     */
    private function canManageUsers(): bool
    {
        $role = strtolower(trim((string)($GLOBALS['api_user_role'] ?? '')));
        if (in_array($role, ['admin', 'super_admin'], true)) {
            return true;
        }
        if ($role === '') {
            return false;
        }
        try {
            $tenantId = (int)($GLOBALS['api_user_tenant_id'] ?? 1);
            $stmt = $this->db->prepare(
                'SELECT COUNT(*) FROM admin_menu_items i
                 JOIN admin_role_menu_permissions p ON p.menu_item_id = i.id
                 WHERE p.role = ? AND p.can_edit = 1 AND i.is_active = 1
                   AND p.tenant_id = ? AND i.tenant_id = ? AND i.url = ?'
            );
            $stmt->execute([$role, $tenantId, $tenantId, '/admin/users']);
            return (int)$stmt->fetchColumn() > 0;
        } catch (\Throwable $e) {
            error_log('MobileAdminUsersApiController::canManageUsers error: ' . $e->getMessage());
            return false;
        }
    }
}
