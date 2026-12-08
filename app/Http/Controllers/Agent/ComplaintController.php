<?php

namespace App\Http\Controllers\Agent;

use App\Core\Middleware\TenantContext;
use App\Http\Controllers\BaseController;
use App\Traits\TenantAwareTrait;

/**
 * ComplaintController (agent) — customer support tickets assigned to me
 * (Round-4 verify B). Read-only v1 queue visibility; replies/status stay
 * on the admin ticket desk. Zero writes.
 */
class ComplaintController extends BaseController
{
    use TenantAwareTrait;

    protected function requireLogin(): void
    {
        @session_start();
        if (empty($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'agent') {
            $this->redirect('/agent/login');
        }
    }

    public function index()
    {
        $this->requireLogin();
        $userId = (int) $_SESSION['user_id'];
        $tid = (int) TenantContext::getId();
        $tidSql = $tid > 1 ? ' AND t.tenant_id = ?' : '';
        $params = [$userId];
        if ($tid > 1) {
            $params[] = $tid;
        }

        $rows = [];
        try {
            $rows = $this->db->fetchAll(
                "SELECT t.id, t.ticket_number, t.subject, t.category, t.priority, t.status,
                        t.message, t.sla_deadline, t.sla_breached, t.created_at, t.booking_id,
                        cu.name AS customer_name, cu.phone AS customer_phone
                 FROM support_tickets t
                 LEFT JOIN users cu ON cu.id = t.user_id
                 WHERE t.assigned_to = ?{$tidSql}
                 ORDER BY (t.sla_deadline IS NULL), t.sla_deadline ASC, t.created_at DESC
                 LIMIT 100",
                $params
            ) ?: [];
        } catch (\Throwable $e) {
            error_log('Agent ComplaintController::index: ' . $e->getMessage());
        }

        $this->render('agent/complaints', [
            'page_title' => 'Complaints Assigned to Me - Agent Portal',
            'rows' => $rows,
        ], 'layouts/agent');
    }
}
