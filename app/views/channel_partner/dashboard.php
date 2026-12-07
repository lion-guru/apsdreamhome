<?php
$partner = $partner ?? [];
$recentLeads = $recent_leads ?? [];
$csrf = htmlspecialchars((string) ($_SESSION['csrf_token'] ?? ''), ENT_QUOTES, 'UTF-8');
$esc = static fn ($value): string => htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
?>
<h3 class="fw-bold mb-1">Welcome, <?= $esc($partner['name'] ?? 'Partner') ?></h3>
<p class="text-muted">Your referral code: <code class="fs-6"><?= $esc($partner['referral_code'] ?? '') ?></code>
<span class="small">Share your referral link:</span> <code><?= $esc($referral_link ?? '') ?></code></p>

<div class="row g-3 mb-4">
    <div class="col-md-3"><div class="card h-100"><div class="card-body"><div class="text-muted small">Leads submitted</div><div class="h4"><?= (int) ($total_leads ?? 0) ?></div></div></div></div>
    <div class="col-md-3"><div class="card h-100"><div class="card-body"><div class="text-muted small">Converted</div><div class="h4"><?= (int) ($converted_leads ?? 0) ?></div></div></div></div>
    <div class="col-md-3"><div class="card h-100"><div class="card-body"><div class="text-muted small">Commission earned (₹)</div><div class="h4"><?= number_format((float) ($total_commission ?? 0), 2) ?></div></div></div></div>
    <div class="col-md-3"><div class="card h-100"><div class="card-body"><div class="text-muted small">Commission rate</div><div class="h4"><?= number_format((float) ($partner['commission_rate'] ?? 1), 2) ?>%</div></div></div></div>
</div>

<div class="row g-3">
    <div class="col-md-5">
        <div class="card"><div class="card-body">
            <h6 class="mb-3">Submit a new lead</h6>
            <form method="POST" action="<?= BASE_URL ?>/channel-partner/submit-lead">
                <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
                <div class="mb-2"><label class="form-label small mb-0" for="lead_name">Lead name *</label><input id="lead_name" type="text" name="lead_name" class="form-control form-control-sm" maxlength="255" required></div>
                <div class="mb-2"><label class="form-label small mb-0" for="lead_phone">Lead phone *</label><input id="lead_phone" type="text" name="lead_phone" class="form-control form-control-sm" maxlength="50" required></div>
                <div class="mb-2"><label class="form-label small mb-0" for="lead_email">Lead email</label><input id="lead_email" type="email" name="lead_email" class="form-control form-control-sm" maxlength="255"></div>
                <div class="mb-2"><label class="form-label small mb-0" for="lead_interest">Interest</label><input id="lead_interest" type="text" name="lead_interest" class="form-control form-control-sm" maxlength="255" placeholder="e.g. 30x50 plot in Budh Vihar"></div>
                <div class="mb-3"><label class="form-label small mb-0" for="lead_budget">Budget (₹)</label><input id="lead_budget" type="number" name="lead_budget" class="form-control form-control-sm" min="0" step="0.01"></div>
                <button type="submit" class="btn btn-primary btn-sm w-100"><i class="fas fa-paper-plane me-1"></i>Submit lead</button>
            </form>
        </div></div>
    </div>
    <div class="col-md-7">
        <div class="card"><div class="card-body">
            <h6 class="mb-3">Recent leads <a class="small float-end" href="<?= BASE_URL ?>/channel-partner/leads">View all</a></h6>
            <?php if (empty($recentLeads)): ?>
                <p class="text-muted mb-0">No leads submitted yet.</p>
            <?php else: ?>
            <div class="table-responsive"><table class="table table-sm align-middle mb-0">
                <thead><tr><th scope="col">Lead</th><th scope="col">Phone</th><th scope="col">Interest</th><th scope="col">Status</th><th scope="col">Date</th></tr></thead>
                <tbody>
                <?php foreach ($recentLeads as $lead): ?>
                    <tr>
                        <td><?= $esc($lead['referred_name'] ?? $lead['referred_email'] ?? 'Lead') ?></td>
                        <td><?= $esc($lead['referred_phone'] ?? '—') ?></td>
                        <td><?= $esc($lead['lead_interest'] ?? '—') ?></td>
                        <td><span class="badge bg-secondary"><?= $esc(ucfirst((string) ($lead['status'] ?? 'pending'))) ?></span></td>
                        <td><?= $esc($lead['created_at'] ?? '') ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table></div>
            <?php endif; ?>
        </div></div>
    </div>
</div>
