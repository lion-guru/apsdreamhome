<?php
$rows = $rows ?? [];
$stats = $stats ?? [];
$employees = $employees ?? [];
$csrf = htmlspecialchars((string) ($_SESSION['csrf_token'] ?? ''), ENT_QUOTES, 'UTF-8');
$base = defined('BASE_URL') ? rtrim((string) BASE_URL, '/') : '';
$esc = static fn ($v): string => htmlspecialchars((string) ($v ?? ''), ENT_QUOTES, 'UTF-8');
$flashSuccess = $this->getFlash('success');
$flashError = $this->getFlash('error');
$statusBadge = ['active' => 'success', 'returned' => 'secondary', 'lost' => 'danger', 'damaged' => 'warning', 'transferred' => 'info'];
?>
<div class="container-fluid py-4">
    <div class="mb-4">
        <h4 class="mb-1"><i class="fas fa-laptop me-2 text-primary"></i>Employee Asset Assignments</h4>
        <p class="text-muted mb-0">Laptop/phone/vehicle-style assets issued to employees. Assignment here appears in the employee's self-service "My Assets" list. (The separate FNF settlement assets register is untouched.)</p>
    </div>

    <?php if ($flashSuccess): ?>
        <div class="alert alert-success alert-dismissible fade show"><?= $esc($flashSuccess) ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
    <?php endif; ?>
    <?php if ($flashError): ?>
        <div class="alert alert-danger alert-dismissible fade show"><?= $esc($flashError) ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
    <?php endif; ?>

    <div class="row g-3 mb-4">
        <?php foreach ([['Total assignments', $stats['total'] ?? 0], ['Active', $stats['active'] ?? 0], ['Returned', $stats['returned'] ?? 0], ['Lost', $stats['lost'] ?? 0], ['Damaged', $stats['damaged'] ?? 0]] as [$label, $value]): ?>
        <div class="col-md-2 col-sm-4">
            <div class="card border-0 shadow-sm h-100"><div class="card-body text-center">
                <div class="fs-4 fw-bold"><?= number_format((float) $value) ?></div>
                <div class="small text-muted"><?= $esc($label) ?></div>
            </div></div>
        </div>
        <?php endforeach; ?>
    </div>

    <div class="card border-0 shadow-sm mb-4"><div class="card-body">
        <h6 class="mb-3">Assign an asset</h6>
        <?php if (empty($employees)): ?>
            <p class="text-muted small mb-0">No employee records available to assign to right now.</p>
        <?php else: ?>
        <form method="POST" action="<?= $esc($base) ?>/admin/asset-assignments/assign" class="row g-2 align-items-end">
            <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
            <div class="col-md-3"><label class="form-label small mb-0">Employee *</label>
                <select aria-label="Employee" name="employee_id" class="form-select form-select-sm" required>
                    <option value="">Select employee…</option>
                    <?php foreach ($employees as $e): ?>
                        <option value="<?= (int) $e['employee_id'] ?>"><?= $esc($e['employee_name'] ?? ('Employee #' . (int) $e['employee_id'])) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-2"><label class="form-label small mb-0">Type</label>
                <select aria-label="Asset type" name="asset_type" class="form-select form-select-sm">
                    <?php foreach (['laptop', 'desktop', 'phone', 'tablet', 'vehicle', 'sim', 'other'] as $t): ?><option value="<?= $esc($t) ?>"><?= $esc(ucfirst($t)) ?></option><?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-3"><label class="form-label small mb-0">Asset name *</label>
                <input aria-label="Asset name" type="text" name="asset_name" class="form-control form-control-sm" maxlength="150" required placeholder="e.g. HP Pavilion laptop">
            </div>
            <div class="col-md-2"><label class="form-label small mb-0">Serial no.</label>
                <input aria-label="Serial number" type="text" name="asset_serial" class="form-control form-control-sm" maxlength="80">
            </div>
            <div class="col-md-2"><label class="form-label small mb-0">Asset tag</label>
                <input aria-label="Asset tag" type="text" name="asset_tag" class="form-control form-control-sm" maxlength="80" placeholder="unique tag">
            </div>
            <div class="col-md-2"><label class="form-label small mb-0">Value (₹)</label>
                <input aria-label="Value" type="number" name="value" class="form-control form-control-sm" min="0" step="0.01">
            </div>
            <div class="col-md-2"><label class="form-label small mb-0">Assigned date</label>
                <input aria-label="Assigned date" type="date" name="assigned_date" class="form-control form-control-sm" value="<?= date('Y-m-d') ?>">
            </div>
            <div class="col-md-2"><label class="form-label small mb-0">Condition</label>
                <input aria-label="Condition issued" type="text" name="condition_issued" class="form-control form-control-sm" maxlength="50" value="good">
            </div>
            <div class="col-md-4"><label class="form-label small mb-0">Notes</label>
                <input aria-label="Condition notes" type="text" name="condition_notes" class="form-control form-control-sm" maxlength="1000">
            </div>
            <div class="col-md-2"><button type="submit" class="btn btn-primary btn-sm w-100">Assign asset</button></div>
        </form>
        <?php endif; ?>
    </div></div>

    <div class="d-flex justify-content-between align-items-center mb-2">
        <h6 class="mb-0">Assignments</h6>
        <form method="GET" class="d-flex gap-1">
            <select aria-label="Filter by status" name="status" class="form-select form-select-sm" onchange="this.form.submit()">
                <option value="">All statuses</option>
                <?php foreach (['active', 'returned', 'lost', 'damaged', 'transferred'] as $s): ?>
                    <option value="<?= $esc($s) ?>" <?= ($status_filter ?? '') === $s ? 'selected' : '' ?>><?= $esc(ucfirst($s)) ?></option>
                <?php endforeach; ?>
            </select>
        </form>
    </div>

    <?php if (empty($rows)): ?>
        <div class="alert alert-info">No asset assignments recorded yet.</div>
    <?php else: ?>
    <div class="card border-0 shadow-sm"><div class="table-responsive">
        <table class="table table-hover align-middle mb-0 aps-mcards">
            <thead><tr><th scope="col">Asset</th><th scope="col">Employee</th><th scope="col">Serial / Tag</th><th scope="col">Assigned</th><th scope="col">Value</th><th scope="col">Status</th><th scope="col">Action</th></tr></thead>
            <tbody>
            <?php foreach ($rows as $r): ?>
                <tr>
                    <td data-label="Asset"><strong class="small"><?= $esc($r['asset_name'] ?? '') ?></strong><br><span class="small text-muted"><?= $esc(ucfirst((string) ($r['asset_type'] ?? ''))) ?></span></td>
                    <td data-label="Employee"><?= $esc($r['employee_name'] ?? ('Employee #' . (int) ($r['employee_id'] ?? 0))) ?><?php if (!empty($r['department'])): ?><br><span class="small text-muted"><?= $esc($r['department']) ?></span><?php endif; ?></td>
                    <td class="small" data-label="Serial / Tag"><?= $esc($r['asset_serial'] ?? '—') ?><?= !empty($r['asset_tag']) ? '<br>' . $esc($r['asset_tag']) : '' ?></td>
                    <td class="small" data-label="Assigned"><?= $esc($r['assigned_date'] ?? '') ?></td>
                    <td class="small" data-label="Value"><?= !empty($r['value']) ? '₹' . number_format((float) $r['value'], 2) : '—' ?></td>
                    <td data-label="Status"><span class="badge bg-<?= $statusBadge[$r['status'] ?? ''] ?? 'secondary' ?>"><?= $esc(ucwords((string) ($r['status'] ?? ''))) ?></span></td>
                    <td data-label="Action">
                        <?php if (($r['status'] ?? '') === 'active'): ?>
                        <form method="POST" action="<?= $esc($base) ?>/admin/asset-assignments/<?= (int) $r['id'] ?>/return" class="d-flex gap-1" onsubmit="return confirm('Mark this asset as returned?');">
                            <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
                            <input aria-label="Condition on return" type="text" name="condition_returned" class="form-control form-control-sm" style="width:110px" maxlength="50" value="good">
                            <button type="submit" class="btn btn-outline-secondary btn-sm">Return</button>
                        </form>
                        <?php else: ?>
                            <span class="text-muted small">—</span>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div></div>
    <?php endif; ?>
</div>
