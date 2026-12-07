<?php
$logs = $logs ?? [];
$actions = $actions ?? [];
$filters = $filters ?? [];
$total = (int) ($total ?? 0);
$page = (int) ($page ?? 1);
$totalPages = (int) ($total_pages ?? 1);
$base = defined('BASE_URL') ? rtrim(BASE_URL, '/') : '';
$qstring = static function (array $overrides) use ($filters): string {
    return http_build_query(array_merge($filters, $overrides));
};
?>
<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
        <div>
            <h4 class="mb-1"><i class="fas fa-clipboard-list me-2 text-primary"></i>Audit Logs</h4>
            <p class="text-muted mb-0">Unified activity/audit trail (<?= $total ?> record(s))</p>
        </div>
        <a class="btn btn-outline-success btn-sm" href="<?= $base ?>/admin/audit-logs?<?= htmlspecialchars($qstring(['export' => 'csv', 'page' => 1])) ?>"><i class="fas fa-file-csv me-1"></i>Export CSV</a>
    </div>

    <form method="GET" action="<?= $base ?>/admin/audit-logs" class="card card-body mb-4">
        <div class="row g-2 align-items-end">
            <div class="col-md-3">
                <label class="form-label" for="f-action">Action</label>
                <select id="f-action" name="action" class="form-select">
                    <option value="">All actions</option>
                    <?php foreach ($actions as $a): ?>
                        <option value="<?= htmlspecialchars($a['action'] ?? '') ?>" <?= ($filters['action'] ?? '') === ($a['action'] ?? '') ? 'selected' : '' ?>><?= htmlspecialchars($a['action'] ?? '') ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label" for="f-user">User ID</label>
                <input id="f-user" type="number" name="user_id" class="form-control" value="<?= (int)($filters['user_id'] ?? 0) ?: '' ?>" min="0">
            </div>
            <div class="col-md-3">
                <label class="form-label" for="f-q">Search</label>
                <input id="f-q" type="text" name="q" class="form-control" value="<?= htmlspecialchars($filters['q'] ?? '') ?>" placeholder="Description / action text">
            </div>
            <div class="col-md-2">
                <label class="form-label" for="f-from">From</label>
                <input id="f-from" type="date" name="from" class="form-control" value="<?= htmlspecialchars($filters['from'] ?? '') ?>">
            </div>
            <div class="col-md-2">
                <label class="form-label" for="f-to">To</label>
                <input id="f-to" type="date" name="to" class="form-control" value="<?= htmlspecialchars($filters['to'] ?? '') ?>">
            </div>
            <div class="col-12 d-flex gap-2">
                <button class="btn btn-primary btn-sm" type="submit">Filter</button>
                <a class="btn btn-outline-secondary btn-sm" href="<?= $base ?>/admin/audit-logs">Reset</a>
            </div>
        </div>
    </form>

    <div class="card">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead><tr><th scope="col">When</th><th scope="col">User</th><th scope="col">Action</th><th scope="col">Entity</th><th scope="col">Description</th><th scope="col">IP</th></tr></thead>
                <tbody>
                <?php if (empty($logs)): ?>
                    <tr><td colspan="6" class="text-center text-muted py-4">No audit records match these filters.</td></tr>
                <?php endif; ?>
                <?php foreach ($logs as $l): ?>
                    <tr>
                        <td class="text-nowrap"><small><?= htmlspecialchars($l['created_at'] ?? '') ?></small></td>
                        <td>
                            <?php if (!empty($l['user_name'])): ?>
                                <?= htmlspecialchars($l['user_name']) ?> <small class="text-muted">#<?= (int)($l['user_id'] ?? 0) ?></small>
                            <?php else: ?>
                                <small class="text-muted">#<?= (int)($l['user_id'] ?? 0) ?> (<?= htmlspecialchars($l['user_type'] ?? 'system') ?>)</small>
                            <?php endif; ?>
                        </td>
                        <td><span class="badge bg-secondary"><?= htmlspecialchars($l['action'] ?? '') ?></span></td>
                        <td><small><?= htmlspecialchars(($l['entity_type'] ?? '') . ($l['entity_id'] ? ' #' . (int)$l['entity_id'] : '')) ?></small></td>
                        <td><small><?= htmlspecialchars(mb_substr((string)($l['description'] ?? ''), 0, 160)) ?></small></td>
                        <td><small class="text-muted"><?= htmlspecialchars($l['ip_address'] ?? '') ?></small></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php if ($totalPages > 1): ?>
        <div class="card-footer d-flex justify-content-between align-items-center">
            <small class="text-muted">Page <?= $page ?> of <?= $totalPages ?></small>
            <div class="d-flex gap-1">
                <?php if ($page > 1): ?><a class="btn btn-sm btn-outline-primary" href="<?= $base ?>/admin/audit-logs?<?= htmlspecialchars($qstring(['page' => $page - 1])) ?>">Previous</a><?php endif; ?>
                <?php if ($page < $totalPages): ?><a class="btn btn-sm btn-outline-primary" href="<?= $base ?>/admin/audit-logs?<?= htmlspecialchars($qstring(['page' => $page + 1])) ?>">Next</a><?php endif; ?>
            </div>
        </div>
        <?php endif; ?>
    </div>
</div>
