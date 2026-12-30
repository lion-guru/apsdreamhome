<?php
$states = $states ?? [];
$result = $result ?? null;
$money = static fn($v) => '₹' . number_format((float)$v);
?>
<div class="container-fluid px-4 py-4">
    <h4 class="mb-1">Total Cost Calculator</h4>
    <p class="text-muted">Full out-of-pocket estimate: price + stamp duty + registration + GST (if under construction) + legal charges.</p>

    <div class="card border-0 shadow-sm mb-4"><div class="card-body">
        <form method="GET" action="<?= BASE_URL ?>/user/total-cost-calculator" class="row g-2 align-items-end">
            <div class="col-md-3"><label class="form-label" for="value">Property price (₹)</label><input id="value" type="number" step="any" min="0" name="value" class="form-control" required value="<?= htmlspecialchars((string)($_GET['value'] ?? '')) ?>"></div>
            <div class="col-md-3"><label class="form-label" for="state_code">State</label>
                <select id="state_code" name="state_code" class="form-select" required>
                    <option value="">Select state</option>
                    <?php foreach ($states as $s): ?>
                        <option value="<?= htmlspecialchars($s['state_code'] ?? '') ?>" <?= (($_GET['state_code'] ?? '') === ($s['state_code'] ?? '')) ? 'selected' : '' ?>><?= htmlspecialchars($s['state_name'] ?? '') ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-2"><label class="form-label" for="buyer">Buyer</label>
                <select id="buyer" name="buyer" class="form-select">
                    <option value="male" <?= ($buyer ?? '') === 'male' ? 'selected' : '' ?>>Male</option>
                    <option value="female" <?= ($buyer ?? '') === 'female' ? 'selected' : '' ?>>Female</option>
                    <option value="joint" <?= ($buyer ?? 'joint') === 'joint' ? 'selected' : '' ?>>Joint</option>
                </select>
            </div>
            <div class="col-md-2"><label class="form-label" for="legal">Legal/doc charges (₹)</label><input id="legal" type="number" step="any" min="0" name="legal_charges" class="form-control" value="<?= htmlspecialchars((string)($_GET['legal_charges'] ?? '0')) ?>"></div>
            <div class="col-md-2"><div class="form-check"><input class="form-check-input" type="checkbox" id="uc" name="under_construction" value="1" <?= !empty($under_construction) ? 'checked' : '' ?>><label class="form-check-label" for="uc">Under construction (GST 5%)</label></div></div>
            <div class="col-12"><button class="btn btn-primary" type="submit">Calculate total</button></div>
        </form>
    </div></div>

    <?php if ($result): ?>
    <div class="card border-0 shadow-sm"><div class="card-body">
        <div class="table-responsive"><table class="table mb-0">
            <tr><td>Property price</td><td class="text-end"><?= $money($result['value']) ?></td></tr>
            <tr><td>Stamp duty (<?= htmlspecialchars($result['state_name']) ?>, <?= $result['stamp_rate'] ?>%)</td><td class="text-end"><?= $money($result['stamp']) ?></td></tr>
            <?php if (($result['surcharge'] ?? 0) + ($result['cess'] ?? 0) > 0): ?>
            <tr><td>Surcharge + cess</td><td class="text-end"><?= $money($result['stamp_extra']) ?></td></tr>
            <?php endif; ?>
            <tr><td>Registration</td><td class="text-end"><?= $money($result['registration']) ?></td></tr>
            <?php if (($result['gst'] ?? 0) > 0): ?>
            <tr><td>GST @5% (under-construction assumption)</td><td class="text-end"><?= $money($result['gst']) ?></td></tr>
            <?php endif; ?>
            <tr><td>Legal/documentation</td><td class="text-end"><?= $money($result['legal']) ?></td></tr>
            <tr class="fw-bold"><td>Total out-of-pocket</td><td class="text-end"><?= $money($result['total']) ?></td></tr>
        </table></div>
        <p class="text-muted small mt-2 mb-0">Stamp/registration rates come from the live state rates table. Registration caps, circle-rate minimums and GST applicability vary — confirm with your document writer/CA before paying.</p>
    </div></div>
    <?php endif; ?>
</div>
