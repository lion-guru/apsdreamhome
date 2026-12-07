<?php
/**
 * Dual-approval disbursement queue (Phase B, docs/DISBURSEMENT_DESIGN.md).
 * Maker != verifier != checker != releaser is enforced server-side in
 * DisbursementService; this page only renders the current action per request.
 * The bank payment itself happens outside this system — release records its UTR.
 */
$requests = (isset($requests) && is_array($requests)) ? $requests : [];
$transitionsById = (isset($transitions_by_id) && is_array($transitions_by_id)) ? $transitions_by_id : [];
$approvedBills = (isset($approved_bills) && is_array($approved_bills)) ? $approved_bills : [];
$photoProgress = (isset($photo_progress) && is_array($photo_progress)) ? $photo_progress : [];
$csrf = htmlspecialchars((string) ($_SESSION['csrf_token'] ?? ''), ENT_QUOTES, 'UTF-8');
$base = defined('BASE_URL') ? rtrim((string) BASE_URL, '/') : '';
$esc = static fn ($value): string => htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
$flashSuccess = $this->getFlash('success');
$flashError = $this->getFlash('error');

$statusBadges = [
    'submitted' => 'warning',
    'verified' => 'info',
    'pending_checker1' => 'primary',
    'pending_checker2' => 'primary',
    'approved_for_payment' => 'success',
    'returned' => 'secondary',
    'rejected' => 'danger',
    'cancelled' => 'dark',
    'released' => 'success',
];
$actorLabel = static function ($id): string {
    $id = (int) ($id ?? 0);
    return $id > 0 ? 'User #' . $id : '—';
};
?>
<div class="container-fluid py-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
        <div>
            <h3 class="fw-bold mb-0 text-dark">
                <i class="fas fa-money-check-wave text-primary me-2"></i>Disbursement Queue
            </h3>
            <p class="text-muted small mb-0">Dual approval: submit &rarr; verify (site photo/geo) &rarr; checker(s) by amount band &rarr; record bank UTR.</p>
        </div>
        <a href="<?= $esc($base) ?>/admin/disbursement" class="btn btn-outline-primary btn-sm">
            <i class="fas fa-list me-1"></i>Bill Register
        </a>
    </div>

    <?php if ($flashSuccess): ?>
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <?= $esc($flashSuccess) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    <?php endif; ?>
    <?php if ($flashError): ?>
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <?= $esc($flashError) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    <?php endif; ?>

    <div class="alert alert-info" role="note">
        <i class="fas fa-info-circle me-1"></i>
        Maker, verifier, checkers and releaser must be <strong>different people</strong> (enforced server-side).
        This system <strong>never pays the bank</strong> — after final approval, pay in your bank portal and record the UTR here.
        Bands: A up to &#8377;1,00,000 (one checker), B up to &#8377;5,00,000 (two checkers), C above / geo-forced (two checkers + final).
    </div>

    <!-- Submit new request -->
    <div class="card border-0 shadow-sm mb-4"><div class="card-body">
        <h6 class="mb-3 fw-bold">Submit disbursement from approved bill + photo milestone</h6>
        <?php if (empty($approvedBills) || empty($photoProgress)): ?>
            <p class="text-muted mb-0 small">
                Needs at least one <strong>approved</strong> contractor bill and one construction-progress row
                <strong>with a photo</strong> in the same colony. Approved bills: <?= count($approvedBills) ?> ·
                Photo progress rows: <?= count($photoProgress) ?>.
            </p>
        <?php else: ?>
            <form method="POST" action="<?= $esc($base) ?>/admin/disbursement/submit">
                <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
                <div class="row g-2 align-items-end">
                    <div class="col-md-5">
                        <label class="form-label" for="disb_bill">Approved RA bill</label>
                        <select id="disb_bill" name="contractor_bill_id" class="form-select" required>
                            <option value="">Select approved bill…</option>
                            <?php foreach ($approvedBills as $b): ?>
                                <option value="<?= (int) $b['id'] ?>">
                                    <?= $esc($b['bill_number'] ?? ('Bill #' . (int) $b['id'])) ?> —
                                    <?= $esc($b['contractor_name'] ?? '') ?> ·
                                    <?= $esc($b['colony_name'] ?? '') ?> ·
                                    Net &#8377;<?= number_format((float) ($b['net_payable_amount'] ?? 0), 2) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-5">
                        <label class="form-label" for="disb_progress">Milestone evidence (photo progress row)</label>
                        <select id="disb_progress" name="construction_progress_id" class="form-select" required>
                            <option value="">Select progress row…</option>
                            <?php foreach ($photoProgress as $p): ?>
                                <option value="<?= (int) $p['id'] ?>">
                                    #<?= (int) $p['id'] ?> — <?= $esc($p['colony_name'] ?? '') ?> ·
                                    <?= $esc($p['stage'] ?? '') ?> (<?= $esc($p['progress_pct'] ?? '') ?>%)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <button type="submit" class="btn btn-primary w-100"><i class="fas fa-paper-plane me-1"></i>Submit</button>
                    </div>
                </div>
                <div class="form-text">The progress row colony must match the bill's work-order colony; the server recomputes retention/TDS from the work order and checks the contract ceiling.</div>
            </form>
        <?php endif; ?>
    </div></div>

    <!-- Queue -->
    <div class="card border-0 shadow-sm"><div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th scope="col">Ref</th>
                        <th scope="col">Colony / Stage</th>
                        <th scope="col">Payee</th>
                        <th scope="col" class="text-end">Gross / Net</th>
                        <th scope="col">Band</th>
                        <th scope="col">Status</th>
                        <th scope="col">Actors</th>
                        <th scope="col" class="text-nowrap">Action</th>
                    </tr>
                </thead>
                <tbody>
                <?php if (empty($requests)): ?>
                    <tr><td colspan="8" class="text-center text-muted py-4">No disbursement requests yet. Submit one from an approved bill above.</td></tr>
                <?php endif; ?>
                <?php foreach ($requests as $r): ?>
                    <?php
                    $status = (string) ($r['status'] ?? '');
                    $badge = $statusBadges[$status] ?? 'secondary';
                    $rid = (int) $r['id'];
                    $trail = $transitionsById[$rid] ?? [];
                    ?>
                    <tr>
                        <td class="fw-semibold font-monospace"><?= $esc($r['disbursement_ref'] ?? ('#' . $rid)) ?></td>
                        <td>
                            <?= $esc($r['colony_name'] ?? ('Colony #' . (int) ($r['colony_id'] ?? 0))) ?>
                            <div class="text-muted small"><?= $esc($r['stage'] ?? '') ?> (<?= $esc($r['progress_pct_snapshot'] ?? '') ?>%)</div>
                        </td>
                        <td><?= $esc($r['payee_name'] ?? '—') ?><div class="text-muted small">Bill <?= $esc($r['bill_number'] ?? '—') ?></div></td>
                        <td class="text-end">&#8377;<?= number_format((float) ($r['gross_amount'] ?? 0), 2) ?><div class="text-muted small">Net &#8377;<?= number_format((float) ($r['net_payable_amount'] ?? 0), 2) ?></div></td>
                        <td>Band <?= $esc($r['threshold_band'] ?? 'A') ?><?php if ((int) ($r['is_band_c'] ?? 0) === 1): ?> <span class="badge bg-danger">geo-forced C</span><?php endif; ?></td>
                        <td><span class="badge bg-<?= $esc($badge) ?>"><?= $esc(ucfirst(str_replace('_', ' ', $status))) ?></span>
                            <?php if (!empty($r['return_reason'])): ?><div class="text-muted small mt-1">Returned: <?= $esc($r['return_reason']) ?></div><?php endif; ?>
                            <?php if (!empty($r['rejection_reason'])): ?><div class="text-danger small mt-1">Rejected: <?= $esc($r['rejection_reason']) ?></div><?php endif; ?>
                        </td>
                        <td class="small">
                            Maker <?= $esc($actorLabel($r['requested_by'] ?? 0)) ?><br>
                            Verifier <?= $esc($actorLabel($r['verified_by'] ?? 0)) ?><br>
                            Checker-1 <?= $esc($actorLabel($r['checker1_by'] ?? 0)) ?>
                            <?php if ((int) ($r['required_checker2'] ?? 0) === 1): ?><br>Checker-2 <?= $esc($actorLabel($r['checker2_by'] ?? 0)) ?><?php endif; ?>
                            <?php if ((int) ($r['is_band_c'] ?? 0) === 1): ?><br>Final <?= $esc($actorLabel($r['final_by'] ?? 0)) ?><?php endif; ?>
                        </td>
                        <td class="text-nowrap">
                            <?php if ($status === 'submitted'): ?>
                                <form method="POST" action="<?= $esc($base) ?>/admin/disbursement/<?= $rid ?>/verify" class="d-flex flex-wrap gap-1">
                                    <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
                                    <input type="number" step="any" name="geo_lat" class="form-control form-control-sm" style="width:110px" placeholder="GPS lat">
                                    <input type="number" step="any" name="geo_lng" class="form-control form-control-sm" style="width:110px" placeholder="GPS lng">
                                    <input type="number" step="any" name="geo_accuracy_m" class="form-control form-control-sm" style="width:90px" placeholder="Accuracy m">
                                    <button type="submit" class="btn btn-sm btn-outline-primary"><i class="fas fa-camera me-1"></i>Verify</button>
                                </form>
                            <?php endif; ?>

                            <?php if ($status === 'pending_checker1' || $status === 'pending_checker2'): ?>
                                <form method="POST" action="<?= $esc($base) ?>/admin/disbursement/<?= $rid ?>/approve" class="d-flex gap-1 mb-1">
                                    <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
                                    <input type="text" name="note" class="form-control form-control-sm" style="width:150px" placeholder="Approval note (optional)">
                                    <button type="submit" class="btn btn-sm btn-success"><i class="fas fa-check me-1"></i>Approve</button>
                                </form>
                            <?php endif; ?>

                            <?php if (in_array($status, ['submitted', 'pending_checker1', 'pending_checker2'], true)): ?>
                                <form method="POST" action="<?= $esc($base) ?>/admin/disbursement/<?= $rid ?>/decide" class="d-flex gap-1">
                                    <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
                                    <select name="decision" class="form-select form-select-sm" style="width:110px" required>
                                        <option value="return">Return</option>
                                        <option value="reject">Reject</option>
                                    </select>
                                    <input type="text" name="note" class="form-control form-control-sm" style="width:150px" placeholder="Reason (required)" required>
                                    <button type="submit" class="btn btn-sm btn-outline-danger"><i class="fas fa-undo me-1"></i>Decide</button>
                                </form>
                            <?php endif; ?>

                            <?php if ($status === 'approved_for_payment'): ?>
                                <form method="POST" action="<?= $esc($base) ?>/admin/disbursement/<?= $rid ?>/release" class="d-flex gap-1">
                                    <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
                                    <input type="text" name="utr_ref" class="form-control form-control-sm" style="width:160px" placeholder="Bank UTR / reference" required>
                                    <button type="submit" class="btn btn-sm btn-dark"><i class="fas fa-money-check me-1"></i>Record release</button>
                                </form>
                            <?php endif; ?>

                            <?php if (!empty($trail)): ?>
                                <details class="mt-1"><summary class="small text-muted">Audit trail (<?= count($trail) ?>)</summary>
                                    <div class="small mt-1">
                                    <?php foreach ($trail as $t): ?>
                                        <div><?= $esc($t['created_at'] ?? '') ?> — <?= $esc($t['action'] ?? '') ?>: <?= $esc($t['from_status'] ?? '—') ?> &rarr; <?= $esc($t['to_status'] ?? '') ?> by User #<?= (int) ($t['actor_id'] ?? 0) ?><?php if (!empty($t['note'])): ?> · <?= $esc($t['note']) ?><?php endif; ?></div>
                                    <?php endforeach; ?>
                                    </div>
                                </details>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div></div>
</div>
