<?php
$rows = $rows ?? [];
$statusFilter = (string) ($status_filter ?? '');
$csrf = htmlspecialchars((string) ($_SESSION['csrf_token'] ?? ''), ENT_QUOTES, 'UTF-8');
$base = defined('BASE_URL') ? rtrim((string) BASE_URL, '/') : '';
$esc = static fn ($value): string => htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
$flashSuccess = $this->getFlash('success');
$flashError = $this->getFlash('error');
?>
<div class="container-fluid py-4">
    <div class="mb-4">
        <h4 class="mb-1"><i class="fas fa-calendar-check me-2 text-primary"></i>Muhurat Dates</h4>
        <p class="text-muted mb-0">Auspicious dates entered manually by this desk from traditional calendars. This system computes no panchang — customers are told to verify with their family priest/panchang before finalising.</p>
    </div>

    <?php if ($flashSuccess): ?>
        <div class="alert alert-success alert-dismissible fade show"><?= $esc($flashSuccess) ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
    <?php endif; ?>
    <?php if ($flashError): ?>
        <div class="alert alert-danger alert-dismissible fade show"><?= $esc($flashError) ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
    <?php endif; ?>

    <div class="card border-0 shadow-sm mb-4"><div class="card-body">
        <h6 class="mb-3">Add a muhurat date</h6>
        <form method="POST" action="<?= $esc($base) ?>/admin/muhurat" class="row g-2 align-items-end">
            <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
            <div class="col-md-3"><label class="form-label small mb-0" for="muhurat_date">Date</label>
                <input aria-label="Muhurat date" id="muhurat_date" type="date" name="muhurat_date" class="form-control form-control-sm" required>
            </div>
            <div class="col-md-4"><label class="form-label small mb-0" for="muhurat_label">Label</label>
                <input aria-label="Label" id="muhurat_label" type="text" name="label" class="form-control form-control-sm" maxlength="150" required placeholder="e.g. Griha Pravesh">
            </div>
            <div class="col-md-3"><label class="form-label small mb-0" for="muhurat_notes">Notes</label>
                <input aria-label="Notes" id="muhurat_notes" type="text" name="notes" class="form-control form-control-sm" maxlength="1000" placeholder="Optional">
            </div>
            <div class="col-md-2"><button type="submit" class="btn btn-primary btn-sm w-100">Add date</button></div>
        </form>
    </div></div>

    <div class="mb-3">
        <a href="<?= $esc($base) ?>/admin/muhurat" class="btn btn-sm <?= $statusFilter === '' ? 'btn-primary' : 'btn-outline-primary' ?>">All</a>
        <a href="<?= $esc($base) ?>/admin/muhurat?status=active" class="btn btn-sm <?= $statusFilter === 'active' ? 'btn-primary' : 'btn-outline-primary' ?>">Active</a>
        <a href="<?= $esc($base) ?>/admin/muhurat?status=inactive" class="btn btn-sm <?= $statusFilter === 'inactive' ? 'btn-primary' : 'btn-outline-primary' ?>">Inactive</a>
    </div>

    <?php if (empty($rows)): ?>
        <div class="alert alert-info">No muhurat dates entered yet.</div>
    <?php else: ?>
    <div class="card border-0 shadow-sm"><div class="card-body">
        <table class="table table-sm mb-0 aps-mcards">
            <thead><tr><th scope="col">Date</th><th scope="col">Label</th><th scope="col">Notes</th><th scope="col">Status</th><th scope="col">Entered</th><th scope="col">Action</th></tr></thead>
            <tbody>
            <?php foreach ($rows as $r): ?>
                <tr>
                    <td class="fw-semibold" data-label="Date"><?= $esc($r['muhurat_date'] ?? '') ?></td>
                    <td data-label="Label"><?= $esc($r['label'] ?? '') ?></td>
                    <td data-label="Notes"><?= $esc($r['notes'] ?? '—') ?></td>
                    <td data-label="Status"><span class="badge bg-<?= (int) ($r['is_active'] ?? 1) === 1 ? 'success' : 'secondary' ?>"><?= (int) ($r['is_active'] ?? 1) === 1 ? 'Active' : 'Inactive' ?></span></td>
                    <td data-label="Entered"><small class="text-muted"><?= $esc($r['created_at'] ?? '') ?></small></td>
                    <td data-label="Action">
                        <form method="POST" action="<?= $esc($base) ?>/admin/muhurat/<?= (int) $r['id'] ?>/toggle" class="d-inline">
                            <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
                            <button type="submit" class="btn btn-sm <?= (int) ($r['is_active'] ?? 1) === 1 ? 'btn-outline-secondary' : 'btn-outline-success' ?>"><?= (int) ($r['is_active'] ?? 1) === 1 ? 'Deactivate' : 'Activate' ?></button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div></div>
    <?php endif; ?>
</div>
