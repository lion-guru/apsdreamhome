<?php

namespace App\Http\Controllers\Admin;

/**
 * VisitorRegisterController — colony gate visitor register (admin desk).
 *
 * Registers physical visitor entries/exits in visitor_entries (separate
 * from the web-analytics visitor_logs table). QR scanning is out of
 * scope for v1; manual desk entry with host reference.
 */
class VisitorRegisterController extends AdminController
{
    public function index()
    {
        $this->requireAdmin();
        $tid = (int) $this->tenantId();
        $colonyId = (int) ($_GET['colony_id'] ?? 0);

        $where = "v.tenant_id = ?";
        $params = [$tid];
        if ($colonyId > 0) {
            $where .= " AND v.colony_id = ?";
            $params[] = $colonyId;
        }

        $todayCount = (int) ($this->db->fetchOne(
            "SELECT COUNT(*) as c FROM visitor_entries WHERE tenant_id = ? AND DATE(entry_time) = CURDATE()",
            [$tid]
        )['c'] ?? 0);
        $insideCount = (int) ($this->db->fetchOne(
            "SELECT COUNT(*) as c FROM visitor_entries WHERE tenant_id = ? AND status = 'in'",
            [$tid]
        )['c'] ?? 0);

        $entries = $this->db->fetchAll(
            "SELECT v.id, v.visitor_name, v.visitor_phone, v.purpose, v.entry_time, v.exit_time, v.status, v.is_blacklisted,
                    c.name AS colony_name, u.name AS host_name
             FROM visitor_entries v
             LEFT JOIN colonies c ON c.id = v.colony_id
             LEFT JOIN users u ON u.id = v.host_user_id
             WHERE {$where}
             ORDER BY v.entry_time DESC LIMIT 100",
            $params
        ) ?: [];

        $colonies = $this->db->fetchAll(
            "SELECT id, name FROM colonies WHERE is_active = 1 AND deleted_at IS NULL ORDER BY name"
        ) ?: [];

        return $this->render('admin/visitor_register/index', [
            'page_title' => 'Visitor Register',
            'entries' => $entries,
            'colonies' => $colonies,
            'colony_filter' => $colonyId,
            'today_count' => $todayCount,
            'inside_count' => $insideCount,
        ]);
    }

    public function register()
    {
        $this->requireAdmin();
        $this->validateCsrfOrFail();

        $name = trim((string) ($_POST['visitor_name'] ?? ''));
        $phone = trim((string) ($_POST['visitor_phone'] ?? ''));
        $purpose = trim((string) ($_POST['purpose'] ?? ''));
        $colonyId = (int) ($_POST['colony_id'] ?? 0);
        $hostUserId = (int) ($_POST['host_user_id'] ?? 0);

        if ($name === '') {
            $this->setFlash('error', 'Visitor name is required.');
            $this->redirect('/admin/visitor-register');
            return;
        }

        $this->db->insert('visitor_entries', [
            'tenant_id' => (int) $this->tenantId(),
            'colony_id' => $colonyId > 0 ? $colonyId : null,
            'visitor_name' => mb_substr($name, 0, 120),
            'visitor_phone' => mb_substr($phone, 0, 30),
            'purpose' => mb_substr($purpose, 0, 255),
            'host_user_id' => $hostUserId > 0 ? $hostUserId : null,
            'entry_time' => date('Y-m-d H:i:s'),
            'status' => 'in',
            'created_by' => (int) ($_SESSION['admin_id'] ?? $_SESSION['user_id'] ?? 0),
        ]);

        // Blacklist warning: same phone on an existing blacklisted record.
        $blacklisted = 0;
        if ($phone !== '') {
            $blacklisted = (int) ($this->db->fetchOne(
                "SELECT COUNT(*) c FROM visitor_entries WHERE visitor_phone = ? AND is_blacklisted = 1 AND tenant_id = ?",
                [$phone, (int) $this->tenantId()]
            )['c'] ?? 0);
        }
        if ($blacklisted > 0) {
            $this->setFlash('error', 'Warning: this phone appears on ' . $blacklisted . ' blacklisted visitor record(s) — verify before allowing entry.');
        } else {
            $this->setFlash('success', 'Visitor entry recorded.');
        }
        $this->redirect('/admin/visitor-register');
    }

    /** Toggle the blacklist flag on a visitor record (R2-10). */
    public function toggleBlacklist($id)
    {
        $this->requireAdmin();
        $this->validateCsrfOrFail();

        $value = ((string) ($_POST['is_blacklisted'] ?? '1')) === '1' ? 1 : 0;
        $stmt = $this->db->execute(
            "UPDATE visitor_entries SET is_blacklisted = ? WHERE id = ? AND tenant_id = ?",
            [$value, (int) $id, (int) $this->tenantId()]
        );
        $updated = $stmt && method_exists($stmt, 'rowCount') ? $stmt->rowCount() : 0;
        $this->setFlash($updated > 0 ? 'success' : 'error', $updated > 0
            ? ($value === 1 ? 'Visitor blacklisted.' : 'Visitor removed from blacklist.')
            : 'Visitor record not found for this tenant.');
        $this->redirect('/admin/visitor-register');
    }

    public function checkout($id)
    {
        $this->requireAdmin();
        $this->validateCsrfOrFail();

        $this->db->execute(
            "UPDATE visitor_entries SET status = 'out', exit_time = NOW()
             WHERE id = ? AND tenant_id = ? AND status = 'in'",
            [(int) $id, (int) $this->tenantId()]
        );
        $this->setFlash('success', 'Visitor checked out.');
        $this->redirect('/admin/visitor-register');
    }
}
