<?php
$payouts = $payouts ?? [];
$total = $total ?? 0;
$page = $page ?? 1;
$per_page = $per_page ?? 20;
$total_pages = $total_pages ?? 1;
$page_title = $page_title ?? 'Payouts';
$base = defined('BASE_URL') ? BASE_URL : '/' . trim(dirname($_SERVER['SCRIPT_NAME'] ?? ''), '/');
?>
<div class="container-fluid py-4">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h2 class="mb-1"><i class="fas fa-money-bill-wave me-2 text-success"></i>Payouts (Compatibility)</h2>
                <p class="text-muted mb-0">Legacy payout records. Canonical disbursement flow is Payout Batches (UTR/reference audit trail).</p>
            </div>
            <div class="d-flex gap-2">
                <a href="<?php echo e($base); ?>/admin/payout-batches" class="btn btn-primary"><i class="fas fa-layer-group me-1"></i>Open Payout Batches</a>
                <a href="<?php echo e($base); ?>/admin/dashboard" class="btn btn-outline-secondary">Back</a>
            </div>
        </div>

        <div class="alert alert-info">
            <strong>Flow:</strong> Approved commission queue → Payout Batch → Bank transfer/UPI → Mark paid with UTR (or import UTR CSV). This page shows legacy/compatibility payout records.
        </div>
        
        <!-- Stats -->
        <div class="row mb-4">
            <div class="col-md-4">
                <div class="card border-0 shadow-sm">
                    <div class="card-body aps-cp-card-body">
                        <div class="d-flex justify-content-between">
                            <div>
                                <p class="text-muted mb-1">Pending Payouts</p>
                                <h4 class="mb-0">₹<?php echo number_format(floatval($stats['pending'] ?? 0) ?? 0); ?></h4>
                            </div>
                            <div class="bg-warning bg-opacity-10 rounded p-2">
                                <i class="fas fa-clock text-warning"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card border-0 shadow-sm">
                    <div class="card-body aps-cp-card-body">
                        <div class="d-flex justify-content-between">
                            <div>
                                <p class="text-muted mb-1">Processed Today</p>
                                <h4 class="mb-0">₹<?php echo number_format(floatval($stats['processed_today'] ?? 0) ?? 0); ?></h4>
                            </div>
                            <div class="bg-success bg-opacity-10 rounded p-2">
                                <i class="fas fa-check text-success"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card border-0 shadow-sm">
                    <div class="card-body aps-cp-card-body">
                        <div class="d-flex justify-content-between">
                            <div>
                                <p class="text-muted mb-1">Total Paid (Month)</p>
                                <h4 class="mb-0">₹<?php echo number_format(floatval($stats['month_total'] ?? 0) ?? 0); ?></h4>
                            </div>
                            <div class="bg-primary bg-opacity-10 rounded p-2">
                                <i class="fas fa-calendar text-primary"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Payouts Table -->
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white d-flex justify-content-between align-items-center">
                <h5 class="mb-0">Payout Requests</h5>
                <a href="<?php echo e($base); ?>/admin/payout-batches" class="btn btn-sm btn-success">
                    <i class="fas fa-layer-group me-2"></i>Canonical Payout Batches
                </a>
            </div>
            <div class="card-body aps-cp-card-body">
                <?php if (!empty($payouts)): ?>
                    <div class="table-responsive">
                        <table class="table table-hover aps-mcards">
                            <thead>
                                <tr>
                                    <th scope="col">Payout ID</th>
                                    <th scope="col">User</th>
                                    <th scope="col">Amount</th>
                                    <th scope="col">Status</th>
                                    <th scope="col">Request Date</th>
                                    <th scope="col">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($payouts as $payout): ?>
                                    <tr>
                                        <td data-label="Payout ID"><?php echo htmlspecialchars((string)($payout['payout_id'] ?? $payout['id'] ?? '-')); ?></td>
                                        <td data-label="User"><?php echo htmlspecialchars($payout['user_name'] ?? '-'); ?></td>
                                        <td data-label="Amount">₹<?php echo number_format(floatval($payout['amount'] ?? 0) ?? 0); ?></td>
                                        <td data-label="Status">
                                            <span class="badge bg-<?php echo ($payout['status'] ?? '') === 'completed' ? 'success' : (($payout['status'] ?? '') === 'pending' ? 'warning' : 'secondary'); ?>">
                                                <?php echo ucfirst($payout['status'] ?? 'unknown'); ?>
                                            </span>
                                        </td>
                                        <td data-label="Request Date"><?php echo isset($payout['created_at']) ? date('M d, Y', strtotime($payout['created_at'])) : '-'; ?></td>
                                        <td data-label="Actions">
                                            <?php if (!empty($payout['batch_id'])): ?>
                                                <a href="<?php echo e($base); ?>/admin/payout-batches/<?php echo (int)$payout['batch_id']; ?>" class="btn btn-sm btn-primary">View Batch</a>
                                            <?php else: ?>
                                                <a href="<?php echo e($base); ?>/admin/payouts/show/<?php echo (int)($payout['id'] ?? 0); ?>" class="btn btn-sm btn-outline-secondary">Legacy View</a>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <div class="text-center py-5">
                        <i class="fas fa-money-bill-wave fa-3x text-muted mb-3"></i>
                        <p class="text-muted">No payout requests found</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    

