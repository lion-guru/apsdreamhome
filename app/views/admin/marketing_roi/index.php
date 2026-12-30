<?php
$monthly = $monthly ?? [];
$bySource = $by_source ?? [];
$recent = $recent ?? [];
$totalSpend = (float) ($total_spend ?? 0);
$base = defined('BASE_URL') ? rtrim(BASE_URL, '/') : '';
$csrf = htmlspecialchars((string) ($_SESSION['csrf_token'] ?? ''), ENT_QUOTES, 'UTF-8');
$esc = static fn ($value): string => htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
$flashSuccess = $this->getFlash('success');
$flashError = $this->getFlash('error');
?>
<div class="container-fluid py-4">
    <div class="mb-4">
        <h4 class="mb-1"><i class="fas fa-coins me-2 text-primary"></i>Marketing ROI</h4>
        <p class="text-muted mb-0">Spend register + monthly cost-per-lead. Cost-per-lead is a <strong>period correlation</strong> (that month's spend ÷ that month's leads created), not causal per-campaign attribution. Campaign open/click performance is on the <a href="<?= $base ?>/admin/campaign-optimizer">Campaign Optimizer</a>.</p>
    </div>

    <?php if ($flashSuccess): ?>
        <div class="alert alert-success alert-dismissible fade show"><?= $esc($flashSuccess) ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
    <?php endif; ?>
    <?php if ($flashError): ?>
        <div class="alert alert-danger alert-dismissible fade show"><?= $esc($flashError) ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
    <?php endif; ?>

    <div class="card border-0 shadow-sm mb-4"><div class="card-body">
        <h6 class="mb-3">Record spend</h6>
        <form method="POST" action="<?= $base ?>/admin/marketing-roi/store">
            <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
            <div class="row g-2 align-items-end">
                <div class="col-md-6 col-lg-3"><label class="form-label" for="roi_source">Source</label><input id="roi_source" type="text" name="source_name" class="form-control" maxlength="120" placeholder="e.g. Google Ads, Facebook, Outdoor" required></div>
                <div class="col-md-6 col-lg-3"><label class="form-label" for="roi_campaign">Campaign (optional)</label><input id="roi_campaign" type="text" name="campaign_name" class="form-control" maxlength="255"></div>
                <div class="col-md-4 col-lg-2"><label class="form-label" for="roi_month">Month</label><input id="roi_month" type="month" name="spend_month" class="form-control" value="<?= date('Y-m') ?>" required></div>
                <div class="col-md-4 col-lg-2"><label class="form-label" for="roi_amount">Amount (₹)</label><input id="roi_amount" type="number" name="spend_amount" class="form-control" min="0" step="0.01" required></div>
                <div class="col-md-4 col-lg-2"><button class="btn btn-primary w-100 text-nowrap" type="submit">Add</button></div>
                <div class="col-md-12"><label class="form-label" for="roi_notes">Notes (optional)</label><input id="roi_notes" type="text" name="notes" class="form-control" maxlength="500"></div>
            </div>
        </form>
    </div></div>

    <div class="card border-0 shadow-sm mb-4"><div class="card-header fw-bold">Monthly summary <span class="text-muted fw-normal">(total recorded spend: ₹<?= number_format($totalSpend, 2) ?>)</span></div>
        <div class="table-responsive"><table class="table table-hover align-middle mb-0">
            <thead><tr><th scope="col">Month</th><th scope="col" class="text-end">Spend (₹)</th><th scope="col" class="text-end">Leads created</th><th scope="col" class="text-end">Cost / lead (₹)</th></tr></thead>
            <tbody>
            <?php if (empty($monthly)): ?>
                <tr><td colspan="4" class="text-center text-muted py-4">No spend recorded yet — add the first entry above.</td></tr>
            <?php endif; ?>
            <?php foreach ($monthly as $m): ?>
                <tr>
                    <td class="fw-semibold"><?= $esc($m['spend_month'] ?? '') ?></td>
                    <td class="text-end"><?= number_format((float) ($m['spend'] ?? 0), 2) ?></td>
                    <td class="text-end"><?= (int) ($m['leads_created'] ?? 0) ?></td>
                    <td class="text-end"><?= ($m['cost_per_lead'] ?? null) !== null ? number_format((float) $m['cost_per_lead'], 2) : '<span class="text-muted">—</span>' ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table></div>
    </div>

    <div class="row g-3">
        <div class="col-lg-6"><div class="card border-0 shadow-sm h-100"><div class="card-header fw-bold">Spend by source</div>
            <div class="table-responsive"><table class="table table-hover align-middle mb-0">
                <thead><tr><th scope="col">Source</th><th scope="col" class="text-end">Entries</th><th scope="col" class="text-end">Spend (₹)</th></tr></thead>
                <tbody>
                <?php if (empty($bySource)): ?>
                    <tr><td colspan="3" class="text-center text-muted py-4">No spend by source yet.</td></tr>
                <?php endif; ?>
                <?php foreach ($bySource as $s): ?>
                    <tr>
                        <td class="fw-semibold"><?= $esc($s['source_name'] ?? '') ?></td>
                        <td class="text-end"><?= (int) ($s['entries'] ?? 0) ?></td>
                        <td class="text-end"><?= number_format((float) ($s['spend'] ?? 0), 2) ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table></div>
        </div></div>

        <div class="col-lg-6"><div class="card border-0 shadow-sm h-100"><div class="card-header fw-bold">Recent entries</div>
            <div class="table-responsive"><table class="table table-hover align-middle mb-0 aps-mcards">
                <thead><tr><th scope="col">Month</th><th scope="col">Source / Campaign</th><th scope="col" class="text-end">Amount (₹)</th></tr></thead>
                <tbody>
                <?php if (empty($recent)): ?>
                    <tr><td colspan="3" class="text-center text-muted py-4">No entries yet.</td></tr>
                <?php endif; ?>
                <?php foreach ($recent as $r): ?>
                    <tr>
                        <td data-label="Month"><?= $esc($r['spend_month'] ?? '') ?></td>
                        <td data-label="Source / Campaign"><?= $esc($r['source_name'] ?? '') ?><?= !empty($r['campaign_name']) ? '<br><small class="text-muted">' . $esc($r['campaign_name']) . '</small>' : '' ?></td>
                        <td data-label="Amount (₹)" class="text-end"><?= number_format((float) ($r['spend_amount'] ?? 0), 2) ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table></div>
        </div></div>
    </div>
</div>
