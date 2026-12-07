<?php
$bookings = $bookings ?? [];
$myRequests = $myRequests ?? [];
$csrf = htmlspecialchars((string) ($_SESSION['csrf_token'] ?? ''), ENT_QUOTES, 'UTF-8');
$flashSuccess = $this->getFlash('success');
$flashError = $this->getFlash('error');
$statusBadge = ['pending' => 'warning', 'confirmed' => 'primary', 'completed' => 'success', 'cancelled' => 'secondary'];
$scopeLabels = [
    'full_home' => 'Full home renovation',
    'interior' => 'Interior work',
    'exterior' => 'Exterior / facade',
    'kitchen' => 'Kitchen',
    'bathroom' => 'Bathroom',
    'other' => 'Other',
];
?>
<div class="container-fluid px-4 py-4">
    <h4 class="mb-1">Renovation Enquiry</h4>
    <p class="text-muted">Tell us what you want renovated in your booked property. Our desk assigns a vendor and confirms scope, estimate and timeline with you directly — nothing is charged or booked contractually through this form.</p>

    <?php if ($flashSuccess): ?>
        <div class="alert alert-success alert-dismissible fade show"><?= htmlspecialchars((string) $flashSuccess, ENT_QUOTES, 'UTF-8') ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
    <?php endif; ?>
    <?php if ($flashError): ?>
        <div class="alert alert-danger alert-dismissible fade show"><?= htmlspecialchars((string) $flashError, ENT_QUOTES, 'UTF-8') ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
    <?php endif; ?>

    <div class="card border-0 shadow-sm mb-4"><div class="card-body">
        <form method="POST" action="<?= BASE_URL ?>/user/renovation/submit">
            <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
            <div class="row g-2">
                <div class="col-md-4">
                    <label class="form-label" for="rn_booking">Related booking (optional)</label>
                    <select id="rn_booking" name="booking_id" class="form-select">
                        <option value="0">General enquiry</option>
                        <?php foreach ($bookings as $b): ?>
                            <option value="<?= (int) $b['id'] ?>"><?= htmlspecialchars($b['booking_number'] ?? ('#' . (int) $b['id'])) ?><?= !empty($b['colony_name']) ? ' · ' . htmlspecialchars($b['colony_name']) : '' ?><?= !empty($b['plot_number']) ? ' · Plot ' . htmlspecialchars($b['plot_number']) : '' ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label" for="rn_scope">Scope</label>
                    <select id="rn_scope" name="scope" class="form-select" required>
                        <?php foreach ($scopeLabels as $value => $label): ?>
                            <option value="<?= htmlspecialchars($value) ?>"><?= htmlspecialchars($label) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label" for="rn_start">Preferred start</label>
                    <input id="rn_start" type="date" name="preferred_start" class="form-control" min="<?= date('Y-m-d') ?>" required>
                </div>
                <div class="col-md-3">
                    <label class="form-label" for="rn_budget">Budget range (optional)</label>
                    <input id="rn_budget" type="text" name="budget_range" class="form-control" maxlength="50" placeholder="e.g. ₹3–5 lakh">
                </div>
                <div class="col-12">
                    <label class="form-label" for="rn_notes">What do you want done? (optional)</label>
                    <textarea id="rn_notes" name="notes" class="form-control" rows="2" maxlength="2000" placeholder="e.g. repainting, flooring and kitchen modular work in a 30×50 plot house"></textarea>
                </div>
                <div class="col-12"><button type="submit" class="btn btn-primary"><i class="fas fa-tools me-1"></i>Submit enquiry</button></div>
            </div>
        </form>
    </div></div>

    <h6 class="mt-4 mb-2">My enquiries</h6>
    <div class="card border-0 shadow-sm"><div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead><tr><th scope="col">Submitted</th><th scope="col">Scope</th><th scope="col">Preferred start</th><th scope="col">Budget</th><th scope="col">Status</th></tr></thead>
            <tbody>
            <?php if (empty($myRequests)): ?>
                <tr><td colspan="5" class="text-center text-muted py-3">No renovation enquiries yet.</td></tr>
            <?php endif; ?>
            <?php foreach ($myRequests as $r): ?>
                <tr>
                    <td><?= htmlspecialchars((string) ($r['created_at'] ?? '')) ?></td>
                    <td><?= htmlspecialchars($scopeLabels[$r['scope'] ?? ''] ?? ($r['scope'] ?? '')) ?></td>
                    <td><?= htmlspecialchars((string) ($r['preferred_start'] ?? '')) ?></td>
                    <td><?= htmlspecialchars((string) ($r['budget_range'] ?? '—')) ?></td>
                    <td><span class="badge bg-<?= $statusBadge[$r['status'] ?? ''] ?? 'secondary' ?>"><?= htmlspecialchars(ucfirst((string) ($r['status'] ?? ''))) ?></span></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div></div>
</div>
