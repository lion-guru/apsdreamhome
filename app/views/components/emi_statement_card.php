<?php
/**
 * Shared EMI statement card (customer + admin).
 * Expects $statement = App\Services\Finance\EMIStatementService::forBooking().
 * Read-only: renders numbers only, no forms, no actions.
 */
if (empty($statement) || !is_array($statement)) {
    return;
}
$s   = $statement;
$b   = $s['booking'] ?? [];
$sch = $s['schedule'] ?? [];
$late = $s['late'] ?? [];
$off = $s['offer'] ?? [];
$reg = $s['registration'] ?? [];
$can = $s['cancellation'] ?? [];
$money = static fn($v): string => '₹' . number_format((float)$v, 2);
$e = static fn($v): string => htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
?>
<div class="card border-0 shadow-sm mb-4">
    <div class="card-header bg-white d-flex justify-content-between align-items-center flex-wrap gap-2">
        <h5 class="mb-0"><i class="fas fa-calculator me-2"></i>EMI Statement<?= !empty($b['booking_number']) ? ' — ' . $e($b['booking_number']) : '' ?></h5>
        <div class="d-flex align-items-center gap-2 flex-wrap">
            <?php if (!empty($emiStatementPdfUrl)): ?>
                <a class="btn btn-sm btn-outline-primary" href="<?= $e($emiStatementPdfUrl) ?>">
                    <i class="fas fa-file-pdf me-1"></i>Download PDF
                </a>
            <?php endif; ?>
            <small class="text-muted">read-only · <?= $e($s['generated_at'] ?? '') ?></small>
        </div>
    </div>
    <div class="card-body">
        <div class="row g-3 text-center">
            <div class="col-6 col-md-3">
                <div class="border rounded p-2 h-100">
                    <div class="text-muted small">Scheduled</div>
                    <div class="fw-bold"><?= $money($sch['scheduled'] ?? 0) ?></div>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="border rounded p-2 h-100">
                    <div class="text-muted small">Paid</div>
                    <div class="fw-bold text-success"><?= $money($sch['paid'] ?? 0) ?></div>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="border rounded p-2 h-100">
                    <div class="text-muted small">Outstanding</div>
                    <div class="fw-bold text-primary"><?= $money($sch['outstanding'] ?? 0) ?></div>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="border rounded p-2 h-100">
                    <div class="text-muted small">Overdue (<?= (int)($sch['overdue_rows'] ?? 0) ?> rows)</div>
                    <div class="fw-bold text-danger"><?= $money($sch['overdue_amount'] ?? 0) ?></div>
                </div>
            </div>
        </div>

        <div class="row g-4 mt-1">
            <div class="col-md-6">
                <h6 class="fw-bold"><i class="fas fa-percent me-1"></i>Interest in your EMI</h6>
                <div class="table-responsive"><table class="table table-sm mb-0">
                    <tbody>
                        <tr><td>Interest already paid</td><td class="text-end"><?= $money($sch['interest_paid'] ?? 0) ?></td></tr>
                        <tr><td>Interest remaining in schedule</td><td class="text-end"><?= $money($sch['interest_remaining'] ?? 0) ?></td></tr>
                        <tr><td>Next due date</td><td class="text-end"><?= !empty($sch['next_due']) ? $e($sch['next_due']) : '—' ?></td></tr>
                    </tbody>
                </table></div>
                <?php if (!empty($s['interest_by_fy']) && is_array($s['interest_by_fy'])): ?>
                    <div class="small text-muted mt-1">
                        Interest paid by FY:
                        <?php foreach ($s['interest_by_fy'] as $fyLabel => $fyAmount): ?>
                            <span class="badge bg-light text-dark border me-1"><?= $e($fyLabel) ?>: <?= $money($fyAmount) ?></span>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
            <div class="col-md-6">
                <h6 class="fw-bold"><i class="fas fa-gift me-1"></i>Interest-free offer</h6>
                <?php if (!empty($off['available'])): ?>
                    <div class="mb-1">
                        <span class="badge bg-<?= !empty($off['active']) ? 'success' : 'secondary' ?>">
                            <?= !empty($off['active']) ? 'Active' : 'Not active' ?>
                        </span>
                        <span class="ms-2"><?= (int)($off['interest_free_months'] ?? 0) ?> months interest-free</span>
                    </div>
                    <div>Interest waived so far: <strong class="text-success"><?= $money($off['waived_interest'] ?? 0) ?></strong></div>
                    <div class="small text-muted">Loan <?= $e($off['loan_number'] ?? ('#' . (int)($off['loan_id'] ?? 0))) ?> · balance <?= $money($off['balance_amount'] ?? 0) ?></div>
                    <div class="small text-muted mt-1"><?= $e($off['note'] ?? '') ?></div>
                <?php else: ?>
                    <div class="text-muted"><?= $e($off['note'] ?? 'No interest-free offer linked to this booking.') ?></div>
                    <?php if (!empty($off['quote'])): $q = $off['quote']; ?>
                        <div class="small mt-2">
                            <span class="badge bg-info text-dark">Indicative offer</span>
                            normal EMI <?= $money($q['normal_emi'] ?? 0) ?> → offer EMI <?= $money($q['offer_emi'] ?? 0) ?>
                            <br>possible savings: <strong class="text-success"><?= $money($q['total_savings'] ?? 0) ?></strong>
                            (<?= $e($q['savings_percentage'] ?? 0) ?>%)
                        </div>
                    <?php endif; ?>
                <?php endif; ?>
                <?php if ((float)($off['applied_waived'] ?? 0) > 0): ?>
                    <div class="small text-success mt-1"><i class="fas fa-check-circle me-1"></i>Interest already waived on this schedule: <strong><?= $money($off['applied_waived']) ?></strong></div>
                <?php endif; ?>
            </div>
        </div>

        <div class="row g-4 mt-1">
            <div class="col-md-6">
                <h6 class="fw-bold"><i class="fas fa-exclamation-triangle me-1"></i>Late-payment interest</h6>
                <div class="table-responsive"><table class="table table-sm mb-0">
                    <tbody>
                        <tr><td>Recorded by system</td><td class="text-end text-danger"><?= $money($late['recorded_penalty'] ?? 0) ?></td></tr>
                        <tr><td>Indicative estimate</td><td class="text-end"><?= $money($late['estimated_penalty'] ?? 0) ?></td></tr>
                        <tr><td>Rows inside waiver window</td><td class="text-end"><?= (int)($late['rows_in_waiver_window'] ?? 0) ?></td></tr>
                        <tr><td>Waiver valid till</td><td class="text-end"><?= !empty($late['waiver_until']) ? $e($late['waiver_until']) : '—' ?></td></tr>
                    </tbody>
                </table></div>
                <div class="small text-muted mt-1">
                    <?= (int)($late['grace_days'] ?? 5) ?>-day grace, then <?= $e($late['penalty_rate_pa'] ?? 18) ?>% p.a.
                    Waiver window = <?= (int)($late['interest_free_months'] ?? 36) ?> months from booking (penalty waiver; EMI interest is separate).
                    The accounts engine applies the deed's own rules, so the recorded figure may differ.
                </div>
            </div>
            <div class="col-md-6">
                <h6 class="fw-bold"><i class="fas fa-ban me-1"></i>If cancelled today</h6>
                <div class="table-responsive"><table class="table table-sm mb-0">
                    <tbody>
                        <tr><td>Deduction slab (<?= (int)($can['days_since_booking'] ?? 0) ?> days)</td><td class="text-end"><?= (int)($can['slab_pct'] ?? 0) ?>% of <?= $money($can['consideration'] ?? 0) ?></td></tr>
                        <tr><td>Deduction</td><td class="text-end text-danger"><?= $money($can['deduction'] ?? 0) ?></td></tr>
                        <tr><td>Paid to date</td><td class="text-end"><?= $money($can['paid_to_date'] ?? 0) ?></td></tr>
                        <tr><td>Estimated refund</td><td class="text-end fw-bold"><?= $money($can['refund_estimate'] ?? 0) ?></td></tr>
                    </tbody>
                </table></div>
                <div class="small text-muted mt-1">
                    Non-refundable token <?= $money($can['non_refundable_token'] ?? 0) ?>
                    (booking amount paid <?= $money($can['booking_amount_paid'] ?? 0) ?>). <?= $e($can['note'] ?? '') ?>
                </div>
                <div class="small text-muted mt-1">
                    Slab by booking age:
                    <?php foreach (($can['slab_table'] ?? []) as $tier): ?>
                        <span class="me-1"><?= $e($tier[0] ?? '') ?>: <strong><?= (int)($tier[1] ?? 0) ?>%</strong></span>
                    <?php endforeach; ?>
                    (on plot consideration; refund = paid &minus; deduction, minimum 0)
                </div>
            </div>
        </div>

        <div class="alert alert-light border small mb-0 mt-3">
            <i class="fas fa-info-circle me-1"></i>
            Registration status: <strong><?= $e($reg['status'] ?? 'unknown') ?></strong>.
            Stage: <strong><?= $e($b['stage'] ?? ($b['status'] ?? 'unknown')) ?></strong>. <?= $e($reg['note'] ?? '') ?>
            All figures are calculated from the live schedule; the late charge estimate is per company policy,
            the recorded figure is what the system has actually applied. Cancellation is an estimate only.
        </div>
    </div>
</div>
