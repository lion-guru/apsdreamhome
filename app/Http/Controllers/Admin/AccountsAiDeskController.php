<?php

namespace App\Http\Controllers\Admin;

/**
 * AccountsAiDeskController - CA/accounts assistant (advisory only).
 *
 * Surfaces accounting/compliance pending items and gives rule-based CA-style
 * checklists. No tax/legal advice, no invented rates, no money movement.
 * Human CA/accountant must review before filing/payment/return.
 */
class AccountsAiDeskController extends AdminController
{
    public function index()
    {
        $this->requireAdmin();
        $tid = (int) $this->tenantId();
        $tidSql = $tid > 1 ? ' AND tenant_id = ?' : '';
        $tidParams = $tid > 1 ? [$tid] : [];

        $stats = [
            'rental_commission_percent' => $this->getSetting('rental_commission_percent'),
            'gst_percent' => $this->getSetting('gst_percent'),
            'min_payout_amount' => $this->getSetting('min_payout_amount'),
            'ad_revenue_share_percent' => $this->getSetting('ad_revenue_share_percent'),
            'refund_policy_mode' => $this->getSetting('refund_policy_mode'),
        ];
        $stats['monetization_configured'] = $stats['rental_commission_percent'] !== null;

        $pending = [];
        $pending['emi_overdue'] = $this->countSafe("SELECT COUNT(*) FROM booking_payment_schedules WHERE status IN ('pending','overdue') AND due_date < CURDATE(){$tidSql}", $tidParams);
        $pending['emi_due_7d'] = $this->countSafe("SELECT COUNT(*) FROM booking_payment_schedules WHERE status = 'pending' AND due_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 7 DAY){$tidSql}", $tidParams);
        $pending['commission_pending'] = $this->countSafe("SELECT COUNT(*) FROM mlm_commission_ledger WHERE status = 'pending'", []); // global by schema
        $pending['payout_pending'] = $this->countSafe("SELECT COUNT(*) FROM mlm_payout_requests WHERE status IN ('pending','requested','approved'){$tidSql}", $tidParams);
        $pending['rental_due_this_month'] = $this->rentalDueCount($tid);
        $pending['rental_collected_this_month'] = $this->sumSafe("SELECT COALESCE(SUM(amount),0) FROM rental_payments WHERE (period_label LIKE ? OR paid_date LIKE ?){$tidSql}", array_merge([date('Y-m') . '%', date('Y-m') . '%'], $tidParams));
        $pending['gst_invoices_this_month'] = $this->countSafe("SELECT COUNT(*) FROM gst_invoices WHERE DATE(created_at) >= DATE_FORMAT(CURDATE(), '%Y-%m-01'){$tidSql}", $tidParams);
        $pending['expenses_pending'] = $this->countSafe("SELECT COUNT(*) FROM expenses WHERE status IN ('pending','submitted'){$tidSql}", $tidParams);

        $ownerActions = $this->ownerActions($stats, $pending);

        $suggestions = $this->suggestions($stats, $pending);

        return $this->render('admin/accounts/ai_desk', [
            'page_title' => 'Accounts / CA AI Desk (Advisory)',
            'stats' => $stats,
            'pending' => $pending,
            'owner_actions' => $ownerActions,
            'suggestions' => $suggestions,
        ]);
    }

    private function suggestions(array $stats, array $pending): array
    {
        $s = [];
        $s[] = ['priority' => 'high', 'title' => 'Human CA/accountant review boundary', 'body' => 'This desk is advisory only. CA/accountant must verify GST/TDS applicability, rates, ledgers, invoices, and filings before any payment, return, or legal submission. Do not guess tax rates.'];
        if ($stats['gst_percent'] === null) {
            $s[] = ['priority' => 'high', 'title' => 'GST not configured', 'body' => 'GST rate/applicability is not configured. Confirm GST registration, place of supply, and rate with CA before issuing tax invoices or collecting GST. Keep GST field blank until confirmed.'];
        }
        if ($stats['rental_commission_percent'] === null) {
            $s[] = ['priority' => 'medium', 'title' => 'Monetization not configured', 'body' => 'Rental commission is not configured. Keep payouts/commission reports marked "Not configured" until owner confirms numbers in Monetization Policy.'];
        }
        if ((int) $pending['emi_overdue'] > 0) {
            $s[] = ['priority' => 'critical', 'title' => 'Overdue EMI/dues', 'body' => 'Review overdue payment schedules. Reconcile receipts before reminder/escalation. Do not mark paid without payment proof/reference.'];
        }
        if ((int) $pending['commission_pending'] > 0) {
            $s[] = ['priority' => 'medium', 'title' => 'Pending commissions', 'body' => 'Review pending commission ledger entries. Verify booking eligibility, clawback/refund status, and TDS before payout.'];
        }
        if ((int) $pending['payout_pending'] > 0) {
            $s[] = ['priority' => 'medium', 'title' => 'Pending payouts', 'body' => 'Payouts need manual admin approval. Verify bank details, KYC, outstanding dues, and minimum payout threshold before release.'];
        }
        if ((int) $pending['rental_due_this_month'] > 0) {
            $s[] = ['priority' => 'medium', 'title' => 'Rent due this month', 'body' => 'Approved listings are missing rent record for current month. Record only after actual receipt confirmation; do not auto-assume paid.'];
        }
        if ((int) $pending['expenses_pending'] > 0) {
            $s[] = ['priority' => 'low', 'title' => 'Expenses pending review', 'body' => 'Review submitted expenses with bill/proof and GST input eligibility before approval.'];
        }
        $s[] = ['priority' => 'medium', 'title' => 'Month-close checklist', 'body' => 'Month close: reconcile cashbook/bank/UPI, verify rent receipts, confirm commission ledger, review refunds/chargebacks, lock GST invoice summary, and get CA sign-off before filing.'];
        return $s;
    }

    private function ownerActions(array $stats, array $pending): array
    {
        $actions = [];
        if ($stats['gst_percent'] === null) $actions[] = ['item' => 'GST rate/applicability', 'status' => 'Pending CA confirmation', 'where' => '/admin/monetization'];
        if ($stats['rental_commission_percent'] === null) $actions[] = ['item' => 'Rental commission %', 'status' => 'Not configured', 'where' => '/admin/monetization'];
        $actions[] = ['item' => 'Real RERA/NOC/GDA numbers/docs', 'status' => 'Pending legal desk', 'where' => '/admin/legal/ai-desk'];
        $actions[] = ['item' => 'Play Console SHA-256 assetlinks', 'status' => 'Pending owner action', 'where' => '/admin/settings'];
        $actions[] = ['item' => 'SMTP/Twilio credentials', 'status' => 'Pending owner secrets', 'where' => '/admin/service-configs'];
        return $actions;
    }

    private function rentalDueCount(int $tid): int
    {
        try {
            $pdo = $this->db->getConnection();
            if ($pdo instanceof \PDO) {
                return count((new \App\Services\CRM\RentDueReminderService($pdo, $this->db))->dueListings($tid, date('Y-m')));
            }
        } catch (\Throwable $e) {
            return 0;
        }
        return 0;
    }

    private function getSetting(string $key): ?string
    {
        try {
            $row = $this->db->fetch("SELECT `value` FROM settings WHERE `key` = ? LIMIT 1", [$key]);
            $v = trim((string) ($row['value'] ?? ''));
            return $v === '' ? null : $v;
        } catch (\Throwable $e) {
            return null;
        }
    }

    private function countSafe(string $sql, array $params): int
    {
        try {
            $row = $this->db->fetch($sql, $params);
            if (is_array($row)) {
                $v = array_values($row)[0] ?? 0;
                return (int) $v;
            }
            return 0;
        } catch (\Throwable $e) {
            return 0;
        }
    }

    private function sumSafe(string $sql, array $params): float
    {
        try {
            $row = $this->db->fetch($sql, $params);
            if (is_array($row)) {
                return (float) (array_values($row)[0] ?? 0);
            }
            return 0.0;
        } catch (\Throwable $e) {
            return 0.0;
        }
    }
}
