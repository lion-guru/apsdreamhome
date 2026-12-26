<?php
$summary = $summary ?? [];
$commissionRate = $commission_rate ?? null;
$payments = $payments ?? [];
$base = defined('BASE_URL') ? rtrim((string) BASE_URL, '/') : '';
$csrf = htmlspecialchars((string) ($_SESSION['csrf_token'] ?? ''), ENT_QUOTES, 'UTF-8');
$esc = static fn ($value): string => htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
$money = static fn ($value): string => '₹' . number_format((float) $value, 2);
$collected = (float) ($summary['total_collected'] ?? 0);
$paymentCount = (int) ($summary['payment_count'] ?? 0);
$listingCount = (int) ($summary['distinct_listings'] ?? 0);
$commission = $summary['commission'] ?? null;
$payout = $summary['owner_payout'] ?? null;
$byMonth = $summary['by_month'] ?? [];
$byListing = $summary['by_listing'] ?? [];
$byOwner = $summary['by_owner'] ?? [];
?>
<div class="container-fluid py-4">
    <div class="d-flex justify-content-between flex-wrap gap-2 mb-3">
        <div>
            <h4 class="mb-1"><i class="fas fa-coins me-2 text-primary"></i>Rent income</h4>
            <p class="text-muted mb-0">Aggregated register of recorded rent payments, with an optional commission/payout estimate when a commission rate is configured.</p>
        </div>
        <div class="d-flex gap-2 align-items-start">
            <a class="btn btn-outline-secondary btn-sm" href="<?= $esc($base) ?>/admin/rental-listings"><i class="fas fa-arrow-left me-1"></i>Back to listings</a>
            <a class="btn btn-primary btn-sm" href="<?= $esc($base) ?>/admin/rental-listings/income/export"><i class="fas fa-file-csv me-1"></i>Export CSV</a>
        </div>
    </div>

    <div class="alert alert-info">
        <strong>Read-only register.</strong> This page only totals rent payments recorded in the manual register. Recording a payment does not move money, and no payout is generated from here.
    </div>

    <?php if ($commissionRate === null): ?>
        <div class="alert alert-warning">
            Commission rate not configured. Set <code>rental_commission_percent</code> in <a href="<?= $esc($base) ?>/admin/monetization">Monetization Policy</a> (or save rate below) to see commission/payout figures.
        </div>
    <?php else: ?>
        <div class="alert alert-secondary py-2 small mb-3">
            Commission shown at <strong><?= $esc(number_format((float) $commissionRate, 2, '.', '') . '%') ?></strong> of collected rent, read from <code>rental_commission_percent</code> in Settings. Commission and payout are estimates over this register only.
        </div>
    <?php endif; ?>

    <div class="card border-0 shadow-sm mb-3">
        <div class="card-body py-2">
            <form method="POST" action="<?= $esc($base) ?>/admin/rental-listings/commission-rate" class="d-flex flex-wrap gap-2 align-items-end">
                <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
                <div>
                    <label class="form-label small mb-1" for="commissionRateInput">Commission rate (%)</label>
                    <input id="commissionRateInput" type="number" name="rate" class="form-control form-control-sm" min="0.01" max="100" step="0.01" style="max-width:130px"
                           value="<?= $commissionRate !== null ? $esc(number_format((float) $commissionRate, 2, '.', '')) : '' ?>" placeholder="e.g. 5">
                </div>
                <button type="submit" class="btn btn-sm btn-outline-primary"><i class="fas fa-save me-1"></i>Save rate</button>
                <?php if ($commissionRate !== null): ?>
                    <button type="submit" name="clear" value="1" class="btn btn-sm btn-outline-danger"><i class="fas fa-times me-1"></i>Clear rate</button>
                <?php endif; ?>
                <span class="small text-muted ms-2">Saved as <code>rental_commission_percent</code>. Register-only: no payout is generated.</span>
            </form>
        </div>
    </div>

    <?php
    $dueThisMonth = $due_this_month ?? [];
    $approvedCount = (int) ($approved_listings_count ?? 0);
    $recordedCount = max(0, $approvedCount - count($dueThisMonth));
    ?>
    <div class="card border-0 shadow-sm mb-3">
        <div class="card-body py-2">
            <div class="d-flex flex-wrap gap-3 align-items-center">
                <span class="fw-semibold"><i class="fas fa-calendar-day me-1 text-primary"></i>This month (<?= $esc($current_month ?? '') ?>)</span>
                <span class="badge bg-success-subtle text-success border border-success-subtle"><?= $money($collected_this_month ?? 0) ?> collected</span>
                <span class="badge bg-<?= count($dueThisMonth) ? 'warning' : 'success' ?>-subtle text-<?= count($dueThisMonth) ? 'warning' : 'success' ?> border">
                    <?= $recordedCount ?> of <?= $approvedCount ?> approved listings have rent recorded
                </span>
            </div>
            <?php if (!empty($dueThisMonth)): ?>
                <div class="small mt-2 text-muted">No rent recorded this month for:
                    <?php foreach ($dueThisMonth as $dueListing): ?>
                        <a class="badge bg-light text-dark border me-1 mb-1 text-decoration-none" href="<?= $esc($base) ?>/admin/rental-listings/<?= (int) ($dueListing['id'] ?? 0) ?>/payments" title="Open payments for this listing">
                            <?= $esc($dueListing['title']) ?> · <?= $money($dueListing['expected_rent']) ?>/mo
                        </a>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <div class="row g-3 mb-3">
        <div class="col-6 col-md-4 col-xl">
            <div class="card border-0 shadow-sm h-100"><div class="card-body">
                <div class="text-muted small">Collected</div>
                <div class="h5 mb-0"><?= $money($collected) ?></div>
            </div></div>
        </div>
        <div class="col-6 col-md-4 col-xl">
            <div class="card border-0 shadow-sm h-100"><div class="card-body">
                <div class="text-muted small">Payments</div>
                <div class="h5 mb-0"><?= $paymentCount ?></div>
            </div></div>
        </div>
        <div class="col-6 col-md-4 col-xl">
            <div class="card border-0 shadow-sm h-100"><div class="card-body">
                <div class="text-muted small">Listings</div>
                <div class="h5 mb-0"><?= $listingCount ?></div>
            </div></div>
        </div>
        <div class="col-6 col-md-4 col-xl">
            <div class="card border-0 shadow-sm h-100"><div class="card-body">
                <div class="text-muted small">Commission</div>
                <div class="h5 mb-0"><?= $commission === null ? '<span class="text-muted fs-6">Not configured</span>' : $money($commission) ?></div>
            </div></div>
        </div>
        <div class="col-6 col-md-4 col-xl">
            <div class="card border-0 shadow-sm h-100"><div class="card-body">
                <div class="text-muted small">Owner payout</div>
                <div class="h5 mb-0"><?= $payout === null ? '<span class="text-muted fs-6">Not configured</span>' : $money($payout) ?></div>
            </div></div>
        </div>
    </div>

    <?php if (empty($byMonth)): ?>
        <div class="alert alert-info">No rent payments recorded yet. Record payments from the <a href="<?= $esc($base) ?>/admin/rental-listings">rental listings desk</a> and they will appear here.</div>
    <?php else: ?>
        <div class="row g-3">
            <div class="col-lg-6">
                <div class="card border-0 shadow-sm h-100"><div class="card-body">
                    <h6 class="mb-2">By month</h6>
                    <div class="table-responsive">
                        <table class="table table-sm align-middle mb-0 aps-mcards">
                            <thead><tr><th scope="col">Month</th><th scope="col">Payments</th><th scope="col" class="text-end">Collected</th></tr></thead>
                            <tbody>
                            <?php foreach ($byMonth as $m): ?>
                                <tr>
                                    <td data-label="Month"><?= $esc($m['month'] ?? '') ?></td>
                                    <td data-label="Payments"><?= (int) ($m['count'] ?? 0) ?></td>
                                    <td data-label="Collected" class="text-end"><?= $money($m['total'] ?? 0) ?></td>
                                </tr>
                            <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div></div>
            </div>
            <div class="col-lg-6">
                <div class="card border-0 shadow-sm h-100"><div class="card-body">
                    <h6 class="mb-2">By listing</h6>
                    <div class="table-responsive">
                        <table class="table table-sm align-middle mb-0 aps-mcards">
                            <thead><tr><th scope="col">Listing</th><th scope="col">Payments</th><th scope="col" class="text-end">Collected</th><th scope="col">Last paid</th></tr></thead>
                            <tbody>
                            <?php foreach ($byListing as $l): ?>
                                <tr>
                                    <td data-label="Listing"><?= $esc($l['title'] ?? '') ?> <small class="text-muted">#<?= (int) ($l['listing_id'] ?? 0) ?></small></td>
                                    <td data-label="Payments"><?= (int) ($l['count'] ?? 0) ?></td>
                                    <td data-label="Collected" class="text-end"><?= $money($l['total'] ?? 0) ?></td>
                                    <td data-label="Last paid"><?= $esc($l['last_paid_date'] ?? '—') ?></td>
                                </tr>
                            <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div></div>
            </div>
            <div class="col-12">
                <div class="card border-0 shadow-sm"><div class="card-body">
                    <h6 class="mb-2">By owner (payout estimate)</h6>
                    <div class="table-responsive">
                        <table class="table table-sm align-middle mb-0 aps-mcards">
                            <thead><tr><th scope="col">Owner</th><th scope="col">Payments</th><th scope="col" class="text-end">Collected</th><th scope="col" class="text-end">Commission</th><th scope="col" class="text-end">Owner payout</th></tr></thead>
                            <tbody>
                            <?php foreach ($byOwner as $o): ?>
                                <tr>
                                    <td data-label="Owner"><?= $esc($o['owner_name'] ?? '') ?> <small class="text-muted">#<?= (int) ($o['owner_id'] ?? 0) ?></small></td>
                                    <td data-label="Payments"><?= (int) ($o['count'] ?? 0) ?></td>
                                    <td data-label="Collected" class="text-end"><?= $money($o['total'] ?? 0) ?></td>
                                    <td data-label="Commission" class="text-end"><?= $o['commission'] === null ? '<span class="text-muted">Not configured</span>' : $money($o['commission']) ?></td>
                                    <td data-label="Owner payout" class="text-end"><?= $o['payout'] === null ? '<span class="text-muted">Not configured</span>' : $money($o['payout']) ?></td>
                                </tr>
                            <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div></div>
            </div>
        </div>
    <?php endif; ?>
</div>
