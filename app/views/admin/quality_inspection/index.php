<?php
$projects = $projects ?? [];
$progress = $progress ?? [];
$base = defined('BASE_URL') ? rtrim(BASE_URL, '/') : '';
$csrf = htmlspecialchars((string) ($_SESSION['csrf_token'] ?? ''), ENT_QUOTES, 'UTF-8');
$flashSuccess = $this->getFlash('success');
$flashError = $this->getFlash('error');
$scoreCls = static function ($s): string {
    if ($s === null || $s === '') return 'secondary';
    $n = (int) $s;
    return $n >= 8 ? 'success' : ($n >= 5 ? 'warning text-dark' : 'danger');
};
?>
<div class="container-fluid py-4">
    <h4 class="mb-1"><i class="fas fa-clipboard-check me-2 text-primary"></i>Construction Quality Inspection</h4>
    <p class="text-muted">Project progress and recorded stage quality scores. Record an inspection score (0–10) against any stage row below.</p>

    <?php if ($flashSuccess): ?>
        <div class="alert alert-success alert-dismissible fade show"><?= htmlspecialchars($flashSuccess) ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
    <?php endif; ?>
    <?php if ($flashError): ?>
        <div class="alert alert-danger alert-dismissible fade show"><?= htmlspecialchars($flashError) ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
    <?php endif; ?>

    <div class="card border-0 shadow-sm mb-4"><div class="table-responsive">
        <table class="table table-hover align-middle mb-0 aps-mcards">
            <thead><tr><th scope="col">Project</th><th scope="col">Developer</th><th scope="col">Status</th><th scope="col">Progress</th><th scope="col">Possession</th></tr></thead>
            <tbody>
            <?php if (empty($projects)): ?>
                <tr><td colspan="5" class="text-center text-muted py-4">No projects recorded yet.</td></tr>
            <?php endif; ?>
            <?php foreach ($projects as $p): ?>
                <tr>
                    <td class="fw-semibold" data-label="Project"><?= htmlspecialchars($p['name'] ?? '') ?></td>
                    <td data-label="Developer"><?= htmlspecialchars($p['developer_name'] ?? '-') ?></td>
                    <td data-label="Status"><span class="badge bg-secondary"><?= htmlspecialchars(str_replace('_', ' ', (string)($p['status'] ?? '-'))) ?></span></td>
                    <td style="min-width:150px" data-label="Progress"><div class="progress" style="height:8px"><div class="progress-bar bg-primary" style="width:<?= (int)($p['progress_pct'] ?? 0) ?>%"></div></div><small class="text-muted"><?= htmlspecialchars(number_format((float)($p['progress_pct'] ?? 0), 0)) ?>%</small></td>
                    <td data-label="Possession"><small><?= htmlspecialchars($p['possession_date'] ?? '—') ?></small></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div></div>

    <div class="card border-0 shadow-sm"><div class="card-header fw-bold">Stage quality records</div><div class="table-responsive">
        <table class="table table-hover align-middle mb-0 aps-mcards">
            <thead><tr><th scope="col">Colony</th><th scope="col">Stage</th><th scope="col">Progress</th><th scope="col">Quality score</th><th scope="col">Last inspection</th><th scope="col">Next milestone</th><th scope="col">Status</th><th scope="col">Record inspection</th></tr></thead>
            <tbody>
            <?php if (empty($progress)): ?>
                <tr><td colspan="8" class="text-center text-muted py-4">No stage records yet — quality scores will appear here as site teams record progress.</td></tr>
            <?php endif; ?>
            <?php foreach ($progress as $r): ?>
                <tr>
                    <td data-label="Colony"><?= htmlspecialchars($r['colony_name'] ?? '-') ?></td>
                    <td data-label="Stage"><?= htmlspecialchars(ucwords(str_replace('_', ' ', (string)($r['stage'] ?? '-')))) ?></td>
                    <td data-label="Progress"><?= htmlspecialchars(number_format((float)($r['progress_pct'] ?? 0), 0)) ?>%</td>
                    <td data-label="Quality score"><?php if (($r['quality_score'] ?? null) !== null && $r['quality_score'] !== ''): ?><span class="badge bg-<?= $scoreCls($r['quality_score']) ?>"><?= (int)$r['quality_score'] ?>/10</span><?php else: ?><span class="text-muted">not scored</span><?php endif; ?></td>
                    <td data-label="Last inspection"><small><?= htmlspecialchars($r['last_inspection_date'] ?? '—') ?></small></td>
                    <td data-label="Next milestone"><small><?= htmlspecialchars($r['next_milestone'] ?? '—') ?></small></td>
                    <td data-label="Status"><span class="badge bg-secondary"><?= htmlspecialchars(str_replace('_', ' ', (string)($r['status'] ?? '-'))) ?></span></td>
                    <td data-label="Record inspection">
                        <form method="POST" action="<?= $base ?>/admin/quality-inspection/<?= (int)($r['id'] ?? 0) ?>/record" class="d-flex gap-1">
                            <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
                            <input aria-label="Quality score" type="number" name="quality_score" class="form-control form-control-sm" style="width:80px" min="0" max="10" step="1" value="<?= htmlspecialchars((string)($r['quality_score'] ?? '')) ?>" required>
                            <button class="btn btn-sm btn-primary" type="submit">Record</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div></div>
</div>
