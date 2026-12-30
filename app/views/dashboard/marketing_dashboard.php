<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h4 class="mb-0"><i class="fas fa-bullhorn me-2"></i><?= htmlspecialchars((string) ($title ?? 'Marketing Dashboard')) ?></h4>
        <span class="badge bg-primary text-white fs-6">Marketing</span>
    </div>
    <div class="row g-3 mb-4">
        <?php foreach (($widgets ?? []) as $widget): ?>
        <div class="col-md-3">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body text-center">
                    <i class="fas fa-<?= htmlspecialchars((string) ($widget['icon'] ?? 'chart-bar')) ?> fa-2x text-primary mb-2"></i>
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
                <div class="card-header bg-white py-3"><h2 class="fs-6 fw-semibold mb-0"><i class="fas fa-filter me-2"></i>Leads by Source</h2></div>
                <div class="card-body">
                    <?php if (!empty($leads_by_source ?? [])): ?>
                    <div class="table-responsive"><table class="table table-sm mb-0"><thead><tr><th>Source</th><th>Leads</th></tr></thead><tbody>
                    <?php foreach ($leads_by_source as $row): ?>
                        <tr><td><?= htmlspecialchars((string) ($row['source'] ?? '')) ?></td><td><?= (int) ($row['c'] ?? 0) ?></td></tr>
                    <?php endforeach; ?>
                    </tbody></table></div>
                    <?php else: ?>
                    <p class="text-muted small mb-0">No lead sources recorded yet.</p>
                    <?php endif; ?>
                    <h6 class="mt-3">Leads Created (last 14 days)</h6>
                    <div class="table-responsive"><table class="table table-sm mb-0"><tbody>
                    <?php foreach (($leads_trend ?? []) as $t): ?>
                        <tr><td><?= htmlspecialchars((string) ($t['date'] ?? '')) ?></td><td><?= (int) ($t['c'] ?? 0) ?></td></tr>
                    <?php endforeach; ?>
                    </tbody></table></div>
                </div>
            </div>
        </div>
        <div class="col-md-6">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white py-3"><h2 class="fs-6 fw-semibold mb-0"><i class="fas fa-paper-plane me-2"></i>Recent Campaigns</h2></div>
                <div class="card-body">
                    <?php if (!empty($recent_campaigns ?? [])): ?>
                    <div class="table-responsive"><table class="table table-sm mb-0"><thead><tr><th>Campaign</th><th>Status</th><th>Created</th></tr></thead><tbody>
                    <?php foreach ($recent_campaigns as $camp): ?>
                        <tr><td><?= htmlspecialchars((string) ($camp['name'] ?? '')) ?></td><td><?= htmlspecialchars((string) ($camp['status'] ?? '')) ?></td><td><?= htmlspecialchars((string) ($camp['created_at'] ?? '')) ?></td></tr>
                    <?php endforeach; ?>
                    </tbody></table></div>
                    <?php else: ?>
                    <p class="text-muted small mb-0">No campaigns yet.</p>
                    <?php endif; ?>
                    <p class="mt-3 mb-0"><a href="<?= BASE_URL ?>/admin/marketing-campaigns">Open Marketing Campaigns</a></p>
                    <p class="small text-muted mt-2 mb-0">Campaign totals — Sent: <?= (int) ($campaign_totals['sent'] ?? 0) ?> · Opened: <?= (int) ($campaign_totals['opened'] ?? 0) ?> · Clicked: <?= (int) ($campaign_totals['clicked'] ?? 0) ?></p>
                </div>
            </div>
        </div>
    </div>
</div>
