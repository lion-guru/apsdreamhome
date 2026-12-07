<?php
/**
 * Customer self-service: Property Tax Dues (read-only, v1).
 *
 * Data comes from PropertyTaxController::myDues():
 *  - $assessments            rows from property_tax_assessments
 *  - $payments               rows from property_tax_payments
 *  - $total_assessed         SUM(total_due) over the displayed assessments
 *  - $total_paid             SUM(paid_amount) over the displayed assessments
 *  - $total_outstanding      SUM(balance_due) over the displayed assessments
 *  - $payments_verified_total SUM(total_paid) of verified payments only
 */
$assessments = $assessments ?? [];
$payments = $payments ?? [];
$total_assessed = (float)($total_assessed ?? 0);
$total_paid = (float)($total_paid ?? 0);
$total_outstanding = (float)($total_outstanding ?? 0);
$payments_verified_total = (float)($payments_verified_total ?? 0);
$base = defined('BASE_URL') ? BASE_URL : '';
$e = function ($v) { return htmlspecialchars((string)($v ?? ''), ENT_QUOTES, 'UTF-8'); };
$fmtDate = function ($v) {
    if (empty($v) || $v === '0000-00-00' || $v === '0000-00-00 00:00:00') {
        return '—';
    }
    $ts = strtotime((string)$v);
    return $ts ? date('d M Y', $ts) : '—';
};
$statusBadge = function ($status) use ($e) {
    $s = strtolower((string)($status ?? ''));
    $map = [
        'paid'      => 'bg-success',
        'partial'   => 'bg-warning text-dark',
        'pending'   => 'bg-danger',
        'overdue'   => 'bg-danger',
        'disputed'  => 'bg-warning text-dark',
        'exempted'  => 'bg-secondary',
        'verified'  => 'bg-success',
        'rejected'  => 'bg-danger',
        'bounced'   => 'bg-danger',
    ];
    $cls = $map[$s] ?? 'bg-light text-dark border';
    return '<span class="badge ' . $cls . '">' . $e($s !== '' ? ucfirst($s) : '—') . '</span>';
};
?>
<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
        <div>
            <h2 class="fw-bold mb-1"><i class="fas fa-landmark text-primary me-2"></i>My Property Tax Dues</h2>
            <p class="text-muted mb-0">Property tax assessed on your plot(s) and payments recorded against them</p>
        </div>
        <div>
            <a href="<?= $e($base) ?>/user/dashboard" class="btn btn-outline-secondary">
                <i class="fas fa-arrow-left me-1"></i> Dashboard
            </a>
        </div>
    </div>

    <!-- Summary cards (assessments ledger) -->
    <div class="row g-3 mb-4">
        <div class="col-md-4">
            <div class="card border-0 shadow-sm rounded-3 p-3 bg-white border-start border-primary border-4">
                <span class="text-muted small">Total Assessed</span>
                <h3 class="mb-0 fw-bold">₹<?= number_format($total_assessed, 2) ?></h3>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card border-0 shadow-sm rounded-3 p-3 bg-white border-start border-success border-4">
                <span class="text-muted small">Total Paid (as per assessments)</span>
                <h3 class="mb-0 fw-bold text-success">₹<?= number_format($total_paid, 2) ?></h3>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card border-0 shadow-sm rounded-3 p-3 bg-white border-start border-danger border-4">
                <span class="text-muted small">Total Outstanding</span>
                <h3 class="mb-0 fw-bold text-danger">₹<?= number_format($total_outstanding, 2) ?></h3>
            </div>
        </div>
    </div>

    <!-- Assessments -->
    <div class="card border-0 shadow-sm rounded-3 mb-4">
        <div class="card-header bg-white py-3">
            <h5 class="mb-0 fw-bold"><i class="fas fa-file-invoice-dollar me-2 text-primary"></i>Tax Assessments</h5>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light small">
                        <tr>
                            <th scope="col">Assessment Year</th>
                            <th scope="col">Colony &amp; Plot</th>
                            <th scope="col">Property Type</th>
                            <th scope="col">Due Date</th>
                            <th scope="col" class="text-end">Assessed (Total Due)</th>
                            <th scope="col" class="text-end">Paid</th>
                            <th scope="col" class="text-end">Balance Due</th>
                            <th scope="col">Status</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php if (empty($assessments)): ?>
                        <tr>
                            <td colspan="8" class="text-center text-muted py-5">
                                <i class="fas fa-check-circle fa-2x mb-2 text-success d-block opacity-50"></i>
                                No property tax assessments found for your account.
                            </td>
                        </tr>
                    <?php else: foreach ($assessments as $a): ?>
                        <tr>
                            <td class="fw-semibold"><?= $e($a['assessment_year'] ?? '') ?></td>
                            <td>
                                <div class="fw-medium"><?= $e(($a['colony_name'] ?? '') !== '' ? $a['colony_name'] : ('Property #' . (int)($a['property_id'] ?? 0))) ?></div>
                                <span class="badge bg-light text-dark border">Plot <?= $e(($a['plot_number'] ?? '') !== '' ? $a['plot_number'] : ('#' . (int)($a['property_id'] ?? 0))) ?><?= !empty($a['block']) ? ' (' . $e($a['block']) . ')' : '' ?></span>
                            </td>
                            <td><?= $e(ucfirst(str_replace('_', ' ', (string)($a['property_type'] ?? '')))) ?></td>
                            <td><?= $e($fmtDate($a['due_date'] ?? null)) ?></td>
                            <td class="text-end fw-bold">₹<?= number_format((float)($a['total_due'] ?? 0), 2) ?></td>
                            <td class="text-end text-success fw-semibold">₹<?= number_format((float)($a['paid_amount'] ?? 0), 2) ?></td>
                            <td class="text-end fw-bold">₹<?= number_format((float)($a['balance_due'] ?? 0), 2) ?></td>
                            <td><?= $statusBadge($a['status'] ?? '') ?></td>
                        </tr>
                    <?php endforeach; endif; ?>
                    </tbody>
                    <?php if (!empty($assessments)): ?>
                    <tfoot class="table-light fw-bold">
                        <tr>
                            <td colspan="4" class="text-end">Totals</td>
                            <td class="text-end">₹<?= number_format($total_assessed, 2) ?></td>
                            <td class="text-end">₹<?= number_format($total_paid, 2) ?></td>
                            <td class="text-end">₹<?= number_format($total_outstanding, 2) ?></td>
                            <td></td>
                        </tr>
                    </tfoot>
                    <?php endif; ?>
                </table>
            </div>
        </div>
    </div>

    <!-- Payments ledger -->
    <div class="card border-0 shadow-sm rounded-3">
        <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
            <h5 class="mb-0 fw-bold"><i class="fas fa-receipt me-2 text-primary"></i>Payments Recorded</h5>
            <span class="text-muted small">Verified payments total: <strong class="text-success">₹<?= number_format($payments_verified_total, 2) ?></strong></span>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light small">
                        <tr>
                            <th scope="col">Payment Date</th>
                            <th scope="col">Receipt No.</th>
                            <th scope="col">Mode</th>
                            <th scope="col">Colony &amp; Plot</th>
                            <th scope="col">Assessment Year</th>
                            <th scope="col" class="text-end">Amount Paid</th>
                            <th scope="col">Status</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php if (empty($payments)): ?>
                        <tr>
                            <td colspan="7" class="text-center text-muted py-5">
                                <i class="fas fa-receipt fa-2x mb-2 text-muted d-block opacity-50"></i>
                                No property tax payments recorded for your account yet.
                            </td>
                        </tr>
                    <?php else: foreach ($payments as $pay): ?>
                        <tr>
                            <td class="fw-semibold"><?= $e($fmtDate($pay['payment_date'] ?? null)) ?></td>
                            <td><?= $e($pay['receipt_number'] ?? '') ?></td>
                            <td><?= $e(ucfirst((string)($pay['payment_mode'] ?? ''))) ?></td>
                            <td>
                                <?php if (!empty($pay['plot_number']) || !empty($pay['colony_name'])): ?>
                                    <div class="fw-medium"><?= $e($pay['colony_name'] ?? '') ?></div>
                                    <span class="badge bg-light text-dark border">Plot <?= $e($pay['plot_number'] ?? '') ?><?= !empty($pay['block']) ? ' (' . $e($pay['block']) . ')' : '' ?></span>
                                <?php else: ?>
                                    <span class="text-muted">—</span>
                                <?php endif; ?>
                            </td>
                            <td><?= $e($pay['master_assessment_year'] ?? '') ?></td>
                            <td class="text-end fw-bold">₹<?= number_format((float)($pay['total_paid'] ?? 0), 2) ?></td>
                            <td><?= $statusBadge($pay['status'] ?? '') ?></td>
                        </tr>
                    <?php endforeach; endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="text-muted small text-center mt-4">
        <i class="fas fa-info-circle me-1 text-primary"></i>
        This page is read-only. If a payment you made is missing or an amount looks incorrect, please contact our support team with your receipt number.
    </div>
</div>
