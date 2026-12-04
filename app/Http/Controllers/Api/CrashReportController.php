<?php

namespace App\Http\Controllers\Api;

use App\Core\Database\Database;
use App\Core\Response;
use App\Http\Controllers\Api\BaseApiController;

class CrashReportController extends BaseApiController
{
    /**
     * API controllers skip CSRF protection (use token/auth instead)
     */
    protected function skipCsrfProtection(): bool
    {
        return true;
    }

    /**
     * POST /api/v2/mobile/crash/report
     * Receive a crash report from the mobile app.
     * Accepts anonymous reports (no auth required) since crashes can happen before login.
     */
    public function report(): void
    {
        $this->handleCors();

        $rawInput = json_decode(file_get_contents('php://input'), true);
        $input = is_array($rawInput) ? $rawInput : $_POST;

        // Clip every client string to its column width so a long runtimeType or
        // hostname cannot turn a crash report into a 1406 data-truncation 500.
        $field = static function ($value, int $max): string {
            return substr(trim(is_scalar($value) ? (string)$value : ''), 0, $max);
        };
        $errorMessage = $field($input['error_message'] ?? '', 5000);
        $errorType = $field($input['error_type'] ?? 'Unknown', 50);
        $errorContext = $field($input['error_context'] ?? 'Unknown', 255);
        $appVersion = $field($input['app_version'] ?? '', 50);
        $platform = $field($input['platform'] ?? 'android', 50);
        $osVersion = $field($input['os_version'] ?? '', 100);
        $deviceModel = $field($input['device_model'] ?? '', 100);
        $deviceId = $field($input['device_id'] ?? '', 255);
        $stackTrace = $input['stack_trace'] ?? null;
        if (!is_string($stackTrace)) {
            $stackTrace = null;
        }

        // Flutter sends ISO-8601 with a Z suffix and milliseconds. Cast it to a
        // real MySQL DATETIME before binding - strict mode rejects the raw form.
        $occurredAtTs = is_string($input['occurred_at'] ?? null)
            ? strtotime($input['occurred_at'])
            : false;
        $occurredAtSql = $occurredAtTs !== false
            ? date('Y-m-d H:i:s', $occurredAtTs)
            : date('Y-m-d H:i:s');
        // Never trust a client-supplied user_id: derive identity from the auth middleware when present.
        $userId = !empty($GLOBALS['api_user_id']) ? (int)$GLOBALS['api_user_id'] : null;
        $tenantId = (int)($GLOBALS['api_user_tenant_id'] ?? \App\Core\Middleware\TenantContext::getId());

        // Basic validation - message is required
        if (empty($errorMessage)) {
            $this->jsonError('error_message is required', 422);
            return;
        }

        // Truncate overly long messages to prevent DB bloat
        if (strlen($errorMessage) > 5000) {
            $errorMessage = substr($errorMessage, 0, 5000) . '... [truncated]';
        }
        if ($stackTrace && strlen($stackTrace) > 50000) {
            $stackTrace = substr($stackTrace, 0, 50000) . '... [truncated]';
        }

        try {
            $db = Database::getInstance();
            $db->execute(
                "INSERT INTO app_crash_reports
                    (tenant_id, user_id, device_id, app_version, platform, os_version, device_model,
                     error_type, error_message, stack_trace, error_context, occurred_at, created_at)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())",
                [
                    $tenantId, $userId, $deviceId ?: null, $appVersion ?: null, $platform, $osVersion ?: null,
                    $deviceModel ?: null, $errorType, $errorMessage, $stackTrace ?: null,
                    $errorContext, $occurredAtSql
                ]
            );
            $crashId = (int)$db->lastInsertId();

            // Also log to php_error_log for immediate visibility
            error_log("[CRASH-REPORT] id={$crashId} type={$errorType} platform={$platform} v={$appVersion} msg=" . substr($errorMessage, 0, 200));

            $this->jsonSuccess(['crash_id' => $crashId], 'Crash report received', 201);
        } catch (\Throwable $e) {
            error_log("[CRASH-REPORT-FAIL] " . $e->getMessage());
            $this->jsonError('Failed to save crash report', 500);
        }
    }

    /**
     * GET /api/v2/mobile/crash/reports (admin only)
     * List crash reports with filters
     */
    public function listReports(): void
    {
        $this->handleCors();

        // Require admin authentication
        $userId = (int)($GLOBALS["api_user_id"] ?? 0);
        if (!$userId) {
            $this->jsonError('Authentication required', 401);
            return;
        }

        $db = Database::getInstance();
        $user = $db->fetchOne("SELECT role FROM users WHERE id = ? LIMIT 1", [$userId]);
        if (!$user || !in_array($user['role'] ?? '', ['admin', 'super_admin'], true)) {
            $this->jsonError('Admin access required', 403);
            return;
        }

        $tenantId = (int)($GLOBALS['api_user_tenant_id'] ?? \App\Core\Middleware\TenantContext::getId());
        $limit = min(100, max(1, (int)($_GET['limit'] ?? 50)));
        $offset = max(0, (int)($_GET['offset'] ?? 0));
        $platform = $_GET['platform'] ?? null;
        $errorType = $_GET['error_type'] ?? null;
        $since = $_GET['since'] ?? null;

        $sql = "SELECT id, user_id, device_id, app_version, platform, os_version, device_model,
                       error_type, error_message, error_context, occurred_at, created_at
                FROM app_crash_reports WHERE tenant_id = ?";
        $params = [$tenantId];
        if ($platform) { $sql .= " AND platform = ?"; $params[] = $platform; }
        if ($errorType) { $sql .= " AND error_type = ?"; $params[] = $errorType; }
        if ($since) { $sql .= " AND created_at >= ?"; $params[] = $since; }
        $sql .= " ORDER BY created_at DESC LIMIT ? OFFSET ?";
        $params[] = $limit;
        $params[] = $offset;

        $reports = $db->fetchAll($sql, $params);
        $total = (int)$db->fetchOne("SELECT COUNT(*) as c FROM app_crash_reports WHERE tenant_id = ?", [$tenantId])['c'];

        $this->jsonSuccess([
            'reports' => $reports,
            'total' => $total,
            'limit' => $limit,
            'offset' => $offset,
        ]);
    }

    /**
     * GET /api/v2/mobile/crash/stats (admin only)
     * Aggregate crash statistics for dashboard
     */
    public function stats(): void
    {
        $this->handleCors();

        $userId = (int)($GLOBALS["api_user_id"] ?? 0);
        if (!$userId) {
            $this->jsonError('Authentication required', 401);
            return;
        }

        $db = Database::getInstance();
        $user = $db->fetchOne("SELECT role FROM users WHERE id = ? LIMIT 1", [$userId]);
        if (!$user || !in_array($user['role'] ?? '', ['admin', 'super_admin'], true)) {
            $this->jsonError('Admin access required', 403);
            return;
        }

        $tenantId = (int)($GLOBALS['api_user_tenant_id'] ?? \App\Core\Middleware\TenantContext::getId());
        $stats = [
            'total' => (int)$db->fetchOne("SELECT COUNT(*) as c FROM app_crash_reports WHERE tenant_id = ?", [$tenantId])['c'],
            'by_platform' => $db->fetchAll("SELECT platform, COUNT(*) as count FROM app_crash_reports WHERE tenant_id = ? GROUP BY platform", [$tenantId]),
            'by_type' => $db->fetchAll("SELECT error_type, COUNT(*) as count FROM app_crash_reports WHERE tenant_id = ? GROUP BY error_type ORDER BY count DESC LIMIT 10", [$tenantId]),
            'by_version' => $db->fetchAll("SELECT app_version, COUNT(*) as count FROM app_crash_reports WHERE tenant_id = ? GROUP BY app_version ORDER BY count DESC LIMIT 10", [$tenantId]),
            'last_24h' => (int)$db->fetchOne("SELECT COUNT(*) as c FROM app_crash_reports WHERE tenant_id = ? AND created_at >= DATE_SUB(NOW(), INTERVAL 24 HOUR)", [$tenantId])['c'],
            'last_7d' => (int)$db->fetchOne("SELECT COUNT(*) as c FROM app_crash_reports WHERE tenant_id = ? AND created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)", [$tenantId])['c'],
        ];

        $this->jsonSuccess($stats);
    }

    /**
     * DELETE /api/v2/mobile/crash/reports/{id} (admin only)
     * Delete a crash report
     */
    public function deleteReport($id = null): void
    {
        $this->handleCors();

        $userId = (int)($GLOBALS["api_user_id"] ?? 0);
        if (!$userId) {
            $this->jsonError('Authentication required', 401);
            return;
        }

        $db = Database::getInstance();
        $user = $db->fetchOne("SELECT role FROM users WHERE id = ? LIMIT 1", [$userId]);
        if (!$user || !in_array($user['role'] ?? '', ['admin', 'super_admin'], true)) {
            $this->jsonError('Admin access required', 403);
            return;
        }

        $id = (int)($id ?? $_GET['id'] ?? $_POST['id'] ?? 0);
        if ($id <= 0) {
            $this->jsonError('Report ID required', 422);
            return;
        }

        $tenantId = (int)($GLOBALS['api_user_tenant_id'] ?? \App\Core\Middleware\TenantContext::getId());
        $db->execute("DELETE FROM app_crash_reports WHERE id = ? AND tenant_id = ?", [$id, $tenantId]);
        $this->jsonSuccess([], 'Crash report deleted');
    }
}
