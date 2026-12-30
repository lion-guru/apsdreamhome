<?php
$associates = is_array($associates ?? null) ? $associates : [];
$totalAssociates = count($associates);
$activeAssociates = 0;
$totalEarnings = 0.0;
$totalDownline = 0;
foreach ($associates as $_a) {
    if (strtolower((string)($_a['status'] ?? 'active')) === 'active') { $activeAssociates++; }
    $totalEarnings += (float)($_a['earnings'] ?? $_a['total_earnings'] ?? 0);
    $totalDownline += (int)($_a['total_downline'] ?? $_a['downline_count'] ?? 0);
}
?>
<div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
    <div>
        <h4 class="mb-0">MLM Associates</h4>
        <p class="text-muted small mb-0">MLM associate and telecaller network members.</p>
    </div>
    <a href="<?= BASE_URL ?>/admin/mlm/associates/create" class="btn btn-primary btn-sm"><i class="fas fa-plus"></i> Add Associate</a>
</div>

<div class="row g-3 mb-3">
    <div class="col-md-3 col-6">
        <div class="card aps-cp-card h-100"><div class="card-body py-3">
            <div class="text-muted small">Total Associates</div>
            <div class="fs-4 fw-bold"><?= $totalAssociates ?></div>
        </div></div>
    </div>
    <div class="col-md-3 col-6">
        <div class="card aps-cp-card h-100"><div class="card-body py-3">
            <div class="text-muted small">Active</div>
            <div class="fs-4 fw-bold text-success"><?= $activeAssociates ?></div>
        </div></div>
    </div>
    <div class="col-md-3 col-6">
        <div class="card aps-cp-card h-100"><div class="card-body py-3">
            <div class="text-muted small">Total Downline</div>
            <div class="fs-4 fw-bold"><?= $totalDownline ?></div>
        </div></div>
    </div>
    <div class="col-md-3 col-6">
        <div class="card aps-cp-card h-100"><div class="card-body py-3">
            <div class="text-muted small">Total Earnings</div>
            <div class="fs-4 fw-bold">â‚¹<?= number_format($totalEarnings, 2) ?></div>
        </div></div>
    </div>
</div>

<div class="card aps-cp-card">
    <div class="card-header bg-white py-2">
        <div class="row g-2 align-items-center">
            <div class="col-md-5">
                <label for="mlmAssociateSearch" class="visually-hidden">Search associates</label>
                <div class="input-group input-group-sm">
                    <span class="input-group-text bg-white"><i class="fas fa-search text-muted"></i></span>
                    <input type="search" id="mlmAssociateSearch" class="form-control" placeholder="Search name, email, phone, sponsor..." autocomplete="off">
                </div>
            </div>
            <div class="col-md-3">
                <label for="mlmAssociateStatus" class="visually-hidden">Filter status</label>
                <select id="mlmAssociateStatus" class="form-select form-select-sm">
                    <option value="">All statuses</option>
                    <option value="active">Active</option>
                    <option value="inactive">Inactive</option>
                    <option value="pending">Pending</option>
                    <option value="suspended">Suspended</option>
                </select>
            </div>
            <div class="col-md-4 text-md-end">
                <small class="text-muted" id="mlmAssociateMeta">Showing <?= $totalAssociates ?> associates</small>
            </div>
        </div>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover mb-0 aps-mcards" id="mlmAssociatesTable">
                <thead class="table-light">
                    <tr>
                        <th scope="col">Name</th>
                        <th scope="col">Email</th>
                        <th scope="col">Phone</th>
                        <th scope="col">Sponsor</th>
                        <th scope="col">Level</th>
                        <th scope="col">Downline</th>
                        <th scope="col">Earnings</th>
                        <th scope="col">Status</th>
                        <th scope="col">Actions</th>
                    </tr>
                </thead>
                                <tbody>
                    <?php if (empty($associates)): ?>
                        <tr>
                            <td colspan="9" class="text-center py-5">
                                <i class="fas fa-user-plus fa-3x text-muted mb-3"></i>
                                <h5 class="text-muted">No associates found</h5>
                                <p class="text-muted mb-3">Register your first MLM associate to start building your network and tracking commissions.</p>
                                <a href="<?= BASE_URL ?>/admin/mlm/associates/create" class="btn btn-primary">
                                    <i class="fas fa-plus me-1"></i> Register Associate
                                </a>
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($associates as $a): ?>
                            <?php
                                $name = (string)($a['name'] ?? $a['full_name'] ?? '-');
                                $email = (string)($a['email'] ?? '-');
                                $phone = (string)($a['phone'] ?? $a['mobile'] ?? '-');
                                $sponsor = (string)($a['sponsor_name'] ?? $a['sponsor'] ?? 'N/A');
                                $level = (string)($a['level'] ?? 'Associate');
                                $levelKey = strtolower($level);
                                $levelClass = $levelKey === 'platinum' ? 'dark' : ($levelKey === 'gold' ? 'warning' : ($levelKey === 'silver' ? 'secondary' : ($levelKey === 'diamond' ? 'primary' : 'info')));
                                $s = strtolower((string)($a['status'] ?? 'active'));
                                $statusClass = $s === 'active' ? 'success' : ($s === 'inactive' ? 'secondary' : ($s === 'suspended' ? 'danger' : 'warning'));
                                $userId = (int)($a['user_id'] ?? $a['id'] ?? 0);
                                $downline = (int)($a['total_downline'] ?? $a['downline_count'] ?? 0);
                                $earnings = (float)($a['earnings'] ?? $a['total_earnings'] ?? 0);
                                $refCode = (string)($a['referral_code'] ?? '');
                                $search = strtolower(trim($name . ' ' . $email . ' ' . $phone . ' ' . $sponsor . ' ' . $level . ' ' . $refCode));
                            ?>
                            <tr class="mlm-associate-row" data-search="<?= htmlspecialchars($search, ENT_QUOTES, 'UTF-8') ?>" data-status="<?= htmlspecialchars($s, ENT_QUOTES, 'UTF-8') ?>">
                                <td data-label="Name">
                                    <div class="fw-semibold"><?= htmlspecialchars($name, ENT_QUOTES, 'UTF-8') ?></div>
                                    <?php if ($refCode !== ''): ?>
                                        <div class="small text-muted">Code: <?= htmlspecialchars($refCode, ENT_QUOTES, 'UTF-8') ?></div>
                                    <?php endif; ?>
                                </td>
                                <td data-label="Email"><?= htmlspecialchars($email, ENT_QUOTES, 'UTF-8') ?></td>
                                <td data-label="Phone"><?= htmlspecialchars($phone, ENT_QUOTES, 'UTF-8') ?></td>
                                <td data-label="Sponsor"><?= htmlspecialchars($sponsor, ENT_QUOTES, 'UTF-8') ?></td>
                                <td data-label="Level"><span class="badge bg-<?= $levelClass ?>"><?= htmlspecialchars(ucfirst($level), ENT_QUOTES, 'UTF-8') ?></span></td>
                                <td data-label="Downline"><?= $downline ?></td>
                                <td data-label="Earnings">â‚¹<?= number_format($earnings, 2) ?></td>
                                <td data-label="Status">
                                    <span class="badge bg-<?= $statusClass ?>"><?= htmlspecialchars(ucfirst($s), ENT_QUOTES, 'UTF-8') ?></span>
                                </td>
                                <td data-label="Actions">
                                    <a href="<?= BASE_URL ?>/admin/users/<?= $userId ?>" class="btn btn-sm btn-outline-info" title="View"><i class="fas fa-eye"></i></a>
                                    <a href="<?= BASE_URL ?>/admin/users/<?= $userId ?>/wallet" class="btn btn-sm btn-outline-success" title="Wallet"><i class="fas fa-wallet"></i></a>
                                    <a href="<?= BASE_URL ?>/admin/users/<?= $userId ?>/edit" class="btn btn-sm btn-outline-primary" title="Edit"><i class="fas fa-edit"></i></a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
(function () {
    const search = document.getElementById('mlmAssociateSearch');
    const status = document.getElementById('mlmAssociateStatus');
    const meta = document.getElementById('mlmAssociateMeta');
    const rows = Array.from(document.querySelectorAll('.mlm-associate-row'));
    const table = document.getElementById('mlmAssociatesTable');
    if (!table) return;
    let emptyRow = document.getElementById('mlmAssociateEmptyFilter');
    if (!emptyRow) {
        emptyRow = document.createElement('tr');
        emptyRow.id = 'mlmAssociateEmptyFilter';
        emptyRow.className = 'd-none';
        emptyRow.innerHTML = '<td colspan="9" class="text-center py-4 text-muted"><i class="fas fa-search me-1"></i>No associates match the current filter.</td>';
        table.querySelector('tbody').appendChild(emptyRow);
    }
    function apply() {
        const q = ((search && search.value) || '').trim().toLowerCase();
        const st = ((status && status.value) || '').trim().toLowerCase();
        let visible = 0;
        rows.forEach(function (row) {
            const hay = (row.getAttribute('data-search') || '').toLowerCase();
            const rs = (row.getAttribute('data-status') || '').toLowerCase();
            const show = (!q || hay.indexOf(q) !== -1) && (!st || rs === st);
            row.classList.toggle('d-none', !show);
            if (show) visible++;
        });
        emptyRow.classList.toggle('d-none', visible !== 0 || rows.length === 0);
        if (meta) meta.textContent = 'Showing ' + visible + ' of ' + rows.length + ' associates';
    }
    if (search) search.addEventListener('input', apply);
    if (status) status.addEventListener('change', apply);
})();
</script>
