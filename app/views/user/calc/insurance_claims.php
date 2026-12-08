<?php
$myPolicies = $my_policies ?? [];
$myClaims = $my_claims ?? [];
$csrf = htmlspecialchars((string) ($_SESSION['csrf_token'] ?? ''), ENT_QUOTES, 'UTF-8');
$esc = static fn ($v): string => htmlspecialchars((string) ($v ?? ''), ENT_QUOTES, 'UTF-8');
$flashSuccess = $this->getFlash('success');
$flashError = $this->getFlash('error');
$statusBadge = [
    'pending' => 'warning', 'under_review' => 'primary', 'approved' => 'success',
    'rejected' => 'danger', 'closed' => 'dark',
];
$typeLabels = [
    'damage' => 'Damage', 'theft' => 'Theft / Burglary', 'fire' => 'Fire',
    'water' => 'Water damage', 'other' => 'Other',
];
?>
<div class="container-fluid px-4 py-4">
    <h4 class="mb-1">Insurance Claims</h4>
    <p class="text-muted">File a claim against one of your policies and track the desk review. The final decision and any payout are made by the insurer after document verification — this page records your filing and its status.</p>

    <?php if ($flashSuccess): ?>
        <div class="alert alert-success alert-dismissible fade show"><?= $esc($flashSuccess) ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
    <?php endif; ?>
    <?php if ($flashError): ?>
        <div class="alert alert-danger alert-dismissible fade show"><?= $esc($flashError) ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
    <?php endif; ?>

    <?php if (empty($myPolicies)): ?>
        <div class="alert alert-info">You have no policies on your account yet. See <a href="<?= BASE_URL ?>/user/insurance">Insurance Plans</a> to enrol first — claims can only be filed against your own active policies.</div>
    <?php else: ?>
    <div class="card border-0 shadow-sm mb-4"><div class="card-body">
        <form method="POST" action="<?= BASE_URL ?>/user/insurance-claims/submit">
            <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
            <div class="row g-2">
                <div class="col-md-3">
                    <label class="form-label" for="ic_policy">Policy *</label>
                    <select id="ic_policy" name="policy_id" class="form-select" required>
                        <?php foreach ($myPolicies as $p): ?>
                            <option value="<?= (int) $p['id'] ?>"><?= $esc($p['policy_number'] ?? ('Policy #' . (int) $p['id'])) ?> — <?= $esc($p['plan_name'] ?? '') ?> (<?= $esc($p['start_date'] ?? '') ?> to <?= $esc($p['end_date'] ?? '—') ?>)</option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label" for="ic_type">Claim type *</label>
                    <select id="ic_type" name="claim_type" class="form-select" required>
                        <?php foreach ($typeLabels as $value => $label): ?>
                            <option value="<?= $esc($value) ?>"><?= $esc($label) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label" for="ic_date">Incident date *</label>
                    <input id="ic_date" type="date" name="incident_date" class="form-control" max="<?= date('Y-m-d') ?>" required>
                </div>
                <div class="col-md-2">
                    <label class="form-label" for="ic_loss">Estimated loss (₹, optional)</label>
                    <input id="ic_loss" type="number" name="estimated_loss" class="form-control" min="0" step="0.01" placeholder="e.g. 25000">
                </div>
                <div class="col-md-3">
                    <label class="form-label" for="ic_desc">What happened? *</label>
                    <input id="ic_desc" type="text" name="description" class="form-control" maxlength="2000" placeholder="Briefly describe the damage/theft" required>
                </div>
                <div class="col-12"><button type="submit" class="btn btn-primary"><i class="fas fa-file-contract me-1"></i>File claim</button></div>
            </div>
            <div class="form-text mt-1">Incident must fall within the policy period. Keep supporting documents (photos, FIR copy where applicable, bills) ready — the desk will ask for them during review.</div>
        </form>
    </div></div>
    <?php endif; ?>

    <h6 class="mt-4 mb-2">My claims</h6>
    <div class="card border-0 shadow-sm"><div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead><tr><th scope="col">Filed</th><th scope="col">Policy</th><th scope="col">Type</th><th scope="col">Incident</th><th scope="col">Est. loss</th><th scope="col">Status</th><th scope="col">Desk note</th></tr></thead>
            <tbody>
            <?php if (empty($myClaims)): ?>
                <tr><td colspan="7" class="text-center text-muted py-3">No claims filed yet.</td></tr>
            <?php endif; ?>
            <?php foreach ($myClaims as $c): ?>
                <tr>
                    <td><?= $esc($c['created_at'] ?? '') ?></td>
                    <td><?= $esc($c['policy_number'] ?? '—') ?></td>
                    <td><?= $esc($typeLabels[$c['claim_type'] ?? ''] ?? ($c['claim_type'] ?? '')) ?></td>
                    <td><?= $esc($c['incident_date'] ?? '') ?></td>
                    <td><?= !empty($c['estimated_loss']) ? '₹' . number_format((float) $c['estimated_loss'], 2) : 'not stated' ?><?= ($c['payout_amount'] ?? null) !== null && ($c['payout_amount'] ?? '') !== '' ? '<br><span class="text-success small">Payout recorded: ₹' . number_format((float) $c['payout_amount'], 2) . '</span>' : '' ?></td>
                    <td><span class="badge bg-<?= $statusBadge[$c['status'] ?? ''] ?? 'secondary' ?>"><?= $esc(ucwords(str_replace('_', ' ', (string) ($c['status'] ?? '')))) ?></span></td>
                    <td class="small"><?= $esc($c['admin_notes'] ?? '—') ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div></div>
</div>
