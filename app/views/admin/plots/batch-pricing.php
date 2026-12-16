<?php
/** @var array $colonies */
/** @var array $params */
/** @var array $preview */
$colonies = $colonies ?? [];
$params = $params ?? ['colony_id' => 0, 'status' => 'available', 'mode' => 'flat', 'value' => 0];
$preview = $preview ?? [];
$base = defined('BASE_URL') ? BASE_URL : '';
$csrf = $_SESSION['csrf_token'] ?? '';
$statuses = ['available' => 'Available', 'hold' => 'Hold', 'reserved' => 'Reserved', 'booked' => 'Booked', 'sold' => 'Sold', 'all' => 'All statuses'];
?>
<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h4 class="mb-0"><i class="fas fa-tags me-2"></i>Batch Price Revision</h4>
        <a href="<?= BASE_URL ?>/admin/plots" class="btn btn-outline-secondary btn-sm"><i class="fas fa-arrow-left me-1"></i>All Plots</a>
    </div>

    <div class="card border-0 shadow-sm mb-4">
        <div class="card-body">
            <form method="GET" action="<?= BASE_URL ?>/admin/plots/batch-pricing" class="row g-3 align-items-end">
                <div class="col-md-3">
                    <label class="form-label">Colony *</label>
                    <select aria-label="Colony id" name="colony_id" class="form-select" required>
                        <option value="">Select colony</option>
                        <?php foreach ($colonies as $c): ?>
                            <option value="<?= (int)$c['id'] ?>" <?= ((int)$params['colony_id'] === (int)$c['id']) ? 'selected' : '' ?>><?= htmlspecialchars($c['name'] ?? '') ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label">Status</label>
                    <select aria-label="Status" name="status" class="form-select">
                        <?php foreach ($statuses as $k => $v): ?>
                            <option value="<?= $k ?>" <?= ((string)$params['status'] === $k) ? 'selected' : '' ?>><?= $v ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label">Adjustment</label>
                    <select aria-label="Mode" name="mode" class="form-select">
                        <option value="flat" <?= ((string)$params['mode'] === 'flat') ? 'selected' : '' ?>>+ ₹ per sq.ft</option>
                        <option value="pct" <?= ((string)$params['mode'] === 'pct') ? 'selected' : '' ?>>+ % hike</option>
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label">Value</label>
                    <input aria-label="Value" type="number" step="0.01" name="value" class="form-control" value="<?= htmlspecialchars((string)$params['value']) ?>" required>
                </div>
                <div class="col-md-2">
                    <label class="form-label">Block</label>
                    <input aria-label="Block" name="block" class="form-control" value="<?= htmlspecialchars((string)($params['block'] ?? '')) ?>" placeholder="A (blank = all)">
                </div>
                <div class="col-md-2">
                    <label class="form-label">Sector</label>
                    <input aria-label="Sector" name="sector" class="form-control" value="<?= htmlspecialchars((string)($params['sector'] ?? '')) ?>" placeholder="(blank = all)">
                </div>
                <div class="col-md-2">
                    <label class="form-label">Phase</label>
                    <input aria-label="Phase" name="phase" class="form-control" value="<?= htmlspecialchars((string)($params['phase'] ?? '')) ?>" placeholder="(blank = all)">
                </div>
                <div class="col-md-2">
                    <label class="form-label">Plot type</label>
                    <select aria-label="Plot type" name="plot_type" class="form-select">
                        <option value="">All types</option>
                        <?php foreach (['residential', 'commercial', 'industrial', 'mixed'] as $pt): ?>
                            <option value="<?= $pt ?>" <?= (string)($params['plot_type'] ?? '') === $pt ? 'selected' : '' ?>><?= ucfirst($pt) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-3">
                    <button type="submit" class="btn btn-primary"><i class="fas fa-eye me-1"></i>Preview Changes</button>
                </div>
            </form>
            <small class="text-muted">Hike applies to the BASE rate; PLC (corner/park/road) is recomputed per plot so the breakdown stays consistent. Block/Sector/Phase/Type narrow the target set (e.g. only Block A residential plots).</small>
        </div>
    </div>

    <?php if (!empty($params['colony_id']) && (float)$params['value'] != 0): ?>
    <div class="card border-0 shadow-sm">
        <div class="card-header bg-white d-flex justify-content-between align-items-center">
            <h5 class="mb-0">Preview — <?= count($preview) ?> plot(s)</h5>
            <?php if (!empty($preview)): ?>
            <form method="POST" action="<?= BASE_URL ?>/admin/plots/batch-pricing/apply" class="d-inline">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf) ?>">
                <input type="hidden" name="colony_id" value="<?= (int)$params['colony_id'] ?>">
                <input type="hidden" name="status" value="<?= htmlspecialchars((string)$params['status']) ?>">
                <input type="hidden" name="mode" value="<?= htmlspecialchars((string)$params['mode']) ?>">
                <input type="hidden" name="value" value="<?= htmlspecialchars((string)$params['value']) ?>">
                <input type="hidden" name="block" value="<?= htmlspecialchars((string)($params['block'] ?? '')) ?>">
                <input type="hidden" name="sector" value="<?= htmlspecialchars((string)($params['sector'] ?? '')) ?>">
                <input type="hidden" name="phase" value="<?= htmlspecialchars((string)($params['phase'] ?? '')) ?>">
                <input type="hidden" name="plot_type" value="<?= htmlspecialchars((string)($params['plot_type'] ?? '')) ?>">
                <button type="submit" class="btn btn-success" data-aps-confirm="Apply price revision to <?= count($preview) ?> plots? This runs in one atomic transaction.">
                    <i class="fas fa-check me-1"></i>Apply to <?= count($preview) ?> Plots
                </button>
            </form>
            <?php endif; ?>
        </div>
        <div class="card-body p-0">
            <?php if (empty($preview)): ?>
                <div class="text-center py-4 text-muted">No plots match the selected colony/status.</div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead class="table-light">
                            <tr><th scope="col">Plot</th><th scope="col" class="text-end">Old Rate</th><th scope="col" class="text-end">New Rate</th><th scope="col" class="text-end">Old Total</th><th scope="col" class="text-end">New Total</th><th scope="col" class="text-end">Diff</th></tr>
                        </thead>
                        <tbody>
                            <?php $tOld = 0; $tNew = 0; foreach ($preview as $r): $tOld += $r['old_total']; $tNew += $r['new_total']; ?>
                            <tr>
                                <td><strong><?= htmlspecialchars($r['plot_number']) ?></strong></td>
                                <td class="text-end">₹<?= number_format($r['old_pps']) ?></td>
                                <td class="text-end text-primary fw-bold">₹<?= number_format($r['new_final_pps']) ?></td>
                                <td class="text-end">₹<?= number_format($r['old_total']) ?></td>
                                <td class="text-end text-primary fw-bold">₹<?= number_format($r['new_total']) ?></td>
                                <td class="text-end <?= ($r['new_total'] - $r['old_total']) >= 0 ? 'text-success' : 'text-danger' ?>">
                                    <?= ($r['new_total'] - $r['old_total']) >= 0 ? '+' : '' ?>₹<?= number_format($r['new_total'] - $r['old_total']) ?>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                        <tfoot class="table-light">
                            <tr><th scope="col" colspan="3" class="text-end">Totals (<?= count($preview) ?> plots)</th><th scope="col" class="text-end">₹<?= number_format($tOld) ?></th><th scope="col" class="text-end">₹<?= number_format($tNew) ?></th><th scope="col" class="text-end">₹<?= number_format($tNew - $tOld) ?></th></tr>
                        </tfoot>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>
    <?php endif; ?>
</div>
