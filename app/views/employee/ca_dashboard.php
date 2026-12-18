<?php $pageTitle = 'CA Dashboard'; ?>
<div class="container-fluid py-4">
    <nav aria-label="breadcrumb">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="<?= BASE_URL ?>"><i class="fas fa-home me-1"></i>Home</a></li>
            <li class="breadcrumb-item"><a href="<?= BASE_URL ?>/employee/dashboard">Employee</a></li>
            <li class="breadcrumb-item active" aria-current="page">CA Dashboard</li>
        </ol>
    </nav>
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h4 class="mb-0"><i class="fas fa-calculator me-2"></i>CA Dashboard</h4>
        <span class="text-muted small"><i class="far fa-calendar-alt me-1"></i><?= date('l, F j, Y') ?></span>
    </div>
    <div class="row g-3 mb-4">
        <div class="col-xl-3 col-md-6">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body text-center">
                    <div class="display-6 text-success mb-2"><i class="fas fa-rupee-sign"></i></div>
                    <h3 class="fw-bold mb-1">₹<?= number_format($totalRevenue ?? 0) ?></h3>
                    <p class="text-muted mb-0">Total Revenue</p>
                </div>
            </div>
        </div>
        <div class="col-xl-3 col-md-6">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body text-center">
                    <div class="display-6 text-danger mb-2"><i class="fas fa-wallet"></i></div>
                    <h3 class="fw-bold mb-1">₹<?= number_format($pendingPayments ?? 0) ?></h3>
                    <p class="text-muted mb-0">Pending Payments</p>
                </div>
            </div>
        </div>
        <div class="col-xl-3 col-md-6">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body text-center">
                    <div class="display-6 text-primary mb-2"><i class="fas fa-file-invoice"></i></div>
                    <h3 class="fw-bold mb-1"><?= e($totalTransactions ?? 0) ?></h3>
                    <p class="text-muted mb-0">Transactions</p>
                </div>
            </div>
        </div>
        <div class="col-xl-3 col-md-6">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body text-center">
                    <div class="display-6 text-warning mb-2"><i class="fas fa-hourglass-half"></i></div>
                    <h3 class="fw-bold mb-1"><?= e($pendingApprovals ?? 0) ?></h3>
                    <p class="text-muted mb-0">Pending Approvals</p>
                </div>
            </div>
        </div>
    </div>
    <div class="row g-3">
        <div class="col-lg-6">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white border-bottom-0"><h2  class="fs-6 fw-semibold mb-0"><i class="fas fa-file-invoice-dollar me-2"></i>Recent Transactions</h2></div>
                <div class="card-body aps-cp-card-body">
                    <?php if (!empty($recentTransactions)): ?>
                        <div class="table-responsive"><div class="table-responsive"><table class="table table-sm table-hover mb-0 table-responsive">
                            <thead><tr><th scope="col">Date</th><th scope="col">Description</th><th scope="col" class="text-end">Amount</th><th scope="col">Status</th></tr></thead>
                            <tbody>
                                <?php foreach ($recentTransactions as $txn): ?>
                                <tr>
                                    <td class="small"><?= htmlspecialchars($txn['date'] ?? '') ?></td>
                                    <td class="small"><?= htmlspecialchars($txn['description'] ?? '') ?></td>
                                    <td class="text-end small">₹<?= number_format($txn['amount'] ?? 0) ?></td>
                                    <td><span class="badge bg-<?= ($txn['status'] ?? '') === 'completed' ? 'success' : 'warning' ?>"><?= ucfirst($txn['status'] ?? '') ?></span></td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table></div></div>
                    <?php else: ?>
                        <div class="text-center py-4"><i class="fas fa-inbox fa-2x text-muted mb-2"></i><p class="text-muted mb-0">No transactions yet</p></div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        <div class="col-lg-6">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white border-bottom-0"><h2  class="fs-6 fw-semibold mb-0"><i class="fas fa-chart-pie me-2"></i>Financial Summary</h2></div>
                <div class="card-body aps-cp-card-body">
                    <?php if (!empty($financialSummary)): ?>
                        <?php foreach ($financialSummary as $item): ?>
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <span><?= htmlspecialchars($item['label'] ?? '') ?></span>
                            <strong>₹<?= number_format($item['amount'] ?? 0) ?></strong>
                        </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="text-center py-4"><i class="fas fa-chart-line fa-2x text-muted mb-2"></i><p class="text-muted mb-0">No financial data available</p></div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <?php
    // RERA compliance overview - read-only. Placeholder values in
    // colonies.rera_number are shown as "NOC pending", never as a number.
    $rera = $rera_status ?? ['rows' => [], 'registered' => 0, 'pending' => 0, 'total' => 0];
    ?>
    <div class="row g-3 mt-1">
        <div class="col-12">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white border-bottom-0 d-flex justify-content-between align-items-center flex-wrap gap-2">
                    <h2 class="fs-6 fw-semibold mb-0"><i class="fas fa-certificate me-2"></i>RERA Compliance</h2>
                    <div class="d-flex gap-2 flex-wrap">
                        <a href="<?= BASE_URL ?>/admin/rera-registrations" class="btn btn-outline-secondary btn-sm"><i class="fas fa-stamp me-1"></i>RERA Desk</a>
                        <a href="<?= BASE_URL ?>/admin/sales/rera" class="btn btn-outline-secondary btn-sm"><i class="fas fa-shield-alt me-1"></i>RERA Compliance</a>
                        <a href="<?= BASE_URL ?>/admin/rera-lookup" class="btn btn-outline-secondary btn-sm"><i class="fas fa-search me-1"></i>Lookup</a>
                    </div>
                </div>
                <div class="card-body aps-cp-card-body">
                    <div class="row g-3 mb-3">
                        <div class="col-md-4">
                            <div class="p-3 bg-light rounded text-center">
                                <div class="fs-4 fw-bold text-success"><?= (int)($rera['registered'] ?? 0) ?></div>
                                <small class="text-muted">Colonies with real RERA number</small>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="p-3 bg-light rounded text-center">
                                <div class="fs-4 fw-bold text-warning"><?= (int)($rera['pending'] ?? 0) ?></div>
                                <small class="text-muted">NOC pending (legal desk)</small>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="p-3 bg-light rounded text-center">
                                <div class="fs-4 fw-bold"><?= (int)($rera['total'] ?? 0) ?></div>
                                <small class="text-muted">Total colonies</small>
                            </div>
                        </div>
                    </div>
                    <?php if (!empty($rera['rows'])): ?>
                        <div class="table-responsive">
                            <table class="table table-sm table-hover mb-0">
                                <thead><tr><th scope="col">Colony</th><th scope="col">RERA Status</th></tr></thead>
                                <tbody>
                                    <?php foreach ($rera['rows'] as $rc): ?>
                                    <tr>
                                        <td class="small"><?= htmlspecialchars($rc['name']) ?></td>
                                        <td>
                                            <?php if ($rc['state'] === 'registered' && $rc['number'] !== null): ?>
                                                <span class="badge bg-success">Registered</span>
                                                <code class="small ms-2"><?= htmlspecialchars($rc['number']) ?></code>
                                                <a href="https://up-rera.in" target="_blank" rel="noopener" class="small ms-1">verify</a>
                                            <?php elseif ($rc['state'] === 'pending'): ?>
                                                <span class="badge bg-warning text-dark">NOC pending - Legal Desk</span>
                                            <?php else: ?>
                                                <span class="badge bg-secondary">Not recorded</span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php else: ?>
                        <div class="text-center py-3"><i class="fas fa-certificate fa-2x text-muted mb-2"></i><p class="text-muted mb-0">No colonies on this tenant yet</p></div>
                    <?php endif; ?>
                    <p class="text-muted small mb-0 mt-2"><i class="fas fa-info-circle me-1"></i>Numbers are displayed only when the legal desk has supplied a real registration number; placeholders count as pending. Verify any number at up-rera.in.</p>
                </div>
            </div>
        </div>
    </div>
</div>
