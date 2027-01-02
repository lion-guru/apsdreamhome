<?php
$page_title = $page_title ?? 'EMI Schedule';
$base = defined('BASE_URL') ? BASE_URL : '/' . trim(dirname($_SERVER['SCRIPT_NAME'] ?? ''), '/');
$plot = $plot ?? [];
$bookings = $bookings ?? [];
$schedules = $schedules ?? [];
$plans = $plans ?? [];
$plotId = $plot['id'] ?? 0;
?>
<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2 class="mb-1"><i class="fas fa-calendar-check text-teal me-2"></i> EMI Schedule</h2>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-0 small">
                    <li class="breadcrumb-item"><a href="<?= htmlspecialchars($base) ?>/admin/erp">Dashboard</a></li>
                    <li class="breadcrumb-item"><a href="<?= htmlspecialchars($base) ?>/admin/plots">Plots</a></li>
                    <li class="breadcrumb-item"><a href="<?= htmlspecialchars($base) ?>/admin/plots/<?= (int)$plotId ?>">Plot <?= htmlspecialchars($plot['plot_number'] ?? ('#' . $plotId)) ?></a></li>
                    <li class="breadcrumb-item active">EMI Schedule</li>
                </ol>
            </nav>
        </div>
        <a href="<?= htmlspecialchars($base) ?>/admin/plots/<?= (int)$plotId ?>" class="btn btn-outline-secondary">
            <i class="fas fa-arrow-left me-2"></i> Back to Plot
        </a>
    </div>

    <?php if (function_exists('getFlashMessage')): ?>
        <?php $flash = getFlashMessage('success'); if ($flash): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <?= htmlspecialchars($flash) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>
    <?php endif; ?>

    <!-- Plot summary -->
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-header bg-white"><h5 class="mb-0">Plot Information</h5></div>
        <div class="card-body">
            <div class="row">
                <div class="col-md-3"><p class="text-muted mb-1 small">Plot</p><h6><?= htmlspecialchars($plot['plot_number'] ?? '-') ?></h6></div>
                <div class="col-md-3"><p class="text-muted mb-1 small">Colony</p><h6><?= htmlspecialchars($plot['colony_name'] ?? '-') ?></h6></div>
                <div class="col-md-3"><p class="text-muted mb-1 small">Total Price</p><h6>₹<?= number_format((float)($plot['total_price'] ?? 0)) ?></h6></div>
                <div class="col-md-3"><p class="text-muted mb-1 small">Status</p><h6><?= htmlspecialchars(ucfirst($plot['status'] ?? '-')) ?></h6></div>
            </div>
        </div>
    </div>

    <?php if (empty($bookings)): ?>
        <div class="card border-info mb-4" data-static-info>
            <div class="card-body d-flex align-items-start">
                <i class="fas fa-info-circle text-info me-3 mt-1"></i>
                <div>
                    <?php if (in_array(strtolower($plot['status'] ?? ''), ['booked', 'sold'], true)): ?>
                        <strong>Plot is marked <?= htmlspecialchars(ucfirst($plot['status'])) ?> but has no booking or customer linked.</strong>
                        <p class="mb-0 text-muted small">The EMI schedule of the booking customer appears here once a booking is created for this plot and an EMI plan is attached. No customer data exists for this plot yet.</p>
                    <?php else: ?>
                        <strong>No bookings found for this plot.</strong>
                        <p class="mb-0 text-muted small">The EMI schedule of the booking customer appears here once a booking with an EMI plan is created.</p>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    <?php else: ?>
        <!-- Bookings -->
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-white"><h5 class="mb-0">Bookings (<?= count($bookings) ?>)</h5></div>
            <div class="card-body p-0 table-responsive">
                <table class="table table-hover mb-0">
                    <thead class="table-light"><tr><th>Booking #</th><th>Customer</th><th>Type</th><th>Status</th><th>Amount</th><th>Date</th></tr></thead>
                    <tbody>
                    <?php foreach ($bookings as $b): ?>
                        <tr>
                            <td><?= htmlspecialchars($b['booking_number'] ?? ('#' . $b['id'])) ?></td>
                            <td><?= htmlspecialchars($b['customer_name'] ?? '-') ?></td>
                            <td><?= htmlspecialchars($b['booking_type'] ?? '-') ?></td>
                            <td><?= htmlspecialchars(ucfirst($b['status'] ?? '-')) ?></td>
                            <td>₹<?= number_format((float)($b['total_amount'] ?? $b['amount'] ?? 0)) ?></td>
                            <td><?= htmlspecialchars($b['booking_date'] ?? $b['created_at'] ?? '-') ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Installments -->
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-white"><h5 class="mb-0">EMI Installments (<?= count($schedules) ?>)</h5></div>
            <div class="card-body p-0 table-responsive">
                <?php if (empty($schedules)): ?>
                    <div class="p-4 text-muted">No EMI installments found for these bookings.</div>
                <?php else: ?>
                    <table class="table table-hover mb-0">
                        <thead class="table-light"><tr><th>#</th><th>Amount</th><th>Principal</th><th>Interest</th><th>Balance</th><th>Due Date</th><th>Status</th><th>Paid</th><th>Penalty</th></tr></thead>
                        <tbody>
                        <?php
                        $totAmount = $totPaid = $totPenalty = 0.0;
                        foreach ($schedules as $s):
                            $st = strtolower($s['status'] ?? '');
                            $badge = $st === 'paid' ? 'success' : ($st === 'overdue' ? 'danger' : ($st === 'partial' ? 'info' : 'warning'));
                            $totAmount += (float)($s['amount'] ?? 0);
                            $totPaid += (float)($s['paid_amount'] ?? 0);
                            $totPenalty += (float)($s['late_fee'] ?? 0);
                        ?>
                            <tr>
                                <td><?= (int)($s['emi_number'] ?? 0) ?></td>
                                <td>₹<?= number_format((float)($s['amount'] ?? 0)) ?></td>
                                <td>₹<?= number_format((float)($s['principal'] ?? 0)) ?></td>
                                <td>₹<?= number_format((float)($s['interest'] ?? 0)) ?></td>
                                <td>₹<?= number_format((float)($s['closing_balance'] ?? 0)) ?></td>
                                <td><?= htmlspecialchars($s['due_date'] ?? '-') ?></td>
                                <td><span class="badge bg-<?= $badge ?>"><?= htmlspecialchars(ucfirst($s['status'] ?? '-')) ?></span></td>
                                <td>
                                    <?= htmlspecialchars($s['paid_date'] ?? '-') ?>
                                    <?= !empty($s['paid_amount']) ? ' <small class="text-muted">₹' . number_format((float)$s['paid_amount']) . '</small>' : '' ?>
                                    <?php if (!in_array($st, ['paid', 'waived'], true)): ?>
                                        <form method="POST" action="<?= htmlspecialchars($base) ?>/admin/plots/<?= (int)$plotId ?>/emi-payment" class="d-flex gap-1 mt-1 align-items-center flex-wrap">
                                            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'] ?? '') ?>">
                                            <input type="hidden" name="installment_id" value="<?= (int)($s['id'] ?? 0) ?>">
                                            <input type="number" name="amount" step="0.01" min="1" class="form-control form-control-sm" style="width:95px" value="<?= number_format((float)($s['amount'] ?? 0) - (float)($s['paid_amount'] ?? 0), 2, '.', '') ?>" aria-label="Payment amount">
                                            <select name="payment_mode" class="form-select form-select-sm" style="width:85px" aria-label="Payment mode">
                                                <option value="neft">NEFT</option><option value="upi">UPI</option><option value="cheque">Cheque</option><option value="cash">Cash</option>
                                            </select>
                                            <input type="text" name="transaction_ref" class="form-control form-control-sm" style="width:120px" placeholder="UTR/ref" aria-label="Reference">
                                            <input type="text" name="deposit_to" class="form-control form-control-sm" style="width:120px" placeholder="Deposited to" aria-label="Deposited to">
                                            <button type="submit" class="btn btn-sm btn-outline-success" onclick="return confirm('Record this EMI payment?');" title="Record payment"><i class="fas fa-check"></i></button>
                                        </form>
                                    <?php endif; ?>
                                </td>
                                <td><?= (float)($s['late_fee'] ?? 0) > 0 ? '₹' . number_format((float)$s['late_fee']) : '—' ?></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                        <tfoot class="table-light">
                            <tr>
                                <th>Total</th>
                                <th>₹<?= number_format($totAmount) ?></th>
                                <th colspan="3"></th>
                                <th></th>
                                <th></th>
                                <th>Collected ₹<?= number_format($totPaid) ?></th>
                                <th>₹<?= number_format($totPenalty) ?></th>
                            </tr>
                        </tfoot>
                    </table>
                <?php endif; ?>
            </div>
        </div>

        <!-- Plans -->
        <?php if (!empty($plans)): ?>
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-white"><h5 class="mb-0">EMI Plans (<?= count($plans) ?>)</h5></div>
            <div class="card-body p-0 table-responsive">
                <table class="table table-hover mb-0">
                    <thead class="table-light"><tr><th>Plan #</th><th>Customer</th><th>Total</th><th>EMI</th><th>Tenure</th><th>Status</th></tr></thead>
                    <tbody>
                    <?php foreach ($plans as $p): ?>
                        <tr>
                            <td>#<?= (int)($p['id'] ?? 0) ?></td>
                            <td><?= htmlspecialchars($p['customer_name'] ?? '-') ?></td>
                            <td>₹<?= number_format((float)($p['total_amount'] ?? 0)) ?></td>
                            <td>₹<?= number_format((float)($p['emi_amount'] ?? 0)) ?></td>
                            <td><?= (int)($p['tenure_months'] ?? 0) ?> mo</td>
                            <td><?= htmlspecialchars(ucfirst($p['status'] ?? '-')) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
        <?php endif; ?>
    <?php endif; ?>
</div>
