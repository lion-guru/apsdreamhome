<?php
$bookings = $bookings ?? [];
$csrf = htmlspecialchars($_SESSION['csrf_token'] ?? '');
$money = static fn($v) => '₹' . number_format((float)$v);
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
                <tr>
                    <td class="fw-semibold"><?= htmlspecialchars($b['booking_number'] ?? ('#' . (int)$b['id'])) ?></td>
                    <td><span class="badge bg-secondary"><?= htmlspecialchars($b['status'] ?? '-') ?></span></td>
                    <td><small class="text-muted"><?= htmlspecialchars($b['created_at'] ?? '') ?></small></td>
                    <td><?= $money($b['paid_total'] ?? 0) ?></td>
                    <td>
                        <?php if (strtolower((string)($b['status'] ?? '')) !== 'cancelled'): ?>
                        <form method="POST" action="<?= BASE_URL ?>/user/cancel-booking/submit" onsubmit="return confirm('Request cancellation of this booking? Our team will assess charges per your agreement.')">
                            <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
                            <input type="hidden" name="booking_id" value="<?= (int)$b['id'] ?>">
                            <button class="btn btn-sm btn-outline-danger" type="submit">Request cancellation</button>
                        </form>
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
