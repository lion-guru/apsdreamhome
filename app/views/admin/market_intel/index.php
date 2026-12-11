<?php
$entries = $entries ?? [];
$entryCount = (int) ($entry_count ?? 0);
$competitorCount = (int) ($competitor_count ?? 0);
$avgCompetitorPrice = (float) ($avg_competitor_price_per_sqft ?? 0);
$ourAvgPrice = (float) ($our_avg_price_per_sqft ?? 0);
$ourPricedPlotsCount = (int) ($our_priced_plots_count ?? 0);
$csrf = htmlspecialchars((string) ($_SESSION['csrf_token'] ?? ''), ENT_QUOTES, 'UTF-8');
$base = defined('BASE_URL') ? rtrim(BASE_URL, '/') : '';
$esc = static fn ($value): string => htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
$money = static fn ($value): string => $value !== null && (float) $value > 0
    ? '₹' . number_format((float) $value, 2)
    : '—';
?>
<div class="container-fluid py-4">
    <div class="mb-4">
        <h4 class="mb-1"><i class="fas fa-chart-line me-2 text-primary"></i>Market Intelligence</h4>
        <p class="text-muted mb-0">Competitor launches register — manual entries by the sales desk.</p>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-md-4">
            <div class="card border-0 shadow-sm h-100"><div class="card-body">
                <div class="text-muted small text-uppercase">Entries</div>
                <div class="fs-4 fw-semibold"><?= (int) $entryCount ?></div>
            </div></div>
        </div>
        <div class="col-md-4">
            <div class="card border-0 shadow-sm h-100"><div class="card-body">
                <div class="text-muted small text-uppercase">Competitors tracked</div>
                <div class="fs-4 fw-semibold"><?= (int) $competitorCount ?></div>
            </div></div>
        </div>
        <div class="col-md-4">
            <div class="card border-0 shadow-sm h-100"><div class="card-body">
                <div class="text-muted small text-uppercase">Avg competitor price</div>
                <div class="fs-4 fw-semibold"><?= $esc($money($avgCompetitorPrice)) ?>/sqft</div>
            </div></div>
        </div>
    </div>

    <div class="card border-0 shadow-sm mb-4"><div class="card-body d-flex flex-wrap align-items-center gap-3">
        <div>
            <span class="text-muted small text-uppercase d-block">Our listed average</span>
            <span class="fs-5 fw-semibold"><?= $esc($money($ourAvgPrice)) ?>/sqft</span>
        </div>
        <span class="text-muted small">
            Based on <?= (int) $ourPricedPlotsCount ?> priced plots (final price where set, else list price).
        </span>
        <?php if ($ourAvgPrice > 0 && $avgCompetitorPrice > 0): ?>
            <?php $difference = $ourAvgPrice - $avgCompetitorPrice; ?>
            <span class="badge bg-<?= $difference >= 0 ? 'warning text-dark' : 'success' ?>">
                <?= $difference >= 0 ? '+' : '−' ?>₹<?= number_format(abs($difference), 2) ?>/sqft vs competitor avg
            </span>
        <?php endif; ?>
    </div></div>

    <div class="card border-0 shadow-sm mb-4"><div class="card-body">
        <h6 class="mb-3">Add competitor entry</h6>
        <form method="POST" action="<?= $esc($base) ?>/admin/market-intel/store">
            <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
            <div class="row g-2">
                <div class="col-md-3">
                    <label class="form-label" for="competitor_name">Competitor</label>
                    <input id="competitor_name" type="text" name="competitor_name" class="form-control" maxlength="120" required>
                </div>
                <div class="col-md-3">
                    <label class="form-label" for="area_name">Area</label>
                    <input id="area_name" type="text" name="area_name" class="form-control" maxlength="120" required>
                </div>
                <div class="col-md-2">
                    <label class="form-label" for="price_per_sqft">Price ₹/sqft</label>
                    <input id="price_per_sqft" type="number" name="price_per_sqft" class="form-control" min="0.01" step="0.01" required>
                </div>
                <div class="col-md-2">
                    <label class="form-label" for="launched_date">Launched date</label>
                    <input id="launched_date" type="date" name="launched_date" class="form-control">
                </div>
                <div class="col-md-1">
                    <label class="form-label" for="total_units">Total units</label>
                    <input id="total_units" type="number" name="total_units" class="form-control" min="0" step="1">
                </div>
                <div class="col-md-1">
                    <label class="form-label" for="sold_units">Sold units</label>
                    <input id="sold_units" type="number" name="sold_units" class="form-control" min="0" step="1">
                </div>
                <div class="col-md-10">
                    <label class="form-label" for="notes">Notes</label>
                    <input id="notes" type="text" name="notes" class="form-control" maxlength="1000">
                </div>
                <div class="col-md-2 d-flex align-items-end">
                    <button class="btn btn-primary btn-sm w-100" type="submit">Save entry</button>
                </div>
            </div>
        </form>
    </div></div>

    <div class="card border-0 shadow-sm"><div class="table-responsive">
        <table class="table table-hover align-middle mb-0 aps-mcards">
            <thead><tr>
                <th scope="col">Competitor</th>
                <th scope="col">Area</th>
                <th scope="col">Price ₹/sqft</th>
                <th scope="col">Launched</th>
                <th scope="col">Total units</th>
                <th scope="col">Sold units</th>
                <th scope="col">Absorption</th>
                <th scope="col">Notes</th>
                <th scope="col">Recorded</th>
            </tr></thead>
            <tbody>
            <?php if (empty($entries)): ?>
                <tr><td colspan="9" class="text-center text-muted py-4">No market intelligence entries recorded yet.</td></tr>
            <?php endif; ?>
            <?php foreach ($entries as $entry): ?>
                <?php
                $totalUnits = $entry['total_units'] ?? null;
                $soldUnits = $entry['sold_units'] ?? null;
                $absorption = '—';
                if ($totalUnits !== null && $soldUnits !== null && (int) $totalUnits > 0) {
                    $absorption = number_format(((int) $soldUnits / (int) $totalUnits) * 100, 1) . '%';
                }
                ?>
                <tr>
                    <td class="fw-semibold" data-label="Competitor"><?= $esc($entry['competitor_name'] ?? '') ?></td>
                    <td data-label="Area"><?= $esc($entry['area_name'] ?? '') ?></td>
                    <td data-label="Price ₹/sqft"><?= $esc($money($entry['price_per_sqft'] ?? null)) ?></td>
                    <td data-label="Launched"><?= $esc($entry['launched_date'] ?? '—') ?></td>
                    <td data-label="Total units"><?= $totalUnits !== null ? (int) $totalUnits : '—' ?></td>
                    <td data-label="Sold units"><?= $soldUnits !== null ? (int) $soldUnits : '—' ?></td>
                    <td data-label="Absorption"><?= $esc($absorption) ?></td>
                    <td data-label="Notes"><small><?= $esc($entry['notes'] ?? '—') ?></small></td>
                    <td data-label="Recorded"><small><?= $esc($entry['created_at'] ?? '—') ?></small></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div></div>
</div>
