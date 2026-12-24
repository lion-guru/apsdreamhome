<?php
$myListings = $my_listings ?? [];
$csrf = htmlspecialchars((string) ($_SESSION['csrf_token'] ?? ''), ENT_QUOTES, 'UTF-8');
$flashSuccess = $this->getFlash('success');
$flashError = $this->getFlash('error');
$statusBadge = [
    'pending' => 'warning', 'approved' => 'success', 'rejected' => 'danger',
];
$typeLabels = [
    'plot' => 'Plot / Land', 'house' => 'House', 'flat' => 'Flat / Apartment',
    'commercial' => 'Commercial', 'other' => 'Other',
];
?>
<div class="container-fluid px-4 py-4">
    <h4 class="mb-1">Rental Listing</h4>
    <p class="text-muted">List a property for rent. The desk approves each listing before it is shown as available — a submitted listing is pending review, not yet public. Tenancy agreements are handled offline with legal review; this register does not create a lease or agreement. Rent payments recorded by the desk against your approved listings are shown under each listing below.</p>

    <?php if ($flashSuccess): ?>
        <div class="alert alert-success alert-dismissible fade show"><?= htmlspecialchars((string) $flashSuccess, ENT_QUOTES, 'UTF-8') ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
    <?php endif; ?>
    <?php if ($flashError): ?>
        <div class="alert alert-danger alert-dismissible fade show"><?= htmlspecialchars((string) $flashError, ENT_QUOTES, 'UTF-8') ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
    <?php endif; ?>

    <div class="card border-0 shadow-sm mb-4"><div class="card-body">
        <form method="POST" action="<?= BASE_URL ?>/user/rental-listing/submit">
            <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
            <div class="row g-2">
                <div class="col-md-3">
                    <label class="form-label" for="rl_title">Listing title *</label>
                    <input id="rl_title" type="text" name="title" class="form-control" maxlength="150" placeholder="e.g. 2BHK house near station" required>
                </div>
                <div class="col-md-2">
                    <label class="form-label" for="rl_city">City / area *</label>
                    <input id="rl_city" type="text" name="city" class="form-control" maxlength="100" placeholder="e.g. Gorakhpur — Cantt area" required>
                </div>
                <div class="col-md-2">
                    <label class="form-label" for="rl_type">Property type</label>
                    <select id="rl_type" name="property_type" class="form-select" required>
                        <?php foreach ($typeLabels as $value => $label): ?>
                            <option value="<?= htmlspecialchars($value) ?>"><?= htmlspecialchars($label) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label" for="rl_rent">Expected rent (₹/month, optional)</label>
                    <input id="rl_rent" type="number" name="expected_rent" class="form-control" min="0" step="0.01" placeholder="e.g. 15000">
                </div>
                <div class="col-md-1">
                    <label class="form-label" for="rl_area">Area (sq ft, optional)</label>
                    <input id="rl_area" type="number" name="area_sqft" class="form-control" min="0" step="0.01" placeholder="e.g. 1200">
                </div>
                <div class="col-md-2">
                    <label class="form-label" for="rl_desc">Description (optional)</label>
                    <input id="rl_desc" type="text" name="description" class="form-control" maxlength="2000" placeholder="e.g. East-facing, near school">
                </div>
                <div class="col-12"><button type="submit" class="btn btn-primary"><i class="fas fa-key me-1"></i>Submit listing for approval</button></div>
            </div>
        </form>
    </div></div>

    <h6 class="mt-4 mb-2">My listings</h6>
    <div class="card border-0 shadow-sm"><div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead><tr><th scope="col">Submitted</th><th scope="col">Title</th><th scope="col">City / Area</th><th scope="col">Type</th><th scope="col">Area (sq ft)</th><th scope="col">Expected rent</th><th scope="col">Status</th></tr></thead>
            <tbody>
            <?php if (empty($myListings)): ?>
                <tr><td colspan="7" class="text-center text-muted py-3">No rental listings yet.</td></tr>
            <?php endif; ?>
            <?php foreach ($myListings as $r): ?>
                <tr>
                    <td><?= htmlspecialchars((string) ($r['created_at'] ?? '')) ?></td>
                    <td><?= htmlspecialchars((string) ($r['title'] ?? '')) ?></td>
                    <td><?= htmlspecialchars((string) ($r['city'] ?? '')) ?></td>
                    <td><?= htmlspecialchars($typeLabels[$r['property_type'] ?? ''] ?? ($r['property_type'] ?? '')) ?></td>
                    <td><?= !empty($r['area_sqft']) ? number_format((float) $r['area_sqft'], 2) : 'not stated' ?></td>
                    <td><?= !empty($r['expected_rent']) ? '₹' . number_format((float) $r['expected_rent'], 2) . '/month' : 'not stated' ?></td>
                    <td><span class="badge bg-<?= $statusBadge[$r['status'] ?? ''] ?? 'secondary' ?>"><?= htmlspecialchars(ucwords(str_replace('_', ' ', (string) ($r['status'] ?? '')))) ?></span></td>
                </tr>
                <?php if (($r['status'] ?? '') === 'approved'): ?>
                <tr id="rent-<?= (int) $r['id'] ?>-<?= htmlspecialchars((string) ($month ?? date('Y-m'))) ?>">
                    <td colspan="7" class="bg-light">
                        <strong class="small">Rent payments recorded for “<?= htmlspecialchars((string) ($r['title'] ?? '')) ?>”</strong>
                        <?php if (!empty($r['payments'])): ?>
                            <div class="table-responsive mt-1">
                                <table class="table table-sm align-middle mb-0">
                                    <thead><tr><th scope="col">Period</th><th scope="col">Amount</th><th scope="col">Paid date</th><th scope="col">Mode</th><th scope="col">Notes</th><th scope="col">Receipt</th></tr></thead>
                                    <tbody>
                                    <?php foreach ($r['payments'] as $p): ?>
                                        <tr>
                                            <td><?= htmlspecialchars((string) ($p['period_label'] ?? '')) ?></td>
                                            <td>₹<?= number_format((float) ($p['amount'] ?? 0), 2) ?></td>
                                            <td><?= htmlspecialchars((string) ($p['paid_date'] ?? '')) ?></td>
                                            <td><?= htmlspecialchars((string) ($p['mode'] ?? 'not stated')) ?></td>
                                            <td><?= htmlspecialchars((string) ($p['notes'] ?? '—')) ?></td>
                                            <td><a class="btn btn-outline-secondary btn-sm" href="<?= BASE_URL ?>/user/rental-listing/payments/<?= (int) $p['id'] ?>/receipt" target="_blank" rel="noopener"><i class="fas fa-receipt me-1"></i>Print</a></td>
                                        </tr>
                                    <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php else: ?>
                            <div class="small text-muted mt-1">No rent payments recorded yet — the desk maintains this register.</div>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endif; ?>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div></div>
</div>
