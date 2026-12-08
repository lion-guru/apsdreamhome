<?php
$rows = $rows ?? [];
$csrf = htmlspecialchars((string) ($_SESSION['csrf_token'] ?? ''), ENT_QUOTES, 'UTF-8');
$base = defined('BASE_URL') ? rtrim((string) BASE_URL, '/') : '';
$esc = static fn ($value): string => htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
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
<div class="container-fluid py-4">
    <div class="mb-4">
        <h4 class="mb-1"><i class="fas fa-file-contract me-2 text-primary"></i>Insurance Claims</h4>
        <p class="text-muted mb-0">Customer claims filed against their policies. Record the desk/insurer outcome here — payouts are settled by the insurer, this desk only records them.</p>
    </div>

    <?php if ($flashSuccess): ?>
        <div class="alert alert-success alert-dismissible fade show"><?= $esc($flashSuccess) ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
    <?php endif; ?>
    <?php if ($flashError): ?>
        <div class="alert alert-danger alert-dismissible fade show"><?= $esc($flashError) ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
    <?php endif; ?>

    <?php if (empty($rows)): ?>
        <div class="alert alert-info">No insurance claims filed yet.</div>
    <?php endif; ?>

    <?php foreach ($rows as $r): ?>
    <div class="card border-0 shadow-sm mb-3"><div class="card-body">
        <div class="d-flex justify-content-between flex-wrap gap-2">
            <strong><?= $esc($typeLabels[$r['claim_type'] ?? ''] ?? ($r['claim_type'] ?? '')) ?> — <?= $esc($r['policy_number'] ?? 'Policy') ?> (<?= $esc($r['plan_name'] ?? '') ?>)</strong>
            <span class="badge bg-<?= $statusBadge[$r['status'] ?? ''] ?? 'secondary' ?>"><?= $esc(ucwords(str_replace('_', ' ', (string) ($r['status'] ?? '')))) ?></span>
        </div>
        <p class="small mb-1 mt-1"><?= $esc($r['description'] ?? '—') ?></p>
        <small class="text-muted d-block">
            Claim #<?= (int) $r['id'] ?> · <?= $esc($r['customer_name'] ?? 'Customer') ?> · <?= $esc($r['customer_phone'] ?? '') ?> ·
            Incident: <?= $esc($r['incident_date'] ?? '') ?> ·
            Est. loss: <?= !empty($r['estimated_loss']) ? '₹' . number_format((float) $r['estimated_loss'], 2) : 'not stated' ?> ·
            Sum insured: <?= !empty($r['sum_insured']) ? '₹' . number_format((float) $r['sum_insured'], 2) : '—' ?> ·
            filed <?= $esc($r['created_at'] ?? '') ?>
        </small>

        <form method="POST" action="<?= $esc($base) ?>/admin/insurance-claims/<?= (int) $r['id'] ?>/update" class="row g-2 mt-2 align-items-end">
            <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
            <div class="col-md-2"><label class="form-label small mb-0">Status</label>
                <select aria-label="Status" name="status" class="form-select form-select-sm">
                    <?php foreach (['pending', 'under_review', 'approved', 'rejected', 'closed'] as $s): ?>
                        <option value="<?= $esc($s) ?>" <?= ($r['status'] ?? '') === $s ? 'selected' : '' ?>><?= $esc(ucwords($s)) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-2"><label class="form-label small mb-0">Payout recorded (₹, if approved)</label>
                <input aria-label="Payout amount" type="number" name="payout_amount" class="form-control form-control-sm" min="0" step="0.01" value="<?= $esc($r['payout_amount'] ?? '') ?>">
            </div>
            <div class="col-md-4"><label class="form-label small mb-0">Desk notes</label>
                <input aria-label="Desk notes" type="text" name="admin_notes" class="form-control form-control-sm" maxlength="1000" value="<?= $esc($r['admin_notes'] ?? '') ?>">
            </div>
            <div class="col-md-2"><button type="submit" class="btn btn-primary btn-sm w-100">Update</button></div>
        </form>
    </div></div>
    <?php endforeach; ?>
</div>
