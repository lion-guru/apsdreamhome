<?php

namespace App\Http\Controllers;

use App\Services\LoggingService;
use App\Core\Database\Database;

/**
 * Custom Logging Controller - APS Dream Home
 * Custom MVC implementation without Laravel dependencies
 * Following APS Dream Home custom architecture patterns
 */
class LoggingController extends BaseController
{
    private const ACCESS_DENIED = 'Access denied';

    /** @var LoggingService */
    private $loggingService;

    public function __construct()
    {
        parent::__construct();
        $this->loggingService = new LoggingService();
    }

    private function normalizeRequest($request): array
    {
        if ($request !== null) {
            return $request;
        }
        return ['get' => $_GET, 'post' => $_POST, 'params' => []];
    }

    private function checkAuth(string $perm = 'view_logs'): ?\App\Services\Auth\AuthenticationService
    {
        $authService = new \App\Services\Auth\AuthenticationService();
        if (!$authService->isAuthenticated() || !$authService->hasPermission($perm)) {
            $_SESSION['errors'] = [self::ACCESS_DENIED];
            $this->redirect('/login');
            return null;
        }
        return $authService;
    }

    /**
     * Show logging dashboard
     */
    public function showDashboard($request = null)
    {
        $authService = $this->checkAuth();
        if (!$authService) {
            return null;
        }

        $stats = $this->loggingService->getLogStats(24);

        $data = [
            'title' => 'Logging Dashboard - APS Dream Home',
            'user' => $authService->getCurrentUser(),
            'stats' => $stats,
            'success' => $_SESSION['success'] ?? '',
            'errors' => $_SESSION['errors'] ?? []
        ];

        unset($_SESSION['success'], $_SESSION['errors']);

        return $this->render('logging/dashboard', $data);
    }

    /**
     * Show log viewer
     */
    public function showLogs($request = null)
    {
        $authService = $this->checkAuth();
        if (!$authService) {
            return null;
        }

        $req = $this->normalizeRequest($request);
        $category = $req['get']['category'] ?? 'system';
        $page = max(1, intval($req['get']['page'] ?? 1));
        $limit = 50;
        $offset = ($page - 1) * $limit;

        // Get logs from database
        $logs = Database::getInstance()->fetchAll(
            "SELECT * FROM system_logs
             WHERE action = ?
             ORDER BY created_at DESC
             LIMIT ? OFFSET ?",
            [$category, $limit, $offset]
        );

        // Get total count
        $total = Database::getInstance()->fetchOne(
            "SELECT COUNT(*) as count FROM system_logs WHERE action = ?",
            [$category]
        )['count'];

        $data = [
            'title' => 'System Logs - APS Dream Home',
            'user' => $authService->getCurrentUser(),
            'logs' => $logs,
            'category' => $category,
            'page' => $page,
            'limit' => $limit,
            'total' => $total,
            'totalPages' => ceil($total / $limit),
            'success' => $_SESSION['success'] ?? '',
            'errors' => $_SESSION['errors'] ?? []
        ];

        unset($_SESSION['success'], $_SESSION['errors']);

        return $this->render('logging/logs', $data);
    }

    /**
     * Show security alerts
     */
    public function showSecurityAlerts($request = null)
    {
        // S827: 'view_security_alerts' was never granted to any role (admin holds
        // 'manage_security_alerts', which dismissAlert() already checks). Use the
        // canonical permission so the desk is reachable at all.
        $authService = $this->checkAuth('manage_security_alerts');
        if (!$authService) {
            return null;
        }

        $req = $this->normalizeRequest($request);
        $page = max(1, intval($req['get']['page'] ?? 1));
        $limit = 25;
        $offset = ($page - 1) * $limit;

        // Get security alerts
        $alerts = Database::getInstance()->fetchAll(
            "SELECT * FROM security_alerts
             WHERE status = 'active'
             ORDER BY created_at DESC
             LIMIT ? OFFSET ?",
            [$limit, $offset]
        );

        // Get total count
        $total = Database::getInstance()->fetchOne(
            "SELECT COUNT(*) as count FROM security_alerts WHERE status = 'active'"
        )['count'];

        $data = [
            'title' => 'Security Alerts - APS Dream Home',
            'user' => $authService->getCurrentUser(),
            'alerts' => $alerts,
            'page' => $page,
            'limit' => $limit,
            'total' => $total,
            'totalPages' => ceil($total / $limit),
            'success' => $_SESSION['success'] ?? '',
            'errors' => $_SESSION['errors'] ?? []
        ];

        unset($_SESSION['success'], $_SESSION['errors']);

        return $this->render('logging/security-alerts', $data);
    }

    /**
     * Export logs
     */
    public function exportLogs($request = null)
    {
        // A bare array return is a blank 200 — the router discards return values.
        header('Content-Type: application/json');
        $authService = new \App\Services\Auth\AuthenticationService();
        if (!$authService->isAuthenticated() || !$authService->hasPermission('export_logs')) {
            echo json_encode(['success' => false, 'message' => self::ACCESS_DENIED]);
            return;
        }

        $req = $this->normalizeRequest($request);
        $category = $req['post']['category'] ?? null;
        $startDate = $req['post']['start_date'] ?? null;
        $endDate = $req['post']['end_date'] ?? null;

        try {
            $csvFile = $this->loggingService->exportLogs($category, $startDate, $endDate);

            $_SESSION['success'] = 'Logs exported successfully';

            echo json_encode([
                'success' => true,
                'message' => 'Export completed',
                'file' => basename($csvFile),
                'path' => $csvFile
            ]);
        } catch (\Throwable $e) {
            echo json_encode([
                'success' => false,
                'message' => 'Export failed: ' . $e->getMessage()
            ]);
        }
    }

    /**
     * Log Exports page: previously generated CSV exports (reports/archive
     * salvage — exportLogs() already writes the files; this lists them
     * with create/download/delete instead of the never-built
     * /logging/reports/* and /logging/archive/* endpoints).
     */
    public function showExports($request = null)
    {
        $authService = $this->checkAuth('view_logs');
        if (!$authService) {
            return null;
        }

        $data = [
            'title' => 'Log Exports - APS Dream Home',
            'user' => $authService->getCurrentUser(),
            'exports' => $this->loggingService->listExportFiles(),
            'categories' => $this->loggingService->getExportCategories(),
            'success' => $_SESSION['success'] ?? '',
            'errors' => $_SESSION['errors'] ?? []
        ];

        unset($_SESSION['success'], $_SESSION['errors']);

        return $this->render('logging/exports', $data);
    }

    private function exportCsrfValid(array $req): bool
    {
        $expected = (string)($_SESSION['csrf_token'] ?? '');
        $given = (string)($req['post']['csrf_token'] ?? '');
        return $expected !== '' && hash_equals($expected, $given);
    }

    private function resolveExportFile(string $name): ?string
    {
        if (!preg_match('/^export_[A-Za-z0-9_-]+\.csv$/', $name)) {
            return null;
        }
        $dir = $this->loggingService->getExportDirectory();
        $realDir = realpath($dir);
        $realFile = realpath($dir . $name);
        if ($realDir === false || $realFile === false || !is_file($realFile)) {
            return null;
        }
        return str_starts_with($realFile, $realDir . DIRECTORY_SEPARATOR) ? $realFile : null;
    }

    public function createExport($request = null)
    {
        $authService = $this->checkAuth('export_logs');
        if (!$authService) {
            return null;
        }
        $req = $this->normalizeRequest($request);
        if (!$this->exportCsrfValid($req)) {
            $_SESSION['errors'] = ['Invalid CSRF token'];
            $this->redirect('/logging/exports');
            return null;
        }

        $category = trim((string)($req['post']['category'] ?? '')) ?: null;
        $startDate = trim((string)($req['post']['start_date'] ?? '')) ?: null;
        $endDate = trim((string)($req['post']['end_date'] ?? '')) ?: null;

        try {
            $csvFile = $this->loggingService->exportLogs($category, $startDate, $endDate);
            $_SESSION['success'] = 'Export created: ' . basename($csvFile);
        } catch (\Throwable $e) {
            $_SESSION['errors'] = ['Export failed: ' . $e->getMessage()];
        }
        $this->redirect('/logging/exports');
        return null;
    }

    public function downloadExport($request = null)
    {
        $authService = $this->checkAuth('export_logs');
        if (!$authService) {
            return null;
        }
        $req = $this->normalizeRequest($request);
        $path = $this->resolveExportFile(basename((string)($req['get']['file'] ?? '')));
        if ($path === null) {
            http_response_code(404);
            echo 'Export not found';
            return null;
        }
        header('Content-Type: text/csv');
        header('Content-Disposition: attachment; filename="' . basename($path) . '"');
        header('Content-Length: ' . filesize($path));
        readfile($path);
        exit;
    }

    public function deleteExport($request = null)
    {
        $authService = $this->checkAuth('export_logs');
        if (!$authService) {
            return null;
        }
        $req = $this->normalizeRequest($request);
        if (!$this->exportCsrfValid($req)) {
            $_SESSION['errors'] = ['Invalid CSRF token'];
            $this->redirect('/logging/exports');
            return null;
        }
        $path = $this->resolveExportFile(basename((string)($req['post']['file'] ?? '')));
        if ($path !== null && @unlink($path)) {
            $_SESSION['success'] = 'Export deleted: ' . basename($path);
        } else {
            $_SESSION['errors'] = ['Export not found'];
        }
        $this->redirect('/logging/exports');
        return null;
    }

    /**
     * Clean old logs
     */
    public function cleanLogs($request = null)
    {
        $authService = new \App\Services\Auth\AuthenticationService();
        // S831: emit JSON — a bare array is a blank 200 and the view's r.json() throws.
        $out = function (array $data): void {
            header('Content-Type: application/json');
            echo json_encode($data);
            exit;
        };
        if (!$authService->isAuthenticated() || !$authService->hasPermission('clean_logs')) {
            $out(['success' => false, 'message' => self::ACCESS_DENIED]);
        }

        $req = $this->normalizeRequest($request);
        $days = intval($req['post']['days'] ?? 30);

        if ($days < 1 || $days > 365) {
            $out(['success' => false, 'message' => 'Days must be between 1 and 365']);
        }

        try {
            $this->loggingService->cleanOldLogs($days);

            $out(['success' => true, 'message' => "Logs older than $days days cleaned"]);
        } catch (\Throwable $e) {
            $out(['success' => false, 'message' => 'Cleanup failed: ' . $e->getMessage()]);
        }
    }

    /**
     * Get log statistics (AJAX)
     */
    public function getLogStats($request = null)
    {
        // A bare array return is a blank 200 — the router discards return values.
        header('Content-Type: application/json');
        $authService = new \App\Services\Auth\AuthenticationService();
        if (!$authService->isAuthenticated() || !$authService->hasPermission('view_logs')) {
            echo json_encode(['success' => false, 'message' => self::ACCESS_DENIED]);
            return;
        }

        $req = $this->normalizeRequest($request);
        $hours = intval($req['get']['hours'] ?? 24);

        if ($hours < 1 || $hours > 168) {
            echo json_encode(['success' => false, 'message' => 'Hours must be between 1 and 168']);
            return;
        }

        $stats = $this->loggingService->getLogStats($hours);

        echo json_encode(['success' => true, 'data' => $stats]);
    }

    /**
     * Search logs
     */
    public function searchLogs($request = null)
    {
        $authService = $this->checkAuth();
        if (!$authService) {
            return null;
        }

        $req = $this->normalizeRequest($request);
        $search = $req['get']['search'] ?? '';
        $category = $req['get']['category'] ?? 'system';
        $page = max(1, intval($req['get']['page'] ?? 1));
        $limit = 50;
        $offset = ($page - 1) * $limit;

        if (empty($search)) {
            // Redirect to normal logs view
            $this->redirect('/logging/logs?category=' . $category);
            return null;
        }

        // Search logs
        $logs = Database::getInstance()->fetchAll(
            "SELECT * FROM system_logs 
             WHERE action = ? AND (action LIKE ? OR old_values LIKE ? OR new_values LIKE ?)
             ORDER BY created_at DESC 
             LIMIT ? OFFSET ?",
            [$category, "%$search%", "%$search%", "%$search%", $limit, $offset]
        );

        // Get total count
        $total = Database::getInstance()->fetchOne(
            "SELECT COUNT(*) as count FROM system_logs 
             WHERE action = ? AND (action LIKE ? OR old_values LIKE ? OR new_values LIKE ?)",
            [$category, "%$search%", "%$search%", "%$search%"]
        )['count'];

        $data = [
            'title' => 'Search Logs - APS Dream Home',
            'user' => $authService->getCurrentUser(),
            'logs' => $logs,
            'search' => $search,
            'category' => $category,
            'page' => $page,
            'limit' => $limit,
            'total' => $total,
            'totalPages' => ceil($total / $limit),
            'success' => $_SESSION['success'] ?? '',
            'errors' => $_SESSION['errors'] ?? []
        ];

        unset($_SESSION['success'], $_SESSION['errors']);

        return $this->render('logging/search', $data);
    }

    /**
     * View log details
     */
    public function viewLogDetails($id = null)
    {
        $authService = $this->checkAuth();
        if (!$authService) {
            return null;
        }

        $logId = $id;

        if (!$logId) {
            $_SESSION['errors'] = ['Log ID is required'];
            $this->redirect('/logging/logs');
            return null;
        }

        // Get log details
        $log = Database::getInstance()->fetchOne(
            "SELECT * FROM system_logs WHERE id = ?",
            [$logId]
        );

        if (!$log) {
            $_SESSION['errors'] = ['Log not found'];
            $this->redirect('/logging/logs');
            return null;
        }

        // system_logs has no `context` column: logToDatabase() writes the payload
        // into `new_values` (and `old_values` for older rows), so decode those.
        $log['context'] = json_decode($log['new_values'] ?? '', true)
            ?: (json_decode($log['old_values'] ?? '', true) ?: []);

        $data = [
            'title' => 'Log Details - APS Dream Home',
            'user' => $authService->getCurrentUser(),
            'log' => $log,
            'success' => $_SESSION['success'] ?? '',
            'errors' => $_SESSION['errors'] ?? []
        ];

        unset($_SESSION['success'], $_SESSION['errors']);

        return $this->render('logging/details', $data);
    }

    /**
     * Dismiss security alert
     */
    public function dismissAlert($request = null)
    {
        $authService = new \App\Services\Auth\AuthenticationService();
        if (!$authService->isAuthenticated() || !$authService->hasPermission('manage_security_alerts')) {
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'message' => self::ACCESS_DENIED]);
            exit;
        }

        $req = $this->normalizeRequest($request);
        $alertId = $req['post']['alert_id'] ?? null;

        if (!$alertId) {
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'message' => 'Alert ID is required']);
            exit;
        }

        try {
            $database = \App\Core\Database::getInstance();
            $updated = $database->update(
                'security_alerts',
                // S828: security_alerts has no dismissed_by/dismissed_at columns —
                // the status transition is the whole contract.
                ['status' => 'resolved'],
                'id = :id',
                ['id' => $alertId]
            );

            // S828: emit JSON — a bare array is a blank 200 and the view's r.json() throws.
            header('Content-Type: application/json');
            echo json_encode($updated
                ? ['success' => true, 'message' => 'Alert resolved successfully']
                : ['success' => false, 'message' => 'Failed to resolve alert']);
            exit;
        } catch (\Throwable $e) {
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
            exit;
        }
    }

    /**
     * S828: resolve every open security alert. The view's "Mark all resolved"
     * button called /logging/resolve-all-alerts, which was never registered.
     * Mirrors dismissAlert() semantics (same permission, same enum-safe status).
     */
    public function dismissAllAlerts($request = null)
    {
        $authService = new \App\Services\Auth\AuthenticationService();
        header('Content-Type: application/json');
        if (!$authService->isAuthenticated() || !$authService->hasPermission('manage_security_alerts')) {
            echo json_encode(['success' => false, 'message' => self::ACCESS_DENIED]);
            exit;
        }
        try {
            $database = \App\Core\Database\Database::getInstance();
            $user = $authService->getCurrentUser();
            $updated = $database->update(
                'security_alerts',
                ['status' => 'resolved'],
                "status <> :st AND tenant_id = :tid",
                ['st' => 'resolved', 'tid' => $user['tenant_id'] ?? 1]
            );
            echo json_encode(['success' => true, 'message' => 'All alerts resolved', 'updated' => (int)$updated]);
            exit;
        } catch (\Throwable $e) {
            echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
            exit;
        }
    }

    /**
     * Get real-time log stream (AJAX)
     */
    public function getLogStream($request = null)
    {
        // A bare array return is a blank 200 — the router discards return values.
        header('Content-Type: application/json');
        $authService = new \App\Services\Auth\AuthenticationService();
        if (!$authService->isAuthenticated() || !$authService->hasPermission('view_logs')) {
            echo json_encode(['success' => false, 'message' => self::ACCESS_DENIED]);
            return;
        }

        $req = $this->normalizeRequest($request);
        $category = $req['get']['category'] ?? 'system';
        $lastId = intval($req['get']['last_id'] ?? 0);

        // Get recent logs
        $logs = Database::getInstance()->fetchAll(
            "SELECT * FROM system_logs 
             WHERE action = ? AND id > ? 
             ORDER BY created_at DESC 
             LIMIT 10",
            [$category, $lastId]
        );

        echo json_encode([
            'success' => true,
            'data' => $logs,
            'last_id' => $lastId
        ]);
    }
}
