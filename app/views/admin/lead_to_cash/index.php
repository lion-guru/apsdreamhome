<?php
$funnel = $funnel ?? [];
$timing = $timing ?? [];
$bySource = $by_source ?? [];
$stuck = $stuck ?? [];
$esc = static fn ($v): string => htmlspecialchars((string) ($v ?? ''), ENT_QUOTES, 'UTF-8');
$num = static fn ($v): string => number_format((float) ($v ?? 0));
$days = static function ($v): string {
    if ($v === null || $v === '') {
        return '— (no linked records yet)';
    }
    return number_format((float) $v, 1) . ' days';
};
?>
<div class="container-fluid py-4">
    <div class="mb-4">
        <h4 class="mb-1"><i class="fas fa-filter me-2 text-primary"></i>Lead-to-Cash Pipeline</h4>
        <p class="text-muted mb-0">Read-only timing view from directly linked timestamps (lead → first site visit → converted). Booking/possession stages have no direct lead FK in this schema, so they appear as separate funnel counts below — not as linked durations.</p>
    </div>

    <div class="row g-3 mb-4">
        <?php
        $cards = [
            ['Leads (total)', $funnel['leads_total'] ?? 0],
            ['With ≥1 site visit', $funnel['leads_with_visit'] ?? 0],
            ['Converted', $funnel['leads_converted'] ?? 0],
            ['Bookings (all)', $funnel['bookings_total'] ?? 0],
            ['Possessions completed', $funnel['possessions_done'] ?? 0],
            ['Stuck >30d (open)', count($stuck)],
        ];
        foreach ($cards as [$label, $value]): ?>
        <div class="col-md-2 col-sm-4">
            <div class="card border-0 shadow-sm h-100"><div class="card-body text-center">
                <div class="fs-4 fw-bold"><?= $num($value) ?></div>
                <div class="small text-muted"><?= $esc($label) ?></div>
            </div></div>
        </div>
        <?php endforeach; ?>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-md-6">
            <div class="card border-0 shadow-sm h-100"><div class="card-body">
                <h6>Average stage durations</h6>
                <table class="table table-sm mb-0">
                    <tbody>
                        <tr><td>Lead created → first site visit</td><td class="text-end"><?= $days($timing['avg_days_to_visit'] ?? null) ?> <span class="text-muted small">(n=<?= $num($timing['visit_sample'] ?? 0) ?>)</span></td></tr>
                        <tr><td>Lead created → converted</td><td class="text-end"><?= $days($timing['avg_days_to_convert'] ?? null) ?> <span class="text-muted small">(n=<?= $num($timing['convert_sample'] ?? 0) ?>)</span></td></tr>
                    </tbody>
                </table>
                <p class="small text-muted mt-2 mb-0">Averages cover only leads with the linked event recorded. Small samples swing easily — treat as directional, not SLA truth.</p>
            </div></div>
        </div>
        <div class="col-md-6">
            <div class="card border-0 shadow-sm h-100"><div class="card-body">
                <h6>By lead source</h6>
                <?php if (empty($bySource)): ?>
                    <p class="text-muted small mb-0">No leads recorded yet.</p>
                <?php else: ?>
                    <table class="table table-sm mb-0">
                        <thead><tr><th>Source</th><th class="text-end">Leads</th><th class="text-end">Visited</th><th class="text-end">Converted</th><th class="text-end">Conv. %</th></tr></thead>
                        <tbody>
                        <?php foreach ($bySource as $s): $total = max(1, (int) $s['total']); ?>
                            <tr>
                                <td><?= $esc($s['source_name']) ?></td>
                                <td class="text-end"><?= $num($s['total']) ?></td>
                                <td class="text-end"><?= $num($s['with_visit']) ?></td>
                                <td class="text-end"><?= $num($s['converted']) ?></td>
                                <td class="text-end"><?= number_format(((int) $s['converted'] / $total) * 100, 1) ?>%</td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php endif; ?>
            </div></div>
        </div>
    </div>

    <h6 class="mt-4 mb-2">Stuck leads (open, older than 30 days) — oldest first</h6>
    <div class="card border-0 shadow-sm"><div class="table-responsive">
        <table class="table table-hover align-middle mb-0 aps-mcards">
            <thead><tr><th scope="col">Lead</th><th scope="col">Phone</th><th scope="col">Source</th><th scope="col">Status</th><th scope="col">Created</th><th scope="col">Age</th></tr></thead>
            <tbody>
            <?php if (empty($stuck)): ?>
                <tr><td colspan="6" class="text-center text-muted py-3">No open leads older than 30 days.</td></tr>
            <?php endif; ?>
            <?php foreach ($stuck as $l): ?>
                <tr>
                    <td data-label="Lead"><a href="<?= BASE_URL ?>/admin/leads/<?= (int) $l['id'] ?>"><?= $esc($l['name'] ?? ('Lead #' . (int) $l['id'])) ?></a></td>
                    <td data-label="Phone"><?= $esc($l['phone'] ?? '') ?></td>
                    <td data-label="Source"><?= $esc($l['source'] ?? '—') ?></td>
                    <td data-label="Status"><?= $esc(ucwords(str_replace('_', ' ', (string) ($l['status'] ?? '')))) ?></td>
                    <td data-label="Created"><?= $esc($l['created_at'] ?? '') ?></td>
                    <td data-label="Age"><span class="badge bg-danger"><?= $num($l['age_days']) ?>d</span></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div></div>
</div>
