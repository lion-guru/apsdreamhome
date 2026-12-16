<?php
$base = defined('BASE_URL') ? rtrim(BASE_URL, '/') : '';
$deviceSplit = $deviceSplit ?? [];
$uaCoverage = $uaCoverage ?? ['total_sessions' => 0, 'ua_empty' => 0];
$topPages = $topPages ?? [];
$tokenStats = $tokenStats ?? ['total' => 0, 'with_device' => 0, 'active_30d' => 0];
$pushPlatforms = $pushPlatforms ?? [];
$pushByRole = $pushByRole ?? [];
$feedbackCounts = $feedbackCounts ?? [];
$recentFeedback = $recentFeedback ?? [];
$suggestions = $suggestions ?? [];
$openCounts = $openCounts ?? ['grievances' => 0, 'helpdesk' => 0, 'support' => 0];
$recentErrors = $recentErrors ?? [];
$totalViews = array_sum(array_map(fn($r) => (int)($r['views'] ?? 0), $deviceSplit));
$uaEmptyPct = (int)($uaCoverage['total_sessions'] ?? 0) > 0
    ? round(((int)($uaCoverage['ua_empty'] ?? 0)) / (int)$uaCoverage['total_sessions'] * 100, 1)
    : 0.0;
?>
<div class="container-fluid px-4 py-3">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <div>
            <h2 class="mb-1"><i class="fas fa-chart-pie me-2 text-primary"></i>User Insights</h2>
            <div class="small text-muted">Devices (mobile / tablet / PC), problems &amp; suggestions — last 30 days unless stated. Read-only aggregation over existing captures.</div>
        </div>
        <a class="btn btn-outline-secondary btn-sm" href="<?= $base ?>/admin/ai-morning-brief">AI Morning Brief</a>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-6 col-md-3"><div class="card text-center py-3 border-0 shadow-sm h-100"><div class="h3 mb-0 text-danger"><?= (int)($openCounts['grievances'] ?? 0) ?></div><div class="small text-muted">Open Resident Grievances</div></div></div>
        <div class="col-6 col-md-3"><div class="card text-center py-3 border-0 shadow-sm h-100"><div class="h3 mb-0 text-warning"><?= (int)($openCounts['helpdesk'] ?? 0) ?></div><div class="small text-muted">Open Helpdesk Tickets</div></div></div>
        <div class="col-6 col-md-3"><div class="card text-center py-3 border-0 shadow-sm h-100"><div class="h3 mb-0 text-secondary"><?= (int)($openCounts['support'] ?? 0) ?></div><div class="small text-muted">Open Support Tickets</div></div></div>
        <div class="col-6 col-md-3"><div class="card text-center py-3 border-0 shadow-sm h-100"><div class="h3 mb-0 text-primary"><?= (int)($tokenStats['active_30d'] ?? 0) ?></div><div class="small text-muted">App Tokens Active (30d)</div></div></div>
    </div>

    <div class="row g-3">
        <div class="col-lg-6">
            <div class="card border-0 shadow-sm mb-3">
                <div class="card-header fw-bold bg-white">Web Devices — Page Views (30d)</div>
                <div class="card-body">
                    <?php if ($deviceSplit): ?>
                    <table class="table table-sm align-middle mb-2">
                        <thead><tr><th>Device</th><th class="text-end">Views</th><th class="text-end">Sessions</th><th class="text-end">Share</th></tr></thead>
                        <tbody>
                        <?php foreach ($deviceSplit as $r): ?>
                            <tr>
                                <td class="text-capitalize"><?= htmlspecialchars((string)($r['device_type'] ?? 'unknown')) ?></td>
                                <td class="text-end"><?= number_format((int)($r['views'] ?? 0)) ?></td>
                                <td class="text-end"><?= number_format((int)($r['sessions'] ?? 0)) ?></td>
                                <td class="text-end"><?= $totalViews > 0 ? round((int)$r['views'] / $totalViews * 100, 1) : 0 ?>%</td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                    <?php else: ?>
                    <div class="text-muted small">No web page-view data in the last 30 days.</div>
                    <?php endif; ?>
                    <div class="small text-muted">Device class comes from the user-agent stored on the visitor session. UA missing on <?= number_format((int)($uaCoverage['ua_empty'] ?? 0)) ?> of <?= number_format((int)($uaCoverage['total_sessions'] ?? 0)) ?> sessions (<?= $uaEmptyPct ?>%) — those count as <em>unknown</em>, never guessed (probe/bot/dev clients largely have no UA).</div>
                </div>
            </div>
            <div class="card border-0 shadow-sm mb-3">
                <div class="card-header fw-bold bg-white">Top Web Pages (30d)</div>
                <div class="card-body">
                    <?php if ($topPages): ?>
                    <table class="table table-sm align-middle mb-0">
                        <tbody>
                        <?php foreach ($topPages as $r): ?>
                            <tr><td><?= htmlspecialchars((string)($r['page_url'] ?? '')) ?></td><td class="text-end"><?= number_format((int)($r['views'] ?? 0)) ?></td></tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                    <?php else: ?>
                    <div class="text-muted small">No page-view data in the last 30 days.</div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        <div class="col-lg-6">
            <div class="card border-0 shadow-sm mb-3">
                <div class="card-header fw-bold bg-white">Mobile App</div>
                <div class="card-body">
                    <div class="small mb-3">
                        API tokens: <strong><?= number_format((int)($tokenStats['total'] ?? 0)) ?></strong> issued ·
                        <strong><?= number_format((int)($tokenStats['active_30d'] ?? 0)) ?></strong> used in last 30d ·
                        device_info filled on <strong><?= number_format((int)($tokenStats['with_device'] ?? 0)) ?></strong> tokens.
                        <?php if ((int)($tokenStats['with_device'] ?? 0) === 0): ?>
                        <span class="text-warning">Device info capture is not wired in login yet, so per-device app splits will show once the app sends it.</span>
                        <?php endif; ?>
                    </div>
                    <?php if (!empty($pushPlatforms)): ?>
                    <div class="small mb-3">Push device platforms:
                    <?php foreach ($pushPlatforms as $pp): ?>
                        <span class="badge bg-light text-dark border"><?= htmlspecialchars((string)($pp['platform'] ?? '')) ?>: <?= (int)($pp['c'] ?? 0) ?> (<?= (int)($pp['active_30d'] ?? 0) ?> active 30d)</span>
                    <?php endforeach; ?>
                    </div>
                    <?php endif; ?>
                    <?php if (!empty($pushByRole)): ?>
                    <div class="small mb-3">Push devices by role:
                    <?php foreach ($pushByRole as $pr): ?>
                        <span class="badge bg-light text-dark border"><?= htmlspecialchars((string)($pr['user_type'] ?? '')) ?>/<?= htmlspecialchars((string)($pr['platform'] ?? '')) ?>: <?= (int)($pr['c'] ?? 0) ?> (<?= (int)($pr['active_30d'] ?? 0) ?> active)</span>
                    <?php endforeach; ?>
                    </div>
                    <?php endif; ?>
                    <?php if ($feedbackCounts): ?>
                    <table class="table table-sm align-middle mb-0">
                        <thead><tr><th>Platform</th><th>Type</th><th>Status</th><th class="text-end">Count</th></tr></thead>
                        <tbody>
                        <?php foreach ($feedbackCounts as $r): ?>
                            <tr>
                                <td><?= htmlspecialchars((string)($r['platform'] ?? '')) ?></td>
                                <td><?= htmlspecialchars((string)($r['feedback_type'] ?? '')) ?></td>
                                <td><?= htmlspecialchars((string)($r['status'] ?? '')) ?></td>
                                <td class="text-end"><?= (int)($r['c'] ?? 0) ?></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                    <?php else: ?>
                    <div class="text-muted small">No in-app feedback received yet. Feedback sent from the mobile app (bug / suggestion / rating) will appear here automatically.</div>
                    <?php endif; ?>
                </div>
            </div>
            <div class="card border-0 shadow-sm mb-3">
                <div class="card-header fw-bold bg-white">Recent Feedback &amp; Suggestions</div>
                <div class="card-body">
                    <?php if ($recentFeedback): ?>
                    <ul class="list-group list-group-flush">
                    <?php foreach ($recentFeedback as $r): ?>
                        <li class="list-group-item px-0">
                            <span class="badge bg-secondary"><?= htmlspecialchars((string)($r['feedback_type'] ?? '')) ?></span>
                            <strong><?= htmlspecialchars((string)($r['title'] ?? '')) ?></strong>
                            <span class="small text-muted"><?= htmlspecialchars((string)($r['platform'] ?? '')) ?> <?= htmlspecialchars((string)($r['app_version'] ?? '')) ?> · rating <?= htmlspecialchars((string)($r['rating'] ?? '—')) ?> · <?= htmlspecialchars((string)($r['status'] ?? '')) ?> · <?= htmlspecialchars((string)($r['created_at'] ?? '')) ?></span>
                            <?php if (!empty($r['description'])): ?><div class="small text-muted"><?= htmlspecialchars(mb_strimwidth((string)$r['description'], 0, 160, '…')) ?></div><?php endif; ?>
                        </li>
                    <?php endforeach; ?>
                    </ul>
                    <?php else: ?>
                    <div class="text-muted small">Nothing yet — when mobile users submit feedback or suggestions from the app, they land here.</div>
                    <?php endif; ?>
                    <?php if ($suggestions): ?>
                    <div class="small fw-bold mt-3 mb-1">Latest suggestions</div>
                    <ul class="mb-0">
                    <?php foreach ($suggestions as $r): ?>
                        <li><?= htmlspecialchars((string)($r['title'] ?? '')) ?> <span class="text-muted">(<?= htmlspecialchars((string)($r['platform'] ?? '')) ?>, <?= htmlspecialchars((string)($r['created_at'] ?? '')) ?>)</span></li>
                    <?php endforeach; ?>
                    </ul>
                    <?php endif; ?>
                </div>
            </div>
            <div class="card border-0 shadow-sm mb-3">
                <div class="card-header fw-bold bg-white">Recent Problems (Monitoring Errors)</div>
                <div class="card-body">
                    <?php if ($recentErrors): ?>
                    <ul class="list-group list-group-flush">
                    <?php foreach ($recentErrors as $r): ?>
                        <li class="list-group-item px-0">
                            <span class="badge bg-danger"><?= htmlspecialchars((string)($r['level'] ?? 'error')) ?></span>
                            <?= htmlspecialchars(mb_strimwidth((string)($r['message'] ?? ''), 0, 140, '…')) ?>
                            <span class="small text-muted"><?= htmlspecialchars((string)($r['created_at'] ?? '')) ?></span>
                        </li>
                    <?php endforeach; ?>
                    </ul>
                    <?php else: ?>
                    <div class="text-muted small">No captured monitoring errors yet.</div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>
