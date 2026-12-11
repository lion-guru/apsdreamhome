<?php
$rows = $rows ?? [];
?>
<div class="container-fluid py-4">
    <h4 class="mb-1"><i class="fas fa-exchange-alt me-2 text-primary"></i>Mutation &amp; Registry Tracker</h4>
    <p class="text-muted">Registry milestone progress per booking. Next pending stage is the immediate follow-up; documents are counted from registry_documents.</p>

    <div class="card border-0 shadow-sm"><div class="table-responsive">
        <table class="table table-hover align-middle mb-0 aps-mcards">
            <thead><tr><th scope="col">Booking</th><th scope="col">Customer</th><th scope="col">Colony</th><th scope="col">Progress</th><th scope="col">Next stage</th><th scope="col">Registry docs</th></tr></thead>
            <tbody>
            <?php if (empty($rows)): ?>
                <tr><td colspan="6" class="text-center text-muted py-4">No registry milestones recorded yet.</td></tr>
            <?php endif; ?>
            <?php foreach ($rows as $r): ?>
                <tr>
                    <td class="fw-semibold" data-label="Booking"><?= htmlspecialchars($r['booking_number'] ?? ('#' . (int)$r['booking_id'])) ?></td>
                    <td data-label="Customer"><?= htmlspecialchars($r['customer_name'] ?? '-') ?></td>
                    <td data-label="Colony"><?= htmlspecialchars($r['colony_name'] ?? '-') ?></td>
                    <td style="min-width:160px" data-label="Progress">
                        <div class="progress" style="height:8px"><div class="progress-bar bg-success" style="width:<?= (int)($r['progress_pct'] ?? 0) ?>%"></div></div>
                        <small class="text-muted"><?= (int)($r['done_stages'] ?? 0) ?>/<?= (int)($r['total_stages'] ?? 0) ?> · <?= (int)($r['progress_pct'] ?? 0) ?>%</small>
                    </td>
                    <td data-label="Next stage"><?= !empty($r['next_stage']) ? htmlspecialchars($r['next_stage']) : '<span class="badge bg-success">all stages done</span>' ?></td>
                    <td data-label="Registry docs"><?= (int)($r['doc_count'] ?? 0) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div></div>
</div>
