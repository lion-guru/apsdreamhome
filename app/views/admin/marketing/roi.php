<?php
$bySource = $bySource ?? [];
$monthlySpend = $monthlySpend ?? [];
$roiRows = $roiRows ?? [];
$csrf = htmlspecialchars($_SESSION['csrf_token'] ?? ($csrf_token ?? ''), ENT_QUOTES, 'UTF-8');
$base = defined('BASE_URL') ? rtrim(BASE_URL, '/') : '';
$totalSpend = (float) ($total_spend ?? 0);
$entryCount = (int) ($entry_count ?? 0);
?>
<div class="container-fluid py-4">
    <div class="mb-4">
        <h4 class="mb-1"><i class="fas fa-chart-line me-2 text-primary"></i>Marketing Spend &amp; ROI</h4>
        <p class="text-muted mb-0">Total recorded spend: <strong>&#8377;<?= number_format($totalSpend, 2) ?></strong> &middot; entries: <?= $entryCount ?></p>
    </div>

    <?php if (!empty($_SESSION['success'])): ?>
        <div class="alert alert-success alert-dismissible fade show"><?= htmlspecialchars((string) $_SESSION['success'], ENT_QUOTES, 'UTF-8') ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
        <?php unset($_SESSION['success']); ?>
    <?php endif; ?>
    <?php if (!empty($_SESSION['error'])): ?>
        <div class="alert alert-danger alert-dismissible fade show"><?= htmlspecialchars((string) $_SESSION['error'], ENT_QUOTES, 'UTF-8') ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
        <?php unset($_SESSION['error']); ?>
    <?php endif; ?>

    <div class="alert alert-info">
        <strong>How ROI is matched:</strong> a lead counts for a spend source when <code>leads.source</code> exactly equals the
        entry's <code>source_name</code> (string match &mdash; spelling and spacing must match the lead source value).
        Converted leads are those with status <strong>closed_won</strong> or <strong>converted</strong>. Deleted leads are excluded.
        CPL is blank when a source has 0 leads.
    </div>

    <div class="card border-0 shadow-sm mb-4"><div class="card-body">
        <h6 class="mb-3">Record marketing spend</h6>
        <form method="POST" action="<?= $base ?>/admin/marketing/roi/store">
            <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
            <div class="row g-2">
                <div class="col-md-3"><label class="form-label" for="source_name">Source name</label><input id="source_name" type="text" name="source_name" class="form-control" maxlength="120" required placeholder="e.g. facebook"></div>
                <div class="col-md-3"><label class="form-label" for="campaign_name">Campaign name</label><input id="campaign_name" type="text" name="campaign_name" class="form-control" maxlength="255"></div>
                <div class="col-md-2"><label class="form-label" for="spend_month">Spend month</label><input id="spend_month" type="month" name="spend_month" class="form-control" required></div>
                <div class="col-md-2"><label class="form-label" for="spend_amount">Spend amount (&#8377;)</label><input id="spend_amount" type="number" name="spend_amount" class="form-control" min="0.01" step="0.01" required></div>
                <div class="col-md-2"><label class="form-label" for="notes">Notes</label><input id="notes" type="text" name="notes" class="form-control" maxlength="500"></div>
                <div class="col-12"><button class="btn btn-primary btn-sm" type="submit">Record spend</button></div>
            </div>
        </form>
    </div></div>

    <div class="card border-0 shadow-sm mb-4"><div class="card-body">
        <h6 class="mb-3">Per-source ROI</h6>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead><tr><th scope="col">Source</th><th scope="col">Spend (&#8377;)</th><th scope="col">Leads</th><th scope="col">CPL (&#8377;)</th><th scope="col">Converted</th><th scope="col">Conversion %</th></tr></thead>
                <tbody>
                <?php if (empty($roiRows)): ?>
                    <tr><td colspan="6" class="text-center text-muted py-4">No marketing spend entries recorded yet.</td></tr>
                <?php endif; ?>
                <?php foreach ($roiRows as $r): ?>
                    <tr>
                        <td class="fw-semibold"><?= htmlspecialchars((string) ($r['source_name'] ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
                        <td>&#8377;<?= number_format((float) ($r['spend_sum'] ?? 0), 2) ?></td>
                        <td><?= (int) ($r['leads_count'] ?? 0) ?></td>
                        <td><?= ($r['cpl'] ?? null) !== null ? '&#8377;' . number_format((float) $r['cpl'], 2) : '' ?></td>
                        <td><?= (int) ($r['converted_count'] ?? 0) ?></td>
                        <td><?= ($r['conversion_pct'] ?? null) !== null ? number_format((float) $r['conversion_pct'], 1) . '%' : '' ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div></div>

    <div class="row g-3">
        <div class="col-lg-6">
            <div class="card border-0 shadow-sm h-100"><div class="card-body">
                <h6 class="mb-3">Spend by source</h6>
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead><tr><th scope="col">Source</th><th scope="col">Entries</th><th scope="col">Spend (&#8377;)</th></tr></thead>
                        <tbody>
                        <?php if (empty($bySource)): ?>
                            <tr><td colspan="3" class="text-center text-muted py-4">No marketing spend entries recorded yet.</td></tr>
                        <?php endif; ?>
                        <?php foreach ($bySource as $r): ?>
                            <tr>
                                <td class="fw-semibold"><?= htmlspecialchars((string) ($r['source_name'] ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
                                <td><?= (int) ($r['entries_count'] ?? 0) ?></td>
                                <td>&#8377;<?= number_format((float) ($r['spend_sum'] ?? 0), 2) ?></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div></div>
        </div>
        <div class="col-lg-6">
            <div class="card border-0 shadow-sm h-100"><div class="card-body">
                <h6 class="mb-3">Monthly spend trend</h6>
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead><tr><th scope="col">Month</th><th scope="col">Entries</th><th scope="col">Spend (&#8377;)</th></tr></thead>
                        <tbody>
                        <?php if (empty($monthlySpend)): ?>
                            <tr><td colspan="3" class="text-center text-muted py-4">No marketing spend entries recorded yet.</td></tr>
                        <?php endif; ?>
                        <?php foreach ($monthlySpend as $r): ?>
                            <tr>
                                <td class="fw-semibold"><?= htmlspecialchars((string) ($r['spend_month'] ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
                                <td><?= (int) ($r['entries_count'] ?? 0) ?></td>
                                <td>&#8377;<?= number_format((float) ($r['spend_sum'] ?? 0), 2) ?></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div></div>
        </div>
    </div>
</div>
