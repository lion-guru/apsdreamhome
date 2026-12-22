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
    <p class="text-muted">This records a cancellation <strong>request</strong>. Cancellation charges are assessed by our team as per your booking agreement — submitting this does not itself refund anything.</p>

    <div class="card border-0 shadow-sm"><div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead><tr><th scope="col">Booking</th><th scope="col">Status</th><th scope="col">Booked on</th><th scope="col">Paid so far</th><th scope="col">Action</th></tr></thead>
            <tbody>
            <?php if (empty($bookings)): ?>
                <tr><td colspan="5" class="text-center text-muted py-4">You have no bookings yet.</td></tr>
            <?php endif; ?>
            <?php foreach ($bookings as $b): ?>
                <?php $rp = $refundProgress[(int)$b['id']] ?? null; ?>
                <tr>
                    <td class="fw-semibold"><?= htmlspecialchars($b['booking_number'] ?? ('#' . (int)$b['id'])) ?></td>
                    <td><span class="badge bg-<?= htmlspecialchars($statusCls[strtolower((string)($b['status'] ?? ''))] ?? 'secondary') ?>"><?= htmlspecialchars($b['status'] ?? '-') ?></span></td>
                    <td><small class="text-muted"><?= htmlspecialchars($b['created_at'] ?? '') ?></small></td>
                    <td>
                        <?= $money($b['paid_total'] ?? 0) ?>
                        <?php $ce = $cancelEstimates[(int)$b['id']] ?? null; ?>
                        <?php if ($ce): ?>
                            <div class="small text-danger mt-1">
                                If cancelled today: <?= (int)$ce['slab_pct'] ?>% deduction
                                (<?= $money($ce['deduction']) ?>) &rarr; est. refund <?= $money($ce['refund_estimate']) ?>
                            </div>
                            <div class="small text-muted">Slab is on the plot consideration by booking age; the booking amount is non-refundable.</div>
                        <?php endif; ?>
                    </td>
                    <td>
                        <?php if (strtolower((string)($b['status'] ?? '')) !== 'cancelled'): ?>
                        <form method="POST" action="<?= BASE_URL ?>/user/cancel-booking/submit" onsubmit="return confirm('Request cancellation of this booking? Our team will assess charges per your agreement.')">
                            <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
                            <input type="hidden" name="booking_id" value="<?= (int)$b['id'] ?>">
                            <button class="btn btn-sm btn-outline-danger" type="submit">Request cancellation</button>
                        </form>
                        <?php elseif ($rp): ?>
                            <div class="small">
                                <div>Refund: <strong><?= $money($rp['refund_amount']) ?></strong> <span class="badge bg-<?= $rp['status'] === 'processed' ? 'success' : 'warning' ?>"><?= htmlspecialchars($rp['status']) ?></span></div>
                                <?php if ((int)$rp['installments_total'] > 0): ?>
                                    <div class="text-muted">Kistein paid: <?= (int)$rp['installments_paid'] ?>/<?= (int)$rp['installments_total'] ?> &middot; Mil gaya: <?= $money($rp['paid_sum']) ?> &middot; <strong>Bacha: <?= $money($rp['remaining']) ?></strong></div>
                                    <?php if (!empty($rp['next_due'])): ?><div class="text-muted">Agli kist: <?= htmlspecialchars((string)$rp['next_due']) ?></div><?php endif; ?>
                                <?php else: ?>
                                    <div class="text-muted">Refund schedule abhi nahi bana — team process karegi to yahan kishten dikhengi.</div>
                                <?php endif; ?>
                            </div>
                        <?php else: ?>
                            <span class="text-muted small">Already cancelled</span>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div></div>
</div>
