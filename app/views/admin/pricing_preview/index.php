<?php
$colonies = $colonies ?? [];
$forecast = $forecast ?? null;
$suggestion = $suggestion ?? null;
$avgListedPps = $avg_listed_pps ?? null;
$esc = static fn ($value): string => htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
?>
<div class="container-fluid py-4">
    <div class="mb-4">
        <h4 class="mb-1"><i class="fas fa-tags me-2 text-primary"></i>Pricing Preview</h4>
        <p class="text-muted mb-0">Read-only suggestion preview from demand-forecast signals (inventory runway + price-history trend). <strong>There is no apply button by design</strong> — prices are never changed from this page automatically. Any real change needs the owner's pricing policy and a manual edit through plot management.</p>
    </div>

    <div class="alert alert-warning">
        <i class="fas fa-exclamation-triangle me-1"></i>
        Preview only. Suggestion bands are a transparent rule over runway/trend (shown below), applied arithmetically to today's average listed ₹/sqft for illustration — there is no elasticity model behind them, and demand allocation is tenant-level engagement share, not measured per-colony demand.
    </div>

    <div class="card border-0 shadow-sm mb-4"><div class="card-body">
        <form method="GET" action="<?= $esc($base ?? BASE_URL) ?>/admin/pricing-preview" class="row g-2 align-items-end">
            <div class="col-md-5">
                <label class="form-label" for="pp_colony">Colony</label>
                <select id="pp_colony" name="colony_id" class="form-select" required>
                    <option value="">Select colony</option>
                    <?php foreach ($colonies as $c): ?>
                        <option value="<?= (int) $c['id'] ?>" <?= (int) ($colony_id ?? 0) === (int) $c['id'] ? 'selected' : '' ?>><?= $esc($c['name'] ?? '') ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-3"><button type="submit" class="btn btn-primary w-100">Preview suggestion</button></div>
        </form>
    </div></div>

    <?php if ($forecast && $suggestion): ?>
    <div class="row g-3 mb-4">
        <div class="col-md-3"><div class="card h-100"><div class="card-body">
            <div class="text-muted small">Available / total plots</div>
            <div class="h5"><?= (int) ($forecast['inventory']['available'] ?? 0) ?> / <?= (int) ($forecast['inventory']['total_plots'] ?? 0) ?></div>
            <div class="small text-muted">Engaged <?= (int) ($forecast['inventory']['engaged'] ?? 0) ?> (<?= $esc($forecast['inventory']['engaged_pct'] ?? 0) ?>%) · allocation <?= $esc($forecast['demand']['allocation'] ?? '—') ?></div>
        </div></div></div>
        <div class="col-md-3"><div class="card h-100"><div class="card-body">
            <div class="text-muted small">Inventory runway</div>
            <div class="h5"><?= $forecast['runway']['runway_days'] !== null ? (int) $forecast['runway']['runway_days'] . ' days' : 'n/a' ?></div>
            <div class="small text-muted"><?= $esc($forecast['runway']['runway_label'] ?? '') ?></div>
        </div></div></div>
        <div class="col-md-3"><div class="card h-100"><div class="card-body">
            <div class="text-muted small">Price trend (history)</div>
            <div class="h5"><?= $esc(ucfirst((string) ($forecast['price_trend']['direction'] ?? 'n/a'))) ?><?= isset($forecast['price_trend']['slope_per_year_pct']) && $forecast['price_trend']['slope_per_year_pct'] !== null ? ' (' . $esc($forecast['price_trend']['slope_per_year_pct']) . '%/yr)' : '' ?></div>
            <div class="small text-muted"><?= (int) ($forecast['price_trend']['n'] ?? 0) ?> price points · latest ₹<?= $esc($forecast['price_trend']['latest_pps'] ?? 'n/a') ?>/sqft</div>
        </div></div></div>
        <div class="col-md-3"><div class="card h-100"><div class="card-body">
            <div class="text-muted small">Forecast confidence</div>
            <div class="h5"><?= $esc($forecast['confidence'] ?? '—') ?></div>
            <div class="small text-muted"><?= !empty($forecast['demand']['limited_data']) ? 'Limited data' : 'Standard data' ?> · next 30d ≈ <?= (int) ($forecast['forecast']['next_30d_leads'] ?? 0) ?> leads</div>
        </div></div></div>
    </div>

    <div class="card border-0 shadow-sm"><div class="card-body">
        <h5 class="mb-2"><?= $esc($suggestion['label'] ?? '') ?></h5>
        <p class="mb-2"><?= $esc($suggestion['reason'] ?? '') ?></p>
        <?php if ($avgListedPps !== null): ?>
            <p class="mb-1">Today's average listed price (available plots): <strong>₹<?= number_format((float) $avgListedPps, 2) ?>/sqft</strong></p>
            <p class="mb-2">Illustrative band on that average: <strong>₹<?= number_format((float) ($suggestion['illustrative_low'] ?? 0), 2) ?> – ₹<?= number_format((float) ($suggestion['illustrative_high'] ?? 0), 2) ?>/sqft</strong> <span class="text-muted small">(arithmetic only, not a recommended price)</span></p>
        <?php else: ?>
            <p class="text-muted mb-2">No available plots with a listed price — illustrative band unavailable.</p>
        <?php endif; ?>
        <?php if (!empty($forecast['notes'])): ?>
            <ul class="small text-muted mb-0">
                <?php foreach ($forecast['notes'] as $note): ?>
                    <li><?= $esc($note) ?></li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
        <p class="small text-muted mt-3 mb-0">To change a price, edit the plot through plot management after owner policy approval. This page writes nothing.</p>
    </div></div>
    <?php elseif ($forecast): ?>
        <div class="alert alert-info">Forecast unavailable for the selected colony.</div>
    <?php endif; ?>
</div>
