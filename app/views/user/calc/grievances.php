<?php
$bookings = $bookings ?? [];
$reports = $reports ?? [];
$csrf = htmlspecialchars($_SESSION['csrf_token'] ?? '');
$catLabels = [
    'water_supply' => 'Water supply', 'drainage_sanitation' => 'Drainage / sanitation',
    'street_lighting' => 'Street lighting', 'road_civil_work' => 'Road / civil work',
    'park_horticulture' => 'Park / horticulture', 'security_gate' => 'Security / gate', 'other' => 'Other',
];
$prioCls = ['emergency' => 'danger', 'high' => 'warning text-dark', 'medium' => 'info', 'low' => 'secondary'];
?>
<div class="container-fluid px-4 py-4">
    <h4 class="mb-1">Society Grievances</h4>
    <p class="text-muted">Raise a colony issue (water, drainage, lighting, roads, security…). SLA targets: emergency 24h · high 72h · medium 7d · low 14d.</p>

    <div class="card border-0 shadow-sm mb-4"><div class="card-body">
        <form method="POST" action="<?= BASE_URL ?>/user/society-grievances/submit">
            <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
            <div class="row g-2">
                <div class="col-md-4"><label class="form-label" for="booking_id">Booking *</label>
                    <select id="booking_id" name="booking_id" class="form-select" required>
                        <option value="">Select booking</option>
                        <?php foreach ($bookings as $b): ?>
                            <option value="<?= (int)$b['id'] ?>"><?= htmlspecialchars($b['booking_number'] ?? ('#' . (int)$b['id'])) ?><?= !empty($b['colony_name']) ? ' · ' . htmlspecialchars($b['colony_name']) : '' ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-3"><label class="form-label" for="category">Category</label>
                    <select id="category" name="category" class="form-select">
                        <?php foreach ($catLabels as $val => $label): ?><option value="<?= htmlspecialchars($val) ?>"><?= htmlspecialchars($label) ?></option><?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-2"><label class="form-label" for="priority">Priority</label>
                    <select id="priority" name="priority" class="form-select">
                        <option value="low">Low</option><option value="medium" selected>Medium</option><option value="high">High</option><option value="emergency">Emergency</option>
                    </select>
                </div>
                <div class="col-md-3"><label class="form-label" for="title">Title *</label><input id="title" type="text" name="title" class="form-control" maxlength="200" required placeholder="e.g. No water supply since morning"></div>
                <div class="col-12"><label class="form-label" for="description">Details *</label><textarea id="description" name="description" class="form-control" rows="3" maxlength="4000" required placeholder="Where exactly, since when, who else is affected…"></textarea></div>
                <div class="col-12"><button class="btn btn-primary" type="submit">Submit grievance</button></div>
            </div>
        </form>
        <?php if (empty($bookings)): ?><p class="text-muted small mt-2 mb-0">You have no bookings yet — grievances can be raised against a booking's colony.</p><?php endif; ?>
    </div></div>

    <div class="card border-0 shadow-sm"><div class="card-body">
        <h6 class="mb-3">My grievances</h6>
        <?php if (empty($reports)): ?>
            <p class="text-muted mb-0">No grievances raised yet.</p>
        <?php else: ?>
            <div class="table-responsive"><table class="table table-sm mb-0">
                <thead><tr><th scope="col">Token</th><th scope="col">Title</th><th scope="col">Category</th><th scope="col">Priority</th><th scope="col">SLA deadline</th><th scope="col">Status</th></tr></thead>
                <tbody>
                <?php foreach ($reports as $r): ?>
                    <tr>
                        <td><code><?= htmlspecialchars($r['ticket_token'] ?? '') ?></code></td>
                        <td><?= htmlspecialchars($r['title'] ?? '') ?></td>
                        <td><?= htmlspecialchars($catLabels[strtolower((string)($r['category'] ?? 'other'))] ?? ($r['category'] ?? '-')) ?></td>
                        <td><span class="badge bg-<?= $prioCls[strtolower((string)($r['priority'] ?? 'medium'))] ?? 'secondary' ?>"><?= htmlspecialchars($r['priority'] ?? 'medium') ?></span></td>
                        <td><small><?= htmlspecialchars($r['sla_deadline'] ?? '') ?></small></td>
                        <td><span class="badge bg-secondary"><?= htmlspecialchars(str_replace('_', ' ', (string)($r['status'] ?? 'open'))) ?></span></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table></div>
        <?php endif; ?>
    </div></div>
</div>
