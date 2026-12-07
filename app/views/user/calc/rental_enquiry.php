<?php
$myEnquiries = $my_enquiries ?? [];
$csrf = htmlspecialchars((string) ($_SESSION['csrf_token'] ?? ''), ENT_QUOTES, 'UTF-8');
$flashSuccess = $this->getFlash('success');
$flashError = $this->getFlash('error');
$statusBadge = [
    'pending' => 'warning', 'under_review' => 'primary', 'matched' => 'success',
    'closed' => 'dark', 'cancelled' => 'secondary',
];
$typeLabels = [
    'plot' => 'Plot / Land', 'house' => 'House', 'flat' => 'Flat / Apartment',
    'commercial' => 'Commercial', 'other' => 'Other',
];
?>
<div class="container-fluid px-4 py-4">
    <h4 class="mb-1">Rental Enquiry</h4>
    <p class="text-muted">Tell the desk what you are looking to rent. This records your requirement for follow-up — it does not list properties, create a lease, or guarantee a match. Any tenancy would be documented separately.</p>

    <?php if ($flashSuccess): ?>
        <div class="alert alert-success alert-dismissible fade show"><?= htmlspecialchars((string) $flashSuccess, ENT_QUOTES, 'UTF-8') ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
    <?php endif; ?>
    <?php if ($flashError): ?>
        <div class="alert alert-danger alert-dismissible fade show"><?= htmlspecialchars((string) $flashError, ENT_QUOTES, 'UTF-8') ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
    <?php endif; ?>

    <div class="card border-0 shadow-sm mb-4"><div class="card-body">
        <form method="POST" action="<?= BASE_URL ?>/user/rental-enquiry/submit">
            <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
            <div class="row g-2">
                <div class="col-md-3">
                    <label class="form-label" for="re_city">Preferred city / area *</label>
                    <input id="re_city" type="text" name="city" class="form-control" maxlength="100" placeholder="e.g. Gorakhpur — Cantt area" required>
                </div>
                <div class="col-md-2">
                    <label class="form-label" for="re_type">Property type</label>
                    <select id="re_type" name="property_type" class="form-select" required>
                        <?php foreach ($typeLabels as $value => $label): ?>
                            <option value="<?= htmlspecialchars($value) ?>"><?= htmlspecialchars($label) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label" for="re_budget">Monthly budget (₹, optional)</label>
                    <input id="re_budget" type="number" name="budget_monthly" class="form-control" min="0" step="0.01" placeholder="e.g. 15000">
                </div>
                <div class="col-md-2">
                    <label class="form-label" for="re_from">Preferred move-in *</label>
                    <input id="re_from" type="date" name="preferred_from" class="form-control" min="<?= date('Y-m-d') ?>" required>
                </div>
                <div class="col-md-3">
                    <label class="form-label" for="re_notes">Notes (optional)</label>
                    <input id="re_notes" type="text" name="notes" class="form-control" maxlength="2000" placeholder="e.g. 2BHK, family, near station">
                </div>
                <div class="col-12"><button type="submit" class="btn btn-primary"><i class="fas fa-key me-1"></i>Submit enquiry</button></div>
            </div>
        </form>
    </div></div>

    <h6 class="mt-4 mb-2">My enquiries</h6>
    <div class="card border-0 shadow-sm"><div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead><tr><th scope="col">Submitted</th><th scope="col">City / Area</th><th scope="col">Type</th><th scope="col">Monthly budget</th><th scope="col">Move-in</th><th scope="col">Status</th></tr></thead>
            <tbody>
            <?php if (empty($myEnquiries)): ?>
                <tr><td colspan="6" class="text-center text-muted py-3">No rental enquiries yet.</td></tr>
            <?php endif; ?>
            <?php foreach ($myEnquiries as $r): ?>
                <tr>
                    <td><?= htmlspecialchars((string) ($r['created_at'] ?? '')) ?></td>
                    <td><?= htmlspecialchars((string) ($r['city'] ?? '')) ?></td>
                    <td><?= htmlspecialchars($typeLabels[$r['property_type'] ?? ''] ?? ($r['property_type'] ?? '')) ?></td>
                    <td><?= !empty($r['budget_monthly']) ? '₹' . number_format((float) $r['budget_monthly'], 2) : 'not stated' ?></td>
                    <td><?= htmlspecialchars((string) ($r['preferred_from'] ?? '')) ?></td>
                    <td><span class="badge bg-<?= $statusBadge[$r['status'] ?? ''] ?? 'secondary' ?>"><?= htmlspecialchars(ucwords(str_replace('_', ' ', (string) ($r['status'] ?? '')))) ?></span></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div></div>
</div>
