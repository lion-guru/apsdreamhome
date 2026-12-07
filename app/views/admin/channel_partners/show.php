<?php
$partner = $partner ?? [];
$leads = $leads ?? [];
$esc = static fn ($value): string => htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
$csrf = $esc($_SESSION['csrf_token'] ?? '');
$base = defined('BASE_URL') ? rtrim((string) BASE_URL, '/') : '';
$flashSuccess = $this->getFlash('success');
$flashError = $this->getFlash('error');
$statusBadge = ['pending' => 'warning', 'active' => 'success', 'suspended' => 'secondary', 'rejected' => 'danger'];
?>
<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h4 class="mb-0"><i class="fas fa-handshake me-2 text-primary"></i><?= $esc($partner['name'] ?? 'Partner') ?></h4>
        <a href="<?= $esc($base) ?>/admin/cp-partners" class="btn btn-outline-secondary btn-sm">Back</a>
    </div>

    <?php if ($flashSuccess): ?>
        <div class="alert alert-success alert-dismissible fade show"><?= $esc($flashSuccess) ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
    <?php endif; ?>
    <?php if ($flashError): ?>
        <div class="alert alert-danger alert-dismissible fade show"><?= $esc($flashError) ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
    <?php endif; ?>

    <div class="row g-3 mb-4">
        <div class="col-md-3"><div class="card h-100"><div class="card-body"><div class="text-muted small">Status</div><span class="badge bg-<?= $statusBadge[$partner['status'] ?? ''] ?? 'secondary' ?> fs-6"><?= $esc(ucfirst((string) ($partner['status'] ?? ''))) ?></span></div></div></div>
        <div class="col-md-3"><div class="card h-100"><div class="card-body"><div class="text-muted small">Referral code</div><code class="fs-5"><?= $esc($partner['referral_code'] ?? '') ?></code></div></div></div>
        <div class="col-md-3"><div class="card h-100"><div class="card-body"><div class="text-muted small">Commission rate</div><div class="h5"><?= number_format((float) ($partner['commission_rate'] ?? 0), 2) ?>%</div></div></div></div>
        <div class="col-md-3"><div class="card h-100"><div class="card-body"><div class="text-muted small">Contact</div><div class="small"><?= $esc($partner['phone'] ?? '') ?><?= !empty($partner['email']) ? '<br>' . $esc($partner['email']) : '' ?></div></div></div></div>
    </div>

    <?php if (($partner['status'] ?? '') === 'pending'): ?>
    <div class="mb-3 d-flex gap-2">
        <form method="POST" action="<?= $esc($base) ?>/admin/cp-partners/<?= (int) $partner['id'] ?>/approve" onsubmit="return confirm('Approve this partner? They can then log in with phone + referral code.');">
            <input type="hidden" name="csrf_token" value="<?= $csrf ?>"><button type="submit" class="btn btn-success btn-sm"><i class="fas fa-check me-1"></i>Approve partner</button>
        </form>
        <form method="POST" action="<?= $esc($base) ?>/admin/cp-partners/<?= (int) $partner['id'] ?>/reject" onsubmit="return confirm('Reject this partner registration?');">
            <input type="hidden" name="csrf_token" value="<?= $csrf ?>"><button type="submit" class="btn btn-outline-danger btn-sm">Reject</button>
        </form>
    </div>
    <?php endif; ?>

    <div class="card border-0 shadow-sm"><div class="card-body p-0">
        <div class="card-header bg-white"><strong>Submitted leads</strong> <span class="text-muted small">(<?= count($leads) ?> shown)</span></div>
        <div class="table-responsive"><table class="table table-hover align-middle mb-0">
            <thead class="table-light"><tr><th scope="col">Lead</th><th scope="col">Phone</th><th scope="col">Email</th><th scope="col">Interest</th><th scope="col">Budget</th><th scope="col">Status</th><th scope="col">Submitted</th></tr></thead>
            <tbody>
            <?php if (empty($leads)): ?>
                <tr><td colspan="7" class="text-center text-muted py-4">No leads submitted by this partner yet.</td></tr>
            <?php endif; ?>
            <?php foreach ($leads as $lead): ?>
                <tr>
                    <td><?= $esc($lead['referred_name'] ?? 'Lead') ?></td>
                    <td><?= $esc($lead['referred_phone'] ?? '—') ?></td>
                    <td><?= $esc($lead['referred_email'] ?? '—') ?></td>
                    <td><?= $esc($lead['lead_interest'] ?? '—') ?></td>
                    <td><?= !empty($lead['lead_budget']) ? '₹' . number_format((float) $lead['lead_budget'], 2) : '—' ?></td>
                    <td><span class="badge bg-secondary"><?= $esc(ucfirst((string) ($lead['status'] ?? 'pending'))) ?></span></td>
                    <td><?= $esc($lead['created_at'] ?? '') ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table></div>
    </div></div>
</div>
