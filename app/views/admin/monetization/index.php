<?php
$fields = $fields ?? [];
$selectOptions = $select_options ?? [];
$values = $values ?? [];
$csrf = htmlspecialchars((string) ($_SESSION['csrf_token'] ?? ''), ENT_QUOTES, 'UTF-8');
$base = defined('BASE_URL') ? rtrim((string) BASE_URL, '/') : '';
$esc = static fn($v): string => htmlspecialchars((string) ($v ?? ''), ENT_QUOTES, 'UTF-8');
$saved = $saved ?? null;
$error = $error ?? null;
?>
<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-4">
        <div>
            <h4 class="mb-1"><i class="fas fa-coins me-2 text-primary"></i>Monetization Policy (Owner-Configured)</h4>
            <p class="text-muted mb-0">Research-backed suggestions are shown for decision support only. <strong>No number is active until owner saves it.</strong> Wrong numbers can create money/legal/tax risk.</p>
        </div>
        <span class="badge bg-warning text-dark fs-6">Owner decision required</span>
    </div>

    <?php if ($saved): ?><div class="alert alert-success"><?= $esc($saved) ?></div><?php endif; ?>
    <?php if ($error): ?><div class="alert alert-danger"><?= $esc($error) ?></div><?php endif; ?>

    <div class="alert alert-info border-0 shadow-sm">
        <strong>How to use:</strong> review suggestion ranges below, confirm with owner/CA/legal, then enter final numbers and Save. Leave blank to keep <strong>Not configured</strong>. The system will not invent or auto-apply money values.
    </div>

    <div class="row g-4">
        <div class="col-lg-7">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white"><strong>Owner-confirmed values</strong> <span class="text-muted small">(saved in settings)</span></div>
                <div class="card-body">
                    <form method="POST" action="<?= $esc($base) ?>/admin/monetization/save">
                        <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
                        <?php foreach ($fields as $key => $meta): ?>
                            <?php $val = $values[$key] ?? null; $type = $meta['type'] ?? 'text'; ?>
                            <div class="mb-3 border-bottom pb-3">
                                <label class="form-label fw-semibold"><?= $esc($meta['label']) ?></label>
                                <?php if ($type === 'select'): ?>
                                    <select class="form-select" name="<?= $esc($key) ?>">
                                        <?php foreach (($selectOptions[$key] ?? ['' => 'Not configured']) as $optVal => $optLabel): ?>
                                            <option value="<?= $esc($optVal) ?>" <?= ((string)($val ?? '') === (string)$optVal) ? 'selected' : '' ?>><?= $esc($optLabel) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                <?php else: ?>
                                    <div class="input-group">
                                        <input class="form-control" name="<?= $esc($key) ?>" value="<?= $esc($val ?? '') ?>" placeholder="Not configured" inputmode="decimal">
                                        <?php if (!empty($meta['suffix'])): ?><span class="input-group-text"><?= $esc($meta['suffix']) ?></span><?php endif; ?>
                                    </div>
                                <?php endif; ?>
                                <div class="small text-muted mt-1"><?= $esc($meta['note']) ?></div>
                                <div class="small mt-1"><span class="badge bg-light text-dark border">Suggestion (not applied)</span> <?= $esc($meta['suggested']) ?></div>
                                <div class="small mt-1">Current: <?php if ($val === null || $val === ''): ?><span class="badge bg-secondary">Not configured</span><?php else: ?><span class="badge bg-success">Configured: <?= $esc($val) ?></span><?php endif; ?></div>
                            </div>
                        <?php endforeach; ?>
                        <div class="d-flex gap-2">
                            <button type="submit" class="btn btn-primary"><i class="fas fa-save me-1"></i>Save owner-confirmed values</button>
                            <a class="btn btn-outline-secondary" href="<?= $esc($base) ?>/admin/monetization">Reset form</a>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <div class="col-lg-5">
            <div class="card border-0 shadow-sm mb-4">
                <div class="card-header bg-white"><strong>AI Monetization Advisor (suggestions only)</strong></div>
                <div class="card-body small">
                    <p class="text-muted">This is a rule-based advisor for planning. It does <strong>not</strong> move money, does not apply settings, and is <strong>not</strong> tax/legal advice.</p>
                    <ul class="mb-2">
                        <li><strong>Rental:</strong> start with <code>percent_of_collected_rent</code> + 8% pilot, monthly payout, min payout INR 500. Revisit after 30 rentals.</li>
                        <li><strong>Ads:</strong> start with CPM INR 50 / CPC INR 10 pilot floors, 60% partner share, monthly settlement. Require manual review for refunds.</li>
                        <li><strong>GST:</strong> keep GST field empty until CA confirms registration/applicability; common service rate is 18% but do not assume.</li>
                        <li><strong>Refund:</strong> default manual review; auto only duplicate/system-failed payments. No refund after service delivered unless owner policy says so.</li>
                    </ul>
                    <div class="alert alert-warning mb-0"><strong>Decision rule:</strong> if a number is not owner-confirmed, keep it <em>Not configured</em> and block money calculation/display as final.</div>
                </div>
            </div>

            <div class="card border-0 shadow-sm mb-4">
                <div class="card-header bg-white"><strong>End-to-end workflow (suggested)</strong></div>
                <div class="card-body small">
                    <ol class="mb-0">
                        <li><strong>Owner confirms numbers</strong> (commission/ad-share/GST/CPM/CPC/min payout/refund) with CA/legal.</li>
                        <li><strong>Admin saves config</strong> here. System shows configured values; unconfigured remains blocked.</li>
                        <li><strong>Rental flow:</strong> listing approved -> rent recorded -> commission computed only if rate configured -> owner share shown as report -> payout request/manual approval -> receipt/audit.</li>
                        <li><strong>Ads flow:</strong> campaign booked -> impression/click logs verified -> gross/net calculated -> platform share + partner share -> GST as confirmed -> payout after min threshold/cycle.</li>
                        <li><strong>Refund flow:</strong> request logged -> reason checked (duplicate/failure/service not delivered) -> admin approval -> refund entry + audit -> no silent wallet/ledger mutation.</li>
                        <li><strong>Review:</strong> monthly report of collected rent, commission, payouts, refunds, GST liability; adjust numbers only by owner decision.</li>
                    </ol>
                </div>
            </div>

            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white"><strong>Research notes (market-practice bands)</strong></div>
                <div class="card-body small text-muted">
                    <p class="mb-2">These are orientation bands for Indian real-estate/rental/platform businesses (common market practice). They are <strong>not live web quotes</strong> and <strong>not legal/tax advice</strong>. Owner/CA must confirm before use.</p>
                    <table class="table table-sm mb-0">
                        <tr><th>Item</th><th>Suggestion band</th><th>Risk note</th></tr>
                        <tr><td>Rental commission</td><td>5-10% of collected rent</td><td>Low trust if too high; low margin if too low.</td></tr>
                        <tr><td>Ad revenue share</td><td>50-70% to partner</td><td>Define gross vs net before promising.</td></tr>
                        <tr><td>Min payout</td><td>INR 500-2000</td><td>Too high delays trust; too low increases ops cost.</td></tr>
                        <tr><td>GST</td><td>18% common service rate</td><td>Confirm applicability with CA.</td></tr>
                        <tr><td>CPM</td><td>INR 30-150 pilot</td><td>Depends on locality/inventory/season.</td></tr>
                        <tr><td>CPC</td><td>INR 5-30 pilot</td><td>Needs click-quality checks.</td></tr>
                        <tr><td>Refund window</td><td>7-15 days / manual review</td><td>Must match written terms.</td></tr>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
