<?php
$columns = $columns ?? ['pending' => [], 'in_progress' => [], 'completed' => [], 'other' => []];
$esc = static fn ($v): string => htmlspecialchars((string) ($v ?? ''), ENT_QUOTES, 'UTF-8');
$priorityBadge = static function ($p): string {
    $map = ['high' => 'danger', 'medium' => 'warning', 'low' => 'info'];
    $cls = $map[strtolower((string) ($p ?? ''))] ?? 'secondary';
    return '<span class="badge bg-' . $cls . '">' . htmlspecialchars((string) ($p ?? 'Medium')) . '</span>';
};
$colDefs = [
    'pending' => ['Pending', 'warning'],
    'in_progress' => ['In Progress', 'primary'],
    'completed' => ['Completed', 'success'],
    'other' => ['Other', 'secondary'],
];
?>
<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h4 class="mb-1 fw-bold"><i class="fas fa-columns me-2 text-primary"></i>Task Board</h4>
            <p class="text-muted mb-0 small">Your assigned tasks by stage — use the buttons on a card to move it.</p>
        </div>
        <a class="btn btn-outline-secondary btn-sm" href="<?= BASE_URL ?>/employee/tasks"><i class="fas fa-list me-1"></i>List view</a>
    </div>

    <div class="row g-3">
        <?php foreach ($colDefs as $key => $def): if ($key === 'other' && empty($columns['other'])) { continue; } ?>
        <div class="col-md-4">
            <div class="d-flex align-items-center gap-2 mb-2">
                <span class="badge bg-<?= $def[1] ?>"><?= $esc($def[0]) ?></span>
                <span class="small text-muted"><?= count($columns[$key] ?? []) ?> task(s)</span>
            </div>
            <?php if (empty($columns[$key])): ?>
                <div class="text-muted small border rounded p-3 bg-white">Nothing here.</div>
            <?php endif; ?>
            <?php foreach ($columns[$key] as $t): $overdue = !empty($t['due_date']) && $t['due_date'] < date('Y-m-d') && strtolower((string) ($t['status'] ?? '')) !== 'completed'; ?>
            <div class="card shadow-sm mb-2 <?= $overdue ? 'border-danger' : '' ?>"><div class="card-body p-3">
                <div class="d-flex justify-content-between align-items-start gap-2">
                    <strong class="small"><?= $esc($t['title'] ?? ('Task #' . (int) $t['id'])) ?></strong>
                    <?= $priorityBadge($t['priority'] ?? null) ?>
                </div>
                <?php if (!empty($t['description'])): ?><p class="small text-muted mb-1 mt-1"><?= $esc(mb_substr((string) $t['description'], 0, 160)) ?></p><?php endif; ?>
                <div class="small text-muted">
                    <?php if (!empty($t['due_date'])): ?>Due: <span class="<?= $overdue ? 'text-danger fw-semibold' : '' ?>"><?= $esc($t['due_date']) ?><?= $overdue ? ' (overdue)' : '' ?></span> · <?php endif; ?>
                    <?php if (!empty($t['assigned_by_name'])): ?>by <?= $esc($t['assigned_by_name']) ?><?php endif; ?>
                </div>
                <div class="d-flex gap-1 mt-2">
                    <?php if ($key === 'pending'): ?>
                        <button type="button" class="btn btn-outline-success btn-sm" onclick="updateTaskStatus(<?= (int) $t['id'] ?>, 'in_progress')" title="Start Task"><i class="fas fa-play me-1"></i>Start</button>
                    <?php endif; ?>
                    <?php if ($key !== 'completed'): ?>
                        <button type="button" class="btn btn-outline-primary btn-sm" onclick="updateTaskStatus(<?= (int) $t['id'] ?>, 'completed')" title="Mark Complete"><i class="fas fa-check me-1"></i>Complete</button>
                    <?php endif; ?>
                </div>
            </div></div>
            <?php endforeach; ?>
        </div>
        <?php endforeach; ?>
    </div>
</div>

<script nonce="<?= $GLOBALS['csp_nonce'] ?? '' ?>">
function updateTaskStatus(taskId, newStatus) {
    if (!confirm('Update task status to ' + newStatus + '?')) return;
    fetch('<?= BASE_URL ?>/employee/dashboard/update-task-status', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: 'task_id=' + taskId + '&status=' + encodeURIComponent(newStatus) + '&csrf_token=' + encodeURIComponent('<?= htmlspecialchars($_SESSION['csrf_token'] ?? '') ?>')
    }).then(r => r.json()).then(data => {
        if (data.success) {
            location.reload();
        } else {
            alert(data.message || 'Update failed');
        }
    });
}
</script>
