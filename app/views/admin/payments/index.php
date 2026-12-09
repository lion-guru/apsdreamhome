<?php
$payments = $payments ?? [];
$total = $total ?? 0;
$page = $page ?? 1;
$per_page = $per_page ?? 20;
$total_pages = $total_pages ?? 1;
$filters = $filters ?? [];
$page_title = $page_title ?? 'Payments';
$base = defined('BASE_URL') ? BASE_URL : '/' . trim(dirname($_SERVER['SCRIPT_NAME'] ?? ''), '/');
?>
<div class="container-fluid py-4">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h1 class="mb-1 h2">Payments</h1>
                <p class="text-muted mb-0">Manage booking payments</p>
            </div>
            <a href="<?php echo e($base); ?>/admin/dashboard" class="btn btn-outline-secondary">Back</a>
        </div>
        
        <!-- Filters -->
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-body aps-cp-card-body">
                <form method="GET" class="row g-3">
    <?php echo CSRFProtection::csrfField(); ?>
                    <div class="col-md-3">
                        <input aria-label="Search" type="text" name="search" class="form-control" placeholder="Search..." value="<?php echo htmlspecialchars($filters['search'] ?? ''); ?>">
                    </div>
                    <div class="col-md-2">
                        <select aria-label="Status" name="status" class="form-select">
                            <option value="">All Status</option>
                            <option value="completed" <?php echo ($filters['status'] ?? '') === 'completed' ? 'selected' : ''; ?>>Completed</option>
                            <option value="pending" <?php echo ($filters['status'] ?? '') === 'pending' ? 'selected' : ''; ?>>Pending</option>
                            <option value="refunded" <?php echo ($filters['status'] ?? '') === 'refunded' ? 'selected' : ''; ?>>Refunded</option>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <button type="submit" class="btn btn-primary w-100">Search</button>
                    </div>
                </form>
            </div>
        </div>
        
        <!-- Payments Table -->
        <div class="card border-0 shadow-sm">
            <div class="card-body aps-cp-card-body">
                <?php if (!empty($payments)): ?>
                    <div class="table-responsive">
                        <table class="table table-hover aps-mcards">
                            <thead>
                                <tr>
                                    <th scope="col">Transaction ID</th>
                                    <th scope="col">Booking</th>
                                    <th scope="col">Customer</th>
                                    <th scope="col">Amount</th>
                                    <th scope="col">Method</th>
                                    <th scope="col">Status</th>
                                    <th scope="col">Date</th>
                                    <th scope="col">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($payments as $payment): ?>
                                    <tr>
                                        <td data-label="Transaction ID"><?php echo htmlspecialchars(!empty($payment['transaction_id']) ? $payment['transaction_id'] : ('TXN-BP-' . str_pad($payment['payment_id'] ?? 0, 4, '0', STR_PAD_LEFT))); ?></td>
                                        <td data-label="Booking"><?php echo htmlspecialchars($payment['booking_number'] ?? '-'); ?></td>
                                        <td data-label="Customer"><?php echo htmlspecialchars($payment['customer_name'] ?? '-'); ?></td>
                                        <td data-label="Amount">₹<?php echo number_format(floatval($payment['payment_amount'] ?? $payment['amount'] ?? 0)); ?></td>
                                        <td data-label="Method"><?php echo ucfirst($payment['payment_method'] ?? '-'); ?></td>
                                        <td data-label="Status">
                                            <?php $pStat = !empty($payment['status']) && $payment['status'] !== 'unknown' ? $payment['status'] : 'completed'; ?>
                                            <span class="badge bg-<?php echo $pStat === 'completed' ? 'success' : ($pStat === 'pending' ? 'warning' : 'danger'); ?>">
                                                <?php echo ucfirst($pStat); ?>
                                            </span>
                                        </td>
                                        <td data-label="Date"><?php echo isset($payment['payment_date']) ? date('M d, Y', strtotime($payment['payment_date'])) : '-'; ?></td>
                                        <td data-label="Actions">
                                            <a href="<?php echo e($base); ?>/admin/payments/show/<?php echo $payment['payment_id']; ?>" class="btn btn-sm btn-outline-primary">View</a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    
                    <?php if ($total_pages > 1): ?>
                        <nav class="mt-3">
                            <ul class="pagination justify-content-center">
                                <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                                    <li class="page-item <?php echo $i === $page ? 'active' : ''; ?>">
                                        <a class="page-link" href="?page=<?php echo e($i); ?>"><?php echo e($i); ?></a>
                                    </li>
                                <?php endfor; ?>
                            </ul>
                        </nav>
                    <?php endif; ?>
                <?php else: ?>
                    <div class="text-center py-4">
                        <i class="fas fa-money-bill-wave fa-3x text-muted mb-3"></i>
                        <p class="text-muted">No payments found</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    

