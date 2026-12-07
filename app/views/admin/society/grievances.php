<?php
$rows = $rows ?? [];
$colonies = $colonies ?? [];
$statuses = $statuses ?? [];
$csrf = htmlspecialchars($_SESSION['csrf_token'] ?? '');
$base = defined('BASE_URL') ? rtrim(BASE_URL, '/') : '';
$prioCls = ['emergency' => 'danger', 'high' => 'warning text-dark', 'medium' => 'info', 'low' => 'secondary'];
?>
<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
        <div>
            <h4 class="mb-1"><i class="fas fa-triangle-exclamation me-2 text-primary"></i>Society Grievances</h4>
            <p class="text-muted mb-0">Resident-reported colony issues with SLA deadlines. Open items surface first.</p>
        </div>
        <form method="GET" action="<?= $base ?>/admin/society/grievances" class="d-flex gap-2">
            <select aria-label="Status filter" name="status" class="form-select form-select-sm">
                <option value="">All statuses</option>
                <?php foreach ($statuses as $s): ?>
                    <option value="<?= htmlspecialchars($s) ?>" <?= ($status_filter ?? '') === $s ? 'selected' : '' ?>><?= htmlspecialchars(ucwords(str_replace('_', ' ', $s))) ?></option>
                <?php endforeach; ?>
            </select>
            <select aria-label="Colony filter" name="colony_id" class="form-select form-select-sm">
                <option value="">All colonies</option>
                <?php foreach ($colonies as $c): ?>
                    <option value="<?= (int)$c['id'] ?>" <?= (int)($colony_filter ?? 0) === (int)$c['id'] ? 'selected' : '' ?>><?= htmlspecialchars($c['name'] ?? '') ?></option>
                <?php endforeach; ?>
            </select>
            <button class="btn btn-primary btn-sm" type="submit">Filter</button>
        </form>
    </div>

    <?php if ($flashSuccess = $this->getFlash('success')): ?>
        <div class="alert alert-success alert-dismissible fade show"><?= htmlspecialchars((string) $flashSuccess, ENT_QUOTES, 'UTF-8') ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
    <?php endif; ?>
    <?php if ($flashError = $this->getFlash('error')): ?>
        <div class="alert alert-danger alert-dismissible fade show"><?= htmlspecialchars((string) $flashError, ENT_QUOTES, 'UTF-8') ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
    <?php endif; ?>

    <?php if (empty($rows)): ?>
        <div class="alert alert-info">No grievances at this filter.</div>
    <?php endif; ?>

    <?php foreach ($rows as $r): ?>
    <div class="card border-0 shadow-sm mb-3"><div class="card-body">
        <div class="d-flex justify-content-between flex-wrap gap-2">
            <strong><?= htmlspecialchars($r['title'] ?? '') ?></strong>
            <span>
                <span class="badge bg-<?= $prioCls[strtolower((string)($r['priority'] ?? 'medium'))] ?? 'secondary' ?>"><?= htmlspecialchars($r['priority'] ?? 'medium') ?></span>
                <span class="badge bg-secondary"><?= htmlspecialchars(str_replace('_', ' ', (string)($r['status'] ?? 'open'))) ?></span>
            </span>
        </div>
        <p class="small mb-1 mt-1"><?= htmlspecialchars(mb_substr((string)($r['description'] ?? ''), 0, 300)) ?></p>
        <small class="text-muted">
            <code><?= htmlspecialchars($r['ticket_token'] ?? '') ?></code> ·
            <?= htmlspecialchars($r['colony_name'] ?? '-') ?> ·
            <?= htmlspecialchars($r['customer_name'] ?? 'Resident') ?> ·
            SLA <?= htmlspecialchars($r['sla_deadline'] ?? '—') ?> ·
            raised <?= htmlspecialchars($r['created_at'] ?? '') ?>
        </small>

        <form method="POST" action="<?= $base ?>/admin/society/grievances/<?= (int)$r['id'] ?>/update" class="row g-2 mt-2 align-items-end">
            <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
            <div class="col-md-2"><label class="form-label small mb-0">Status</label>
                <select aria-label="Status" name="status" class="form-select form-select-sm">
                    <?php foreach ($statuses as $s): ?><option value="<?= htmlspecialchars($s) ?>" <?= ($r['status'] ?? '') === $s ? 'selected' : '' ?>><?= htmlspecialchars(ucwords(str_replace('_', ' ', $s))) ?></option><?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-2"><label class="form-label small mb-0">Contractor</label><input aria-label="Contractor name" type="text" name="assigned_contractor_name" class="form-control form-control-sm" maxlength="150" value="<?= htmlspecialchars($r['assigned_contractor_name'] ?? '') ?>"></div>
            <div class="col-md-2"><label class="form-label small mb-0">Contact</label><input aria-label="Contractor contact" type="text" name="assigned_contact" class="form-control form-control-sm" maxlength="20" value="<?= htmlspecialchars($r['assigned_contact'] ?? '') ?>"></div>
            <div class="col-md-2"><label class="form-label small mb-0">Est. cost ₹</label><input aria-label="Estimated cost" type="number" step="any" min="0" name="estimated_cost" class="form-control form-control-sm" value="<?= htmlspecialchars((string)($r['estimated_cost'] ?? '0')) ?>"></div>
            <div class="col-md-3"><label class="form-label small mb-0">Resolution notes</label><input aria-label="Resolution notes" type="text" name="resolution_notes" class="form-control form-control-sm" maxlength="2000" value="<?= htmlspecialchars($r['resolution_notes'] ?? '') ?>"></div>
            <div class="col-md-1"><button class="btn btn-sm btn-primary w-100" type="submit">Save</button></div>
        </form>
    </div></div>
    <?php endforeach; ?>
</div>
