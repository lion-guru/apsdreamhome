<?php
$page_title = $page_title ?? 'Marketing Campaigns';
$page_heading = $page_heading ?? 'Marketing Campaigns';
$content = $content ?? '';
$stats = $stats ?? [];
$campaigns = $campaigns ?? [];
$templates = $templates ?? [];
ob_start();

$totalCampaigns = (int)($stats['total_campaigns'] ?? count($campaigns));
$draftCount = (int)($stats['draft'] ?? 0);
$scheduledCount = (int)($stats['scheduled'] ?? 0);
$sentCount = (int)($stats['sent'] ?? 0);
?>

<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
        <div>
            <h2 class="mb-1">Marketing Campaigns</h2>
            <p class="text-muted mb-0">Create, test, schedule and send campaigns to the right audience.</p>
        </div>
        <div class="d-flex gap-2 flex-wrap">
            <a href="<?= BASE_URL ?>/admin/marketing-campaigns/templates" class="btn btn-outline-secondary">
                <i class="fas fa-file-alt me-1"></i> Templates
            </a>
            <a href="<?= BASE_URL ?>/admin/marketing-campaigns/create" class="btn btn-primary">
                <i class="fas fa-plus me-1"></i> New Campaign
            </a>
        </div>
    </div>

    <div class="alert alert-light border mb-4">
        <div class="d-flex justify-content-between align-items-start gap-2 flex-wrap">
            <div>
                <strong><i class="fas fa-circle-info me-1 text-primary"></i>How it works</strong>
                <div class="small text-muted mt-1">
                    1) Create campaign (Draft) → 2) Choose audience + message/template → 3) Test/Review → 4) Send now or Schedule.
                    "Sending" means processing; "Sent" means dispatch completed. Test/probe rows can be hidden using the filter below.
                </div>
            </div>
            <button class="btn btn-sm btn-outline-secondary" type="button" data-bs-toggle="collapse" data-bs-target="#campaignTips" aria-expanded="false" aria-controls="campaignTips">Tips</button>
        </div>
        <div class="collapse mt-2" id="campaignTips">
            <ul class="small text-muted mb-0 ps-3">
                <li>Before sending, confirm audience count and message content.</li>
                <li>Use Draft for review. Use Clone to reuse a working campaign.</li>
                <li>Rows named like <code>PROBE</code>/<code>TEST</code> are usually test data; hide them for daily work.</li>
            </ul>
        </div>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-md-3">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body aps-cp-card-body">
                    <p class="text-muted small mb-1">Total Campaigns</p>
                    <h3 class="mb-0"><?= number_format($totalCampaigns) ?></h3>
                    <small class="text-muted"><?= $draftCount ?> drafts, <?= $scheduledCount ?> scheduled</small>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body aps-cp-card-body">
                    <p class="text-muted small mb-1">Sent Campaigns</p>
                    <h3 class="mb-0 text-success"><?= number_format($sentCount) ?></h3>
                    <small class="text-muted"><?= number_format($stats['total_sent'] ?? 0) ?> total messages</small>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body aps-cp-card-body">
                    <p class="text-muted small mb-1">Avg Open Rate</p>
                    <h3 class="mb-0 text-info"><?= number_format((float)($stats['avg_open_rate'] ?? 0), 1) ?>%</h3>
                    <small class="text-muted"><?= number_format($stats['total_opened'] ?? 0) ?> opens</small>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body aps-cp-card-body">
                    <p class="text-muted small mb-1">Avg Click Rate</p>
                    <h3 class="mb-0 text-warning"><?= number_format((float)($stats['avg_click_rate'] ?? 0), 1) ?>%</h3>
                    <small class="text-muted"><?= number_format($stats['total_clicked'] ?? 0) ?> clicks</small>
                </div>
            </div>
        </div>
    </div>

    <div class="card border-0 shadow-sm">
        <div class="card-header bg-white py-3">
            <div class="d-flex justify-content-between align-items-center gap-2 flex-wrap">
                <h5 class="mb-0"><i class="fas fa-bullhorn me-2"></i>Campaign List</h5>
                <div class="d-flex gap-2 flex-wrap align-items-center">
                    <input type="text" id="campaignSearch" class="form-control form-control-sm" style="min-width:220px" placeholder="Search name/type/status..." aria-label="Search campaigns">
                    <select id="campaignStatusFilter" class="form-select form-select-sm" style="min-width:160px" aria-label="Filter by status">
                        <option value="">All statuses</option>
                        <option value="draft">Draft</option>
                        <option value="scheduled">Scheduled</option>
                        <option value="sending">Sending</option>
                        <option value="sent">Sent</option>
                        <option value="paused">Paused</option>
                        <option value="cancelled">Cancelled</option>
                        <option value="failed">Failed</option>
                    </select>
                    <div class="form-check form-switch mb-0">
                        <input class="form-check-input" type="checkbox" role="switch" id="hideTestCampaigns" checked>
                        <label class="form-check-label small" for="hideTestCampaigns">Hide test/probe rows</label>
                    </div>
                </div>
            </div>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover mb-0 align-middle aps-mcards" id="campaignTable">
                    <thead class="table-light">
                        <tr>
                            <th scope="col">Campaign</th>
                            <th scope="col">Type</th>
                            <th scope="col">Audience</th>
                            <th scope="col">Status</th>
                            <th scope="col">Recipients</th>
                            <th scope="col">Delivery</th>
                            <th scope="col">Schedule</th>
                            <th scope="col">Budget</th>
                            <th scope="col" style="min-width:170px;">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($campaigns)): ?>
                            <tr><td colspan="9" class="text-center text-muted py-5">
                                <div class="mb-2"><i class="fas fa-bullhorn fa-2x"></i></div>
                                <div class="fw-semibold">No campaigns yet</div>
                                <div class="small mb-3">Create your first campaign, pick an audience, then test/send.</div>
                                <a href="<?= BASE_URL ?>/admin/marketing-campaigns/create" class="btn btn-sm btn-primary">Create Campaign</a>
                            </td></tr>
                        <?php else: ?>
                            <?php foreach ($campaigns as $c):
                                $status = strtolower((string)($c['status'] ?? 'draft'));
                                $name = (string)($c['name'] ?? '');
                                $isTest = (bool)preg_match('/\b(test|probe|s\d+_probe|copy)\b/i', $name . ' ' . (string)($c['description'] ?? ''));
                                $statusClass = [
                                    'draft' => 'secondary',
                                    'sent' => 'success',
                                    'scheduled' => 'info',
                                    'sending' => 'warning',
                                    'paused' => 'secondary',
                                    'cancelled' => 'danger',
                                    'failed' => 'danger',
                                ][$status] ?? 'secondary';
                                $statusLabel = [
                                    'draft' => 'Draft',
                                    'sent' => 'Sent',
                                    'scheduled' => 'Scheduled',
                                    'sending' => 'Sending',
                                    'paused' => 'Paused',
                                    'cancelled' => 'Cancelled',
                                    'failed' => 'Failed',
                                ][$status] ?? ucfirst($status);
                                $type = strtolower((string)($c['type'] ?? 'email'));
                                $typeIcon = ['email' => 'fas fa-envelope text-primary', 'sms' => 'fas fa-sms text-info', 'whatsapp' => 'fab fa-whatsapp text-success', 'push' => 'fas fa-bell text-warning', 'multi' => 'fas fa-layer-group text-secondary'][$type] ?? 'fas fa-paper-plane text-secondary';
                                $recipients = (int)($c['total_recipients'] ?? 0);
                                $delivered = (int)($c['delivered_count'] ?? 0);
                                $opened = (int)($c['opened_count'] ?? 0);
                                $clicked = (int)($c['clicked_count'] ?? 0);
                                $openPct = $delivered > 0 ? round(($opened / $delivered) * 100, 1) : null;
                                $scheduleText = !empty($c['scheduled_at']) ? date('M j, Y H:i', strtotime((string)$c['scheduled_at'])) : 'Not scheduled';
                                $createdText = !empty($c['created_at']) ? date('M j, Y', strtotime((string)$c['created_at'])) : '-';
                                $searchBlob = strtolower(trim($name . ' ' . $type . ' ' . $status . ' ' . (string)($c['target_audience'] ?? '')));
                            ?>
                                <tr class="campaign-row" data-status="<?= htmlspecialchars($status, ENT_QUOTES, 'UTF-8') ?>" data-test="<?= $isTest ? '1' : '0' ?>" data-search="<?= htmlspecialchars($searchBlob, ENT_QUOTES, 'UTF-8') ?>">
                                    <td data-label="Campaign">
                                        <div class="fw-semibold text-break"><?= htmlspecialchars($name !== '' ? $name : ('Campaign #' . (int)$c['id'])) ?></div>
                                        <div class="small text-muted">
                                            #<?= (int)$c['id'] ?> · Created <?= htmlspecialchars($createdText) ?>
                                            <?php if (!empty($c['creator_name'])): ?> · by <?= htmlspecialchars((string)$c['creator_name']) ?><?php endif; ?>
                                        </div>
                                        <?php if (!empty($c['description'])): ?>
                                            <div class="small text-muted text-break"><?= htmlspecialchars(mb_strimwidth((string)$c['description'], 0, 90, '...')) ?></div>
                                        <?php endif; ?>
                                        <?php if ($isTest): ?><span class="badge bg-light text-dark border mt-1">Test/Probe</span><?php endif; ?>
                                    </td>
                                    <td data-label="Type"><i class="<?= $typeIcon ?> me-1"></i><?= htmlspecialchars(ucfirst($type)) ?></td>
                                    <td data-label="Audience">
                                        <div><?= htmlspecialchars(ucfirst((string)($c['target_audience'] ?? 'all_users'))) ?></div>
                                        <small class="text-muted"><?= $recipients > 0 ? number_format($recipients) . ' recipients' : 'Audience not sent yet' ?></small>
                                    </td>
                                    <td data-label="Status">
                                        <span class="badge bg-<?= $statusClass ?>"><?= htmlspecialchars($statusLabel) ?></span>
                                        <?php if ($status === 'sending'): ?><div class="small text-muted mt-1">Processing...</div><?php endif; ?>
                                    </td>
                                    <td data-label="Recipients"><?= number_format($recipients) ?></td>
                                    <td data-label="Delivery">
                                        <div class="small">Delivered: <strong><?= number_format($delivered) ?></strong></div>
                                        <div class="small text-muted">Opened: <?= number_format($opened) ?><?= $openPct !== null ? ' (' . $openPct . '%)' : '' ?> · Clicks: <?= number_format($clicked) ?></div>
                                    </td>
                                    <td data-label="Schedule">
                                        <div class="small"><?= htmlspecialchars($scheduleText) ?></div>
                                        <?php if (!empty($c['sent_at'])): ?><div class="small text-muted">Sent: <?= htmlspecialchars(date('M j, Y H:i', strtotime((string)$c['sent_at']))) ?></div><?php endif; ?>
                                    </td>
                                    <td data-label="Budget">
                                        <?php $budget = (float)($c['budget'] ?? 0); ?>
                                        <?= $budget > 0 ? '₹' . number_format($budget, 2) : '<span class="text-muted">-</span>' ?>
                                    </td>
                                    <td data-label="Actions">
                                        <div class="d-flex gap-1 flex-wrap">
                                            <a href="<?= BASE_URL ?>/admin/marketing-campaigns/show/<?= (int)$c['id'] ?>" class="btn btn-sm btn-outline-primary" title="View campaign">
                                                <i class="fas fa-eye"></i> <span class="d-none d-xl-inline">View</span>
                                            </a>
                                            <?php if ($status === 'draft'): ?>
                                                <form action="<?= BASE_URL ?>/admin/marketing-campaigns/send/<?= (int)$c['id'] ?>" method="POST" class="d-inline">
                                                    <?= \App\Helpers\SecurityHelper::csrfField() ?>
                                                    <button type="submit" class="btn btn-sm btn-success" data-aps-confirm="Send this campaign now to its selected audience?" aria-label="Send campaign">
                                                        <i class="fas fa-paper-plane"></i> <span class="d-none d-xl-inline">Send</span>
                                                    </button>
                                                </form>
                                            <?php endif; ?>
                                            <form action="<?= BASE_URL ?>/admin/marketing-campaigns/delete?id=<?= (int)$c['id'] ?>" method="POST" class="d-inline">
                                                <?= \App\Helpers\SecurityHelper::csrfField() ?>
                                                <button type="submit" class="btn btn-sm btn-outline-danger" data-aps-confirm="Delete this campaign? This removes the campaign record." aria-label="Delete campaign">
                                                    <i class="fas fa-trash"></i>
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
            <div class="px-3 py-2 border-top small text-muted d-flex justify-content-between flex-wrap gap-2">
                <span id="campaignCountNote"></span>
                <span>Tip: use <strong>View</strong> to review recipients/message before sending.</span>
            </div>
        </div>
    </div>
</div>

<script>
(function() {
    var search = document.getElementById('campaignSearch');
    var status = document.getElementById('campaignStatusFilter');
    var hideTests = document.getElementById('hideTestCampaigns');
    var rows = Array.prototype.slice.call(document.querySelectorAll('.campaign-row'));
    var note = document.getElementById('campaignCountNote');
    if (!rows.length) { if (note) note.textContent = ''; return; }

    function apply() {
        var q = (search && search.value || '').trim().toLowerCase();
        var st = (status && status.value || '').trim().toLowerCase();
        var hide = !!(hideTests && hideTests.checked);
        var shown = 0;
        rows.forEach(function(row) {
            var hay = (row.getAttribute('data-search') || '').toLowerCase();
            var rowStatus = (row.getAttribute('data-status') || '').toLowerCase();
            var isTest = row.getAttribute('data-test') === '1';
            var ok = true;
            if (q && hay.indexOf(q) === -1) ok = false;
            if (st && rowStatus !== st) ok = false;
            if (hide && isTest) ok = false;
            row.style.display = ok ? '' : 'none';
            if (ok) shown++;
        });
        if (note) note.textContent = 'Showing ' + shown + ' of ' + rows.length + ' campaigns' + (hide ? ' (test/probe rows hidden)' : '') + '.';
    }

    [search, status, hideTests].forEach(function(el) {
        if (!el) return;
        el.addEventListener('input', apply);
        el.addEventListener('change', apply);
    });
    apply();
})();
</script>

<?php
$content = ob_get_clean();
include APP_PATH . '/views/layouts/admin.php';
