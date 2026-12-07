<?php
$projects = $projects ?? [];
$progress = $progress ?? [];
$scoreCls = static function ($s): string {
    if ($s === null || $s === '') return 'secondary';
    $n = (int) $s;
    return $n >= 8 ? 'success' : ($n >= 5 ? 'warning text-dark' : 'danger');
};
?>
<div class="container-fluid py-4">
    <h4 class="mb-1"><i class="fas fa-clipboard-check me-2 text-primary"></i>Construction Quality Inspection</h4>
    <p class="text-muted">Project progress and recorded stage quality scores. Inspections are captured on site; this panel reports what is recorded.</p>

    <div class="card border-0 shadow-sm mb-4"><div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead><tr><th scope="col">Project</th><th scope="col">Developer</th><th scope="col">Status</th><th scope="col">Progress</th><th scope="col">Possession</th></tr></thead>
            <tbody>
            <?php if (empty($projects)): ?>
                <tr><td colspan="5" class="text-center text-muted py-4">No projects recorded yet.</td></tr>
            <?php endif; ?>
            <?php foreach ($projects as $p): ?>
                <tr>
                    <td class="fw-semibold"><?= htmlspecialchars($p['name'] ?? '') ?></td>
                    <td><?= htmlspecialchars($p['developer_name'] ?? '-') ?></td>
                    <td><span class="badge bg-secondary"><?= htmlspecialchars(str_replace('_', ' ', (string)($p['status'] ?? '-'))) ?></span></td>
                    <td style="min-width:150px"><div class="progress" style="height:8px"><div class="progress-bar bg-primary" style="width:<?= (int)($p['progress_pct'] ?? 0) ?>%"></div></div><small class="text-muted"><?= htmlspecialchars(number_format((float)($p['progress_pct'] ?? 0), 0)) ?>%</small></td>
                    <td><small><?= htmlspecialchars($p['possession_date'] ?? '—') ?></small></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div></div>

    <div class="card border-0 shadow-sm"><div class="card-header fw-bold">Stage quality records</div><div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead><tr><th scope="col">Colony</th><th scope="col">Stage</th><th scope="col">Progress</th><th scope="col">Quality score</th><th scope="col">Last inspection</th><th scope="col">Next milestone</th><th scope="col">Status</th></tr></thead>
            <tbody>
            <?php if (empty($progress)): ?>
                <tr><td colspan="7" class="text-center text-muted py-4">No stage inspections recorded yet — quality scores will appear here as site teams record them.</td></tr>
            <?php endif; ?>
            <?php foreach ($progress as $r): ?>
                <tr>
                    <td><?= htmlspecialchars($r['colony_name'] ?? '-') ?></td>
                    <td><?= htmlspecialchars(ucwords(str_replace('_', ' ', (string)($r['stage'] ?? '-')))) ?></td>
                    <td><?= htmlspecialchars(number_format((float)($r['progress_pct'] ?? 0), 0)) ?>%</td>
                    <td><?php if (($r['quality_score'] ?? null) !== null && $r['quality_score'] !== ''): ?><span class="badge bg-<?= $scoreCls($r['quality_score']) ?>"><?= (int)$r['quality_score'] ?>/10</span><?php else: ?><span class="text-muted">not scored</span><?php endif; ?></td>
                    <td><small><?= htmlspecialchars($r['last_inspection_date'] ?? '—') ?></small></td>
                    <td><small><?= htmlspecialchars($r['next_milestone'] ?? '—') ?></small></td>
                    <td><span class="badge bg-secondary"><?= htmlspecialchars(str_replace('_', ' ', (string)($r['status'] ?? '-'))) ?></span></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div></div>
</div>
