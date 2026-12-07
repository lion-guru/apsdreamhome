<?php
$rows = $rows ?? [];
?>
<div class="container-fluid py-4">
    <h4 class="mb-1"><i class="fas fa-users-gear me-2 text-primary"></i>Society Formation</h4>
    <p class="text-muted">Colony-wise billing readiness derived from recorded data: a colony with generated maintenance bills is billing-active; otherwise formation is marked not started. No status is invented.</p>

    <div class="card border-0 shadow-sm"><div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead><tr><th scope="col">Colony</th><th scope="col">Location</th><th scope="col">Bookings</th><th scope="col">Bills generated</th><th scope="col">Outstanding (₹)</th><th scope="col">Formation state</th></tr></thead>
            <tbody>
            <?php if (empty($rows)): ?>
                <tr><td colspan="6" class="text-center text-muted py-4">No colonies recorded yet.</td></tr>
            <?php endif; ?>
            <?php foreach ($rows as $r): ?>
                <tr>
                    <td class="fw-semibold"><?= htmlspecialchars($r['name'] ?? '') ?></td>
                    <td><small><?= htmlspecialchars(trim(($r['city'] ?? '') . ' ' . ($r['state'] ?? ''))) ?></small></td>
                    <td><?= (int)($r['bookings_count'] ?? 0) ?></td>
                    <td><?= (int)($r['bills_count'] ?? 0) ?></td>
                    <td>₹<?= number_format((float)($r['outstanding'] ?? 0)) ?></td>
                    <td><span class="badge bg-<?= ($r['formation_state'] ?? '') === 'Billing active' ? 'success' : 'secondary' ?>"><?= htmlspecialchars($r['formation_state'] ?? 'Not started') ?></span></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div></div>
    <p class="text-muted small mt-2">Generate bills from <a href="<?= BASE_URL ?>/admin/society/billing">Society Billing</a>; customers see them at <code>/user/society-dues</code>.</p>
</div>
