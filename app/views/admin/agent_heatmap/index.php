<?php
$matrix = $matrix ?? [];
$agents = $agents ?? [];
$esc = static fn ($v): string => htmlspecialchars((string) ($v ?? ''), ENT_QUOTES, 'UTF-8');
$num = static fn ($v): string => number_format((float) ($v ?? 0));
$rate = static function (array $r): float {
    $t = max(1, (int) ($r['total'] ?? 0));
    return ((int) ($r['converted'] ?? 0) / $t) * 100;
};
$rateBadge = static function (array $r): string {
    $pct = ((int) ($r['converted'] ?? 0) / max(1, (int) ($r['total'] ?? 0))) * 100;
    if ($pct >= 25) {
        return 'success';
    }
    return $pct >= 10 ? 'warning' : 'secondary';
};
?>
<div class="container-fluid py-4">
    <div class="mb-4">
        <h4 class="mb-1"><i class="fas fa-map-marked-alt me-2 text-primary"></i>Agent Performance Heatmap</h4>
        <p class="text-muted mb-0">Read-only: leads grouped by assigned agent × colony with conversion counts. "Best colony" suggestions come from recorded conversions only and are shown with sample sizes — small samples are weak hints, not territory decisions.</p>
    </div>

    <?php if (empty($agents)): ?>
        <div class="alert alert-info">No assigned leads recorded yet — the heatmap fills in as leads get assigned and move.</div>
    <?php else: ?>
    <h6 class="mt-2 mb-2">Agents overview</h6>
    <div class="card border-0 shadow-sm mb-4"><div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead><tr><th scope="col">Agent</th><th scope="col">Role</th><th scope="col" class="text-end">Leads</th><th scope="col" class="text-end">Converted</th><th scope="col" class="text-end">Rate</th><th scope="col">Best colony (recorded)</th></tr></thead>
            <tbody>
            <?php foreach ($agents as $a): ?>
                <tr>
                    <td><?= $esc($a['agent_name'] ?? ('User #' . (int) $a['assigned_to'])) ?></td>
                    <td><?= $esc($a['agent_role'] ?? '') ?></td>
                    <td class="text-end"><?= $num($a['total']) ?></td>
                    <td class="text-end"><?= $num($a['converted']) ?></td>
                    <td class="text-end"><span class="badge bg-<?= $rateBadge($a) ?>"><?= number_format($rate($a), 1) ?>%</span></td>
                    <td class="small">
                        <?php if (!empty($a['best_colony'])): ?>
                            <?= $esc($a['best_colony']) ?> — <?= $num($a['best_converted']) ?>/<?= $num($a['best_total']) ?> converted
                            <?php if ((int) $a['best_converted'] < 3): ?><span class="text-muted">(small sample)</span><?php endif; ?>
                        <?php else: ?>
                            <span class="text-muted">no conversions recorded yet</span>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div></div>

    <h6 class="mt-4 mb-2">Agent × colony detail</h6>
    <div class="card border-0 shadow-sm"><div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead><tr><th scope="col">Agent</th><th scope="col">Colony</th><th scope="col" class="text-end">Leads</th><th scope="col" class="text-end">Converted</th><th scope="col" class="text-end">Rate</th></tr></thead>
            <tbody>
            <?php foreach ($matrix as $m): ?>
                <tr>
                    <td><?= $esc($m['agent_name'] ?? ('User #' . (int) $m['assigned_to'])) ?></td>
                    <td><?= $esc($m['colony_name'] ?? '— (no colony tagged)') ?></td>
                    <td class="text-end"><?= $num($m['total']) ?></td>
                    <td class="text-end"><?= $num($m['converted']) ?></td>
                    <td class="text-end"><span class="badge bg-<?= $rateBadge($m) ?>"><?= number_format($rate($m), 1) ?>%</span></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div></div>
    <?php endif; ?>
</div>
