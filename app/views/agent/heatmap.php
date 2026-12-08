<?php
$rows = $rows ?? [];
$esc = static fn ($v): string => htmlspecialchars((string) ($v ?? ''), ENT_QUOTES, 'UTF-8');
?>
<div class="container-fluid py-4">
    <div class="mb-4">
        <h4 class="mb-1"><i class="fas fa-fire me-2 text-primary"></i>My Colony Heatmap</h4>
        <p class="text-muted mb-0">Your own assigned leads grouped by colony, ordered by recorded conversions. A rate is only as strong as its sample size — see the note below the table.</p>
    </div>

    <?php if (empty($rows)): ?>
        <div class="alert alert-info">No leads are assigned to you yet, so there is no colony breakdown to show.</div>
    <?php else: ?>
    <div class="card border-0 shadow-sm"><div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead><tr>
                <th scope="col">Colony</th><th scope="col">Total leads</th><th scope="col">Converted</th><th scope="col">Rate</th>
            </tr></thead>
            <tbody>
            <?php foreach ($rows as $r): ?>
                <?php
                $total = (int) ($r['total'] ?? 0);
                $converted = (int) ($r['converted'] ?? 0);
                $rate = $total > 0 ? round($converted * 100 / $total, 1) : 0.0;
                $badge = $rate >= 25 ? 'success' : ($rate >= 10 ? 'warning' : ($converted > 0 ? 'info' : 'secondary'));
                $colony = trim((string) ($r['colony_name'] ?? ''));
                ?>
                <tr>
                    <td><?= $colony !== '' ? $esc($colony) : '<span class="text-muted small">No colony recorded</span>' ?></td>
                    <td><?= $total ?></td>
                    <td><?= $converted ?></td>
                    <td><span class="badge bg-<?= $badge ?>"><?= number_format($rate, 1) ?>%</span></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div></div>
    <p class="text-muted small mt-3 mb-0">
        <i class="fas fa-info-circle me-1"></i>
        Honest note: these rates count only leads assigned to you and conversions recorded in the system
        (<code>is_converted</code> / <code>converted_at</code>). Where a colony shows only a handful of leads,
        the rate is a small-sample hint, not a reliable signal — a single conversion can swing it.
        Colonies differ in price and stock, so do not treat a higher rate here as proof that a colony is
        universally easier to sell.
    </p>
    <?php endif; ?>
</div>
