<?php
$result = $result ?? null;
$money = static fn($v) => '₹' . number_format((float)$v);
?>
<div class="container-fluid px-4 py-4">
    <h4 class="mb-1">EMI Prepayment Calculator</h4>
    <p class="text-muted">See how a lump-sum prepayment changes your interest and tenure. Pure arithmetic — nothing is saved or charged.</p>

    <div class="card border-0 shadow-sm mb-4"><div class="card-body">
        <form method="GET" action="<?= BASE_URL ?>/user/prepayment-calculator" class="row g-2 align-items-end">
            <div class="col-md-3"><label class="form-label" for="loan">Outstanding loan (₹)</label><input id="loan" type="number" step="any" min="0" name="loan" class="form-control" required value="<?= htmlspecialchars((string)($_GET['loan'] ?? '')) ?>"></div>
            <div class="col-md-2"><label class="form-label" for="rate">Interest % p.a.</label><input id="rate" type="number" step="any" min="0" name="rate" class="form-control" value="<?= htmlspecialchars((string)($_GET['rate'] ?? '9.5')) ?>"></div>
            <div class="col-md-2"><label class="form-label" for="months">Remaining months</label><input id="months" type="number" min="1" name="months" class="form-control" value="<?= htmlspecialchars((string)($_GET['months'] ?? '240')) ?>"></div>
            <div class="col-md-3"><label class="form-label" for="prepay">Prepayment amount (₹)</label><input id="prepay" type="number" step="any" min="0" name="prepay" class="form-control" required value="<?= htmlspecialchars((string)($_GET['prepay'] ?? '')) ?>"></div>
            <div class="col-md-2"><label class="form-label" for="mode">Benefit via</label>
                <select id="mode" name="mode" class="form-select">
                    <option value="tenure" <?= ($mode ?? 'tenure') === 'tenure' ? 'selected' : '' ?>>Reduce tenure</option>
                    <option value="emi" <?= ($mode ?? '') === 'emi' ? 'selected' : '' ?>>Reduce EMI</option>
                </select>
            </div>
            <div class="col-12"><button class="btn btn-primary" type="submit">Calculate</button></div>
        </form>
    </div></div>

    <?php if ($result): ?>
    <div class="row g-3">
        <div class="col-md-3"><div class="card border-0 shadow-sm"><div class="card-body text-center"><div class="text-muted small">Current EMI</div><div class="fs-5 fw-semibold"><?= $money($result['emi']) ?></div></div></div></div>
        <div class="col-md-3"><div class="card border-0 shadow-sm"><div class="card-body text-center"><div class="text-muted small">New EMI / tenure</div><div class="fs-5 fw-semibold"><?= ($mode ?? '') === 'emi' ? $money($result['emi_new']) : ($result['months_new'] . ' months') ?></div></div></div></div>
        <div class="col-md-3"><div class="card border-0 shadow-sm"><div class="card-body text-center"><div class="text-muted small">Interest saved</div><div class="fs-5 fw-semibold text-success"><?= $money($result['interest_saved']) ?></div></div></div></div>
        <div class="col-md-3"><div class="card border-0 shadow-sm"><div class="card-body text-center"><div class="text-muted small">Months saved</div><div class="fs-5 fw-semibold"><?= (int)$result['months_saved'] ?></div></div></div></div>
    </div>
    <p class="text-muted small mt-3">Estimate using standard reducing-balance math. Your lender's exact prepayment charges may apply — check before paying.</p>
    <?php endif; ?>
</div>
