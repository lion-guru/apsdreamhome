<?php
$account = $account ?? [];
$firm = $firm ?? [];
$listings = $listings ?? [];
$counts = $counts ?? ['total' => 0, 'pending' => 0, 'approved' => 0, 'rejected' => 0];
$csrf = htmlspecialchars((string) ($_SESSION['csrf_token'] ?? ''), ENT_QUOTES, 'UTF-8');
$esc = static fn ($value): string => htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
$statusBadge = ['pending' => 'warning', 'approved' => 'success', 'rejected' => 'danger'];
?>
<div class="d-flex justify-content-between flex-wrap align-items-center mb-1">
    <h3 class="fw-bold mb-0">Welcome, <?= $esc($firm['name'] ?? $account['firm_name'] ?? 'Builder') ?></h3>
    <form method="POST" action="<?= BASE_URL ?>/builder-portal/logout">
        <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
        <button type="submit" class="btn btn-outline-secondary btn-sm"><i class="fas fa-sign-out-alt me-1"></i>Logout</button>
    </form>
</div>
<p class="text-muted"><?= $esc($firm['city'] ?? '') ?><?= !empty($firm['city']) && !empty($firm['phone']) ? ' · ' : '' ?><?= $esc($firm['phone'] ?? $account['phone'] ?? '') ?>
<?php if (!empty($firm['kyc_status'])): ?> · KYC: <span class="badge bg-secondary"><?= $esc(ucfirst((string) $firm['kyc_status'])) ?></span><?php endif; ?></p>

<div class="row g-3 mb-4">
    <div class="col-md-3"><div class="card h-100"><div class="card-body"><div class="text-muted small">Projects submitted</div><div class="h4"><?= (int) ($counts['total'] ?? 0) ?></div></div></div></div>
    <div class="col-md-3"><div class="card h-100"><div class="card-body"><div class="text-muted small">Pending review</div><div class="h4"><?= (int) ($counts['pending'] ?? 0) ?></div></div></div></div>
    <div class="col-md-3"><div class="card h-100"><div class="card-body"><div class="text-muted small">Approved</div><div class="h4"><?= (int) ($counts['approved'] ?? 0) ?></div></div></div></div>
    <div class="col-md-3"><div class="card h-100"><div class="card-body"><div class="text-muted small">Rejected</div><div class="h4"><?= (int) ($counts['rejected'] ?? 0) ?></div></div></div></div>
</div>

<div class="row g-3">
    <div class="col-md-5">
        <div class="card"><div class="card-body">
            <h6 class="mb-3">Submit a new project</h6>
            <form method="POST" action="<?= BASE_URL ?>/builder-portal/submit-listing">
                <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
                <div class="mb-2"><label class="form-label small mb-0" for="project_name">Project name *</label><input id="project_name" type="text" name="project_name" class="form-control form-control-sm" maxlength="200" required></div>
                <div class="mb-2"><label class="form-label small mb-0" for="project_city">City</label><input id="project_city" type="text" name="city" class="form-control form-control-sm" maxlength="100"></div>
                <div class="mb-2"><label class="form-label small mb-0" for="project_type">Project type</label>
                    <select id="project_type" name="project_type" class="form-select form-select-sm">
                        <option value="">—</option>
                        <option value="residential">Residential</option>
                        <option value="commercial">Commercial</option>
                        <option value="industrial">Industrial</option>
                        <option value="mixed">Mixed</option>
                    </select>
                </div>
                <div class="mb-2"><label class="form-label small mb-0" for="total_plots">Total plots</label><input id="total_plots" type="number" name="total_plots" class="form-control form-control-sm" min="0" step="1"></div>
                <div class="mb-2"><label class="form-label small mb-0" for="rera_number">RERA number (if any)</label><input id="rera_number" type="text" name="rera_number" class="form-control form-control-sm" maxlength="50"></div>
                <div class="mb-3"><label class="form-label small mb-0" for="description">Description</label><textarea id="description" name="description" class="form-control form-control-sm" rows="3" maxlength="10000"></textarea></div>
                <button type="submit" class="btn btn-primary btn-sm w-100"><i class="fas fa-paper-plane me-1"></i>Submit project for review</button>
            </form>
            <p class="text-muted small mt-2 mb-0">Submitted projects go to our admin desk for review. Approved projects appear in our project listings; plots, pricing and photos are completed with our team afterwards.</p>
        </div></div>
    </div>
    <div class="col-md-7">
        <div class="card"><div class="card-body">
            <h6 class="mb-3">My projects</h6>
            <?php if (empty($listings)): ?>
                <p class="text-muted mb-0">No projects submitted yet.</p>
            <?php else: ?>
            <div class="table-responsive"><table class="table table-sm align-middle mb-0">
                <thead><tr><th scope="col">Project</th><th scope="col">City</th><th scope="col">Type</th><th scope="col">Plots</th><th scope="col">Status</th><th scope="col">Submitted</th></tr></thead>
                <tbody>
                <?php foreach ($listings as $listing): ?>
                    <tr>
                        <td><?= $esc($listing['project_name'] ?? '') ?><?php if (!empty($listing['description'])): ?><div class="small text-muted"><?= $esc(mb_substr((string) $listing['description'], 0, 120)) ?></div><?php endif; ?></td>
                        <td><?= $esc($listing['city'] ?? '—') ?></td>
                        <td><?= $esc($listing['project_type'] ?? '—') ?></td>
                        <td><?= $listing['total_plots'] === null || $listing['total_plots'] === '' ? '—' : (int) $listing['total_plots'] ?></td>
                        <td><span class="badge bg-<?= $statusBadge[$listing['status'] ?? ''] ?? 'secondary' ?>"><?= $esc(ucfirst((string) ($listing['status'] ?? 'pending'))) ?></span>
                        <?php if (($listing['status'] ?? '') === 'rejected' && !empty($listing['admin_notes'])): ?><div class="small text-danger"><?= $esc($listing['admin_notes']) ?></div><?php endif; ?></td>
                        <td><?= $esc($listing['created_at'] ?? '') ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table></div>
            <?php endif; ?>
        </div></div>
    </div>
</div>
