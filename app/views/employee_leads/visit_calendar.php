<?php
$byDate = $by_date ?? [];
$esc = static fn ($v): string => htmlspecialchars((string) ($v ?? ''), ENT_QUOTES, 'UTF-8');
$firstDow = (int) ($first_dow ?? 1);
$daysInMonth = (int) ($days_in_month ?? 30);
$today = date('Y-m-d');
?>
<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h4 class="mb-1 fw-bold"><i class="fas fa-calendar-alt me-2 text-primary"></i>My Site Visit Calendar</h4>
            <p class="text-muted mb-0 small">Site visits assigned to you in <?= $esc($month_label ?? '') ?> (<?= (int) ($total_visits ?? 0) ?> total)</p>
        </div>
        <div class="btn-group btn-group-sm">
            <a class="btn btn-outline-secondary" href="<?= BASE_URL ?>/employee/site-visits/calendar?month=<?= $esc($prev_month ?? '') ?>"><i class="fas fa-chevron-left"></i> Prev</a>
            <a class="btn btn-outline-secondary" href="<?= BASE_URL ?>/employee/site-visits/calendar">This month</a>
            <a class="btn btn-outline-secondary" href="<?= BASE_URL ?>/employee/site-visits/calendar?month=<?= $esc($next_month ?? '') ?>">Next <i class="fas fa-chevron-right"></i></a>
        </div>
    </div>

    <div class="card shadow-sm border-0"><div class="table-responsive">
        <table class="table table-bordered mb-0">
            <thead><tr>
                <?php foreach (['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'] as $dow): ?><th class="text-center bg-light"><?= $dow ?></th><?php endforeach; ?>
            </tr></thead>
            <tbody>
            <?php
            $cell = 0;
            $started = false;
            while ($cell < 42) {
                if ($cell % 7 === 0) {
                    echo '<tr>';
                }
                $dayNum = $cell - ($firstDow - 1) + 1;
                if ($dayNum < 1 || $dayNum > $daysInMonth) {
                    echo '<td class="bg-light" style="min-height:90px"></td>';
                } else {
                    $started = true;
                    $dateKey = substr((string) ($month_param ?? date('Y-m')), 0, 7) . '-' . str_pad((string) $dayNum, 2, '0', STR_PAD_LEFT);
                    $isToday = $dateKey === $today;
                    echo '<td class="' . ($isToday ? 'bg-primary-subtle' : '') . '" style="min-height:90px;vertical-align:top">';
                    echo '<div class="fw-semibold small mb-1">' . $dayNum . ($isToday ? ' <span class="badge bg-primary">today</span>' : '') . '</div>';
                    foreach ($byDate[$dateKey] ?? [] as $v) {
                        echo '<div class="small border rounded px-1 py-0 mb-1 bg-white">';
                        echo '<strong>' . $esc($v['visit_time'] ?? '') . '</strong> ';
                        echo $esc($v['colony_name'] ?? 'Visit');
                        if (!empty($v['visitor_name'])) {
                            echo '<br><span class="text-muted">' . $esc($v['visitor_name']) . '</span>';
                        }
                        echo '</div>';
                    }
                    echo '</td>';
                }
                $cell++;
                if ($cell % 7 === 0) {
                    echo '</tr>';
                    if ($started && $dayNum >= $daysInMonth) {
                        break;
                    }
                }
            }
            ?>
            </tbody>
        </table>
    </div></div>
</div>
