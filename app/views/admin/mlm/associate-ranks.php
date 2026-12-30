<?php
/** @var array $associates */
/** @var array $rankBenefits */
$associates = is_array($associates ?? null) ? $associates : [];
$rankBenefits = is_array($rankBenefits ?? null) ? $rankBenefits : [];
$csrf_token = $csrf_token ?? '';
$base = defined('BASE_URL') ? BASE_URL : '';
$totalAssociates = count($associates);
$activeCount = 0;
foreach ($associates as $_a) { if (strtolower((string)($_a['status'] ?? '')) === 'active') { $activeCount++; } }
?>
<div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
    <div>
        <h4 class="mb-0"><i class="fas fa-trophy me-2 text-warning"></i>Associate Ranks</h4>
        <p class="text-muted small mb-0">Rank progress and promotion eligibility for associates.</p>
    </div>
    <div class="d-flex gap-2 flex-wrap">
        <form method="POST" action="<?= htmlspecialchars((string)$base, ENT_QUOTES, 'UTF-8') ?>/admin/mlm/associate-ranks/promote-all" class="d-inline" data-aps-confirm="Run automatic rank promotions for all associates?">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars((string)$csrf_token, ENT_QUOTES, 'UTF-8') ?>">
            <button type="submit" class="btn btn-sm btn-success"><i class="fas fa-play me-1"></i>Run Promotions</button>
        </form>
        <a href="<?= htmlspecialchars((string)$base, ENT_QUOTES, 'UTF-8') ?>/admin/mlm/rank-benefits" class="btn btn-sm btn-outline-secondary">View Rank Benefits</a>
    </div>
</div>

<div class="row g-3 mb-3">
    <div class="col-md-4 col-6">
        <div class="card aps-cp-card h-100"><div class="card-body py-3">
            <div class="text-muted small">Associates listed</div>
            <div class="fs-4 fw-bold"><?= $totalAssociates ?></div>
        </div></div>
    </div>
    <div class="col-md-4 col-6">
        <div class="card aps-cp-card h-100"><div class="card-body py-3">
            <div class="text-muted small">Active</div>
            <div class="fs-4 fw-bold text-success"><?= $activeCount ?></div>
        </div></div>
    </div>
    <div class="col-md-4 col-12">
        <div class="card aps-cp-card h-100"><div class="card-body py-3">
            <div class="text-muted small">Rank benefits configured</div>
            <div class="fs-4 fw-bold"><?= count($rankBenefits) ?></div>
        </div></div>
    </div>
</div>

<div class="card aps-cp-card mb-4">
    <div class="card-header bg-white py-2">
        <div class="row g-2 align-items-center">
            <div class="col-md-6">
                <label for="rankSearch" class="visually-hidden">Search associates</label>
                <div class="input-group input-group-sm">
                    <span class="input-group-text bg-white"><i class="fas fa-search text-muted"></i></span>
                    <input type="search" id="rankSearch" class="form-control" placeholder="Search name, email, rank..." autocomplete="off">
                </div>
            </div>
            <div class="col-md-6 text-md-end">
                <small class="text-muted" id="rankMeta">Showing <?= $totalAssociates ?> associates</small>
            </div>
        </div>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive"><table class="table table-hover m-0" id="rankTable">
            <thead class="table-light">
                <tr>
                    <th scope="col">#</th>
                    <th scope="col">Name</th>
                    <th scope="col">Email</th>
                    <th scope="col">Current Rank</th>
                    <th scope="col">Next Rank</th>
                    <th scope="col">Legs</th>
                    <th scope="col">Lifetime Sales</th>
                    <th scope="col">Progress</th>
                    <th scope="col">Status</th>
                    <th scope="col">Action</th>
                </tr>
            </thead>
                        <tbody>
                <?php if (empty($associates)): ?>
                    <tr><td colspan="10" class="text-center py-4 text-muted">No associates found.</td></tr>
                <?php else: foreach ($associates as $a):
                    $curRank = (string)($a['level'] ?? 'associate');
                    $color = '#94a3b8';
                    $icon = 'fa-user';
                    foreach ($rankBenefits as $rb) {
                        if ((string)($rb['rank_name'] ?? '') === $curRank) {
                            $color = (string)($rb['color_code'] ?? '#94a3b8');
                            $icon = (string)($rb['badge_icon'] ?? 'fa-user');
                            break;
                        }
                    }
                    $name = (string)($a['name'] ?? ('#' . ($a['user_id'] ?? '')));
                    $email = (string)($a['email'] ?? '-');
                    $nextRank = (string)($a['next_rank'] ?? '-');
                    $pct = max(0.0, min(100.0, (float)($a['progress_pct'] ?? 0)));
                    $status = strtolower((string)($a['status'] ?? ''));
                    $statusClass = $status === 'active' ? 'success' : ($status === 'inactive' ? 'secondary' : 'warning');
                    $search = strtolower(trim($name . ' ' . $email . ' ' . $curRank . ' ' . $nextRank . ' ' . $status));
                ?>
                    <tr class="rank-row" data-search="<?= htmlspecialchars($search, ENT_QUOTES, 'UTF-8') ?>">
                        <td><?= (int)($a['id'] ?? 0) ?></td>
                        <td><?= htmlspecialchars($name, ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= htmlspecialchars($email, ENT_QUOTES, 'UTF-8') ?></td>
                        <td>
                            <span class="badge" style="background: <?= htmlspecialchars($color, ENT_QUOTES, 'UTF-8') ?>; color:#fff;">
                                <i class="fas <?= htmlspecialchars($icon, ENT_QUOTES, 'UTF-8') ?> me-1"></i>
                                <?= htmlspecialchars(ucfirst($curRank), ENT_QUOTES, 'UTF-8') ?>
                            </span>
                        </td>
                        <td><?= htmlspecialchars($nextRank !== '-' ? ucfirst($nextRank) : '-', ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= (int)($a['leg_count'] ?? 0) ?></td>
                        <td>â‚¹<?= number_format((float)($a['lifetime_sales'] ?? 0)) ?></td>
                        <td>
                            <div class="progress" style="min-width: 110px; height: 10px;">
                                <div class="progress-bar bg-success" role="progressbar" style="width: <?= $pct ?>%;" aria-valuenow="<?= number_format($pct, 1, '.', '') ?>" aria-valuemin="0" aria-valuemax="100"></div>
                            </div>
                            <small class="text-muted"><?= number_format($pct, 1) ?>%</small>
                        </td>
                        <td>
                            <span class="badge bg-<?= $statusClass ?>">
                                <?= htmlspecialchars($status !== '' ? ucfirst($status) : '-', ENT_QUOTES, 'UTF-8') ?>
                            </span>
                        </td>
                        <td>
                            <a class="btn btn-sm btn-outline-primary" href="<?= htmlspecialchars((string)$base, ENT_QUOTES, 'UTF-8') ?>/admin/mlm/associate-ranks/<?= (int)($a['id'] ?? 0) ?>" title="View rank detail">
                                <i class="fas fa-eye"></i>
                            </a>
                        </td>
                    </tr>
                <?php endforeach; endif; ?>
            </tbody>
        </table></div>
    </div>
</div>

<script>
(function () {
    const input = document.getElementById('rankSearch');
    const meta = document.getElementById('rankMeta');
    const rows = Array.from(document.querySelectorAll('.rank-row'));
    const tbody = document.querySelector('#rankTable tbody');
    if (!tbody) return;
    let emptyRow = document.getElementById('rankEmptyFilter');
    if (!emptyRow) {
        emptyRow = document.createElement('tr');
        emptyRow.id = 'rankEmptyFilter';
        emptyRow.className = 'd-none';
        emptyRow.innerHTML = '<td colspan="10" class="text-center py-4 text-muted">No associates match the current search.</td>';
        tbody.appendChild(emptyRow);
    }
    function apply() {
        const q = ((input && input.value) || '').trim().toLowerCase();
        let visible = 0;
        rows.forEach(function (row) {
            const hay = (row.getAttribute('data-search') || '').toLowerCase();
            const show = !q || hay.indexOf(q) !== -1;
            row.classList.toggle('d-none', !show);
            if (show) visible++;
        });
        emptyRow.classList.toggle('d-none', visible !== 0 || rows.length === 0);
        if (meta) meta.textContent = 'Showing ' + visible + ' of ' + rows.length + ' associates';
    }
    if (input) input.addEventListener('input', apply);
})();
</script>
