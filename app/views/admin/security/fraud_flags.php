<?php
$dupPhones = $dup_phones ?? [];
$repeatCancels = $repeat_cancels ?? [];
$cashLarge = $cash_large ?? [];
?>
<div class="container-fluid py-4">
    <h4 class="mb-1"><i class="fas fa-shield-alt me-2 text-primary"></i>Fraud Review Flags</h4>
    <p class="text-muted">Rule-based review queue (read-only). A flag is a prompt to verify, not a verdict.</p>

    <div class="card border-0 shadow-sm mb-4">
        <div class="card-header fw-bold">Same phone on 3+ leads</div>
        <div class="table-responsive"><table class="table table-hover align-middle mb-0">
            <thead><tr><th scope="col">Phone (masked)</th><th scope="col">Leads</th><th scope="col">Lead IDs</th></tr></thead>
            <tbody>
            <?php if (empty($dupPhones)): ?><tr><td colspan="3" class="text-center text-muted py-3">No duplicates at this threshold.</td></tr><?php endif; ?>
            <?php foreach ($dupPhones as $d): ?>
                <tr><td><?= htmlspecialchars($d['phone_masked'] ?? '') ?></td><td><?= (int)($d['c'] ?? 0) ?></td><td><small><?= htmlspecialchars($d['lead_ids'] ?? '') ?></small></td></tr>
            <?php endforeach; ?>
            </tbody>
        </table></div>
    </div>

    <div class="card border-0 shadow-sm mb-4">
        <div class="card-header fw-bold">Customers with 3+ cancelled bookings</div>
        <div class="table-responsive"><table class="table table-hover align-middle mb-0">
            <thead><tr><th scope="col">Customer</th><th scope="col">Cancellations</th></tr></thead>
            <tbody>
            <?php if (empty($repeatCancels)): ?><tr><td colspan="2" class="text-center text-muted py-3">None at this threshold.</td></tr><?php endif; ?>
            <?php foreach ($repeatCancels as $c): ?>
                <tr><td><?= htmlspecialchars($c['customer_name'] ?? ('Customer #' . (int)($c['customer_id'] ?? 0))) ?></td><td><?= (int)($c['c'] ?? 0) ?></td></tr>
            <?php endforeach; ?>
            </tbody>
        </table></div>
    </div>

    <div class="card border-0 shadow-sm">
        <div class="card-header fw-bold">Large cash payments (≥ ₹5,00,000)</div>
        <div class="table-responsive"><table class="table table-hover align-middle mb-0">
            <thead><tr><th scope="col">Booking</th><th scope="col">Customer</th><th scope="col">Amount</th><th scope="col">Date</th></tr></thead>
            <tbody>
            <?php if (empty($cashLarge)): ?><tr><td colspan="4" class="text-center text-muted py-3">No large cash payments recorded.</td></tr><?php endif; ?>
            <?php foreach ($cashLarge as $c): ?>
                <tr><td><?= htmlspecialchars($c['booking_number'] ?? '-') ?></td><td><?= htmlspecialchars($c['customer_name'] ?? ('#' . (int)($c['customer_id'] ?? 0))) ?></td><td>₹<?= number_format((float)($c['payment_amount'] ?? 0)) ?></td><td><small><?= htmlspecialchars($c['payment_date'] ?? '') ?></small></td></tr>
            <?php endforeach; ?>
            </tbody>
        </table></div>
    </div>
</div>
