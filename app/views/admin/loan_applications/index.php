<?php
$rows = $rows ?? [];
$csrf = htmlspecialchars((string) ($_SESSION['csrf_token'] ?? ''), ENT_QUOTES, 'UTF-8');
$base = defined('BASE_URL') ? rtrim((string) BASE_URL, '/') : '';
$esc = static fn ($value): string => htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
$flashSuccess = $this->getFlash('success');
$flashError = $this->getFlash('error');
$statusBadge = [
    'pending' => 'warning', 'under_review' => 'primary', 'approved' => 'success',
    'rejected' => 'danger', 'completed' => 'dark', 'cancelled' => 'secondary',
];
?>
<div class="container-fluid py-4">
    <div class="mb-4">
        <h4 class="mb-1"><i class="fas fa-file-contract me-2 text-primary"></i>Loan Applications</h4>
        <p class="text-muted mb-0">Customer loan applications for desk tracking. Status here is internal tracking state only — sanction is solely the bank/NBFC decision after their verification.</p>
    </div>

    <?php if ($flashSuccess): ?>
        <div class="alert alert-success alert-dismissible fade show"><?= $esc($flashSuccess) ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
    <?php endif; ?>
    <?php if ($flashError): ?>
        <div class="alert alert-danger alert-dismissible fade show"><?= $esc($flashError) ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
    <?php endif; ?>

    <?php if (empty($rows)): ?>
        <div class="alert alert-info">No loan applications yet.</div>
    <?php endif; ?>

    <?php foreach ($rows as $r): ?>
    <div class="card border-0 shadow-sm mb-3"><div class="card-body">
        <div class="d-flex justify-content-between flex-wrap gap-2">
            <strong>₹<?= number_format((float) ($r['loan_amount'] ?? 0), 2) ?> · <?= (int) ($r['tenure_years'] ?? 0) ?> years</strong>
            <span class="badge bg-<?= $statusBadge[$r['status'] ?? ''] ?? 'secondary' ?>"><?= $esc(ucwords(str_replace('_', ' ', (string) ($r['status'] ?? '')))) ?></span>
        </div>
        <p class="small mb-1 mt-1"><?= $esc($r['notes'] ?? '—') ?></p>
        <small class="text-muted">
            Application #<?= (int) $r['id'] ?> · <?= $esc($r['customer_name'] ?? 'Customer') ?> ·
            <?= $esc($r['customer_phone'] ?? '') ?> ·
            Monthly income: <?= !empty($r['monthly_income']) ? '₹' . number_format((float) $r['monthly_income'], 2) : 'not stated' ?> ·
            Bank preference: <?= $esc($r['bank_preference'] ?? 'none stated') ?> ·
            submitted <?= $esc($r['created_at'] ?? '') ?>
        </small>

        <form method="POST" action="<?= $esc($base) ?>/admin/loan-applications/<?= (int) $r['id'] ?>/update" class="row g-2 mt-2 align-items-end">
            <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
            <div class="col-md-3"><label class="form-label small mb-0">Tracking status</label>
                <select aria-label="Status" name="status" class="form-select form-select-sm">
                    <?php foreach (['pending', 'under_review', 'approved', 'rejected', 'completed', 'cancelled'] as $s): ?>
                        <option value="<?= $esc($s) ?>" <?= ($r['status'] ?? '') === $s ? 'selected' : '' ?>><?= $esc(ucwords($s)) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-5"><label class="form-label small mb-0">Desk notes</label>
                <input aria-label="Desk notes" type="text" name="admin_notes" class="form-control form-control-sm" maxlength="1000" value="<?= $esc($r['admin_notes'] ?? '') ?>">
            </div>
            <div class="col-md-2"><button type="submit" class="btn btn-primary btn-sm w-100">Update</button></div>
        </form>
    </div></div>
    <?php endforeach; ?>
</div>
