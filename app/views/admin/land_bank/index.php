<?php
$parcels = $parcels ?? [];
$purchases = $purchases ?? [];
$agg = $parcel_agg ?? [];
$money = static fn($v) => '₹' . number_format((float)$v);
$mutCls = ['completed' => 'success', 'in_progress' => 'warning text-dark', 'pending' => 'secondary', 'rejected' => 'danger'];
?>
<div class="container-fluid py-4">
    <h4 class="mb-1"><i class="fas fa-layer-group me-2 text-primary"></i>Land Bank Inventory</h4>
    <p class="text-muted">Raw land parcels with mutation state, plus recorded purchases. Read-only inventory view.</p>

    <div class="row g-3 mb-4">
        <div class="col-md-3"><div class="card border-0 shadow-sm"><div class="card-body text-center"><div class="text-muted small">Parcels</div><div class="fs-5 fw-semibold"><?= (int)($agg['parcels'] ?? 0) ?></div></div></div></div>
        <div class="col-md-3"><div class="card border-0 shadow-sm"><div class="card-body text-center"><div class="text-muted small">Total area (acres)</div><div class="fs-5 fw-semibold"><?= htmlspecialchars(number_format((float)($agg['total_acres'] ?? 0), 2)) ?></div></div></div></div>
        <div class="col-md-3"><div class="card border-0 shadow-sm"><div class="card-body text-center"><div class="text-muted small">Acquired (acres)</div><div class="fs-5 fw-semibold"><?= htmlspecialchars(number_format((float)($agg['acquired_acres'] ?? 0), 2)) ?></div></div></div></div>
        <div class="col-md-3"><div class="card border-0 shadow-sm"><div class="card-body text-center"><div class="text-muted small">Purchases total</div><div class="fs-5 fw-semibold"><?= $money($purchase_total ?? 0) ?></div></div></div></div>
    </div>

    <div class="card border-0 shadow-sm mb-4"><div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead><tr><th scope="col">Parcel</th><th scope="col">Colony</th><th scope="col">Village / Tehsil</th><th scope="col">Area</th><th scope="col">Acquired</th><th scope="col">Share</th><th scope="col">Mutation</th></tr></thead>
            <tbody>
            <?php if (empty($parcels)): ?>
                <tr><td colspan="7" class="text-center text-muted py-4">No land parcels recorded yet.</td></tr>
            <?php endif; ?>
            <?php foreach ($parcels as $p): ?>
                <tr>
                    <td class="fw-semibold"><?= htmlspecialchars($p['khasra_no'] ?? ('Parcel #' . (int)$p['id'])) ?><?= !empty($p['khata_no']) ? ' <small class="text-muted">Khata ' . htmlspecialchars($p['khata_no']) . '</small>' : '' ?></td>
                    <td><?= htmlspecialchars($p['colony_name'] ?? '-') ?></td>
                    <td><small><?= htmlspecialchars(trim(($p['village'] ?? '') . ' · ' . ($p['tehsil'] ?? ''))) ?></small></td>
                    <td><?= htmlspecialchars(number_format((float)($p['area_acres'] ?? 0), 2)) ?> acres<br><small class="text-muted"><?= htmlspecialchars(number_format((float)($p['area_sqft'] ?? 0))) ?> sq.ft.</small></td>
                    <td><?= htmlspecialchars(number_format((float)($p['acquired_area_acres'] ?? 0), 2)) ?> acres</td>
                    <td><?= htmlspecialchars((string)($p['share_pct'] ?? '-')) ?>%</td>
                    <td><span class="badge bg-<?= $mutCls[strtolower((string)($p['mutation_status'] ?? 'pending'))] ?? 'secondary' ?>"><?= htmlspecialchars(str_replace('_', ' ', (string)($p['mutation_status'] ?? 'pending'))) ?></span></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div></div>

    <?php if (!empty($purchases)): ?>
    <div class="card border-0 shadow-sm"><div class="card-body">
        <h6 class="mb-3">Recent purchases</h6>
        <table class="table table-sm mb-0">
            <thead><tr><th scope="col">Date</th><th scope="col">Amount</th><th scope="col">Registry no.</th></tr></thead>
            <tbody>
            <?php foreach ($purchases as $p): ?>
                <tr><td><?= htmlspecialchars($p['purchase_date'] ?? '') ?></td><td><?= $money($p['amount'] ?? 0) ?></td><td><?= htmlspecialchars($p['registry_no'] ?? '-') ?></td></tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div></div>
    <?php endif; ?>
</div>
