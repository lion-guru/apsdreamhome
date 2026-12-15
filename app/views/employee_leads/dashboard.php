<?php
$employee = $dashboardData['employee'] ?? [];
$tasks = $dashboardData['tasks'] ?? [];
$performance = $dashboardData['performance'] ?? [];
$attendance = $dashboardData['attendance'] ?? [];
$activities = $dashboardData['activities'] ?? [];
$gamify = $gamify ?? [];
$user_badges = $user_badges ?? [];
$all_badges = $all_badges ?? [];
$user_rank = $user_rank ?? 1;
$user_points = $user_points ?? 0;
$user_level = $user_level ?? 1;

$completedTasks = $performance['completed_tasks'] ?? 0;
$pendingTasks = $performance['pending_tasks'] ?? 0;
$attendanceDays = count($attendance);
$totalActivities = (int)($dashboardData['activities_total'] ?? count($activities));

$employeeName = htmlspecialchars($employee['name'] ?? $_SESSION['employee_name'] ?? 'Employee');
$employeeEmail = htmlspecialchars($employee['email'] ?? $_SESSION['employee_email'] ?? '');
$todayCheckedIn = false;
foreach ($attendance as $att) {
    if (date('Y-m-d', strtotime($att['attendance_date'] ?? '')) === date('Y-m-d')) {
        $todayCheckedIn = true;
        break;
    }
}
?>

<style>
    .emp-welcome {
        background: linear-gradient(135deg, #0f172a 0%, #1e293b 100%);
        color: #fff; border-radius: 16px; padding: 30px; margin-bottom: 24px;
        position: relative; overflow: hidden;
    }
    .emp-welcome::before {
        content: ''; position: absolute; top: 0; left: 0; right: 0; bottom: 0;
        background: url('data:image/svg+xml,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 100 100"><defs><pattern id="g" width="10" height="10" patternUnits="userSpaceOnUse"><path d="M 10 0 L 0 0 0 10" fill="none" stroke="rgba(255,255,255,0.08)" stroke-width="1"/></pattern></defs><rect width="100" height="100" fill="url(%23g)"/></svg>');
        opacity: 0.4;
    }
    .emp-welcome * { position: relative; z-index: 1; }
    .emp-stat {
        background: #fff; border-radius: 14px; padding: 22px; text-align: center;
        box-shadow: 0 4px 20px rgba(0,0,0,0.06); border: 1px solid #f1f5f9;
        transition: all 0.3s ease;
    }
    .emp-stat:hover { transform: translateY(-4px); box-shadow: 0 12px 30px rgba(0,0,0,0.1); }
    .emp-stat-icon {
        width: 52px; height: 52px; border-radius: 14px; display: flex;
        align-items: center; justify-content: center; font-size: 1.3rem; margin: 0 auto 12px; color: #fff;
    }
    .emp-stat-num { font-size: 2rem; font-weight: 800; color: #1e293b; line-height: 1; }
    .emp-stat-label { font-size: 0.8rem; color: #64748b; text-transform: uppercase; letter-spacing: 0.5px; margin-top: 4px; }

    .emp-card {
        background: #fff; border-radius: 14px; box-shadow: 0 4px 20px rgba(0,0,0,0.06);
        border: 1px solid #f1f5f9; margin-bottom: 20px; overflow: hidden;
    }
    .emp-card-header {
        padding: 16px 22px; border-bottom: 1px solid #f1f5f9; display: flex;
        justify-content: space-between; align-items: center; background: #fafbfc;
    }
    .emp-card-header h6 { margin: 0; font-weight: 700; color: #1e293b; }
    .emp-card-body { padding: 20px 22px; }

    .emp-action-btn {
        display: inline-flex; align-items: center; gap: 8px; padding: 10px 18px;
        border-radius: 10px; font-weight: 600; font-size: 0.85rem; text-decoration: none;
        transition: all 0.3s ease; border: none; cursor: pointer;
    }
    .emp-action-btn:hover { transform: translateY(-2px); }
    .emp-checkin { background: linear-gradient(135deg, #16a34a, #15803d); color: #fff; }
    .emp-checkin:hover { color: #fff; box-shadow: 0 6px 20px rgba(22,163,74,0.4); }
    .emp-checkout { background: linear-gradient(135deg, #dc2626, #b91c1c); color: #fff; }
    .emp-checkout:hover { color: #fff; box-shadow: 0 6px 20px rgba(220,38,38,0.4); }
    .emp-quick { background: linear-gradient(135deg, #0284c7, #0369a1); color: #fff; }
    .emp-quick:hover { color: #fff; box-shadow: 0 6px 20px rgba(2,132,199,0.4); }

    .emp-task-item {
        display: flex; align-items: center; padding: 14px 0; border-bottom: 1px solid #f1f5f9;
    }
    .emp-task-item:last-child { border-bottom: none; }
    .emp-task-badge {
        padding: 4px 10px; border-radius: 20px; font-size: 0.7rem; font-weight: 700; text-transform: uppercase;
    }
    .badge-pending { background: #fef3c7; color: #d97706; }
    .badge-in-progress { background: #dbeafe; color: #2563eb; }
    .badge-completed { background: #d1fae5; color: #059669; }

    .emp-activity-item {
        display: flex; align-items: flex-start; padding: 12px 0; border-bottom: 1px solid #f1f5f9;
    }
    .emp-activity-item:last-child { border-bottom: none; }
    .emp-activity-dot {
        width: 36px; height: 36px; border-radius: 50%; display: flex; align-items: center;
        justify-content: center; margin-right: 12px; font-size: 0.85rem; color: #fff; flex-shrink: 0;
    }

    .emp-attendance-row {
        display: flex; align-items: center; justify-content: space-between;
        padding: 10px 0; border-bottom: 1px solid #f1f5f9;
    }
    .emp-attendance-row:last-child { border-bottom: none; }

    @media (max-width: 768px) {
        .emp-welcome { padding: 20px; }
        .emp-welcome h4 { font-size: 1.2rem; }
        .emp-stat-num { font-size: 1.5rem; }
        .emp-action-btn { width: 100%; justify-content: center; }
    }
</style>

<div class="emp-welcome">
    <div class="row align-items-center">
        <div class="col-md-7">
            <h4 class="fw-bold mb-2">
                <i class="fas fa-user-tie me-2"></i>Welcome, <?= $employeeName ?>!
            </h4>
            <p class="mb-2 opacity-75">
                <?= date('l, F j, Y') ?> &mdash; <?= date('h:i A') ?>
            </p>
            <p class="mb-0 small opacity-60">
                <?php if (!empty($employee['department'])): ?>
                    Department: <?= htmlspecialchars(ucfirst($employee['department'])) ?>
                <?php endif; ?>
            </p>
        </div>
        <div class="col-md-5 text-md-end mt-3 mt-md-0">
            <?php if ($todayCheckedIn): ?>
                <button class="emp-action-btn emp-checkout" onclick="checkOut()">
                    <i class="fas fa-sign-out-alt"></i> Check Out
                </button>
            <?php else: ?>
                <button class="emp-action-btn emp-checkin" onclick="checkIn()">
                    <i class="fas fa-sign-in-alt"></i> Check In
                </button>
            <?php endif; ?>
            <a href="<?= BASE_URL ?>/employee/profile" class="emp-action-btn emp-quick mt-2">
                <i class="fas fa-user"></i> My Profile
            </a>
        </div>
    </div>
</div>

<div class="row g-3 mb-4">
    <div class="col-6 col-lg-3">
        <div class="emp-stat">
            <div class="emp-stat-icon"><i class="fas fa-tasks"></i></div>
            <div class="emp-stat-num"><?= $pendingTasks ?></div>
            <div class="emp-stat-label">Pending Tasks</div>
        </div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="emp-stat">
            <div class="emp-stat-icon"><i class="fas fa-check-circle"></i></div>
            <div class="emp-stat-num"><?= $completedTasks ?></div>
            <div class="emp-stat-label">Completed</div>
        </div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="emp-stat">
            <div class="emp-stat-icon"><i class="fas fa-calendar-check"></i></div>
            <div class="emp-stat-num"><?= $attendanceDays ?></div>
            <div class="emp-stat-label">Attendance Days</div>
        </div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="emp-stat">
            <div class="emp-stat-icon"><i class="fas fa-history"></i></div>
            <div class="emp-stat-num"><?= $totalActivities ?></div>
            <div class="emp-stat-label">Activities</div>
        </div>
    </div>
</div>

<!-- Employee Gamification & Badges Showcase -->
<?php
$stats = $gamify['stats'] ?? [];
$earnedBadges = !empty($user_badges) ? $user_badges : ($gamify['badges'] ?? []);
$earnedBadgeIds = !empty($earnedBadges) ? array_column($earnedBadges, 'badge_id') : [];
$earnedBadgeNames = !empty($earnedBadges) ? array_column($earnedBadges, 'name') : [];
$displayBadges = $all_badges ?? [];
$points = (int)($user_points ?? $stats['total_points'] ?? ($employee['total_points'] ?? 0));
$level = (int)($user_level ?? $stats['current_level'] ?? 1);
$nextLevelPoints = ($level >= 10) ? 10000 : max(100, $level * 300);
$progressPct = min(100, round(($points / max(1, $nextLevelPoints)) * 100));
$rankNumber = (int)($user_rank ?? (!empty($gamify['rank']) && $gamify['rank'] > 0 ? $gamify['rank'] : 1));
?>
<div class="row mb-4">
    <div class="col-12">
        <div class="card border-0 shadow-sm" style="border-radius: 14px; background: linear-gradient(135deg, #ffffff 0%, #f8fafc 100%);">
            <div class="card-body p-4">
                <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-3 pb-3 border-bottom gap-3">
                    <div class="d-flex align-items-center gap-3">
                        <div class="rounded-circle d-flex align-items-center justify-content-center shadow-sm" style="width: 52px; height: 52px; background: linear-gradient(135deg, #f59e0b, #d97706); color: white; font-size: 22px;">
                            <i class="fas fa-medal"></i>
                        </div>
                        <div>
                            <h5 class="fw-bold mb-0 text-dark d-flex align-items-center gap-2">
                                Achievements & Milestones
                                <span class="badge bg-warning text-dark rounded-pill px-2.5 py-1 small">Level <?= $level ?></span>
                            </h5>
                            <small class="text-muted">Earned <?= count($earnedBadges) ?> badges · <?= number_format($points) ?> XP Points</small>
                        </div>
                    </div>
                    <div class="d-flex align-items-center gap-2">
                        <span class="badge bg-primary bg-opacity-10 text-primary border border-primary border-opacity-25 px-3 py-2 rounded-pill fw-bold">
                            <i class="fas fa-trophy text-warning me-1"></i> Rank #<?= $rankNumber ?> on Staff Leaderboard
                        </span>
                    </div>
                </div>

                <!-- Level Progress Bar -->
                <div class="mb-3">
                    <div class="d-flex justify-content-between text-muted small fw-bold mb-1">
                        <span><i class="fas fa-flag text-primary me-1"></i> Level <?= $level ?> Progress</span>
                        <span class="text-dark"><?= number_format($points) ?> / <?= number_format($nextLevelPoints) ?> XP (<?= $progressPct ?>%)</span>
                    </div>
                    <div class="progress" style="height: 10px; border-radius: 6px; background-color: #e2e8f0;">
                        <div class="progress-bar" role="progressbar" style="width: <?= $progressPct ?>%; background: linear-gradient(90deg, #3b82f6, #f59e0b);" aria-valuenow="<?= $progressPct ?>" aria-valuemin="0" aria-valuemax="100"></div>
                    </div>
                </div>

                <!-- Badges Grid -->
                <?php if (!empty($displayBadges)): ?>
                <div class="d-flex flex-wrap gap-2">
                    <?php foreach (array_slice($displayBadges, 0, 8) as $b):
                        $isEarned = in_array($b['id'] ?? 0, $earnedBadgeIds) || in_array($b['name'] ?? '', $earnedBadgeNames);
                        $icon = !empty($b['icon']) ? $b['icon'] : 'award';
                    ?>
                    <div class="d-flex align-items-center gap-2 px-3 py-2 rounded-3 border <?= $isEarned ? 'border-warning border-opacity-50 bg-warning bg-opacity-10 shadow-sm' : 'border-light bg-light opacity-75' ?>" style="transition: all 0.2s ease;">
                        <i class="fas fa-<?= htmlspecialchars($icon) ?> <?= $isEarned ? 'text-warning' : 'text-secondary' ?> fs-5"></i>
                        <div>
                            <div class="fw-bold small text-dark"><?= htmlspecialchars($b['display_name'] ?? $b['name']) ?></div>
                            <small class="text-muted" style="font-size: 11px;"><?= $isEarned ? '✓ Unlocked' : htmlspecialchars($b['points_required'] ?? 0) . ' XP' ?></small>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<div class="row g-3">
    <div class="col-lg-8">
        <div class="emp-card">
            <div class="emp-card-header">
                <h6><i class="fas fa-tasks me-2"></i>My Tasks</h6>
                <a href="<?= BASE_URL ?>/employee/tasks" class="small text-decoration-none">View All</a>
            </div>
            <div class="emp-card-body">
                <?php if (!empty($tasks)): ?>
                    <?php foreach (array_slice($tasks, 0, 6) as $task): ?>
                        <div class="emp-task-item">
                            <div class="flex-grow-1">
                                <h6 class="mb-1"><?= htmlspecialchars($task['title'] ?? 'Untitled Task') ?></h6>
                                <small class="text-muted">
                                    <?php if (!empty($task['description'])): ?>
                                        <?= htmlspecialchars(mb_strimwidth($task['description'], 0, 60, '...')) ?>
                                    <?php endif; ?>
                                </small>
                                <br>
                                <small class="text-muted">
                                    <i class="fas fa-clock me-1"></i>
                                    <?= date('M d', strtotime($task['created_at'] ?? 'now')) ?>
                                    <?php if (!empty($task['priority'])): ?>
                                        &middot;
                                        <span class="text-uppercase fw-bold">
                                            <?= $task['priority'] ?>
                                        </span>
                                    <?php endif; ?>
                                </small>
                            </div>
                            <?php
                            $statusClass = 'badge-pending';
                            if (($task['status'] ?? '') === 'in_progress') $statusClass = 'badge-in-progress';
                            elseif (($task['status'] ?? '') === 'completed') $statusClass = 'badge-completed';
                            ?>
                            <span class="emp-task-badge <?= $statusClass ?>"><?= htmlspecialchars($task['status'] ?? 'pending') ?></span>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="text-center py-4">
                        <i class="fas fa-clipboard-check fa-2x text-muted mb-2"></i>
                        <p class="text-muted mb-0">No tasks assigned yet</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <div class="emp-card">
            <div class="emp-card-header">
                <h6><i class="fas fa-history me-2"></i>Recent Activity</h6>
                <a href="<?= BASE_URL ?>/employee/activities" class="small text-decoration-none">View All</a>
            </div>
            <div class="emp-card-body">
                <?php if (!empty($activities)): ?>
                    <?php foreach (array_slice($activities, 0, 5) as $activity): ?>
                        <div class="emp-activity-item">
                            <div class="emp-activity-dot">
                                <i class="fas fa-circle"></i>
                            </div>
                            <div class="flex-grow-1">
                                <p class="mb-1"><?= htmlspecialchars($activity['activity'] ?? $activity['description'] ?? 'Activity') ?></p>
                                <small class="text-muted"><?= date('M d, Y h:i A', strtotime($activity['created_at'] ?? 'now')) ?></small>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="text-center py-4">
                        <i class="fas fa-stream fa-2x text-muted mb-2"></i>
                        <p class="text-muted mb-0">No recent activities</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="emp-card">
            <div class="emp-card-header">
                <h6><i class="fas fa-calendar me-2"></i>Quick Links</h6>
            </div>
            <div class="emp-card-body">
                <div class="d-grid gap-2">
                    <a href="<?= BASE_URL ?>/employee/ai-coach" class="emp-action-btn emp-quick justify-content-center" style="background:linear-gradient(135deg,#7c3aed,#4f46e5);border-color:transparent;color:#fff;">
                        <i class="fas fa-robot"></i> AI Coach
                    </a>
                    <a href="<?= BASE_URL ?>/employee/tasks" class="emp-action-btn emp-quick justify-content-center">
                        <i class="fas fa-clipboard-list"></i> My Tasks
                    </a>
                    <a href="<?= BASE_URL ?>/employee/attendance" class="emp-action-btn emp-quick justify-content-center">
                        <i class="fas fa-fingerprint"></i> Attendance
                    </a>
                    <a href="<?= BASE_URL ?>/employee/leaves" class="emp-action-btn emp-quick justify-content-center">
                        <i class="fas fa-umbrella-beach"></i> Apply Leave
                    </a>
                    <a href="<?= BASE_URL ?>/employee/payroll" class="emp-action-btn emp-quick justify-content-center">
                        <i class="fas fa-money-check-alt"></i> Payroll
                    </a>
                    <a href="<?= BASE_URL ?>/employee/documents" class="emp-action-btn emp-quick justify-content-center">
                        <i class="fas fa-file-alt"></i> Documents
                    </a>
                    <a href="<?= BASE_URL ?>/employee/performance" class="emp-action-btn emp-quick justify-content-center">
                        <i class="fas fa-chart-line"></i> Performance
                    </a>
                </div>
            </div>
        </div>

        <div class="emp-card">
            <div class="emp-card-header">
                <h6><i class="fas fa-calendar-check me-2"></i>Attendance This Week</h6>
            </div>
            <div class="emp-card-body">
                <?php
                $weekDays = [];
                for ($i = 6; $i >= 0; $i--) {
                    $date = date('Y-m-d', strtotime("-{$i} days"));
                    $dayLabel = date('D', strtotime($date));
                    $checkedIn = false;
                    foreach ($attendance as $att) {
                        if (date('Y-m-d', strtotime($att['attendance_date'] ?? '')) === $date) {
                            $checkedIn = true;
                            break;
                        }
                    }
                    $weekDays[] = ['date' => $date, 'day' => $dayLabel, 'checked' => $checkedIn];
                }
                ?>
                <div class="d-flex justify-content-between">
                    <?php foreach ($weekDays as $wd): ?>
                        <div class="text-center">
                            <div >
                                <?php if ($wd['checked']): ?>
                                    <i class="fas fa-check"></i>
                                <?php else: ?>
                                    <?= strtoupper(substr($wd['day'], 0, 1)) ?>
                                <?php endif; ?>
                            </div>
                            <small class="text-muted"><?= $wd['day'] ?></small>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>

        <div class="emp-card">
            <div class="emp-card-header">
                <h6><i class="fas fa-chart-pie me-2"></i>Performance</h6>
            </div>
            <div class="emp-card-body">
                <div class="mb-3">
                    <div class="d-flex justify-content-between mb-1">
                        <small class="text-muted">Tasks Completed</small>
                        <small class="fw-bold"><?= $completedTasks ?></small>
                    </div>
                    <div class="progress">
                        <div class="progress-bar" role="progressbar" ></div>
                    </div>
                </div>
                <div class="mb-3">
                    <div class="d-flex justify-content-between mb-1">
                        <small class="text-muted">Pending Tasks</small>
                        <small class="fw-bold"><?= $pendingTasks ?></small>
                    </div>
                    <div class="progress">
                        <div class="progress-bar" role="progressbar" ></div>
                    </div>
                </div>
                <div class="text-center mt-3">
                    <div class="fw-bold">
                        <?= ($completedTasks + $pendingTasks) > 0 ? round(($completedTasks / ($completedTasks + $pendingTasks)) * 100) : 0 ?>%
                    </div>
                    <small class="text-muted">Completion Rate</small>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
// S836: router gates every POST; a native fetch() must carry the session token.
const ATT_CSRF = <?= json_encode($_SESSION['csrf_token'] ?? '') ?>;
// Best-effort browser geolocation for the geo-attendance record (same
// employee_checkins row as the mobile app). Denial/timeout/unsupported
// resolves to {} and check-in/out proceed legacy-only — location consent
// must never block attendance.
function getGeoPosition() {
    return new Promise(function (resolve) {
        if (!navigator.geolocation) { resolve({}); return; }
        var timer = setTimeout(function () { resolve({}); }, 5000);
        navigator.geolocation.getCurrentPosition(function (pos) {
            clearTimeout(timer);
            resolve({
                latitude: pos.coords.latitude,
                longitude: pos.coords.longitude,
                accuracy_m: pos.coords.accuracy,
                altitude_m: pos.coords.altitude,
                speed_kmh: pos.coords.speed !== null ? pos.coords.speed * 3.6 : null
            });
        }, function () { clearTimeout(timer); resolve({}); }, { timeout: 4500, maximumAge: 60000 });
    });
}
async function checkIn() {
    try {
        const pos = await getGeoPosition();
        const res = await fetch('<?= BASE_URL ?>/employee/checkin', { method: 'POST', headers: {'Content-Type':'application/json', 'X-CSRF-Token': ATT_CSRF}, body: JSON.stringify(pos) });
        const data = await res.json();
        if (data.success) { showToast('success', 'Checked in successfully!'); setTimeout(() => location.reload(), 1000); }
        else { showToast('error', data.message || 'Check-in failed'); }
    } catch(e) { showToast('error', 'Network error. Please try again.'); }
}

async function checkOut() {
    try {
        const pos = await getGeoPosition();
        const res = await fetch('<?= BASE_URL ?>/employee/checkout', { method: 'POST', headers: {'Content-Type':'application/json', 'X-CSRF-Token': ATT_CSRF}, body: JSON.stringify(pos) });
        const data = await res.json();
        if (data.success) { showToast('success', 'Checked out successfully!'); setTimeout(() => location.reload(), 1000); }
        else { showToast('error', data.message || 'Check-out failed'); }
    } catch(e) { showToast('error', 'Network error. Please try again.'); }
}

function showToast(type, message) {
    const alertClass = type === 'success' ? 'alert-success' : 'alert-danger';
    const el = document.createElement('div');
    el.className = `alert ${alertClass} alert-dismissible fade show position-fixed`;
    el.style.cssText = 'top:20px;right:20px;z-index:9999;min-width:300px;';
    el.innerHTML = `${message}<button type="button" class="btn-close" data-bs-dismiss="alert"></button>`;
    document.body.appendChild(el);
    setTimeout(() => { if (el.parentNode) el.remove(); }, 4000);
}
</script>
