<?php
$result = $result ?? null;
$money = static fn($v) => '₹' . number_format((float)$v);
?>
<div class="container-fluid px-4 py-4">
    <h4 class="mb-1">Tax Calculator</h4>
    <p class="text-muted">Estimates only — confirm with your CA before filing. Income-tax slabs come from our maintained rates table (FY <?= htmlspecialchars($fy ?? '—') ?>).</p>

    <div class="card border-0 shadow-sm mb-4"><div class="card-body">
        <div class="btn-group mb-3" role="group" aria-label="Calculator mode">
            <a class="btn btn-sm <?= ($mode ?? 'income') === 'income' ? 'btn-primary' : 'btn-outline-primary' ?>" href="<?= BASE_URL ?>/user/tax-calculator?mode=income">Income tax</a>
            <a class="btn btn-sm <?= ($mode ?? '') === 'gains' ? 'btn-primary' : 'btn-outline-primary' ?>" href="<?= BASE_URL ?>/user/tax-calculator?mode=gains">Capital gains</a>
        </div>

        <?php if (($mode ?? 'income') === 'gains'): ?>
        <form method="GET" action="<?= BASE_URL ?>/user/tax-calculator" class="row g-2 align-items-end">
            <input type="hidden" name="mode" value="gains">
            <div class="col-md-3"><label class="form-label" for="sale">Sale price (₹)</label><input id="sale" type="number" step="any" min="0" name="sale_price" class="form-control" required value="<?= htmlspecialchars((string)($_GET['sale_price'] ?? '')) ?>"></div>
            <div class="col-md-3"><label class="form-label" for="purchase">Purchase price (₹)</label><input id="purchase" type="number" step="any" min="0" name="purchase_price" class="form-control" required value="<?= htmlspecialchars((string)($_GET['purchase_price'] ?? '')) ?>"></div>
            <div class="col-md-3"><label class="form-label" for="grate">Gain tax rate % (you enter)</label><input id="grate" type="number" step="any" min="0" name="gain_rate" class="form-control" required value="<?= htmlspecialchars((string)($_GET['gain_rate'] ?? '')) ?>" placeholder="e.g. 12.5"></div>
            <div class="col-md-3"><button class="btn btn-primary w-100" type="submit">Estimate tax</button></div>
        </form>
        <?php else: ?>
        <form method="GET" action="<?= BASE_URL ?>/user/tax-calculator" class="row g-2 align-items-end">
            <input type="hidden" name="mode" value="income">
            <div class="col-md-4"><label class="form-label" for="income">Total income (₹)</label><input id="income" type="number" step="any" min="0" name="income" class="form-control" required value="<?= htmlspecialchars((string)($_GET['income'] ?? '')) ?>"></div>
            <div class="col-md-3"><button class="btn btn-primary" type="submit">Estimate tax</button></div>
        </form>
        <?php endif; ?>
    </div></div>

    <?php if ($result && ($mode ?? 'income') === 'income'): ?>
    <div class="card border-0 shadow-sm"><div class="card-body">
        <h6 class="mb-3">Income ₹<?= number_format((float)($result['income'] ?? 0)) ?> → tax <?= $money($result['tax']) ?> (effective <?= htmlspecialchars((string)($result['effective_rate'] ?? 0)) ?>%)</h6>
        <div class="table-responsive"><table class="table table-sm mb-0">
            <thead><tr><th scope="col">Slab</th><th scope="col">Rate</th><th scope="col" class="text-end">Tax in slab</th></tr></thead>
            <tbody>
            <?php foreach (($result['breakup'] ?? []) as $b): ?>
                <tr><td><?= htmlspecialchars($b['range']) ?></td><td><?= htmlspecialchars((string)$b['rate']) ?>%</td><td class="text-end"><?= $money($b['tax']) ?></td></tr>
            <?php endforeach; ?>
            </tbody>
        </table></div>
        <p class="text-muted small mt-2 mb-0">Slab-wise estimate from the maintained rates table. Cess, surcharge, rebates and deductions are not included — your CA will compute the exact liability.</p>
    </div></div>
    <?php elseif ($result): ?>
    <div class="card border-0 shadow-sm"><div class="card-body">
        <h6 class="mb-2">Estimated tax: <?= $money($result['tax']) ?></h6>
        <p class="mb-0">Gain <?= $money($result['gain']) ?> × your entered rate <?= htmlspecialchars((string)($result['rate'] ?? '')) ?>%. Indexation, holding-period classification and exemptions (e.g. reinvestment reliefs) can change the result materially — please verify with your CA.</p>
    </div></div>
    <?php endif; ?>
</div>
