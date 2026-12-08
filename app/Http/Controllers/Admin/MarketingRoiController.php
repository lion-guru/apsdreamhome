<?php

namespace App\Http\Controllers\Admin;

/**
 * MarketingRoiController — marketing spend register + period ROI (backlog #22).
 *
 * Spend is recorded manually per month/source (marketing_spend_entries).
 * Cost-per-lead is a PERIOD correlation (that month's spend ÷ that month's
 * leads created) — explicitly NOT causal per-campaign attribution, since
 * leads carry no spend-source link. Campaign-level open/click performance
 * lives on the Campaign Optimizer page.
 */
class MarketingRoiController extends AdminController
{
    public function index()
    {
        $this->requireAdmin();
        $tid = (int) $this->tenantId();
        $scoped = $tid > 1;

        $monthly = [];
        $bySource = [];
        $recent = [];
        $totalSpend = 0.0;
        try {
            $spendFilter = $scoped ? ' AND tenant_id = ?' : '';
            $leadFilter = $scoped ? ' AND tenant_id = ?' : '';
            $monthly = $this->db->fetchAll(
                "SELECT s.spend_month,
                        COALESCE(SUM(s.spend_amount), 0) AS spend,
                        (SELECT COUNT(*) FROM leads l
                         WHERE DATE_FORMAT(l.created_at, '%Y-%m') = s.spend_month
                           AND l.deleted_at IS NULL{$leadFilter}) AS leads_created
                 FROM marketing_spend_entries s
                 WHERE 1=1{$spendFilter}
                 GROUP BY s.spend_month
                 ORDER BY s.spend_month DESC
                 LIMIT 12",
                array_merge($scoped ? [$tid] : [], $scoped ? [$tid] : [])
            ) ?: [];
            foreach ($monthly as &$row) {
                $spend = (float) ($row['spend'] ?? 0);
                $leads = (int) ($row['leads_created'] ?? 0);
                $totalSpend += $spend;
                $row['cost_per_lead'] = $leads > 0 ? round($spend / $leads, 2) : null;
            }
            unset($row);

            $bySource = $this->db->fetchAll(
                "SELECT source_name, COALESCE(SUM(spend_amount), 0) AS spend, COUNT(*) AS entries
                 FROM marketing_spend_entries
                 WHERE 1=1{$spendFilter}
                 GROUP BY source_name
                 ORDER BY spend DESC
                 LIMIT 15",
                $scoped ? [$tid] : []
            ) ?: [];

            $recent = $this->db->fetchAll(
                "SELECT id, source_name, campaign_name, spend_month, spend_amount, notes, created_at
                 FROM marketing_spend_entries
                 WHERE 1=1{$spendFilter}
                 ORDER BY id DESC
                 LIMIT 25",
                $scoped ? [$tid] : []
            ) ?: [];
        } catch (\Throwable $e) {
            error_log('MarketingRoiController::index: ' . $e->getMessage());
        }

        return $this->render('admin/marketing_roi/index', [
            'page_title' => 'Marketing ROI',
            'monthly' => $monthly,
            'by_source' => $bySource,
            'recent' => $recent,
            'total_spend' => round($totalSpend, 2),
        ]);
    }

    public function store()
    {
        $this->requireAdmin();
        $this->validateCsrfOrFail();

        $source = mb_substr(trim((string) ($_POST['source_name'] ?? '')), 0, 120);
        $campaign = mb_substr(trim((string) ($_POST['campaign_name'] ?? '')), 0, 255);
        $month = trim((string) ($_POST['spend_month'] ?? ''));
        $amountRaw = trim((string) ($_POST['spend_amount'] ?? ''));
        $amount = is_numeric($amountRaw) ? (float) $amountRaw : -1.0;
        $notes = mb_substr(trim((string) ($_POST['notes'] ?? '')), 0, 500);

        $monthOk = preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $month) === 1;
        if ($source === '' || !$monthOk || $amount < 0 || !is_finite($amount)) {
            $this->setFlash('error', 'Source, a valid YYYY-MM month and a non-negative amount are required.');
            $this->redirect('/admin/marketing-roi');
            return;
        }

        try {
            $this->db->insert('marketing_spend_entries', [
                'tenant_id' => (int) $this->tenantId(),
                'source_name' => $source,
                'campaign_name' => $campaign !== '' ? $campaign : null,
                'spend_month' => $month,
                'spend_amount' => round($amount, 2),
                'notes' => $notes !== '' ? $notes : null,
                'created_by' => (int) ($_SESSION['admin_id'] ?? $_SESSION['user_id'] ?? 0),
            ]);
            $this->setFlash('success', 'Spend entry recorded.');
        } catch (\Throwable $e) {
            error_log('MarketingRoiController::store: ' . $e->getMessage());
            $this->setFlash('error', 'Could not save the spend entry. Please retry.');
        }
        $this->redirect('/admin/marketing-roi');
    }
}
