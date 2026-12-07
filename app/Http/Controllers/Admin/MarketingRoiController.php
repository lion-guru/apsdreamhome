<?php

namespace App\Http\Controllers\Admin;

/**
 * MarketingRoiController — marketing spend register + per-source ROI (v1).
 *
 * ROI matching rule (disclosed in the UI): a lead counts for a spend
 * source when leads.source exactly equals the entry's source_name
 * (string match). Converted leads are those with status 'closed_won'
 * or 'converted'. Deleted leads (deleted_at IS NOT NULL) are excluded.
 */
class MarketingRoiController extends AdminController
{
    public function index()
    {
        $this->requireAdmin();

        $tid = (int) $this->tenantId();
        $tidSql = $tid > 1 ? ' AND tenant_id = ?' : '';
        $tidParams = $tid > 1 ? [$tid] : [];

        $totalSpend = 0.0;
        $entryCount = 0;
        $bySource = [];
        $monthlySpend = [];

        try {
            $row = $this->db->fetchOne(
                "SELECT COALESCE(SUM(spend_amount), 0) AS total_spend, COUNT(*) AS entry_count
                 FROM marketing_spend_entries WHERE 1=1{$tidSql}",
                $tidParams
            ) ?: [];
            $totalSpend = (float) ($row['total_spend'] ?? 0);
            $entryCount = (int) ($row['entry_count'] ?? 0);
        } catch (\Throwable $e) {
            error_log('MarketingRoiController::index total: ' . $e->getMessage());
        }

        try {
            $bySource = $this->db->fetchAll(
                "SELECT source_name, COUNT(*) AS entries_count,
                        COALESCE(SUM(spend_amount), 0) AS spend_sum
                 FROM marketing_spend_entries WHERE 1=1{$tidSql}
                 GROUP BY source_name
                 ORDER BY spend_sum DESC, source_name ASC",
                $tidParams
            ) ?: [];
        } catch (\Throwable $e) {
            error_log('MarketingRoiController::index bySource: ' . $e->getMessage());
        }

        try {
            $monthlySpend = $this->db->fetchAll(
                "SELECT spend_month, COUNT(*) AS entries_count,
                        COALESCE(SUM(spend_amount), 0) AS spend_sum
                 FROM marketing_spend_entries WHERE 1=1{$tidSql}
                 GROUP BY spend_month
                 ORDER BY spend_month ASC",
                $tidParams
            ) ?: [];
        } catch (\Throwable $e) {
            error_log('MarketingRoiController::index monthly: ' . $e->getMessage());
        }

        $roiRows = [];
        foreach ($bySource as $r) {
            $source = (string) ($r['source_name'] ?? '');
            if ($source === '') {
                continue;
            }
            $spend = (float) ($r['spend_sum'] ?? 0);

            $leadsCount = 0;
            $convertedCount = 0;
            try {
                $leadsCount = (int) ($this->db->fetchOne(
                    "SELECT COUNT(*) AS c FROM leads
                     WHERE source = ? AND deleted_at IS NULL{$tidSql}",
                    array_merge([$source], $tidParams)
                )['c'] ?? 0);
            } catch (\Throwable $e) {
                error_log('MarketingRoiController::index leads: ' . $e->getMessage());
            }
            try {
                $convertedCount = (int) ($this->db->fetchOne(
                    "SELECT COUNT(*) AS c FROM leads
                     WHERE source = ? AND status IN ('closed_won', 'converted') AND deleted_at IS NULL{$tidSql}",
                    array_merge([$source], $tidParams)
                )['c'] ?? 0);
            } catch (\Throwable $e) {
                error_log('MarketingRoiController::index converted: ' . $e->getMessage());
            }

            $roiRows[] = [
                'source_name' => $source,
                'entries_count' => (int) ($r['entries_count'] ?? 0),
                'spend_sum' => $spend,
                'leads_count' => $leadsCount,
                'converted_count' => $convertedCount,
                'cpl' => $leadsCount > 0 ? $spend / $leadsCount : null,
                'conversion_pct' => $leadsCount > 0 ? ($convertedCount / $leadsCount) * 100 : null,
            ];
        }

        return $this->render('admin/marketing/roi', [
            'page_title' => 'Marketing Spend & ROI',
            'total_spend' => $totalSpend,
            'entry_count' => $entryCount,
            'by_source' => $bySource,
            'monthly_spend' => $monthlySpend,
            'roi_rows' => $roiRows,
        ]);
    }

    public function store()
    {
        $this->requireAdmin();
        $this->validateCsrfOrFail();

        $sourceName = trim((string) ($_POST['source_name'] ?? ''));
        $campaignName = trim((string) ($_POST['campaign_name'] ?? ''));
        $spendMonth = trim((string) ($_POST['spend_month'] ?? ''));
        $spendAmountRaw = trim((string) ($_POST['spend_amount'] ?? ''));
        $notes = trim((string) ($_POST['notes'] ?? ''));

        if ($sourceName === '') {
            $this->setFlash('error', 'Source name is required.');
            $this->redirect('/admin/marketing/roi');
            return;
        }

        if (!preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $spendMonth)) {
            $this->setFlash('error', 'Spend month must be in YYYY-MM format.');
            $this->redirect('/admin/marketing/roi');
            return;
        }

        if (!is_numeric($spendAmountRaw) || (float) $spendAmountRaw <= 0) {
            $this->setFlash('error', 'Spend amount must be greater than 0.');
            $this->redirect('/admin/marketing/roi');
            return;
        }

        $createdBy = (int) ($_SESSION['admin_id'] ?? $_SESSION['user_id'] ?? 0);

        try {
            $this->db->insert('marketing_spend_entries', [
                'tenant_id' => (int) $this->tenantId(),
                'source_name' => mb_substr($sourceName, 0, 120),
                'campaign_name' => $campaignName !== '' ? mb_substr($campaignName, 0, 255) : null,
                'spend_month' => $spendMonth,
                'spend_amount' => round((float) $spendAmountRaw, 2),
                'notes' => $notes !== '' ? mb_substr($notes, 0, 500) : null,
                'created_by' => $createdBy > 0 ? $createdBy : null,
            ]);
        } catch (\Throwable $e) {
            error_log('MarketingRoiController::store: ' . $e->getMessage());
            $this->setFlash('error', 'Could not save the spend entry. Please try again.');
            $this->redirect('/admin/marketing/roi');
            return;
        }

        $this->setFlash('success', 'Marketing spend entry recorded.');
        $this->redirect('/admin/marketing/roi');
    }
}
