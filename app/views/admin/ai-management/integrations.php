<?php
$page_title = $page_title ?? 'AI Integrations';
$integrations = $integrations ?? [];
$stats = $stats ?? ['total' => 0, 'active' => 0, 'inactive' => 0];
?>
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h1 class="h3 mb-0">AI Integrations</h1>
        <p class="text-muted mb-0">Manage third-party AI tool integrations</p>
    </div>
</div>

<div class="row mb-4">
    <div class="col-xl-3 col-md-6">
        <div class="card border-0 shadow-sm">
            <div class="card-body aps-cp-card-body">
                <div class="d-flex align-items-center">
                    <div class="flex-shrink-0 me-3">
                        <div class="bg-primary bg-opacity-10 text-primary rounded p-3">
                            <i class="fas fa-plug fa-2x"></i>
                        </div>
                    </div>
                    <div class="flex-grow-1">
                        <h6 class="text-muted mb-1">Total Integrations</h6>
                        <h3 class="mb-0"><?= $stats['total'] ?></h3>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-xl-3 col-md-6">
        <div class="card border-0 shadow-sm">
            <div class="card-body aps-cp-card-body">
                <div class="d-flex align-items-center">
                    <div class="flex-shrink-0 me-3">
                        <div class="bg-success bg-opacity-10 text-success rounded p-3">
                            <i class="fas fa-check-circle fa-2x"></i>
                        </div>
                    </div>
                    <div class="flex-grow-1">
                        <h6 class="text-muted mb-1">Active</h6>
                        <h3 class="mb-0"><?= $stats['active'] ?></h3>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-xl-3 col-md-6">
        <div class="card border-0 shadow-sm">
            <div class="card-body aps-cp-card-body">
                <div class="d-flex align-items-center">
                    <div class="flex-shrink-0 me-3">
                        <div class="bg-danger bg-opacity-10 text-danger rounded p-3">
                            <i class="fas fa-times-circle fa-2x"></i>
                        </div>
                    </div>
                    <div class="flex-grow-1">
                        <h6 class="text-muted mb-1">Inactive</h6>
                        <h3 class="mb-0"><?= $stats['inactive'] ?></h3>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="card border-0 shadow-sm">
    <div class="card-header bg-white py-3">
        <h5 class="mb-0">Integration Tools</h5>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead>
                    <tr>
                        <th scope="col">Tool Name</th>
                        <th scope="col">Type</th>
                        <th scope="col">Status</th>
                        <th scope="col" class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($integrations)): ?>
                        <tr><td colspan="4" class="text-center py-4 text-muted">No integrations found</td></tr>
                    <?php else: ?>
                        <?php foreach ($integrations as $row): ?>
                            <tr>
                                <td><strong><?= htmlspecialchars($row['integration_name'] ?? '') ?></strong></td>
                                <td><span class="badge bg-info"><?= htmlspecialchars($row['integration_type'] ?? '') ?></span></td>
                                <td>
                                    <span class="badge bg-<?= (int)($row['is_active'] ?? 0) === 1 ? 'success' : 'secondary' ?> integration-status-<?= $row['id'] ?>">
                                        <?= (int)($row['is_active'] ?? 0) === 1 ? 'Active' : 'Inactive' ?>
                                    </span>
                                </td>
                                <td class="text-end">
                                    <button class="btn btn-sm btn-<?= (int)($row['is_active'] ?? 0) === 1 ? 'warning' : 'success' ?>" onclick="toggleIntegration(<?= $row['id'] ?>)">
                                        <i class="fas fa-<?= (int)($row['is_active'] ?? 0) === 1 ? 'pause' : 'play' ?>"></i>
                                        <?= (int)($row['is_active'] ?? 0) === 1 ? 'Deactivate' : 'Activate' ?>
                                    </button>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
// S820: router gates every POST; native fetch() must carry the session token.
const AI_MGMT_CSRF = <?= json_encode($_SESSION['csrf_token'] ?? '') ?>;
function toggleIntegration(id) {
    apsConfirm('Toggle this integration status?').then(function(ok) {
        if (!ok) return;
    showLoader();
    fetch('<?= BASE_URL ?>/admin/ai-management/toggle-integration/' + id, { method: 'POST', headers: { 'X-CSRF-Token': AI_MGMT_CSRF } })
        .then(r => r.json())
        .then(d => {
            if (d.success) { location.reload(); } else { showToast('Error: ' + (d.message || 'Unknown error'), 'danger'); }
        })
        .catch(() => showToast('Request failed', 'danger'))
        .finally(() => hideLoader());
    });
}
</script>
