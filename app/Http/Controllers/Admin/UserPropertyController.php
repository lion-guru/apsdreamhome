<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Admin\AdminController;
use App\Services\DepartmentRequestService;

class UserPropertyController extends AdminController
{
    public function index()
    {
        $this->requireAdmin();
        $page = (int)($_GET['page'] ?? 1);
        $status = $_GET['status'] ?? '';
        $type = $_GET['type'] ?? '';
        $search = trim($_GET['search'] ?? '');
        $perPage = 20;
        $offset = ($page - 1) * $perPage;

        $where = "WHERE 1=1";
        $params = [];
        // Tenant scope (aliased: joined states/districts/cities also carry tenant_id)
        $tid = (int)$this->tenantId();
        if ($tid > 1) { $where .= " AND up.tenant_id = ?"; $params[] = $tid; }

        if ($status) {
            $where .= " AND up.status = ?";
            $params[] = $status;
        }

        if ($type) {
            $where .= " AND up.property_type = ?";
            $params[] = $type;
        }

        if ($search) {
            $where .= " AND (up.name LIKE ? OR up.phone LIKE ? OR up.email LIKE ? OR up.address LIKE ?)";
            $s = '%' . $search . '%';
            $params[] = $s;
            $params[] = $s;
            $params[] = $s;
            $params[] = $s;
        }

        $countSql = "SELECT COUNT(*) as total FROM user_properties up $where";
        $countStmt = $this->db->prepare($countSql);
        $countStmt->execute($params);
        $total = $countStmt->fetch()['total'];
        $totalPages = ceil($total / $perPage);

        $sql = "SELECT up.*, 
                s.name as state_name,
                d.name as district_name,
                c.name as city_name,
                u.name as poster_name
                FROM user_properties up
                LEFT JOIN states s ON up.state_id = s.id
                LEFT JOIN districts d ON up.district_id = d.id
                LEFT JOIN cities c ON up.city_id = c.id
                LEFT JOIN users u ON u.id = up.user_id
                $where
                ORDER BY up.created_at DESC
                LIMIT $perPage OFFSET $offset";
        
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $properties = $stmt->fetchAll(\PDO::FETCH_ASSOC);

        $statusCounts = $this->getPropertyStatusCounts();

        $data = [
            'properties' => $properties,
            'page' => $page,
            'totalPages' => $totalPages,
            'total' => $total,
            'status' => $status,
            'type' => $type,
            'search' => $search,
            'statusCounts' => $statusCounts,
            'page_title' => 'User Properties'
        ];

        $this->render('admin/user-properties/index', $data);
    }

    public function verify($id)
    {
        $this->requireAdmin();
        $stmt = $this->db->prepare("SELECT * FROM user_properties WHERE id = ?");
        $stmt->execute([$id]);
        $property = $stmt->fetch(\PDO::FETCH_ASSOC);

        if ($property && ($property['posted_by_type'] ?? '') === 'owner') {
            // Mobile owner listings store the listing TITLE in `name`, not a
            // person - the real owner is the poster account.
            $pStmt = $this->db->prepare("SELECT name FROM users WHERE id = ?");
            $pStmt->execute([(int)($property['user_id'] ?? 0)]);
            $property['poster_name'] = (string)($pStmt->fetchColumn() ?: '');
        }

        if (!$property) {
            redirect('/admin/user-properties?error=not_found');
            exit;
        }

        $data = [
            'property' => $property,
            'page_title' => 'Verify Property'
        ];

        $this->render('admin/user-properties/verify', $data);
    }

    public function action()
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            redirect('/admin/user-properties');
            exit;
        }
        $this->requireAdmin();
        $this->validateCsrfOrFail();

        $id = (int)($_POST['id'] ?? 0);
        $action = $_POST['action'] ?? '';
        $adminNotes = trim($_POST['admin_notes'] ?? '');

        // Rejection must carry a reason: it is stored in admin_notes and is
        // what tells the owner what to fix before re-submitting.
        if ($action === 'reject' && $adminNotes === '') {
            redirect('/admin/user-properties/verify/' . $id . '?error=reject_reason_required');
            exit;
        }

        if (!$id || !in_array($action, ['approve', 'reject', 'verify', 'mark_sold'])) {
            redirect('/admin/user-properties?error=invalid');
            exit;
        }

        $adminId = $_SESSION['admin_id'] ?? 1;

        if ($action === 'approve') {
            $status = 'approved';
        } elseif ($action === 'reject') {
            $status = 'rejected';
        } elseif ($action === 'mark_sold') {
            $status = 'sold';
        } else {
            $status = 'verified';
        }

        [$tenantSql, $tenantParams] = $this->tenantWhere();
        if ($action === 'mark_sold') {
            $stmt = $this->db->prepare("
                UPDATE user_properties 
                SET status = ?, verified_by = ?, verified_at = NOW(), sold_at = NOW(), admin_notes = ?, updated_at = NOW()
                WHERE id = ?" . $tenantSql . "
            ");
            $stmt->execute(array_merge([$status, $adminId, $adminNotes, $id], $tenantParams));
        } else {
            $stmt = $this->db->prepare("
                UPDATE user_properties 
                SET status = ?, verified_by = ?, verified_at = NOW(), admin_notes = ?, updated_at = NOW()
                WHERE id = ?" . $tenantSql . "
            ");
            $stmt->execute(array_merge([$status, $adminId, $adminNotes, $id], $tenantParams));
        }

        // Send email notification to property owner
        try {
            $propStmt = $this->db->prepare("SELECT * FROM user_properties WHERE id = ?");
            $propStmt->execute([$id]);
            $property = $propStmt->fetch(\PDO::FETCH_ASSOC);
            if ($property && !empty($property['email'])) {
                $subjectMap = [
                    'approved' => 'Your property has been approved!',
                    'rejected' => 'Your property listing has been rejected',
                    'verified' => 'Your property has been verified'
                ];
                $msgMap = [
                    'approved' => "Congratulations! Your property listing '{$property['name']}' has been approved and is now visible to buyers on APS Dream Home.",
                    'rejected' => "Your property listing '{$property['name']}' has been rejected. Please contact us for more information.",
                    'verified' => "Your property listing '{$property['name']}' has been verified by our team."
                ];
                $to = $property['email'];
                $subject = $subjectMap[$status] ?? 'Property Status Update';
                $message = $msgMap[$status] ?? 'Your property status has been updated.';
                $message .= "\n\nProperty: " . ($property['name'] ?? '') . "\nType: " . ucfirst($property['property_type'] ?? '') . "\nPrice: Rs. " . number_format($property['price'] ?? 0);
                $message .= "\n\nContact: +91 92771 21112 | info@apsdreamhome.com";
                @mail($to, $subject, $message, "From: info@apsdreamhome.com\r\nReply-To: info@apsdreamhome.com");
            }

            // SMS notification to property owner
            if ($property && !empty($property['phone'])) {
                $smsMap = [
                    'approved' => "APS Dream Home: Your property '{$property['name']}' has been APPROVED! It is now visible to buyers. Contact: +91 92771 21112",
                    'rejected' => "APS Dream Home: Your property '{$property['name']}' has been REJECTED. Please contact us at +91 92771 21112 for details.",
                    'verified' => "APS Dream Home: Your property '{$property['name']}' has been VERIFIED by our team."
                ];
                $smsMessage = $smsMap[$status] ?? "APS Dream Home: Your property status has been updated to {$status}.";
                // Log SMS for now (gateway integration ready for Twilio/MSG91/etc)
                error_log("SMS TO: {$property['phone']} - {$smsMessage}");
            }
        } catch (\Throwable $e) {
            error_log("Property notification error: " . $e->getMessage());
        }

        // Property status changed → admin dashboard counts (active, pending, total)
        // are now stale, so invalidate the dashboard cache and filter cache.
        \App\Services\CacheService::invalidateAdminDashboard();
        \App\Services\CacheService::invalidatePropertyFilters();
        // Hot-path: drop the property listing pages and home featured properties
        // since this user_property change can appear in either.
        \App\Services\Cache\HotPathCacheService::invalidatePropertyList();
        \App\Services\Cache\HotPathCacheService::invalidateHomeFeatured();

        // Create department request for verified properties (LEGAL escalation for title verification)
        if (in_array($status, ['verified', 'approved']) && $action === 'approve') {
            try {
                $deptService = new \App\Services\DepartmentRequestService();
                $deptService->submitRequest([
                    'request_type' => 'verification',
                    'department_code' => 'LEGAL',
                    'title' => 'Property Title Verification Needed',
                    'description' => "Property listing #{$id} has been approved and requires legal title verification before public listing.",
                    'priority' => 'medium',
                    'requester_id' => $adminId,
                    'requester_role' => 'admin',
                    'requester_name' => 'Admin',
                    'related_entity_type' => 'user_property',
                    'related_entity_id' => $id,
                ]);
            } catch (\Throwable $e) {
                error_log('UserPropertyController::action department request error: ' . $e->getMessage());
            }
        }

        redirect('/admin/user-properties?success=updated');
        exit;
    }

    public function bulkAction()
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            redirect('/admin/user-properties');
            exit;
        }
        $this->requireAdmin();
        $this->validateCsrfOrFail();

        $ids = $_POST['ids'] ?? [];
        $bulkAction = $_POST['bulk_action'] ?? '';

        if (empty($ids) || !in_array($bulkAction, ['approve', 'reject', 'verify'])) {
            redirect('/admin/user-properties?error=invalid_bulk_action');
            exit;
        }

        $adminId = $_SESSION['admin_id'] ?? 1;
        $statusMap = [
            'approve' => 'approved',
            'reject' => 'rejected',
            'verify' => 'verified',
        ];
        $status = $statusMap[$bulkAction];

        [$tenantSql, $tenantParams] = $this->tenantWhere();
        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $sql = "UPDATE user_properties SET status = ?, verified_by = ?, verified_at = NOW(), updated_at = NOW() WHERE id IN ($placeholders)" . $tenantSql;
        $params = array_merge([$status, $adminId], $ids, $tenantParams);

        try {
            $this->db->execute($sql, $params);
        } catch (\Throwable $e) {
            error_log('Bulk action failed: ' . $e->getMessage());
            redirect('/admin/user-properties?error=bulk_failed');
            exit;
        }

        // Send notifications for each updated property
        try {
            $placeholders = implode(',', array_fill(0, count($ids), '?'));
            $stmt = $this->db->prepare("SELECT id, name, phone, email FROM user_properties WHERE id IN ($placeholders)" . $tenantSql);
            $stmt->execute(array_merge($ids, $tenantParams));
            $properties = $stmt->fetchAll(\PDO::FETCH_ASSOC);

            foreach ($properties as $property) {
                $subjectMap = [
                    'approved' => 'Your property listing has been approved!',
                    'rejected' => 'Your property listing has been rejected',
                    'verified' => 'Your property listing has been verified'
                ];
                $msgMap = [
                    'approved' => "Congratulations! Your property listing '{$property['name']}' has been approved and is now visible to buyers on APS Dream Home.",
                    'rejected' => "Your property listing '{$property['name']}' has been rejected. Please contact us for more information.",
                    'verified' => "Your property listing '{$property['name']}' has been verified by our team."
                ];

                if (!empty($property['email']) && filter_var($property['email'], FILTER_VALIDATE_EMAIL)) {
                    $subject = $subjectMap[$bulkAction] ?? 'Property Status Update';
                    $message = $msgMap[$bulkAction] ?? 'Your property status has been updated.';
                    $subject = '=?UTF-8?B?' . base64_encode($subject) . '?=';
                    $headers = "From: info@apsdreamhome.com\r\nReply-To: info@apsdreamhome.com\r\nContent-Type: text/plain; charset=UTF-8\r\n";
                    @mail($property['email'], $subject, $message, $headers);
                }

                if (!empty($property['phone'])) {
                    $phone = preg_replace('/\D/', '', $property['phone']);
                    if (strlen($phone) === 10) $phone = '91' . $phone;
                    if (strlen($phone) >= 12) {
                        $smsMsg = "APS Dream Home: Your property '{$property['name']}' has been " . ucfirst($bulkAction) . ". Contact: +91 92771 21112";
                        error_log("SMS TO: {$phone} - {$smsMsg}");
                    }
                }
            }
        } catch (\Throwable $e) {
            error_log("Bulk action notification error: " . $e->getMessage());
        }

        \App\Services\CacheService::invalidateAdminDashboard();
        \App\Services\CacheService::invalidatePropertyFilters();
        \App\Services\Cache\HotPathCacheService::invalidatePropertyList();
        \App\Services\Cache\HotPathCacheService::invalidateHomeFeatured();

        redirect('/admin/user-properties?success=bulk_' . $bulkAction);
        exit;
    }

    private function getPropertyStatusCounts()
    {
        $tid = (int)$this->tenantId();
        if ($tid > 1) {
            $stmt = $this->db->prepare("SELECT status, COUNT(*) as count FROM user_properties WHERE tenant_id = ? GROUP BY status");
            $stmt->execute([$tid]);
        } else {
            $stmt = $this->db->query("SELECT status, COUNT(*) as count FROM user_properties GROUP BY status");
        }
        $results = $stmt->fetchAll(\PDO::FETCH_ASSOC);
        
        $counts = [
            'all' => 0,
            'pending' => 0,
            'verified' => 0,
            'approved' => 0,
            'rejected' => 0,
            'sold' => 0
        ];

        foreach ($results as $row) {
            $counts[$row['status']] = (int)$row['count'];
            $counts['all'] += (int)$row['count'];
        }

        return $counts;
    }
}
