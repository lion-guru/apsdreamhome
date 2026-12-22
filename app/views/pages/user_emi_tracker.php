<?php
$page_title = $page_title ?? 'EMI Tracker';
$current_page = 'emi-tracker';
$bookings = $bookings ?? [];
$installments = $installments ?? [];
$stats = $stats ?? ['total_bookings'=>0,'active_emis'=>0,'total_paid'=>0,'total_pending'=>0,'overdue_count'=>0,'next_payment'=>null];
$today = date('Y-m-d');
$lateEst = [];
foreach (($statements ?? []) as $stRow) {
    foreach (($stRow['late']['rows'] ?? []) as $lr) {
        $lateEst[(int)$lr['id']] = (float)$lr['estimated_penalty'];
    }
}
?>

<div class="aps-cp-hero">
    <div class="row align-items-center">
        <div class="col-md-8">
            <h2><i class="fas fa-calendar-check me-2"></i>EMI Tracker</h2>
            <p>Track your payment schedule, upcoming installments, and penalties.</p>
        </div>
    </div>
</div>

<!-- Stats -->
<div class="row g-3 mb-4">
    <div class="col-md-3 col-6">
        <div class="aps-cp-stat aps-cp-stat--blue">
            <div class="aps-cp-stat-icon"><i class="fas fa-file-contract"></i></div>
            <div class="aps-cp-stat-body">
                <div class="aps-cp-stat-value"><?= $stats['total_bookings'] ?></div>
                <div class="aps-cp-stat-label">Total Bookings</div>
            </div>
        </div>
    </div>
    <div class="col-md-3 col-6">
        <div class="aps-cp-stat aps-cp-stat--orange">
            <div class="aps-cp-stat-icon"><i class="fas fa-hourglass-half"></i></div>
            <div class="aps-cp-stat-body">
                <div class="aps-cp-stat-value"><?= $stats['active_emis'] ?></div>
                <div class="aps-cp-stat-label">Upcoming Installments</div>
            </div>
        </div>
    </div>
    <div class="col-md-3 col-6">
        <div class="aps-cp-stat aps-cp-stat--green">
            <div class="aps-cp-stat-icon"><i class="fas fa-check-circle"></i></div>
            <div class="aps-cp-stat-body">
                <div class="aps-cp-stat-value">₹<?= number_format($stats['total_paid']) ?></div>
                <div class="aps-cp-stat-label">Total Paid</div>
            </div>
        </div>
    </div>
    <div class="col-md-3 col-6">
        <div class="aps-cp-stat aps-cp-stat--red">
            <div class="aps-cp-stat-icon"><i class="fas fa-exclamation-triangle"></i></div>
            <div class="aps-cp-stat-body">
                <div class="aps-cp-stat-value">₹<?= number_format($stats['total_pending']) ?></div>
                <div class="aps-cp-stat-label">Total Pending</div>
                <?php if ($stats['overdue_count'] > 0): ?>
                    <small class="text-danger fw-bold"><?= $stats['overdue_count'] ?> overdue</small>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- Next Payment Alert -->
<?php if ($stats['next_payment']): ?>
<?php $np = $stats['next_payment']; ?>
<div class="aps-cp-card mb-4">
    <div class="aps-cp-card-body">
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-3">
            <div>
                <h6 class="mb-1"><i class="fas fa-bell me-2"></i>Next Payment Due</h6>
                <div class="fw-bold"><?= !empty($np['installment_number']) ? 'Installment #' . htmlspecialchars((string)$np['installment_number']) . ' — ' : '' ?><?= htmlspecialchars($np['booking_number'] ?? '') ?></div>
                <div class="text-muted">Due: <?= date('D, d M Y', strtotime($np['due_date'])) ?> | Plot: <?= htmlspecialchars($np['plot_number'] ?? '—') ?>, <?= htmlspecialchars($np['colony_name'] ?? '') ?></div>
            </div>
            <div class="text-end">
                <div class="fs-4 fw-bold text-primary">₹<?= number_format((float)($np['amount'] ?? 0)) ?></div>
                <a href="<?= BASE_URL ?>/user/installments/<?= $np['id'] ?>/pay" class="btn btn-primary btn-sm mt-1">
                    <i class="fas fa-credit-card me-1"></i> Pay Now
                </a>
            </div>
        </div>
    </div>
</div>
<?php endif; ?>

<!-- Booking-wise EMI statements (calculations, offer savings, late interest, cancellation estimate) -->
<?php if (!empty($statements)): ?>
    <div class="mb-4">
        <h5 class="mb-3"><i class="fas fa-calculator me-1"></i>Booking-wise EMI Statement</h5>
        <?php foreach ($statements as $statement): ?>
            <?php $emiStatementPdfUrl = BASE_URL . '/user/emi-statement/' . (int)($statement['booking']['id'] ?? 0); ?>
            <?php include __DIR__ . '/../components/emi_statement_card.php'; ?>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<!-- Office-managed EMI plan (bookings flow, read-only) -->
<?php if (!empty($office_schedules)): ?>
    <div class="aps-cp-card mb-4">
        <div class="aps-cp-card-header">
            <h5><i class="fas fa-building me-2 text-primary"></i>Office-Managed EMI Plan</h5>
        </div>
        <div class="aps-cp-card-body p-0">
            <div class="table-responsive">
                <table class="aps-cp-table">
                    <thead>
                        <tr>
                            <th scope="col">#</th>
                            <th scope="col">Booking</th>
                            <th scope="col">Due Date</th>
                            <th scope="col">Amount</th>
                            <th scope="col">Status</th>
                            <th scope="col">Note</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($office_schedules as $idx => $os): ?>
                            <tr>
                                <td><?= $idx + 1 ?></td>
                                <td><?= htmlspecialchars((string)($os['booking_number'] ?? '')) ?></td>
                                <td><?= !empty($os['due_date']) ? date('d M Y', strtotime((string)$os['due_date'])) : '—' ?></td>
                                <td class="fw-bold">₹<?= number_format((float)($os['amount'] ?? 0)) ?></td>
                                <td>
                                    <span class="badge bg-<?= ($os['status'] ?? '') === 'paid' ? 'success' : (($os['status'] ?? '') === 'overdue' ? 'danger' : 'warning') ?>">
                                        <?= htmlspecialchars(ucfirst((string)($os['status'] ?? ''))) ?>
                                    </span>
                                </td>
                                <td><small class="text-muted">Payment via office / booking desk</small></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
<?php endif; ?>

<div class="alert alert-light border small mb-3">
    <i class="fas fa-info-circle me-1"></i>
    Every EMI includes interest; it is waived while the interest-free offer is active (shown per row as <em>waived</em>).
    If <strong>3 consecutive EMIs</strong> are missed (or registration is done), the offer ends and interest applies to the
    remaining balance; late installments also accrue penalty.
</div>

<!-- Installment Table -->
<div class="aps-cp-card">
    <div class="aps-cp-card-header">
        <h5><i class="fas fa-list me-2 text-primary"></i>Payment Schedule</h5>
    </div>
    <div class="aps-cp-card-body p-0">
        <?php if (empty($installments)): ?>
            <div class="aps-cp-empty">
                <div class="aps-cp-empty-icon"><i class="fas fa-calendar-check"></i></div>
                <h5>No installments yet</h5>
                <p>Book a property to start your EMI schedule.</p>
                <a href="<?= BASE_URL ?>/properties" class="btn btn-primary"><i class="fas fa-search me-1"></i> Browse Properties</a>
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="aps-cp-table">
                    <thead>
                        <tr>
                            <th scope="col">#</th>
                            <th scope="col">Booking</th>
                            <th scope="col">Plot / Colony</th>
                            <th scope="col">Due Date</th>
                            <th scope="col">Amount</th>
                            <th scope="col">Interest</th>
                            <th scope="col">Paid</th>
                            <th scope="col">Penalty</th>
                            <th scope="col">Status</th>
                            <th scope="col">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($installments as $idx => $inst):
                            $status = $inst['status'] ?? 'pending';
                            $amount = (float)($inst['amount'] ?? 0);
                            $paid = (float)($inst['paid_amount'] ?? 0);
                            $penalty = (float)($inst['accrued_penalty'] ?? 0);
                            $isOverdue = ($status !== 'paid' && $status !== 'completed' && strtotime($inst['due_date'] ?? '') < strtotime($today));
                            $isPaid = ($status === 'paid' || $status === 'completed');
                            $badgeClass = $isPaid ? 'success' : ($isOverdue ? 'danger' : 'warning');
                        ?>
                        <tr class="<?= $isOverdue ? 'table-danger' : '' ?>">
                            <td><strong><?= $idx + 1 ?></strong></td>
                            <td>
                                <small class="text-muted"><?= htmlspecialchars($inst['booking_number'] ?? '') ?></small>
                                <br>Inst #<?= htmlspecialchars((string)($inst['installment_number'] ?: ($idx + 1))) ?>
                            </td>
                            <td>
                                <?= htmlspecialchars($inst['plot_number'] ?? '—') ?>
                                <br><small class="text-muted"><?= htmlspecialchars($inst['colony_name'] ?? '') ?></small>
                            </td>
                            <td>
                                <span class="<?= $isOverdue ? 'text-danger fw-bold' : '' ?>">
                                    <?= date('d M Y', strtotime($inst['due_date'])) ?>
                                    <?php if ($isOverdue): ?>
                                        <br><small class="text-danger">Overdue</small>
                                    <?php endif; ?>
                                </span>
                            </td>
                            <td class="fw-bold">₹<?= number_format($amount) ?></td>
                            <td>
                                ₹<?= number_format((float)($inst['interest'] ?? 0)) ?>
                                <?php if ((float)($inst['waived_interest'] ?? 0) > 0): ?>
                                    <br><small class="text-success">waived ₹<?= number_format((float)$inst['waived_interest']) ?></small>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if ($isPaid): ?>
                                    <span class="text-success">₹<?= number_format($paid) ?></span>
                                <?php else: ?>
                                    <span class="text-muted">₹<?= number_format($paid) ?></span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if ($penalty > 0): ?>
                                    <span class="text-danger fw-bold">₹<?= number_format($penalty) ?></span>
                                <?php else: ?>
                                    <span class="text-muted">₹0</span>
                                <?php endif; ?>
                                <?php $est = (float)($lateEst[(int)($inst['id'] ?? 0)] ?? 0); ?>
                                <?php if ($est > 0): ?>
                                    <br><small class="text-danger">est. ₹<?= number_format($est) ?></small>
                                <?php endif; ?>
                            </td>
                            <td>
                                <span class="badge bg-<?= $badgeClass ?>">
                                    <?php if ($isPaid): ?><i class="fas fa-check me-1"></i>Paid
                                    <?php elseif ($isOverdue): ?><i class="fas fa-exclamation me-1"></i>Overdue
                                    <?php else: ?><i class="fas fa-hourglass me-1"></i>Due
                                    <?php endif; ?>
                                </span>
                            </td>
                            <td>
                                <?php if (!$isPaid): ?>
                                    <a href="<?= BASE_URL ?>/user/installments/<?= $inst['id'] ?>/pay" class="btn btn-primary btn-sm">
                                        <i class="fas fa-credit-card me-1"></i> Pay
                                    </a>
                                    <a href="<?= BASE_URL ?>/user/installments/<?= $inst['id'] ?>/demand-letter" class="btn btn-outline-secondary btn-sm" title="Demand Letter">
                                        <i class="fas fa-file-alt"></i>
                                    </a>
                                <?php else: ?>
                                    <span class="text-success"><i class="fas fa-check-circle"></i></span>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>
