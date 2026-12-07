<?php
$rows = $rows ?? [];
$segCls = ['Green' => 'success', 'Yellow' => 'warning text-dark', 'Red' => 'danger'];
?>
<div class="container-fluid py-4">
    <h4 class="mb-1"><i class="fas fa-building me-2 text-primary"></i>Builder Health</h4>
    <p class="text-muted">Per-developer delivery record from projects: completion share ×70 + average progress ×30 − 10 per delayed project (possession date passed, not completed). Heuristic for review, not a credit rating.</p>

    <div class="card border-0 shadow-sm"><div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead><tr><th scope="col">Developer</th><th scope="col">Health</th><th scope="col">Projects</th><th scope="col">Completed</th><th scope="col">In progress</th><th scope="col">Delayed</th><th scope="col">Cancelled</th><th scope="col">Avg progress</th><th scope="col">Nearest possession</th></tr></thead>
            <tbody>
            <?php if (empty($rows)): ?>
                <tr><td colspan="9" class="text-center text-muted py-4">No projects recorded yet.</td></tr>
            <?php endif; ?>
            <?php foreach ($rows as $r): ?>
                <tr>
                    <td class="fw-semibold"><?= htmlspecialchars($r['developer_name'] ?? 'Unspecified') ?></td>
                    <td><span class="badge bg-<?= $segCls[$r['segment'] ?? 'Yellow'] ?? 'secondary' ?>"><?= (int)($r['health_score'] ?? 0) ?> · <?= htmlspecialchars($r['segment'] ?? 'Yellow') ?></span></td>
                    <td><?= (int)($r['total'] ?? 0) ?></td>
                    <td><?= (int)($r['completed'] ?? 0) ?> (<?= htmlspecialchars((string)($r['completion_rate'] ?? 0)) ?>%)</td>
                    <td><?= (int)($r['in_progress'] ?? 0) ?></td>
                    <td><?= !empty($r['delayed_count']) ? '<span class="badge bg-danger">' . (int)$r['delayed_count'] . '</span>' : '0' ?></td>
                    <td><?= (int)($r['cancelled'] ?? 0) ?></td>
                    <td><?= htmlspecialchars(number_format((float)($r['avg_progress'] ?? 0), 0)) ?>%</td>
                    <td><small><?= htmlspecialchars($r['nearest_possession'] ?? '—') ?></small></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div></div>
</div>
