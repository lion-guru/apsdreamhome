<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1 class="h3 mb-0"><?= htmlspecialchars($pageTitle ?? 'Backups') ?></h1>
        <div>
            <button class="btn btn-success btn-sm" onclick="createBackup()"><i class="fas fa-plus me-1"></i>Create Backup</button>
        </div>
    </div>
    <div class="row g-4 mb-4">
        <div class="col-md-3">
            <div class="card border-0 shadow-sm"><div class="card-body aps-cp-card-body"><div class="d-flex align-items-center"><div class="flex-shrink-0"><div class="rounded-circle bg-info bg-opacity-10 p-3"><i class="fas fa-database fa-2x text-info"></i></div></div><div class="ms-3"><h2  class="fs-6 fw-semibold mb-1 text-muted">Total Backups</h2><h3 class="mb-0"><?= (int)($stats['total'] ?? 0) ?></h3></div></div></div></div>
        </div>
        <div class="col-md-3">
            <div class="card border-0 shadow-sm"><div class="card-body aps-cp-card-body"><div class="d-flex align-items-center"><div class="flex-shrink-0"><div class="rounded-circle bg-success bg-opacity-10 p-3"><i class="fas fa-hdd fa-2x text-success"></i></div></div><div class="ms-3"><h2  class="fs-6 fw-semibold mb-1 text-muted">Total Size</h2><h3 class="mb-0"><?= htmlspecialchars($stats['total_size'] ?? '0 B') ?></h3></div></div></div></div>
        </div>
        <div class="col-md-3">
            <div class="card border-0 shadow-sm"><div class="card-body aps-cp-card-body"><div class="d-flex align-items-center"><div class="flex-shrink-0"><div class="rounded-circle bg-warning bg-opacity-10 p-3"><i class="fas fa-clock fa-2x text-warning"></i></div></div><div class="ms-3"><h2  class="fs-6 fw-semibold mb-1 text-muted">Last Backup</h2><h3 class="mb-0 small"><?= htmlspecialchars($stats['last_backup'] ?? 'Never') ?></h3></div></div></div></div>
        </div>
        <div class="col-md-3">
            <div class="card border-0 shadow-sm"><div class="card-body aps-cp-card-body"><div class="d-flex align-items-center"><div class="flex-shrink-0"><div class="rounded-circle bg-danger bg-opacity-10 p-3"><i class="fas fa-exclamation-triangle fa-2x text-danger"></i></div></div><div class="ms-3"><h2  class="fs-6 fw-semibold mb-1 text-muted">Storage Used</h2><h3 class="mb-0"><?= (int)($stats['storage_pct'] ?? 0) ?>%</h3></div></div></div></div>
        </div>
    </div>
    <div class="card border-0 shadow-sm">
        <div class="card-header bg-white border-bottom">
            <h5 class="mb-0">Backup Files</h5>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0 aps-mcards">
                    <thead class="table-light">
                        <tr><th scope="col">Filename</th><th scope="col">Size</th><th scope="col">Type</th><th scope="col">Created</th><th scope="col">Status</th><th scope="col">Actions</th></tr>
                    </thead>
                    <tbody>
                        <?php if (!empty($backups)): ?>
                            <?php foreach ($backups as $b): ?>
                                <tr>
                                    <td data-label="Filename"><code><?= htmlspecialchars($b['filename'] ?? '') ?></code></td>
                                    <td data-label="Size"><?= htmlspecialchars($b['size'] ?? '-') ?></td>
                                    <td data-label="Type"><span class="badge bg-secondary"><?= htmlspecialchars($b['type'] ?? 'full') ?></span></td>
                                    <td data-label="Created" class="text-nowrap"><?= htmlspecialchars($b['created_at'] ?? '') ?></td>
                                    <td data-label="Status"><span class="badge bg-<?= ($b['status'] ?? 'completed') === 'completed' ? 'success' : 'warning' ?>"><?= htmlspecialchars($b['status'] ?? 'completed') ?></span></td>
                                    <td data-label="Actions">
                                        <a href="<?= $base ?? BASE_URL ?>/admin/backups/download/<?= urlencode($b['filename'] ?? '') ?>" class="btn btn-sm btn-outline-primary"><i class="fas fa-download"></i></a>
                                        <button class="btn btn-sm btn-outline-danger" onclick="deleteBackup(<?= (int)($b['id'] ?? 0) ?>)"><i class="fas fa-trash"></i></button>
                                        <button class="btn btn-sm btn-outline-secondary" onclick="restoreBackup(<?= (int)($b['id'] ?? 0) ?>)"><i class="fas fa-undo"></i></button>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr><td colspan="6" class="text-center text-muted py-3">No backups found.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
<script>
const BK_CSRF = <?= json_encode($_SESSION['csrf_token'] ?? '') ?>;
function createBackup() {
    apsConfirm('Create a new backup?').then(function(ok) {
        if (!ok) return;
        showLoader();
        fetch('<?= $base ?? BASE_URL ?>/admin/backups/create', { method: 'POST', headers: {'X-CSRF-Token': BK_CSRF} })
            .then(r => r.json()).then(d => { if (d.success) location.reload(); else showToast(d.error || 'Failed', 'danger'); }).finally(() => hideLoader());
    });
}
function deleteBackup(id) {
    apsConfirm('Delete this backup?').then(function(ok) {
        if (!ok) return;
        showLoader();
        fetch('<?= $base ?? BASE_URL ?>/admin/backups/delete', { method: 'POST', headers: {'Content-Type': 'application/json', 'X-CSRF-Token': BK_CSRF}, body: JSON.stringify({id}) })
            .then(r => r.json()).then(d => { if (d.success) location.reload(); else showToast(d.error || 'Failed', 'danger'); }).finally(() => hideLoader());
    });
}
function restoreBackup(id) {
    apsConfirm('Restore this backup? Current data may be overwritten.').then(function(ok) {
        if (!ok) return;
        showLoader();
        fetch('<?= $base ?? BASE_URL ?>/admin/backups/restore', { method: 'POST', headers: {'Content-Type': 'application/json', 'X-CSRF-Token': BK_CSRF}, body: JSON.stringify({id}) })
            .then(r => r.json()).then(d => { if (d.success) showToast('Restore completed.', 'success'); else showToast(d.error || 'Failed', 'danger'); }).finally(() => hideLoader());
    });
}
</script>
