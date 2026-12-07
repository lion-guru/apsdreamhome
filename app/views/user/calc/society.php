<?php
$dues = $dues ?? [];
$money = static fn($v) => '₹' . number_format((float)$v);
?>
<div class="container-fluid px-4 py-4">
    <h4 class="mb-1">Society Maintenance Dues</h4>
    <p class="text-muted">Your colony maintenance bills and payment status.</p>

    <div class="row g-3 mb-4">
        <div class="col-md-4"><div class="card border-0 shadow-sm"><div class="card-body text-center"><div class="text-muted small">Outstanding</div><div class="fs-5 fw-semibold text-danger"><?= $money($outstanding ?? 0) ?></div></div></div></div>
        <div class="col-md-4"><div class="card border-0 shadow-sm"><div class="card-body text-center"><div class="text-muted small">Paid so far</div><div class="fs-5 fw-semibold text-success"><?= $money($paid_total ?? 0) ?></div></div></div></div>
        <div class="col-md-4"><div class="card border-0 shadow-sm"><div class="card-body text-center"><div class="text-muted small">Bills shown</div><div class="fs-5 fw-semibold"><?= count($dues) ?></div></div></div></div>
    </div>

    <div class="card border-0 shadow-sm"><div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead><tr><th scope="col">Period</th><th scope="col">Colony</th><th scope="col">Base</th><th scope="col">Water</th><th scope="col">Security</th><th scope="col">Other</th><th scope="col">Total due</th><th scope="col">Paid</th><th scope="col">Due date</th><th scope="col">Status</th></tr></thead>
            <tbody>
            <?php if (empty($dues)): ?>
                <tr><td colspan="10" class="text-center text-muted py-4">No maintenance bills generated for you yet.</td></tr>
            <?php endif; ?>
            <?php foreach ($dues as $d): ?>
                <tr>
                    <td><?= htmlspecialchars(($d['bill_month'] ?? '') . ' ' . ($d['bill_year'] ?? '')) ?></td>
                    <td><?= htmlspecialchars($d['colony_name'] ?? '-') ?></td>
                    <td><?= $money($d['base_amount'] ?? 0) ?></td>
                    <td><?= $money($d['water_charges'] ?? 0) ?></td>
                    <td><?= $money($d['security_charges'] ?? 0) ?></td>
                    <td><?= $money($d['other_charges'] ?? 0) ?></td>
                    <td class="fw-semibold"><?= $money($d['total_due'] ?? 0) ?></td>
                    <td><?= $money($d['paid_amount'] ?? 0) ?></td>
                    <td><small><?= htmlspecialchars($d['due_date'] ?? '') ?></small></td>
                    <td><span class="badge bg-<?= ($d['status'] ?? '') === 'paid' ? 'success' : (($d['status'] ?? '') === 'waived' ? 'secondary' : 'warning text-dark') ?>"><?= htmlspecialchars($d['status'] ?? 'pending') ?></span></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div></div>
</div>
