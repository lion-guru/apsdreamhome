<?php
$items = $items ?? [];
$employees = $employees ?? [];
$stats = $stats ?? ['total' => 0, 'available' => 0, 'assigned' => 0, 'maintenance' => 0];
$base = BASE_URL ?? '';
$csrf = htmlspecialchars($_SESSION['csrf_token'] ?? '');
$canManage = !empty($can_manage);
$statusBadge = [
    'available' => 'bg-success',
    'assigned' => 'bg-primary',
    'maintenance' => 'bg-warning text-dark',
    'retired' => 'bg-dark',
];
?>
<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
        <div>
            <h4 class="mb-1"><i class="fas fa-toolbox me-2 text-primary"></i>Equipment Inventory</h4>
            <p class="text-muted mb-0"><?= $canManage ? 'Tenant inventory — add, assign and track returns' : 'Equipment issued to you' ?></p>
        </div>
        <div class="d-flex gap-2 flex-wrap">
            <span class="badge bg-secondary fs-6"><?= (int) $stats['total'] ?> Total</span>
            <span class="badge bg-success fs-6"><?= (int) $stats['available'] ?> Available</span>
            <span class="badge bg-primary fs-6"><?= (int) $stats['assigned'] ?> Assigned</span>
            <span class="badge bg-warning text-dark fs-6"><?= (int) $stats['maintenance'] ?> Maintenance</span>
        </div>
    </div>

    <?php if ($canManage): ?>
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header fw-bold"><i class="fas fa-plus me-2 text-primary"></i>Add equipment</div>
            <div class="card-body">
                <form method="POST" action="<?= $base ?>/employee/equipment/store" class="row g-2 align-items-end">
                    <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
                    <div class="col-md-3">
                        <label class="form-label small mb-1" for="eq-name">Name *</label>
                        <input type="text" id="eq-name" name="name" class="form-control form-control-sm" required maxlength="150" placeholder="e.g. Measuring tape, tablet">
                    </div>
                    <div class="col-md-2">
                        <label class="form-label small mb-1" for="eq-category">Category</label>
                        <input type="text" id="eq-category" name="category" class="form-control form-control-sm" maxlength="80" placeholder="Survey, IT, Safety…">
                    </div>
                    <div class="col-md-2">
                        <label class="form-label small mb-1" for="eq-serial">Serial no</label>
                        <input type="text" id="eq-serial" name="serial_no" class="form-control form-control-sm" maxlength="80">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small mb-1" for="eq-notes">Condition notes</label>
                        <input type="text" id="eq-notes" name="condition_notes" class="form-control form-control-sm" maxlength="255">
                    </div>
                    <div class="col-md-2">
                        <button type="submit" class="btn btn-primary btn-sm w-100"><i class="fas fa-plus me-1"></i>Add</button>
                    </div>
                </form>
            </div>
        </div>
    <?php endif; ?>

    <div class="card border-0 shadow-sm">
        <div class="card-body p-0">
            <?php if (empty($items)): ?>
                <div class="text-center text-muted py-4"><?= $canManage ? 'No equipment in inventory yet — add the first item above.' : 'No equipment is currently issued to you.' ?></div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead>
                            <tr>
                                <th>Equipment</th>
                                <th>Serial</th>
                                <th>Status</th>
                                <th>Issued to</th>
                                <th>Since</th>
                                <?php if ($canManage): ?><th>Assign to</th><?php endif; ?>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php foreach ($items as $it): ?>
                            <?php $iid = (int) ($it['id'] ?? 0); ?>
                            <tr>
                                <td>
                                    <div class="fw-bold"><?= htmlspecialchars($it['name'] ?? '—') ?></div>
                                    <?php if (!empty($it['category'])): ?>
                                        <div class="text-muted small"><?= htmlspecialchars($it['category']) ?></div>
                                    <?php endif; ?>
                                    <?php if (!empty($it['condition_notes'])): ?>
                                        <div class="text-muted small"><?= htmlspecialchars($it['condition_notes']) ?></div>
                                    <?php endif; ?>
                                </td>
                                <td><?= htmlspecialchars($it['serial_no'] ?? '—') ?></td>
                                <td><span class="badge <?= $statusBadge[$it['status'] ?? 'available'] ?? 'bg-secondary' ?>"><?= htmlspecialchars(str_replace('_', ' ', $it['status'] ?? 'available')) ?></span></td>
                                <td><?= htmlspecialchars($it['employee_name'] ?? '—') ?></td>
                                <td><?= !empty($it['assigned_at']) ? htmlspecialchars(date('d M Y', strtotime($it['assigned_at']))) : '—' ?></td>
                                <?php if ($canManage): ?>
                                    <td>
                                        <?php if (($it['status'] ?? '') === 'available'): ?>
                                            <form method="POST" action="<?= $base ?>/employee/equipment/<?= $iid ?>/assign" class="d-flex gap-1">
                                                <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
                                                <select name="employee_id" class="form-select form-select-sm" required>
                                                    <option value="">Select employee</option>
                                                    <?php foreach ($employees as $emp): ?>
                                                        <option value="<?= (int) $emp['id'] ?>"><?= htmlspecialchars($emp['name'] ?? ('Employee #' . (int) $emp['id'])) ?></option>
                                                    <?php endforeach; ?>
                                                </select>
                                                <button type="submit" class="btn btn-primary btn-sm">Assign</button>
                                            </form>
                                        <?php else: ?>
                                            <span class="text-muted small">—</span>
                                        <?php endif; ?>
                                    </td>
                                <?php endif; ?>
                                <td>
                                    <?php if (($it['status'] ?? '') === 'assigned'): ?>
                                        <form method="POST" action="<?= $base ?>/employee/equipment/<?= $iid ?>/return" onsubmit="return confirm('Mark this equipment as returned?')">
                                            <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
                                            <button type="submit" class="btn btn-outline-success btn-sm"><i class="fas fa-rotate-left me-1"></i>Return</button>
                                        </form>
                                    <?php else: ?>
                                        <span class="text-muted small">—</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>
