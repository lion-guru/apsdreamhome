<?php
$rows = $rows ?? [];
$csrf = htmlspecialchars((string) ($_SESSION['csrf_token'] ?? ''), ENT_QUOTES, 'UTF-8');
$base = defined('BASE_URL') ? rtrim((string) BASE_URL, '/') : '';
$esc = static fn ($value): string => htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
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
<div class="container-fluid py-4">
    <div class="mb-4">
        <h4 class="mb-1"><i class="fas fa-key me-2 text-primary"></i>Rental Listings</h4>
        <p class="text-muted mb-0">Owner-submitted listings for desk approval, with a manual rent-payment register. Record-keeping only — no lease or tenancy agreement is generated from here; agreements stay offline with legal review.</p>
        <div class="mt-2 d-flex flex-wrap gap-2 align-items-center">
            <a class="btn btn-outline-primary btn-sm" href="<?= $esc($base) ?>/admin/rental-listings/income"><i class="fas fa-coins me-1"></i>Rent income</a>
            <a class="btn btn-outline-primary btn-sm" href="<?= $esc($base) ?>/admin/rental-listings/tenancies"><i class="fas fa-file-signature me-1"></i>Tenancies</a>
            <?php $dueCount = (int) ($due_count ?? 0); $currentMonth = (string) ($current_month ?? date('Y-m')); ?>
            <?php if ($dueCount > 0): ?>
                <a class="badge bg-warning text-dark text-decoration-none border" href="<?= $esc($base) ?>/admin/rental-listings/income">
                    <i class="fas fa-bell me-1"></i><?= $dueCount ?> approved listing<?= $dueCount === 1 ? '' : 's' ?> missing rent for <?= $esc($currentMonth) ?>
                </a>
            <?php else: ?>
                <span class="badge bg-success-subtle text-success border border-success-subtle">
                    <i class="fas fa-check-circle me-1"></i>No approved listing missing rent for <?= $esc($currentMonth) ?>
                </span>
            <?php endif; ?>
        </div>
        <form method="GET" action="<?= $esc($base) ?>/admin/rental-listings" class="row g-2 mt-1 align-items-center">
            <div class="col-auto">
                <select aria-label="Status" name="status" class="form-select form-select-sm">
                    <option value="">All statuses</option>
                    <?php foreach (['pending' => 'Pending', 'approved' => 'Approved', 'rejected' => 'Rejected'] as $sv => $sl): ?>
                        <option value="<?= $sv ?>" <?= ($status ?? '') === $sv ? 'selected' : '' ?>><?= $sl ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-auto">
                <input aria-label="Search" type="text" name="q" class="form-control form-control-sm" placeholder="Title, city, owner, phone" value="<?= $esc($q ?? '') ?>">
            </div>
            <div class="col-auto">
                <button type="submit" class="btn btn-sm btn-primary"><i class="fas fa-search me-1"></i>Filter</button>
                <a class="btn btn-sm btn-outline-secondary" href="<?= $esc($base) ?>/admin/rental-listings">Clear</a>
            </div>
        </form>
    </div>

    <?php if ($flashSuccess): ?>
        <div class="alert alert-success alert-dismissible fade show"><?= $esc($flashSuccess) ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
    <?php endif; ?>
    <?php if ($flashError): ?>
        <div class="alert alert-danger alert-dismissible fade show"><?= $esc($flashError) ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
    <?php endif; ?>

    <?php if (empty($rows)): ?>
        <div class="alert alert-info">No rental listings yet.</div>
    <?php endif; ?>

    <?php foreach ($rows as $r): ?>
    <?php
        $listingDue = false;
        $cm = (string) ($current_month ?? date('Y-m'));
        if (($r['status'] ?? '') === 'approved') {
            $hasCurrentMonth = false;
            foreach (($r['payments'] ?? []) as $lp) {
                $period = (string) ($lp['period_label'] ?? '');
                $paid = (string) ($lp['paid_date'] ?? '');
                if (($period !== '' && strpos($period, $cm) === 0) || ($paid !== '' && strpos($paid, $cm) === 0)) {
                    $hasCurrentMonth = true;
                    break;
                }
            }
            $listingDue = !$hasCurrentMonth;
        }
    ?>
    <div class="card border-0 shadow-sm mb-3"><div class="card-body">
        <div class="d-flex justify-content-between flex-wrap gap-2">
            <strong><?= $esc($r['title'] ?? '') ?> - <?= $esc($typeLabels[$r['property_type'] ?? ''] ?? ($r['property_type'] ?? '')) ?></strong>
            <div class="d-flex gap-1 flex-wrap">
                <?php if (($r['status'] ?? '') === 'approved'): ?>
                    <span class="badge bg-<?= $listingDue ? 'warning text-dark' : 'success' ?>"><?= $listingDue ? 'Rent due for ' . $esc($cm) : 'Rent recorded for ' . $esc($cm) ?></span>
                <?php endif; ?>
                <span class="badge bg-<?= $statusBadge[$r['status'] ?? ''] ?? 'secondary' ?>"><?= $esc(ucwords(str_replace('_', ' ', (string) ($r['status'] ?? '')))) ?></span>
            </div>
        </div>
        <p class="small mb-1 mt-1"><?= $esc($r['description'] ?? '—') ?></p>
        <small class="text-muted">
            Listing #<?= (int) $r['id'] ?> · Owner: <?= $esc($r['owner_name'] ?? 'Owner') ?> ·
            <?= $esc($r['owner_phone'] ?? '') ?> ·
            City: <?= $esc($r['city'] ?? '') ?> ·
            Area: <?= !empty($r['area_sqft']) ? number_format((float) $r['area_sqft'], 2) . ' sq ft' : 'not stated' ?> ·
            Expected rent: <?= !empty($r['expected_rent']) ? '₹' . number_format((float) $r['expected_rent'], 2) . '/month' : 'not stated' ?> ·
            submitted <?= $esc($r['created_at'] ?? '') ?>
        </small>

        <form method="POST" action="<?= $esc($base) ?>/admin/rental-listings/<?= (int) $r['id'] ?>/update" class="row g-2 mt-2 align-items-end">
            <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
            <div class="col-md-3"><label class="form-label small mb-0">Approval status</label>
                <select aria-label="Status" name="status" class="form-select form-select-sm">
                    <?php foreach (['pending', 'approved', 'rejected'] as $s): ?>
                        <option value="<?= $esc($s) ?>" <?= ($r['status'] ?? '') === $s ? 'selected' : '' ?>><?= $esc(ucwords($s)) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-5"><label class="form-label small mb-0">Desk notes</label>
                <input aria-label="Desk notes" type="text" name="admin_notes" class="form-control form-control-sm" maxlength="1000" value="<?= $esc($r['admin_notes'] ?? '') ?>">
            </div>
            <div class="col-md-2"><button type="submit" class="btn btn-primary btn-sm w-100">Update decision</button></div>
        </form>

        <h6 class="mt-3 mb-1 small">Rent payments (manual register)</h6>
        <?php if (!empty($r['payments'])): ?>
            <div class="table-responsive">
                <table class="table table-sm align-middle mb-0 aps-mcards">
                    <thead><tr><th scope="col">Period</th><th scope="col">Amount</th><th scope="col">Paid date</th><th scope="col">Mode</th><th scope="col">Payer</th><th scope="col">Notes</th><th scope="col">Receipt</th></tr></thead>
                    <tbody>
                    <?php foreach ($r['payments'] as $p): ?>
                        <tr>
                            <td data-label="Period"><?= $esc($p['period_label'] ?? '') ?></td>
                            <td data-label="Amount">₹<?= number_format((float) ($p['amount'] ?? 0), 2) ?></td>
                            <td data-label="Paid date"><?= $esc($p['paid_date'] ?? '') ?></td>
                            <td data-label="Mode"><?= $esc($p['mode'] ?? 'not stated') ?></td>
                            <td data-label="Payer"><?= $esc($p['customer_name'] ?? '') ?> (#<?= (int) ($p['customer_id'] ?? 0) ?>)</td>
                            <td data-label="Notes"><?= $esc($p['notes'] ?? '—') ?></td>
                            <td data-label="Receipt"><a class="btn btn-outline-secondary btn-sm" href="<?= $esc($base) ?>/admin/rental-listings/payments/<?= (int) $p['id'] ?>/receipt" target="_blank" rel="noopener"><i class="fas fa-receipt me-1"></i>Print</a></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <div class="small text-muted">No payments recorded yet for this listing.</div>
        <?php endif; ?>

        <form method="POST" action="<?= $esc($base) ?>/admin/rental-listings/<?= (int) $r['id'] ?>/record-payment" class="row g-2 mt-2 align-items-end">
            <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
            <div class="col-md-2"><label class="form-label small mb-0">Payer user ID (blank = owner)</label>
                <input aria-label="Payer customer user ID" type="number" name="customer_id" class="form-control form-control-sm" min="1" step="1" placeholder="user ID">
            </div>
            <div class="col-md-2"><label class="form-label small mb-0">Amount (₹) *</label>
                <input aria-label="Amount" type="number" name="amount" class="form-control form-control-sm" min="0" step="0.01" required>
            </div>
            <div class="col-md-2"><label class="form-label small mb-0">Paid date *</label>
                <input aria-label="Paid date" type="date" name="paid_date" class="form-control form-control-sm" required>
            </div>
            <div class="col-md-2"><label class="form-label small mb-0">Period (blank = paid month)</label>
                <input aria-label="Period label" type="text" name="period_label" class="form-control form-control-sm" maxlength="30" placeholder="e.g. 2026-12">
            </div>
            <div class="col-md-2"><label class="form-label small mb-0">Mode</label>
                <select aria-label="Mode" name="mode" class="form-select form-select-sm">
                    <option value="cash">Cash</option>
                    <option value="upi">UPI</option>
                    <option value="bank_transfer">Bank Transfer</option>
                    <option value="cheque">Cheque</option>
                    <option value="other">Other</option>
                </select>
            </div>
            <div class="col-md-2"><label class="form-label small mb-0">Ref/UTR (non-cash required)</label>
                <input aria-label="Payment reference" type="text" name="payment_ref" class="form-control form-control-sm" maxlength="100" placeholder="UTR / cheque / receipt no">
            </div>
            <div class="col-md-3"><label class="form-label small mb-0">Deposited to (bank/counter)</label>
                <input aria-label="Deposited to" type="text" name="deposit_to" class="form-control form-control-sm" maxlength="120" placeholder="HDFC / cash counter">
            </div>
            <div class="col-md-3"><label class="form-label small mb-0">Notes</label>
                <input aria-label="Payment notes" type="text" name="notes" class="form-control form-control-sm" maxlength="1000">
            </div>
            <div class="col-md-2"><button type="submit" class="btn btn-success btn-sm w-100">Record payment</button></div>
        </form>
    </div></div>
    <?php endforeach; ?>
</div>
