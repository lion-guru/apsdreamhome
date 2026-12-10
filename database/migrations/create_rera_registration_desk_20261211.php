<?php
/**
 * Migration: RERA Registration Desk (application tracking, documents,
 * authority queries, compliance filings).
 * Date: 2026-12-11. Owner-ordered build.
 *
 * Idempotent: CREATE TABLE IF NOT EXISTS + menu/grant inserts guarded by
 * existence checks. Complements (does not duplicate) the existing
 * rera_projects registry (post-registration record), rera_milestones and
 * rera_documents tables.
 */
require_once __DIR__ . '/../../config/bootstrap.php';

$pdo = \App\Core\Database\Database::getInstance()->getConnection();

$ddl = [
    "CREATE TABLE IF NOT EXISTS rera_applications (
        id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
        tenant_id INT UNSIGNED NOT NULL DEFAULT 1,
        colony_id INT UNSIGNED NOT NULL,
        rera_project_id BIGINT UNSIGNED NULL,
        stage VARCHAR(30) NOT NULL DEFAULT 'preparation',
        authority VARCHAR(100) NOT NULL DEFAULT 'UP-RERA',
        application_no VARCHAR(100) NULL,
        applied_date DATE NULL,
        registered_number VARCHAR(100) NULL,
        registered_date DATE NULL,
        validity_date DATE NULL,
        govt_fee_amount DECIMAL(14,2) NULL,
        govt_fee_paid TINYINT(1) NOT NULL DEFAULT 0,
        professional_fee_amount DECIMAL(14,2) NULL,
        professional_fee_paid TINYINT(1) NOT NULL DEFAULT 0,
        ca_cs_name VARCHAR(150) NULL,
        ca_cs_phone VARCHAR(30) NULL,
        ca_cs_email VARCHAR(150) NULL,
        assigned_to INT UNSIGNED NULL,
        notes TEXT NULL,
        created_by INT UNSIGNED NULL,
        created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        deleted_at TIMESTAMP NULL,
        PRIMARY KEY (id),
        KEY idx_ra_colony (tenant_id, colony_id, deleted_at),
        KEY idx_ra_stage (tenant_id, stage)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
    "CREATE TABLE IF NOT EXISTS rera_application_documents (
        id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
        tenant_id INT UNSIGNED NOT NULL DEFAULT 1,
        application_id BIGINT UNSIGNED NOT NULL,
        doc_key VARCHAR(60) NULL,
        doc_title VARCHAR(200) NOT NULL,
        status ENUM('pending','received','verified','not_required') NOT NULL DEFAULT 'pending',
        file_path VARCHAR(500) NULL,
        file_name VARCHAR(255) NULL,
        responsible VARCHAR(150) NULL,
        due_date DATE NULL,
        remarks VARCHAR(500) NULL,
        created_by INT UNSIGNED NULL,
        created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        deleted_at TIMESTAMP NULL,
        PRIMARY KEY (id),
        KEY idx_rad_app (tenant_id, application_id, deleted_at)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
    "CREATE TABLE IF NOT EXISTS rera_queries (
        id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
        tenant_id INT UNSIGNED NOT NULL DEFAULT 1,
        application_id BIGINT UNSIGNED NOT NULL,
        query_text TEXT NOT NULL,
        raised_by VARCHAR(150) NULL,
        received_date DATE NULL,
        reply_due_date DATE NULL,
        replied_date DATE NULL,
        status ENUM('open','replied','closed') NOT NULL DEFAULT 'open',
        reply_notes VARCHAR(1000) NULL,
        created_by INT UNSIGNED NULL,
        created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        deleted_at TIMESTAMP NULL,
        PRIMARY KEY (id),
        KEY idx_rq_app (tenant_id, application_id, deleted_at)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
    "CREATE TABLE IF NOT EXISTS rera_filings (
        id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
        tenant_id INT UNSIGNED NOT NULL DEFAULT 1,
        colony_id INT UNSIGNED NOT NULL,
        application_id BIGINT UNSIGNED NULL,
        rera_project_id BIGINT UNSIGNED NULL,
        filing_type ENUM('renewal','quarterly','annual','other') NOT NULL DEFAULT 'quarterly',
        title VARCHAR(150) NOT NULL,
        due_date DATE NULL,
        filed_date DATE NULL,
        reference_no VARCHAR(100) NULL,
        status ENUM('pending','filed') NOT NULL DEFAULT 'pending',
        notes VARCHAR(500) NULL,
        assigned_to INT UNSIGNED NULL,
        created_by INT UNSIGNED NULL,
        created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        deleted_at TIMESTAMP NULL,
        PRIMARY KEY (id),
        KEY idx_rf_due (tenant_id, due_date, deleted_at),
        KEY idx_rf_colony (tenant_id, colony_id, deleted_at)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
];

foreach ($ddl as $sql) {
    $pdo->exec($sql);
    echo "OK table ensured\n";
}

// --- Menu item (admin_menu_items, tenant 1, projects section) ---
$find = $pdo->prepare("SELECT id FROM admin_menu_items WHERE tenant_id = 1 AND url = '/admin/rera-registrations' LIMIT 1");
$find->execute();
$menuId = (int)$find->fetchColumn();
if ($menuId === 0) {
    $maxStmt = $pdo->query("SELECT COALESCE(MAX(order_index), 0) + 1 FROM admin_menu_items WHERE tenant_id = 1 AND section = 'projects'");
    $nextOrder = (int)$maxStmt->fetchColumn();
    $ins = $pdo->prepare("INSERT INTO admin_menu_items (tenant_id, name, icon, url, parent_id, section, order_index, permission_key, is_active) VALUES (1, ?, 'fas fa-landmark', '/admin/rera-registrations', NULL, 'projects', ?, 'projects.view', 1)");
    $ins->execute(['RERA Registration Desk', $nextOrder]);
    $menuId = (int)$pdo->lastInsertId();
    echo "INSERTED menu item {$menuId} (order {$nextOrder})\n";
} else {
    echo "SKIP menu item exists ({$menuId})\n";
}

// --- Role grants (view) ---
$roles = ['super_admin', 'admin', 'legal_head', 'legal_advisor', 'finance_head', 'finance_manager', 'chartered_accountant', 'accountant', 'senior_accountant'];
$check = $pdo->prepare("SELECT id, can_view FROM admin_role_menu_permissions WHERE tenant_id = 1 AND role = ? AND menu_item_id = ? LIMIT 1");
$insert = $pdo->prepare("INSERT INTO admin_role_menu_permissions (tenant_id, role, menu_item_id, can_view, can_create, can_edit, can_delete) VALUES (1, ?, ?, 1, 0, 0, 0)");
$update = $pdo->prepare("UPDATE admin_role_menu_permissions SET can_view = 1 WHERE id = ?");
foreach ($roles as $role) {
    $check->execute([$role, $menuId]);
    $existing = $check->fetch(PDO::FETCH_ASSOC);
    if (!$existing) {
        $insert->execute([$role, $menuId]);
        echo "INSERTED grant {$role}\n";
    } elseif ((int)$existing['can_view'] !== 1) {
        $update->execute([(int)$existing['id']]);
        echo "ENABLED grant {$role}\n";
    } else {
        echo "SKIP grant {$role}\n";
    }
}

echo "RERA registration desk migration completed.\n";
