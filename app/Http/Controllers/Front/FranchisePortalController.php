<?php

namespace App\Http\Controllers\Front;

use App\Http\Controllers\BaseController;

/**
 * FranchisePortalController — scoped partner dashboard (v1, 2026-12-09).
 * Guard: session role franchise_owner. Scope: users.franchise_id team —
 * leads via leads.assigned_to (users.id), bookings via
 * plot_bookings.associate_id (associates.id resolved from team users),
 * commission entries via mlm_commission_ledger.beneficiary_user_id.
 * Counts only in v1 (no money sums shown); unlinked seats (no
 * franchise_id) see an honest "not linked yet" state with zeroed cards.
 */
class FranchisePortalController extends BaseController
{
    use \App\Traits\TenantAwareTrait;

    public function dashboard()
    {
        @session_start();
        if (empty($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'franchise_owner') {
            $this->redirect('/admin/login');
            return;
        }
        $userId = (int) $_SESSION['user_id'];
        $tid = (int) $this->tenantId();
        $tidSql = $tid > 1 ? ' AND tenant_id = ?' : '';
        $tidParams = $tid > 1 ? [$tid] : [];

        $franchiseId = !empty($_SESSION['franchise_id']) ? (int) $_SESSION['franchise_id'] : null;
        if ($franchiseId === null) {
            $row = $this->db->fetchOne("SELECT franchise_id FROM users WHERE id = ? LIMIT 1", [$userId]);
            $franchiseId = !empty($row['franchise_id']) ? (int) $row['franchise_id'] : null;
        }

        $franchise = null;
        $team = [];
        $stats = ['team' => 0, 'leads' => 0, 'bookings' => 0, 'commission_entries' => 0, 'commission_paid' => 0.0];
        $recentLeads = [];
        if ($franchiseId !== null) {
            $franchise = $this->db->fetchOne("SELECT * FROM franchises WHERE id = ?{$tidSql} LIMIT 1", array_merge([$franchiseId], $tidParams));
            $this->denyIfInactive($franchise);
            $team = $this->db->fetchAll(
                "SELECT id, name, email, role FROM users WHERE franchise_id = ?{$tidSql} ORDER BY id LIMIT 50",
                array_merge([$franchiseId], $tidParams)
            ) ?: [];
            $teamIds = array_map(static fn ($r) => (int) $r['id'], $team);
            $stats['team'] = count($teamIds);
            if (!empty($teamIds)) {
                $in = implode(',', array_fill(0, count($teamIds), '?'));
                $leadsRow = $this->db->fetchOne("SELECT COUNT(*) AS c FROM leads WHERE assigned_to IN ({$in}){$tidSql}", array_merge($teamIds, $tidParams));
                $stats['leads'] = (int) ($leadsRow['c'] ?? 0);
                $recentLeads = $this->db->fetchAll(
                    "SELECT id, name, phone, status, created_at FROM leads WHERE assigned_to IN ({$in}){$tidSql} ORDER BY id DESC LIMIT 10",
                    array_merge($teamIds, $tidParams)
                ) ?: [];
                $assocIds = [];
                try {
                    $assocRows = $this->db->fetchAll("SELECT id FROM associates WHERE user_id IN ({$in})", $teamIds) ?: [];
                    $assocIds = array_map(static fn ($r) => (int) $r['id'], $assocRows);
                } catch (\Throwable $e) {
                    error_log('FranchisePortalController associates lookup: ' . $e->getMessage());
                }
                if (!empty($assocIds)) {
                    $inA = implode(',', array_fill(0, count($assocIds), '?'));
                    $bRow = $this->db->fetchOne("SELECT COUNT(*) AS c FROM plot_bookings WHERE associate_id IN ({$inA}){$tidSql}", array_merge($assocIds, $tidParams));
                    $stats['bookings'] = (int) ($bRow['c'] ?? 0);
                }
                $cRow = $this->db->fetchOne("SELECT COUNT(*) AS c FROM mlm_commission_ledger WHERE beneficiary_user_id IN ({$in}){$tidSql}", array_merge($teamIds, $tidParams));
                $stats['commission_entries'] = (int) ($cRow['c'] ?? 0);
                $pRow = $this->db->fetchOne("SELECT COALESCE(SUM(amount), 0) AS s FROM mlm_commission_ledger WHERE beneficiary_user_id IN ({$in}) AND status = 'paid'{$tidSql}", array_merge($teamIds, $tidParams));
                $stats['commission_paid'] = (float) ($pRow['s'] ?? 0);
            }
        }

        ob_start();
        extract(compact('franchise', 'franchiseId', 'team', 'stats', 'recentLeads'));
        $viewPath = __DIR__ . '/../../../views/franchise_portal/dashboard.php';
        if (file_exists($viewPath)) {
            include $viewPath;
        } else {
            echo 'Dashboard view not found.';
        }
        echo ob_get_clean();
    }

    public function team()
    {
        [$franchise, $franchiseId, $teamIds, $tidParams, $tidSql] = $this->resolveScope();
        $members = [];
        if ($franchiseId !== null) {
            $members = $this->db->fetchAll(
                "SELECT id, name, email, phone, role, status FROM users WHERE franchise_id = ?{$tidSql} ORDER BY name ASC LIMIT 200",
                array_merge([$franchiseId], $tidParams)
            ) ?: [];
        }
        $this->renderFranchisePage('team', compact('franchise', 'franchiseId', 'members'));
    }

    public function bookings()
    {
        [$franchise, $franchiseId, $teamIds, $tidParams, $tidSql] = $this->resolveScope();
        $rows = [];
        $assocIds = $this->associateIdsForTeam($teamIds);
        if (!empty($assocIds)) {
            $inA = implode(',', array_fill(0, count($assocIds), '?'));
            $rows = $this->db->fetchAll(
                "SELECT pb.id, pb.status, pb.created_at, p.plot_number, cu.name AS customer_name
                 FROM plot_bookings pb
                 LEFT JOIN plots p ON p.id = pb.plot_id
                 LEFT JOIN users cu ON cu.id = pb.customer_id
                 WHERE pb.associate_id IN ({$inA}){$tidSql}
                 ORDER BY pb.id DESC LIMIT 50",
                array_merge($assocIds, $tidParams)
            ) ?: [];
        }
        $this->renderFranchisePage('bookings', compact('franchise', 'franchiseId', 'rows'));
    }

    public function commissions()
    {
        [$franchise, $franchiseId, $teamIds, $tidParams, $tidSql] = $this->resolveScope();
        $rows = [];
        $paidTotal = 0.0;
        if (!empty($teamIds)) {
            $in = implode(',', array_fill(0, count($teamIds), '?'));
            $rows = $this->db->fetchAll(
                "SELECT l.id, l.amount, l.status, l.commission_type, l.created_at, u.name AS beneficiary_name
                 FROM mlm_commission_ledger l
                 LEFT JOIN users u ON u.id = l.beneficiary_user_id
                 WHERE l.beneficiary_user_id IN ({$in}){$tidSql}
                 ORDER BY l.id DESC LIMIT 50",
                array_merge($teamIds, $tidParams)
            ) ?: [];
            $pRow = $this->db->fetchOne("SELECT COALESCE(SUM(amount), 0) AS s FROM mlm_commission_ledger WHERE beneficiary_user_id IN ({$in}) AND status = 'paid'{$tidSql}", array_merge($teamIds, $tidParams));
            $paidTotal = (float) ($pRow['s'] ?? 0);
        }
        $this->renderFranchisePage('commissions', compact('franchise', 'franchiseId', 'rows', 'paidTotal'));
    }

    private function denyIfInactive(?array $franchise): void
    {
        if ($franchise && (($franchise['status'] ?? 'active') !== 'active')) {
            $_SESSION['error'] = 'Your franchise access is inactive. Please contact the admin desk.';
            $this->redirect('/admin/login');
        }
    }

    private function resolveScope(): array
    {
        @session_start();
        if (empty($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'franchise_owner') {
            $this->redirect('/admin/login');
        }
        $userId = (int) $_SESSION['user_id'];
        $tid = (int) $this->tenantId();
        $tidSql = $tid > 1 ? ' AND tenant_id = ?' : '';
        $tidParams = $tid > 1 ? [$tid] : [];
        $franchiseId = !empty($_SESSION['franchise_id']) ? (int) $_SESSION['franchise_id'] : null;
        if ($franchiseId === null) {
            $row = $this->db->fetchOne("SELECT franchise_id FROM users WHERE id = ? LIMIT 1", [$userId]);
            $franchiseId = !empty($row['franchise_id']) ? (int) $row['franchise_id'] : null;
        }
        $franchise = null;
        $teamIds = [];
        if ($franchiseId !== null) {
            $franchise = $this->db->fetchOne("SELECT * FROM franchises WHERE id = ?{$tidSql} LIMIT 1", array_merge([$franchiseId], $tidParams));
            $this->denyIfInactive($franchise);
            $teamRows = $this->db->fetchAll("SELECT id FROM users WHERE franchise_id = ?{$tidSql}", array_merge([$franchiseId], $tidParams)) ?: [];
            $teamIds = array_map(static fn ($r) => (int) $r['id'], $teamRows);
        }
        return [$franchise, $franchiseId, $teamIds, $tidParams, $tidSql];
    }

    private function associateIdsForTeam(array $teamIds): array
    {
        if (empty($teamIds)) {
            return [];
        }
        $in = implode(',', array_fill(0, count($teamIds), '?'));
        try {
            $rows = $this->db->fetchAll("SELECT id FROM associates WHERE user_id IN ({$in})", $teamIds) ?: [];
            return array_map(static fn ($r) => (int) $r['id'], $rows);
        } catch (\Throwable $e) {
            error_log('FranchisePortalController associates lookup: ' . $e->getMessage());
            return [];
        }
    }

    private function renderFranchisePage(string $view, array $vars): void
    {
        extract($vars);
        ob_start();
        $viewPath = __DIR__ . '/../../../views/franchise_portal/' . $view . '.php';
        if (file_exists($viewPath)) {
            include $viewPath;
        } else {
            echo 'View not found.';
        }
        echo ob_get_clean();
    }
}
