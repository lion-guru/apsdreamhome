<?php
$bookings = $bookings ?? [];
$refundProgress = is_array($refund_progress ?? null) ? $refund_progress : [];
$cancelEstimates = is_array($cancel_estimates ?? null) ? $cancel_estimates : [];
$csrf = htmlspecialchars($_SESSION['csrf_token'] ?? '');
$money = static fn($v) => '₹' . number_format((float)$v);
$statusCls = ['cancelled' => 'danger', 'pending' => 'secondary'];
?>
<div class="container-fluid px-4 py-4">
    <h4 class="mb-1">Cancel a Booking</h4>
    <p class="text-muted">
        This records a cancellation <strong>request</strong>. Cancellation charges are assessed by our team
        as per your booking agreement and the deed slab shown below - submitting does not itself refund anything.
    </p>

    <div class="card border-0 shadow-sm mb-4">
        <div class="card-body">
            <h6 class="fw-bold mb-3"><i class="fas fa-gavel me-1"></i>Cancellation deduction policy (deed slab)</h6>
            <div class="table-responsive">
                <table class="table table-sm align-middle mb-0">
                    <thead>
                        <tr><th scope="col">Booking age</th><th scope="col">Deduction on plot value</th></tr>
                    </thead>
                    <tbody>
                        <?php foreach (($slab_tiers ?? []) as $tier): ?>
                            <?php $tierPct = (int)($tier[1] ?? 0); ?>
                            <tr>
                                <td><?= htmlspecialchars((string)($tier[0] ?? '')) ?></td>
                                <td class="fw-bold <?= $tierPct > 15 ? 'text-danger' : ($tierPct > 5 ? '' : 'text-success') ?>"><?= $tierPct ?>%</td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <div class="small text-muted mt-2">
                Refund = amount paid &minus; deduction (minimum 0). The booking token/amount is non-refundable.
                If the deduction is higher than what you have paid, nothing is refunded. Final settlement is approved by management.
                <a href="<?= BASE_URL ?>/legal/cancellation-policy" target="_blank">Read the full policy</a>
            </div>
        </div>
    </div>

    <?php if (empty($bookings)): ?>
        <div class="card border-0 shadow-sm"><div class="card-body text-center text-muted py-5">You have no bookings yet.</div></div>
    <?php endif; ?>

    <?php foreach ($bookings as $b): ?>
        <?php
        $bid = (int)$b['id'];
        $rp = $refundProgress[$bid] ?? null;
        $ce = $cancelEstimates[$bid] ?? null;
        $isCancelled = strtolower((string)($b['status'] ?? '')) === 'cancelled';
        ?>
        <div class="card border-0 shadow-sm mb-3">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-start flex-wrap gap-2">
                    <div>
                        <h6 class="mb-1 fw-bold"><?= htmlspecialchars($b['booking_number'] ?? ('#' . $bid)) ?></h6>
                        <span class="badge bg-<?= htmlspecialchars($statusCls[strtolower((string)($b['status'] ?? ''))] ?? 'secondary') ?>">
                            <?= htmlspecialchars($b['status'] ?? '-') ?>
                        </span>
                        <small class="text-muted ms-2">Booked on <?= htmlspecialchars($b['created_at'] ?? '') ?></small>
                    </div>
                    <div class="text-end">
                        <div class="small text-muted">Paid so far</div>
                        <div class="fw-bold"><?= $money($b['paid_total'] ?? 0) ?></div>
                    </div>
                </div>

                <?php if (!$isCancelled && $ce): ?>
                    <div class="alert alert-warning mt-3 mb-3">
                        <div class="fw-bold mb-2"><i class="fas fa-calculator me-1"></i> If cancelled today</div>
                        <div class="row g-2 small">
                            <div class="col-6 col-md-3">
                                <div class="text-muted">Deduction slab</div>
                                <div class="fw-bold"><?= (int)$ce['slab_pct'] ?>% (<?= (int)$ce['days_since_booking'] ?> days)</div>
                            </div>
                            <div class="col-6 col-md-3">
                                <div class="text-muted">Plot consideration</div>
                                <div class="fw-bold"><?= $money($ce['consideration'] ?? 0) ?></div>
                            </div>
                            <div class="col-6 col-md-3">
                                <div class="text-muted">Deduction</div>
                                <div class="fw-bold text-danger"><?= $money($ce['deduction'] ?? 0) ?></div>
                            </div>
                            <div class="col-6 col-md-3">
                                <div class="text-muted">Estimated refund</div>
                                <div class="fw-bold text-success"><?= $money($ce['refund_estimate'] ?? 0) ?></div>
                            </div>
                        </div>
                        <div class="small text-muted mt-2">
                            Booking amount <?= $money($ce['non_refundable_booking_amount'] ?? 0) ?> is non-refundable.
                            The slab is on the plot consideration by booking age (25% up to 1 year, then 20/15/10/5%).
                            Final settlement is approved by the management.
                            <a href="<?= BASE_URL ?>/legal/cancellation-policy" target="_blank">Full cancellation policy</a>
                        </div>
                    </div>

                    <form method="POST" action="<?= BASE_URL ?>/user/cancel-booking/submit"
                          onsubmit="return confirm('Request cancellation?\n\nDeduction: <?= number_format((float)($ce['deduction'] ?? 0)) ?> (<?= (int)($ce['slab_pct'] ?? 0) ?>%)\nEstimated refund: <?= number_format((float)($ce['refund_estimate'] ?? 0)) ?>\n\nThis only records a request; the final settlement is assessed by the team.');">
                        <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
                        <input type="hidden" name="booking_id" value="<?= $bid ?>">
                        <button class="btn btn-outline-danger btn-sm" type="submit">
                            <i class="fas fa-ban me-1"></i>Request cancellation
                        </button>
                    </form>
                <?php elseif ($isCancelled && $rp): ?>
                    <div class="small mt-3">
                        <div>Refund: <strong><?= $money($rp['refund_amount']) ?></strong>
                            <span class="badge bg-<?= $rp['status'] === 'processed' ? 'success' : 'warning' ?>"><?= htmlspecialchars($rp['status']) ?></span>
                        </div>
                        <?php if ((int)$rp['installments_total'] > 0): ?>
                            <div class="text-muted">
                                Kistein paid: <?= (int)$rp['installments_paid'] ?>/<?= (int)$rp['installments_total'] ?>
                                &middot; Mil gaya: <?= $money($rp['paid_sum']) ?>
                                &middot; <strong>Bacha: <?= $money($rp['remaining']) ?></strong>
                            </div>
                            <?php if (!empty($rp['next_due'])): ?>
                                <div class="text-muted">Agli kist: <?= htmlspecialchars((string)$rp['next_due']) ?></div>
                            <?php endif; ?>
                        <?php else: ?>
                            <div class="text-muted">Refund schedule abhi nahi bana - team process karegi to yahan kishten dikhengi.</div>
                        <?php endif; ?>
                    </div>
                <?php elseif ($isCancelled): ?>
                    <span class="text-muted small">Already cancelled</span>
                <?php endif; ?>
                <?php if ($isCancelled): ?>
                    <a class="btn btn-sm btn-outline-secondary mt-2" target="_blank"
                       href="<?= BASE_URL ?>/user/print-cancellation-deed?booking_id=<?= $bid ?>">
                        <i class="fas fa-print me-1"></i>Print settlement deed
                    </a>
                <?php endif; ?>
            </div>
        </div>
    <?php endforeach; ?>
</div>
