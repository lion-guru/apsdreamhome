<?php
$rows = $rows ?? [];
$base = defined('BASE_URL') ? rtrim(BASE_URL, '/') : '';
$csrf = htmlspecialchars((string) ($_SESSION['csrf_token'] ?? ''), ENT_QUOTES, 'UTF-8');
$esc = static fn ($value): string => htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
$flashSuccess = $this->getFlash('success');
$flashError = $this->getFlash('error');
$statusBadge = ['pending' => 'warning', 'in_review' => 'primary', 'responded' => 'success', 'closed' => 'secondary'];
$nextStatuses = [
    'pending' => ['in_review' => 'Start review', 'responded' => 'Mark responded', 'closed' => 'Close'],
    'in_review' => ['responded' => 'Mark responded', 'closed' => 'Close'],
    'responded' => ['closed' => 'Close'],
    'closed' => [],
];
?>
<div class="container-fluid py-4">
    <div class="mb-4">
        <h4 class="mb-1"><i class="fas fa-scale-balanced me-2 text-primary"></i>Legal Enquiries</h4>
        <p class="text-muted mb-0">Customer legal consultation enquiries. Track status and internal notes here; responses go through the legal desk's own channels.</p>
    </div>

    <?php if ($flashSuccess): ?>
        <div class="alert alert-success alert-dismissible fade show"><?= $esc($flashSuccess) ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
    <?php endif; ?>
    <?php if ($flashError): ?>
        <div class="alert alert-danger alert-dismissible fade show"><?= $esc($flashError) ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
    <?php endif; ?>

    <?php if (empty($rows)): ?>
        <div class="alert alert-info">No legal enquiries yet.</div>
    <?php endif; ?>

    <?php foreach ($rows as $r): ?>
    <div class="card border-0 shadow-sm mb-3"><div class="card-body">
        <div class="d-flex justify-content-between flex-wrap gap-2">
            <strong><?= $esc($r['subject'] ?? '') ?></strong>
            <span class="badge bg-<?= $statusBadge[$r['status'] ?? ''] ?? 'secondary' ?>"><?= $esc(ucwords(str_replace('_', ' ', (string) ($r['status'] ?? '')))) ?></span>
        </div>
        <p class="small mb-1 mt-1"><?= $esc($r['message'] ?? '') ?></p>
        <p class="small text-muted mb-2">
            <?= $esc($r['customer_name'] ?? '') ?> <?= !empty($r['customer_phone']) ? '· ' . $esc($r['customer_phone']) : '' ?>
            · Service: <?= $esc($r['service_title'] ?? 'General') ?>
            · Preferred: <?= $esc($r['preferred_date'] ?? '—') ?>
            · Submitted <?= $esc($r['created_at'] ?? '') ?>
        </p>
        <?php if (!empty($nextStatuses[$r['status'] ?? ''] ?? [])): ?>
        <form method="POST" action="<?= $base ?>/admin/legal-enquiries/<?= (int) $r['id'] ?>/update" class="row g-2 align-items-end">
            <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
            <div class="col-md-4"><label class="form-label" for="ls_status_<?= (int)$r['id'] ?>">Move to</label>
                <select id="ls_status_<?= (int)$r['id'] ?>" name="status" class="form-select form-select-sm" required>
                    <?php foreach ($nextStatuses[$r['status']] as $val => $label): ?>
                        <option value="<?= $esc($val) ?>"><?= $esc($label) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-5"><label class="form-label" for="ls_notes_<?= (int)$r['id'] ?>">Internal notes</label><input id="ls_notes_<?= (int)$r['id'] ?>" type="text" name="admin_notes" class="form-control form-control-sm" maxlength="1000" value="<?= $esc($r['admin_notes'] ?? '') ?>"></div>
            <div class="col-md-2"><button class="btn btn-sm btn-primary" type="submit">Update</button></div>
        </form>
        <?php elseif (!empty($r['admin_notes'])): ?>
            <p class="small text-muted mb-0">Notes: <?= $esc($r['admin_notes']) ?></p>
        <?php endif; ?>
    </div></div>
    <?php endforeach; ?>
</div>
