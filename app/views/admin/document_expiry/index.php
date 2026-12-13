<?php
$buckets = $buckets ?? [];
$esc = static fn ($value): string => htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');

$legalExpired = $buckets['legal_expired'] ?? [];
$legalNext7 = $buckets['legal_next7'] ?? [];
$legalNext30 = $buckets['legal_next30'] ?? [];
$legalLaterCount = (int) ($buckets['legal_later_count'] ?? 0);
$insExpired = $buckets['insurance_expired'] ?? [];
$insNext7 = $buckets['insurance_next7'] ?? [];
$insNext30 = $buckets['insurance_next30'] ?? [];

$daysBadge = static function ($daysLeft) use ($esc): string {
    $days = (int) ($daysLeft ?? 0);
    if ($days < 0) {
        return '<span class="badge bg-danger">' . $esc(abs($days)) . 'd overdue</span>';
    }
    if ($days === 0) {
        return '<span class="badge bg-warning text-dark">Due today</span>';
    }
    if ($days <= 7) {
        return '<span class="badge bg-warning text-dark">' . $esc($days) . 'd left</span>';
    }
    return '<span class="badge bg-success">' . $esc($days) . 'd left</span>';
};
?>
<div class="container-fluid py-4">
    <div class="mb-4">
        <h4 class="mb-1"><i class="fas fa-hourglass-half me-2 text-primary"></i>Document Expiry Watch</h4>
        <p class="text-muted mb-0">Active legal documents and insurance policies approaching or past expiry, earliest first. Read-only — renewals are actioned in their own modules.</p>
    </div>

    <h5 class="mt-4 mb-2">Legal Documents</h5>

    <div class="card border-0 shadow-sm mb-3"><div class="card-body">
        <h6 class="text-danger">Expired (<?= count($legalExpired) ?>)</h6>
        <?php if (empty($legalExpired)): ?>
            <p class="text-muted mb-0">No expired legal documents with recorded expiry dates.</p>
        <?php else: ?>
            <div class="table-responsive"><table class="table table-sm align-middle mb-0 aps-mcards">
                <thead><tr><th>Title</th><th>Category</th><th>Type</th><th>Effective expiry</th><th>Status</th></tr></thead>
                <tbody>
                <?php foreach ($legalExpired as $r): ?>
                    <tr>
                        <td data-label="Title"><?= $esc($r['title'] ?? '') ?></td>
                        <td data-label="Category"><?= $esc($r['category'] ?? '') ?></td>
                        <td data-label="Type"><?= $esc($r['document_type'] ?? '') ?></td>
                        <td data-label="Effective expiry"><?= $esc($r['effective_expiry'] ?? '') ?> <?= $daysBadge($r['days_left'] ?? null) ?></td>
                        <td data-label="Status"><span class="badge bg-secondary"><?= $esc($r['status'] ?? '') ?></span></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table></div>
        <?php endif; ?>
    </div></div>

    <div class="card border-0 shadow-sm mb-3"><div class="card-body">
        <h6>Expiring in the next 7 days (<?= count($legalNext7) ?>)</h6>
        <?php if (empty($legalNext7)): ?>
            <p class="text-muted mb-0">No legal documents expiring in the next 7 days.</p>
        <?php else: ?>
            <div class="table-responsive"><table class="table table-sm align-middle mb-0 aps-mcards">
                <thead><tr><th>Title</th><th>Category</th><th>Type</th><th>Effective expiry</th><th>Status</th></tr></thead>
                <tbody>
                <?php foreach ($legalNext7 as $r): ?>
                    <tr>
                        <td data-label="Title"><?= $esc($r['title'] ?? '') ?></td>
                        <td data-label="Category"><?= $esc($r['category'] ?? '') ?></td>
                        <td data-label="Type"><?= $esc($r['document_type'] ?? '') ?></td>
                        <td data-label="Effective expiry"><?= $esc($r['effective_expiry'] ?? '') ?> <?= $daysBadge($r['days_left'] ?? null) ?></td>
                        <td data-label="Status"><span class="badge bg-secondary"><?= $esc($r['status'] ?? '') ?></span></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table></div>
        <?php endif; ?>
    </div></div>

    <div class="card border-0 shadow-sm mb-3"><div class="card-body">
        <h6>Expiring in 8–30 days (<?= count($legalNext30) ?>)</h6>
        <?php if (empty($legalNext30)): ?>
            <p class="text-muted mb-0">No legal documents expiring in 8–30 days.</p>
        <?php else: ?>
            <div class="table-responsive"><table class="table table-sm align-middle mb-0 aps-mcards">
                <thead><tr><th>Title</th><th>Category</th><th>Type</th><th>Effective expiry</th><th>Status</th></tr></thead>
                <tbody>
                <?php foreach ($legalNext30 as $r): ?>
                    <tr>
                        <td data-label="Title"><?= $esc($r['title'] ?? '') ?></td>
                        <td data-label="Category"><?= $esc($r['category'] ?? '') ?></td>
                        <td data-label="Type"><?= $esc($r['document_type'] ?? '') ?></td>
                        <td data-label="Effective expiry"><?= $esc($r['effective_expiry'] ?? '') ?> <?= $daysBadge($r['days_left'] ?? null) ?></td>
                        <td data-label="Status"><span class="badge bg-secondary"><?= $esc($r['status'] ?? '') ?></span></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table></div>
        <?php endif; ?>
        <p class="small text-muted mt-2 mb-0">Later than 30 days: <?= $esc($legalLaterCount) ?> document(s) (count only). Documents with no recorded expiry date are not listed.</p>
    </div></div>

    <h5 class="mt-4 mb-2">Insurance Policies</h5>

    <div class="card border-0 shadow-sm mb-3"><div class="card-body">
        <h6 class="text-danger">Expired (<?= count($insExpired) ?>)</h6>
        <?php if (empty($insExpired)): ?>
            <p class="text-muted mb-0">No expired insurance policies.</p>
        <?php else: ?>
            <div class="table-responsive"><table class="table table-sm align-middle mb-0 aps-mcards">
                <thead><tr><th>Policy</th><th>Plan</th><th>Customer</th><th>End date</th><th>Status</th></tr></thead>
                <tbody>
                <?php foreach ($insExpired as $r): ?>
                    <tr>
                        <td data-label="Policy"><?= $esc($r['policy_number'] ?? '') ?></td>
                        <td data-label="Plan"><?= $esc($r['plan_name'] ?? '') ?></td>
                        <td data-label="Customer"><?= $esc($r['customer_name'] ?? '') ?></td>
                        <td data-label="End date"><?= $esc($r['effective_expiry'] ?? '') ?> <?= $daysBadge($r['days_left'] ?? null) ?></td>
                        <td data-label="Status"><span class="badge bg-secondary"><?= $esc($r['status'] ?? '') ?></span></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table></div>
        <?php endif; ?>
    </div></div>

    <div class="card border-0 shadow-sm mb-3"><div class="card-body">
        <h6>Expiring in the next 7 days (<?= count($insNext7) ?>)</h6>
        <?php if (empty($insNext7)): ?>
            <p class="text-muted mb-0">No insurance policies ending in the next 7 days.</p>
        <?php else: ?>
            <div class="table-responsive"><table class="table table-sm align-middle mb-0 aps-mcards">
                <thead><tr><th>Policy</th><th>Plan</th><th>Customer</th><th>End date</th><th>Status</th></tr></thead>
                <tbody>
                <?php foreach ($insNext7 as $r): ?>
                    <tr>
                        <td data-label="Policy"><?= $esc($r['policy_number'] ?? '') ?></td>
                        <td data-label="Plan"><?= $esc($r['plan_name'] ?? '') ?></td>
                        <td data-label="Customer"><?= $esc($r['customer_name'] ?? '') ?></td>
                        <td data-label="End date"><?= $esc($r['effective_expiry'] ?? '') ?> <?= $daysBadge($r['days_left'] ?? null) ?></td>
                        <td data-label="Status"><span class="badge bg-secondary"><?= $esc($r['status'] ?? '') ?></span></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table></div>
        <?php endif; ?>
    </div></div>

    <div class="card border-0 shadow-sm mb-3"><div class="card-body">
        <h6>Expiring in 8–30 days (<?= count($insNext30) ?>)</h6>
        <?php if (empty($insNext30)): ?>
            <p class="text-muted mb-0">No insurance policies ending in 8–30 days.</p>
        <?php else: ?>
            <div class="table-responsive"><table class="table table-sm align-middle mb-0 aps-mcards">
                <thead><tr><th>Policy</th><th>Plan</th><th>Customer</th><th>End date</th><th>Status</th></tr></thead>
                <tbody>
                <?php foreach ($insNext30 as $r): ?>
                    <tr>
                        <td data-label="Policy"><?= $esc($r['policy_number'] ?? '') ?></td>
                        <td data-label="Plan"><?= $esc($r['plan_name'] ?? '') ?></td>
                        <td data-label="Customer"><?= $esc($r['customer_name'] ?? '') ?></td>
                        <td data-label="End date"><?= $esc($r['effective_expiry'] ?? '') ?> <?= $daysBadge($r['days_left'] ?? null) ?></td>
                        <td data-label="Status"><span class="badge bg-secondary"><?= $esc($r['status'] ?? '') ?></span></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table></div>
        <?php endif; ?>
    </div></div>
</div>
