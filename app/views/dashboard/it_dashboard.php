<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h4 class="mb-0"><i class="fas fa-server me-2"></i><?= htmlspecialchars((string) ($title ?? 'IT Dashboard')) ?></h4>
        <span class="badge bg-info text-dark fs-6">IT · PHP <?= htmlspecialchars((string) ($php_version ?? '')) ?></span>
    </div>
    <div class="row g-3 mb-4">
        <?php foreach (($widgets ?? []) as $widget): ?>
        <div class="col-md-3">
            <a href="<?= BASE_URL . '/' . ltrim($widget['link'] ?? '#', '/') ?>" class="text-decoration-none">
                <div class="card border-0 shadow-sm h-100">
                    <div class="card-body text-center">
                        <i class="fas fa-<?= htmlspecialchars((string) ($widget['icon'] ?? 'chart-bar')) ?> fa-2x text-info mb-2"></i>
                        <h5 class="mb-0"><?= htmlspecialchars((string) ($widget['count'] ?? 0)) ?></h5>
                        <small class="text-muted"><?= htmlspecialchars($widget['title'] ?? '') ?></small>
                    </div>
                </div>
            </a>
        </div>
        <?php endforeach; ?>
    </div>
    <div class="row g-3">
        <div class="col-md-8">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white py-3"><h2 class="fs-6 fw-semibold mb-0"><i class="fas fa-bug me-2"></i>Recent Error Log Lines</h2></div>
                <div class="card-body">
                    <?php if (!empty($recent_errors ?? [])): ?>
                    <div class="small" style="max-height:320px;overflow:auto">
                        <?php foreach ($recent_errors as $line): ?>
                        <div class="border-bottom py-1 text-break"><?= htmlspecialchars((string) $line) ?></div>
                        <?php endforeach; ?>
                    </div>
                    <?php else: ?>
                    <div class="text-center py-4 text-muted"><i class="fas fa-check-circle fa-3x mb-3"></i><p>No recent error lines found in the log tail.</p></div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white py-3"><h2 class="fs-6 fw-semibold mb-0"><i class="fas fa-clock me-2"></i>Nightly DAILY Tasks (15-18)</h2></div>
                <div class="card-body">
                    <ul class="small mb-0">
                        <?php foreach (($nightly_tasks ?? []) as $task): ?>
                        <li><?= htmlspecialchars((string) $task) ?></li>
                        <?php endforeach; ?>
                    </ul>
                    <small class="text-muted d-block mt-2">Configured in <code>scripts/run_all_crons.php</code>; whether they fired is confirmed in Windows Task Scheduler (owner side).</small>
                </div>
            </div>
        </div>
    </div>
</div>
