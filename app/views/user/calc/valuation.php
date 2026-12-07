<?php
$colonies = $colonies ?? [];
$result = $result ?? null;
$money = static fn($v) => '₹' . number_format((float)$v);
?>
<div class="container-fluid px-4 py-4">
    <h4 class="mb-1">Instant Valuation</h4>
    <p class="text-muted">Estimate from currently listed plot prices in the colony. This is an indicative range, not a bank valuation.</p>

    <div class="card border-0 shadow-sm mb-4"><div class="card-body">
        <form method="GET" action="<?= BASE_URL ?>/user/instant-valuation" class="row g-2 align-items-end">
            <div class="col-md-5"><label class="form-label" for="colony_id">Colony</label>
                <select id="colony_id" name="colony_id" class="form-select" required>
                    <option value="">Select colony</option>
                    <?php foreach ($colonies as $c): ?>
                        <option value="<?= (int)$c['id'] ?>" <?= (($_GET['colony_id'] ?? '') === (string)($c['id'] ?? '')) ? 'selected' : '' ?>><?= htmlspecialchars($c['name'] ?? '') ?><?= !empty($c['city']) ? ' — ' . htmlspecialchars($c['city']) : '' ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-4"><label class="form-label" for="area">Area (sq.ft.)</label><input id="area" type="number" step="any" min="0" name="area_sqft" class="form-control" required value="<?= htmlspecialchars((string)($_GET['area_sqft'] ?? '')) ?>"></div>
            <div class="col-md-3"><button class="btn btn-primary w-100" type="submit">Estimate value</button></div>
        </form>
    </div></div>

    <?php if ($result): ?>
    <div class="row g-3 mb-4">
        <div class="col-md-4"><div class="card border-0 shadow-sm"><div class="card-body text-center"><div class="text-muted small">Estimated range</div><div class="fs-5 fw-semibold"><?= $money($result['low']) ?> – <?= $money($result['high']) ?></div></div></div></div>
        <div class="col-md-4"><div class="card border-0 shadow-sm"><div class="card-body text-center"><div class="text-muted small">Mid estimate</div><div class="fs-5 fw-semibold"><?= $money($result['estimate']) ?></div></div></div></div>
        <div class="col-md-4"><div class="card border-0 shadow-sm"><div class="card-body text-center"><div class="text-muted small">Basis</div><div class="fs-6"><?= $money($result['psf']) ?>/sq.ft. avg · <?= (int)$result['plots_used'] ?> listed plots</div></div></div></div>
    </div>
    <?php if (!empty($result['comps'])): ?>
    <div class="card border-0 shadow-sm"><div class="card-body">
        <h6 class="mb-2">Recent price movements in this colony</h6>
        <ul class="mb-0">
            <?php foreach ($result['comps'] as $cp): ?>
                <li><?= $money($cp['new_price_per_sqft'] ?? 0) ?>/sq.ft. <small class="text-muted">(<?= htmlspecialchars($cp['created_at'] ?? '') ?>)</small></li>
            <?php endforeach; ?>
        </ul>
    </div></div>
    <?php endif; ?>
    <?php elseif (isset($_GET['colony_id']) && (int)($_GET['colony_id'] ?? 0) > 0): ?>
    <div class="alert alert-warning">Not enough listed plots with prices in this colony to estimate yet.</div>
    <?php endif; ?>
</div>
