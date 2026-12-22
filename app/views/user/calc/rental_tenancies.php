<?php
$tenancies = $tenancies ?? [];
$viewerId = (int) ($viewer_id ?? 0);
$statusBadge = [
    'active' => 'success', 'notice' => 'warning', 'ended' => 'secondary', 'cancelled' => 'danger',
];
$esc = static fn ($value): string => htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
$flashSuccess = $this->getFlash('success');
$flashError = $this->getFlash('error');
?>
<div class="container-fluid px-4 py-4">
    <h4 class="mb-1">My Rental Tenancies</h4>
    <p class="text-muted">Tenancies recorded by the desk where you are the tenant or the listing owner. Read-only record: rent collection, deposit refunds and lease agreements happen offline with the desk and legal review.</p>

    <?php if ($flashSuccess): ?>
        <div class="alert alert-success alert-dismissible fade show"><?= $esc($flashSuccess) ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
    <?php endif; ?>
    <?php if ($flashError): ?>
        <div class="alert alert-danger alert-dismissible fade show"><?= $esc($flashError) ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
    <?php endif; ?>

    <div class="card border-0 shadow-sm"><div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead><tr><th scope="col">Listing</th><th scope="col">Your role</th><th scope="col">Counterpart</th><th scope="col">Rent</th><th scope="col">Deposit</th><th scope="col">Dates</th><th scope="col">Status</th></tr></thead>
            <tbody>
            <?php if (empty($tenancies)): ?>
                <tr><td colspan="7" class="text-center text-muted py-3">No tenancies recorded for you yet.</td></tr>
            <?php endif; ?>
            <?php foreach ($tenancies as $t): ?>
                <?php
                $isTenant = (int) ($t['tenant_user_id'] ?? 0) === $viewerId;
                $isOwner = (int) ($t['owner_id'] ?? 0) === $viewerId;
                if ($isTenant) {
                    $roleLabel = 'Tenant';
                    $counterpart = trim((string) ($t['owner_name'] ?? '')) !== ''
                        ? 'Owner: ' . (string) $t['owner_name'] . (!empty($t['owner_phone']) ? ' · ' . (string) $t['owner_phone'] : '')
                        : 'Owner';
                } elseif ($isOwner) {
                    $roleLabel = 'Owner';
                    $counterpart = 'Tenant: ' . (string) ($t['tenant_name'] ?? '') . (!empty($t['tenant_phone']) ? ' · ' . (string) $t['tenant_phone'] : '');
                } else {
                    $roleLabel = '—';
                    $counterpart = '—';
                }
                ?>
                <tr>
                    <td data-label="Listing">
                        <?= $esc($t['listing_title'] ?? ('Listing #' . (int) ($t['listing_id'] ?? 0))) ?>
                        <div class="small text-muted"><?= $esc($t['listing_city'] ?? '') ?></div>
                    </td>
                    <td data-label="Your role"><span class="badge bg-info text-dark"><?= $esc($roleLabel) ?></span></td>
                    <td data-label="Counterpart"><?= $esc($counterpart) ?></td>
                    <td data-label="Rent">₹<?= number_format((float) ($t['monthly_rent'] ?? 0), 2) ?>/month</td>
                    <td data-label="Deposit">₹<?= number_format((float) ($t['security_deposit'] ?? 0), 2) ?></td>
                    <td data-label="Dates"><?= $esc($t['start_date'] ?? '') ?> → <?= $esc($t['end_date'] ?? 'open') ?></td>
                    <td data-label="Status"><span class="badge bg-<?= $statusBadge[$t['status'] ?? ''] ?? 'secondary' ?>"><?= $esc(ucwords(str_replace('_', ' ', (string) ($t['status'] ?? '')))) ?></span></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div></div>
</div>
