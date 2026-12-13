<?php
$parcels = $parcels ?? [];
$purchases = $purchases ?? [];
$agg = $parcel_agg ?? [];
$money = static fn($v) => '₹' . number_format((float)$v);
$mutCls = ['completed' => 'success', 'in_progress' => 'warning text-dark', 'pending' => 'secondary', 'rejected' => 'danger'];
$apprCls = ['approved' => 'success', 'rejected' => 'danger', 'not_required' => 'secondary', 'pending' => 'warning text-dark'];
$base = defined('BASE_URL') ? rtrim(BASE_URL, '/') : '';
$csrf = htmlspecialchars((string) ($_SESSION['csrf_token'] ?? ''), ENT_QUOTES, 'UTF-8');
$flashSuccess = $this->getFlash('success');
$flashError = $this->getFlash('error');
?>
<div class="container-fluid py-4">
    <h4 class="mb-1"><i class="fas fa-layer-group me-2 text-primary"></i>Land Bank Inventory</h4>
    <p class="text-muted">Raw land parcels with mutation + NOC/CLU approval state, plus recorded purchases.</p>

    <?php if ($flashSuccess): ?>
        <div class="alert alert-success alert-dismissible fade show"><?= htmlspecialchars($flashSuccess) ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
    <?php endif; ?>
    <?php if ($flashError): ?>
        <div class="alert alert-danger alert-dismissible fade show"><?= htmlspecialchars($flashError) ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
    <?php endif; ?>

    <div class="row g-3 mb-4">
        <div class="col-md-3"><div class="card border-0 shadow-sm"><div class="card-body text-center"><div class="text-muted small">Parcels</div><div class="fs-5 fw-semibold"><?= (int)($agg['parcels'] ?? 0) ?></div></div></div></div>
        <div class="col-md-3"><div class="card border-0 shadow-sm"><div class="card-body text-center"><div class="text-muted small">Total area (acres)</div><div class="fs-5 fw-semibold"><?= htmlspecialchars(number_format((float)($agg['total_acres'] ?? 0), 2)) ?></div></div></div></div>
        <div class="col-md-3"><div class="card border-0 shadow-sm"><div class="card-body text-center"><div class="text-muted small">Acquired (acres)</div><div class="fs-5 fw-semibold"><?= htmlspecialchars(number_format((float)($agg['acquired_acres'] ?? 0), 2)) ?></div></div></div></div>
        <div class="col-md-3"><div class="card border-0 shadow-sm"><div class="card-body text-center"><div class="text-muted small">Purchases total</div><div class="fs-5 fw-semibold"><?= $money($purchase_total ?? 0) ?></div></div></div></div>
    </div>

    <div class="card border-0 shadow-sm mb-4"><div class="table-responsive">
        <table class="table table-hover align-middle mb-0 aps-mcards">
            <thead><tr><th scope="col">Parcel</th><th scope="col">Colony</th><th scope="col">Village / Tehsil</th><th scope="col">Area</th><th scope="col">Acquired</th><th scope="col">Share</th><th scope="col">Mutation</th><th scope="col">NOC</th><th scope="col">CLU</th><th scope="col">Update approvals</th></tr></thead>
            <tbody>
            <?php if (empty($parcels)): ?>
                <tr><td colspan="10" class="text-center text-muted py-4">No land parcels recorded yet.</td></tr>
            <?php endif; ?>
            <?php foreach ($parcels as $p): ?>
                <tr>
                    <td class="fw-semibold" data-label="Parcel"><?= htmlspecialchars($p['khasra_no'] ?? ('Parcel #' . (int)$p['id'])) ?><?= !empty($p['khata_no']) ? ' <small class="text-muted">Khata ' . htmlspecialchars($p['khata_no']) . '</small>' : '' ?></td>
                    <td data-label="Colony"><?= htmlspecialchars($p['colony_name'] ?? '-') ?></td>
                    <td data-label="Village / Tehsil"><small><?= htmlspecialchars(trim(($p['village'] ?? '') . ' · ' . ($p['tehsil'] ?? ''))) ?></small></td>
                    <td data-label="Area"><?= htmlspecialchars(number_format((float)($p['area_acres'] ?? 0), 2)) ?> acres<br><small class="text-muted"><?= htmlspecialchars(number_format((float)($p['area_sqft'] ?? 0))) ?> sq.ft.</small></td>
                    <td data-label="Acquired"><?= htmlspecialchars(number_format((float)($p['acquired_area_acres'] ?? 0), 2)) ?> acres</td>
                    <td data-label="Share"><?= htmlspecialchars((string)($p['share_pct'] ?? '-')) ?>%</td>
                    <td data-label="Mutation"><span class="badge bg-<?= $mutCls[strtolower((string)($p['mutation_status'] ?? 'pending'))] ?? 'secondary' ?>"><?= htmlspecialchars(str_replace('_', ' ', (string)($p['mutation_status'] ?? 'pending'))) ?></span></td>
                    <td data-label="NOC"><span class="badge bg-<?= $apprCls[strtolower((string)($p['noc_status'] ?? 'pending'))] ?? 'secondary' ?>"><?= htmlspecialchars(str_replace('_', ' ', (string)($p['noc_status'] ?? 'pending'))) ?></span><?php if (!empty($p['noc_date'])): ?><br><small class="text-muted"><?= htmlspecialchars($p['noc_date']) ?></small><?php endif; ?></td>
                    <td data-label="CLU"><span class="badge bg-<?= $apprCls[strtolower((string)($p['clu_status'] ?? 'pending'))] ?? 'secondary' ?>"><?= htmlspecialchars(str_replace('_', ' ', (string)($p['clu_status'] ?? 'pending'))) ?></span><?php if (!empty($p['clu_date'])): ?><br><small class="text-muted"><?= htmlspecialchars($p['clu_date']) ?></small><?php endif; ?></td>
                    <td data-label="Update approvals">
                        <details><summary><small>Update…</small></summary>
                        <form method="POST" action="<?= $base ?>/admin/land-bank/<?= (int)$p['id'] ?>/approvals" class="mt-1 d-flex flex-wrap gap-1 align-items-center">
                            <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
                            <select aria-label="NOC status" name="noc_status" class="form-select form-select-sm" style="width:auto">
                                <?php foreach (['pending', 'approved', 'rejected', 'not_required'] as $st): ?>
                                    <option value="<?= $st ?>" <?= ($p['noc_status'] ?? 'pending') === $st ? 'selected' : '' ?>>NOC: <?= ucwords(str_replace('_', ' ', $st)) ?></option>
                                <?php endforeach; ?>
                            </select>
                            <input aria-label="NOC date" type="date" name="noc_date" class="form-control form-control-sm" style="width:auto" value="<?= htmlspecialchars($p['noc_date'] ?? '') ?>">
                            <select aria-label="CLU status" name="clu_status" class="form-select form-select-sm" style="width:auto">
                                <?php foreach (['pending', 'approved', 'rejected', 'not_required'] as $st): ?>
                                    <option value="<?= $st ?>" <?= ($p['clu_status'] ?? 'pending') === $st ? 'selected' : '' ?>>CLU: <?= ucwords(str_replace('_', ' ', $st)) ?></option>
                                <?php endforeach; ?>
                            </select>
                            <input aria-label="CLU date" type="date" name="clu_date" class="form-control form-control-sm" style="width:auto" value="<?= htmlspecialchars($p['clu_date'] ?? '') ?>">
                            <button class="btn btn-sm btn-primary" type="submit">Save</button>
                        </form>
                        </details>
                    </td>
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
