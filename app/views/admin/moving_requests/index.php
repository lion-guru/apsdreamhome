<?php
$rows = $rows ?? [];
$vendors = $vendors ?? [];
$base = defined('BASE_URL') ? rtrim(BASE_URL, '/') : '';
$csrf = htmlspecialchars((string) ($_SESSION['csrf_token'] ?? ''), ENT_QUOTES, 'UTF-8');
$esc = static fn ($value): string => htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
$flashSuccess = $this->getFlash('success');
$flashError = $this->getFlash('error');
$statusBadge = ['pending' => 'warning', 'confirmed' => 'primary', 'assigned' => 'info', 'completed' => 'success', 'cancelled' => 'secondary'];
?>
<div class="container-fluid py-4">
    <div class="mb-4">
        <h4 class="mb-1"><i class="fas fa-truck me-2 text-primary"></i>Moving Requests</h4>
        <p class="text-muted mb-0">Customer moving &amp; packing requests. Assign a vendor from the register and track status — quotes and payment stay direct desk conversations.</p>
    </div>

    <?php if ($flashSuccess): ?>
        <div class="alert alert-success alert-dismissible fade show"><?= $esc($flashSuccess) ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
    <?php endif; ?>
    <?php if ($flashError): ?>
        <div class="alert alert-danger alert-dismissible fade show"><?= $esc($flashError) ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
    <?php endif; ?>

    <?php if (empty($rows)): ?>
        <div class="alert alert-info">No moving requests yet.</div>
    <?php endif; ?>

    <?php foreach ($rows as $r): ?>
    <div class="card border-0 shadow-sm mb-3"><div class="card-body">
        <div class="d-flex justify-content-between flex-wrap gap-2">
            <strong><?= $esc($r['from_city'] ?? '') ?> &rarr; <?= $esc($r['to_city'] ?? '') ?></strong>
            <span class="badge bg-<?= $statusBadge[$r['status'] ?? ''] ?? 'secondary' ?>"><?= $esc(ucwords(str_replace('_', ' ', (string) ($r['status'] ?? '')))) ?></span>
        </div>
        <p class="small mb-1 mt-1">
            <?= $esc($r['customer_name'] ?? '') ?> <?= !empty($r['customer_phone']) ? '· ' . $esc($r['customer_phone']) : '' ?>
            · Move date: <?= $esc($r['move_date'] ?? 'Flexible') ?>
            · Items: <?= $esc($r['items_summary'] ?? '—') ?>
            · Budget: <?= $esc($r['budget'] ?? '—') ?>
            · Submitted <?= $esc($r['created_at'] ?? '') ?>
        </p>
        <?php if (!empty($r['notes'])): ?><p class="small mb-1"><?= $esc($r['notes']) ?></p><?php endif; ?>
        <?php if (!empty($r['assigned_vendor_name'])): ?><p class="small mb-2">Assigned vendor: <strong><?= $esc($r['assigned_vendor_name']) ?></strong></p><?php endif; ?>
        <?php if (!in_array($r['status'] ?? '', ['completed', 'cancelled'], true)): ?>
        <form method="POST" action="<?= $base ?>/admin/moving-requests/<?= (int) $r['id'] ?>/update" class="row g-2 align-items-end">
            <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
            <div class="col-md-3"><label class="form-label" for="mv_vendor_<?= (int)$r['id'] ?>">Vendor</label>
                <select id="mv_vendor_<?= (int)$r['id'] ?>" name="assigned_vendor_id" class="form-select form-select-sm">
                    <option value="0">— none —</option>
                    <?php foreach ($vendors as $v): ?>
                        <option value="<?= (int)$v['id'] ?>" <?= (int)($r['assigned_vendor_id'] ?? 0) === (int)$v['id'] ? 'selected' : '' ?>><?= $esc($v['vendor_name'] ?? '') ?> (<?= $esc($v['vendor_type'] ?? '') ?>)</option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-3"><label class="form-label" for="mv_status_<?= (int)$r['id'] ?>">Status</label>
                <select id="mv_status_<?= (int)$r['id'] ?>" name="status" class="form-select form-select-sm" required>
                    <?php foreach (['pending', 'confirmed', 'assigned', 'completed', 'cancelled'] as $st): ?>
                        <option value="<?= $esc($st) ?>" <?= ($r['status'] ?? '') === $st ? 'selected' : '' ?>><?= $esc(ucwords($st)) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-4"><label class="form-label" for="mv_notes_<?= (int)$r['id'] ?>">Internal notes</label><input id="mv_notes_<?= (int)$r['id'] ?>" type="text" name="admin_notes" class="form-control form-control-sm" maxlength="1000" value="<?= $esc($r['admin_notes'] ?? '') ?>"></div>
            <div class="col-md-2"><button class="btn btn-sm btn-primary" type="submit">Update</button></div>
        </form>
        <?php elseif (!empty($r['admin_notes'])): ?>
            <p class="small text-muted mb-0">Notes: <?= $esc($r['admin_notes']) ?></p>
        <?php endif; ?>
    </div></div>
    <?php endforeach; ?>
</div>
