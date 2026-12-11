<?php $associates = $associates ?? []; ?>
<div class="d-flex justify-content-between align-items-center mb-3">
    <h4 class="mb-0">MLM Associates</h4>
    <a href="<?= BASE_URL ?>/admin/mlm/associates/create" class="btn btn-primary btn-sm"><i class="fas fa-plus"></i> Add Associate</a>
</div>
<div class="card aps-cp-card">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover mb-0 aps-mcards">
                <thead class="table-light">
                    <tr>
                        <th scope="col">Name</th>
                        <th scope="col">Email</th>
                        <th scope="col">Phone</th>
                        <th scope="col">Sponsor</th>
                        <th scope="col">Level</th>
                        <th scope="col">Total Downline</th>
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
                            <tr>
                                <td data-label="Name"><?= htmlspecialchars($a['name'] ?? $a['full_name'] ?? '-') ?></td>
                                <td data-label="Email"><?= htmlspecialchars($a['email'] ?? '-') ?></td>
                                <td data-label="Phone"><?= htmlspecialchars($a['phone'] ?? $a['mobile'] ?? '-') ?></td>
                                <td data-label="Sponsor"><?= htmlspecialchars($a['sponsor_name'] ?? $a['sponsor'] ?? 'N/A') ?></td>
                                <td data-label="Level"><span class="badge bg-<?= strtolower($a['level'] ?? 'bronze') === 'platinum' ? 'dark' : (strtolower($a['level'] ?? 'bronze') === 'gold' ? 'warning' : (strtolower($a['level'] ?? 'bronze') === 'silver' ? 'secondary' : 'info')) ?>">
                                    <?= htmlspecialchars(ucfirst($a['level'] ?? 'Bronze')) ?>
                                </span></td>
                                <td data-label="Total Downline"><?= $a['total_downline'] ?? $a['downline_count'] ?? 0 ?></td>
                                <td data-label="Earnings">₹<?= number_format($a['earnings'] ?? $a['total_earnings'] ?? 0, 2) ?></td>
                                <td data-label="Status"><?php $s = $a['status'] ?? 'active'; ?>
                                    <span class="badge bg-<?= $s === 'active' ? 'success' : ($s === 'inactive' ? 'secondary' : 'warning') ?>">
                                        <?= ucfirst($s) ?>
                                    </span>
                                </td>
                                <td data-label="Actions">
                                    <a href="<?= BASE_URL ?>/admin/users/<?= $a['user_id'] ?? $a['id'] ?? 0 ?>" class="btn btn-sm btn-outline-info" title="View"><i class="fas fa-eye"></i></a>
                                    <a href="<?= BASE_URL ?>/admin/users/<?= $a['user_id'] ?? $a['id'] ?? 0 ?>/wallet" class="btn btn-sm btn-outline-success" title="Wallet"><i class="fas fa-wallet"></i></a>
                                    <a href="<?= BASE_URL ?>/admin/users/<?= $a['user_id'] ?? $a['id'] ?? 0 ?>/edit" class="btn btn-sm btn-outline-primary" title="Edit"><i class="fas fa-edit"></i></a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
