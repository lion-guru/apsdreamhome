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
        <h4 class="mb-1"><i class="fas fa-hard-hat me-2 text-primary"></i>Builder Project Listings</h4>
        <p class="text-muted mb-0">Projects submitted by registered builders from the Builder Portal. Approving creates a minimal project row (name, city, type, developer, plots, RERA as supplied) — complete plots, pricing and photos afterwards in the project screens.</p>
    </div>

    <?php if ($flashSuccess): ?>
        <div class="alert alert-success alert-dismissible fade show"><?= $esc($flashSuccess) ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
    <?php endif; ?>
    <?php if ($flashError): ?>
        <div class="alert alert-danger alert-dismissible fade show"><?= $esc($flashError) ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
    <?php endif; ?>

    <?php if (empty($rows)): ?>
        <div class="alert alert-info">No builder project listings yet.</div>
    <?php endif; ?>

    <?php foreach ($rows as $r): ?>
    <div class="card border-0 shadow-sm mb-3"><div class="card-body">
        <div class="d-flex justify-content-between flex-wrap gap-2">
            <strong><?= $esc($r['project_name'] ?? '') ?></strong>
            <span class="badge bg-<?= $statusBadge[$r['status'] ?? ''] ?? 'secondary' ?>"><?= $esc(ucwords((string) ($r['status'] ?? ''))) ?></span>
        </div>
        <small class="text-muted d-block mt-1">
            Listing #<?= (int) $r['id'] ?> · Firm: <?= $esc($r['firm_name'] ?? $r['account_firm_name'] ?? '—') ?> (<?= $esc($r['firm_phone'] ?? '') ?>) ·
            City: <?= $esc($r['city'] ?? '—') ?> · Type: <?= $esc($r['project_type'] ?? '—') ?> ·
            Plots: <?= $r['total_plots'] === null || $r['total_plots'] === '' ? '—' : (int) $r['total_plots'] ?> ·
            RERA: <?= $esc($r['rera_number'] ?? '—') ?> · submitted <?= $esc($r['created_at'] ?? '') ?>
            <?php if (!empty($r['project_id'])): ?>· Project #<?= (int) $r['project_id'] ?><?php endif; ?>
        </small>
        <?php if (!empty($r['description'])): ?><p class="small mb-1 mt-1"><?= $esc($r['description']) ?></p><?php endif; ?>
        <?php if (!empty($r['admin_notes'])): ?><p class="small mb-1"><span class="text-muted">Desk note:</span> <?= $esc($r['admin_notes']) ?></p><?php endif; ?>

        <?php if (($r['status'] ?? '') === 'pending'): ?>
        <div class="row g-2 mt-2 align-items-end">
            <form method="POST" action="<?= $esc($base) ?>/admin/builder-listings/<?= (int) $r['id'] ?>/approve" class="col-md-10 row g-2 align-items-end">
                <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
                <div class="col-md-8"><label class="form-label small mb-0">Admin notes</label>
                    <input aria-label="Admin notes" type="text" name="admin_notes" class="form-control form-control-sm" maxlength="1000" placeholder="Optional note recorded with the decision">
                </div>
                <div class="col-md-4"><button type="submit" class="btn btn-success btn-sm w-100">Approve + create project</button></div>
            </form>
            <form method="POST" action="<?= $esc($base) ?>/admin/builder-listings/<?= (int) $r['id'] ?>/reject" class="col-md-2" onsubmit="return confirm('Reject this builder listing?');">
                <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
                <button type="submit" class="btn btn-outline-danger btn-sm w-100">Reject</button>
            </form>
        </div>
        <?php endif; ?>
    </div></div>
    <?php endforeach; ?>
</div>
