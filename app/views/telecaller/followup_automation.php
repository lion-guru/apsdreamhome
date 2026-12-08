<?php
$schedules = $schedules ?? [];
$dueFollowups = $due_followups ?? [];
$recentCompleted = $recent_completed ?? [];
$counts = $counts ?? ['overdue' => 0, 'today' => 0, 'upcoming' => 0, 'completed_7d' => 0];
$base = BASE_URL ?? '';
$csrf = htmlspecialchars($_SESSION['csrf_token'] ?? '');

$bucketBadge = [
    'overdue' => 'bg-danger',
    'today' => 'bg-primary',
    'upcoming' => 'bg-info text-dark',
];
$priorityBadge = [
    'urgent' => 'bg-danger',
    'high' => 'bg-warning text-dark',
    'medium' => 'bg-primary',
    'low' => 'bg-secondary',
];
$outcomes = [
    'interested' => 'Interested',
    'not_interested' => 'Not interested',
    'callback_later' => 'Callback later',
    'site_visit_booked' => 'Site visit booked',
    'deal_closed' => 'Deal closed',
    'wrong_number' => 'Wrong number',
    'no_response' => 'No response',
];
$fmt = static function ($dt) {
    $ts = $dt ? strtotime((string) $dt) : false;
    return $ts ? date('d M Y, h:i A', $ts) : '—';
};
?>
<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
        <div>
            <h4 class="mb-1"><i class="fas fa-robot me-2 text-primary"></i>Follow-up Automation</h4>
            <p class="text-muted mb-0">Your scheduled follow-up queue — complete, reschedule or cancel each one</p>
        </div>
        <div class="d-flex gap-2 flex-wrap">
            <span class="badge bg-danger fs-6"><?= (int) $counts['overdue'] ?> Overdue</span>
            <span class="badge bg-primary fs-6"><?= (int) $counts['today'] ?> Today</span>
            <span class="badge bg-info text-dark fs-6"><?= (int) $counts['upcoming'] ?> Next 7 days</span>
            <span class="badge bg-success fs-6"><?= (int) $counts['completed_7d'] ?> Done (7d)</span>
            <a class="btn btn-outline-primary btn-sm" href="<?= $base ?>/telecaller/dashboard"><i class="fas fa-phone-volume me-1"></i>My Desk</a>
            <a class="btn btn-outline-secondary btn-sm" href="<?= $base ?>/telecaller/scripts"><i class="fas fa-scroll me-1"></i>Scripts</a>
            <a class="btn btn-outline-secondary btn-sm" href="<?= $base ?>/telecaller/performance"><i class="fas fa-chart-line me-1"></i>My Performance</a>
        </div>
    </div>

    <div class="alert alert-info border-0 shadow-sm py-2 mb-4">
        <i class="fas fa-circle-info me-1"></i>
        Reminder delivery runs in the nightly cron sweep (<code>followup_reminders</code> in the master runner).
        This page manages your queue — completing or rescheduling here updates the schedule the sweep reads.
    </div>

    <?php if (!empty($dueFollowups)): ?>
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header fw-bold"><i class="fas fa-bell me-2 text-warning"></i>Due follow-ups from My Desk <span class="badge bg-warning text-dark"><?= count($dueFollowups) ?></span></div>
            <ul class="list-group list-group-flush">
                <?php foreach ($dueFollowups as $f): ?>
                    <li class="list-group-item d-flex justify-content-between flex-wrap gap-2">
                        <span>
                            <strong><?= htmlspecialchars($f['lead_name'] ?? ('Lead #' . (int) ($f['lead_id'] ?? 0))) ?></strong>
                            <span class="text-muted">· <?= htmlspecialchars($f['followup_type'] ?? 'call') ?></span>
                        </span>
                        <span class="text-muted"><?= $fmt($f['followup_date'] ?? null) ?></span>
                    </li>
                <?php endforeach; ?>
            </ul>
            <div class="card-footer text-muted small">Log the outcome for these from <a href="<?= $base ?>/telecaller/dashboard">My Desk</a>.</div>
        </div>
    <?php endif; ?>

    <div class="card border-0 shadow-sm mb-4">
        <div class="card-header fw-bold"><i class="fas fa-calendar-check me-2 text-primary"></i>Scheduled follow-ups assigned to you</div>
        <div class="card-body p-0">
            <?php if (empty($schedules)): ?>
                <div class="text-center text-muted py-4">No pending scheduled follow-ups. New schedules appear here when a colleague or the system assigns one to you.</div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead>
                            <tr>
                                <th>When</th>
                                <th>Lead</th>
                                <th>Type</th>
                                <th>Priority</th>
                                <th>Status</th>
                                <th style="min-width:340px">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php foreach ($schedules as $s): ?>
                            <?php
                            $bucket = $s['bucket'] ?? 'upcoming';
                            $sid = (int) ($s['id'] ?? 0);
                            ?>
                            <tr>
                                <td>
                                    <div class="fw-bold"><?= $fmt($s['scheduled_for'] ?? null) ?></div>
                                    <span class="badge <?= $bucketBadge[$bucket] ?? 'bg-secondary' ?>"><?= htmlspecialchars(ucfirst($bucket)) ?></span>
                                    <?php if (($s['status'] ?? '') === 'rescheduled'): ?>
                                        <span class="badge bg-warning text-dark">Rescheduled</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <div class="fw-bold"><?= htmlspecialchars($s['lead_name'] ?? ('Lead #' . (int) ($s['lead_id'] ?? 0))) ?></div>
                                    <?php if (!empty($s['lead_phone'])): ?>
                                        <div class="text-muted small"><?= htmlspecialchars($s['lead_phone']) ?></div>
                                    <?php endif; ?>
                                    <?php if (!empty($s['notes'])): ?>
                                        <div class="text-muted small"><?= nl2br(htmlspecialchars($s['notes'])) ?></div>
                                    <?php endif; ?>
                                </td>
                                <td><?= htmlspecialchars($s['followup_type'] ?? 'call') ?></td>
                                <td>
                                    <?php $pr = $s['priority'] ?? 'medium'; ?>
                                    <span class="badge <?= $priorityBadge[$pr] ?? 'bg-secondary' ?>"><?= htmlspecialchars(ucfirst($pr)) ?></span>
                                </td>
                                <td><span class="badge bg-light text-dark border"><?= htmlspecialchars($s['status'] ?? 'pending') ?></span></td>
                                <td>
                                    <div class="d-flex flex-column gap-2">
                                        <form method="POST" action="<?= $base ?>/telecaller/followups/<?= $sid ?>/complete" class="d-flex gap-1 flex-wrap">
                                            <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
                                            <select name="outcome" class="form-select form-select-sm" style="max-width:170px" required>
                                                <?php foreach ($outcomes as $val => $label): ?>
                                                    <option value="<?= htmlspecialchars($val) ?>"><?= htmlspecialchars($label) ?></option>
                                                <?php endforeach; ?>
                                            </select>
                                            <button type="submit" class="btn btn-success btn-sm"><i class="fas fa-check me-1"></i>Complete</button>
                                        </form>
                                        <div class="d-flex gap-1 flex-wrap">
                                            <form method="POST" action="<?= $base ?>/telecaller/followups/<?= $sid ?>/reschedule" class="d-flex gap-1">
                                                <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
                                                <input type="datetime-local" name="scheduled_for" class="form-control form-control-sm" required>
                                                <button type="submit" class="btn btn-outline-primary btn-sm">Reschedule</button>
                                            </form>
                                            <form method="POST" action="<?= $base ?>/telecaller/followups/<?= $sid ?>/cancel" onsubmit="return confirm('Cancel this scheduled follow-up?')">
                                                <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
                                                <button type="submit" class="btn btn-outline-danger btn-sm">Cancel</button>
                                            </form>
                                        </div>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <div class="card border-0 shadow-sm">
        <div class="card-header fw-bold"><i class="fas fa-circle-check me-2 text-success"></i>Recently completed</div>
        <div class="card-body p-0">
            <?php if (empty($recentCompleted)): ?>
                <div class="text-center text-muted py-3">Nothing completed yet.</div>
            <?php else: ?>
                <ul class="list-group list-group-flush">
                    <?php foreach ($recentCompleted as $c): ?>
                        <li class="list-group-item d-flex justify-content-between flex-wrap gap-2">
                            <span>
                                <strong><?= htmlspecialchars($c['lead_name'] ?? ('Lead #' . (int) ($c['lead_id'] ?? 0))) ?></strong>
                                <span class="text-muted">· <?= htmlspecialchars($c['followup_type'] ?? 'call') ?></span>
                                <?php if (!empty($c['outcome'])): ?>
                                    <span class="badge bg-success"><?= htmlspecialchars(str_replace('_', ' ', $c['outcome'])) ?></span>
                                <?php endif; ?>
                            </span>
                            <span class="text-muted"><?= $fmt($c['completed_at'] ?? null) ?></span>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </div>
    </div>
</div>
