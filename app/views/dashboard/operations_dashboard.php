<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h4 class="mb-0"><i class="fas fa-cogs me-2"></i><?= htmlspecialchars((string) ($title ?? 'Operations Dashboard')) ?></h4>
        <span class="badge bg-secondary text-white fs-6">Operations</span>
    </div>
    <div class="row g-3 mb-4">
        <?php foreach (($widgets ?? []) as $widget): ?>
        <div class="col-md-3">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body text-center">
                    <i class="fas fa-<?= htmlspecialchars((string) ($widget['icon'] ?? 'chart-bar')) ?> fa-2x text-secondary mb-2"></i>
                    <h5 class="mb-0"><?= htmlspecialchars((string) ($widget['count'] ?? 0)) ?></h5>
                    <small class="text-muted"><?= htmlspecialchars($widget['title'] ?? '') ?></small>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
    <div class="row g-3">
        <div class="col-md-6">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white py-3"><h2 class="fs-6 fw-semibold mb-0"><i class="fas fa-tasks me-2"></i>Recent Department Requests</h2></div>
                <div class="card-body">
                    <?php if (!empty($recent_requests ?? [])): ?>
                    <div class="table-responsive"><table class="table table-sm mb-0"><thead><tr><th>Request</th><th>Status</th><th>Created</th></tr></thead><tbody>
                    <?php foreach ($recent_requests as $req): ?>
                        <tr><td><?= htmlspecialchars((string) ($req['title'] ?? '')) ?></td><td><?= htmlspecialchars((string) ($req['status'] ?? '')) ?></td><td><?= htmlspecialchars((string) ($req['created_at'] ?? '')) ?></td></tr>
                    <?php endforeach; ?>
                    </tbody></table></div>
                    <?php else: ?>
                    <p class="text-muted small mb-0">No department requests yet.</p>
                    <?php endif; ?>
                    <?php if (!empty($requests_by_status ?? [])): ?>
                    <h6 class="mt-3">Requests by Status</h6>
                    <div class="table-responsive"><table class="table table-sm mb-0"><tbody>
                    <?php foreach ($requests_by_status as $s): ?>
                        <tr><td><?= htmlspecialchars((string) ($s['status'] ?? '')) ?></td><td><?= (int) ($s['c'] ?? 0) ?></td></tr>
                    <?php endforeach; ?>
                    </tbody></table></div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        <div class="col-md-6">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white py-3"><h2 class="fs-6 fw-semibold mb-0"><i class="fas fa-life-ring me-2"></i>Recent Support Tickets</h2></div>
                <div class="card-body">
                    <?php if (!empty($recent_tickets ?? [])): ?>
                    <div class="table-responsive"><table class="table table-sm mb-0"><thead><tr><th>#</th><th>Status</th><th>Created</th></tr></thead><tbody>
                    <?php foreach ($recent_tickets as $ticket): ?>
                        <tr><td><?= (int) ($ticket['id'] ?? 0) ?></td><td><?= htmlspecialchars((string) ($ticket['status'] ?? '')) ?></td><td><?= htmlspecialchars((string) ($ticket['created_at'] ?? '')) ?></td></tr>
                    <?php endforeach; ?>
                    </tbody></table></div>
                    <?php else: ?>
                    <p class="text-muted small mb-0">No support tickets yet.</p>
                    <?php endif; ?>
                    <p class="text-muted small mt-3 mb-0">Support lead view: tickets above are the latest records in this tenant; team assignment queues live in the support desk pages.</p>
                </div>
            </div>
        </div>
    </div>
</div>
