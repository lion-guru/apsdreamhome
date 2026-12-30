<?php
$page_title = $page_title ?? 'Campaign Details';
$page_heading = $page_heading ?? 'Campaign Details';
$content = $content ?? '';
$campaign = $campaign ?? [];
$recipients = $recipients ?? [];
$status_breakdown = $status_breakdown ?? [];
ob_start();

$status = strtolower((string)($campaign['status'] ?? 'draft'));
$statusClass = ['draft' => 'secondary', 'sent' => 'success', 'scheduled' => 'info', 'sending' => 'warning', 'paused' => 'secondary', 'cancelled' => 'danger', 'failed' => 'danger'][$status] ?? 'secondary';
$statusLabel = ucfirst($status);
$type = ucfirst((string)($campaign['type'] ?? 'email'));
$createdAt = !empty($campaign['created_at']) ? date('M j, Y H:i', strtotime((string)$campaign['created_at'])) : '-';
$sentAt = !empty($campaign['sent_at']) ? date('M j, Y H:i', strtotime((string)$campaign['sent_at'])) : null;
$scheduledAt = !empty($campaign['scheduled_at']) ? date('M j, Y H:i', strtotime((string)$campaign['scheduled_at'])) : null;
$totalRecipients = (int)($campaign['total_recipients'] ?? count($recipients));
$delivered = (int)($campaign['delivered_count'] ?? 0);
$opened = (int)($campaign['opened_count'] ?? 0);
$clicked = (int)($campaign['clicked_count'] ?? 0);
$converted = (int)($campaign['converted_count'] ?? 0);
$openRate = $delivered > 0 ? round(($opened / $delivered) * 100, 1) : 0.0;
$clickRate = $delivered > 0 ? round(($clicked / $delivered) * 100, 1) : 0.0;
$conversionRate = $delivered > 0 ? round(($converted / $delivered) * 100, 1) : 0.0;
$filters = json_decode((string)($campaign['target_filters'] ?? '{}'), true);
$settings = is_array($filters['settings'] ?? null) ? $filters['settings'] : [];
$budgetAmount = (float)($settings['budget_amount'] ?? ($campaign['budget'] ?? 0));
$autoLaunch = !empty($settings['auto_launch']);
$trackConversions = !empty($settings['track_conversions']);
$notifyOnComplete = array_key_exists('notify_on_complete', $settings) ? !empty($settings['notify_on_complete']) : false;
$trackingReport = $tracking_report ?? ['events' => [], 'totals' => ['open' => 0, 'click' => 0, 'conversion' => 0], 'available' => false];
$trackingEvents = is_array($trackingReport['events'] ?? null) ? $trackingReport['events'] : [];
$trackingTotals = is_array($trackingReport['totals'] ?? null) ? $trackingReport['totals'] : ['open' => 0, 'click' => 0, 'conversion' => 0];
$trackingUnique = is_array($trackingReport['unique'] ?? null) ? $trackingReport['unique'] : ['open' => 0, 'click' => 0, 'conversion' => 0];
$lastTrackingLink = $_SESSION['last_tracking_link'] ?? null;
unset($_SESSION['last_tracking_link']);
?>

<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
        <div>
            <h2 class="mb-1"><?= htmlspecialchars((string)($campaign['name'] ?? 'Campaign')) ?></h2>
            <div class="text-muted small d-flex flex-wrap gap-2 align-items-center">
                <span class="badge bg-<?= $statusClass ?>"><?= htmlspecialchars($statusLabel) ?></span>
                <span><?= htmlspecialchars($type) ?> campaign</span>
                <span>Created: <?= htmlspecialchars($createdAt) ?></span>
                <?php if ($scheduledAt): ?><span>Scheduled: <?= htmlspecialchars($scheduledAt) ?></span><?php endif; ?>
                <?php if ($sentAt): ?><span>Sent: <?= htmlspecialchars($sentAt) ?></span><?php endif; ?>
            </div>
        </div>
        <div class="d-flex gap-2 flex-wrap">
            <a href="<?= BASE_URL ?>/admin/marketing-campaigns" class="btn btn-outline-secondary">
                <i class="fas fa-arrow-left me-1"></i> Back
            </a>
            <?php if ($status === 'draft'): ?>
                <form action="<?= BASE_URL ?>/admin/marketing-campaigns/send/<?= (int)($campaign['id'] ?? 0) ?>" method="POST" class="d-inline">
                    <?= \App\Helpers\SecurityHelper::csrfField() ?>
                    <button type="submit" class="btn btn-success" data-aps-confirm="Send this campaign now to the selected audience?">
                        <i class="fas fa-paper-plane me-1"></i> Send Now
                    </button>
                </form>
            <?php endif; ?>
        </div>
    </div>

    <?php if (is_array($lastTrackingLink) && !empty($lastTrackingLink['click_url'])): ?>
        <div class="alert alert-success border shadow-sm">
            <div class="fw-semibold mb-2"><i class="fas fa-link me-1"></i>Manual tracking links ready (recipient #<?= (int)($lastTrackingLink['recipient_id'] ?? 0) ?>)</div>
            <div class="small mb-1"><strong>Click URL:</strong> <code class="text-break"><?= htmlspecialchars((string)$lastTrackingLink['click_url']) ?></code></div>
            <div class="small mb-1"><strong>Conversion URL:</strong> <code class="text-break"><?= htmlspecialchars((string)$lastTrackingLink['convert_url']) ?></code></div>
            <div class="small mb-2"><strong>Open pixel URL:</strong> <code class="text-break"><?= htmlspecialchars((string)$lastTrackingLink['open_url']) ?></code></div>
            <div class="d-flex gap-2 flex-wrap">
                <button type="button" class="btn btn-sm btn-outline-primary js-copy-text" data-copy-text="<?= htmlspecialchars((string)$lastTrackingLink['click_url'], ENT_QUOTES, 'UTF-8') ?>">Copy click URL</button>
                <button type="button" class="btn btn-sm btn-outline-success js-copy-text" data-copy-text="<?= htmlspecialchars((string)$lastTrackingLink['convert_url'], ENT_QUOTES, 'UTF-8') ?>">Copy conversion URL</button>
                <button type="button" class="btn btn-sm btn-outline-secondary js-copy-text" data-copy-text="<?= htmlspecialchars((string)$lastTrackingLink['open_url'], ENT_QUOTES, 'UTF-8') ?>">Copy open URL</button>
            </div>
        </div>
    <?php endif; ?>

    <?php if ($status === 'draft'): ?>
        <div class="alert alert-warning border-0 shadow-sm">
            <strong>Draft mode:</strong> Review message and audience, then click <strong>Send Now</strong>. Sending will create recipients and dispatch according to current campaign logic.
        </div>
    <?php elseif ($status === 'sending'): ?>
        <div class="alert alert-info border-0 shadow-sm">
            <strong>Sending:</strong> Campaign is marked as sending. If it stays here too long, check recipients/logs.
        </div>
    <?php elseif ($status === 'sent'): ?>
        <div class="alert alert-success border-0 shadow-sm">
            <strong>Sent:</strong> Campaign dispatch completed. Review delivery/open/click stats below.
        </div>
    <?php endif; ?>

    <div class="row g-3 mb-4">
        <div class="col-md-6 col-xl">
            <div class="card border-0 shadow-sm h-100"><div class="card-body text-center">
                <p class="text-muted small mb-1">Recipients</p>
                <h3 class="mb-0"><?= number_format($totalRecipients) ?></h3>
            </div></div>
        </div>
        <div class="col-md-6 col-xl">
            <div class="card border-0 shadow-sm h-100"><div class="card-body text-center">
                <p class="text-muted small mb-1">Delivered</p>
                <h3 class="text-success mb-0"><?= number_format($delivered) ?></h3>
            </div></div>
        </div>
        <div class="col-md-4 col-xl">
            <div class="card border-0 shadow-sm h-100"><div class="card-body text-center">
                <p class="text-muted small mb-1">Opened</p>
                <h3 class="text-info mb-0"><?= number_format($opened) ?></h3>
                <small class="text-muted"><?= $openRate ?>% rate</small>
            </div></div>
        </div>
        <div class="col-md-4 col-xl">
            <div class="card border-0 shadow-sm h-100"><div class="card-body text-center">
                <p class="text-muted small mb-1">Clicked</p>
                <h3 class="text-warning mb-0"><?= number_format($clicked) ?></h3>
                <small class="text-muted"><?= $clickRate ?>% rate</small>
            </div></div>
        </div>
        <div class="col-md-4 col-xl">
            <div class="card border-0 shadow-sm h-100"><div class="card-body text-center">
                <p class="text-muted small mb-1">Conversions</p>
                <h3 class="text-primary mb-0"><?= number_format($converted) ?></h3>
                <small class="text-muted"><?= $conversionRate ?>% rate</small>
            </div></div>
        </div>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-lg-6">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-header py-3">
                    <h5 class="mb-0"><i class="fas fa-envelope-open-text me-2"></i>Message Preview</h5>
                </div>
                <div class="card-body aps-cp-card-body">
                    <?php if (!empty($campaign['subject'])): ?>
                        <div class="mb-2"><span class="text-muted small">Subject:</span><div class="fw-semibold"><?= htmlspecialchars((string)$campaign['subject']) ?></div></div>
                    <?php endif; ?>
                    <div class="text-muted small mb-2">Message body</div>
                    <pre class="bg-body-tertiary border p-3 rounded mb-0" style="white-space: pre-wrap; word-break: break-word;"><?= htmlspecialchars((string)($campaign['content'] ?? '')) ?></pre>

                    <hr>
                    <div class="small">
                        <div class="fw-semibold mb-2">Campaign settings</div>
                        <div class="d-flex flex-wrap gap-2 mb-2">
                            <span class="badge bg-light text-dark border">Budget: ₹<?= number_format($budgetAmount, 2) ?></span>
                            <span class="badge bg-<?= $autoLaunch ? 'success' : 'secondary' ?>">Auto-launch: <?= $autoLaunch ? 'ON' : 'OFF' ?></span>
                            <span class="badge bg-<?= $trackConversions ? 'success' : 'secondary' ?>">Track conversions: <?= $trackConversions ? 'ON' : 'OFF' ?></span>
                            <span class="badge bg-<?= $notifyOnComplete ? 'success' : 'secondary' ?>">Notify: <?= $notifyOnComplete ? 'ON' : 'OFF' ?></span>
                        </div>
                        <?php
                        $fb = is_array($settings['facebook_instagram'] ?? null) ? $settings['facebook_instagram'] : [];
                        $metaStatus = (string)($fb['status'] ?? '');
                        $metaNote = (string)($fb['note'] ?? '');
                        $isFbChannel = in_array(strtolower((string)($campaign['type'] ?? '')), ['facebook','instagram'], true);
                        ?>
                        <div class="text-muted">
                            Facebook/Instagram: <strong><?= $isFbChannel ? ($metaStatus === 'configured' ? 'Meta configured (publish attempt possible)' : 'Needs Meta connection to publish') : 'Optional channel (not used for this campaign)' ?></strong>.
                            <?= $metaStatus !== '' ? 'Status: ' . htmlspecialchars($metaStatus) . '. ' : '' ?>
                            <?= $metaNote !== '' ? htmlspecialchars($metaNote) : 'Setup: Meta Developer app -> FB Page/IG Business account -> Graph API token/permissions -> save in Social Media Integration/config.' ?>
                            Current working direct channels: Email/SMS/WhatsApp.
                        </div>
                        <?php if ($autoLaunch): ?><div class="text-muted mt-1">Auto-launch note: scheduler dry-run script ready (<code>scripts/run_due_campaigns.php</code>). Owner ko cron/Task Scheduler me <code>--execute</code> ke saath lagana hoga.</div><?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-lg-6">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-header py-3">
                    <h5 class="mb-0"><i class="fas fa-chart-pie me-2"></i>Recipient Status</h5>
                </div>
                <div class="card-body aps-cp-card-body">
                    <?php if (empty($status_breakdown)): ?>
                        <p class="text-muted mb-0">No recipients yet. For a draft campaign, this is normal until you send.</p>
                    <?php else: ?>
                        <?php foreach ($status_breakdown as $s => $count):
                            $count = (int)$count;
                            $pct = $totalRecipients > 0 ? round(($count / $totalRecipients) * 100, 1) : ($delivered > 0 ? round(($count / max(1, $delivered)) * 100, 1) : 0);
                            $bar = ['delivered' => 'success', 'sent' => 'info', 'opened' => 'primary', 'clicked' => 'warning', 'failed' => 'danger', 'bounced' => 'danger', 'unsubscribed' => 'secondary', 'pending' => 'secondary'][strtolower((string)$s)] ?? 'secondary';
                        ?>
                            <div class="d-flex justify-content-between mb-1 small">
                                <span><?= htmlspecialchars(ucfirst((string)$s)) ?></span>
                                <span><strong><?= $count ?></strong> (<?= $pct ?>%)</span>
                            </div>
                            <div class="progress mb-3" style="height:8px;">
                                <div class="progress-bar bg-<?= $bar ?>" style="width: <?= max(0, min(100, $pct)) ?>%"></div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <div class="card border-0 shadow-sm mb-4">
        <div class="card-header py-3 d-flex justify-content-between align-items-center gap-2 flex-wrap">
            <h5 class="mb-0"><i class="fas fa-bullseye me-2"></i>Conversion Tracking</h5>
            <span class="badge bg-<?= $trackConversions ? 'success' : 'secondary' ?>"><?= $trackConversions ? 'Enabled for this campaign' : 'Disabled for this campaign' ?></span>
        </div>
        <div class="card-body">
            <?php if (!$trackConversions): ?>
                <div class="text-muted small">Tracking is OFF for this campaign. Turn on "Track conversions" in campaign settings for new sends.</div>
            <?php else: ?>
                <div class="row g-3 mb-3">
                    <div class="col-md-4"><div class="border rounded p-3 bg-light"><div class="small text-muted">Tracked Opens (events)</div><div class="fw-bold fs-5"><?= number_format((int)($trackingTotals['open'] ?? 0)) ?></div><div class="small text-muted">Unique recipients: <?= number_format((int)($trackingUnique['open'] ?? 0)) ?></div></div></div>
                    <div class="col-md-4"><div class="border rounded p-3 bg-light"><div class="small text-muted">Tracked Clicks (events)</div><div class="fw-bold fs-5"><?= number_format((int)($trackingTotals['click'] ?? 0)) ?></div><div class="small text-muted">Unique recipients: <?= number_format((int)($trackingUnique['click'] ?? 0)) ?></div></div></div>
                    <div class="col-md-4"><div class="border rounded p-3 bg-light"><div class="small text-muted">Tracked Conversions (events)</div><div class="fw-bold fs-5"><?= number_format((int)($trackingTotals['conversion'] ?? 0)) ?></div><div class="small text-muted">Unique recipients: <?= number_format((int)($trackingUnique['conversion'] ?? 0)) ?></div></div></div>
                </div>
                <?php if (empty($trackingReport['available'])): ?>
                    <div class="alert alert-warning small mb-0">
                        Tracking tables/columns not found yet. Migration file ready: <code>database/migrations/add_marketing_campaign_conversion_tracking_20261230.php</code>.
                        Run only after explicit owner confirmation. Until then, new sends cannot attach tracking tokens/events.
                    </div>
                <?php else: ?>
                    <div class="small text-muted mb-2">
                        Tracking links are added automatically on new sends when tracking is ON. Conversion endpoint (manual use): <code><?= htmlspecialchars(rtrim((string)BASE_URL, '/')) ?>/track/campaign/convert/{recipient_token}?url=<?= htmlspecialchars(rtrim((string)BASE_URL, '/')) ?>/contact</code>
                    </div>
                    <form method="POST" action="<?= BASE_URL ?>/admin/marketing-campaigns/<?= (int)($campaign['id'] ?? 0) ?>/tracking-link" class="row g-2 align-items-end mb-3 border rounded p-2 bg-body-tertiary">
                        <?= \App\Helpers\SecurityHelper::csrfField() ?>
                        <div class="col-md-3">
                            <label class="form-label small mb-1">Recipient name</label>
                            <input type="text" name="recipient_name" class="form-control form-control-sm" placeholder="Manual / WhatsApp lead">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label small mb-1">Contact (phone/email)</label>
                            <input type="text" name="recipient_contact" class="form-control form-control-sm" placeholder="98xxxx / email">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label small mb-1">Channel</label>
                            <select name="recipient_channel" class="form-select form-select-sm">
                                <option value="manual">manual</option>
                                <option value="whatsapp">whatsapp</option>
                                <option value="sms">sms</option>
                                <option value="email">email</option>
                                <option value="facebook">facebook</option>
                                <option value="instagram">instagram</option>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <button type="submit" class="btn btn-sm btn-outline-primary w-100"><i class="fas fa-link me-1"></i>Create tracked link</button>
                        </div>
                        <div class="col-12 small text-muted">Manual/WhatsApp use: create a tracked recipient, then copy the conversion/click URL from recipients table.</div>
                    </form>
                    <div class="table-responsive" style="max-height:280px; overflow:auto;">
                        <table class="table table-sm mb-0 align-middle">
                            <thead class="table-light"><tr><th>Time</th><th>Event</th><th>Recipient</th><th>Channel</th><th>Target</th></tr></thead>
                            <tbody>
                                <?php if (empty($trackingEvents)): ?>
                                    <tr><td colspan="5" class="text-muted text-center py-3">No tracking events yet.</td></tr>
                                <?php else: foreach ($trackingEvents as $ev): ?>
                                    <tr>
                                        <td><small><?= htmlspecialchars((string)($ev['created_at'] ?? '')) ?></small></td>
                                        <td><span class="badge bg-light text-dark border"><?= htmlspecialchars((string)($ev['event_type'] ?? '')) ?></span></td>
                                        <td><small><?= htmlspecialchars((string)($ev['recipient_name'] ?? $ev['email'] ?? $ev['phone'] ?? ('#' . ($ev['recipient_id'] ?? '')))) ?></small></td>
                                        <td><small><?= htmlspecialchars((string)($ev['channel'] ?? '-')) ?></small></td>
                                        <td><small class="text-break"><?= htmlspecialchars((string)($ev['target_url'] ?? '')) ?></small></td>
                                    </tr>
                                <?php endforeach; endif; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            <?php endif; ?>
        </div>
    </div>

    <div class="card border-0 shadow-sm">
        <div class="card-header py-3 d-flex justify-content-between align-items-center gap-2 flex-wrap">
            <h5 class="mb-0"><i class="fas fa-list me-2"></i>Recipients (<?= count($recipients) ?> shown)</h5>
            <small class="text-muted">Showing latest loaded recipients from campaign service.</small>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-sm mb-0 align-middle">
                    <thead class="table-light">
                        <tr>
                            <th scope="col">Name</th>
                            <th scope="col">Contact</th>
                            <th scope="col">Channel</th>
                            <th scope="col">Status</th>
                            <th scope="col">Delivered At</th>
                            <th scope="col">Tracking</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($recipients)): ?>
                            <tr><td colspan="6" class="text-center text-muted py-4">No recipients yet.</td></tr>
                        <?php else: ?>
                            <?php foreach ($recipients as $r):
                                $rs = strtolower((string)($r['status'] ?? 'pending'));
                                $rClass = ['delivered' => 'success', 'sent' => 'info', 'opened' => 'primary', 'clicked' => 'warning', 'failed' => 'danger', 'bounced' => 'danger', 'unsubscribed' => 'secondary', 'pending' => 'secondary'][$rs] ?? 'secondary';
                                $token = trim((string)($r['tracking_token'] ?? ''));
                                $convAt = (string)($r['converted_at'] ?? '');
                                $clickCount = (int)($r['click_count'] ?? 0);
                                $convertUrl = $token !== '' ? (rtrim((string)BASE_URL, '/') . '/track/campaign/convert/' . rawurlencode($token) . '?url=' . rawurlencode(rtrim((string)BASE_URL, '/') . '/contact')) : '';
                            ?>
                                <tr>
                                    <td><?= htmlspecialchars((string)($r['name'] ?? 'Unknown')) ?></td>
                                    <td><small class="text-break"><?= htmlspecialchars((string)($r['email'] ?? $r['phone'] ?? 'N/A')) ?></small></td>
                                    <td><span class="badge bg-light text-dark border"><?= htmlspecialchars((string)($r['channel'] ?? '-')) ?></span></td>
                                    <td><span class="badge bg-<?= $rClass ?>"><?= htmlspecialchars(ucfirst($rs)) ?></span></td>
                                    <td><small><?= !empty($r['delivered_at']) ? htmlspecialchars(date('M j, Y H:i', strtotime((string)$r['delivered_at']))) : '-' ?></small></td>
                                    <td>
                                        <?php if ($token === ''): ?>
                                            <small class="text-muted">-</small>
                                        <?php else: ?>
                                            <div class="d-flex flex-column gap-1">
                                                <small class="text-muted">Clicks: <?= $clickCount ?><?= $convAt !== '' ? ' · Converted' : '' ?></small>
                                                <div class="d-flex gap-1 flex-wrap">
                                                    <button type="button" class="btn btn-outline-primary btn-sm py-0 px-2 js-copy-text" data-copy-text="<?= htmlspecialchars(rtrim((string)BASE_URL, '/') . '/track/campaign/click/' . rawurlencode($token) . '?url=' . rawurlencode(rtrim((string)BASE_URL, '/') . '/contact'), ENT_QUOTES, 'UTF-8') ?>" style="width:max-content;">Copy click</button>
                                                    <button type="button" class="btn btn-outline-secondary btn-sm py-0 px-2 js-copy-text" data-copy-text="<?= htmlspecialchars($convertUrl, ENT_QUOTES, 'UTF-8') ?>" style="width:max-content;">Copy convert</button>
                                                </div>
                                                <?php if ($convAt === ''): ?>
                                                    <form method="POST" action="<?= BASE_URL ?>/admin/marketing-campaigns/<?= (int)($campaign['id'] ?? 0) ?>/mark-converted" class="d-inline">
                                                        <?= \App\Helpers\SecurityHelper::csrfField() ?>
                                                        <input type="hidden" name="recipient_id" value="<?= (int)($r['id'] ?? 0) ?>">
                                                        <button type="submit" class="btn btn-outline-success btn-sm py-0 px-2" style="width:max-content;" data-aps-confirm="Mark this recipient as converted?">Mark converted</button>
                                                    </form>
                                                <?php endif; ?>
                                            </div>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('click', async function (e) {
    const btn = e.target.closest('.js-copy-text');
    if (!btn) return;
    const text = btn.getAttribute('data-copy-text') || '';
    if (!text) return;
    try {
        await navigator.clipboard.writeText(text);
        const old = btn.textContent;
        btn.textContent = 'Copied';
        setTimeout(() => { btn.textContent = old; }, 1200);
    } catch (err) {
        window.prompt('Copy link:', text);
    }
});
</script>

<?php
$content = ob_get_clean();
include APP_PATH . '/views/layouts/admin.php';
