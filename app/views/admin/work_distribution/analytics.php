<?php
/**
 * Work Distribution Analytics — real data from work_distribution_logs / tasks.
 * Empty tables render honest empty states; nothing is seeded or fabricated.
 */
$a = $analytics ?? [];
$days = (int)($a['days'] ?? 7);
$dept = (string)($a['department'] ?? '');
?>
<style nonce="<?= $GLOBALS['csp_nonce'] ?? '' ?>">
.wd-stat { border:1px solid #e2e8f0; border-radius:12px; background:#fff; }
.wd-stat .val { font-size:1.6rem; font-weight:700; }
.wd-empty { color:#64748b; font-style:italic; }
</style>

<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h4 class="mb-1 fw-bold"><i class="fas fa-chart-line me-2 text-primary"></i>Distribution Analytics</h4>
            <p class="text-muted mb-0 small">
                Assignment activity over the last <?= (int)$days ?> days<?= $dept !== '' ? ' — ' . htmlspecialchars($dept) : '' ?>
            </p>
        </div>
        <a href="<?= BASE_URL ?>/admin/work-distribution" class="btn btn-outline-secondary">
            <i class="fas fa-arrow-left me-1"></i> Distribution Dashboard
        </a>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-md-3"><div class="wd-stat p-3">
            <div class="text-muted small">Assignments</div>
            <div class="val"><?= number_format((int)($a['total_assignments'] ?? 0)) ?></div>
        </div></div>
        <div class="col-md-3"><div class="wd-stat p-3">
            <div class="text-muted small">Avg assignment score</div>
            <div class="val"><?= number_format((float)($a['avg_score'] ?? 0), 2) ?></div>
        </div></div>
        <div class="col-md-3"><div class="wd-stat p-3">
            <div class="text-muted small">Avg skill match</div>
            <div class="val"><?= number_format((float)($a['avg_skill_match'] ?? 0), 2) ?></div>
        </div></div>
        <div class="col-md-3"><div class="wd-stat p-3">
            <div class="text-muted small">Active tasks</div>
            <div class="val"><?= number_format((int)($a['active_tasks'] ?? 0)) ?></div>
        </div></div>
    </div>

    <div class="row g-3">
        <div class="col-lg-6">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-light fw-semibold">Assignments by type</div>
                <div class="card-body">
                    <?php if (empty($a['by_type'])): ?>
                        <p class="wd-empty mb-0">No assignments recorded in this window.</p>
                    <?php else: ?>
                        <table class="table table-sm mb-0">
                            <thead><tr><th>Type</th><th class="text-end">Count</th></tr></thead>
                            <tbody>
                            <?php foreach ($a['by_type'] as $row): ?>
                                <tr>
                                    <td><?= htmlspecialchars(ucfirst(str_replace('_', ' ', (string)($row['type'] ?? '')))) ?></td>
                                    <td class="text-end"><?= number_format((int)($row['cnt'] ?? 0)) ?></td>
                                </tr>
                            <?php endforeach; ?>
                            </tbody>
                        </table>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        <div class="col-lg-6">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-light fw-semibold">By department</div>
                <div class="card-body">
                    <?php if (empty($a['by_department'])): ?>
                        <p class="wd-empty mb-0">No department activity recorded in this window.</p>
                    <?php else: ?>
                        <table class="table table-sm mb-0">
                            <thead><tr><th>Department</th><th class="text-end">Assignments</th><th class="text-end">Avg score</th></tr></thead>
                            <tbody>
                            <?php foreach ($a['by_department'] as $row): ?>
                                <tr>
                                    <td><?= htmlspecialchars((string)($row['department'] ?? '—')) ?></td>
                                    <td class="text-end"><?= number_format((int)($row['cnt'] ?? 0)) ?></td>
                                    <td class="text-end"><?= number_format((float)($row['avg_score'] ?? 0), 2) ?></td>
                                </tr>
                            <?php endforeach; ?>
                            </tbody>
                        </table>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <div class="card border-0 shadow-sm mt-3">
        <div class="card-header bg-light fw-semibold">Recent assignments</div>
        <div class="card-body">
            <?php if (empty($a['recent'])): ?>
                <p class="wd-empty mb-0">No assignments recorded yet. Distribution activity will appear here.</p>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-sm mb-0">
                        <thead><tr><th>ID</th><th>Task</th><th>Department</th><th>Type</th><th class="text-end">Score</th><th>Date</th></tr></thead>
                        <tbody>
                        <?php foreach ($a['recent'] as $row): ?>
                            <tr>
                                <td><?= (int)($row['id'] ?? 0) ?></td>
                                <td><?= (int)($row['task_id'] ?? 0) ?></td>
                                <td><?= htmlspecialchars((string)($row['department'] ?? '—')) ?></td>
                                <td><?= htmlspecialchars((string)($row['assignment_type'] ?? '—')) ?></td>
                                <td class="text-end"><?= number_format((float)($row['assignment_score'] ?? 0), 2) ?></td>
                                <td><?= htmlspecialchars((string)($row['created_at'] ?? '')) ?></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>
