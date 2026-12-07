<?php
$colonies = $colonies ?? [];
$previewCount = $preview_count ?? null;
$csrf = htmlspecialchars($_SESSION['csrf_token'] ?? '');
?>
<div class="container-fluid py-4">
    <h4 class="mb-1"><i class="fas fa-building-columns me-2 text-primary"></i>Society Billing</h4>
    <p class="text-muted">Generate one month of maintenance dues for a colony. Already-billed bookings are skipped; due date is month-end + 14 days.</p>

    <div class="card border-0 shadow-sm mb-4"><div class="card-body">
        <form method="GET" action="<?= BASE_URL ?>/admin/society/billing" class="row g-2 align-items-end mb-3">
            <div class="col-md-4"><label class="form-label" for="colony_id">Colony</label>
                <select id="colony_id" name="colony_id" class="form-select">
                    <option value="">Select colony</option>
                    <?php foreach ($colonies as $c): ?>
                        <option value="<?= (int)$c['id'] ?>" <?= (($_GET['colony_id'] ?? '') === (string)($c['id'] ?? '')) ? 'selected' : '' ?>><?= htmlspecialchars($c['name'] ?? '') ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-3"><label class="form-label" for="bill_month">Month (YYYY-MM)</label><input id="bill_month" type="month" name="bill_month" class="form-control" value="<?= htmlspecialchars($_GET['bill_month'] ?? '') ?>"></div>
            <div class="col-md-2"><button class="btn btn-outline-primary w-100" type="submit">Preview count</button></div>
            <?php if ($previewCount !== null): ?><div class="col-md-3"><span class="badge bg-info text-dark"><?= (int)$previewCount ?> unbilled booking(s) for this month</span></div><?php endif; ?>
        </form>

        <form method="POST" action="<?= BASE_URL ?>/admin/society/billing/generate">
            <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
            <div class="row g-2 align-items-end">
                <div class="col-md-3"><label class="form-label" for="g_colony">Colony</label>
                    <select id="g_colony" name="colony_id" class="form-select" required>
                        <option value="">Select colony</option>
                        <?php foreach ($colonies as $c): ?>
                            <option value="<?= (int)$c['id'] ?>" <?= (($_GET['colony_id'] ?? '') === (string)($c['id'] ?? '')) ? 'selected' : '' ?>><?= htmlspecialchars($c['name'] ?? '') ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-2"><label class="form-label" for="g_month">Month</label><input id="g_month" type="month" name="bill_month" class="form-control" required value="<?= htmlspecialchars($_GET['bill_month'] ?? '') ?>"></div>
                <div class="col-md-2"><label class="form-label" for="g_rate">Rate ₹/sq.ft.</label><input id="g_rate" type="number" step="any" min="0.01" name="rate_per_sqft" class="form-control" required></div>
                <div class="col-md-2"><label class="form-label" for="g_water">Water flat (₹)</label><input id="g_water" type="number" step="any" min="0" name="water_charges" class="form-control" value="0"></div>
                <div class="col-md-2"><label class="form-label" for="g_sec">Security flat (₹)</label><input id="g_sec" type="number" step="any" min="0" name="security_charges" class="form-control" value="0"></div>
                <div class="col-md-1"><button class="btn btn-primary w-100" type="submit" onclick="return confirm('Generate maintenance bills for all unbilled bookings in this colony?')">Generate</button></div>
            </div>
        </form>
    </div></div>
    <p class="text-muted small">Customers see these bills at <code>/user/society-dues</code>. Generation is idempotent per booking + month.</p>
</div>
