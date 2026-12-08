<?php
$rows = $rows ?? [];
$employees = $employees ?? [];
$stats = $stats ?? ['total' => 0, 'valid' => 0, 'flagged' => 0, 'mock' => 0];
$base = BASE_URL ?? '';
$selectedDate = $selected_date ?? date('Y-m-d');
$selectedEmployee = (int) ($selected_employee ?? 0);
$statusBadge = [
    'valid' => 'bg-success',
    'approved' => 'bg-success',
    'out_of_zone' => 'bg-danger',
    'mock_gps' => 'bg-danger',
    'review_required' => 'bg-warning text-dark',
    'rejected' => 'bg-dark',
];
?>
<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
        <div>
            <h4 class="mb-1"><i class="fas fa-location-dot me-2 text-primary"></i>Field Visit GPS</h4>
            <p class="text-muted mb-0">Check-ins with location, zone verdicts and flags<?= !empty($can_see_all) ? ' (tenant-wide)' : ' (yours)' ?></p>
        </div>
        <div class="d-flex gap-2 flex-wrap">
            <span class="badge bg-primary fs-6"><?= (int) $stats['total'] ?> Check-ins</span>
            <span class="badge bg-success fs-6"><?= (int) $stats['valid'] ?> Valid</span>
            <span class="badge bg-danger fs-6"><?= (int) $stats['flagged'] ?> Flagged</span>
            <span class="badge bg-dark fs-6"><?= (int) $stats['mock'] ?> Mock GPS</span>
        </div>
    </div>

    <div class="card border-0 shadow-sm mb-4">
        <div class="card-body py-3">
            <form method="GET" action="<?= $base ?>/employee/field-visit-gps" class="row g-2 align-items-end">
                <div class="col-auto">
                    <label class="form-label small mb-1" for="gps-date">Date</label>
                    <input type="date" id="gps-date" name="date" class="form-control form-control-sm" value="<?= htmlspecialchars($selectedDate) ?>" required>
                </div>
                <?php if (!empty($can_see_all)): ?>
                    <div class="col-auto">
                        <label class="form-label small mb-1" for="gps-employee">Employee</label>
                        <select id="gps-employee" name="employee_id" class="form-select form-select-sm">
                            <option value="0">All employees</option>
                            <?php foreach ($employees as $emp): ?>
                                <option value="<?= (int) $emp['id'] ?>"<?= $selectedEmployee === (int) $emp['id'] ? ' selected' : '' ?>><?= htmlspecialchars($emp['name'] ?? ('Employee #' . (int) $emp['id'])) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                <?php endif; ?>
                <div class="col-auto">
                    <button type="submit" class="btn btn-primary btn-sm"><i class="fas fa-magnifying-glass me-1"></i>View</button>
                    <a class="btn btn-outline-secondary btn-sm" href="<?= $base ?>/employee/field-visit-gps">Today</a>
                </div>
            </form>
        </div>
    </div>

    <div class="card border-0 shadow-sm">
        <div class="card-body p-0">
            <?php if (empty($rows)): ?>
                <div class="text-center text-muted py-4">No check-ins recorded for <?= htmlspecialchars(date('d M Y', strtotime($selectedDate))) ?><?= !empty($can_see_all) && $selectedEmployee > 0 ? ' for this employee' : '' ?>.</div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead>
                            <tr>
                                <th>Employee</th>
                                <th>Check-in</th>
                                <th>Zone</th>
                                <th>Status</th>
                                <th>Accuracy</th>
                                <th>Location</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php foreach ($rows as $r): ?>
                            <?php
                            $st = $r['status'] ?? 'valid';
                            $lat = $r['check_in_lat'] ?? null;
                            $lng = $r['check_in_lng'] ?? null;
                            $hasLoc = $lat !== null && $lng !== null && $lat !== '' && $lng !== '';
                            ?>
                            <tr>
                                <td class="fw-bold"><?= htmlspecialchars($r['employee_name'] ?? ('Employee #' . (int) ($r['employee_id'] ?? 0))) ?></td>
                                <td>
                                    <?= htmlspecialchars(!empty($r['check_in_at']) ? date('d M, h:i A', strtotime($r['check_in_at'])) : '—') ?>
                                    <?php if (!empty($r['check_out_at'])): ?>
                                        <div class="text-muted small">Out: <?= htmlspecialchars(date('h:i A', strtotime($r['check_out_at']))) ?></div>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if (!empty($r['zone_name'])): ?>
                                        <div><?= htmlspecialchars($r['zone_name']) ?></div>
                                    <?php endif; ?>
                                    <?php if ((int) ($r['inside_zone'] ?? 1) === 1): ?>
                                        <span class="badge bg-success">Inside zone</span>
                                    <?php else: ?>
                                        <span class="badge bg-danger">Outside zone<?= !empty($r['distance_from_zone_m']) ? ' · ' . htmlspecialchars((string) round((float) $r['distance_from_zone_m'])) . ' m' : '' ?></span>
                                    <?php endif; ?>
                                    <?php if (!empty($r['is_mock_gps'])): ?>
                                        <span class="badge bg-dark">Mock GPS</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <span class="badge <?= $statusBadge[$st] ?? 'bg-secondary' ?>"><?= htmlspecialchars(str_replace('_', ' ', $st)) ?></span>
                                    <?php if (!empty($r['review_note'])): ?>
                                        <div class="text-muted small mt-1"><?= htmlspecialchars($r['review_note']) ?></div>
                                    <?php endif; ?>
                                </td>
                                <td><?= !empty($r['check_in_accuracy_m']) ? htmlspecialchars((string) round((float) $r['check_in_accuracy_m'])) . ' m' : '—' ?></td>
                                <td>
                                    <?php if ($hasLoc): ?>
                                        <a class="btn btn-outline-primary btn-sm" target="_blank" rel="noopener" href="https://www.google.com/maps/search/?api=1&amp;query=<?= urlencode($lat . ',' . $lng) ?>"><i class="fas fa-map-location-dot me-1"></i>Map</a>
                                    <?php else: ?>
                                        <span class="text-muted small">No GPS recorded</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>
