<?php $pageTitle = 'Payout List'; ?>
<div class="container-fluid">
    <div class="page-header mb-4">
        <div class="row align-items-center">
            <div class="col">
                <h3 class="page-title"><i class="fas fa-money-bill-wave me-2"></i>Payout List (Compatibility)</h3>
                <ul class="breadcrumb">
                    <li class="breadcrumb-item"><a href="<?= BASE_URL ?>/admin/dashboard">Dashboard</a></li>
                    <li class="breadcrumb-item"><a href="<?= BASE_URL ?>/admin/payouts">Payouts</a></li>
                    <li class="breadcrumb-item active">List</li>
                </ul>
            </div>
            <div class="col-auto d-flex gap-2">
                <a href="<?= BASE_URL ?>/admin/payout-batches" class="btn btn-primary btn-sm"><i class="fas fa-layer-group me-1"></i>Payout Batches</a>
                <a href="<?= BASE_URL ?>/admin/payouts/analytics" class="btn btn-info btn-sm"><i class="fas fa-chart-bar me-1"></i>Analytics</a>
            </div>
        </div>
    </div>
    <div class="alert alert-info py-2"><strong>Canonical flow:</strong> Queue approved commissions → Payout Batch → UTR/Import CSV → Paid. This list is legacy compatibility.</div>
    <div class="card shadow-sm border-0">
        <div class="card-header bg-white py-3">
            <div class="row align-items-center">
                <div class="col"><h5 class="mb-0"><i class="fas fa-list me-2"></i>All Payouts</h5></div>
                <div class="col-auto">
                    <form class="d-flex" method="GET"><input aria-label="Search" type="text" name="search" class="form-control form-control-sm me-2" placeholder="Search..." ><button class="btn btn-sm btn-outline-primary" type="submit" aria-label="Search"><i class="fas fa-search"></i></button></form>
    <?php echo CSRFProtection::csrfField(); ?>
                </div>
            </div>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0 aps-mcards">
                    <thead class="bg-light"><tr><th scope="col" class="ps-4">#</th><th scope="col">User</th><th scope="col">Amount</th><th scope="col">Type</th><th scope="col">Status</th><th scope="col">Date</th><th scope="col" class="text-end pe-4">Actions</th></tr></thead>
                    <tbody>
                        <?php if (empty($payouts)): ?>
                            <tr><td colspan="7" class="text-center py-5 text-muted"><i class="fas fa-money-bill-wave fa-3x d-block mb-3"></i>No payouts found</td></tr>
                        <?php else: ?>
                            <?php foreach ($payouts as $i => $p): ?>
                            <?php
                                $status = (string)($p['status'] ?? 'pending');
                                $isPaid = in_array($status, ['paid', 'completed'], true);
                                $isProc = $status === 'processing';
                                $badge = $isPaid ? 'success' : ($isProc ? 'warning' : 'secondary');
                                $type = $p['commission_type'] ?? ($p['type'] ?? 'Commission');
                                $batchId = (int)($p['batch_id'] ?? 0);
                            ?>
                            <tr><td class="ps-4"><?= (int)($p['id'] ?? $i+1) ?></td><td data-label="User"><strong><?= htmlspecialchars((string)($p['user_name'] ?? ('User #'.($p['beneficiary_user_id'] ?? '')))) ?></strong><?php if (!empty($p['batch_name'])): ?><div class="small text-muted">Batch: <?= htmlspecialchars((string)$p['batch_name']) ?></div><?php endif; ?></td><td class="fw-bold" data-label="Amount">₹<?= number_format((float)($p['net_amount'] ?? $p['amount'] ?? 0), 2) ?></td><td data-label="Type"><?= htmlspecialchars((string)$type) ?></td><td data-label="Status"><span class="badge bg-<?= $badge ?>-subtle text-<?= $badge ?> rounded-pill px-3"><?= htmlspecialchars(ucfirst($status)) ?></span></td><td data-label="Date"><?= date('d M Y', strtotime($p['created_at'] ?? 'now')) ?></td><td class="text-end pe-4" data-label="Actions"><?php if ($batchId > 0): ?><a href="<?= BASE_URL ?>/admin/payout-batches/<?= $batchId ?>" class="btn btn-sm btn-outline-primary" title="Open canonical batch"><i class="fas fa-layer-group"></i></a><?php else: ?><a href="<?= BASE_URL ?>/admin/payouts/show/<?= (int)$p['id'] ?>" class="btn btn-sm btn-outline-info" title="Legacy view"><i class="fas fa-eye"></i></a><?php endif; ?></td></tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
