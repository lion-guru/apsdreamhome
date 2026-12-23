<?php
$rows = $rows ?? [];
$approvedListings = $approved_listings ?? [];
$stats = $stats ?? ['active' => 0, 'ended' => 0, 'total' => 0];
$csrf = htmlspecialchars((string) ($_SESSION['csrf_token'] ?? $csrf_token ?? ''), ENT_QUOTES, 'UTF-8');
$base = defined('BASE_URL') ? rtrim((string) BASE_URL, '/') : '';
$esc = static fn ($value): string => htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
$flashSuccess = $this->getFlash('success');
$flashError = $this->getFlash('error');
$statusBadge = [
    'active' => 'success', 'notice' => 'warning', 'ended' => 'secondary', 'cancelled' => 'danger',
];
?>
<div class="container-fluid py-4">
    <div class="mb-4">
        <h4 class="mb-1"><i class="fas fa-file-signature me-2 text-primary"></i>Rental Tenancies</h4>
        <p class="text-muted mb-0">Record of who rents an approved listing: dates, rent, deposit and status. Record-keeping only — no lease PDF is generated, no money moves and nothing is collected online; agreements stay offline with legal review.</p>
        <div class="mt-2">
            <a class="btn btn-outline-primary btn-sm" href="<?= $esc($base) ?>/admin/rental-listings"><i class="fas fa-key me-1"></i>Rental listings</a>
            <a class="btn btn-outline-primary btn-sm" href="<?= $esc($base) ?>/admin/rental-listings/income"><i class="fas fa-coins me-1"></i>Rent income</a>
        </div>
    </div>

    <?php if ($flashSuccess): ?>
        <div class="alert alert-success alert-dismissible fade show"><?= $esc($flashSuccess) ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
    <?php endif; ?>
    <?php if ($flashError): ?>
        <div class="alert alert-danger alert-dismissible fade show"><?= $esc($flashError) ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
    <?php endif; ?>

    <div class="row g-3 mb-4">
        <div class="col-md-4"><div class="card border-0 shadow-sm"><div class="card-body py-3">
            <div class="text-muted small">Active tenancies</div>
            <div class="h4 mb-0"><?= (int) $stats['active'] ?></div>
        </div></div></div>
        <div class="col-md-4"><div class="card border-0 shadow-sm"><div class="card-body py-3">
            <div class="text-muted small">Ended tenancies</div>
            <div class="h4 mb-0"><?= (int) $stats['ended'] ?></div>
        </div></div></div>
        <div class="col-md-4"><div class="card border-0 shadow-sm"><div class="card-body py-3">
            <div class="text-muted small">All records</div>
            <div class="h4 mb-0"><?= (int) $stats['total'] ?></div>
        </div></div></div>
    </div>

    <div class="card border-0 shadow-sm mb-4"><div class="card-body">
        <h6 class="mb-2">Register a tenancy</h6>
        <?php if (empty($approvedListings)): ?>
            <div class="small text-muted">No approved rental listings yet — approve a listing on the <a href="<?= $esc($base) ?>/admin/rental-listings">rental listings desk</a> first.</div>
        <?php else: ?>
        <form method="POST" action="<?= $esc($base) ?>/admin/rental-listings/tenancies/store" class="row g-2 align-items-end">
            <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
            <div class="col-md-3">
                <label class="form-label small mb-0" for="rt_listing">Approved listing *</label>
                <select id="rt_listing" name="listing_id" class="form-select form-select-sm" required>
                    <option value="">Choose listing…</option>
                    <?php foreach ($approvedListings as $l): ?>
                        <option value="<?= (int) $l['id'] ?>">#<?= (int) $l['id'] ?> — <?= $esc($l['title'] ?? '') ?> (<?= $esc($l['city'] ?? '') ?>)</option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label small mb-0" for="rt_name">Tenant name *</label>
                <input id="rt_name" type="text" name="tenant_name" class="form-control form-control-sm" maxlength="150" required>
            </div>
            <div class="col-md-2">
                <label class="form-label small mb-0" for="rt_phone">Tenant phone *</label>
                <input id="rt_phone" type="text" name="tenant_phone" class="form-control form-control-sm" maxlength="20" required>
            </div>
            <div class="col-md-1">
                <label class="form-label small mb-0" for="rt_start">Start *</label>
                <input id="rt_start" type="date" name="start_date" class="form-control form-control-sm" required>
            </div>
            <div class="col-md-1">
                <label class="form-label small mb-0" for="rt_end">End</label>
                <input id="rt_end" type="date" name="end_date" class="form-control form-control-sm">
            </div>
            <div class="col-md-1">
                <label class="form-label small mb-0" for="rt_rent">Rent (₹)</label>
                <input id="rt_rent" type="number" name="monthly_rent" class="form-control form-control-sm" min="0" step="0.01">
            </div>
            <div class="col-md-1">
                <label class="form-label small mb-0" for="rt_deposit">Deposit (₹)</label>
                <input id="rt_deposit" type="number" name="security_deposit" class="form-control form-control-sm" min="0" step="0.01">
            </div>
            <div class="col-md-1">
                <label class="form-label small mb-0" for="rt_user">Tenant user ID</label>
                <input id="rt_user" type="number" name="tenant_user_id" class="form-control form-control-sm" min="1" step="1" placeholder="optional">
            </div>
            <div class="col-md-3">
                <label class="form-label small mb-0" for="rt_notes">Notes</label>
                <input id="rt_notes" type="text" name="notes" class="form-control form-control-sm" maxlength="2000">
            </div>
            <div class="col-md-3">
                <label class="form-label small mb-0" for="rt_agreement">Agreement link (optional)</label>
                <input id="rt_agreement" type="url" name="agreement_url" class="form-control form-control-sm" maxlength="500" placeholder="https://... (offline-signed copy)">
            </div>
            <div class="col-md-2"><button type="submit" class="btn btn-primary btn-sm w-100"><i class="fas fa-plus me-1"></i>Register tenancy</button></div>
        </form>
        <div class="small text-muted mt-2">Tenant user ID is optional: when set, the tenant sees this record on their own page. Otherwise it stays a desk record only. The agreement link is only a pointer to the offline-signed copy — no lease is generated here.</div>
        <?php endif; ?>
    </div></div>

    <h6 class="mb-2">All tenancies (active first)</h6>
    <div class="card border-0 shadow-sm"><div class="table-responsive">
        <table class="table table-hover align-middle mb-0 aps-mcards">
            <thead><tr><th scope="col">#</th><th scope="col">Listing</th><th scope="col">Tenant</th><th scope="col">Rent / Deposit</th><th scope="col">Dates</th><th scope="col">Owner</th><th scope="col">Status</th><th scope="col">Rent (<?= $esc($current_month ?? date('Y-m')) ?>)</th><th scope="col">Action</th></tr></thead>
            <tbody>
            <?php if (empty($rows)): ?>
                <tr><td colspan="8" class="text-center text-muted py-3">No tenancies recorded yet.</td></tr>
            <?php endif; ?>
            <?php foreach ($rows as $r): ?>
                <tr>
                    <td data-label="#">#<?= (int) $r['id'] ?></td>
                    <td data-label="Listing">
                        <?= $esc($r['listing_title'] ?? ('Listing #' . (int) $r['listing_id'])) ?>
                        <div class="small text-muted">#<?= (int) $r['listing_id'] ?><?= !empty($r['listing_city']) ? ' · ' . $esc($r['listing_city']) : '' ?></div>
                    </td>
                    <td data-label="Tenant">
                        <?= $esc($r['tenant_name'] ?? '') ?>
                        <div class="small text-muted"><?= $esc($r['tenant_phone'] ?? '') ?><?= !empty($r['tenant_user_name']) ? ' · user: ' . $esc($r['tenant_user_name']) . ' (#' . (int) $r['tenant_user_id'] . ')' : ' · no user linked' ?></div>
                    </td>
                    <td data-label="Rent / Deposit">
                        ₹<?= number_format((float) ($r['monthly_rent'] ?? 0), 2) ?>/month
                        <div class="small text-muted">Deposit ₹<?= number_format((float) ($r['security_deposit'] ?? 0), 2) ?></div>
                    </td>
                    <td data-label="Dates">
                        <?= $esc($r['start_date'] ?? '') ?> → <?= $esc($r['end_date'] ?? 'open') ?>
                        <?php if (!empty($r['agreement_url'])): ?>
                            <div><a class="small" href="<?= $esc($r['agreement_url']) ?>" target="_blank" rel="noopener"><i class="fas fa-file-contract me-1"></i>Agreement</a></div>
                        <?php endif; ?>
                    </td>
                    <td data-label="Owner"><?= $esc($r['owner_name'] ?? 'Owner') ?><?= !empty($r['owner_phone']) ? '<div class="small text-muted">' . $esc($r['owner_phone']) . '</div>' : '' ?></td>
                    <td data-label="Status"><span class="badge bg-<?= $statusBadge[$r['status'] ?? ''] ?? 'secondary' ?>"><?= $esc(ucwords(str_replace('_', ' ', (string) ($r['status'] ?? '')))) ?></span></td>
                    <td data-label="Rent this month">
                        <?php if (!empty($r['rent_recorded_this_month'])): ?>
                            <span class="badge bg-success"><i class="fas fa-check me-1"></i>Recorded</span>
                        <?php else: ?>
                            <span class="badge bg-warning text-dark">Not recorded</span>
                        <?php endif; ?>
                    </td>
                    <td data-label="Action">
                        <?php if (in_array($r['status'] ?? '', ['active', 'notice'], true)): ?>
                            <form method="POST" action="<?= $esc($base) ?>/admin/rental-listings/tenancies/<?= (int) $r['id'] ?>/end" onsubmit="return confirm('End this tenancy?');">
                                <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
                                <button type="submit" class="btn btn-outline-danger btn-sm"><i class="fas fa-stop-circle me-1"></i>End</button>
                            </form>
                        <?php else: ?>
                            <span class="small text-muted">—</span>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php if (!empty($r['notes'])): ?>
                    <tr><td colspan="9" class="bg-light small text-muted">Notes: <?= $esc($r['notes']) ?></td></tr>
                <?php endif; ?>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div></div>
</div>
