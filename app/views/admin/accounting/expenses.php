<?php $pageTitle = 'Expenses'; ?>
<div class="container-fluid">
    <div class="page-header mb-4">
        <div class="row align-items-center">
            <div class="col">
                <h3 class="page-title"><i class="fas fa-arrow-down text-danger me-2"></i>Expenses</h3>
                <ul class="breadcrumb">
                    <li class="breadcrumb-item"><a href="<?= BASE_URL ?>/admin/dashboard">Dashboard</a></li>
                    <li class="breadcrumb-item"><a href="<?= BASE_URL ?>/admin/accounting">Accounting</a></li>
                    <li class="breadcrumb-item active">Expenses</li>
                </ul>
            </div>
            <div class="col-auto">
                <a href="<?= BASE_URL ?>/admin/expenses/create" class="btn btn-danger btn-sm"><i class="fas fa-plus me-1"></i>Add Expense</a>
            </div>
        </div>
    </div>
    <div class="card shadow-sm border-0">
        <div class="card-header bg-white py-3">
            <div class="row align-items-center">
                <div class="col"><h5 class="mb-0"><i class="fas fa-list me-2"></i>All Expense Records</h5></div>
                <div class="col-auto">
                    <form class="d-flex" method="GET"><input aria-label="Search" type="text" name="search" class="form-control form-control-sm me-2" placeholder="Search expenses..." ><button class="btn btn-sm btn-outline-primary" type="submit" aria-label="Search"><i class="fas fa-search"></i></button></form>
    <?php echo CSRFProtection::csrfField(); ?>
                </div>
            </div>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="bg-light"><tr><th scope="col" class="ps-4">#</th><th scope="col">Date</th><th scope="col">Category</th><th scope="col">Description</th><th scope="col">Payment Method</th><th scope="col" class="text-end pe-4">Amount</th></tr></thead>
                    <tbody>
                        <?php if (empty($expense_records)): ?>
                            <tr><td colspan="6" class="text-center py-5 text-muted"><i class="fas fa-receipt fa-3x d-block mb-3"></i>No expenses recorded yet</td></tr>
                        <?php else: ?>
                            <?php $i=1; foreach ($expense_records as $exp): ?>
                            <tr><td class="ps-4"><?= $i++ ?></td><td><?= date('d M Y', strtotime($exp['created_at'])) ?></td><td><span class="badge bg-warning-subtle text-warning rounded-pill px-3"><?= h($exp['category'] ?? 'General') ?></span></td><td><?= h($exp['description']) ?></td><td><?= h($exp['payment_method'] ?? '-') ?></td><td class="text-end pe-4 fw-bold text-danger">-₹<?= number_format($exp['amount'] ?? 0, 2) ?></td></tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
