<?php
$listings = $listings ?? [];
$csrf = htmlspecialchars($_SESSION['csrf_token'] ?? '');
$base = defined('BASE_URL') ? rtrim(BASE_URL, '/') : '';
$money = static fn($v) => '₹' . number_format((float)$v);
?>
<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
        <div>
            <h4 class="mb-1"><i class="fas fa-tags me-2 text-primary"></i>Resale Listings</h4>
            <p class="text-muted mb-0">Customer-submitted plot resales awaiting moderation.</p>
        </div>
        <form method="GET" action="<?= $base ?>/admin/resell" class="d-flex gap-2">
            <select aria-label="Status filter" name="status" class="form-select form-select-sm">
                <option value="">All statuses</option>
                <?php foreach (['pending', 'active', 'sold', 'inactive'] as $s): ?>
                    <option value="<?= $s ?>" <?= ($status_filter ?? '') === $s ? 'selected' : '' ?>><?= ucfirst($s) ?></option>
                <?php endforeach; ?>
            </select>
            <button class="btn btn-primary btn-sm" type="submit">Filter</button>
        </form>
    </div>

    <div class="card border-0 shadow-sm"><div class="table-responsive">
        <table class="table table-hover align-middle mb-0 aps-mcards">
            <thead><tr><th scope="col">Listing</th><th scope="col">Seller</th><th scope="col">Location</th><th scope="col">Area</th><th scope="col">Asking</th><th scope="col">Status</th><th scope="col">Submitted</th><th scope="col">Action</th></tr></thead>
            <tbody>
            <?php if (empty($listings)): ?>
                <tr><td colspan="8" class="text-center text-muted py-4">No resale listings at this filter.</td></tr>
            <?php endif; ?>
            <?php foreach ($listings as $l): ?>
                <tr>
                    <td class="fw-semibold" data-label="Listing"><?= htmlspecialchars($l['title'] ?? '') ?></td>
                    <td data-label="Seller"><?= htmlspecialchars($l['seller_name'] ?? '-') ?></td>
                    <td data-label="Location"><small><?= htmlspecialchars($l['location'] ?? '-') ?></small></td>
                    <td data-label="Area"><?= htmlspecialchars((string)($l['area_sqft'] ?? '-')) ?> sq.ft.</td>
                    <td data-label="Asking"><?= $money($l['asking_price'] ?? 0) ?></td>
                    <td data-label="Status"><span class="badge bg-secondary"><?= htmlspecialchars($l['status'] ?? '-') ?></span></td>
                    <td data-label="Submitted"><small class="text-muted"><?= htmlspecialchars($l['created_at'] ?? '') ?></small></td>
                    <td data-label="Action">
                        <div class="d-flex gap-1">
                            <?php if (($l['status'] ?? '') === 'pending'): ?>
                            <form method="POST" action="<?= $base ?>/admin/resell/<?= (int)$l['id'] ?>/approve">
                                <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
                                <button class="btn btn-sm btn-success" type="submit">Approve</button>
                            </form>
                            <form method="POST" action="<?= $base ?>/admin/resell/<?= (int)$l['id'] ?>/reject">
                                <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
                                <button class="btn btn-sm btn-outline-danger" type="submit">Reject</button>
                            </form>
                            <?php else: ?>
                                <span class="text-muted small">—</span>
                            <?php endif; ?>
                        </div>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div></div>
</div>
