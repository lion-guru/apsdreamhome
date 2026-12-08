<?php
$funnel = $funnel ?? [];
$timing = $timing ?? [];
$stuck = $stuck ?? [];
$esc = static fn ($v): string => htmlspecialchars((string) ($v ?? ''), ENT_QUOTES, 'UTF-8');
$statusBadge = [
    'new' => 'info', 'contacted' => 'primary', 'in_progress' => 'primary',
    'qualified' => 'warning', 'interested' => 'warning', 'negotiation' => 'warning',
    'site_visit' => 'primary', 'follow_up' => 'secondary', 'pending' => 'secondary',
];

$total = (int) ($funnel['leads_total'] ?? 0);
$withVisit = (int) ($funnel['leads_with_visit'] ?? 0);
$converted = (int) ($funnel['leads_converted'] ?? 0);
$visitRate = $total > 0 ? round($withVisit * 100 / $total, 1) : 0.0;
$convRate = $total > 0 ? round($converted * 100 / $total, 1) : 0.0;

$avgVisit = $timing['avg_days_to_visit'] ?? null;
$visitSample = (int) ($timing['visit_sample'] ?? 0);
$avgConvert = $timing['avg_days_to_convert'] ?? null;
$convertSample = (int) ($timing['convert_sample'] ?? 0);
?>
<div class="container-fluid py-4">
    <div class="mb-4">
        <h4 class="mb-1"><i class="fas fa-filter me-2 text-primary"></i>My Lead-to-Cash Pipeline</h4>
        <p class="text-muted mb-0">Only leads assigned to you. Funnel counts, average days from lead creation to first site visit and to conversion, and your oldest open leads.</p>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-md-3 col-sm-6">
            <div class="card border-0 shadow-sm h-100"><div class="card-body">
                <div class="text-muted small">My leads (total)</div>
                <div class="fs-4 fw-semibold"><?= $total ?></div>
            </div></div>
        </div>
        <div class="col-md-3 col-sm-6">
            <div class="card border-0 shadow-sm h-100"><div class="card-body">
                <div class="text-muted small">With a site visit</div>
                <div class="fs-4 fw-semibold"><?= $withVisit ?></div>
                <div class="small text-muted"><?= number_format($visitRate, 1) ?>% of your leads</div>
            </div></div>
        </div>
        <div class="col-md-3 col-sm-6">
            <div class="card border-0 shadow-sm h-100"><div class="card-body">
                <div class="text-muted small">Converted</div>
                <div class="fs-4 fw-semibold"><?= $converted ?></div>
                <div class="small text-muted"><?= number_format($convRate, 1) ?>% of your leads</div>
            </div></div>
        </div>
        <div class="col-md-3 col-sm-6">
            <div class="card border-0 shadow-sm h-100"><div class="card-body">
                <div class="text-muted small">Avg. days: lead &rarr; first visit / &rarr; converted</div>
                <div class="fs-5 fw-semibold">
                    <?= ($visitSample > 0 && $avgVisit !== null) ? round((float) $avgVisit, 1) : '—' ?>
                    <span class="text-muted">/</span>
                    <?= ($convertSample > 0 && $avgConvert !== null) ? round((float) $avgConvert, 1) : '—' ?>
                </div>
                <div class="small text-muted">based on n=<?= $visitSample ?> visit(s), n=<?= $convertSample ?> conversion(s)</div>
            </div></div>
        </div>
    </div>

    <h5 class="mb-3"><i class="fas fa-hourglass-half me-2 text-warning"></i>Stuck leads (open &gt; 30 days)</h5>
    <?php if (empty($stuck)): ?>
        <div class="alert alert-success">No stuck leads — nothing assigned to you has sat open and unconverted for more than 30 days.</div>
    <?php else: ?>
    <div class="card border-0 shadow-sm"><div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead><tr>
                <th scope="col">Lead</th><th scope="col">Phone</th><th scope="col">Status</th><th scope="col">Age</th>
            </tr></thead>
            <tbody>
            <?php foreach ($stuck as $l): ?>
                <tr>
                    <td><a href="<?= BASE_URL ?>/agent/leads/<?= (int) $l['id'] ?>"><?= $esc($l['name'] ?? ('Lead #' . (int) $l['id'])) ?></a></td>
                    <td class="small"><?= $esc($l['phone'] ?? '') ?></td>
                    <td><span class="badge bg-<?= $statusBadge[strtolower((string) ($l['status'] ?? ''))] ?? 'secondary' ?>"><?= $esc(ucwords(str_replace('_', ' ', (string) ($l['status'] ?? '')))) ?></span></td>
                    <td class="small"><?= (int) ($l['age_days'] ?? 0) ?> days<br><span class="text-muted"><?= $esc($l['created_at'] ?? '') ?></span></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div></div>
    <p class="text-muted small mt-3 mb-0">Oldest first, up to 20. “Stuck” means not converted and not in a closed status; averages above use only leads with a recorded first visit / conversion timestamp, so small samples are indicative only.</p>
    <?php endif; ?>
</div>
