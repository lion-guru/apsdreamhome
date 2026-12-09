<?php
$partners = $partners ?? [];
$stats = $stats ?? [];
$statusFilter = $status_filter ?? '';
$esc = static fn ($value): string => htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
$csrf = $esc($_SESSION['csrf_token'] ?? '');
$base = defined('BASE_URL') ? rtrim((string) BASE_URL, '/') : '';
$flashSuccess = $this->getFlash('success');
$flashError = $this->getFlash('error');
$statusBadge = ['pending' => 'warning', 'active' => 'success', 'suspended' => 'secondary', 'rejected' => 'danger'];
?>
<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h4 class="mb-1"><i class="fas fa-handshake me-2 text-primary"></i>Channel Partners</h4>
            <p class="text-muted mb-0">External partners (dealers, lawyers, brokers). Approval activates their portal login (phone + referral code).</p>
        </div>
        <a href="<?= $esc($base) ?>/admin/cp-partners/create" class="btn btn-primary btn-sm"><i class="fas fa-plus me-1"></i>Register partner</a>
    </div>

    <?php if ($flashSuccess): ?>
        <div class="alert alert-success alert-dismissible fade show"><?= $esc($flashSuccess) ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
    <?php endif; ?>
    <?php if ($flashError): ?>
        <div class="alert alert-danger alert-dismissible fade show"><?= $esc($flashError) ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
    <?php endif; ?>

    <div class="row g-3 mb-4">
        <div class="col-md-3"><div class="card h-100"><div class="card-body"><div class="text-muted small">On this page</div><div class="h4"><?= (int) ($stats['total'] ?? 0) ?></div></div></div></div>
        <div class="col-md-3"><div class="card h-100"><div class="card-body"><div class="text-muted small">Pending approval</div><div class="h4"><?= (int) ($stats['pending'] ?? 0) ?></div></div></div></div>
        <div class="col-md-3"><div class="card h-100"><div class="card-body"><div class="text-muted small">Active</div><div class="h4"><?= (int) ($stats['active'] ?? 0) ?></div></div></div></div>
        <div class="col-md-3"><div class="card h-100"><div class="card-body"><div class="text-muted small">Rejected</div><div class="h4"><?= (int) ($stats['rejected'] ?? 0) ?></div></div></div></div>
    </div>

    <form method="GET" action="<?= $esc($base) ?>/admin/cp-partners" class="row g-2 mb-3">
        <div class="col-md-3">
            <select aria-label="Status filter" name="status" class="form-select form-select-sm">
                <option value="">All statuses</option>
                <?php foreach (['pending', 'active', 'suspended', 'rejected'] as $s): ?>
                    <option value="<?= $esc($s) ?>" <?= $statusFilter === $s ? 'selected' : '' ?>><?= $esc(ucfirst($s)) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-2"><button type="submit" class="btn btn-outline-primary btn-sm">Filter</button></div>
    </form>

    <div class="card border-0 shadow-sm"><div class="table-responsive">
        <table class="table table-hover align-middle mb-0 aps-mcards">
            <thead class="table-light"><tr><th scope="col">Partner</th><th scope="col">Contact</th><th scope="col">Code</th><th scope="col" class="text-center">Commission %</th><th scope="col" class="text-center">Leads</th><th scope="col">Status</th><th scope="col">Actions</th></tr></thead>
            <tbody>
            <?php if (empty($partners)): ?>
                <tr><td colspan="7" class="text-center text-muted py-4">No channel partners found.</td></tr>
            <?php endif; ?>
            <?php foreach ($partners as $p): ?>
                <tr>
                    <td data-label="Partner"><strong><?= $esc($p['name'] ?? '') ?></strong><div class="text-muted small">Registered <?= $esc($p['created_at'] ?? '') ?></div></td>
                    <td class="small" data-label="Contact"><?= $esc($p['phone'] ?? '') ?><?= !empty($p['email']) ? '<br>' . $esc($p['email']) : '' ?></td>
                    <td data-label="Code"><code><?= $esc($p['referral_code'] ?? '') ?></code></td>
                    <td class="text-center" data-label="Commission %"><?= number_format((float) ($p['commission_rate'] ?? 0), 2) ?>%</td>
                    <td class="text-center" data-label="Leads"><span class="badge bg-secondary"><?= (int) ($p['submitted_leads'] ?? 0) ?></span></td>
                    <td data-label="Status"><span class="badge bg-<?= $statusBadge[$p['status'] ?? ''] ?? 'secondary' ?>"><?= $esc(ucfirst((string) ($p['status'] ?? ''))) ?></span></td>
                    <td class="text-nowrap" data-label="Actions">
                        <a href="<?= $esc($base) ?>/admin/cp-partners/<?= (int) $p['id'] ?>" class="btn btn-sm btn-outline-primary">View</a>
                        <?php if (($p['status'] ?? '') === 'pending'): ?>
                        <form method="POST" action="<?= $esc($base) ?>/admin/cp-partners/<?= (int) $p['id'] ?>/approve" class="d-inline" onsubmit="return confirm('Approve this partner? They can then log in with phone + referral code.');">
                            <input type="hidden" name="csrf_token" value="<?= $csrf ?>"><button type="submit" class="btn btn-sm btn-success">Approve</button>
                        </form>
                        <form method="POST" action="<?= $esc($base) ?>/admin/cp-partners/<?= (int) $p['id'] ?>/reject" class="d-inline" onsubmit="return confirm('Reject this partner registration?');">
                            <input type="hidden" name="csrf_token" value="<?= $csrf ?>"><button type="submit" class="btn btn-sm btn-outline-danger">Reject</button>
                        </form>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div></div>
</div>
