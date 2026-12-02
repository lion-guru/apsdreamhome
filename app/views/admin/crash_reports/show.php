<?php
/**
 * Admin Crash Report Detail View
 * @var array $report
 * @var string $title
 */
?>
<div class="container-fluid py-3">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h1 class="fs-4 mb-0"><i class="fas fa-bug me-2 text-danger"></i><?= htmlspecialchars($title) ?></h1>
        <a href="<?= BASE_URL ?>/admin/crash-reports" class="btn btn-outline-secondary btn-sm"><i class="fas fa-arrow-left me-1"></i>Back</a>
    </div>

    <div class="card border-0 shadow-sm mb-3">
        <div class="card-body">
            <div class="row g-3">
                <div class="col-md-6">
                    <table class="table table-sm table-borderless mb-0">
                        <tr><th class="text-muted" style="width:140px">ID</th><td><?= (int)$report['id'] ?></td></tr>
                        <tr><th class="text-muted">Time</th><td><?= htmlspecialchars($report['created_at'] ?? '') ?></td></tr>
                        <tr><th class="text-muted">Occurred At</th><td><?= htmlspecialchars($report['occurred_at'] ?? '') ?></td></tr>
                        <tr><th class="text-muted">User ID</th><td><?= $report['user_id'] ? (int)$report['user_id'] : 'Anonymous' ?></td></tr>
                        <tr><th class="text-muted">Device ID</th><td class="small"><?= htmlspecialchars($report['device_id'] ?? 'N/A') ?></td></tr>
                    </table>
                </div>
                <div class="col-md-6">
                    <table class="table table-sm table-borderless mb-0">
                        <tr><th class="text-muted" style="width:140px">Platform</th><td><?= htmlspecialchars($report['platform'] ?? 'unknown') ?></td></tr>
                        <tr><th class="text-muted">OS Version</th><td><?= htmlspecialchars($report['os_version'] ?? 'N/A') ?></td></tr>
                        <tr><th class="text-muted">Device Model</th><td><?= htmlspecialchars($report['device_model'] ?? 'N/A') ?></td></tr>
                        <tr><th class="text-muted">App Version</th><td><?= htmlspecialchars($report['app_version'] ?? 'N/A') ?></td></tr>
                        <tr><th class="text-muted">Context</th><td><span class="badge bg-secondary"><?= htmlspecialchars($report['error_context'] ?? 'unknown') ?></span></td></tr>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <div class="card border-0 shadow-sm mb-3">
        <div class="card-header bg-danger text-white">
            <i class="fas fa-exclamation-triangle me-2"></i><?= htmlspecialchars($report['error_type'] ?? 'Unknown') ?>
        </div>
        <div class="card-body">
            <h6 class="text-danger">Error Message</h6>
            <pre class="bg-light p-3 rounded small" style="white-space: pre-wrap; word-break: break-all;"><?= htmlspecialchars($report['error_message'] ?? '') ?></pre>
        </div>
    </div>

    <?php if (!empty($report['stack_trace'])): ?>
    <div class="card border-0 shadow-sm mb-3">
        <div class="card-header">
            <i class="fas fa-list-alt me-2"></i>Stack Trace
        </div>
        <div class="card-body">
            <pre class="bg-light p-3 rounded small" style="white-space: pre-wrap; word-break: break-all; max-height: 500px; overflow: auto;"><?= htmlspecialchars($report['stack_trace']) ?></pre>
        </div>
    </div>
    <?php endif; ?>

    <div class="d-flex gap-2">
        <form method="post" action="<?= BASE_URL ?>/admin/crash-reports/delete/<?= (int)$report['id'] ?>" onsubmit="return confirm('Delete this report?');">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
            <button type="submit" class="btn btn-outline-danger"><i class="fas fa-trash me-1"></i>Delete Report</button>
        </form>
        <a href="<?= BASE_URL ?>/admin/crash-reports" class="btn btn-outline-secondary">Back to List</a>
    </div>
</div>