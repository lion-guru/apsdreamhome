<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Admin\AdminController;
use Exception;

class InquiryController extends AdminController
{
    use \App\Traits\TenantAwareTrait;

    public function __construct()
    {
        parent::__construct();
    }

    public function index()
    {
        $page = max(1, (int)($_GET['page'] ?? 1));
        $status = $_GET['status'] ?? '';
        $search = trim($_GET['search'] ?? '');
        $type = $_GET['type'] ?? '';
        $priority = $_GET['priority'] ?? '';
        $perPage = 20;
        $offset = ($page - 1) * $perPage;

        $where = "WHERE 1=1";
        $params = [];

        // Tenant isolation: the desk must never list another tenant's inquiries.
        $tid = (int)$this->tenantId();
        if ($tid > 1) {
            $where .= " AND tenant_id = ?";
            $params[] = $tid;
        }

        if ($search) {
            $where .= " AND (name LIKE ? OR email LIKE ? OR phone LIKE ? OR message LIKE ?)";
            $s = '%' . $search . '%';
            $params[] = $s;
            $params[] = $s;
            $params[] = $s;
            $params[] = $s;
        }

        if ($status) {
            $where .= " AND status = ?";
            $params[] = $status;
        }

        if (in_array($type, ['property', 'project', 'general'], true)) {
            $where .= " AND type = ?";
            $params[] = $type;
        }
        if (in_array($priority, ['low', 'medium', 'high'], true)) {
            $where .= " AND priority = ?";
            $params[] = $priority;
        }

        // Count total
        $countSql = "SELECT COUNT(*) as total FROM inquiries $where";
        $countStmt = $this->db->prepare($countSql);
        $countStmt->execute($params);
        $total = $countStmt->fetch()['total'];
        $totalPages = ceil($total / $perPage);

        // Get inquiries
        $sql = "SELECT * FROM inquiries $where ORDER BY created_at DESC LIMIT $perPage OFFSET $offset";
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $inquiries = $stmt->fetchAll(\PDO::FETCH_ASSOC);

        // Get counts
        $newCount = $this->getCountByStatus('new');
        $pendingCount = $this->getCountByStatus('pending');
        $contactedCount = $this->getCountByStatus('contacted');

        $data = [
            'inquiries' => $inquiries,
            'page' => $page,
            'totalPages' => $totalPages,
            'total' => $total,
            'newCount' => $newCount,
            'pendingCount' => $pendingCount,
            'contactedCount' => $contactedCount,
            'status' => $status,
            'search' => $search,
            'type' => $type,
            'priority' => $priority
        ];

        $this->render('admin/inquiries/index', $data);
    }

    private function getCountByStatus($status)
    {
        try {
            $tid = (int)$this->tenantId();
            $tidSql = $tid > 1 ? ' AND tenant_id = ?' : '';
            $stmt = $this->db->prepare("SELECT COUNT(*) as cnt FROM inquiries WHERE status = ?" . $tidSql);
            $stmt->execute($tid > 1 ? [$status, $tid] : [$status]);
            return $stmt->fetch()['cnt'];
        } catch (\Throwable $e) {
            return 0;
        }
    }

    public function show($id = null)
    {
        if (!$id) {
            $this->redirect('/admin/inquiries');
            return;
        }

        list($tSql, $tParams) = $this->tenantWhere();
        $stmt = $this->db->prepare("SELECT * FROM inquiries WHERE id = ?" . $tSql);
        $stmt->execute(array_merge([$id], $tParams));
        $inquiry = $stmt->fetch(\PDO::FETCH_ASSOC);

        if (!$inquiry) {
            $this->setFlash('error', 'Inquiry not found');
            $this->redirect('/admin/inquiries');
            return;
        }

        // Mark as read (metadata only). Business status changes are POST-only:
        // a GET must never move a lead through the pipeline.
        try {
            $this->db->prepare("UPDATE inquiries SET is_read = 1 WHERE id = ?" . $tSql)->execute(array_merge([$id], $tParams));
            \App\Core\Cache::delete('admin_notify_inquiries_pending');
            \App\Core\Cache::delete('admin_notify_inquiries_today');
        } catch (\Throwable $e) { error_log('[' . __CLASS__ . ']: ' . $e->getMessage()); }

        // Fetch assigned staff member info
        $assignedUser = null;
        if (!empty($inquiry['assigned_to'])) {
            try {
                $uStmt = $this->db->prepare("SELECT id, name, email, phone, role FROM users WHERE id = ?");
                $uStmt->execute([$inquiry['assigned_to']]);
                $assignedUser = $uStmt->fetch(\PDO::FETCH_ASSOC);
            } catch (\Throwable $e) { error_log('[' . __CLASS__ . ']: ' . $e->getMessage()); }
        }

        // Fetch active staff list for assignment dropdown (own tenant only)
        $staffList = [];
        try {
            $staffTid = (int)$this->tenantId();
            $staffSql = "SELECT id, name, role FROM users WHERE role IN ('employee', 'agent', 'telecaller', 'manager', 'admin')"
                . ($staffTid > 1 ? ' AND tenant_id = ?' : '') . " ORDER BY name ASC";
            $staffStmt = $this->db->prepare($staffSql);
            $staffStmt->execute($staffTid > 1 ? [$staffTid] : []);
            $staffList = $staffStmt->fetchAll(\PDO::FETCH_ASSOC);
        } catch (\Throwable $e) { error_log('[' . __CLASS__ . ']: ' . $e->getMessage()); }

        $data = [
            'inquiry'      => $inquiry,
            'assignedUser' => $assignedUser,
            'staffList'    => $staffList
        ];
        $this->render('admin/inquiries/view', $data);
    }

    public function assign()
    {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->validateCsrfOrFail();
            $id = (int)($_POST['id'] ?? 0);
            $assignedTo = (int)($_POST['assigned_to'] ?? 0);

            if ($id <= 0 || $assignedTo <= 0) {
                $this->setFlash('error', 'Please select a valid staff member to assign.');
                $this->redirect('/admin/inquiries/view/' . $id);
                return;
            }

            try {
                list($tSql, $tParams) = $this->tenantWhere();
                $stmt = $this->db->prepare("SELECT name, phone, message FROM inquiries WHERE id = ?" . $tSql);
                $stmt->execute(array_merge([$id], $tParams));
                $inquiry = $stmt->fetch(\PDO::FETCH_ASSOC);

                if ($inquiry) {
                    // Verify the target staff member is active and in this tenant before assigning.
                    $staffTid = (int) $this->tenantId();
                    $uStmt = $this->db->prepare("SELECT role, status, tenant_id FROM users WHERE id = ?");
                    $uStmt->execute([$assignedTo]);
                    $targetUser = $uStmt->fetch(\PDO::FETCH_ASSOC);
                    if (!$targetUser || ($targetUser['status'] ?? '') !== 'active'
                        || ($staffTid > 1 && (int) ($targetUser['tenant_id'] ?? 0) !== $staffTid)) {
                        $this->setFlash('error', 'Selected staff member is not active in your organisation.');
                        $this->redirect('/admin/inquiries/view/' . $id);
                        return;
                    }

                    $updateStmt = $this->db->prepare("UPDATE inquiries SET assigned_to = ?, status = 'in_progress', updated_at = NOW() WHERE id = ?" . $tSql);
                    $updateStmt->execute(array_merge([$assignedTo, $id], $tParams));

                    // Determine appropriate portal destination URL based on staff role
                    $targetRole = (string) ($targetUser['role'] ?? 'employee');
                    $actionUrl = in_array($targetRole, ['employee', 'telecaller'], true)
                        ? "/employee/inquiries/{$id}"
                        : "/admin/inquiries/view/{$id}";

                    // Send in-app notification to the assigned staff member
                    $notifService = new \App\Services\NotificationService($this->db);
                    $notified = $notifService->notify(
                        'inquiry',
                        "You have been assigned inquiry #{$id} from {$inquiry['name']} ({$inquiry['phone']}).",
                        $assignedTo,
                        $actionUrl,
                        "New Inquiry Assigned: {$inquiry['name']}"
                    );

                    \App\Core\Cache::delete('admin_notify_inquiries_pending');
                    \App\Core\Cache::delete('admin_notify_inquiries_today');
                    $this->setFlash(
                        'success',
                        $notified
                            ? 'Inquiry assigned successfully and notification sent to staff member.'
                            : 'Inquiry assigned, but the staff notification could not be sent.'
                    );
                }
            } catch (\Throwable $e) {
                $this->setFlash('error', 'Failed to assign inquiry: ' . $e->getMessage());
            }
            $this->redirect('/admin/inquiries/view/' . $id);
            return;
        }
        $this->redirect('/admin/inquiries');
    }

    public function updateStatus()
    {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') { $this->validateCsrfOrFail();
            $id = $_POST['id'] ?? 0;
            $status = $_POST['status'] ?? 'new';

            // NOTE (S449): the raw POST value used to go straight into the
            // `status` ENUM column - any value outside the enum was rejected
            // by MySQL in strict mode ("Data truncated for column 'status'"),
            // so the update silently failed. Whitelist against the values the
            // admin UI offers (views/admin/inquiries/index.php + view.php)
            // plus the ones the employee portal uses.
            $allowedStatuses = ['new', 'pending', 'contacted', 'in_progress', 'completed', 'closed'];
            if (!in_array($status, $allowedStatuses, true)) {
                $this->setFlash('error', 'Invalid status selected');
                $this->redirect('/admin/inquiries');
                return;
            }

            try {
                list($tSql, $tParams) = $this->tenantWhere();
                $stmt = $this->db->prepare("UPDATE inquiries SET status = ?, updated_at = NOW() WHERE id = ? $tSql");
                $stmt->execute(array_merge([$status, $id], $tParams));
                \App\Core\Cache::delete('admin_notify_inquiries_pending');
                \App\Core\Cache::delete('admin_notify_inquiries_today');
                $this->setFlash('success', 'Status updated successfully');
            } catch (\Throwable $e) {
                $this->setFlash('error', 'Failed to update status');
            }
        }
        $this->redirect('/admin/inquiries');
    }

    public function updatePriority()
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->redirect('/admin/inquiries');
            return;
        }
        $this->validateCsrfOrFail();
        $id = (int)($_POST['id'] ?? 0);
        $priority = (string)($_POST['priority'] ?? '');
        if ($id <= 0 || !in_array($priority, ['low', 'medium', 'high'], true)) {
            $this->setFlash('error', 'Invalid priority');
            $this->redirect('/admin/inquiries');
            return;
        }
        try {
            list($tSql, $tParams) = $this->tenantWhere();
            $stmt = $this->db->prepare("UPDATE inquiries SET priority = ?, updated_at = NOW() WHERE id = ? $tSql");
            $stmt->execute(array_merge([$priority, $id], $tParams));
            \App\Core\Cache::delete('admin_notify_inquiries_pending');
            $this->setFlash('success', 'Priority updated successfully');
        } catch (\Throwable $e) {
            $this->setFlash('error', 'Failed to update priority');
        }
        $this->redirect('/admin/inquiries/view/' . $id);
    }

    public function delete($id = null)
    {
        if (!$id) {
            $this->redirect('/admin/inquiries');
            return;
        }

        try {
            list($tSql, $tParams) = $this->tenantWhere();
            $stmt = $this->db->prepare("DELETE FROM inquiries WHERE id = ? $tSql");
            $stmt->execute(array_merge([$id], $tParams));
            $this->setFlash('success', 'Inquiry deleted successfully');
        } catch (\Throwable $e) {
            $this->setFlash('error', 'Failed to delete inquiry');
        }
        $this->redirect('/admin/inquiries');
    }
}
