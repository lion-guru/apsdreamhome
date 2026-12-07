<?php

namespace App\Http\Controllers\Admin;

use App\Services\AI\DemandForecastService;

/**
 * PricingPreviewController — read-only dynamic-pricing preview (backlog #15).
 *
 * Derives an illustrative suggestion band from the existing demand forecast
 * (inventory runway + price-history trend). There is deliberately NO apply
 * action: prices are never changed from this page. Any real price change
 * requires the owner's pricing policy + manual edit through the normal
 * plot-management flows.
 */
class PricingPreviewController extends AdminController
{
    public function index()
    {
        $this->requireAdmin();
        $tid = (int) $this->tenantId();
        $colonyId = (int) ($_GET['colony_id'] ?? 0);

        $colonies = [];
        try {
            $colonies = $this->db->fetchAll(
                "SELECT id, name FROM colonies WHERE is_active = 1 AND deleted_at IS NULL" . ($tid > 1 ? " AND tenant_id = ?" : "") . " ORDER BY name LIMIT 100",
                $tid > 1 ? [$tid] : []
            ) ?: [];
        } catch (\Throwable $e) {
            error_log('PricingPreviewController::colonies: ' . $e->getMessage());
        }

        $forecast = null;
        $suggestion = null;
        $avgListedPps = null;
        if ($colonyId > 0) {
            try {
                $forecast = (new DemandForecastService($this->db))->forecastColony($colonyId);
            } catch (\Throwable $e) {
                error_log('PricingPreviewController::forecast: ' . $e->getMessage());
            }
            if ($forecast) {
                $avgRow = $this->db->fetchOne(
                    "SELECT AVG(COALESCE(NULLIF(final_price_per_sqft, 0), price_per_sqft)) AS avg_pps
                     FROM plots
                     WHERE colony_id = ? AND status = 'available' AND deleted_at IS NULL" . ($tid > 1 ? " AND tenant_id = ?" : ""),
                    $tid > 1 ? [$colonyId, $tid] : [$colonyId]
                );
                $avgListedPps = isset($avgRow['avg_pps']) && is_numeric($avgRow['avg_pps']) ? (float) $avgRow['avg_pps'] : null;
                $suggestion = $this->suggest($forecast, $avgListedPps);
            }
        }

        return $this->render('admin/pricing_preview/index', [
            'page_title' => 'Pricing Preview (Read-Only)',
            'colonies' => $colonies,
            'colony_id' => $colonyId,
            'forecast' => $forecast,
            'suggestion' => $suggestion,
            'avg_listed_pps' => $avgListedPps,
        ]);
    }

    /**
     * Suggestion derivation — transparent rule over forecast signals only.
     * Returns label + pct range + illustrative price band on $avgListedPps.
     *
     * @return array{label:string,low_pct:float,high_pct:float,illustrative_low:?float,illustrative_high:?float,reason:string}
     */
    private function suggest(array $forecast, ?float $avgListedPps): array
    {
        $direction = (string) ($forecast['price_trend']['direction'] ?? 'insufficient_data');
        $runwayDays = $forecast['runway']['runway_days'] ?? null;
        $limited = (bool) ($forecast['demand']['limited_data'] ?? false);

        $band = static function (float $low, float $high) use ($avgListedPps): array {
            return [
                'low_pct' => $low,
                'high_pct' => $high,
                'illustrative_low' => $avgListedPps !== null ? round($avgListedPps * (1 + $low / 100), 2) : null,
                'illustrative_high' => $avgListedPps !== null ? round($avgListedPps * (1 + $high / 100), 2) : null,
            ];
        };

        if ($limited || $direction === 'insufficient_data') {
            return array_merge($band(0.0, 0.0), [
                'label' => 'No suggestion — insufficient data',
                'reason' => 'Thin lead history and/or fewer than 3 price-history points for this colony. Collect more signal before even previewing a change.',
            ]);
        }
        if ($runwayDays !== null && $runwayDays < 90) {
            return array_merge($band(2.0, 5.0), [
                'label' => 'Consider +2% to +5% on available plots',
                'reason' => 'Inventory runway under 90 days at the projected sell rate (' . (int) $runwayDays . ' days) — scarcity supports testing a higher band.',
            ]);
        }
        if ($runwayDays !== null && $runwayDays > 365 && $direction !== 'up') {
            return array_merge($band(-5.0, -2.0), [
                'label' => 'Consider −2% to −5% on available plots',
                'reason' => 'Runway above 365 days with a flat/down price trend (' . (int) $runwayDays . ' days) — inventory is moving slowly at current prices.',
            ]);
        }
        if ($direction === 'down') {
            return array_merge($band(-3.0, -1.0), [
                'label' => 'Consider −1% to −3% on available plots',
                'reason' => 'Price-history trend is down (' . (string) ($forecast['price_trend']['slope_per_year_pct'] ?? '?') . '%/year over ' . (int) ($forecast['price_trend']['n'] ?? 0) . ' points).',
            ]);
        }
        return array_merge($band(0.0, 0.0), [
            'label' => 'Hold — no change suggested by current signals',
            'reason' => 'Runway and price trend do not currently justify a band change.',
        ]);
    }
}
