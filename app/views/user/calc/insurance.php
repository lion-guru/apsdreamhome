<?php
$plans = $plans ?? [];
$myPolicies = $my_policies ?? [];
$money = static fn($v) => '₹' . number_format((float)$v);
?>
<div class="container-fluid px-4 py-4">
    <h4 class="mb-1">Insurance Plans</h4>
    <p class="text-muted">Catalogue from our insurance partners. Purchase assistance is available through your relationship manager.</p>
    <p><a class="btn btn-outline-primary btn-sm" href="<?= BASE_URL ?>/user/insurance-claims"><i class="fas fa-file-contract me-1"></i>File / track a claim</a></p>

    <?php if (!empty($myPolicies)): ?>
    <div class="card border-0 shadow-sm mb-4"><div class="card-body">
        <h6 class="mb-3">My policies</h6>
        <div class="table-responsive"><table class="table table-sm mb-0">
            <thead><tr><th scope="col">Plan</th><th scope="col">Policy no.</th><th scope="col">Sum insured</th><th scope="col">Premium</th><th scope="col">Valid until</th><th scope="col">Status</th></tr></thead>
            <tbody>
            <?php foreach ($myPolicies as $p): ?>
                <tr><td><?= htmlspecialchars($p['plan_name'] ?? '-') ?></td><td><?= htmlspecialchars($p['policy_number'] ?? '-') ?></td><td><?= $money($p['sum_insured'] ?? 0) ?></td><td><?= $money($p['premium_amount'] ?? 0) ?></td><td><?= htmlspecialchars($p['end_date'] ?? '') ?></td><td><span class="badge bg-secondary"><?= htmlspecialchars($p['status'] ?? '-') ?></span></td></tr>
            <?php endforeach; ?>
            </tbody>
        </table></div>
    </div></div>
    <?php endif; ?>

    <div class="row g-3">
        <?php if (empty($plans)): ?>
            <div class="col-12"><div class="alert alert-info mb-0">No insurance plans are listed right now. Please check again later or ask your relationship manager.</div></div>
        <?php endif; ?>
        <?php foreach ($plans as $plan): ?>
            <div class="col-md-4"><div class="card border-0 shadow-sm h-100"><div class="card-body">
                <div class="d-flex justify-content-between align-items-start mb-2">
                    <h6 class="mb-0"><?= htmlspecialchars($plan['plan_name'] ?? '') ?></h6>
                    <span class="badge bg-secondary"><?= htmlspecialchars($plan['plan_category'] ?? '') ?></span>
                </div>
                <p class="small text-muted"><?= htmlspecialchars($plan['description'] ?? '') ?></p>
                <div class="small mb-1"><strong>Coverage:</strong> <?= $money($plan['coverage_amount'] ?? 0) ?></div>
                <div class="small mb-1"><strong>Premium:</strong> <?= $money($plan['premium_monthly'] ?? 0) ?>/mo · <?= $money($plan['premium_yearly'] ?? 0) ?>/yr</div>
                <div class="small text-muted">Insurer: <?= htmlspecialchars($plan['insurer_name'] ?? '-') ?></div>
                <?php if (!empty($plan['features'])): ?>
                    <?php $feats = json_decode((string)$plan['features'], true); if (is_array($feats)): ?>
                        <ul class="small mb-0 mt-2"><?php foreach ($feats as $f): ?><li><?= htmlspecialchars((string)$f) ?></li><?php endforeach; ?></ul>
                    <?php endif; ?>
                <?php endif; ?>
            </div></div></div>
        <?php endforeach; ?>
    </div>
</div>
