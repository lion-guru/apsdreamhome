<?php

namespace App\Http\Controllers\Admin;

use App\Services\AdminMenuService;
use App\Http\Middleware\RBACManager;

class AdminMenuPermissionController extends AdminController
{
    private $menuService;

    public function __construct()
    {
        parent::__construct();
        $this->menuService = new AdminMenuService();
    }

    /**
     * Display menu permissions management page
     */
    public function index()
    {
        // Super admins and admins may manage menu permissions (admins need this
        // to grant extra, work-related menus to their team members).
        $currentRole = RBACManager::getUserRole();
        if (!in_array($currentRole, [RBACManager::ROLE_SUPER_ADMIN, RBACManager::ROLE_ADMIN], true)) {
            header('Location: ' . BASE_URL . '/admin/dashboard');
            exit;
        }

        $menuItems = $this->menuService->getAllMenuItemsWithPermissions();
        $roles = RBACManager::getRoles();
        
        // Group roles by category
        $rolesByCategory = [];
        foreach ($roles as $roleKey => $roleInfo) {
            $cat = $roleInfo['category'] ?? 'Other';
            if (!isset($rolesByCategory[$cat])) {
                $rolesByCategory[$cat] = [];
            }
            $rolesByCategory[$cat][$roleKey] = $roleInfo;
        }
        
        // Category order for display
        $categoryOrder = ['Executive', 'Management', 'Departmental', 'Team Lead', 'Senior Staff', 'Staff', 'Telecalling', 'MLM', 'Agent', 'Franchise', 'Customer', 'Lead', 'Guest', 'Legacy'];

        // One role at a time: rendering every role x every menu item produced a
        // ~124 MB page. The selector picks the role (default: first non-super-admin).
        $allRoles = $roles;
        $selectedRole = trim((string)($_GET['role'] ?? ''));
        if ($selectedRole === '' || !isset($allRoles[$selectedRole])) {
            $selectedRole = '';
            foreach ($allRoles as $rk => $ri) {
                if ($rk !== 'super_admin') {
                    $selectedRole = (string)$rk;
                    break;
                }
            }
        }
        if ($selectedRole !== '' && isset($allRoles[$selectedRole])) {
            $cat = (string)($allRoles[$selectedRole]['category'] ?? 'Other');
            $rolesByCategory = [$cat => [$selectedRole => $allRoles[$selectedRole]]];
            // Put the visible category first so the tab/pane gets the active state.
            $categoryOrder = array_values(array_unique(array_merge([$cat], $categoryOrder)));
        } else {
            $rolesByCategory = [];
        }

        $this->render('admin/menu-permissions/index', [
            'menuItems' => $menuItems,
            'rolesByCategory' => $rolesByCategory,
            'categoryOrder' => $categoryOrder,
            'allRoles' => $allRoles,
            'selectedRole' => $selectedRole,
        ]);
    }

    /**
     * Update role menu permissions
     */
    public function updateRolePermissions()
    {
        // Super admins and admins may manage menu permissions (admins need this
        // to grant extra, work-related menus to their team members).
        $currentRole = RBACManager::getUserRole();
        if (!in_array($currentRole, [RBACManager::ROLE_SUPER_ADMIN, RBACManager::ROLE_ADMIN], true)) {
            echo json_encode(['success' => false, 'message' => 'Unauthorized']);
            exit;
        }

        $role = $_POST['role'] ?? '';
        $menuItemId = (int)($_POST['menu_item_id'] ?? 0);
        $canView = (int)($_POST['can_view'] ?? 0);
        $canCreate = (int)($_POST['can_create'] ?? 0);
        $canEdit = (int)($_POST['can_edit'] ?? 0);
        $canDelete = (int)($_POST['can_delete'] ?? 0);

        $permissions = [
            'can_view' => $canView,
            'can_create' => $canCreate,
            'can_edit' => $canEdit,
            'can_delete' => $canDelete
        ];

        $result = $this->menuService->grantRolePermission($role, $menuItemId, $permissions);

        echo json_encode(['success' => $result]);
        exit;
    }

    /**
     * Update user menu permissions (custom overrides)
     */
    public function updateUserPermissions()
    {
        // Super admins and admins may manage menu permissions (admins need this
        // to grant extra, work-related menus to their team members).
        $currentRole = RBACManager::getUserRole();
        if (!in_array($currentRole, [RBACManager::ROLE_SUPER_ADMIN, RBACManager::ROLE_ADMIN], true)) {
            echo json_encode(['success' => false, 'message' => 'Unauthorized']);
            exit;
        }

        $userId = (int)($_POST['user_id'] ?? 0);
        $menuItemId = (int)($_POST['menu_item_id'] ?? 0);
        $canView = (int)($_POST['can_view'] ?? 0);
        $canCreate = (int)($_POST['can_create'] ?? 0);
        $canEdit = (int)($_POST['can_edit'] ?? 0);
        $canDelete = (int)($_POST['can_delete'] ?? 0);

        $permissions = [
            'can_view' => $canView,
            'can_create' => $canCreate,
            'can_edit' => $canEdit,
            'can_delete' => $canDelete
        ];

        $result = $this->menuService->grantUserPermission($userId, $menuItemId, $permissions);

        echo json_encode(['success' => $result]);
        exit;
    }

    /**
     * Revoke user menu permission
     */
    public function revokeUserPermission()
    {
        // Super admins and admins may manage menu permissions (admins need this
        // to grant extra, work-related menus to their team members).
        $currentRole = RBACManager::getUserRole();
        if (!in_array($currentRole, [RBACManager::ROLE_SUPER_ADMIN, RBACManager::ROLE_ADMIN], true)) {
            echo json_encode(['success' => false, 'message' => 'Unauthorized']);
            exit;
        }

        $userId = (int)($_POST['user_id'] ?? 0);
        $menuItemId = (int)($_POST['menu_item_id'] ?? 0);

        $result = $this->menuService->revokeUserPermission($userId, $menuItemId);

        echo json_encode(['success' => $result]);
        exit;
    }

    /**
     * Get users list for permission management
     */
    public function getUsers()
    {
        // Super admins and admins may manage menu permissions (admins need this
        // to grant extra, work-related menus to their team members).
        $currentRole = RBACManager::getUserRole();
        if (!in_array($currentRole, [RBACManager::ROLE_SUPER_ADMIN, RBACManager::ROLE_ADMIN], true)) {
            echo json_encode(['success' => false, 'message' => 'Unauthorized']);
            exit;
        }

        $db = \App\Core\Database\Database::getInstance();
        [$tidSql, $tidParams] = $this->tenantWhere();
        $users = $db->fetchAll("SELECT id, name, email, role FROM users WHERE role IS NOT NULL{$tidSql} ORDER BY role, name", $tidParams);

        echo json_encode(['success' => true, 'users' => $users]);
        exit;
    }

    /**
     * Get user's custom menu permissions
     */
    public function getUserPermissions()
    {
        // Super admins and admins may manage menu permissions (admins need this
        // to grant extra, work-related menus to their team members).
        $currentRole = RBACManager::getUserRole();
        if (!in_array($currentRole, [RBACManager::ROLE_SUPER_ADMIN, RBACManager::ROLE_ADMIN], true)) {
            echo json_encode(['success' => false, 'message' => 'Unauthorized']);
            exit;
        }

        $userId = (int)($_GET['user_id'] ?? 0);
        
        $db = \App\Core\Database\Database::getInstance();
        $query = "
            SELECT ump.*, mi.name as menu_name, mi.url as menu_url
            FROM admin_user_menu_permissions ump
            JOIN admin_menu_items mi ON ump.menu_item_id = mi.id
            WHERE ump.user_id = ?
        ";
        try {
            $permissions = $db->fetchAll($query, [$userId]);
        } catch (\Throwable $e) {
            // Gracefully handle dropped table ref
            error_log("AdminMenuPermissionController::getUserPermissions error: " . $e->getMessage());
            $permissions = [];
        }

        echo json_encode(['success' => true, 'permissions' => $permissions]);
        exit;
    }
}
