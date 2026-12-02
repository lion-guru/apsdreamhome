<?php

namespace App\Http\Controllers\Admin;

use App\Core\Database\Database;

class CrashReportController extends AdminController
{
    protected function tenantId(): int
    {
        return (int)($this->getCurrentTenantId() ?? \App\Core\Middleware\TenantContext::getId());
    }

    public function index()
    {
        $this->requireAdmin();
        $userId = $this->getUserId();

        $page = max(1, (int)($_GET['page'] ?? 1));
        $perPage = 25;
        $offset = ($page - 1) * $perPage;

        $platform = $_GET['platform'] ?? '';
        $errorType = $_GET['error_type'] ?? '';
        $since = $_GET['since'] ?? '';

        $db = Database::getInstance();
        $where = "tenant_id = ?";
        $params = [$this->tenantId()];
        if ($platform) { $where .= " AND platform = ?"; $params[] = $platform; }
        if ($errorType) { $where .= " AND error_type = ?"; $params[] = $errorType; }
        if ($since) { $where .= " AND created_at >= ?"; $params[] = $since; }

        $total = (int)$db->fetchOne("SELECT COUNT(*) as c FROM app_crash_reports WHERE $where", $params)['c'];
        $totalPages = max(1, (int)ceil($total / $perPage));

        $sql = "SELECT id, user_id, device_id, app_version, platform, os_version, device_model,
                       error_type, error_message, error_context, occurred_at, created_at
                FROM app_crash_reports WHERE $where
                ORDER BY created_at DESC LIMIT ? OFFSET ?";
        $reports = $db->fetchAll($sql, array_merge($params, [$perPage, $offset]));

        $tenantId = $this->tenantId();
        $stats = [
            'total' => (int)$db->fetchOne("SELECT COUNT(*) as c FROM app_crash_reports WHERE tenant_id = ?", [$tenantId])['c'],
            'last_24h' => (int)$db->fetchOne("SELECT COUNT(*) as c FROM app_crash_reports WHERE tenant_id = ? AND created_at >= DATE_SUB(NOW(), INTERVAL 24 HOUR)", [$tenantId])['c'],
            'last_7d' => (int)$db->fetchOne("SELECT COUNT(*) as c FROM app_crash_reports WHERE tenant_id = ? AND created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)", [$tenantId])['c'],
            'by_platform' => $db->fetchAll("SELECT platform, COUNT(*) as count FROM app_crash_reports WHERE tenant_id = ? GROUP BY platform", [$tenantId]),
            'by_type' => $db->fetchAll("SELECT error_type, COUNT(*) as count FROM app_crash_reports WHERE tenant_id = ? GROUP BY error_type ORDER BY count DESC LIMIT 10", [$tenantId]),
        ];

        $this->render('admin/crash_reports/index', [
            'reports' => $reports,
            'stats' => $stats,
            'total' => $total,
            'page' => $page,
            'totalPages' => $totalPages,
            'platform' => $platform,
            'errorType' => $errorType,
            'since' => $since,
            'title' => 'Crash Reports',
        ]);
    }

    public function show($id)
    {
        $this->requireAdmin();
        $db = Database::getInstance();
        $report = $db->fetchOne("SELECT * FROM app_crash_reports WHERE id = ? AND tenant_id = ?", [(int)$id, $this->tenantId()]);
        if (!$report) {
            $this->setFlash('error', 'Crash report not found');
            $this->redirect('/admin/crash-reports');
            return;
        }

        $this->render('admin/crash_reports/show', [
            'report' => $report,
            'title' => 'Crash Report #' . $id,
        ]);
    }

    public function delete($id)
    {
        $this->requireAdmin();
        $this->validateCsrfOrFail();
        $db = Database::getInstance();
        $db->execute("DELETE FROM app_crash_reports WHERE id = ? AND tenant_id = ?", [(int)$id, $this->tenantId()]);
        $this->setFlash('success', 'Crash report deleted');
        $this->redirect('/admin/crash-reports');
    }

    public function clearAll()
    {
        $this->requireAdmin();
        $this->validateCsrfOrFail();
        $db = Database::getInstance();
        $db->execute("DELETE FROM app_crash_reports WHERE tenant_id = ?", [$this->tenantId()]);
        $this->setFlash('success', 'All crash reports cleared');
        $this->redirect('/admin/crash-reports');
    }
}
