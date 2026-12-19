<?php

namespace App\Http\Controllers\Admin;

/**
 * AnalyticsV2Controller — role-wise widget grid (backlog #20).
 *
 * Every widget is a live count/sum over existing operational tables
 * (same sources as the executive brief). Widget sets are role-filtered:
 * leadership/manager roles see Sales + Finance; finance-family roles see
 * Finance; sales-family roles see Sales; everyone sees Overview.
 * Counts are operational snapshots, not audited financials.
 */
class AnalyticsV2Controller extends AdminController
{
    public function index()
    {
        $this->requireAdmin();
        $role = strtolower((string) ($_SESSION['role'] ?? ''));
        $isFinance = (bool) preg_match('/finance|accountant|chartered|ca\b/', $role);
        $isSales = (bool) preg_match('/sales|associate|agent|telecaller|marketing/', $role);
        $isLeadership = (bool) preg_match('/super_admin|^admin$|ceo|cfo|cto|coo|cmo|chro|manager|director|head/', $role);

        $showSales = $isLeadership || $isSales || !$isFinance;
        $showFinance = $isLeadership || $isFinance;

        $count = function (string $sql, array $params = []): string {
            try {
                $row = $this->db->fetchOne($sql, $params);
                return (string) ($row['c'] ?? 'n/a');
            } catch (\Throwable $e) {
                error_log('AnalyticsV2 count failed: ' . $e->getMessage());
                return 'n/a';
            }
        };

        $today = date('Y-m-d');
        $overview = [
            ['label' => 'Plots available', 'value' => $count("SELECT COUNT(*) c FROM plots WHERE status = 'available' AND deleted_at IS NULL"), 'link' => '/admin/plots'],
            ['label' => 'Colonies with RERA number recorded', 'value' => $count("SELECT COUNT(*) c FROM colonies WHERE rera_number IS NOT NULL AND rera_number <> '' AND deleted_at IS NULL") . ' / ' . $count("SELECT COUNT(*) c FROM colonies WHERE deleted_at IS NULL"), 'link' => '/admin/colonies'],
            ['label' => 'Open support tickets', 'value' => $count("SELECT COUNT(*) c FROM support_tickets WHERE status IN ('open','in_progress','waiting_customer')"), 'link' => '/admin/support/tickets'],
        ];

        $sales = [];
        if ($showSales) {
            $sales = [
                ['label' => 'Leads created today', 'value' => $count("SELECT COUNT(*) c FROM leads WHERE DATE(created_at) = ?", [$today]), 'link' => '/admin/leads'],
                ['label' => 'Leads created last 7 days', 'value' => $count("SELECT COUNT(*) c FROM leads WHERE created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY) AND deleted_at IS NULL"), 'link' => '/admin/leads'],
                ['label' => 'Open leads', 'value' => $count("SELECT COUNT(*) c FROM leads WHERE status NOT IN ('closed_won','closed_lost','converted') AND deleted_at IS NULL"), 'link' => '/admin/leads'],
                ['label' => 'Followups due (pending, up to today)', 'value' => $count("SELECT COUNT(*) c FROM followups WHERE status = 'pending' AND followup_date <= CURDATE()"), 'link' => '/admin/leads'],
                ['label' => 'Site visits today', 'value' => $count("SELECT COUNT(*) c FROM site_visits WHERE visit_date = ? AND status IN ('scheduled','confirmed')", [$today]), 'link' => '/admin/site-visits'],
                ['label' => 'High/critical churn-risk leads', 'value' => $count("SELECT COUNT(*) c FROM lead_churn_predictions WHERE risk_level IN ('high','critical')"), 'link' => '/admin/ai-morning-brief'],
            ];
        }

        $finance = [];
        if ($showFinance) {
            $finance = [
                ['label' => 'Collections today (₹)', 'value' => $count("SELECT COALESCE(SUM(amount),0) c FROM payments WHERE DATE(created_at) = ?", [$today]), 'link' => '/admin/payments'],
                ['label' => 'Disbursements awaiting action', 'value' => $count("SELECT COUNT(*) c FROM disbursement_requests WHERE status IN ('submitted','pending_checker1','pending_checker2')"), 'link' => '/admin/disbursement/queue'],
                ['label' => 'EMI overdue', 'value' => $count("SELECT COUNT(*) c FROM booking_payment_schedules WHERE status = 'overdue' AND deleted_at IS NULL"), 'link' => '/admin/finance/emi-risk'],
                ['label' => 'Refund requests pending', 'value' => $count("SELECT COUNT(*) c FROM booking_refunds WHERE status = 'pending'"), 'link' => '/admin/sales/refunds'],
            ];
        }

        return $this->render('admin/analytics_v2/index', [
            'page_title' => 'Analytics',
            'role' => $_SESSION['role'] ?? 'admin',
            'show_sales' => $showSales,
            'show_finance' => $showFinance,
            'overview' => $overview,
            'sales' => $sales,
            'finance' => $finance,
        ]);
    }
}
