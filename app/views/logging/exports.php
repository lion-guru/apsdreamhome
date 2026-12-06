<?php
// Log Exports — salvaged from the archived reports/archive views:
// exportLogs() already writes CSVs to storage/logs; this page lists,
// downloads, deletes and creates them (the never-built
// /logging/reports/* and /logging/archive/* endpoints).
$base = $base ?? (defined('BASE_URL') ? BASE_URL : '');
$exports = $exports ?? [];
$categories = $categories ?? [];
$success = $success ?? '';
$errors = $errors ?? [];
?>
<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1 class="h3 mb-0"><i class="fas fa-file-export me-2"></i><?= htmlspecialchars($pageTitle ?? $title ?? 'Log Exports') ?></h1>
        <a href="<?= $base ?>/logging" class="btn btn-outline-secondary"><i class="fas fa-arrow-left me-1"></i>Dashboard</a>
    </div>

    <?php if (!empty($success)): ?>
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <?= htmlspecialchars(is_array($success) ? implode(' ', $success) : $success) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    <?php endif; ?>
    <?php if (!empty($errors)): ?>
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <?= htmlspecialchars(is_array($errors) ? implode(' ', $errors) : $errors) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    <?php endif; ?>

    <div class="row g-4 mb-4">
        <div class="col-md-4">
            <div class="card border-0 shadow-sm text-center h-100">
                <div class="card-body aps-cp-card-body">
                    <i class="fas fa-file-alt fa-3x text-primary mb-3"></i>
                    <h5>Daily Summary</h5>
                    <p class="text-muted small">Today's error, warning and info counts</p>
                    <a href="<?= $base ?>/logging" class="btn btn-outline-primary btn-sm">View Dashboard</a>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card border-0 shadow-sm text-center h-100">
                <div class="card-body aps-cp-card-body">
                    <i class="fas fa-exclamation-triangle fa-3x text-warning mb-3"></i>
                    <h5>Error Analysis</h5>
                    <p class="text-muted small">Search and inspect error patterns</p>
                    <a href="<?= $base ?>/logging/search" class="btn btn-outline-warning btn-sm">Search Logs</a>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card border-0 shadow-sm text-center h-100">
                <div class="card-body aps-cp-card-body">
                    <i class="fas fa-chart-bar fa-3x text-success mb-3"></i>
                    <h5>Trend Report</h5>
                    <p class="text-muted small">Log volume by level over the last 24 hours</p>
                    <a href="<?= $base ?>/logging/stats?hours=24" class="btn btn-outline-success btn-sm">View Stats (JSON)</a>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-4 mb-4">
        <div class="col-lg-5">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-header bg-white border-bottom"><h5 class="mb-0">Create Export</h5></div>
                <div class="card-body aps-cp-card-body">
                    <form method="POST" action="<?= $base ?>/logging/exports/create">
                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                        <div class="mb-3">
                            <label class="form-label" for="exportCategory">Category (log action)</label>
                            <select class="form-select" id="exportCategory" name="category">
                                <option value="">All actions</option>
                                <?php foreach ($categories as $cat): ?>
                                    <option value="<?= htmlspecialchars($cat) ?>"><?= htmlspecialchars($cat) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="row mb-3">
                            <div class="col-md-6">
                                <label class="form-label" for="exportStart">Start date</label>
                                <input type="date" class="form-control" id="exportStart" name="start_date">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label" for="exportEnd">End date</label>
                                <input type="date" class="form-control" id="exportEnd" name="end_date">
                            </div>
                        </div>
                        <button type="submit" class="btn btn-primary"><i class="fas fa-file-csv me-1"></i>Generate Export</button>
                    </form>
                </div>
            </div>
        </div>
        <div class="col-lg-7">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-header bg-white border-bottom"><h5 class="mb-0">Retention Cleanup</h5></div>
                <div class="card-body aps-cp-card-body">
                    <p class="text-muted small">Delete database log rows and log-file lines older than the retention window. Export first if you need to keep them.</p>
                    <div class="d-flex gap-2 align-items-center">
                        <label class="form-label mb-0" for="retentionDays">Keep last (days)</label>
                        <input type="number" class="form-control" id="retentionDays" value="30" min="1" max="365" style="max-width:120px">
                        <button type="button" class="btn btn-outline-danger" onclick="cleanOldLogs()"><i class="fas fa-broom me-1"></i>Clean Old Logs</button>
                    </div>
                    <div id="cleanResult" class="mt-2 small"></div>
                </div>
            </div>
        </div>
    </div>

    <div class="card border-0 shadow-sm">
        <div class="card-header bg-white border-bottom"><h5 class="mb-0">Generated Exports</h5></div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr><th scope="col">File</th><th scope="col">Size</th><th scope="col">Entries</th><th scope="col">Created</th><th scope="col">Actions</th></tr>
                    </thead>
                    <tbody>
                        <?php if (!empty($exports)): ?>
                            <?php foreach ($exports as $e): ?>
                                <tr>
                                    <td><?= htmlspecialchars($e['name']) ?></td>
                                    <td><?= htmlspecialchars($e['size']) ?></td>
                                    <td><?= $e['entries'] === null ? '—' : number_format($e['entries']) ?></td>
                                    <td><?= htmlspecialchars($e['modified']) ?></td>
                                    <td>
                                        <div class="d-flex gap-1">
                                            <a href="<?= $base ?>/logging/exports/download?file=<?= urlencode($e['name']) ?>" class="btn btn-sm btn-outline-success" title="Download"><i class="fas fa-download"></i></a>
                                            <form method="POST" action="<?= $base ?>/logging/exports/delete" class="d-inline" onsubmit="return confirm('Delete this export file?')">
                                                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                                                <input type="hidden" name="file" value="<?= htmlspecialchars($e['name']) ?>">
                                                <button type="submit" class="btn btn-sm btn-outline-danger" title="Delete"><i class="fas fa-trash"></i></button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr><td colspan="5" class="text-center text-muted py-3">No exports generated yet.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<script>
const EXPORTS_CSRF = <?= json_encode($_SESSION['csrf_token'] ?? '') ?>;
function cleanOldLogs() {
    const days = document.getElementById('retentionDays').value;
    if (!confirm('Delete logs older than ' + days + ' days? Export first if you need to keep them.')) return;
    fetch('<?= $base ?>/logging/clean', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded', 'X-CSRF-Token': EXPORTS_CSRF },
        body: 'days=' + encodeURIComponent(days)
    }).then(r => r.json()).then(d => {
        document.getElementById('cleanResult').textContent = d.message ?? (d.success ? 'Cleanup complete' : 'Cleanup failed');
        if (d.success) location.reload();
    }).catch(() => { document.getElementById('cleanResult').textContent = 'Cleanup request failed'; });
}
</script>
