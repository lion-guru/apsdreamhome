<?php
$referrals = $referrals ?? [];
$tiers = $tiers ?? [];
$currentTier = $current_tier ?? null;
$nextTier = $next_tier ?? null;
$money = static fn($v) => '₹' . number_format((float)$v);
?>
<div class="container-fluid px-4 py-4">
    <h4 class="mb-1">My Referrals</h4>
    <p class="text-muted">Share your referral code, track who joined through you, and climb tiers as referrals grow.</p>

    <div class="row g-3 mb-4">
        <div class="col-md-3"><div class="card border-0 shadow-sm"><div class="card-body text-center"><div class="text-muted small">Total referrals</div><div class="fs-4 fw-semibold"><?= (int)($total_referrals ?? 0) ?></div></div></div></div>
        <div class="col-md-3"><div class="card border-0 shadow-sm"><div class="card-body text-center"><div class="text-muted small">Converted</div><div class="fs-4 fw-semibold"><?= (int)($converted ?? 0) ?></div></div></div></div>
        <div class="col-md-3"><div class="card border-0 shadow-sm"><div class="card-body text-center"><div class="text-muted small">Points balance</div><div class="fs-4 fw-semibold"><?= (int)($points_balance ?? 0) ?></div></div></div></div>
        <div class="col-md-3"><div class="card border-0 shadow-sm"><div class="card-body text-center"><div class="text-muted small">Current tier</div><div class="fs-5 fw-semibold"><?= htmlspecialchars($currentTier['label'] ?? '—') ?></div>
        <?php if ($nextTier): ?><small class="text-muted"><?= max(0, (int)$nextTier['min_referrals'] - (int)($total_referrals ?? 0)) ?> more to <?= htmlspecialchars($nextTier['label'] ?? '') ?></small><?php endif; ?></div></div></div>
    </div>

    <div class="card border-0 shadow-sm mb-4"><div class="card-body">
        <h6 class="mb-3">Tier ladder</h6>
        <div class="row g-2">
            <?php foreach ($tiers as $t): ?>
                <div class="col-md-3"><div class="border rounded p-3 h-100 <?= ($currentTier && ($currentTier['tier_key'] ?? '') === ($t['tier_key'] ?? '')) ? 'border-primary' : '' ?>">
                    <div class="fw-semibold"><i class="<?= htmlspecialchars($t['icon'] ?? 'fas fa-medal') ?> me-1"></i><?= htmlspecialchars($t['label'] ?? '') ?></div>
                    <small class="text-muted"><?= (int)($t['min_referrals'] ?? 0) ?>+ referrals · <?= $money($t['bonus_per_referral'] ?? 0) ?>/signup · <?= $money($t['bonus_on_booking'] ?? 0) ?> on booking</small>
                </div></div>
            <?php endforeach; ?>
            <?php if (empty($tiers)): ?><div class="text-muted">No referral tiers configured yet.</div><?php endif; ?>
        </div>
    </div>

    <div class="card border-0 shadow-sm"><div class="card-body">
        <h6 class="mb-3">Your referrals</h6>
        <?php if (empty($referrals)): ?>
            <p class="text-muted mb-0">No referrals yet — share your referral code from your profile communications to get started.</p>
        <?php else: ?>
            <div class="table-responsive"><table class="table table-sm mb-0">
                <thead><tr><th scope="col">Referred</th><th scope="col">Code</th><th scope="col">Status</th><th scope="col">When</th></tr></thead>
                <tbody>
                <?php foreach ($referrals as $r): ?>
                    <tr><td><?= htmlspecialchars($r['referred_email'] ?? '-') ?></td><td><code><?= htmlspecialchars($r['referral_code'] ?? '-') ?></code></td><td><span class="badge bg-<?= ($r['status'] ?? '') === 'converted' ? 'success' : 'warning text-dark' ?>"><?= htmlspecialchars($r['status'] ?? '-') ?></span></td><td><small class="text-muted"><?= htmlspecialchars($r['created_at'] ?? '') ?></small></td></tr>
                <?php endforeach; ?>
                </tbody>
            </table></div>
        <?php endif; ?>
    </div></div>
</div>
