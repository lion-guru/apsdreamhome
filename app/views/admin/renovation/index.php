<?php
$rows = $rows ?? [];
$vendors = $vendors ?? [];
$csrf = htmlspecialchars((string) ($_SESSION['csrf_token'] ?? ''), ENT_QUOTES, 'UTF-8');
$base = defined('BASE_URL') ? rtrim((string) BASE_URL, '/') : '';
$esc = static fn ($value): string => htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
$flashSuccess = $this->getFlash('success');
$flashError = $this->getFlash('error');
$statusBadge = ['pending' => 'warning', 'confirmed' => 'primary', 'completed' => 'success', 'cancelled' => 'secondary'];
$scopeLabels = [
    'full_home' => 'Full home renovation',
    'interior' => 'Interior work',
    'exterior' => 'Exterior / facade',
    'kitchen' => 'Kitchen',
    'bathroom' => 'Bathroom',
    'other' => 'Other',
];
?>
<div class="container-fluid py-4">
    <div class="mb-4">
        <h4 class="mb-1"><i class="fas fa-tools me-2 text-primary"></i>Renovation Enquiries</h4>
        <p class="text-muted mb-0">Customer renovation requests. Confirm scope/via vendor visit, assign a vendor/crew, and close out on completion. Quotes and payments stay manual desk conversations.</p>
    </div>

    <?php if ($flashSuccess): ?>
        <div class="alert alert-success alert-dismissible fade show"><?= $esc($flashSuccess) ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
    <?php endif; ?>
    <?php if ($flashError): ?>
        <div class="alert alert-danger alert-dismissible fade show"><?= $esc($flashError) ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
    <?php endif; ?>

    <?php if (empty($rows)): ?>
        <div class="alert alert-info">No renovation enquiries yet.</div>
    <?php endif; ?>

    <?php foreach ($rows as $r): ?>
    <div class="card border-0 shadow-sm mb-3"><div class="card-body">
        <div class="d-flex justify-content-between flex-wrap gap-2">
            <strong><?= $esc($scopeLabels[$r['scope'] ?? ''] ?? ($r['scope'] ?? '')) ?> — preferred start <?= $esc($r['preferred_start'] ?? '') ?></strong>
            <span class="badge bg-<?= $statusBadge[$r['status'] ?? ''] ?? 'secondary' ?>"><?= $esc(ucfirst((string) ($r['status'] ?? ''))) ?></span>
        </div>
        <p class="small mb-1 mt-1"><?= $esc($r['notes'] ?? '—') ?></p>
        <small class="text-muted">
            Request #<?= (int) $r['id'] ?> · <?= $esc($r['customer_name'] ?? 'Customer') ?> ·
            Budget: <?= $esc($r['budget_range'] ?? 'not stated') ?> ·
            raised <?= $esc($r['created_at'] ?? '') ?>
            <?php if (!empty($r['assigned_vendor_name'])): ?> · Vendor: <?= $esc($r['assigned_vendor_name']) ?><?php endif; ?>
        </small>

        <form method="POST" action="<?= $esc($base) ?>/admin/renovation/<?= (int) $r['id'] ?>/update" class="row g-2 mt-2 align-items-end">
            <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
            <div class="col-md-2"><label class="form-label small mb-0">Status</label>
                <select aria-label="Status" name="status" class="form-select form-select-sm">
                    <?php foreach (['pending', 'confirmed', 'completed', 'cancelled'] as $s): ?>
                        <option value="<?= $esc($s) ?>" <?= ($r['status'] ?? '') === $s ? 'selected' : '' ?>><?= $esc(ucfirst($s)) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-3"><label class="form-label small mb-0">Assign vendor</label>
                <select aria-label="Assigned vendor" name="assigned_vendor_id" class="form-select form-select-sm">
                    <option value="0">Unassigned</option>
                    <?php foreach ($vendors as $v): ?>
                        <option value="<?= (int) $v['id'] ?>" <?= (int) ($r['assigned_vendor_id'] ?? 0) === (int) $v['id'] ? 'selected' : '' ?>><?= $esc($v['vendor_name'] ?? '') ?> (<?= $esc($v['vendor_type'] ?? '') ?>)</option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-4"><label class="form-label small mb-0">Desk notes</label>
                <input aria-label="Desk notes" type="text" name="admin_notes" class="form-control form-control-sm" maxlength="1000" value="<?= $esc($r['admin_notes'] ?? '') ?>">
            </div>
            <div class="col-md-2"><button type="submit" class="btn btn-primary btn-sm w-100">Update</button></div>
        </form>
    </div></div>
    <?php endforeach; ?>
</div>
