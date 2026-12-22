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
