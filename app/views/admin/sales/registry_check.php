<?php
/** @var array $booking */
/** @var array $eligibility */
$booking      = $booking ?? [];
$eligibility  = $eligibility ?? ['eligible' => false, 'reasons' => [], 'overdue_count' => 0, 'pending_amount' => 0, 'penalty_amount' => 0];
$csrf_token   = $csrf_token ?? '';
$base         = defined('BASE_URL') ? BASE_URL : '';
$isEligible   = $eligibility['eligible'] ?? false;
// RegistryNocService returns failed_checks; older views expected reasons.
$reasons      = $eligibility['failed_checks'] ?? $eligibility['reasons'] ?? [];
$exceptions   = $exceptions ?? [];
$clearance    = $clearance ?? ['allowed' => false, 'via' => 'blocked', 'reasons' => [], 'exception' => null];
$canApprove   = $canApprove ?? false;
$pendingExc   = null;
foreach ($exceptions as $x) {
    if (($x['status'] ?? '') === 'pending') { $pendingExc = $x; break; }
}
$approvedExc  = $clearance['exception'] ?? null;
$clearanceVia = (string)($clearance['via'] ?? 'blocked');
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="mb-1">Registry / NOC Check</h4>
        <p class="text-muted mb-0">Booking #<?= htmlspecialchars((string)($booking['booking_number'] ?? '')) ?></p>
    </div>
    <a href="<?= $base ?>/admin/sales/bookings/<?= (int)($booking['id'] ?? 0) ?>" class="btn btn-outline-secondary">
        <i class="fas fa-arrow-left"></i> Back to Booking
    </a>
</div>

<!-- Booking Summary Card -->
<div class="aps-cp-card mb-4">
    <div class="aps-cp-card-header">
        <span><i class="fas fa-file-contract me-2"></i>Booking Details</span>
    </div>
    <div class="aps-cp-card-body">
        <div class="row g-3">
            <div class="col-md-3">
                <small class="text-muted d-block">Customer</small>
                <strong><?= htmlspecialchars((string)($booking['customer_name'] ?? '—')) ?></strong>
            </div>
            <div class="col-md-3">
                <small class="text-muted d-block">Plot</small>
                <strong><?= htmlspecialchars((string)($booking['plot_number'] ?? '—')) ?></strong>
            </div>
            <div class="col-md-3">
                <small class="text-muted d-block">Colony</small>
                <strong><?= htmlspecialchars((string)($booking['colony_name'] ?? '—')) ?></strong>
            </div>
            <div class="col-md-3">
                <small class="text-muted d-block">Status</small>
                <span class="badge bg-<?= $isEligible ? 'success' : 'warning' ?>">
                    <?= htmlspecialchars((string)($booking['status'] ?? '')) ?>
                </span>
            </div>
        </div>
    </div>
</div>

<!-- Eligibility Status Card -->
<div class="aps-cp-card mb-4">
    <div class="aps-cp-card-header">
        <span><i class="fas fa-clipboard-check me-2"></i>Eligibility Status</span>
    </div>
    <div class="aps-cp-card-body">
        <?php if ($isEligible): ?>
            <div class="text-center py-4">
                <div class="mb-3">
                    <i class="fas fa-check-circle text-success"></i>
                </div>
                <h5 class="text-success">Eligible for Registry / NOC</h5>
                <p class="text-muted">All financial obligations have been met. You may proceed with NOC generation.</p>
                <button
                    id="btn-generate-noc"
                    class="btn btn-success btn-lg mt-2"
                    data-booking-id="<?= (int)($booking['id'] ?? 0) ?>"
                    data-csrf="<?= htmlspecialchars((string)$csrf_token) ?>"
                >
                    <i class="fas fa-file-signature me-2"></i>Generate NOC
                </button>
                <div id="noc-result" class="mt-3"></div>
            </div>
        <?php else: ?>
            <div class="text-center py-4">
                <div class="mb-3">
                    <i class="fas fa-times-circle text-danger"></i>
                </div>
                <h5 class="text-danger">Not Eligible</h5>
                <p class="text-muted">This booking has unresolved financial obligations that block NOC / Registry generation.</p>
            </div>

            <!-- Blocking Reasons -->
            <div class="table-responsive">
                <table class="table table-bordered mb-0">
                    <thead class="table-light">
                        <tr>
                            <th scope="col" >#</th>
                            <th scope="col">Blocking Reason</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($reasons)): ?>
                        <tr>
                            <td colspan="2" class="text-center py-5">
                                <i class="fas fa-check-circle fa-3x text-muted mb-3"></i>
                                <h5 class="text-muted">No blocking reasons</h5>
                                <p class="text-muted mb-3">There are no outstanding issues preventing registry or NOC generation.</p>
                            </td>
                        </tr>
                        <?php else: ?>
                        <?php foreach ($reasons as $i => $reason): ?>
                            <tr>
                                <td><?= $i + 1 ?></td>
                                <td>
                                    <i class="fas fa-exclamation-triangle text-warning me-2"></i>
                                    <?= htmlspecialchars((string)$reason) ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <!-- Summary Stats -->
            <div class="row g-3 mt-3">
                <?php if (($eligibility['overdue_count'] ?? 0) > 0): ?>
                    <div class="col-md-4">
                        <div class="alert alert-danger mb-0">
                            <strong><?= (int)$eligibility['overdue_count'] ?></strong> Overdue Installment(s)
                        </div>
                    </div>
                <?php endif; ?>
                <?php if (($eligibility['pending_amount'] ?? 0) > 0): ?>
                    <div class="col-md-4">
                        <div class="alert alert-warning mb-0">
                            <strong>₹<?= number_format($eligibility['pending_amount'], 2) ?></strong> Pending Amount
                        </div>
                    </div>
                <?php endif; ?>
                <?php if (($eligibility['penalty_amount'] ?? 0) > 0): ?>
                    <div class="col-md-4">
                        <div class="alert alert-danger mb-0">
                            <strong>₹<?= number_format($eligibility['penalty_amount'], 2) ?></strong> Accrued Penalties
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- Registration exception (owner approval) -->
<div class="aps-cp-card mb-4">
    <div class="aps-cp-card-header d-flex justify-content-between align-items-center">
        <span><i class="fas fa-balance-scale me-2"></i>Pre-payment Registration Exception</span>
        <span class="badge bg-<?= $clearanceVia === 'eligible' ? 'success' : ($clearanceVia === 'exception' ? 'info' : 'secondary') ?>">
            <?= $clearanceVia === 'eligible' ? 'Eligible' : ($clearanceVia === 'exception' ? 'Approved exception' : 'Not allowed') ?>
        </span>
    </div>
    <div class="aps-cp-card-body">
        <p class="text-muted small mb-3">
            Registration is normally blocked until the booking is fully paid. An exception may be approved by
            admin / C-suite / director and is recorded with approver, role, reason and use. It overrides only
            payment blockers - documents, KYC, dues and plot clearance still block.
        </p>

        <?php if ($approvedExc): ?>
            <div class="alert alert-info mb-3">
                <strong>Approved exception #<?= (int)$approvedExc['id'] ?></strong>
                &middot; approver user #<?= (int)($approvedExc['approved_by'] ?? 0) ?>
                (<?= htmlspecialchars((string)($approvedExc['approver_role'] ?? '')) ?>)
                on <?= htmlspecialchars((string)($approvedExc['approved_at'] ?? '')) ?>
                <br>Reason: <?= htmlspecialchars((string)($approvedExc['reason'] ?? '')) ?>
            </div>
        <?php endif; ?>

        <?php if ($pendingExc): ?>
            <div class="alert alert-warning">
                <strong>Pending request #<?= (int)$pendingExc['id'] ?></strong>
                by <?= htmlspecialchars((string)($pendingExc['requester_name'] ?? ('user #' . (int)$pendingExc['requested_by']))) ?>
                (<?= htmlspecialchars((string)($pendingExc['requested_role'] ?? '')) ?>):
                <?= htmlspecialchars((string)$pendingExc['reason']) ?>
            </div>
            <?php if ($canApprove): ?>
                <div class="d-flex gap-2 flex-wrap">
                    <form method="post" action="<?= $base ?>/admin/sales/bookings/<?= (int)($booking['id'] ?? 0) ?>/registry-exception/approve">
                        <?= \CSRFProtection::csrfField() ?>
                        <input type="hidden" name="exception_id" value="<?= (int)$pendingExc['id'] ?>">
                        <button class="btn btn-success btn-sm"><i class="fas fa-check me-1"></i>Approve</button>
                    </form>
                    <form method="post" action="<?= $base ?>/admin/sales/bookings/<?= (int)($booking['id'] ?? 0) ?>/registry-exception/reject" class="d-inline-flex gap-1">
                        <?= \CSRFProtection::csrfField() ?>
                        <input type="hidden" name="exception_id" value="<?= (int)$pendingExc['id'] ?>">
                        <input type="text" name="rejection_reason" class="form-control form-control-sm" placeholder="Rejection reason" required>
                        <button class="btn btn-outline-danger btn-sm">Reject</button>
                    </form>
                </div>
            <?php endif; ?>
        <?php elseif (!$isEligible && !$approvedExc): ?>
            <form method="post" action="<?= $base ?>/admin/sales/bookings/<?= (int)($booking['id'] ?? 0) ?>/registry-exception/request">
                <?= \CSRFProtection::csrfField() ?>
                <label class="form-label small fw-bold" for="exceptionReason">Reason for the exception request</label>
                <textarea id="exceptionReason" name="reason" class="form-control mb-2" rows="2" minlength="10" required
                          placeholder="Why is registration needed before full payment?"></textarea>
                <button class="btn btn-outline-primary btn-sm"><i class="fas fa-paper-plane me-1"></i>Request exception</button>
            </form>
        <?php endif; ?>

        <?php if (!empty($exceptions)): ?>
            <div class="table-responsive mt-3">
                <table class="table table-sm mb-0">
                    <thead>
                        <tr><th scope="col">#</th><th scope="col">Status</th><th scope="col">Requested</th><th scope="col">Approved</th><th scope="col">Reason</th></tr>
                    </thead>
                    <tbody>
                        <?php foreach ($exceptions as $x): ?>
                            <tr>
                                <td><?= (int)$x['id'] ?></td>
                                <td><span class="badge bg-<?= ['pending' => 'warning', 'approved' => 'info', 'used' => 'success', 'rejected' => 'danger'][$x['status']] ?? 'secondary' ?>"><?= htmlspecialchars((string)$x['status']) ?></span></td>
                                <td class="small"><?= htmlspecialchars((string)($x['requester_name'] ?? '')) ?><br><?= htmlspecialchars((string)$x['created_at']) ?></td>
                                <td class="small"><?= htmlspecialchars((string)($x['approver_name'] ?? '')) ?><br><?= htmlspecialchars((string)($x['approved_at'] ?? '')) ?></td>
                                <td class="small"><?= htmlspecialchars((string)$x['reason']) ?><?= !empty($x['rejection_reason']) ? '<br><em>Rejected: ' . htmlspecialchars((string)$x['rejection_reason']) . '</em>' : '' ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php if ($isEligible): ?>
<script>
document.getElementById('btn-generate-noc')?.addEventListener('click', function() {
    const btn = this;
    const bookingId = btn.dataset.bookingId;
    const csrf = btn.dataset.csrf;
    const resultDiv = document.getElementById('noc-result');

    btn.disabled = true;
    btn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Generating...';

    fetch('<?= $base ?>/admin/sales/bookings/' + bookingId + '/generate-noc', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
            'X-CSRF-TOKEN': csrf,
            'X-Requested-With': 'XMLHttpRequest'
        },
        body: 'csrf_token=' + encodeURIComponent(csrf)
    })
    .then(r => r.json())
    .then(data => {
        if (data.success) {
            resultDiv.style.display = 'block';
            resultDiv.innerHTML =
                '<div class="alert alert-success">' +
                '<i class="fas fa-check-circle me-2"></i>' +
                '<strong>NOC Generated Successfully!</strong><br>' +
                'NOC Number: <strong>' + data.noc_number + '</strong><br>' +
                'Generated at: ' + data.generated_at +
                '</div>';
            btn.innerHTML = '<i class="fas fa-check me-2"></i>NOC Generated';
            btn.classList.replace('btn-success', 'btn-secondary');
        } else {
            resultDiv.style.display = 'block';
            resultDiv.innerHTML =
                '<div class="alert alert-danger">' +
                '<i class="fas fa-times-circle me-2"></i>' +
                '<strong>Generation Failed</strong><br>' + (data.error || 'Unknown error') +
                '</div>';
            btn.disabled = false;
            btn.innerHTML = '<i class="fas fa-file-signature me-2"></i>Generate NOC';
        }
    })
    .catch(() => {
        resultDiv.style.display = 'block';
        resultDiv.innerHTML = '<div class="alert alert-danger">Network error. Please try again.</div>';
        btn.disabled = false;
        btn.innerHTML = '<i class="fas fa-file-signature me-2"></i>Generate NOC';
    });
});
</script>
<?php endif; ?>
