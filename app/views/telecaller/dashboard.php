<?php
$queue = $queue ?? [];
$pool = $pool ?? [];
$followups = $followups ?? [];
$callsToday = (int) ($calls_today ?? 0);
$base = BASE_URL ?? '';
$csrf = htmlspecialchars($_SESSION['csrf_token'] ?? '');
$outcomes = [
    'interested' => 'Interested',
    'callback_requested' => 'Callback requested',
    'not_answered' => 'Not answered',
    'busy' => 'Busy',
    'switched_off' => 'Switched off',
    'wrong_number' => 'Wrong number',
    'not_interested' => 'Not interested',
];
?>
<style nonce="<?= $GLOBALS['csp_nonce'] ?? '' ?>">
/* Mobile only (<=768px): queue/pool tables stack as cards with labelled fields;
   outcome select + Log/Claim/Release become full-width 44px tap targets.
   Desktop (>=769px) keeps the original table layout untouched. */
@media (max-width: 768px) {
    .telecaller-desk table.tc-cards thead { display: none; }
    .telecaller-desk table.tc-cards tbody tr {
        display: block; background: #fff; border: 1px solid #e2e8f0;
        border-radius: 12px; margin: 0 10px 12px; padding: 10px 12px;
    }
    .telecaller-desk table.tc-cards tbody td {
        display: block; border: 0; padding: 4px 0; white-space: normal !important;
    }
    .telecaller-desk table.tc-cards tbody td[data-label]::before {
        content: attr(data-label); display: block; font-size: 0.68rem; font-weight: 700;
        text-transform: uppercase; letter-spacing: 0.04em; color: #64748b; margin-bottom: 2px;
    }
    .telecaller-desk table.tc-cards form.d-flex { flex-direction: column; }
    .telecaller-desk table.tc-cards form.d-flex .form-select,
    .telecaller-desk table.tc-cards td .btn { min-height: 44px; }
    .telecaller-desk table.tc-cards form.d-flex .btn { width: 100%; }
    .telecaller-desk table.tc-cards td form:not(.d-flex) .btn { width: 100%; }
}
</style>
<div class="container-fluid py-4 telecaller-desk">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
        <div>
            <h4 class="mb-1"><i class="fas fa-phone-volume me-2 text-primary"></i>Telecaller Desk</h4>
            <p class="text-muted mb-0"><?= !empty($is_lead) ? 'Team calling queue, claimable pool and due follow-ups' : 'Your calling queue, claimable pool and due follow-ups' ?></p>
        </div>
        <div class="d-flex gap-2">
            <span class="badge bg-primary fs-6"><?= count($queue) ?> <?= !empty($is_lead) ? 'In team queue' : 'In my queue' ?></span>
            <span class="badge bg-warning text-dark fs-6"><?= count($followups) ?> Follow-ups due</span>
            <span class="badge bg-success fs-6"><?= $callsToday ?> Calls today</span>
            <a class="btn btn-outline-primary btn-sm" href="<?= $base ?>/employee/telecalling-desk"><i class="fas fa-headset me-1"></i>Calling scripts &amp; live desk</a>
            <a class="btn btn-outline-secondary btn-sm" href="<?= $base ?>/telecaller/scripts"><i class="fas fa-scroll me-1"></i>Scripts</a>
            <a class="btn btn-outline-secondary btn-sm" href="<?= $base ?>/telecaller/performance"><i class="fas fa-chart-line me-1"></i>My performance</a>
            <a class="btn btn-outline-secondary btn-sm" href="<?= $base ?>/telecaller/recordings"><i class="fas fa-microphone me-1"></i>Recordings</a>
            <a class="btn btn-outline-secondary btn-sm" href="<?= $base ?>/telecaller/followup-automation"><i class="fas fa-robot me-1"></i>Follow-ups</a>
        </div>
    </div>

    <div class="card border-0 shadow-sm mb-4">
        <div class="card-header fw-bold"><?= !empty($is_lead) ? 'Team Queue (' . (int) ($team_count ?? 0) . ' telecallers)' : 'My Queue' ?></div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0 tc-cards">
                <thead><tr><th scope="col">Name</th><th scope="col">Phone</th><th scope="col">Status</th><th scope="col">Since</th><?php if (!empty($is_lead)): ?><th scope="col">Assigned to</th><?php else: ?><th scope="col">Log outcome</th><th scope="col">Release</th><?php endif; ?></tr></thead>
                <tbody>
                <?php if (empty($queue)): ?>
                    <tr><td colspan="6" class="text-center text-muted py-4"><?= !empty($is_lead) ? 'No leads assigned to your telecaller team right now.' : 'No leads in your queue — claim one from the pool below.' ?></td></tr>
                <?php endif; ?>
                <?php foreach ($queue as $lead): ?>
                    <tr>
                        <td class="fw-semibold" data-label="Name"><?= htmlspecialchars($lead['name'] ?? 'Unknown') ?></td>
                        <td data-label="Phone">
                            <?php $rawPhone = preg_replace('/\D+/', '', (string) ($lead['phone'] ?? '')); ?>
                            <?php if ($rawPhone !== ''): ?>
                                <a href="tel:+91<?= $rawPhone ?>" class="text-decoration-none"><?= htmlspecialchars($lead['phone']) ?></a>
                                <a href="https://wa.me/91<?= $rawPhone ?>" target="_blank" rel="noopener" class="text-success ms-1" title="WhatsApp"><i class="fab fa-whatsapp"></i></a>
                            <?php else: ?>
                                <?= htmlspecialchars($lead['phone'] ?? '-') ?>
                            <?php endif; ?>
                        </td>
                        <td data-label="Status"><span class="badge bg-secondary"><?= htmlspecialchars($lead['status'] ?? 'new') ?></span></td>
                        <td data-label="Since"><small class="text-muted"><?= htmlspecialchars($lead['created_at'] ?? '') ?></small></td>
                        <?php if (!empty($is_lead)): ?>
                        <td data-label="Assigned to">
                            <div class="mb-1"><?= htmlspecialchars($lead['assigned_name'] ?? '-') ?></div>
                            <form method="POST" action="<?= $base ?>/telecaller/leads/<?= (int)$lead['id'] ?>/reassign" class="d-flex gap-1">
                                <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
                                <select aria-label="Reassign to" name="assignee_id" class="form-select form-select-sm" required>
                                <?php foreach (($team_members ?? []) as $member): ?>
                                    <option value="<?= (int) $member['id'] ?>"><?= htmlspecialchars($member['name'] ?? '') ?></option>
                                <?php endforeach; ?>
                                </select>
                                <button class="btn btn-sm btn-primary" type="submit">Reassign</button>
                            </form>
                        </td>
                        <?php else: ?>
                        <td data-label="Log outcome">
                            <form method="POST" action="<?= $base ?>/telecaller/leads/<?= (int)$lead['id'] ?>/outcome" class="d-flex gap-1 flex-wrap">
                                <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
                                <select aria-label="Call outcome" name="outcome" class="form-select form-select-sm" required>
                                <?php foreach ($outcomes as $val => $label): ?>
                                    <option value="<?= htmlspecialchars($val) ?>"><?= htmlspecialchars($label) ?></option>
                                <?php endforeach; ?>
                                </select>
                                <input type="text" aria-label="Call notes" name="notes" class="form-control form-control-sm" placeholder="Call notes (optional)" style="max-width:190px" maxlength="500">
                                <button class="btn btn-sm btn-success" type="submit">Log</button>
                            </form>
                        </td>
                        <td data-label="Release">
                            <form method="POST" action="<?= $base ?>/telecaller/leads/<?= (int)$lead['id'] ?>/release" onsubmit="return confirm('Release this lead back to the pool?')">
                                <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
                                <button class="btn btn-sm btn-outline-danger" type="submit">Release</button>
                            </form>
                        </td>
                        <?php endif; ?>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div class="card border-0 shadow-sm mb-4">
        <div class="card-header fw-bold">Claimable Pool <small class="text-muted fw-normal">(unassigned leads — first claim wins)</small></div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0 tc-cards">
                <thead><tr><th scope="col">Name</th><th scope="col">Phone</th><th scope="col">Source</th><th scope="col">Created</th><th scope="col">Action</th></tr></thead>
                <tbody>
                <?php if (empty($pool)): ?>
                    <tr><td colspan="5" class="text-center text-muted py-4">Pool is empty right now.</td></tr>
                <?php endif; ?>
                <?php foreach ($pool as $lead): ?>
                    <tr>
                        <td class="fw-semibold" data-label="Name"><?= htmlspecialchars($lead['name'] ?? 'Unknown') ?></td>
                        <td data-label="Phone">
                            <?php $rawPhone = preg_replace('/\D+/', '', (string) ($lead['phone'] ?? '')); ?>
                            <?php if ($rawPhone !== ''): ?>
                                <a href="tel:+91<?= $rawPhone ?>" class="text-decoration-none"><?= htmlspecialchars($lead['phone']) ?></a>
                                <a href="https://wa.me/91<?= $rawPhone ?>" target="_blank" rel="noopener" class="text-success ms-1" title="WhatsApp"><i class="fab fa-whatsapp"></i></a>
                            <?php else: ?>
                                <?= htmlspecialchars($lead['phone'] ?? '-') ?>
                            <?php endif; ?>
                        </td>
                        <td data-label="Source"><?= htmlspecialchars($lead['source'] ?? '-') ?></td>
                        <td data-label="Created"><small class="text-muted"><?= htmlspecialchars($lead['created_at'] ?? '') ?></small></td>
                        <td data-label="Action">
                            <form method="POST" action="<?= $base ?>/telecaller/leads/<?= (int)$lead['id'] ?>/claim">
                                <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
                                <button class="btn btn-sm btn-primary" type="submit">Claim</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div class="card border-0 shadow-sm">
        <div class="card-header fw-bold">Due Follow-ups</div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead><tr><th scope="col">Lead</th><th scope="col">Type</th><th scope="col">Due</th></tr></thead>
                <tbody>
                <?php if (empty($followups)): ?>
                    <tr><td colspan="3" class="text-center text-muted py-4">No follow-ups due.</td></tr>
                <?php endif; ?>
                <?php foreach ($followups as $fu): ?>
                    <tr>
                        <td><?= htmlspecialchars($fu['lead_name'] ?? ('Lead #' . (int)($fu['lead_id'] ?? 0))) ?></td>
                        <td><?= htmlspecialchars($fu['followup_type'] ?? 'Follow-up') ?></td>
                        <td><small class="text-muted"><?= htmlspecialchars($fu['followup_date'] ?? '') ?></small></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <?php $myVisits = $my_visits ?? []; ?>
    <div class="card border-0 shadow-sm mt-4">
        <div class="card-header fw-bold d-flex justify-content-between align-items-center flex-wrap gap-2">
            <span><i class="fas fa-location-dot me-2 text-primary"></i>Site Visits Assigned to Me</span>
            <a class="btn btn-outline-secondary btn-sm" href="<?= $base ?>/employee/site-visits/calendar">Open visit calendar</a>
        </div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead><tr><th scope="col">When</th><th scope="col">Visitor</th><th scope="col">Colony</th><th scope="col">Pickup</th><th scope="col">Status</th></tr></thead>
                <tbody>
                <?php if (empty($myVisits)): ?>
                    <tr><td colspan="5" class="text-center text-muted py-4">No upcoming site visits assigned to you.</td></tr>
                <?php endif; ?>
                <?php foreach ($myVisits as $v): ?>
                    <tr>
                        <td>
                            <div class="fw-bold"><?= htmlspecialchars(!empty($v['visit_date']) ? date('d M Y', strtotime($v['visit_date'])) : '—') ?></div>
                            <?php if (!empty($v['visit_time'])): ?>
                                <div class="text-muted small"><?= htmlspecialchars(date('h:i A', strtotime($v['visit_time']))) ?></div>
                            <?php endif; ?>
                        </td>
                        <td>
                            <div><?= htmlspecialchars($v['visitor_name'] ?? 'Visitor') ?></div>
                            <?php if (!empty($v['visitor_phone'])): ?>
                                <div class="text-muted small"><?= htmlspecialchars($v['visitor_phone']) ?></div>
                            <?php endif; ?>
                        </td>
                        <td><?= htmlspecialchars($v['colony_name'] ?? '—') ?></td>
                        <td><?= !empty($v['pickup_required']) ? htmlspecialchars($v['pickup_location'] ?: 'Pickup requested') : '<span class="text-muted">—</span>' ?></td>
                        <td><span class="badge bg-primary"><?= htmlspecialchars($v['status'] ?? 'scheduled') ?></span></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
