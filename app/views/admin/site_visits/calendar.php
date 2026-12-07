<?php
$byDate = $by_date ?? [];
$conflicts = $conflicts ?? [];
$conflictIds = $conflict_visit_ids ?? [];
$firstDow = (int) ($first_dow ?? 1);
$daysInMonth = (int) ($days_in_month ?? 30);
$monthParam = (string) ($month_param ?? date('Y-m'));
$base = defined('BASE_URL') ? rtrim(BASE_URL, '/') : '';
$statusCls = static function ($s): string {
    return match (strtolower((string) $s)) {
        'completed', 'done' => 'bg-success',
        'cancelled' => 'bg-danger',
        'confirmed' => 'bg-primary',
        default => 'bg-warning text-dark',
    };
};
?>
<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
        <div>
            <h4 class="mb-1"><i class="fas fa-calendar-alt me-2 text-primary"></i>Site Visit Calendar</h4>
            <p class="text-muted mb-0"><?= htmlspecialchars($month_label ?? '') ?> · <?= (int)($total_visits ?? 0) ?> visit(s)</p>
        </div>
        <div class="d-flex gap-1">
            <a class="btn btn-outline-secondary btn-sm" href="<?= $base ?>/admin/site-visits/calendar?month=<?= htmlspecialchars($prev_month ?? '') ?>">&larr; Prev</a>
            <a class="btn btn-outline-secondary btn-sm" href="<?= $base ?>/admin/site-visits/calendar">This month</a>
            <a class="btn btn-outline-secondary btn-sm" href="<?= $base ?>/admin/site-visits/calendar?month=<?= htmlspecialchars($next_month ?? '') ?>">Next &rarr;</a>
        </div>
    </div>

    <?php if (!empty($conflicts)): ?>
    <div class="alert alert-danger" role="alert">
        <strong><?= count($conflicts) ?> scheduling conflict(s) detected:</strong>
        <ul class="mb-0 mt-1">
            <?php foreach ($conflicts as $c): ?>
                <li><?= htmlspecialchars($c['assignee_name'] ?? '') ?> on <?= htmlspecialchars($c['date'] ?? '') ?> — visits #<?= (int)($c['visit_ids'][0] ?? 0) ?> &amp; #<?= (int)($c['visit_ids'][1] ?? 0) ?> overlap</li>
            <?php endforeach; ?>
        </ul>
    </div>
    <?php endif; ?>

    <div class="card">
        <div class="table-responsive">
            <table class="table table-bordered mb-0">
                <thead>
                    <tr>
                        <th scope="col" class="text-center">Mon</th><th scope="col" class="text-center">Tue</th><th scope="col" class="text-center">Wed</th>
                        <th scope="col" class="text-center">Thu</th><th scope="col" class="text-center">Fri</th><th scope="col" class="text-center">Sat</th><th scope="col" class="text-center">Sun</th>
                    </tr>
                </thead>
                <tbody>
                <?php
                $blanks = $firstDow - 1;
                $totalCells = $blanks + $daysInMonth;
                $weeks = (int) ceil($totalCells / 7);
                for ($w = 0; $w < $weeks; $w++):
                ?>
                    <tr>
                    <?php for ($d = 0; $d < 7; $d++):
                        $dayNum = $w * 7 + $d - $blanks + 1;
                        if ($dayNum < 1 || $dayNum > $daysInMonth):
                    ?>
                        <td class="bg-light" style="min-width:150px"></td>
                    <?php else:
                        $dateKey = sprintf('%s-%02d', $monthParam, $dayNum);
                        $dayVisits = $byDate[$dateKey] ?? [];
                    ?>
                        <td style="min-width:150px;vertical-align:top">
                            <div class="fw-semibold small"><?= $dayNum ?></div>
                            <?php foreach ($dayVisits as $v): ?>
                                <div class="small border rounded p-1 mb-1 bg-white">
                                    <div class="d-flex justify-content-between">
                                        <span><?= htmlspecialchars(substr((string)($v['visit_time'] ?? ''), 0, 5)) ?></span>
                                        <?php if (!empty($conflictIds[(int)$v['id']])): ?><span class="badge bg-danger" title="Overlaps another visit for the same assignee">conflict</span><?php endif; ?>
                                    </div>
                                    <div class="fw-semibold"><?= htmlspecialchars($v['visitor_name'] ?? ('Visit #' . (int)$v['id'])) ?></div>
                                    <?php if (!empty($v['colony_name'])): ?><div class="text-muted"><?= htmlspecialchars($v['colony_name']) ?></div><?php endif; ?>
                                    <?php if (!empty($v['assignee_name'])): ?><div class="text-muted"><?= htmlspecialchars($v['assignee_name']) ?></div><?php endif; ?>
                                    <span class="badge <?= $statusCls($v['status'] ?? '') ?>"><?= htmlspecialchars($v['status'] ?? 'scheduled') ?></span>
                                </div>
                            <?php endforeach; ?>
                        </td>
                    <?php endif; ?>
                    <?php endfor; ?>
                    </tr>
                <?php endfor; ?>
                </tbody>
            </table>
        </div>
    </div>
    <p class="text-muted small mt-2 mb-0">Conflicts are computed from visit_time + duration_minutes per assignee (read-only view; reminders are not sent from here).</p>
</div>
