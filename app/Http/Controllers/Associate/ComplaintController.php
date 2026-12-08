<?php

namespace App\Http\Controllers\Associate;

use App\Core\Middleware\TenantContext;
use App\Http\Controllers\BaseController;
use App\Traits\TenantAwareTrait;

/**
 * ComplaintController (associate) — customer support tickets assigned
 * to me (Round-4 verify B).
 *
 * Read-only v1: lists support_tickets where assigned_to = my user id
 * (admin assigns from the ticket desk; the assignable pool now includes
 * associates). Replies/status changes stay on the admin ticket desk for
 * now — this page is my work queue visibility. Zero writes.
 */
class ComplaintController extends BaseController
{
    use TenantAwareTrait;

    private function requireAuth()
    {
        @session_start();
        if (empty($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'associate') {
            $_SESSION['error'] = 'Please login as an associate to access this page';
            $this->redirect('/associate/login');
        }
    }

    public function index()
    {
        $this->requireAuth();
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
            error_log('Associate ComplaintController::index: ' . $e->getMessage());
        }

        $this->render('associate/complaints', [
            'page_title' => 'Complaints Assigned to Me - Associate Portal',
            'rows' => $rows,
        ], 'layouts/associate');
    }
}
