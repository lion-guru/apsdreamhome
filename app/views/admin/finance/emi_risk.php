<?php
$rows = $rows ?? [];
$segCls = ['High' => 'danger', 'Medium' => 'warning text-dark', 'Low' => 'success'];
?>
<div class="container-fluid py-4">
    <h4 class="mb-1"><i class="fas fa-chart-line me-2 text-primary"></i>EMI Default Risk</h4>
    <p class="text-muted">Heuristic v1 (not ML prediction): overdue installments ×15 + days-overdue (capped) + unpaid share ×40. Read-only — no action is taken automatically.</p>

    <div class="card border-0 shadow-sm"><div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead><tr><th scope="col">Customer</th><th scope="col">Risk</th><th scope="col">Segment</th><th scope="col">Overdue</th><th scope="col">Max days overdue</th><th scope="col">Paid share</th><th scope="col">Outstanding due (₹)</th></tr></thead>
            <tbody>
            <?php if (empty($rows)): ?>
                <tr><td colspan="7" class="text-center text-muted py-4">No customers with open EMI schedules.</td></tr>
            <?php endif; ?>
            <?php foreach ($rows as $r): ?>
                <tr>
                    <td class="fw-semibold"><?= htmlspecialchars($r['customer_name'] ?? ('Customer #' . (int)($r['customer_id'] ?? 0))) ?></td>
                    <td><span class="badge bg-<?= $segCls[$r['segment'] ?? 'Low'] ?? 'secondary' ?>"><?= (int)($r['risk_score'] ?? 0) ?>/100</span></td>
                    <td><?= htmlspecialchars($r['segment'] ?? 'Low') ?></td>
                    <td><?= (int)($r['overdue_count'] ?? 0) ?> / <?= (int)($r['open_count'] ?? 0) ?> open</td>
                    <td><?= (int)($r['max_days_overdue'] ?? 0) ?></td>
                    <td><?= htmlspecialchars((string)($r['paid_ratio_pct'] ?? 0)) ?>%</td>
                    <td>₹<?= number_format((float)($r['due_outstanding'] ?? 0)) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div></div>
</div>
