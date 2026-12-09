<?php
$emi_plans = $emi_plans ?? [];
$total = $total ?? 0;
$page = $page ?? 1;
$per_page = $per_page ?? 20;
$total_pages = $total_pages ?? 1;
$filters = $filters ?? [];
$page_title = $page_title ?? 'EMI Plans';
$base = defined('BASE_URL') ? BASE_URL : '/' . trim(dirname($_SERVER['SCRIPT_NAME'] ?? ''), '/');
?>
<div class="container-fluid py-4">
        <!-- Header -->
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h2 class="mb-1">EMI Plans</h2>
                <p class="text-muted mb-0">Manage EMI plans and payment schedules</p>
            </div>
            <div>
                <a href="<?php echo e($base); ?>/admin/emi/create" class="btn btn-primary me-2">
                    <i class="fas fa-plus me-2"></i>Create EMI Plan
                </a>
                <a href="<?php echo e($base); ?>/admin/dashboard" class="btn btn-outline-secondary">Back</a>
            </div>
        </div>
        
        <!-- Company EMI Policy (read-only, from service_configs) -->
        <?php $pol = $emi_policy ?? []; if (!empty($pol)): ?>
        <div class="card border-0 shadow-sm mb-4" data-static-info>
            <div class="card-header bg-white d-flex justify-content-between align-items-center">
                <h5 class="mb-0"><i class="fas fa-file-contract text-teal me-2"></i> Company EMI Policy</h5>
                <span class="badge bg-light text-dark">v<?= htmlspecialchars($pol['policy_version'] ?? '-') ?> · effective <?= htmlspecialchars($pol['effective_from'] ?: 'pending') ?></span>
            </div>
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-md-2"><small class="text-muted d-block">Min down payment</small><strong><?= (float)($pol['min_down_payment_pct'] ?? 0) ?>%</strong></div>
                    <div class="col-md-2"><small class="text-muted d-block">Max tenure</small><strong><?= (int)($pol['max_tenure_months'] ?? 0) ?> mo</strong></div>
                    <div class="col-md-2"><small class="text-muted d-block">Default rate</small><strong><?= (float)($pol['default_interest_rate'] ?? 0) ?>% p.a.</strong></div>
                    <div class="col-md-2"><small class="text-muted d-block">Grace period</small><strong><?= (int)($pol['grace_period_days'] ?? 0) ?> days</strong></div>
                    <div class="col-md-2"><small class="text-muted d-block">Penalty</small><strong><?= (float)($pol['penalty_rate_pa'] ?? 0) ?>% p.a.</strong></div>
                    <div class="col-md-2"><small class="text-muted d-block">Interest-free</small><strong><?= (int)($pol['interest_free_months'] ?? 0) ?> mo</strong></div>
                </div>
                <hr class="my-3">
                <div class="row g-3">
                    <div class="col-md-3"><small class="text-muted d-block">Foreclosure fee</small><strong><?= (float)($pol['foreclosure_fee_pct'] ?? 0) ?>%</strong></div>
                    <div class="col-md-3"><small class="text-muted d-block">Prepayment discount</small><strong><?= (float)($pol['prepayment_discount_pct'] ?? 0) ?>%</strong></div>
                    <div class="col-md-3"><small class="text-muted d-block">Calc method</small><strong><?= htmlspecialchars($pol['calculation_method'] ?? '-') ?></strong></div>
                    <div class="col-md-3"><small class="text-muted d-block">Terms reference</small><strong><?= htmlspecialchars($pol['terms_reference'] ?: 'Not supplied — owner/legal desk') ?></strong></div>
                </div>
                <p class="text-muted small mb-0 mt-3"><i class="fas fa-info-circle me-1"></i> Policy values are stored config, not verified legal terms. Confirm with the owner/legal desk before quoting to customers.</p>
            </div>
        </div>
        <?php endif; ?>
        <!-- Search & Filter -->
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-body aps-cp-card-body">
                <form method="GET" class="row g-3">
    <?php echo CSRFProtection::csrfField(); ?>
                    <div class="col-md-4">
                        <input aria-label="Search" type="text" name="search" class="form-control" placeholder="Search by booking or customer..." value="<?php echo htmlspecialchars($filters['search'] ?? ''); ?>">
                    </div>
                    <div class="col-md-3">
                        <select aria-label="Status" name="status" class="form-select">
                            <option value="">All Status</option>
                            <option value="active" <?php echo ($filters['status'] ?? '') === 'active' ? 'selected' : ''; ?>>Active</option>
                            <option value="completed" <?php echo ($filters['status'] ?? '') === 'completed' ? 'selected' : ''; ?>>Completed</option>
                            <option value="defaulted" <?php echo ($filters['status'] ?? '') === 'defaulted' ? 'selected' : ''; ?>>Defaulted</option>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <button type="submit" class="btn btn-primary w-100">
                            <i class="fas fa-search me-2"></i>Search
                        </button>
                    </div>
                </form>
            </div>
        </div>
        
        <!-- EMI Plans Table -->
        <div class="card border-0 shadow-sm">
            <div class="card-body aps-cp-card-body">
                <?php if (!empty($emi_plans)): ?>
                    <div class="table-responsive">
                        <table class="table table-hover aps-mcards">
                            <thead>
                                <tr>
                                    <th scope="col">Booking</th>
                                    <th scope="col">Customer</th>
                                    <th scope="col">Property</th>
                                    <th scope="col">EMI Amount</th>
                                    <th scope="col">Tenure</th>
                                    <th scope="col">Status</th>
                                    <th scope="col">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($emi_plans as $plan): ?>
                                    <tr>
                                        <td data-label="Booking"><?php echo htmlspecialchars($plan['booking_number'] ?? '-'); ?></td>
                                        <td data-label="Customer"><?php echo htmlspecialchars($plan['customer_name'] ?? '-'); ?></td>
                                        <td data-label="Property"><?php echo htmlspecialchars($plan['property_title'] ?? '-'); ?></td>
                                        <td data-label="EMI Amount">₹<?php echo number_format(floatval($plan['emi_amount'] ?? 0) ?? 0); ?>/month</td>
                                        <td data-label="Tenure"><?php echo $plan['tenure_months'] ?? 0; ?> months</td>
                                        <td data-label="Status">
                                            <span class="badge bg-<?php echo ($plan['status'] ?? '') === 'active' ? 'success' : (($plan['status'] ?? '') === 'completed' ? 'info' : 'danger'); ?>">
                                                <?php echo ucfirst($plan['status'] ?? 'unknown'); ?>
                                            </span>
                                        </td>
                                        <td data-label="Actions">
                                            <a href="<?php echo e($base); ?>/admin/emi/show/<?php echo $plan['id']; ?>" class="btn btn-sm btn-outline-primary">
                                                <i class="fas fa-eye"></i>
                                            </a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    
                    <!-- Pagination -->
                    <?php if ($total_pages > 1): ?>
                        <nav class="mt-3">
                            <ul class="pagination justify-content-center">
                                <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                                    <li class="page-item <?php echo $i === $page ? 'active' : ''; ?>">
                                        <a class="page-link" href="?page=<?php echo e($i); ?>&search=<?php echo urlencode($filters['search'] ?? ''); ?>&status=<?php echo urlencode($filters['status'] ?? ''); ?>"><?php echo e($i); ?></a>
                                    </li>
                                <?php endfor; ?>
                            </ul>
                        </nav>
                    <?php endif; ?>
                <?php else: ?>
                    <div class="text-center py-4">
                        <i class="fas fa-file-invoice fa-3x text-muted mb-3"></i>
                        <p class="text-muted">No EMI plans found</p>
                        <a href="<?php echo e($base); ?>/admin/emi/create" class="btn btn-primary">
                            <i class="fas fa-plus me-2"></i>Create First EMI Plan
                        </a>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    

