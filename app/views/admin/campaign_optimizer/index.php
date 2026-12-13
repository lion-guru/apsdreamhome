<?php
/** Campaign Optimizer — read-only cross-campaign performance report (#16). */
$errors = $errors ?? [];
$totals = $totals ?? ['campaigns' => 0, 'sent' => 0, 'opened' => 0, 'clicked' => 0];
$leaderboard = $leaderboard ?? [];
$bestSubjects = $bestSubjects ?? [];
$byHour = $byHour ?? [];
$byWeekday = $byWeekday ?? [];
$dripSteps = $dripSteps ?? [];
$variantCampaigns = $variantCampaigns ?? [];
$minSends = (int) ($minSends ?? 30);
$esc = static fn ($value): string => htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
$fmtRate = static function ($rate): string {
    return $rate === null ? '—' : number_format((float) $rate, 1) . '%';
};
$overallOpen = ($totals['sent'] ?? 0) > 0 ? round(100.0 * $totals['opened'] / $totals['sent'], 1) : null;
$overallClick = ($totals['sent'] ?? 0) > 0 ? round(100.0 * $totals['clicked'] / $totals['sent'], 1) : null;
$weekdayLabels = [1 => 'Sunday', 2 => 'Monday', 3 => 'Tuesday', 4 => 'Wednesday', 5 => 'Thursday', 6 => 'Friday', 7 => 'Saturday'];
?>
<div class="container-fluid py-4">
    <div class="mb-4">
        <h4 class="mb-1"><i class="fas fa-chart-line me-2 text-primary"></i>Campaign Optimizer</h4>
        <p class="text-muted mb-0">Read-only cross-campaign report computed live from recipient timestamps. Nothing is sent, promoted or changed from here — winner suggestions are advisory and selection stays manual.</p>
    </div>

    <?php foreach ($errors as $section => $msg): ?>
        <div class="alert alert-warning"><?= $esc($section) ?> data unavailable: <?= $esc($msg) ?></div>
    <?php endforeach; ?>

    <div class="row g-3 mb-4">
        <div class="col-md-3"><div class="card h-100"><div class="card-body text-center">
            <h3><?= (int) $totals['campaigns'] ?></h3><small class="text-muted">Marketing campaigns</small>
        </div></div></div>
        <div class="col-md-3"><div class="card h-100"><div class="card-body text-center">
            <h3><?= (int) $totals['sent'] ?></h3><small class="text-muted">Emails sent (timestamped)</small>
        </div></div></div>
        <div class="col-md-3"><div class="card h-100"><div class="card-body text-center">
            <h3><?= $fmtRate($overallOpen) ?></h3><small class="text-muted">Overall open rate (<?= (int) $totals['opened'] ?> opened)</small>
        </div></div></div>
        <div class="col-md-3"><div class="card h-100"><div class="card-body text-center">
            <h3><?= $fmtRate($overallClick) ?></h3><small class="text-muted">Overall click rate (<?= (int) $totals['clicked'] ?> clicked)</small>
        </div></div></div>
    </div>

    <?php if ((int) $totals['sent'] === 0): ?>
        <div class="alert alert-info">No timestamped sends recorded yet — leaderboard, subject and send-time sections populate after campaigns actually send. Drip variant stats below use the drip log.</div>
    <?php endif; ?>

    <div class="card mb-4"><div class="card-header fw-bold">Campaign Leaderboard (by sends)</div>
        <div class="table-responsive"><table class="table table-hover mb-0 aps-mcards">
            <thead><tr><th scope="col">Campaign</th><th scope="col">Subject</th><th scope="col">Status</th><th scope="col" class="text-end">Sent</th><th scope="col" class="text-end">Opened</th><th scope="col" class="text-end">Open %</th><th scope="col" class="text-end">Clicked</th><th scope="col" class="text-end">Click %</th></tr></thead>
            <tbody>
            <?php foreach ($leaderboard as $row): ?>
                <tr>
                    <td class="fw-bold" data-label="Campaign"><?= $esc($row['name'] ?? '') ?></td>
                    <td data-label="Subject"><small><?= $esc(mb_strimwidth((string) ($row['subject'] ?? ''), 0, 60, '…')) ?></small></td>
                    <td data-label="Status"><span class="badge bg-secondary"><?= $esc($row['status'] ?? '') ?></span></td>
                    <td class="text-end" data-label="Sent"><?= (int) ($row['sent'] ?? 0) ?></td>
                    <td class="text-end" data-label="Opened"><?= (int) ($row['opened'] ?? 0) ?></td>
                    <td class="text-end" data-label="Open %"><?= $fmtRate($row['open_rate'] ?? null) ?></td>
                    <td class="text-end" data-label="Clicked"><?= (int) ($row['clicked'] ?? 0) ?></td>
                    <td class="text-end" data-label="Click %"><?= $fmtRate($row['click_rate'] ?? null) ?></td>
                </tr>
            <?php endforeach; ?>
            <?php if (empty($leaderboard)): ?>
                <tr><td colspan="8" class="text-center text-muted">No marketing campaigns yet.</td></tr>
            <?php endif; ?>
            </tbody>
        </table></div>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-lg-6"><div class="card h-100"><div class="card-header fw-bold">Best Subject Lines (by opens)</div>
            <div class="table-responsive"><table class="table table-hover mb-0">
                <thead><tr><th scope="col">Subject</th><th scope="col" class="text-end">Sent</th><th scope="col" class="text-end">Opened</th><th scope="col" class="text-end">Open %</th></tr></thead>
                <tbody>
                <?php foreach ($bestSubjects as $row): ?>
                    <tr>
                        <td><small><?= $esc(mb_strimwidth((string) ($row['subject'] ?? ''), 0, 70, '…')) ?></small></td>
                        <td class="text-end"><?= (int) ($row['sent'] ?? 0) ?></td>
                        <td class="text-end"><?= (int) ($row['opened'] ?? 0) ?></td>
                        <td class="text-end"><?= $fmtRate($row['open_rate'] ?? null) ?></td>
                    </tr>
                <?php endforeach; ?>
                <?php if (empty($bestSubjects)): ?>
                    <tr><td colspan="4" class="text-center text-muted">No sent campaigns with subject lines yet.</td></tr>
                <?php endif; ?>
                </tbody>
            </table></div>
        </div></div>

        <div class="col-lg-6"><div class="card h-100"><div class="card-header fw-bold">Drip Variant Suggestions (manual selection)</div>
            <div class="card-body p-0">
            <?php if (empty($variantCampaigns)): ?>
                <p class="text-muted p-3 mb-0">No A/B-test drip campaigns configured. Enable A/B on a drip campaign to see per-variant results here.</p>
            <?php else: foreach ($variantCampaigns as $vc): ?>
                <div class="p-3 border-bottom">
                    <strong><?= $esc($vc['name']) ?></strong> <small class="text-muted">(<?= (int) $vc['total_sent'] ?> sends total)</small>
                    <table class="table table-sm mt-2 mb-1">
                        <thead><tr><th scope="col">Variant</th><th scope="col" class="text-end">Sent</th><th scope="col" class="text-end">Opened</th><th scope="col" class="text-end">Open %</th><th scope="col" class="text-end">Clicked</th></tr></thead>
                        <tbody>
                        <?php foreach ($vc['variants'] as $v): ?>
                            <tr>
                                <td><?= $esc(((string) ($v['variant'] ?? '')) !== '' ? $v['variant'] : '(base)') ?></td>
                                <td class="text-end"><?= (int) $v['sent'] ?></td>
                                <td class="text-end"><?= (int) ($v['opened'] ?? 0) ?></td>
                                <td class="text-end"><?= $fmtRate($v['open_rate'] ?? null) ?></td>
                                <td class="text-end"><?= (int) ($v['clicked'] ?? 0) ?></td>
                            </tr>
                        <?php endforeach; ?>
                        <?php if (empty($vc['variants'])): ?>
                            <tr><td colspan="5" class="text-center text-muted">No sends recorded for this campaign yet.</td></tr>
                        <?php endif; ?>
                        </tbody>
                    </table>
                    <?php if (!empty($vc['suggestion'])): ?>
                        <div class="alert alert-success py-2 mb-0"><strong>Suggestion:</strong> <?= $esc($vc['suggestion']) ?></div>
                    <?php else: ?>
                        <small class="text-muted">No suggestion yet — needs at least <?= $minSends ?> total sends and a clear open-rate lead. Winner selection stays manual.</small>
                    <?php endif; ?>
                </div>
            <?php endforeach; endif; ?>
            </div>
        </div></div>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-lg-6"><div class="card h-100"><div class="card-header fw-bold">Opens by Send Hour</div>
            <div class="table-responsive"><table class="table table-hover mb-0">
                <thead><tr><th scope="col">Hour</th><th scope="col" class="text-end">Sent</th><th scope="col" class="text-end">Opened</th><th scope="col" class="text-end">Open %</th></tr></thead>
                <tbody>
                <?php for ($h = 0; $h < 24; $h++): $b = $byHour[$h] ?? null; ?>
                    <tr>
                        <td><?= sprintf('%02d:00', $h) ?></td>
                        <td class="text-end"><?= $b ? (int) $b['sent'] : 0 ?></td>
                        <td class="text-end"><?= $b ? (int) $b['opened'] : 0 ?></td>
                        <td class="text-end"><?= $fmtRate($b && $b['sent'] > 0 ? round(100.0 * $b['opened'] / $b['sent'], 1) : null) ?></td>
                    </tr>
                <?php endfor; ?>
                </tbody>
            </table></div>
        </div></div>

        <div class="col-lg-6"><div class="card h-100"><div class="card-header fw-bold">Opens by Send Weekday</div>
            <div class="table-responsive"><table class="table table-hover mb-0">
                <thead><tr><th scope="col">Weekday</th><th scope="col" class="text-end">Sent</th><th scope="col" class="text-end">Opened</th><th scope="col" class="text-end">Open %</th></tr></thead>
                <tbody>
                <?php for ($d = 1; $d <= 7; $d++): $b = $byWeekday[$d] ?? null; ?>
                    <tr>
                        <td><?= $esc($weekdayLabels[$d]) ?></td>
                        <td class="text-end"><?= $b ? (int) $b['sent'] : 0 ?></td>
                        <td class="text-end"><?= $b ? (int) $b['opened'] : 0 ?></td>
                        <td class="text-end"><?= $fmtRate($b && $b['sent'] > 0 ? round(100.0 * $b['opened'] / $b['sent'], 1) : null) ?></td>
                    </tr>
                <?php endfor; ?>
                </tbody>
            </table></div>
            <div class="card-header fw-bold border-top">Drip Step Drop-off</div>
            <div class="table-responsive"><table class="table table-hover mb-0">
                <thead><tr><th scope="col">Campaign / Step</th><th scope="col">Subject</th><th scope="col" class="text-end">Sent</th><th scope="col" class="text-end">Opened</th><th scope="col" class="text-end">Open %</th></tr></thead>
                <tbody>
                <?php foreach ($dripSteps as $row): ?>
                    <tr>
                        <td><small><?= $esc($row['campaign_name'] ?? '') ?> · step <?= (int) ($row['sequence_order'] ?? 0) ?></small></td>
                        <td><small><?= $esc(mb_strimwidth((string) ($row['subject'] ?? ''), 0, 45, '…')) ?></small></td>
                        <td class="text-end"><?= (int) ($row['sent'] ?? 0) ?></td>
                        <td class="text-end"><?= (int) ($row['opened'] ?? 0) ?></td>
                        <td class="text-end"><?= $fmtRate($row['open_rate'] ?? null) ?></td>
                    </tr>
                <?php endforeach; ?>
                <?php if (empty($dripSteps)): ?>
                    <tr><td colspan="5" class="text-center text-muted">No drip sends recorded yet.</td></tr>
                <?php endif; ?>
                </tbody>
            </table></div>
        </div></div>
    </div>
</div>
