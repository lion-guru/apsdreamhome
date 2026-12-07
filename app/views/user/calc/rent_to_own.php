<?php
$result = $result ?? null;
$num = static fn ($key) => isset($_GET[$key]) ? (float) $_GET[$key] : '';
?>
<div class="container-fluid px-4 py-4">
    <h4 class="mb-1">Rent-to-Own Simulator</h4>
    <p class="text-muted">Arithmetic simulator over your own assumptions: how rent paid (or a chosen credit share of it) plus savings compares with a future purchase price. This does <strong>not</strong> create or offer any rent-to-own agreement — such contracts need legal drafting and review before they could ever be offered.</p>

    <div class="alert alert-warning">
        Every input below is your assumption, including appreciation and the rent-credit share. Real agreements decide who owns the property during the term, who bears repairs/taxes, and what happens on default — none of that is modelled here. Treat outputs as rough planning arithmetic only.
    </div>

    <div class="card border-0 shadow-sm mb-4"><div class="card-body">
        <form method="GET" action="<?= BASE_URL ?>/user/rent-to-own" class="row g-2 align-items-end">
            <div class="col-md-3">
                <label class="form-label" for="rto_price">Property price today (₹) *</label>
                <input id="rto_price" type="number" name="price" class="form-control" min="1" step="0.01" placeholder="e.g. 4500000" value="<?= $num('price') ?>" required>
            </div>
            <div class="col-md-3">
                <label class="form-label" for="rto_rent">Monthly rent you can pay (₹) *</label>
                <input id="rto_rent" type="number" name="monthly_rent" class="form-control" min="1" step="0.01" placeholder="e.g. 18000" value="<?= $num('monthly_rent') ?>" required>
            </div>
            <div class="col-md-2">
                <label class="form-label" for="rto_months">Duration (months) *</label>
                <input id="rto_months" type="number" name="months" class="form-control" min="1" max="360" step="1" placeholder="60" value="<?= $num('months') ?>" required>
            </div>
            <div class="col-md-2">
                <label class="form-label" for="rto_credit">Rent credited toward purchase (%)</label>
                <input id="rto_credit" type="number" name="credit_pct" class="form-control" min="0" max="100" step="0.5" value="<?= $num('credit_pct') !== '' ? $num('credit_pct') : '30' ?>">
            </div>
            <div class="col-md-2">
                <label class="form-label" for="rto_app">Assumed appreciation (%/yr)</label>
                <input id="rto_app" type="number" name="appreciation_pct" class="form-control" min="-20" max="50" step="0.5" value="<?= $num('appreciation_pct') !== '' ? $num('appreciation_pct') : '0' ?>">
            </div>
            <div class="col-md-3">
                <label class="form-label" for="rto_savings">Savings already available (₹)</label>
                <input id="rto_savings" type="number" name="savings" class="form-control" min="0" step="0.01" placeholder="0" value="<?= $num('savings') ?>">
            </div>
            <div class="col-md-3"><button type="submit" class="btn btn-primary w-100">Run simulation</button></div>
        </form>
    </div></div>

    <?php if ($result): ?>
    <div class="card border-0 shadow-sm"><div class="card-body">
        <h5 class="mb-3">Simulation result (your assumptions)</h5>
        <div class="row g-3">
            <div class="col-md-3"><div class="text-muted small">Total rent over the term</div><div class="h5">₹<?= number_format((float) $result['total_rent'], 2) ?></div></div>
            <div class="col-md-3"><div class="text-muted small">Rent credited to purchase</div><div class="h5">₹<?= number_format((float) $result['credit_accumulated'], 2) ?></div></div>
            <div class="col-md-3"><div class="text-muted small">Assumed price at term end</div><div class="h5">₹<?= number_format((float) $result['future_price'], 2) ?></div></div>
            <div class="col-md-3"><div class="text-muted small">Gap still needed at term end</div><div class="h5"><?= $result['gap_at_end'] > 0 ? '₹' . number_format((float) $result['gap_at_end'], 2) : 'Covered by credit + savings' ?></div></div>
        </div>
        <p class="text-muted small mt-3 mb-0">
            Toward purchase at term end: ₹<?= number_format((float) $result['toward_purchase'], 2) ?>.
            <?php if ($result['breakeven_months'] !== null): ?>
                At today's price, credit alone would cover the price (net of your savings) in about <?= (int) $result['breakeven_months'] ?> months — before any appreciation.
            <?php else: ?>
                With a 0% credit share, rent accumulates nothing toward purchase in this model.
            <?php endif; ?>
            Appreciation is compounded annually from your input; it is not a forecast.
        </p>
    </div></div>
    <?php endif; ?>
</div>
