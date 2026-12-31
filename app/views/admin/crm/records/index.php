<?php
$page_title = $page_title ?? ($module['label'] ?? 'CRM Records');
$slug = $slug ?? '';
$rows = is_array($rows ?? null) ? $rows : [];
$columns = is_array($columns ?? null) ? $columns : [];
$filters = is_array($filters ?? null) ? $filters : [];
$active_filters = is_array($active_filters ?? null) ? $active_filters : [];
$search = (string)($search ?? '');
$pagination = is_array($pagination ?? null) ? $pagination : ['page' => 1, 'limit' => 25, 'total' => 0, 'total_pages' => 1];
$module = is_array($module ?? null) ? $module : [];
$label = (string)($module['label'] ?? $page_title);
$table = (string)($module['source']['table'] ?? '');
$pk = (string)($module['source']['pk'] ?? 'id');
$baseUrl = rtrim((string)(defined('BASE_URL') ? BASE_URL : ''), '/');
$listUrl = $baseUrl . '/admin/crm/records/' . rawurlencode((string)$slug);
?>
<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
        <div>
            <h1 class="h3 mb-1"><i class="fas fa-database me-2 text-primary"></i><?= htmlspecialchars($label) ?></h1>
            <p class="text-muted mb-0">Registry-backed CRM record view (read-only). Source: <code><?= htmlspecialchars($table) ?></code></p>
        </div>
        <div class="d-flex gap-2">
            <a href="<?= $baseUrl ?>/admin/crm" class="btn btn-outline-secondary"><i class="fas fa-arrow-left me-1"></i>CRM</a>
        </div>
    </div>

    <?php if (!empty($search) || !empty($active_filters)): ?>
        <div class="alert alert-light border mb-3 py-2">
            <small class="text-muted">Showing filtered results.</small>
            <a class="ms-2 small" href="<?= htmlspecialchars($listUrl) ?>">Clear all</a>
        </div>
    <?php endif; ?>

    <div class="card border-0 shadow-sm mb-4">
        <div class="card-body">
            <form method="GET" action="<?= htmlspecialchars($listUrl) ?>" class="row g-3 align-items-end">
                <div class="col-md-4">
                    <label class="form-label">Search</label>
                    <input type="text" name="q" class="form-control" value="<?= htmlspecialchars($search) ?>" placeholder="Search records...">
                </div>
                <?php foreach ($filters as $col => $options): ?>
                    <div class="col-md-3">
                        <label class="form-label"><?= htmlspecialchars(ucwords(str_replace('_', ' ', (string)$col))) ?></label>
                        <select name="<?= htmlspecialchars((string)$col) ?>" class="form-select">
                            <option value="">All</option>
                            <?php foreach ((array)$options as $value => $labelOpt): ?>
                                <?php $val = (string)$value; $selected = ((string)($active_filters[$col] ?? '') === $val) ? 'selected' : ''; ?>
                                <option value="<?= htmlspecialchars($val) ?>" <?= $selected ?>><?= htmlspecialchars((string)$labelOpt) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                <?php endforeach; ?>
                <div class="col-md-2">
                    <label class="form-label">Per page</label>
                    <select name="limit" class="form-select">
                        <?php foreach ([25, 50, 100] as $opt): ?>
                            <option value="<?= $opt ?>" <?= ((int)($pagination['limit'] ?? 25) === $opt) ? 'selected' : '' ?>><?= $opt ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-3 d-flex gap-2">
                    <button type="submit" class="btn btn-primary"><i class="fas fa-filter me-1"></i>Apply</button>
                    <a href="<?= htmlspecialchars($listUrl) ?>" class="btn btn-outline-secondary">Reset</a>
                </div>
            </form>
        </div>
    </div>

    <div class="card border-0 shadow-sm">
        <div class="card-header bg-white d-flex justify-content-between align-items-center">
            <h5 class="card-title mb-0"><?= htmlspecialchars($label) ?></h5>
            <span class="badge bg-light text-dark border"><?= number_format((int)($pagination['total'] ?? 0)) ?> total</span>
        </div>
        <div class="card-body p-0">
            <?php if (empty($rows)): ?>
                <div class="text-center py-5">
                    <i class="fas fa-inbox fa-3x text-muted mb-3"></i>
                    <h5 class="text-muted">No records found</h5>
                    <p class="text-muted mb-0">Try clearing filters or check back later.</p>
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <?php foreach ($columns as $col): ?>
                                    <th scope="col"><?= htmlspecialchars(ucwords(str_replace('_', ' ', (string)$col))) ?></th>
                                <?php endforeach; ?>
                                <th scope="col" class="text-end">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($rows as $row): ?>
                                <?php $id = $row[$pk] ?? ($row['id'] ?? ''); ?>
                                <tr>
                                    <?php foreach ($columns as $col): ?>
                                        <?php $val = $row[$col] ?? ''; ?>
                                        <td>
                                            <?php if (is_string($val) && strlen($val) > 80): ?>
                                                <span title="<?= htmlspecialchars($val) ?>"><?= htmlspecialchars(mb_strimwidth($val, 0, 80, '...')) ?></span>
                                            <?php else: ?>
                                                <?= htmlspecialchars((string)$val) ?>
                                            <?php endif; ?>
                                        </td>
                                    <?php endforeach; ?>
                                    <td class="text-end">
                                        <?php if ($id !== '' && $id !== null): ?>
                                            <a class="btn btn-sm btn-outline-primary" href="<?= htmlspecialchars($listUrl . '/' . rawurlencode((string)$id)) ?>">View</a>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
        <?php $totalPages = (int)($pagination['total_pages'] ?? 1); $page = (int)($pagination['page'] ?? 1); ?>
        <?php if ($totalPages > 1): ?>
            <div class="card-footer bg-white d-flex justify-content-between align-items-center flex-wrap gap-2">
                <small class="text-muted">Page <?= $page ?> of <?= $totalPages ?></small>
                <div class="btn-group">
                    <?php
                    $queryBase = $_GET ?? [];
                    unset($queryBase['page']);
                    $prev = $queryBase;
                    $prev['page'] = max(1, $page - 1);
                    $next = $queryBase;
                    $next['page'] = min($totalPages, $page + 1);
                    ?>
                    <a class="btn btn-sm btn-outline-secondary <?= $page <= 1 ? 'disabled' : '' ?>" href="<?= htmlspecialchars($listUrl . '?' . http_build_query($prev)) ?>">Prev</a>
                    <a class="btn btn-sm btn-outline-secondary <?= $page >= $totalPages ? 'disabled' : '' ?>" href="<?= htmlspecialchars($listUrl . '?' . http_build_query($next)) ?>">Next</a>
                </div>
            </div>
        <?php endif; ?>
    </div>
</div>
