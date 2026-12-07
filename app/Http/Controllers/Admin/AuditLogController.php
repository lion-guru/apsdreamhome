<?php

namespace App\Http\Controllers\Admin;

/**
 * AuditLogController — centralized viewer over activity_logs_unified
 * (the existing unified activity/audit store; no new table).
 *
 * Read-only: filters (action, user, date range, text), pagination, CSV export.
 */
class AuditLogController extends AdminController
{
    public function index()
    {
        $this->requireAdmin();

        $action = trim((string) ($_GET['action'] ?? ''));
        $userId = (int) ($_GET['user_id'] ?? 0);
        $q = trim((string) ($_GET['q'] ?? ''));
        $from = trim((string) ($_GET['from'] ?? ''));
        $to = trim((string) ($_GET['to'] ?? ''));
        $page = max(1, (int) ($_GET['page'] ?? 1));
        $perPage = 50;
        $offset = ($page - 1) * $perPage;

        $tid = (int) $this->tenantId();
        $where = ['1=1'];
        $params = [];
        if ($tid > 1) {
            $where[] = 'a.tenant_id = ?';
            $params[] = $tid;
        }
        if ($action !== '') {
            $where[] = 'a.action = ?';
            $params[] = $action;
        }
        if ($userId > 0) {
            $where[] = 'a.user_id = ?';
            $params[] = $userId;
        }
        if ($q !== '') {
            $where[] = '(a.description LIKE ? OR a.action LIKE ?)';
            $params[] = "%{$q}%";
            $params[] = "%{$q}%";
        }
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $from) === 1) {
            $where[] = 'a.created_at >= ?';
            $params[] = $from . ' 00:00:00';
        }
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $to) === 1) {
            $where[] = 'a.created_at <= ?';
            $params[] = $to . ' 23:59:59';
        }
        $whereSql = implode(' AND ', $where);

        $actions = $this->db->fetchAll(
            "SELECT DISTINCT action FROM activity_logs_unified" . ($tid > 1 ? ' WHERE tenant_id = ?' : '') . " ORDER BY action",
            $tid > 1 ? [$tid] : []
        ) ?: [];

        if (($_GET['export'] ?? '') === 'csv') {
            $rows = $this->db->fetchAll(
                "SELECT a.id, a.created_at, a.user_id, a.user_type, a.action, a.entity_type, a.entity_id, a.description, a.ip_address, u.name AS user_name
                 FROM activity_logs_unified a LEFT JOIN users u ON u.id = a.user_id
                 WHERE {$whereSql} ORDER BY a.created_at DESC LIMIT 5000",
                $params
            ) ?: [];
            header('Content-Type: text/csv; charset=utf-8');
            header('Content-Disposition: attachment; filename="audit-logs.csv"');
            $out = fopen('php://output', 'w');
            fputcsv($out, ['id', 'created_at', 'user_id', 'user_name', 'user_type', 'action', 'entity_type', 'entity_id', 'description', 'ip_address']);
            foreach ($rows as $r) {
                fputcsv($out, [
                    $r['id'] ?? '', $r['created_at'] ?? '', $r['user_id'] ?? '', $r['user_name'] ?? '',
                    $r['user_type'] ?? '', $r['action'] ?? '', $r['entity_type'] ?? '', $r['entity_id'] ?? '',
                    $r['description'] ?? '', $r['ip_address'] ?? '',
                ]);
            }
            fclose($out);
            exit;
        }

        $total = (int) ($this->db->fetchOne("SELECT COUNT(*) as c FROM activity_logs_unified a WHERE {$whereSql}", $params)['c'] ?? 0);
        $logs = $this->db->fetchAll(
            "SELECT a.id, a.created_at, a.user_id, a.user_type, a.action, a.entity_type, a.entity_id, a.description, a.ip_address, a.log_type, u.name AS user_name
             FROM activity_logs_unified a LEFT JOIN users u ON u.id = a.user_id
             WHERE {$whereSql} ORDER BY a.created_at DESC LIMIT ? OFFSET ?",
            array_merge($params, [$perPage, $offset])
        ) ?: [];

        return $this->render('admin/audit_logs/index', [
            'page_title' => 'Audit Logs',
            'logs' => $logs,
            'actions' => $actions,
            'filters' => ['action' => $action, 'user_id' => $userId, 'q' => $q, 'from' => $from, 'to' => $to],
            'total' => $total,
            'page' => $page,
            'total_pages' => max(1, (int) ceil($total / $perPage)),
        ]);
    }
}
