<?php
$settings = $settings ?? [];
$stats = $stats ?? [];
$recent = $recent ?? [];
$enabled = !empty($settings['enabled']);
$channels = array_filter(explode(',', (string)($settings['channels'] ?? 'sms,whatsapp')));
$cap = (int)($settings['daily_cap'] ?? 300);
$sentToday = (int)($stats['sent_today'] ?? 0);
$pct = $cap > 0 ? min(100, (int)round($sentToday * 100 / $cap)) : 0;
?>
<div class="container-fluid px-4 py-3">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <div>
            <h2 class="h4 mb-1"><i class="fas fa-robot me-2 text-success"></i>Auto Outreach</h2>
            <p class="text-muted mb-0 small">Apni jaan-pehchaan wali leads/customer ko dheere-dheere, apni limit me message karein.</p>
        </div>
        <span class="badge bg-<?= $enabled ? 'success' : 'secondary' ?>">
            <?= $enabled ? 'ON' : 'OFF' ?>
        </span>
    </div>

    <?php if (!empty($flash_success)): ?>
        <div class="alert alert-success alert-dismissible fade show" role="status"><?= htmlspecialchars((string)$flash_success) ?><button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button></div>
    <?php endif; ?>
    <?php if (!empty($flash_error)): ?>
        <div class="alert alert-danger alert-dismissible fade show" role="status"><?= htmlspecialchars((string)$flash_error) ?><button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button></div>
    <?php endif; ?>

    <div class="alert alert-warning small">
        <strong>Sachchi jaankari:</strong> Personal Jio/Airtel number se SMS/call bhejne ka koi public API nahi hai.
        Ye system aapke liye <em>queue aur pace</em> banata hai — sandesh existing service providers ke through jate hain.
        Customer ko aapka number dikhana provider ke <em>caller-ID masking</em> par depend karta hai (verify required).
        Live bhejna abhi band hai (<code>dry-run</code>); owner ke opt-in ke baad chalega.
    </div>

    <div class="row g-3">
        <div class="col-lg-5">
            <div class="card shadow-sm h-100">
                <div class="card-header bg-white"><h3 class="h6 mb-0">Settings &amp; consent</h3></div>
                <div class="card-body">
                    <form method="POST" action="<?= BASE_URL ?>/user/autopilot/settings">
                        <?= \App\Helpers\SecurityHelper::csrfField() ?>
                        <div class="form-check form-switch mb-3">
                            <input class="form-check-input" type="checkbox" id="apEnabled" name="enabled" value="1" <?= $enabled ? 'checked' : '' ?>>
                            <label class="form-check-label" for="apEnabled">Auto outreach ON</label>
                        </div>
                        <div class="form-check mb-3">
                            <input class="form-check-input" type="checkbox" id="apConsent" name="consent" value="1">
                            <label class="form-check-label small" for="apConsent">Main confirm karta hoon ki apni leads/customers ko SMS/WhatsApp bhejne ka mujhe adhikaar hai (consent)</label>
                        </div>

                        <div class="mb-3">
                            <label class="form-label small" for="apChannels">Channels</label>
                            <div>
                                <?php foreach (['sms' => 'SMS', 'whatsapp' => 'WhatsApp', 'call' => 'Call (owner-gated)'] as $k => $label): ?>
                                    <div class="form-check form-check-inline">
                                        <input class="form-check-input" type="checkbox" name="channels[]" value="<?= $k ?>" id="apCh<?= $k ?>" <?= in_array($k, $channels, true) ? 'checked' : '' ?>>
                                        <label class="form-check-label small" for="apCh<?= $k ?>"><?= $label ?></label>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>

                        <div class="row g-2">
                            <div class="col-6">
                                <label for="apDaily" class="form-label small">Daily cap (max 500)</label>
                                <input type="number" class="form-control form-control-sm" id="apDaily" name="daily_cap" min="1" max="500" value="<?= (int)($settings['daily_cap'] ?? 300) ?>">
                            </div>
                            <div class="col-6">
                                <label for="apHour" class="form-label small">Hourly cap (max 60)</label>
                                <input type="number" class="form-control form-control-sm" id="apHour" name="hourly_cap" min="1" max="60" value="<?= (int)($settings['hourly_cap'] ?? 20) ?>">
                            </div>
                            <div class="col-6">
                                <label for="apPace" class="form-label small">Pace (seconds apart)</label>
                                <input type="number" class="form-control form-control-sm" id="apPace" name="pace_seconds" min="5" max="3600" value="<?= (int)($settings['pace_seconds'] ?? 30) ?>">
                            </div>
                            <div class="col-3">
                                <label for="apQuietS" class="form-label small">Quiet from</label>
                                <input type="time" class="form-control form-control-sm" id="apQuietS" name="quiet_start" value="<?= htmlspecialchars((string)($settings['quiet_start'] ?? '21:00')) ?>">
                            </div>
                            <div class="col-3">
                                <label for="apQuietE" class="form-label small">Quiet to</label>
                                <input type="time" class="form-control form-control-sm" id="apQuietE" name="quiet_end" value="<?= htmlspecialchars((string)($settings['quiet_end'] ?? '08:00')) ?>">
                            </div>
                        </div>
                        <button type="submit" class="btn btn-success btn-sm mt-3 w-100"><i class="fas fa-save me-1"></i>Save settings</button>
                    </form>
                </div>
            </div>
        </div>

        <div class="col-lg-7">
            <div class="card shadow-sm mb-3">
                <div class="card-header bg-white"><h3 class="h6 mb-0">Today's usage</h3></div>
                <div class="card-body">
                    <div class="d-flex justify-content-between small mb-1">
                        <span><?= $sentToday ?> sent</span><span><?= $cap ?> cap</span>
                    </div>
                    <div class="progress" style="height:8px">
                        <div class="progress-bar bg-success" role="progressbar" style="width:<?= $pct ?>%" aria-valuenow="<?= $pct ?>" aria-valuemin="0" aria-valuemax="100"></div>
                    </div>
                    <div class="row text-center mt-3">
                        <div class="col"><div class="h5 mb-0"><?= (int)($stats['queued'] ?? 0) ?></div><div class="small text-muted">Queued</div></div>
                        <div class="col"><div class="h5 mb-0 <?= (int)($stats['failed'] ?? 0) > 0 ? 'text-danger' : 'text-muted' ?>"><?= (int)($stats['failed'] ?? 0) ?></div><div class="small text-muted">Failed/skipped</div></div>
                        <div class="col"><div class="h5 mb-0"><?= (int)($stats['by_channel']['sms'] ?? 0) ?></div><div class="small text-muted">SMS</div></div>
                        <div class="col"><div class="h5 mb-0"><?= (int)($stats['by_channel']['whatsapp'] ?? 0) ?></div><div class="small text-muted">WhatsApp</div></div>
                    </div>
                </div>
            </div>

            <div class="card shadow-sm">
                <div class="card-header bg-white"><h3 class="h6 mb-0">Add one outreach</h3></div>
                <div class="card-body">
                    <form method="POST" action="<?= BASE_URL ?>/user/autopilot/enqueue">
                        <?= \App\Helpers\SecurityHelper::csrfField() ?>
                        <div class="row g-2">
                            <div class="col-md-3">
                                <label for="apLead" class="form-label small">Lead ID (optional)</label>
                                <input type="number" class="form-control form-control-sm" id="apLead" name="lead_id" min="0" value="0">
                            </div>
                            <div class="col-md-4">
                                <label for="apPhone" class="form-label small">Phone</label>
                                <input type="tel" class="form-control form-control-sm" id="apPhone" name="phone" required placeholder="10-digit mobile">
                            </div>
                            <div class="col-md-3">
                                <label for="apChannel" class="form-label small">Channel</label>
                                <select class="form-select form-select-sm" id="apChannel" name="channel">
                                    <option value="sms">SMS</option>
                                    <option value="whatsapp">WhatsApp</option>
                                    <option value="call">Call (gated)</option>
                                </select>
                            </div>
                            <div class="col-md-2 d-flex align-items-end">
                                <button type="submit" class="btn btn-primary btn-sm w-100"><i class="fas fa-plus me-1"></i>Queue</button>
                            </div>
                            <div class="col-12">
                                <label for="apMsg" class="form-label small">Message</label>
                                <textarea class="form-control form-control-sm" id="apMsg" name="message" rows="2" maxlength="500" required placeholder="Namaste! Aapki site visit confirm karna chahte hain..."></textarea>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <div class="card shadow-sm mt-3">
        <div class="card-header bg-white"><h3 class="h6 mb-0">Recent queue</h3></div>
        <div class="card-body p-0 table-responsive">
            <table class="table table-sm mb-0">
                <thead><tr><th>ID</th><th>Phone</th><th>Channel</th><th>Status</th><th>Scheduled</th><th>Sent</th><th>Note</th></tr></thead>
                <tbody>
                <?php if (!$recent): ?>
                    <tr><td colspan="7" class="text-center text-muted small py-3">Abhi koi item queue me nahi hai.</td></tr>
                <?php else: foreach ($recent as $r): ?>
                    <tr>
                        <td><?= (int)$r['id'] ?></td>
                        <td><?= htmlspecialchars((string)$r['phone']) ?></td>
                        <td><?= htmlspecialchars((string)$r['channel']) ?></td>
                        <td><span class="badge bg-<?= $r['status'] === 'sent' ? 'success' : ($r['status'] === 'failed' || $r['status'] === 'skipped' ? 'danger' : 'secondary') ?>"><?= htmlspecialchars((string)$r['status']) ?></span></td>
                        <td class="small"><?= htmlspecialchars((string)($r['scheduled_at'] ?? '')) ?></td>
                        <td class="small"><?= htmlspecialchars((string)($r['sent_at'] ?? '')) ?></td>
                        <td class="small"><?= htmlspecialchars(mb_substr((string)($r['error'] ?? ''), 0, 60)) ?></td>
                    </tr>
                <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
