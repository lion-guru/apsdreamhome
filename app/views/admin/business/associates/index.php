<div class="container-fluid px-4">
    <?php
    $associates = is_array($associates ?? null) ? $associates : [];
    $filters = is_array($filters ?? null) ? $filters : [];
    $pagination = is_array($pagination ?? null) ? $pagination : [];
    $q = trim((string)($filters['search'] ?? ''));
    $statusFilter = trim((string)($filters['status'] ?? ''));
    $total = (int)($pagination['total'] ?? count($associates));
    $currentPage = max(1, (int)($pagination['current_page'] ?? 1));
    $lastPage = max(1, (int)($pagination['last_page'] ?? 1));
    $perPage = max(1, (int)($pagination['per_page'] ?? 20));
    $pageActive = 0;
    foreach ($associates as $_a) { if (strtolower((string)($_a['status'] ?? '')) === 'active') { $pageActive++; } }
    $baseUrl = BASE_URL . '/admin/business/associates';
    $qs = static function (array $overrides = []) use ($q, $statusFilter): string {
        $params = array_filter([
            'q' => $q !== '' ? $q : null,
            'status' => $statusFilter !== '' ? $statusFilter : null,
        ], static fn($v) => $v !== null && $v !== '');
        foreach ($overrides as $k => $v) {
            if ($v === null || $v === '') { unset($params[$k]); } else { $params[$k] = $v; }
        }
        $built = http_build_query($params);
        return $built !== '' ? ('?' . $built) : '';
    };
    ?>
    <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
        <div>
            <h4 class="mb-0"><i class="fas fa-users text-primary me-2"></i>Business Associates</h4>
            <p class="text-muted small mb-0">Business associate records (separate from MLM network profiles).</p>
        </div>
        <a href="<?= BASE_URL ?>/admin/business/associates/create" class="btn btn-primary btn-sm">
            <i class="fas fa-plus me-1"></i>New Associate
        </a>
    </div>

    <?php if (!empty($success)): ?><div class="alert alert-success"><?= htmlspecialchars((string)$success, ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>
    <?php if (!empty($error)): ?><div class="alert alert-danger"><?= htmlspecialchars((string)$error, ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>

    <div class="row g-3 mb-3">
        <div class="col-md-4 col-6">
            <div class="card aps-cp-card h-100"><div class="card-body py-3">
                <div class="text-muted small">Total (all pages)</div>
                <div class="fs-4 fw-bold"><?= $total ?></div>
            </div></div>
        </div>
        <div class="col-md-4 col-6">
            <div class="card aps-cp-card h-100"><div class="card-body py-3">
                <div class="text-muted small">Active (this page)</div>
                <div class="fs-4 fw-bold text-success"><?= $pageActive ?></div>
            </div></div>
        </div>
        <div class="col-md-4 col-12">
            <div class="card aps-cp-card h-100"><div class="card-body py-3">
                <div class="text-muted small">Page</div>
                <div class="fs-4 fw-bold"><?= $currentPage ?> <span class="fs-6 text-muted fw-normal">/ <?= $lastPage ?></span></div>
            </div></div>
        </div>
    </div>

    <div class="card aps-cp-card mb-3">
        <div class="card-body py-3">
            <form method="get" action="<?= htmlspecialchars($baseUrl, ENT_QUOTES, 'UTF-8') ?>" class="row g-2 align-items-end">
                <div class="col-md-5">
                    <label for="baSearch" class="form-label small text-muted mb-1">Search</label>
                    <input id="baSearch" type="search" name="q" value="<?= htmlspecialchars($q, ENT_QUOTES, 'UTF-8') ?>" class="form-control form-control-sm" placeholder="Name, email, phone...">
                </div>
                <div class="col-md-3">
                    <label for="baStatus" class="form-label small text-muted mb-1">Status</label>
                    <select id="baStatus" name="status" class="form-select form-select-sm">
                        <option value="">All statuses</option>
                        <option value="active" <?= $statusFilter === 'active' ? 'selected' : '' ?>>Active</option>
                        <option value="inactive" <?= $statusFilter === 'inactive' ? 'selected' : '' ?>>Inactive</option>
                        <option value="pending" <?= $statusFilter === 'pending' ? 'selected' : '' ?>>Pending</option>
                    </select>
                </div>
                <div class="col-md-4 d-flex gap-2">
                    <button type="submit" class="btn btn-sm btn-primary"><i class="fas fa-filter me-1"></i>Apply</button>
                    <a href="<?= htmlspecialchars($baseUrl, ENT_QUOTES, 'UTF-8') ?>" class="btn btn-sm btn-outline-secondary">Reset</a>
                </div>
            </form>
        </div>
    </div>

    <div class="aps-cp-card">
        <div class="aps-cp-card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover mb-0 aps-mcards">
                    <thead class="table-light">
                        <tr>
                            <th scope="col">#</th>
                            <th scope="col">Name</th>
                            <th scope="col">Email</th>
                            <th scope="col">Phone</th>
                            <th scope="col">Status</th>
                            <th scope="col">Created</th>
                            <th scope="col">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!empty($associates)): ?>
                            <?php foreach ($associates as $i => $a): ?>
                                <?php
                                    $id = (int)($a['id'] ?? 0);
                                    $rowNum = (($currentPage - 1) * $perPage) + $i + 1;
                                    $name = (string)($a['name'] ?? '-');
                                    $email = (string)($a['email'] ?? '-');
                                    $phone = (string)($a['phone'] ?? '-');
                                    $status = strtolower((string)($a['status'] ?? 'unknown'));
                                    $statusClass = $status === 'active' ? 'success' : ($status === 'inactive' ? 'secondary' : ($status === 'suspended' ? 'danger' : 'warning'));
                                    $createdRaw = (string)($a['created_at'] ?? '');
                                    $created = $createdRaw !== '' ? date('d M Y', strtotime($createdRaw)) : '-';
                                ?>
                                <tr>
                                    <td><?= $rowNum ?></td>
                                    <td data-label="Name">
                                        <a href="<?= BASE_URL ?>/admin/business/associates/show/<?= $id ?>" class="fw-semibold text-decoration-none">
                                            <?= htmlspecialchars($name, ENT_QUOTES, 'UTF-8') ?>
                                        </a>
                                    </td>
                                    <td data-label="Email"><?= htmlspecialchars($email, ENT_QUOTES, 'UTF-8') ?></td>
                                    <td data-label="Phone"><?= htmlspecialchars($phone, ENT_QUOTES, 'UTF-8') ?></td>
                                    <td data-label="Status"><span class="badge bg-<?= $statusClass ?>"><?= htmlspecialchars(ucfirst($status), ENT_QUOTES, 'UTF-8') ?></span></td>
                                    <td data-label="Created"><?= htmlspecialchars($created, ENT_QUOTES, 'UTF-8') ?></td>
                                    <td data-label="Actions">
                                        <a href="<?= BASE_URL ?>/admin/business/associates/show/<?= $id ?>" class="btn btn-sm btn-outline-info" title="View"><i class="fas fa-eye"></i></a>
                                        <a href="<?= BASE_URL ?>/admin/business/associates/edit/<?= $id ?>" class="btn btn-sm btn-outline-primary" title="Edit"><i class="fas fa-edit"></i></a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr><td colspan="7" class="text-center text-muted py-5">
                                <i class="fas fa-users fa-2x mb-2"></i>
                                <div>No associates found.</div>
                                <?php if ($q !== '' || $statusFilter !== ''): ?>
                                    <div class="small mt-1">Try clearing the search/filter.</div>
                                <?php endif; ?>
                            </td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <?php if ($lastPage > 1): ?>
        <nav class="mt-3" aria-label="Business associates pagination">
            <ul class="pagination pagination-sm justify-content-center flex-wrap">
                <?php $prev = max(1, $currentPage - 1); $next = min($lastPage, $currentPage + 1); ?>
                <li class="page-item <?= $currentPage <= 1 ? 'disabled' : '' ?>">
                    <a class="page-link" href="<?= htmlspecialchars($baseUrl . $qs(['page' => $prev]), ENT_QUOTES, 'UTF-8') ?>">Prev</a>
                </li>
                <?php for ($p = 1; $p <= $lastPage; $p++): ?>
                    <li class="page-item <?= $p === $currentPage ? 'active' : '' ?>">
                        <a class="page-link" href="<?= htmlspecialchars($baseUrl . $qs(['page' => $p]), ENT_QUOTES, 'UTF-8') ?>"><?= $p ?></a>
                    </li>
                <?php endfor; ?>
                <li class="page-item <?= $currentPage >= $lastPage ? 'disabled' : '' ?>">
                    <a class="page-link" href="<?= htmlspecialchars($baseUrl . $qs(['page' => $next]), ENT_QUOTES, 'UTF-8') ?>">Next</a>
                </li>
            </ul>
        </nav>
    <?php endif; ?>
</div>
