<?php

namespace App\Http\Controllers\Admin;

/**
 * SocietyGrievanceController — admin queue for colony resident grievances.
 *
 * Customers raise grievances from /user/society-grievances; this desk
 * picks them up: assign contractor, track status, record resolution.
 * SLA deadline shown comes from the stored sla_deadline (set at intake).
 */
class SocietyGrievanceController extends AdminController
{
    private const STATUSES = ['open', 'in_progress', 'resolved', 'closed', 'reopened'];
    private const CATEGORIES = ['water_supply', 'drainage_sanitation', 'street_lighting', 'road_civil_work', 'park_horticulture', 'security_gate', 'other'];

    public function index()
    {
        $this->requireAdmin();
        $tid = (int) $this->tenantId();
        $status = trim((string) ($_GET['status'] ?? ''));
        $colonyId = (int) ($_GET['colony_id'] ?? 0);

        $where = "g.tenant_id = ?";
        $params = [$tid];
        if (in_array($status, self::STATUSES, true)) {
            $where .= " AND g.status = ?";
            $params[] = $status;
        }
        if ($colonyId > 0) {
            $where .= " AND g.colony_id = ?";
            $params[] = $colonyId;
        }

        $rows = $this->db->fetchAll(
            "SELECT g.id, g.ticket_token, g.category, g.priority, g.title, g.description,
                    g.status, g.sla_deadline, g.assigned_contractor_name, g.assigned_contact,
                    g.estimated_cost, g.resolution_notes, g.resolved_at, g.created_at,
                    c.name AS colony_name, u.name AS customer_name
             FROM township_resident_grievances g
             LEFT JOIN colonies c ON c.id = g.colony_id
             LEFT JOIN users u ON u.id = g.customer_id
             WHERE {$where}
             ORDER BY CASE WHEN g.status IN ('open','in_progress','reopened') THEN 0 ELSE 1 END,
                      g.sla_deadline ASC, g.created_at DESC
             LIMIT 100",
            $params
        ) ?: [];

        $colonies = $this->db->fetchAll(
            "SELECT id, name FROM colonies WHERE is_active = 1 AND deleted_at IS NULL ORDER BY name LIMIT 100"
        ) ?: [];

        return $this->render('admin/society/grievances', [
            'page_title' => 'Society Grievances',
            'rows' => $rows,
            'colonies' => $colonies,
            'status_filter' => $status,
            'colony_filter' => $colonyId,
            'categories' => self::CATEGORIES,
            'statuses' => self::STATUSES,
        ]);
    }

    public function update($id)
    {
        $this->requireAdmin();
        $this->validateCsrfOrFail();

        $status = (string) ($_POST['status'] ?? '');
        if (!in_array($status, self::STATUSES, true)) {
            $this->setFlash('error', 'Invalid status.');
            $this->redirect('/admin/society/grievances');
            return;
        }

        $contractorName = mb_substr(trim((string) ($_POST['assigned_contractor_name'] ?? '')), 0, 150);
        $contractorContact = mb_substr(trim((string) ($_POST['assigned_contact'] ?? '')), 0, 20);
        $costRaw = $_POST['estimated_cost'] ?? '';
        $estimatedCost = is_numeric($costRaw) ? max(0.0, (float) $costRaw) : 0.0;
        $resolutionNotes = mb_substr(trim((string) ($_POST['resolution_notes'] ?? '')), 0, 2000);

        $sets = "status = ?, assigned_contractor_name = ?, assigned_contact = ?, estimated_cost = ?, resolution_notes = ?";
        $params = [$status, $contractorName !== '' ? $contractorName : null, $contractorContact !== '' ? $contractorContact : null, $estimatedCost, $resolutionNotes !== '' ? $resolutionNotes : null];
        if ($status === 'resolved') {
            $sets .= ", resolved_at = NOW()";
        }
        $params[] = (int) $id;
        $params[] = (int) $this->tenantId();

        $this->db->execute(
            "UPDATE township_resident_grievances SET {$sets} WHERE id = ? AND tenant_id = ?",
            $params
        );

        $this->setFlash('success', 'Grievance updated.');
        $this->redirect('/admin/society/grievances');
    }
}
