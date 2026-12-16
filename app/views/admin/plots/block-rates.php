<?php
/** @var array $colonies */
/** @var array $rules */
/** @var int $filter_colony_id */
/** @var int $apply_colony_id */
/** @var string $apply_status */
/** @var array|null $preview */
$colonies = $colonies ?? [];
$rules = $rules ?? [];
$filterColonyId = (int) ($filter_colony_id ?? 0);
$applyColonyId = (int) ($apply_colony_id ?? 0);
$applyStatus = (string) ($apply_status ?? 'available');
$preview = $preview ?? null;
$base = defined('BASE_URL') ? BASE_URL : '';
$csrf = htmlspecialchars($_SESSION['csrf_token'] ?? '', ENT_QUOTES, 'UTF-8');
$plotTypes = ['any' => 'Any type', 'residential' => 'Residential', 'commercial' => 'Commercial', 'industrial' => 'Industrial', 'mixed' => 'Mixed'];
$statuses = ['available' => 'Available', 'hold' => 'Hold', 'reserved' => 'Reserved', 'booked' => 'Booked', 'sold' => 'Sold', 'all' => 'All statuses'];
?>
<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
        <div>
            <h4 class="mb-1"><i class="fas fa-layer-group me-2 text-primary"></i>Block Rate Card</h4>
            <p class="text-muted mb-0">Level-2 rates: block / sector / phase / plot type over the colony base. PLC (corner, park, road, commercial) applies on top. Most specific active rule wins.</p>
        </div>
        <div class="d-flex gap-2">
            <a href="<?= $base ?>/admin/plots/batch-pricing" class="btn btn-outline-secondary btn-sm"><i class="fas fa-tags me-1"></i>Batch pricing</a>
            <a href="<?= $base ?>/admin/plots/pricing-rules" class="btn btn-outline-secondary btn-sm"><i class="fas fa-percent me-1"></i>PLC rules</a>
            <a href="<?= $base ?>/admin/plots" class="btn btn-outline-secondary btn-sm"><i class="fas fa-arrow-left me-1"></i>All plots</a>
        </div>
    </div>

    <?php foreach (['success' => 'success', 'error' => 'danger', 'info' => 'info'] as $key => $cls): ?>
        <?php if (!empty($_SESSION[$key])): ?>
            <div class="alert alert-<?= $cls ?> alert-dismissible fade show"><?= htmlspecialchars((string) $_SESSION[$key]); unset($_SESSION[$key]); ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
        <?php endif; ?>
    <?php endforeach; ?>

    <div class="card border-0 shadow-sm mb-4">
        <div class="card-header bg-white fw-bold">Add rate rule</div>
        <div class="card-body">
            <form method="POST" action="<?= $base ?>/admin/plots/block-rates/store" class="row g-2 align-items-end">
                <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
                <div class="col-md-3">
                    <label class="form-label">Colony *</label>
                    <select aria-label="Colony" name="colony_id" class="form-select" required>
                        <option value="">Select colony</option>
                        <?php foreach ($colonies as $c): ?>
                            <option value="<?= (int) $c['id'] ?>" <?= $filterColonyId === (int) $c['id'] ? 'selected' : '' ?>><?= htmlspecialchars($c['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-2"><label class="form-label">Block</label><input aria-label="Block" name="block" class="form-control" maxlength="20" placeholder="A (blank = all)"></div>
                <div class="col-md-2"><label class="form-label">Sector</label><input aria-label="Sector" name="sector" class="form-control" maxlength="20" placeholder="(blank = all)"></div>
                <div class="col-md-2"><label class="form-label">Phase</label><input aria-label="Phase" name="phase" class="form-control" maxlength="50" placeholder="(blank = all)"></div>
                <div class="col-md-3">
                    <label class="form-label">Plot type</label>
                    <select aria-label="Plot type" name="plot_type" class="form-select">
                        <?php foreach ($plotTypes as $k => $v): ?><option value="<?= $k ?>"><?= $v ?></option><?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-2"><label class="form-label">Rate/sq.ft *</label><input aria-label="Rate" type="number" step="0.01" min="0.01" name="rate_per_sqft" class="form-control" required></div>
                <div class="col-md-2"><label class="form-label">Effective from</label><input aria-label="Effective from" type="date" name="effective_from" class="form-control"></div>
                <div class="col-md-2"><label class="form-label">Effective to</label><input aria-label="Effective to" type="date" name="effective_to" class="form-control"></div>
                <div class="col-md-2"><label class="form-label">Notes</label><input aria-label="Notes" name="notes" class="form-control" maxlength="255"></div>
                <div class="col-md-2">
                    <div class="form-check mb-2"><input class="form-check-input" type="checkbox" name="is_active" value="1" id="cbrActive" checked><label class="form-check-label" for="cbrActive">Active</label></div>
                </div>
                <div class="col-md-2"><button class="btn btn-primary w-100" type="submit"><i class="fas fa-plus me-1"></i>Add rule</button></div>
            </form>
        </div>
    </div>

    <div class="card border-0 shadow-sm mb-4">
        <div class="card-header bg-white d-flex justify-content-between align-items-center flex-wrap gap-2">
            <span class="fw-bold">Rate rules (<?= count($rules) ?>)</span>
            <form method="GET" action="<?= $base ?>/admin/plots/block-rates" class="d-flex gap-2">
                <select aria-label="Filter colony" name="colony_id" class="form-select form-select-sm">
                    <option value="">All colonies</option>
                    <?php foreach ($colonies as $c): ?>
                        <option value="<?= (int) $c['id'] ?>" <?= $filterColonyId === (int) $c['id'] ? 'selected' : '' ?>><?= htmlspecialchars($c['name']) ?></option>
                    <?php endforeach; ?>
                </select>
                <button class="btn btn-sm btn-outline-primary" type="submit">Filter</button>
            </form>
        </div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light"><tr><th scope="col">Colony</th><th scope="col">Block/Sector/Phase</th><th scope="col">Type</th><th scope="col" class="text-end">Rate</th><th scope="col">Effective</th><th scope="col">Active</th><th scope="col" class="text-end">Actions</th></tr></thead>
                <tbody>
                <?php if (empty($rules)): ?>
                    <tr><td colspan="7" class="text-center text-muted py-4">No rate rules yet — add one above.</td></tr>
                <?php endif; ?>
                <?php foreach ($rules as $r): $rid = (int) $r['id']; ?>
                    <tr>
                        <td><?= htmlspecialchars($r['colony_name'] ?? ('#' . (int) $r['colony_id'])) ?></td>
                        <td><?= htmlspecialchars(trim(implode(' / ', array_filter([$r['block'], $r['sector'], $r['phase']]))) ?: 'All') ?></td>
                        <td><?= htmlspecialchars($plotTypes[$r['plot_type']] ?? $r['plot_type']) ?></td>
                        <td class="text-end fw-bold">₹<?= number_format((float) $r['rate_per_sqft'], 2) ?></td>
                        <td><small class="text-muted"><?= htmlspecialchars(($r['effective_from'] ?: '-') . ' → ' . ($r['effective_to'] ?: '-')) ?></small></td>
                        <td><?= !empty($r['is_active']) ? '<span class="badge bg-success">Yes</span>' : '<span class="badge bg-secondary">No</span>' ?></td>
                        <td class="text-end">
                            <button class="btn btn-sm btn-outline-primary" type="button" data-bs-toggle="collapse" data-bs-target="#editRule<?= $rid ?>"><i class="fas fa-edit"></i></button>
                            <form method="POST" action="<?= $base ?>/admin/plots/block-rates/<?= $rid ?>/delete" class="d-inline" onsubmit="return confirm('Delete this rate rule?')">
                                <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
                                <button class="btn btn-sm btn-outline-danger" type="submit"><i class="fas fa-trash"></i></button>
                            </form>
                        </td>
                    </tr>
                    <tr class="collapse" id="editRule<?= $rid ?>">
                        <td colspan="7" class="bg-light">
                            <form method="POST" action="<?= $base ?>/admin/plots/block-rates/<?= $rid ?>/update" class="row g-2 align-items-end">
                                <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
                                <div class="col-md-2"><label class="form-label">Block</label><input aria-label="Block" name="block" value="<?= htmlspecialchars($r['block']) ?>" class="form-control form-control-sm"></div>
                                <div class="col-md-2"><label class="form-label">Sector</label><input aria-label="Sector" name="sector" value="<?= htmlspecialchars($r['sector']) ?>" class="form-control form-control-sm"></div>
                                <div class="col-md-2"><label class="form-label">Phase</label><input aria-label="Phase" name="phase" value="<?= htmlspecialchars($r['phase']) ?>" class="form-control form-control-sm"></div>
                                <div class="col-md-2"><label class="form-label">Type</label>
                                    <select aria-label="Plot type" name="plot_type" class="form-select form-select-sm">
                                        <?php foreach ($plotTypes as $k => $v): ?><option value="<?= $k ?>" <?= $r['plot_type'] === $k ? 'selected' : '' ?>><?= $v ?></option><?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="col-md-2"><label class="form-label">Rate/sq.ft</label><input aria-label="Rate" type="number" step="0.01" min="0.01" name="rate_per_sqft" value="<?= htmlspecialchars((string) $r['rate_per_sqft']) ?>" class="form-control form-control-sm" required></div>
                                <div class="col-md-2"><label class="form-label">From</label><input aria-label="From" type="date" name="effective_from" value="<?= htmlspecialchars((string) ($r['effective_from'] ?? '')) ?>" class="form-control form-control-sm"></div>
                                <div class="col-md-2"><label class="form-label">To</label><input aria-label="To" type="date" name="effective_to" value="<?= htmlspecialchars((string) ($r['effective_to'] ?? '')) ?>" class="form-control form-control-sm"></div>
                                <div class="col-md-3"><label class="form-label">Notes</label><input aria-label="Notes" name="notes" value="<?= htmlspecialchars((string) ($r['notes'] ?? '')) ?>" class="form-control form-control-sm"></div>
                                <input type="hidden" name="colony_id" value="<?= (int) $r['colony_id'] ?>">
                                <div class="col-md-2"><div class="form-check"><input class="form-check-input" type="checkbox" name="is_active" value="1" id="editActive<?= $rid ?>" <?= !empty($r['is_active']) ? 'checked' : '' ?>><label class="form-check-label" for="editActive<?= $rid ?>">Active</label></div></div>
                                <div class="col-md-2"><button class="btn btn-sm btn-primary w-100" type="submit">Save</button></div>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div class="card border-0 shadow-sm">
        <div class="card-header bg-white fw-bold">Apply rates to plots <small class="text-muted fw-normal">(preview first, then one audited transaction)</small></div>
        <div class="card-body">
            <form method="GET" action="<?= $base ?>/admin/plots/block-rates" class="row g-2 align-items-end mb-3">
                <div class="col-md-4">
                    <label class="form-label">Colony *</label>
                    <select aria-label="Apply colony" name="apply_colony_id" class="form-select" required>
                        <option value="">Select colony</option>
                        <?php foreach ($colonies as $c): ?>
                            <option value="<?= (int) $c['id'] ?>" <?= $applyColonyId === (int) $c['id'] ? 'selected' : '' ?>><?= htmlspecialchars($c['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label">Status</label>
                    <select aria-label="Apply status" name="apply_status" class="form-select">
                        <?php foreach ($statuses as $k => $v): ?><option value="<?= $k ?>" <?= $applyStatus === $k ? 'selected' : '' ?>><?= $v ?></option><?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-3"><button class="btn btn-outline-primary" type="submit"><i class="fas fa-eye me-1"></i>Preview</button></div>
            </form>

            <?php if (is_array($preview)): ?>
                <p class="mb-2">
                    <span class="badge bg-primary"><?= count($preview['rows']) ?> plot(s) to update</span>
                    <span class="badge bg-secondary"><?= (int) $preview['unchanged'] ?> unchanged</span>
                    <span class="badge bg-warning text-dark"><?= (int) $preview['skipped_no_rule'] ?> without a matching rule (skipped)</span>
                </p>
                <?php if (!empty($preview['rows'])): ?>
                    <div class="table-responsive mb-3">
                        <table class="table table-sm table-hover align-middle mb-0">
                            <thead class="table-light"><tr><th scope="col">Plot</th><th scope="col">Block</th><th scope="col">Rule</th><th scope="col" class="text-end">Old rate</th><th scope="col" class="text-end">New rate</th><th scope="col" class="text-end">Old total</th><th scope="col" class="text-end">New total</th></tr></thead>
                            <tbody>
                            <?php foreach ($preview['rows'] as $p): ?>
                                <tr>
                                    <td><strong><?= htmlspecialchars($p['plot_number']) ?></strong></td>
                                    <td><?= htmlspecialchars($p['block']) ?></td>
                                    <td><small><?= htmlspecialchars('# ' . $p['rule_id'] . ' ' . $p['rule_label']) ?></small></td>
                                    <td class="text-end">₹<?= number_format($p['old_base']) ?></td>
                                    <td class="text-end text-primary fw-bold">₹<?= number_format($p['new_base']) ?></td>
                                    <td class="text-end">₹<?= number_format($p['old_total']) ?></td>
                                    <td class="text-end text-primary fw-bold">₹<?= number_format($p['new_total']) ?></td>
                                </tr>
                            <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    <form method="POST" action="<?= $base ?>/admin/plots/block-rates/apply" onsubmit="return confirm('Apply block rates to these plots? One atomic transaction with price-history audit.')">
                        <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
                        <input type="hidden" name="apply_colony_id" value="<?= $applyColonyId ?>">
                        <input type="hidden" name="apply_status" value="<?= htmlspecialchars($applyStatus) ?>">
                        <button class="btn btn-success" type="submit"><i class="fas fa-check me-1"></i>Apply to <?= count($preview['rows']) ?> plots</button>
                    </form>
                <?php endif; ?>
            <?php endif; ?>
        </div>
    </div>
</div>
