<?php
$rows = $rows ?? [];
$csrf = htmlspecialchars((string) ($_SESSION['csrf_token'] ?? ''), ENT_QUOTES, 'UTF-8');
$base = defined('BASE_URL') ? rtrim((string) BASE_URL, '/') : '';
$esc = static fn ($value): string => htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
$flashSuccess = $this->getFlash('success');
$flashError = $this->getFlash('error');
$statusBadge = ['pending' => 'warning', 'approved' => 'success', 'rejected' => 'danger'];
?>
<div class="container-fluid py-4">
    <div class="mb-4">
        <h4 class="mb-1"><i class="fas fa-hard-hat me-2 text-primary"></i>Builder Onboarding</h4>
        <p class="text-muted mb-0">Public applications from <code>/builder-apply</code>. Approving adds the firm to the <a href="<?= $esc($base) ?>/admin/developers">Developers register</a> with KYC pending — verify PAN/GST/RERA documents separately before marking KYC verified there.</p>
    </div>

    <?php if ($flashSuccess): ?>
        <div class="alert alert-success alert-dismissible fade show"><?= $esc($flashSuccess) ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
    <?php endif; ?>
    <?php if ($flashError): ?>
        <div class="alert alert-danger alert-dismissible fade show"><?= $esc($flashError) ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
    <?php endif; ?>

    <?php if (empty($rows)): ?>
        <div class="alert alert-info">No builder applications yet. Share the <code>/builder-apply</code> link with builders you work with.</div>
    <?php endif; ?>

    <?php foreach ($rows as $r): ?>
    <div class="card border-0 shadow-sm mb-3"><div class="card-body">
        <div class="d-flex justify-content-between flex-wrap gap-2">
            <strong><?= $esc($r['firm_name'] ?? '') ?></strong>
            <span class="badge bg-<?= $statusBadge[$r['status'] ?? ''] ?? 'secondary' ?>"><?= $esc(ucwords((string) ($r['status'] ?? ''))) ?></span>
        </div>
        <small class="text-muted d-block mt-1">
            Application #<?= (int) $r['id'] ?> · <?= $esc($r['contact_person'] ?? '—') ?> · <?= $esc($r['phone'] ?? '') ?> ·
            <?= $esc($r['email'] ?? '') ?> · <?= $esc($r['city'] ?? '') ?> ·
            PAN: <?= $esc($r['pan_number'] ?? '—') ?> · GST: <?= $esc($r['gst_number'] ?? '—') ?> · RERA: <?= $esc($r['rera_number'] ?? '—') ?> ·
            applied <?= $esc($r['created_at'] ?? '') ?>
            <?php if (!empty($r['developer_id'])): ?>· Register row #<?= (int) $r['developer_id'] ?><?php endif; ?>
        </small>
        <?php if (!empty($r['notes'])): ?><p class="small mb-1 mt-1"><?= $esc($r['notes']) ?></p><?php endif; ?>
        <?php if (!empty($r['review_notes'])): ?><p class="small mb-1"><span class="text-muted">Desk note:</span> <?= $esc($r['review_notes']) ?></p><?php endif; ?>

        <?php if (($r['status'] ?? '') === 'pending'): ?>
        <form method="POST" action="<?= $esc($base) ?>/admin/builder-onboarding/<?= (int) $r['id'] ?>/approve" class="row g-2 mt-2 align-items-end">
            <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
            <div class="col-md-6"><label class="form-label small mb-0">Review notes</label>
                <input aria-label="Review notes" type="text" name="review_notes" class="form-control form-control-sm" maxlength="1000" placeholder="Optional note for the register / applicant">
            </div>
            <div class="col-md-2"><button type="submit" class="btn btn-success btn-sm w-100">Approve + register</button></div>
            <div class="col-md-2"><button type="submit" formaction="<?= $esc($base) ?>/admin/builder-onboarding/<?= (int) $r['id'] ?>/reject" class="btn btn-outline-danger btn-sm w-100" onclick="return confirm('Reject this builder application?');">Reject</button></div>
        </form>
        <?php endif; ?>
    </div></div>
    <?php endforeach; ?>
</div>
