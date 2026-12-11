<?php
$rows = $rows ?? [];
$periodLabel = (string) ($period_label ?? date('F Y'));
$esc = static fn ($value): string => htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
$flashSuccess = $this->getFlash('success');
$flashError = $this->getFlash('error');
?>
<div class="container-fluid py-4">
    <div class="mb-4">
        <h4 class="mb-1"><i class="fas fa-indian-rupee-sign me-2 text-primary"></i>Commission Preview — <?= $esc($periodLabel) ?></h4>
        <p class="text-muted mb-0">This month's approved commission rows per beneficiary, aggregated straight from the MLM commission ledger.</p>
    </div>

    <?php if ($flashSuccess): ?>
        <div class="alert alert-success alert-dismissible fade show"><?= $esc($flashSuccess) ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
    <?php endif; ?>
    <?php if ($flashError): ?>
        <div class="alert alert-danger alert-dismissible fade show"><?= $esc($flashError) ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
    <?php endif; ?>

    <div class="alert alert-warning">Preview only — this is a preview/estimate from ledger rows — not a payout. No payment is made from this page.</div>

    <?php if (empty($rows)): ?>
        <div class="alert alert-info">No approved commission rows this month yet.</div>
    <?php else: ?>
    <div class="card border-0 shadow-sm"><div class="card-body">
        <div class="table-responsive">
            <table class="table table-sm align-middle mb-0 aps-mcards">
                <thead>
                    <tr>
                        <th>Beneficiary</th><th>Role</th><th>Ledger rows</th><th>Total</th><th>Avg per row</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($rows as $r): ?>
                    <tr>
                        <td data-label="Beneficiary"><?= $esc($r['beneficiary_name'] ?? 'Unknown beneficiary') ?> <small class="text-muted">#<?= (int) ($r['beneficiary_user_id'] ?? 0) ?></small></td>
                        <td data-label="Role"><?= $esc($r['beneficiary_role'] ?? '') ?></td>
                        <td data-label="Ledger rows"><?= (int) ($r['rows_count'] ?? 0) ?></td>
                        <td data-label="Total">₹<?= number_format((float) ($r['total_amount'] ?? 0), 2) ?></td>
                        <td data-label="Avg per row">₹<?= number_format((float) ($r['avg_amount'] ?? 0), 2) ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div></div>
    <?php endif; ?>
</div>
