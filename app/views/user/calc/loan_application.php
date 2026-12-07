<?php
$bookings = $bookings ?? [];
$myApplications = $myApplications ?? [];
$csrf = htmlspecialchars((string) ($_SESSION['csrf_token'] ?? ''), ENT_QUOTES, 'UTF-8');
$flashSuccess = $this->getFlash('success');
$flashError = $this->getFlash('error');
$statusBadge = [
    'pending' => 'warning', 'under_review' => 'primary', 'approved' => 'success',
    'rejected' => 'danger', 'completed' => 'dark', 'cancelled' => 'secondary',
];
?>
<div class="container-fluid px-4 py-4">
    <h4 class="mb-1">Home Loan Application</h4>
    <p class="text-muted">Submit your loan requirement for desk tracking. This form records your application details only — sanction, rates and terms are decided solely by the bank/NBFC after their verification. Nothing here promises approval. For an indicative eligibility sense-check first, use the public <a href="<?= BASE_URL ?>/home-loan-eligibility">home-loan eligibility tool</a>.</p>

    <?php if ($flashSuccess): ?>
        <div class="alert alert-success alert-dismissible fade show"><?= htmlspecialchars((string) $flashSuccess, ENT_QUOTES, 'UTF-8') ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
    <?php endif; ?>
    <?php if ($flashError): ?>
        <div class="alert alert-danger alert-dismissible fade show"><?= htmlspecialchars((string) $flashError, ENT_QUOTES, 'UTF-8') ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
    <?php endif; ?>

    <div class="card border-0 shadow-sm mb-4"><div class="card-body">
        <form method="POST" action="<?= BASE_URL ?>/user/loan-application/submit">
            <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
            <div class="row g-2">
                <div class="col-md-3">
                    <label class="form-label" for="la_booking">Related booking (optional)</label>
                    <select id="la_booking" name="booking_id" class="form-select">
                        <option value="0">General application</option>
                        <?php foreach ($bookings as $b): ?>
                            <option value="<?= (int) $b['id'] ?>"><?= htmlspecialchars($b['booking_number'] ?? ('#' . (int) $b['id'])) ?><?= !empty($b['colony_name']) ? ' · ' . htmlspecialchars($b['colony_name']) : '' ?><?= !empty($b['plot_number']) ? ' · Plot ' . htmlspecialchars($b['plot_number']) : '' ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label" for="la_amount">Loan amount needed (₹) *</label>
                    <input id="la_amount" type="number" name="loan_amount" class="form-control" min="1" max="100000000" step="0.01" placeholder="e.g. 2500000" required>
                </div>
                <div class="col-md-2">
                    <label class="form-label" for="la_tenure">Tenure (years) *</label>
                    <input id="la_tenure" type="number" name="tenure_years" class="form-control" min="1" max="30" step="1" placeholder="20" required>
                </div>
                <div class="col-md-2">
                    <label class="form-label" for="la_income">Monthly income (₹, optional)</label>
                    <input id="la_income" type="number" name="monthly_income" class="form-control" min="0" step="0.01" placeholder="e.g. 85000">
                </div>
                <div class="col-md-2">
                    <label class="form-label" for="la_bank">Bank preference (optional)</label>
                    <input id="la_bank" type="text" name="bank_preference" class="form-control" maxlength="100" placeholder="e.g. SBI / HDFC">
                </div>
                <div class="col-12">
                    <label class="form-label" for="la_notes">Notes for the desk (optional)</label>
                    <textarea id="la_notes" name="notes" class="form-control" rows="2" maxlength="2000" placeholder="Employment type, existing loans, preferred timeline…"></textarea>
                </div>
                <div class="col-12"><button type="submit" class="btn btn-primary"><i class="fas fa-file-contract me-1"></i>Submit application for tracking</button></div>
            </div>
        </form>
    </div></div>

    <h6 class="mt-4 mb-2">My applications</h6>
    <div class="card border-0 shadow-sm"><div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead><tr><th scope="col">Submitted</th><th scope="col">Amount</th><th scope="col">Tenure</th><th scope="col">Bank preference</th><th scope="col">Status</th></tr></thead>
            <tbody>
            <?php if (empty($myApplications)): ?>
                <tr><td colspan="5" class="text-center text-muted py-3">No loan applications submitted yet.</td></tr>
            <?php endif; ?>
            <?php foreach ($myApplications as $r): ?>
                <tr>
                    <td><?= htmlspecialchars((string) ($r['created_at'] ?? '')) ?></td>
                    <td>₹<?= number_format((float) ($r['loan_amount'] ?? 0), 2) ?></td>
                    <td><?= (int) ($r['tenure_years'] ?? 0) ?> yrs</td>
                    <td><?= htmlspecialchars((string) ($r['bank_preference'] ?? '—')) ?></td>
                    <td><span class="badge bg-<?= $statusBadge[$r['status'] ?? ''] ?? 'secondary' ?>"><?= htmlspecialchars(($r['status'] ?? '') === 'approved' ? 'Docs forwarded (desk)' : ucwords(str_replace('_', ' ', (string) ($r['status'] ?? '')))) ?></span></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div></div>
</div>
