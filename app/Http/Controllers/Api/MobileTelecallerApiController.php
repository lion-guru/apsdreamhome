<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\BaseController;
use App\Core\Middleware\TenantContext;
use App\Traits\TenantAwareTrait;

class MobileTelecallerApiController extends BaseController
{
    use TenantAwareTrait;

    public function __construct()
    {
        parent::__construct();
    }

    public function dashboard()
    {
        try {
            $userId = (int)($GLOBALS['api_user_id'] ?? 0);
            if (!$userId) {
                return $this->jsonError('Unauthorized', 401);
            }

            $tid = $this->tenantId();
            $tidSql = $tid > 1 ? " AND tenant_id = ?" : "";
            $params = $tid > 1 ? [$userId, $tid] : [$userId];

            $stats = [];
            try {
                $stmt = $this->db->prepare("
                    SELECT 
                        COUNT(*) as total_calls,
                        SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) as completed_calls,
                        SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending_calls,
                        SUM(CASE WHEN status = 'failed' THEN 1 ELSE 0 END) as failed_calls,
                        SUM(CASE WHEN DATE(created_at) = CURDATE() THEN 1 ELSE 0 END) as today_calls
                    FROM ai_calling_schedule 
                    WHERE ai_agent_id = ?{$tidSql}
                ");
                $stmt->execute($params);
                $stats = $stmt->fetch(\PDO::FETCH_ASSOC) ?: [];
            } catch (\Throwable $e) {
                error_log("Telecaller dashboard error: " . $e->getMessage());
            }

            $this->jsonResponse(['success' => true, 'data' => $stats]);
        } catch (\Throwable $e) {
            $this->jsonError('Server error: ' . $e->getMessage(), 500);
        }
    }

    public function report()
    {
        try {
            $userId = (int)($GLOBALS['api_user_id'] ?? 0);
            if (!$userId) {
                return $this->jsonError('Unauthorized', 401);
            }

            $tid = $this->tenantId();
            $tidSql = $tid > 1 ? " AND tenant_id = ?" : "";
            $params = $tid > 1 ? [$userId, $tid] : [$userId];

            $report = [];
            try {
                $stmt = $this->db->prepare("
                    SELECT 
                        DATE(created_at) as date,
                        COUNT(*) as total_calls,
                        SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) as completed,
                        SUM(CASE WHEN status = 'failed' THEN 1 ELSE 0 END) as failed,
                        SUM(duration_seconds) as total_duration
                    FROM ai_calling_schedule
                    WHERE ai_agent_id = ?{$tidSql}
                    AND created_at >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)
                    GROUP BY DATE(created_at)
                    ORDER BY date DESC
                ");
                $stmt->execute($params);
                $report = $stmt->fetchAll(\PDO::FETCH_ASSOC) ?: [];
            } catch (\Throwable $e) {
                error_log("Telecaller report error: " . $e->getMessage());
            }

            $this->jsonResponse(['success' => true, 'data' => $report]);
        } catch (\Throwable $e) {
            $this->jsonError('Server error: ' . $e->getMessage(), 500);
        }
    }

    /**
     * Record the caller's daily report submission.
     *
     * The app previously POSTed to the GET-only report endpoint, got a
     * 404/405, swallowed it, and showed "Report submitted successfully"
     * — reports never actually landed anywhere. This upserts today's
     * telecaller_daily_tasks row for the caller with that day's call
     * counters (same ai_calling_schedule source as report()) and a
     * submission note, so the submission is real and re-submitting the
     * same day updates the same row instead of duplicating it.
     */
    public function submitReport()
    {
        try {
            $userId = (int)($GLOBALS['api_user_id'] ?? 0);
            if (!$userId) {
                return $this->jsonError('Unauthorized', 401);
            }

            $dateRaw = (string)($_POST['date'] ?? '');
            if ($dateRaw === '') {
                $body = json_decode(file_get_contents('php://input'), true);
                $dateRaw = (string)($body['date'] ?? '');
            }
            $ts = strtotime($dateRaw);
            $reportDate = $ts ? date('Y-m-d', $ts) : date('Y-m-d');

            $tid = max(1, $this->tenantId());
            $tidSql = $tid > 1 ? " AND tenant_id = ?" : "";

            // That day's counters, same source as report().
            $counters = ['total' => 0, 'completed' => 0, 'pending' => 0, 'failed' => 0];
            try {
                $stmt = $this->db->prepare("
                    SELECT
                        COUNT(*) as total,
                        COALESCE(SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END), 0) as completed,
                        COALESCE(SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END), 0) as pending,
                        COALESCE(SUM(CASE WHEN status = 'failed' THEN 1 ELSE 0 END), 0) as failed
                    FROM ai_calling_schedule
                    WHERE ai_agent_id = ?{$tidSql}
                    AND DATE(created_at) = ?
                ");
                $params = $tid > 1 ? [$userId, $tid, $reportDate] : [$userId, $reportDate];
                $stmt->execute($params);
                $counters = $stmt->fetch(\PDO::FETCH_ASSOC) ?: $counters;
            } catch (\Throwable $e) {
                error_log("Telecaller submitReport counters error: " . $e->getMessage());
            }

            $find = $this->db->prepare("
                SELECT id FROM telecaller_daily_tasks
                WHERE telecaller_id = ? AND task_date = ? AND tenant_id = ?
                LIMIT 1
            ");
            $find->execute([$userId, $reportDate, $tid]);
            $existingId = (int)($find->fetchColumn() ?: 0);

            $note = 'Daily report submitted via app at ' . date('H:i:s');
            if ($existingId > 0) {
                $upd = $this->db->prepare("
                    UPDATE telecaller_daily_tasks
                    SET calls_made = ?, calls_connected = ?, pending_calls = ?,
                        notes = ?, updated_at = NOW()
                    WHERE id = ?
                ");
                $upd->execute([
                    (int)$counters['total'],
                    (int)$counters['completed'],
                    (int)$counters['pending'],
                    $note,
                    $existingId,
                ]);
                $rowId = $existingId;
            } else {
                $ins = $this->db->prepare("
                    INSERT INTO telecaller_daily_tasks
                        (telecaller_id, task_type, task_date, tenant_id,
                         calls_made, calls_connected, pending_calls, notes)
                    VALUES (?, 'daily_report', ?, ?, ?, ?, ?, ?)
                ");
                $ins->execute([
                    $userId,
                    $reportDate,
                    $tid,
                    (int)$counters['total'],
                    (int)$counters['completed'],
                    (int)$counters['pending'],
                    $note,
                ]);
                $rowId = (int)$this->db->lastInsertId();
            }

            $this->jsonResponse([
                'success' => true,
                'message' => 'Daily report submitted',
                'data' => [
                    'id' => $rowId,
                    'date' => $reportDate,
                    'calls_made' => (int)$counters['total'],
                    'calls_connected' => (int)$counters['completed'],
                    'pending_calls' => (int)$counters['pending'],
                    'failed_calls' => (int)$counters['failed'],
                ],
            ]);
        } catch (\Throwable $e) {
            $this->jsonError('Server error: ' . $e->getMessage(), 500);
        }
    }
}