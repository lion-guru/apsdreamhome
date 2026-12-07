<?php
$rows = $rows ?? [];
$segCls = ['Green' => 'success', 'Yellow' => 'warning text-dark', 'Red' => 'danger'];
?>
<div class="container-fluid py-4">
    <h4 class="mb-1"><i class="fas fa-heartbeat me-2 text-primary"></i>Customer Health Scores</h4>
    <p class="text-muted">Heuristic v1: paid share (50) + overdue behaviour (30) + ticket behaviour (20). Support tickets are currently sparse in the system, so most customers get full ticket points — read the segment as payment-health, not a churn prediction.</p>

    <div class="card border-0 shadow-sm"><div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead><tr><th scope="col">Customer</th><th scope="col">Score</th><th scope="col">Segment</th><th scope="col">Bookings</th><th scope="col">Paid share</th><th scope="col">Overdue</th><th scope="col">Tickets</th></tr></thead>
            <tbody>
            <?php if (empty($rows)): ?>
                <tr><td colspan="7" class="text-center text-muted py-4">No customers with payment schedules yet.</td></tr>
            <?php endif; ?>
            <?php foreach ($rows as $r): ?>
                <tr>
                    <td class="fw-semibold"><?= htmlspecialchars($r['customer_name'] ?? ('Customer #' . (int)($r['customer_id'] ?? 0))) ?></td>
                    <td><span class="badge bg-<?= $segCls[$r['segment'] ?? 'Yellow'] ?? 'secondary' ?>"><?= (int)($r['health_score'] ?? 0) ?>/100</span></td>
                    <td><?= htmlspecialchars($r['segment'] ?? 'Yellow') ?></td>
                    <td><?= (int)($r['bookings'] ?? 0) ?></td>
                    <td><?= htmlspecialchars((string)($r['paid_ratio_pct'] ?? 0)) ?>%</td>
                    <td><?= (int)($r['overdue_count'] ?? 0) ?></td>
                    <td><?= (int)($r['ticket_count'] ?? 0) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div></div>
</div>
