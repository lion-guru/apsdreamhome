<?php
$callsToday = (int) ($calls_today ?? 0);
$callsLast7Days = (int) ($calls_last_7_days ?? 0);
$callsLast30Days = (int) ($calls_last_30_days ?? 0);
$statusBreakdown = $status_breakdown ?? [];
$base = BASE_URL ?? '';
// Labels for the outcome whitelist written by TelecallerPortalController::logOutcome().
$outcomes = [
    'interested' => 'Interested',
    'callback_requested' => 'Callback requested',
    'not_answered' => 'Not answered',
    'busy' => 'Busy',
    'switched_off' => 'Switched off',
    'wrong_number' => 'Wrong number',
    'not_interested' => 'Not interested',
];
$countsByStatus = [];
foreach ($statusBreakdown as $row) {
    $countsByStatus[(string) ($row['status'] ?? '')] = (int) ($row['c'] ?? 0);
}
?>
<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
        <div>
            <h4 class="mb-1"><i class="fas fa-chart-line me-2 text-primary"></i>My Performance</h4>
            <p class="text-muted mb-0">Your logged calls only — raw counts, no targets</p>
        </div>
        <div class="d-flex gap-2">
            <a class="btn btn-outline-primary btn-sm" href="<?= $base ?>/telecaller/dashboard"><i class="fas fa-phone-volume me-1"></i>My Desk</a>
            <a class="btn btn-outline-secondary btn-sm" href="<?= $base ?>/telecaller/scripts"><i class="fas fa-scroll me-1"></i>Calling Scripts</a>
        </div>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-md-4">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body text-center py-4">
                    <div class="fs-3 fw-bold"><?= $callsToday ?></div>
                    <div class="text-muted">Calls today</div>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body text-center py-4">
                    <div class="fs-3 fw-bold"><?= $callsLast7Days ?></div>
                    <div class="text-muted">Last 7 days (incl. today)</div>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body text-center py-4">
                    <div class="fs-3 fw-bold"><?= $callsLast30Days ?></div>
                    <div class="text-muted">Last 30 days (incl. today)</div>
                </div>
            </div>
        </div>
    </div>

    <div class="card border-0 shadow-sm">
        <div class="card-header fw-bold">Outcomes — last 30 days (incl. today)</div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead><tr><th scope="col">Outcome</th><th scope="col">Calls</th></tr></thead>
                <tbody>
                <?php if (empty($countsByStatus)): ?>
                    <tr><td colspan="2" class="text-center text-muted py-4">No calls logged in this period yet</td></tr>
                <?php else: ?>
                    <?php foreach ($outcomes as $status => $label): ?>
                        <tr>
                            <td><?= htmlspecialchars($label) ?></td>
                            <td><?= (int) ($countsByStatus[$status] ?? 0) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    <?php foreach ($countsByStatus as $status => $count): ?>
                        <?php if (!isset($outcomes[$status])): ?>
                            <tr>
                                <td><?= htmlspecialchars($status !== '' ? $status : 'Unknown / other') ?></td>
                                <td><?= (int) $count ?></td>
                            </tr>
                        <?php endif; ?>
                    <?php endforeach; ?>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
