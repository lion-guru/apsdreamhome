<?php
$partners = $partners ?? [];
?>
<div class="container-fluid py-4">
    <h4 class="mb-1"><i class="fas fa-handshake me-2 text-primary"></i>Channel Partners (Referrers)</h4>
    <p class="text-muted">Users ranked by referral activity from the existing referrals register. External partner KYC/onboarding is a separate product decision.</p>

    <div class="card border-0 shadow-sm"><div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead><tr><th scope="col">Partner</th><th scope="col">Role</th><th scope="col">Referrals</th><th scope="col">Converted</th><th scope="col">Conversion</th><th scope="col">Latest referral</th></tr></thead>
            <tbody>
            <?php if (empty($partners)): ?>
                <tr><td colspan="6" class="text-center text-muted py-4">No referrals recorded yet.</td></tr>
            <?php endif; ?>
            <?php foreach ($partners as $p): ?>
                <tr>
                    <td class="fw-semibold"><?= htmlspecialchars($p['partner_name'] ?? ('User #' . (int)($p['referrer_id'] ?? 0))) ?></td>
                    <td><span class="badge bg-secondary"><?= htmlspecialchars($p['partner_role'] ?? '-') ?></span></td>
                    <td><?= (int)($p['total_referrals'] ?? 0) ?></td>
                    <td><?= (int)($p['converted'] ?? 0) ?></td>
                    <td><?= htmlspecialchars((string)($p['conversion_pct'] ?? 0)) ?>%</td>
                    <td><small class="text-muted"><?= htmlspecialchars($p['latest_at'] ?? '') ?></small></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div></div>
</div>
