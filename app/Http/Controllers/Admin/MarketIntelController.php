<?php

namespace App\Http\Controllers\Admin;

/**
 * MarketIntelController — competitor market-intelligence register (admin).
 *
 * Manual register of competitor launches (name, area, price/sqft, units,
 * absorption) with a comparison against our own listed average price
 * from plots. Rows are entered by hand by the sales desk; nothing is
 * scraped or inferred.
 */
class MarketIntelController extends AdminController
{
    public function index()
    {
        $this->requireAdmin();

        $tid = (int) $this->tenantId();
        $tidSql = $tid > 1 ? ' AND tenant_id = ?' : '';
        $tidParams = $tid > 1 ? [$tid] : [];

        $entryCount = 0;
        $competitorCount = 0;
        $avgCompetitorPrice = 0.0;
        try {
            $summary = $this->db->fetchOne(
                "SELECT COUNT(*) AS entry_count,
                        COUNT(DISTINCT competitor_name) AS competitor_count,
                        AVG(price_per_sqft) AS avg_price_per_sqft
                 FROM market_intel_entries
                 WHERE 1 = 1{$tidSql}",
                $tidParams
            );
            if (is_array($summary)) {
                $entryCount = (int) ($summary['entry_count'] ?? 0);
                $competitorCount = (int) ($summary['competitor_count'] ?? 0);
                $avgCompetitorPrice = is_numeric($summary['avg_price_per_sqft'] ?? null)
                    ? (float) $summary['avg_price_per_sqft']
                    : 0.0;
            }
        } catch (\Throwable $e) {
            error_log('MarketIntelController::index summary: ' . $e->getMessage());
        }

        $ourAvgPrice = 0.0;
        $ourPricedPlotsCount = 0;
        try {
            $ourSummary = $this->db->fetchOne(
                "SELECT AVG(COALESCE(NULLIF(final_price_per_sqft, 0), price_per_sqft)) AS avg_price_per_sqft,
                        COUNT(*) AS plots_count
                 FROM plots
                 WHERE deleted_at IS NULL
                   AND COALESCE(NULLIF(final_price_per_sqft, 0), price_per_sqft) > 0{$tidSql}",
                $tidParams
            );
            if (is_array($ourSummary)) {
                $ourAvgPrice = is_numeric($ourSummary['avg_price_per_sqft'] ?? null)
                    ? (float) $ourSummary['avg_price_per_sqft']
                    : 0.0;
                $ourPricedPlotsCount = (int) ($ourSummary['plots_count'] ?? 0);
            }
        } catch (\Throwable $e) {
            error_log('MarketIntelController::index our-average: ' . $e->getMessage());
        }

        $entries = [];
        try {
            $rows = $this->db->fetchAll(
                "SELECT id, competitor_name, area_name, price_per_sqft, launched_date,
                        total_units, sold_units, notes, created_by, created_at
                 FROM market_intel_entries
                 WHERE 1 = 1{$tidSql}
                 ORDER BY created_at DESC, id DESC
                 LIMIT 100",
                $tidParams
            );
            $entries = is_array($rows) ? $rows : [];
        } catch (\Throwable $e) {
            error_log('MarketIntelController::index entries: ' . $e->getMessage());
        }

        return $this->render('admin/market_intel/index', [
            'page_title' => 'Market Intelligence',
            'entries' => $entries,
            'entry_count' => $entryCount,
            'competitor_count' => $competitorCount,
            'avg_competitor_price_per_sqft' => $avgCompetitorPrice,
            'our_avg_price_per_sqft' => $ourAvgPrice,
            'our_priced_plots_count' => $ourPricedPlotsCount,
        ]);
    }

    public function store()
    {
        $this->requireAdmin();
        $this->validateCsrfOrFail();

        $competitorName = trim((string) ($_POST['competitor_name'] ?? ''));
        $areaName = trim((string) ($_POST['area_name'] ?? ''));
        $priceRaw = trim((string) ($_POST['price_per_sqft'] ?? ''));
        $launchedDate = trim((string) ($_POST['launched_date'] ?? ''));
        $totalUnitsRaw = trim((string) ($_POST['total_units'] ?? ''));
        $soldUnitsRaw = trim((string) ($_POST['sold_units'] ?? ''));
        $notes = trim((string) ($_POST['notes'] ?? ''));

        if ($competitorName === '' || $areaName === '') {
            $this->setFlash('error', 'Competitor and area are required.');
            $this->redirect('/admin/market-intel');
            return;
        }

        if (!is_numeric($priceRaw) || (float) $priceRaw <= 0) {
            $this->setFlash('error', 'Price per sq ft must be greater than 0.');
            $this->redirect('/admin/market-intel');
            return;
        }
        $pricePerSqft = (float) $priceRaw;

        if ($launchedDate !== '') {
            $parsedDate = \DateTimeImmutable::createFromFormat('Y-m-d', $launchedDate);
            if ($parsedDate === false || $parsedDate->format('Y-m-d') !== $launchedDate) {
                $this->setFlash('error', 'Launch date must be a valid date (YYYY-MM-DD).');
                $this->redirect('/admin/market-intel');
                return;
            }
        }

        $totalUnits = null;
        if ($totalUnitsRaw !== '') {
            if (!preg_match('/^\d+$/', $totalUnitsRaw)) {
                $this->setFlash('error', 'Total units must be 0 or more.');
                $this->redirect('/admin/market-intel');
                return;
            }
            $totalUnits = (int) $totalUnitsRaw;
        }

        $soldUnits = null;
        if ($soldUnitsRaw !== '') {
            if (!preg_match('/^\d+$/', $soldUnitsRaw)) {
                $this->setFlash('error', 'Sold units must be 0 or more.');
                $this->redirect('/admin/market-intel');
                return;
            }
            $soldUnits = (int) $soldUnitsRaw;
        }

        $createdBy = $this->getUserId();

        try {
            $this->db->insert('market_intel_entries', [
                'tenant_id' => (int) $this->tenantId(),
                'competitor_name' => mb_substr($competitorName, 0, 120),
                'area_name' => mb_substr($areaName, 0, 120),
                'price_per_sqft' => round($pricePerSqft, 2),
                'launched_date' => $launchedDate !== '' ? $launchedDate : null,
                'total_units' => $totalUnits,
                'sold_units' => $soldUnits,
                'notes' => $notes !== '' ? $notes : null,
                'created_by' => $createdBy > 0 ? $createdBy : null,
            ]);
        } catch (\Throwable $e) {
            error_log('MarketIntelController::store: ' . $e->getMessage());
            $this->setFlash('error', 'Failed to save market intelligence entry.');
            $this->redirect('/admin/market-intel');
            return;
        }

        $this->setFlash('success', 'Market intelligence entry saved.');
        $this->redirect('/admin/market-intel');
    }
}
