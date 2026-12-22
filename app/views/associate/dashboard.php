<?php
$associate = $associate ?? [];
$network = $network ?? [];
$commissions = $commissions ?? [];
$stats = $stats ?? [];
$page_title = $page_title ?? __('assoc_dashboard');
$base = defined('BASE_URL') ? BASE_URL : '/' . trim(dirname($_SERVER['SCRIPT_NAME'] ?? ''), '/');

$totalEarnings = $total_commissions ?? $stats['total_earnings'] ?? 0;
$monthEarnings = $stats['month_earnings'] ?? 0;
$networkSize = $team_size ?? $stats['network_size'] ?? 0;
$directReferrals = $direct_referrals ?? $stats['direct_referrals'] ?? 0;
$walletBalance = $wallet_balance ?? $stats['wallet_balance'] ?? 0;
$pendingCommissions = $pending_commissions ?? $stats['pending_commissions'] ?? 0;
$activeLeads = count($recent_leads ?? []) ?: ($stats['active_leads'] ?? 0);
$pendingBookings = $my_bookings ?? $stats['pending_bookings'] ?? 0;
$rank = htmlspecialchars($user['rank'] ?? $associate['rank'] ?? 'associate');

// Enhanced Rank Colors for modern look
$rankTheme = 'primary';
$rankColors = [
    'associate' => '#94a3b8', 
    'senior_associate' => '#f59e0b', 
    'bdm' => '#3b82f6',
    'sr_bdm' => '#06b6d4', 
    'vice_president' => '#8b5cf6', 
    'president' => '#ef4444', 
    'site_manager' => '#10b981'
];
$rankColorHex = $rankColors[$rank] ?? '#64748b';

if (in_array($rank, ['sr_bdm', 'vice_president', 'president', 'site_manager'])) $rankTheme = 'danger';
elseif (in_array($rank, ['bdm', 'sr_associate'])) $rankTheme = 'info';
?>

<style>
/* Modern Glassmorphism & Micro-animations */
:root {
    --glass-bg: rgba(255, 255, 255, 0.9);
    --glass-border: rgba(255, 255, 255, 0.2);
    --card-shadow: 0 8px 32px rgba(31, 38, 135, 0.07);
    --rank-color: <?= $rankColorHex ?>;
}

body {
    background-color: #f8fafc;
}

.modern-welcome {
    background: linear-gradient(135deg, #1e293b 0%, #0f172a 100%);
    border-radius: 20px;
    padding: 35px;
    margin-bottom: 30px;
    position: relative;
    overflow: hidden;
    color: #f8fafc;
    box-shadow: 0 15px 35px rgba(15, 23, 42, 0.2);
}

.modern-welcome::after {
    content: '';
    position: absolute;
    top: -50%;
    right: -20%;
    width: 300px;
    height: 300px;
    background: radial-gradient(circle, var(--rank-color) 0%, transparent 70%);
    opacity: 0.15;
    filter: blur(40px);
}

.stat-card-glass {
    background: var(--glass-bg);
    backdrop-filter: blur(10px);
    -webkit-backdrop-filter: blur(10px);
    border: 1px solid var(--glass-border);
    border-radius: 16px;
    padding: 24px;
    transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
    box-shadow: var(--card-shadow);
    height: 100%;
    position: relative;
    overflow: hidden;
}

.stat-card-glass::before {
    content: '';
    position: absolute;
    top: 0; left: 0; width: 100%; height: 4px;
    background: var(--icon-bg, #cbd5e1);
    transition: height 0.3s ease;
}

.stat-card-glass:hover {
    transform: translateY(-5px);
    box-shadow: 0 20px 40px rgba(0,0,0,0.1);
}

.stat-card-glass:hover::before {
    height: 6px;
}

.stat-icon-wrapper {
    width: 54px;
    height: 54px;
    border-radius: 14px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 1.4rem;
    color: #fff;
    margin-bottom: 16px;
    background: var(--icon-bg);
    box-shadow: 0 8px 16px var(--icon-shadow);
}

.stat-value {
    font-size: 1.8rem;
    font-weight: 800;
    color: #0f172a;
    letter-spacing: -0.5px;
    line-height: 1.2;
}

.stat-label {
    font-size: 0.85rem;
    color: #64748b;
    font-weight: 600;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    margin-top: 8px;
}

.action-pill {
    padding: 10px 20px;
    border-radius: 30px;
    font-weight: 600;
    font-size: 0.85rem;
    display: inline-flex;
    align-items: center;
    gap: 8px;
    transition: all 0.2s ease;
    border: none;
    background: rgba(255,255,255,0.1);
    color: #fff;
    backdrop-filter: blur(5px);
    text-decoration: none;
}

.action-pill:hover {
    background: rgba(255,255,255,0.2);
    color: #fff;
    transform: translateY(-2px);
}

.action-pill.primary-pill {
    background: var(--rank-color);
    box-shadow: 0 4px 15px rgba(0,0,0,0.2);
}
.action-pill.primary-pill:hover {
    filter: brightness(1.1);
}

.rank-badge-modern {
    background: var(--rank-color);
    padding: 8px 16px;
    border-radius: 12px;
    font-weight: 700;
    letter-spacing: 0.5px;
    text-transform: uppercase;
    font-size: 0.8rem;
    box-shadow: 0 4px 15px rgba(0,0,0,0.15);
}

.list-card {
    background: #fff;
    border-radius: 16px;
    border: none;
    box-shadow: var(--card-shadow);
    padding: 20px;
}

.list-item-row {
    padding: 14px 16px;
    border-radius: 12px;
    transition: background 0.2s;
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 8px;
}
.list-item-row:hover {
    background: #f8fafc;
}
</style>

<!-- Welcome Section -->
<div class="modern-welcome">
    <div class="row align-items-center position-relative">
        <div class="col-md-7">
            <div class="d-flex align-items-center gap-3 mb-3">
                <div class="rank-badge-modern">
                    <i class="fas fa-gem me-1"></i> <?= ucfirst(str_replace('_', ' ', $rank)) ?>
                </div>
                <span class="opacity-75 small"><i class="far fa-calendar-alt me-1"></i> <?= date('l, F j, Y') ?></span>
            </div>
            
            <h2 class="fw-bold mb-2">
                Welcome back, <?= htmlspecialchars($_SESSION['user_name'] ?? 'Associate') ?>!
            </h2>
            <p class="mb-0 text-white-50">
                Referral Code: <strong class="text-white fs-5 ms-1"><?= htmlspecialchars($user['referral_code'] ?? $_SESSION['referral_code'] ?? 'N/A') ?></strong>
            </p>
        </div>
        <div class="col-md-5 text-md-end mt-4 mt-md-0">
            <div class="d-flex flex-wrap gap-2 justify-content-md-end">
                <a href="<?= BASE_URL ?>/associate/salary" class="action-pill" style="background: rgba(245, 158, 11, 0.2); border: 1px solid rgba(245, 158, 11, 0.4);">
                    <i class="fas fa-hand-holding-usd text-warning"></i> Career Salary
                </a>
                <a href="<?= BASE_URL ?>/associate/allowances" class="action-pill">
                    <i class="fas fa-gas-pump text-success"></i> Allowances
                </a>
                <a href="<?= BASE_URL ?>/associate/rewards" class="action-pill" style="background: rgba(124, 58, 237, 0.2); border: 1px solid rgba(124, 58, 237, 0.4);">
                    <i class="fas fa-trophy text-warning"></i> Rewards
                </a>
                <a href="<?= BASE_URL ?>/associate/offers" class="action-pill" style="background: rgba(239, 68, 68, 0.2); border: 1px solid rgba(239, 68, 68, 0.4);">
                    <i class="fas fa-gift text-danger"></i> Festive Offers
                </a>
                <a href="<?= BASE_URL ?>/associate/leads" class="action-pill">
                    <i class="fas fa-users"></i> Leads
                </a>
                <a href="<?= BASE_URL ?>/associate/messages" class="action-pill" style="background: rgba(13, 148, 136, 0.2); border: 1px solid rgba(13, 148, 136, 0.4);">
                    <i class="fas fa-comments text-info"></i> Property Messages
                    <?php if (($unread_messages ?? 0) > 0): ?>
                        <span class="badge bg-danger ms-1"><?= (int)$unread_messages ?></span>
                    <?php endif; ?>
                </a>
                <a href="<?= BASE_URL ?>/associate/crm" class="action-pill">
                    <i class="fas fa-funnel-dollar"></i> CRM
                </a>
                <a href="<?= BASE_URL ?>/properties" class="action-pill" target="_blank">
                    <i class="fas fa-images text-info"></i> Projects &amp; Gallery
                </a>
                <?php 
                $myRefCode = $user['referral_code'] ?? $_SESSION['referral_code'] ?? '';
                if (!empty($myRefCode)): ?>
                <a href="<?= BASE_URL ?>/p/<?= urlencode($myRefCode) ?>" class="action-pill" target="_blank" style="background: rgba(16, 185, 129, 0.2); border: 1px solid rgba(16, 185, 129, 0.4);">
                    <i class="fas fa-id-card text-success"></i> My Visiting Card
                </a>
                <?php endif; ?>
                <a href="<?= BASE_URL ?>/associate/book-plot" class="action-pill primary-pill">
                    <i class="fas fa-file-signature"></i> Book Plot
                </a>
            </div>
        </div>
    </div>
</div>

<?php
// Approval status badge for associate/agent
$regStatus = $user['registration_status'] ?? 'pending';
$statusConfig = [
    'approved' => ['label' => 'Approved & Active', 'type' => 'success', 'icon' => 'fa-check-circle'],
    'pending' => ['label' => 'Pending Approval', 'type' => 'warning', 'icon' => 'fa-clock'],
    'rejected' => ['label' => 'Rejected', 'type' => 'danger', 'icon' => 'fa-times-circle'],
];
$sc = $statusConfig[$regStatus] ?? $statusConfig['pending'];
?>
<div class="alert alert-<?= $sc['type'] ?> d-flex align-items-center gap-3 mb-4 rounded-3 shadow-sm" role="alert">
    <i class="fas <?= $sc['icon'] ?> fa-lg"></i>
    <div>
        <strong>Account Status: <?= $sc['label'] ?></strong>
        <?php if ($regStatus === 'pending'): ?>
            <div class="small mt-1 opacity-75">Your associate account is under review. You can browse and add properties, but commissions and withdrawals will be enabled after approval.</div>
        <?php elseif ($regStatus === 'rejected'): ?>
            <div class="small mt-1 opacity-75">Please contact support for more information regarding your account status.</div>
        <?php else: ?>
            <div class="small mt-1 opacity-75">Your associate account is verified. All commission payouts, booking tools, and downline referral tracking are active.</div>
        <?php endif; ?>
    </div>
</div>

<?php
$festiveData = $festive_offers_data ?? [];
$activeFestiveCount = (int)($festiveData['active_count'] ?? 0);
$eligibleFestiveCount = (int)($festiveData['eligible_count'] ?? 0);
if ($activeFestiveCount > 0):
?>
<!-- ACTIVE FESTIVAL REWARDS & CAMPAIGNS ALERT -->
<div class="card border-0 shadow-sm mb-4" style="background: linear-gradient(135deg, #7c2d12 0%, #ea580c 100%); color: #fff; border-radius: 16px;">
    <div class="card-body p-4">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
            <div class="d-flex align-items-center gap-3">
                <div class="rounded-circle bg-white bg-opacity-20 p-3 text-white">
                    <i class="fas fa-gift fa-2x text-warning"></i>
                </div>
                <div>
                    <div class="d-flex align-items-center gap-2 mb-1">
                        <span class="badge bg-warning text-dark fw-bold px-2 py-1">FESTIVAL SPECIAL</span>
                        <?php if ($eligibleFestiveCount > 0): ?>
                            <span class="badge bg-success text-white fw-bold px-2 py-1">
                                <i class="fas fa-trophy me-1"></i> <?= $eligibleFestiveCount ?> REWARD(S) READY TO CLAIM!
                            </span>
                        <?php endif; ?>
                    </div>
                    <h5 class="fw-bold mb-1 text-white">त्योहार विशेष ऑफर्स व नकद रिवॉर्ड्स (Festive Campaigns Live)</h5>
                    <p class="mb-0 text-white-50 small">
                        सामान्य कमीशन के अलावा अतिरिक्त नकद बोनस, सोने-चांदी के सिक्के, एलईडी टीवी व टूर पैकेज जीतें!
                    </p>
                </div>
            </div>
            <div>
                <a href="<?= BASE_URL ?>/associate/offers" class="btn btn-warning text-dark fw-bold px-4 py-2 rounded-pill shadow-sm">
                    <i class="fas fa-eye me-1"></i> ऑफर्स व प्रोग्रेस देखें (View & Claim)
                </a>
            </div>
        </div>
    </div>
</div>
<?php endif; ?>

<?php if (!empty($salary_data)): ?>
<?php
    $curTarget = $salary_data['current_target'] ?? [];
    $balVol = (float)($salary_data['balanced_volume'] ?? 0.0);
    $tarVol = (float)($curTarget['target_volume'] ?? 1500000.0);
    $progPct = min(100.0, round(($balVol / max(1.0, $tarVol)) * 100.0, 1));
    $maintAct = $salary_data['maintenance']['activity'] ?? [];
    $isMaintOk = !empty($salary_data['maintenance']['is_qualified']);
    $fastStart = $salary_data['fast_start'] ?? [];
?>
<!-- PERMANENT LEADERSHIP CAREER SALARY PROGRESS & PERFORMANCE MONITOR -->
<div class="card border-0 shadow-sm mb-4" style="background: linear-gradient(135deg, #0f172a 0%, #1e293b 100%); color: #fff; border-radius: 16px;">
    <div class="card-body p-4">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-3">
            <div>
                <span class="badge bg-primary text-white px-2 py-1 fw-bold me-2">
                    <i class="fas fa-award me-1"></i> परमानेंट लीडरशिप करियर सैलरी प्लान
                </span>
                <span class="text-white-50 small">Target: <strong><?= htmlspecialchars($curTarget['name'] ?? 'Target 1') ?> (₹<?= number_format($tarVol) ?>)</strong></span>
            </div>
            <div class="d-flex align-items-center gap-2">
                <?php if ($isMaintOk): ?>
                    <span class="badge bg-success"><i class="fas fa-check-circle me-1"></i> Active Monthly Maintenance</span>
                <?php else: ?>
                    <span class="badge bg-warning text-dark"><i class="fas fa-clock me-1"></i> Action Needed (Hold Risk)</span>
                <?php endif; ?>
                <a href="<?= BASE_URL ?>/associate/salary" class="btn btn-warning btn-sm fw-bold">
                    View Full Plan <i class="fas fa-arrow-right ms-1"></i>
                </a>
            </div>
        </div>

        <div class="row g-3 align-items-center">
            <div class="col-md-7">
                <div class="d-flex justify-content-between small text-white-50 mb-1">
                    <span>40:60 Balanced Volume: <strong>₹<?= number_format($balVol) ?></strong></span>
                    <span>Goal: <strong>₹<?= number_format($tarVol) ?> (₹<?= number_format((float)($curTarget['monthly_payout'] ?? 5000)) ?>/mo)</strong></span>
                </div>
                <div class="progress" style="height: 10px; background: rgba(255,255,255,0.15);">
                    <div class="progress-bar bg-warning" style="width: <?= $progPct ?>%;"></div>
                </div>
                <div class="d-flex justify-content-between text-white-50 small mt-1" style="font-size: 11px;">
                    <span>Progress: <?= $progPct ?>%</span>
                    <span><?= (int)($curTarget['days_left'] ?? 0) ?> days left in window</span>
                </div>
            </div>
            <div class="col-md-5">
                <div class="d-flex gap-2">
                    <div class="p-2 rounded bg-white bg-opacity-10 flex-fill text-center">
                        <small class="text-white-50 d-block" style="font-size: 11px;">इस माह की सेल</small>
                        <strong class="text-white">₹<?= number_format((float)($maintAct['sales_volume'] ?? 0)) ?></strong>
                        <small class="text-white-50 d-block" style="font-size: 10px;">/ ₹50,000</small>
                    </div>
                    <div class="p-2 rounded bg-white bg-opacity-10 flex-fill text-center">
                        <small class="text-white-50 d-block" style="font-size: 11px;">वेरिफाइड विजिट्स</small>
                        <strong class="text-white"><?= (int)($maintAct['verified_visits'] ?? 0) ?> / 2</strong>
                        <small class="text-white-50 d-block" style="font-size: 10px;">साइट विजिट्स</small>
                    </div>
                    <?php if (!empty($fastStart['in_window']) && empty($fastStart['awarded'])): ?>
                    <div class="p-2 rounded bg-warning bg-opacity-25 border border-warning flex-fill text-center">
                        <small class="text-warning d-block fw-bold" style="font-size: 11px;">Fast-Start</small>
                        <strong class="text-warning">₹2,100</strong>
                        <small class="text-white-50 d-block" style="font-size: 10px;"><?= (int)($fastStart['days_remaining'] ?? 0) ?>d left</small>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>
<?php endif; ?>

<!-- Primary Stats -->
<div class="row g-4 mb-4">
    <div class="col-6 col-lg-3">
        <div class="stat-card-glass">
            <div class="stat-icon-wrapper"><i class="fas fa-wallet"></i></div>
            <div class="stat-value">₹<?= number_format($walletBalance) ?></div>
            <div class="stat-label">Wallet Balance</div>
        </div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="stat-card-glass">
            <div class="stat-icon-wrapper"><i class="fas fa-rupee-sign"></i></div>
            <div class="stat-value">₹<?= number_format($totalEarnings) ?></div>
            <div class="stat-label">Earnings (commission ledger)</div>
        </div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="stat-card-glass">
            <div class="stat-icon-wrapper"><i class="fas fa-clock"></i></div>
            <div class="stat-value">₹<?= number_format($pendingCommissions) ?></div>
            <div class="stat-label">Pending Commission</div>
        </div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="stat-card-glass">
            <div class="stat-icon-wrapper"><i class="fas fa-sitemap"></i></div>
            <div class="stat-value"><?= number_format($networkSize) ?></div>
            <div class="stat-label">Network Size</div>
        </div>
    </div>
</div>

<!-- Morning Post Widget (marketing) -->
<?php include __DIR__ . '/../components/marketing/morning_widget.php'; ?>

<!-- Secondary Stats -->
<div class="row g-4 mb-5">
    <div class="col-6 col-lg-3">
        <div class="stat-card-glass">
            <div class="d-flex align-items-center gap-3">
                <div class="stat-icon-wrapper mb-0" style="width:44px;height:44px;font-size:1.15rem;background:#f1f5f9;color:#2563eb;"><i class="fas fa-user-plus"></i></div>
                <div>
                    <div class="stat-value"><?= number_format($directReferrals) ?></div>
                    <div class="stat-label">Direct Referrals</div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="stat-card-glass">
            <div class="d-flex align-items-center gap-3">
                <div class="stat-icon-wrapper mb-0" style="width:44px;height:44px;font-size:1.15rem;background:#f1f5f9;color:#16a34a;"><i class="fas fa-calendar-check"></i></div>
                <div>
                    <div class="stat-value">₹<?= number_format($monthEarnings) ?></div>
                    <div class="stat-label">This Month</div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="stat-card-glass">
            <div class="d-flex align-items-center gap-3">
                <div class="stat-icon-wrapper mb-0" style="width:44px;height:44px;font-size:1.15rem;background:#f1f5f9;color:#ea580c;"><i class="fas fa-address-book"></i></div>
                <div>
                    <div class="stat-value"><?= number_format($activeLeads) ?></div>
                    <div class="stat-label">Active Leads</div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="stat-card-glass">
            <div class="d-flex align-items-center gap-3">
                <div class="stat-icon-wrapper mb-0" style="width:44px;height:44px;font-size:1.15rem;background:#f1f5f9;color:#7c3aed;"><i class="fas fa-file-contract"></i></div>
                <div>
                    <div class="stat-value"><?= number_format($pendingBookings) ?></div>
                    <div class="stat-label">Pending Bookings</div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Today's Actions: what to do first -->
<?php $ta = $today_actions ?? ['followups_due' => 0, 'visits_today' => 0, 'unresponded' => 0]; ?>
<div class="card border-0 shadow-sm mb-4">
    <div class="card-body py-3 d-flex flex-wrap gap-4 align-items-center">
        <strong><i class="fas fa-bolt text-warning me-2"></i><?= __('assoc_dash_today', [], "Today's Actions") ?></strong>
        <a href="<?= BASE_URL ?>/associate/followups" class="text-decoration-none"><span class="badge bg-<?= $ta['followups_due'] > 0 ? 'danger' : 'success' ?> fs-6"><?= (int)$ta['followups_due'] ?></span> <small class="text-muted"><?= __('assoc_dash_fu_due', [], 'follow-ups due') ?></small></a>
        <a href="<?= BASE_URL ?>/associate/site-visits" class="text-decoration-none"><span class="badge bg-primary fs-6"><?= (int)$ta['visits_today'] ?></span> <small class="text-muted"><?= __('assoc_dash_visits', [], 'visits today') ?></small></a>
        <a href="<?= BASE_URL ?>/associate/leads" class="text-decoration-none"><span class="badge bg-<?= $ta['unresponded'] > 0 ? 'warning text-dark' : 'success' ?> fs-6"><?= (int)$ta['unresponded'] ?></span> <small class="text-muted"><?= __('assoc_dash_unresp', [], 'awaiting first response') ?></small></a>
    </div>
</div>

<!-- Booking & EMI Quick Stats -->
<div class="row g-4 mb-4">
    <div class="col-6 col-lg-3">
        <div class="stat-card-glass">
            <div class="d-flex align-items-center gap-3">
                <div><i class="fas fa-file-contract text-primary"></i></div>
                <div>
                    <div class="stat-value"><?= number_format($my_bookings ?? 0) ?></div>
                    <div class="stat-label">My Bookings</div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="stat-card-glass">
            <div class="d-flex align-items-center gap-3">
                <div><i class="fas fa-exclamation-triangle text-danger"></i></div>
                <div>
                    <div class="stat-value"><?= number_format($overdue_emis ?? 0) ?></div>
                    <div class="stat-label">Overdue EMIs</div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="stat-card-glass">
            <div class="d-flex align-items-center gap-3">
                <div><i class="fas fa-calendar-alt text-warning"></i></div>
                <div>
                    <div class="stat-value">₹<?= number_format($emi_this_month ?? 0) ?></div>
                    <div class="stat-label">EMI This Month</div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="stat-card-glass">
            <div class="d-flex align-items-center gap-3">
                <div><i class="fas fa-building text-info"></i></div>
                <div>
                    <div class="stat-value"><?= number_format(count($my_properties ?? [])) ?></div>
                    <div class="stat-label">Listed Properties</div>
                </div>
                <div class="ms-auto">
                    <a href="<?= BASE_URL ?>/associate/my-bookings" class="btn btn-sm btn-outline-primary fw-bold rounded-pill px-2 py-1" style="font-size: 0.75rem;" title="View all bookings & properties">All</a>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Team Monthly Sales Volume (L1/L2/L3) -->
<?php $teamVolume = $team_volume ?? ['L1' => ['sqft' => 0, 'value' => 0, 'deals' => 0], 'L2' => ['sqft' => 0, 'value' => 0, 'deals' => 0], 'L3' => ['sqft' => 0, 'value' => 0, 'deals' => 0]]; ?>
<div class="row mb-4">
    <div class="col-12">
        <div class="list-card">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h5 class="fw-bold m-0"><i class="fas fa-chart-bar text-success me-2"></i>Team Volume — <?= date('F Y') ?></h5>
                <a href="<?= BASE_URL ?>/associate/network/tree" class="btn btn-sm btn-light rounded-pill px-3 fw-bold">View Team</a>
            </div>
            <div class="row g-3 text-center">
                <?php foreach (['L1', 'L2', 'L3'] as $gen):
                    $gv = $teamVolume[$gen] ?? ['sqft' => 0, 'value' => 0, 'deals' => 0]; ?>
                <div class="col-4">
                    <div class="border rounded-3 p-3 h-100">
                        <div class="badge bg-primary mb-2"><?= $gen ?></div>
                        <div class="fw-bold fs-5"><?= number_format((float)($gv['sqft'] ?? 0)) ?> <small class="text-muted fs-6">sqft</small></div>
                        <div class="small text-muted">Rs.<?= number_format((float)($gv['value'] ?? 0)) ?> · <?= (int)($gv['deals'] ?? 0) ?> deals</div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
</div>

<!-- Gamification & Badges Showcase -->
<?php
$earnedBadgeIds = !empty($user_badges) ? array_column($user_badges, 'badge_id') : [];
$earnedBadgeNames = !empty($user_badges) ? array_column($user_badges, 'name') : [];
$displayBadges = !empty($all_badges) ? $all_badges : [];
$points = $user_points ?? (int)($associate['total_points'] ?? 0);
$level = $user_level ?? (int)($associate['current_level'] ?? 1);
$nextLevelPoints = ($level >= 10) ? 10000 : max(100, $level * 300);
$progressPct = min(100, round(($points / max(1, $nextLevelPoints)) * 100));
?>
<div class="row mb-4">
    <div class="col-12">
        <div class="list-card border-0 shadow-sm" style="background: linear-gradient(135deg, #ffffff 0%, #f8fafc 100%);">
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
                        <small class="text-muted">Earned <?= count($earnedBadgeIds) ?> badges · <?= number_format($points) ?> XP Points</small>
                    </div>
                </div>
                <div class="d-flex align-items-center gap-2">
                    <span class="badge bg-primary-subtle text-primary border border-primary-subtle px-3 py-2 rounded-pill fw-bold">
                        <i class="fas fa-trophy text-warning me-1"></i> Rank #<?= $user_rank ?? 1 ?> on Leaderboard
                    </span>
                </div>
            </div>

            <!-- Level Progress Bar -->
            <div class="mb-4">
                <div class="d-flex justify-content-between text-muted small fw-bold mb-1">
                    <span><i class="fas fa-flag text-primary me-1"></i> Level <?= $level ?> Progress</span>
                    <span class="text-dark"><?= number_format($points) ?> / <?= number_format($nextLevelPoints) ?> XP (<?= $progressPct ?>%)</span>
                </div>
                <div class="progress" style="height: 10px; border-radius: 6px; background-color: #e2e8f0;">
                    <div class="progress-bar bg-gradient-warning" role="progressbar" style="width: <?= $progressPct ?>%; background: linear-gradient(90deg, #3b82f6, #f59e0b);" aria-valuenow="<?= $progressPct ?>" aria-valuemin="0" aria-valuemax="100"></div>
                </div>
            </div>

            <!-- Badges Grid -->
            <?php if (!empty($displayBadges)): ?>
            <div class="d-flex flex-wrap gap-2">
                <?php foreach (array_slice($displayBadges, 0, 8) as $b): 
                    $isEarned = in_array($b['id'] ?? 0, $earnedBadgeIds) || in_array($b['name'] ?? '', $earnedBadgeNames);
                    $icon = !empty($b['icon']) ? $b['icon'] : 'award';
                ?>
                <div class="d-flex align-items-center gap-2 px-3 py-2 rounded-3 border <?= $isEarned ? 'border-warning-subtle bg-warning-subtle shadow-sm' : 'border-light bg-light opacity-60' ?>" style="transition: all 0.2s ease;">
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

<!-- FOMO & Rank Progress Section -->
<div class="row mb-4">
    <div class="col-12">
        <div class="list-card border-0 shadow-lg position-relative overflow-hidden">
            <div class="position-absolute top-0 end-0 p-3 opacity-10">
                <i class="fas fa-chart-line fa-8x text-primary"></i>
            </div>
            <div class="d-flex flex-column flex-md-row align-items-md-center position-relative z-1">
                <div class="me-md-4 mb-3 mb-md-0 text-center text-md-start">
                    <div class="bg-warning-subtle text-warning rounded-circle d-inline-flex align-items-center justify-content-center mb-2 shadow-sm" style="width: 48px; height: 48px;">
                        <i class="fas fa-level-up-alt fa-2x"></i>
                    </div>
                </div>
                <div class="flex-grow-1">
                    <h5 class="fw-bold mb-1 text-dark">Unlock Next Tier Earnings! <span class="badge bg-danger ms-2 shadow-sm pulse-badge"><i class="fas fa-fire me-1"></i> Don't Miss Out!</span></h5>
                    <p class="text-muted mb-2">You are currently a <strong class="text-primary"><?= ucfirst(str_replace('_', ' ', $rank)) ?></strong>. Your team is growing fast! Upgrade to the next rank to unlock <strong>higher commission percentages</strong> and exclusive pool bonuses.</p>
                    <div class="progress mb-2 shadow-sm" style="height: 8px;">
                        <div class="progress-bar bg-warning progress-bar-striped progress-bar-animated" role="progressbar" style="width: <?= min(100, max(20, $progressPct)) ?>%"></div>
                    </div>
                    <div class="d-flex justify-content-between text-muted small fw-bold">
                        <span class="text-primary"><i class="fas fa-check-circle me-1"></i> Current: <?= ucfirst(str_replace('_', ' ', $rank)) ?></span>
                        <span class="text-warning text-darken"><i class="fas fa-lock-open me-1"></i> Next Tier close!</span>
                    </div>
                </div>
                <div class="ms-md-4 mt-3 mt-md-0 text-center text-md-end">
                    <a href="<?= BASE_URL ?>/associate/network" class="btn btn-warning rounded-pill fw-bold px-4 shadow text-dark border-0 py-2">
                        <i class="fas fa-bolt me-1"></i> Grow Team Now
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
@keyframes pulse-animation {
    0% { transform: scale(1); box-shadow: 0 0 0 0 rgba(239, 68, 68, 0.7); }
    70% { transform: scale(1.05); box-shadow: 0 0 0 10px rgba(239, 68, 68, 0); }
    100% { transform: scale(1); box-shadow: 0 0 0 0 rgba(239, 68, 68, 0); }
}
.pulse-badge {
    animation: pulse-animation 2s infinite;
}
</style>

<!-- Referral Earnings Widget -->
<?php if (!empty($referral_earnings_breakdown)): ?>
    <?php 
        $userId = $user['id'] ?? $_SESSION['user_id'] ?? 0;
        $base = BASE_URL;
        if (file_exists(__DIR__ . '/../../components/referral_earnings_widget.php')) {
            include __DIR__ . '/../../components/referral_earnings_widget.php';
        }
    ?>
<?php endif; ?>

<!-- Details Area -->
<div class="row g-4">
    <div class="col-lg-8">
        <div class="list-card h-100">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h5 class="fw-bold m-0"><i class="fas fa-network-wired text-primary me-2"></i>Network Overview</h5>
                <a href="<?= BASE_URL ?>/associate/network/tree" class="btn btn-sm btn-light rounded-pill px-3 fw-bold">View Tree</a>
            </div>
            
            <?php if (!empty($network)): ?>
                <?php foreach ($network as $level): ?>
                    <div class="list-item-row border-bottom">
                        <div>
                            <span class="badge bg-primary text-white me-2">Level <?= e($level['level'] ?? 0) ?></span>
                            <span class="fw-bold"><?= e($level['members'] ?? 0) ?> members</span>
                        </div>
                        <div class="text-end">
                            <div class="small text-muted fw-bold">Level Commission</div>
                            <div class="text-success fw-bold">₹<?= number_format($level['commission'] ?? 0) ?></div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="text-center py-5">
                    <div class="mb-3"><i class="fas fa-seedling fa-3x text-muted opacity-50"></i></div>
                    <h6 class="text-muted fw-bold">No Network Yet</h6>
                    <p class="small text-muted mb-0">Share your referral code to start building your team.</p>
                </div>
            <?php endif; ?>
        </div>
    </div>
    
    <!-- Lead Attribution Dashboard -->
        <div class="col-lg-4 mb-4">
            <div class="list-card h-100">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h5 class="fw-bold mb-0"><i class="fas fa-chart-line text-info me-2"></i>Lead Attribution</h5>
                    <a href="<?= BASE_URL ?>/associate/leads" class="btn btn-sm btn-outline-primary"><i class="fas fa-chart-bar me-1"></i>Details</a>
                </div>
                <div class="d-flex gap-2 flex-wrap mb-3">
                    <div class="badge bg-info-subtle text-info border border-info-subtle px-3 py-1 small">
                        <i class="fas fa-share-alt me-1"></i>Direct: <strong><?= number_format($attribution_stats['direct'] ?? 0) ?></strong>
                    </div>
                    <div class="badge bg-success-subtle text-success border border-success-subtle px-3 py-1 small">
                        <i class="fas fa-users me-1"></i>Referral: <strong><?= number_format($attribution_stats['referral'] ?? 0) ?></strong>
                    </div>
                    <div class="badge bg-warning-subtle text-warning border border-warning-subtle px-3 py-1 small">
                        <i class="fas fa-search me-1"></i>Organic: <strong><?= number_format($attribution_stats['organic'] ?? 0) ?></strong>
                    </div>
                    <div class="badge bg-primary-subtle text-primary border border-primary-subtle px-3 py-1 small">
                        <i class="fas fa-ad me-1"></i>Paid: <strong><?= number_format($attribution_stats['paid'] ?? 0) ?></strong>
                    </div>
                </div>
                <div class="d-flex gap-2 flex-wrap mb-3">
                    <div class="badge bg-secondary-subtle text-secondary border border-secondary-subtle px-3 py-1 small">
                        <i class="fas fa-share me-1"></i>Social: <strong><?= number_format($attribution_stats['social'] ?? 0) ?></strong>
                    </div>
                    <div class="badge bg-info-subtle text-info border border-info-subtle px-3 py-1 small">
                        <i class="fas fa-envelope me-1"></i>Email: <strong><?= number_format($attribution_stats['email'] ?? 0) ?></strong>
                    </div>
                    <div class="badge bg-dark-subtle text-dark border border-dark-subtle px-3 py-1 small">
                        <i class="fas fa-link me-1"></i>Direct: <strong><?= number_format($attribution_stats['direct_traffic'] ?? 0) ?></strong>
                    </div>
                </div>
                
                <div class="mt-3 p-3 rounded-3" style="background: linear-gradient(135deg, #eef2ff 0%, #fce7f3 100%); border: 1px solid #e0e7ff;">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <div>
                            <strong class="text-dark">Conversion Rate</strong>
                            <div class="small text-muted">Leads → Bookings</div>
                        </div>
                        <div class="text-end">
                            <span class="fw-bold fs-4 text-success"><?= number_format($attribution_stats['conversion_rate'] ?? 0, 1) ?>%</span>
                        </div>
                    </div>
                    <div class="d-flex justify-content-between small text-muted">
                        <span>Total Leads: <strong><?= number_format($attribution_stats['total_leads'] ?? 0) ?></strong></span>
                        <span>Bookings: <strong><?= number_format($attribution_stats['total_bookings'] ?? 0) ?></strong></span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Recent Earnings -->
        <div class="col-lg-4">
            <div class="list-card h-100">
                <h5 class="fw-bold mb-4"><i class="fas fa-history text-primary me-2"></i>Recent Earnings</h5>
            <?php if (!empty($commissions)): ?>
                <?php foreach (array_slice($commissions, 0, 5) as $c): ?>
                    <div class="list-item-row px-0">
                        <div>
                            <div class="fw-bold"><?= htmlspecialchars($c['commission_type'] ?? 'Commission') ?></div>
                            <div class="small text-muted"><?= date('M d, Y', strtotime($c['created_at'])) ?></div>
                        </div>
                        <div class="fw-bold text-success">
                            +₹<?= number_format($c['amount']) ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="text-center py-5">
                    <div class="mb-3"><i class="fas fa-box-open fa-3x text-muted opacity-50"></i></div>
                    <p class="small text-muted mb-0">No commissions earned yet.</p>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>
