<?php
// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    @session_start();
}
$GLOBALS['_html_doc_started'] = true;
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $page_title ?? 'Associate Dashboard - APS Dream Home'; ?></title>
    <meta name="description" content="<?php echo $page_description ?? 'Associate Portal'; ?>">
    <script nonce="<?= $GLOBALS['csp_nonce'] ?? '' ?>">window.BASE_URL = '<?= defined('BASE_URL') ? BASE_URL : '' ?>';</script>

    <!-- Bootstrap CSS -->
    <link href="<?= BASE_URL ?>/assets/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link href="<?= BASE_URL ?>/assets/fonts/fontawesome/css/all.min.css" rel="stylesheet">
    <!-- Design Tokens (Single Source of Truth) -->
    <link href="<?php echo BASE_URL; ?>/assets/css/style.css?v=7" rel="stylesheet">
    <!-- Consolidated APS component system (stat cards, hero, quick actions) -->
    <link href="<?php echo BASE_URL; ?>/assets/css/consolidated/aps-components.css?v=3" rel="stylesheet">
    <!-- Universal mobile-first responsive overrides -->
    <link href="<?php echo BASE_URL; ?>/assets/css/mobile-responsive.css?v=13" rel="stylesheet">
    <!-- Real-time Notification System CSS -->
    <link href="<?= BASE_URL ?>/assets/css/notification-system.css?v=5" rel="stylesheet">

    <style nonce="<?= $GLOBALS['csp_nonce'] ?? '' ?>">
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', system-ui, sans-serif;
            background: #f8fafc;
        }

        /* Sidebar Styles */
        .sidebar {
            position: fixed;
            top: 0;
            left: 0;
            width: 260px;
            height: 100vh;
            height: 100dvh;
            background: linear-gradient(180deg, #0f172a 0%, #134e4a 100%);
            z-index: 1000;
            overflow-y: auto;
            overscroll-behavior: contain;
            -webkit-overflow-scrolling: touch;
            transition: transform 0.3s ease;
            box-shadow: 2px 0 10px rgba(0, 0, 0, 0.1);
        }

        .sidebar::-webkit-scrollbar {
            width: 4px;
        }

        .sidebar::-webkit-scrollbar-thumb {
            background: rgba(255, 255, 255, 0.2);
            border-radius: 2px;
        }

        .sidebar-header {
            padding: 20px;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
        }

        .sidebar-logo {
            color: #fff;
            font-size: 1.1rem;
            font-weight: 700;
            text-decoration: none;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .sidebar-logo i {
            font-size: 1.3rem;
            color: #5eead4;
        }

        .sidebar-sub {
            color: rgba(255, 255, 255, 0.5);
            font-size: 0.7rem;
            margin-top: 4px;
        }

        .user-card {
            padding: 15px 20px;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
            color: #fff;
        }

        .user-avatar {
            width: 45px;
            height: 45px;
            background: linear-gradient(135deg, #0d9488 0%, #0f766e 100%);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.2rem;
            margin-bottom: 10px;
        }

        .user-name {
            font-weight: 600;
            font-size: 0.95rem;
            margin-bottom: 3px;
        }

        .user-role {
            font-size: 0.75rem;
            color: rgba(255, 255, 255, 0.6);
        }

        .sidebar-section {
            padding: 15px 20px 5px;
            font-size: 0.7rem;
            text-transform: uppercase;
            color: rgba(255, 255, 255, 0.5);
            font-weight: 600;
            letter-spacing: 0.05em;
        }

        .sidebar-menu {
            list-style: none;
            padding: 0;
            margin: 0;
        }

        .menu-item {
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
        }

        .sidebar-link {
            display: flex;
            align-items: center;
            padding: 11px 20px;
            color: rgba(255, 255, 255, 0.8);
            text-decoration: none;
            transition: all 0.2s ease;
            font-size: 0.88rem;
        }

        .sidebar-link:hover {
            background: rgba(255, 255, 255, 0.1);
            color: #fff;
        }

        .sidebar-link.active {
            background: rgba(13, 148, 136, 0.2);
            color: #5eead4;
            border-left: 3px solid #5eead4;
        }

        .sidebar-link i {
            width: 20px;
            margin-right: 12px;
            text-align: center;
        }

        .submenu {
            list-style: none;
            padding: 0;
            margin: 0;
            background: rgba(0, 0, 0, 0.2);
            display: none;
        }

        .sidebar-item:hover .submenu {
            display: block;
        }

        .submenu-item {
            border-bottom: 1px solid rgba(255, 255, 255, 0.05);
        }

        .submenu-link {
            display: flex;
            align-items: center;
            padding: 10px 20px 10px 52px;
            color: rgba(255, 255, 255, 0.6);
            text-decoration: none;
            transition: all 0.3s ease;
            font-size: 0.85rem;
        }

        .submenu-link:hover {
            background: rgba(255, 255, 255, 0.05);
            color: rgba(255, 255, 255, 0.8);
        }

        .submenu-link.active {
            background: rgba(13, 148, 136, 0.1);
            color: #5eead4;
        }

        /* Main Content */
        .main-content {
            margin-left: 260px;
            min-height: 100vh;
            transition: margin-left 0.3s ease;
        }

        /* Mobile Toggle */
        .sidebar-toggle {
            display: none;
            position: fixed;
            top: 20px;
            left: 20px;
            z-index: 1001;
            width: 45px;
            height: 45px;
            background: linear-gradient(135deg, #0d9488 0%, #0f766e 100%);
            border: none;
            border-radius: 10px;
            color: #fff;
            font-size: 1.2rem;
            cursor: pointer;
        }

        /* Top Header & Header Actions */
        .top-header { background: #fff; padding: 14px 28px; border-bottom: 1px solid #e2e8f0; display: flex; justify-content: space-between; align-items: center; position: sticky; top: 0; z-index: 100; box-shadow: 0 1px 3px rgba(0,0,0,0.04); }
        .page-title { font-size: 1.35rem; font-weight: 700; color: #0f172a; margin: 0; }
        .breadcrumb { margin: 0; font-size: 0.82rem; }
        .breadcrumb-item a { color: #0d9488; text-decoration: none; }
        .breadcrumb-item a:hover { color: #0f766e; text-decoration: underline; }
        .breadcrumb-item.active { color: #64748b; }
        .header-actions { display: flex; gap: 10px; align-items: center; }
        .btn-icon { width: 38px; height: 38px; border-radius: 10px; border: 1px solid #e2e8f0; background: #fff; color: #64748b; display: flex; align-items: center; justify-content: center; transition: all 0.2s ease; text-decoration: none; position: relative; font-size: 1.05rem; cursor: pointer; }
        .btn-icon:hover { background: #f1f5f9; color: #0f172a; border-color: #cbd5e1; }
        .content-wrapper { padding: 24px 28px; }

        /* Unified Portal Cards & Components */
        .card { border: 1px solid #e2e8f0; border-radius: 14px; box-shadow: 0 1px 3px rgba(0,0,0,0.04); }
        .card-header { background: #fff; border-bottom: 1px solid #f1f5f9; padding: 16px 20px; font-weight: 600; border-top-left-radius: 14px !important; border-top-right-radius: 14px !important; }

        /* Responsive */
        @media (max-width: 1024px) {
            html, body {
                overflow-x: clip !important;
                max-width: 100%;
            }

            .sidebar {
                transform: translateX(-100%);
            }

            .sidebar.show {
                transform: translateX(0);
            }

            .main-content {
                margin-left: 0;
                max-width: 100%;
                overflow-x: hidden;
            }

            .sidebar-toggle {
                display: flex;
                align-items: center;
                justify-content: center;
                top: 12px;
                left: 12px;
            }

            .btn-icon {
                width: 44px;
                height: 44px;
                min-width: 44px;
            }

            .top-header {
                padding: 12px 14px 12px 66px;
                flex-wrap: wrap;
                gap: 8px;
            }

            .top-header > div:first-child {
                min-width: 0;
                flex: 1 1 auto;
            }

            .page-title {
                font-size: 1.05rem;
                overflow-wrap: break-word;
            }

            .content-wrapper {
                padding: 14px 12px;
            }
        }

        /* Overlay for mobile */
        .sidebar-overlay {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(0, 0, 0, 0.5);
            z-index: 999;
        }

        .sidebar-overlay.show {
            display: block;
        }

        /* Quick Stats Cards */
        .stat-card {
            background: #fff;
            border-radius: 12px;
            padding: 20px;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
            border: 1px solid #e2e8f0;
        }

        .stat-icon {
            width: 50px;
            height: 50px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
            margin-bottom: 15px;
        }

        .stat-icon.blue {
            background: rgba(59, 130, 246, 0.1);
            color: #3b82f6;
        }

        .stat-icon.green {
            background: rgba(16, 185, 129, 0.1);
            color: #10b981;
        }

        .stat-icon.orange {
            background: rgba(245, 158, 11, 0.1);
            color: #f59e0b;
        }

        .stat-icon.purple {
            background: rgba(139, 92, 246, 0.1);
            color: #14b8a6;
        }

        .stat-value {
            font-size: 1.75rem;
            font-weight: 700;
            color: #1e293b;
            margin-bottom: 5px;
        }

        .stat-label {
            font-size: 0.875rem;
            color: #64748b;
        }

        .stat-trend {
            font-size: 0.8rem;
            margin-top: 10px;
            display: flex;
            align-items: center;
            gap: 5px;
        }

        .stat-trend.up {
            color: #10b981;
        }

        .stat-trend.down {
            color: #ef4444;
        }

        /* aps-cp-card, sidebar-badge and portal color utilities live in the
           shared aps-components.css (loaded above) — not redefined here. */

        /* Fix text visibility on colored backgrounds */
        .card.bg-success, .card.bg-warning, .card.bg-info, .card.bg-primary {
            color: #fff;
        }
        .card.bg-success .card-title,
        .card.bg-warning .card-title,
        .card.bg-info .card-title,
        .card.bg-primary .card-title {
            color: #fff;
        }
        .card.bg-success h6, .card.bg-warning h6, .card.bg-info h6, .card.bg-primary h6 {
            color: #fff;
        }
        .card.bg-success h3, .card.bg-warning h3, .card.bg-info h3, .card.bg-primary h3 {
            color: #fff;
        }

        /* Fix table responsiveness double-wrap */
        .table-responsive .table-responsive {
            overflow: visible;
        }

        /* Sidebar badge comes from shared aps-components.css */

        /* Collapsible section toggle */
        .sidebar-section {
            display: flex;
            align-items: center;
            justify-content: space-between;
            cursor: pointer;
            user-select: none;
            padding-top: 18px;
            border-top: 1px solid rgba(255, 255, 255, 0.06);
            margin-top: 4px;
        }
        .sidebar-section:first-of-type {
            border-top: none;
            margin-top: 0;
            padding-top: 12px;
        }
        .sidebar-section .section-toggle {
            font-size: 0.65rem;
            transition: transform 0.2s ease;
        }
        .sidebar-section.collapsed .section-toggle {
            transform: rotate(-90deg);
        }
        .sidebar-section.collapsed + .sidebar-menu {
            display: none;
        }

        /* ===== ASSOCIATE PORTAL MOBILE RESPONSIVENESS ===== */
        @media (max-width: 768px) {
            .top-header {
                padding: 10px 12px 10px 65px !important;
                flex-wrap: wrap;
            }
            .page-title { font-size: 1rem !important; }
            .breadcrumb { font-size: 0.72rem !important; display: none !important; }
            .header-actions { gap: 6px; }
            .content-wrapper { padding: 12px !important; }
            .stat-card { padding: 14px !important; }
            .stat-value { font-size: 1.3rem !important; }
            .stat-icon { width: 40px !important; height: 40px !important; font-size: 1.1rem !important; }
            .aps-cp-card { border-radius: 10px !important; }
            .aps-cp-card-header { padding: 12px 14px !important; font-size: 0.85rem !important; flex-wrap: wrap; }
            .aps-cp-card-body { padding: 14px !important; }
            .table-responsive { font-size: 0.8rem; }
            .table th, .table td { padding: 6px 8px !important; white-space: normal; overflow-wrap: break-word; word-break: break-word; }
            .btn { padding: 6px 12px !important; font-size: 0.8rem !important; }
            .row.g-3 > [class*="col-"] { padding: 6px; }
            .row.g-4 > [class*="col-"] { padding: 8px; }
            .pipeline-mini { gap: 4px !important; }
            .pipeline-mini .pm-item { min-width: 60px !important; padding: 6px 8px !important; font-size: 0.7rem !important; }
            .pipeline-mini .pm-item .pm-count { font-size: 1rem !important; }
        }
        @media (max-width: 480px) {
            .user-card { padding: 10px 14px !important; }
            .stat-value { font-size: 1.1rem !important; }
            .pipeline-mini .pm-item { min-width: 50px !important; padding: 4px 6px !important; font-size: 0.65rem !important; }
        }
    </style>
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>/assets/css/uiux-fixes.css?v=14">
</head>

<body>
    <?php include_once __DIR__ . '/../components/impersonation-banner.php'; ?>
    <!-- Sidebar Toggle Button (Mobile) -->
    <button class="sidebar-toggle" id="sidebarToggle" aria-label="Toggle sidebar" aria-expanded="false">
        <i class="fas fa-bars"></i>
    </button>

    <!-- Sidebar Overlay -->
    <div class="sidebar-overlay" id="sidebarOverlay"></div>

    <!-- Sidebar -->
    <aside class="sidebar" id="sidebar">
        <div class="sidebar-header">
            <a href="<?php echo BASE_URL; ?>" class="sidebar-logo">
                <i class="fas fa-home"></i>
                <span>APS Dream Home</span>
            </a>
            <div class="sidebar-sub">Associate Portal</div>
        </div>

        <!-- User Info Card -->
        <div class="user-card">
            <div class="user-avatar">
                <i class="fas fa-handshake"></i>
            </div>
            <div class="user-name"><?php echo htmlspecialchars($_SESSION['user_name'] ?? $_SESSION['associate_name'] ?? 'Associate'); ?></div>
            <div class="user-role"><?php echo htmlspecialchars(ucfirst(str_replace('_', ' ', $_SESSION['associate_role'] ?? $_SESSION['role'] ?? 'Associate'))); ?></div>
            <?php if (!empty($_SESSION['user_email'])): ?>
            <div class="user-email text-white-50" style="font-size: 0.7rem; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; margin-top: 2px;"><?php echo htmlspecialchars($_SESSION['user_email']); ?></div>
            <?php endif; ?>
        </div>

        <!-- RBAC-Driven Portal Menu (associate role) -->
        <?php
        use App\Services\PortalMenuService;
        try {
            $portalMenu = PortalMenuService::forSession();
        } catch (\Throwable $e) {
            $portalMenu = [];
        }
        $activeKey = $current_page ?? '';
        $currentUri = parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH) ?? '';
        if (str_starts_with($currentUri, '/apsdreamhome')) {
            $currentUri = substr($currentUri, strlen('/apsdreamhome'));
        }
        if (empty($currentUri)) {
            $currentUri = '/associate/dashboard';
        }

        // Auto-expand section containing active item (key match or URL match)
        $activeSection = '';
        foreach ($portalMenu as $section) {
            foreach ($section['items'] as $item) {
                if (($activeKey !== '' && $item['key'] === $activeKey) || $item['url'] === $currentUri || ($currentUri !== '/associate/dashboard' && str_starts_with($currentUri, $item['url'] . '/'))) {
                    $activeSection = $section['name'];
                    if (empty($activeKey)) {
                        $activeKey = $item['key'];
                    }
                    break 2;
                }
            }
        }
        foreach ($portalMenu as $section):
            if (empty($section['items'])) {
                continue;
            }
            $isCollapsed = ($activeSection !== '' && $activeSection !== $section['name']);
        ?>
        <div class="sidebar-section <?= $isCollapsed ? 'collapsed' : '' ?>" data-section-toggle>
            <span><?= htmlspecialchars(__($section['name'], null, $section['name'])) ?></span>
            <i class="fas fa-chevron-down section-toggle"></i>
        </div>
        <ul class="sidebar-menu">
            <?php foreach ($section['items'] as $menuItem):
                $isActive = ($activeKey === $menuItem['key']);
                $isLogout = ($menuItem['key'] === 'logout');
                $badge = $menuItem['badge'] ?? null;
            ?>
            <li class="sidebar-item">
                <a href="<?= BASE_URL . htmlspecialchars($menuItem['url'] ?? '') ?>" class="sidebar-link <?= $isActive ? 'active' : '' ?> <?= $isLogout ? 'text-danger' : '' ?>" data-menu-key="<?= htmlspecialchars($menuItem['key'] ?? '') ?>">
                    <i class="<?= htmlspecialchars($menuItem['icon'] ?? '') ?>"></i>
                    <span><?= htmlspecialchars(__('menu_' . $menuItem['key'], null, $menuItem['label'])) ?></span>
                    <?php if ($badge !== null && $badge > 0): ?>
                    <span class="sidebar-badge"><?= (int)$badge ?></span>
                    <?php endif; ?>
                </a>
            </li>
            <?php endforeach; ?>
        </ul>
        <?php endforeach; ?>
    </aside>

    <!-- Main Content -->
    <main class="main-content">
        <!-- Top Header -->
        <header class="top-header">
            <div>
                <h1 class="page-title"><?php echo htmlspecialchars($page_title ?? 'Dashboard'); ?></h1>
                <nav aria-label="breadcrumb">
                    <ol class="breadcrumb mb-0">
                        <li class="breadcrumb-item"><a href="<?php echo BASE_URL; ?>/associate/dashboard"><?= __('nav_home', [], 'Home') ?></a></li>
                        <li class="breadcrumb-item active"><?php echo htmlspecialchars($page_title ?? 'Dashboard'); ?></li>
                    </ol>
                </nav>
            </div>
            <div class="header-actions">
                <?php
                $topWalletBal = 0.0;
                if (!empty($_SESSION['user_id'])) {
                    try {
                        // Canonical wallet is wallet_points (user_wallets is dead/0 rows since S476).
                        $topDb = \App\Core\Database\Database::getInstance()->getConnection();
                        $topStmt = $topDb->prepare("SELECT points_balance FROM wallet_points WHERE user_id = ? LIMIT 1");
                        $topStmt->execute([(int)$_SESSION['user_id']]);
                        $topRow = $topStmt->fetch(\PDO::FETCH_ASSOC);
                        $topWalletBal = $topRow ? (float)$topRow['points_balance'] : 0.0;
                    } catch (\Throwable $e) {}
                }
                $currentLang = $_SESSION['lang'] ?? 'en';
                $toggleLang = $currentLang === 'hi' ? 'en' : 'hi';
                $toggleLabel = $currentLang === 'hi' ? 'English' : 'हिन्दी';
                ?>

                <!-- Live Wallet Quick Pill -->
                <a href="<?= BASE_URL ?>/associate/wallet" class="btn btn-sm btn-outline-success rounded-pill d-none d-sm-inline-flex align-items-center gap-1.5 px-3 py-1 fw-bold shadow-2xs" style="font-size: 0.82rem; text-decoration: none;" title="My Wallet Balance">
                    <i class="fas fa-wallet text-success"></i>
                    <span>₹<?= number_format($topWalletBal, 0) ?></span>
                </a>

                <!-- One-Click Language Switcher -->
                <a href="<?= BASE_URL ?>/language/set/<?= $toggleLang ?>" class="btn btn-sm btn-outline-secondary rounded-pill d-inline-flex align-items-center gap-1 px-2.5 py-1" style="font-size: 0.8rem; font-weight: 600; text-decoration: none;" title="Switch Language / भाषा बदलें">
                    <i class="fas fa-globe text-primary"></i>
                    <span><?= $toggleLabel ?></span>
                </a>

                <!-- Quick Lead Capture Button -->
                <a href="<?= BASE_URL ?>/associate/leads/add" class="btn btn-sm btn-primary rounded-pill d-none d-md-inline-flex align-items-center gap-1 px-3 py-1 shadow-sm text-white" style="font-size: 0.82rem; font-weight: 600; background: #0d9488; border-color: #0d9488; text-decoration: none;">
                    <i class="fas fa-plus-circle"></i>
                    <span><?= htmlspecialchars(__('assoc_quick_add_lead', [], '+ New Lead')) ?></span>
                </a>

                <!-- AI Coach Shortcut -->
                <a href="<?= BASE_URL ?>/associate/ai-coach" class="btn-icon" title="AI Coach" aria-label="AI Coach" style="background:linear-gradient(135deg,#7c3aed,#4f46e5);color:#fff;border-color:transparent;">
                    <i class="fas fa-robot"></i>
                </a>

                <!-- Notifications -->
                <button class="nav-icon notification-bell-btn btn-icon" id="notification-bell-placeholder" onclick="if(typeof toggleNotifications === 'function') toggleNotifications()" title="Notifications" aria-label="Notifications">
                    <i class="fas fa-bell"></i>
                    <span class="badge" style="display:none;">0</span>
                </button>

                <!-- User Dropdown Menu -->
                <div class="dropdown">
                    <button class="btn-icon dropdown-toggle" type="button" id="assocUserDropdown" data-bs-toggle="dropdown" aria-expanded="false" style="border:none;background:#f1f5f9;cursor:pointer;">
                        <i class="fas fa-user-circle text-secondary fs-5"></i>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end shadow-sm border-0 rounded-3 mt-2" aria-labelledby="assocUserDropdown" style="min-width: 220px; font-size: 0.88rem;">
                        <li class="px-3 py-2 border-bottom">
                            <div class="fw-bold text-dark text-truncate"><?= htmlspecialchars($_SESSION['user_name'] ?? 'Associate') ?></div>
                            <div class="small text-muted text-truncate"><?= htmlspecialchars(ucfirst(str_replace('_', ' ', $_SESSION['associate_role'] ?? $_SESSION['role'] ?? 'Associate'))) ?></div>
                            <?php if (!empty($_SESSION['user_email'])): ?>
                            <div class="small text-muted text-truncate" style="font-size: 0.72rem;"><?= htmlspecialchars($_SESSION['user_email']) ?></div>
                            <?php endif; ?>
                        </li>
                        <li><a class="dropdown-item py-2" href="<?= BASE_URL ?>/associate/profile"><i class="fas fa-user me-2 text-primary"></i><?= htmlspecialchars(__('assoc_top_profile', [], 'My Profile & KYC')) ?></a></li>
                        <li><a class="dropdown-item py-2" href="<?= BASE_URL ?>/associate/id-card"><i class="fas fa-id-card me-2 text-info"></i><?= htmlspecialchars(__('assoc_top_id_card', [], 'Digital ID Card')) ?></a></li>
                        <li><a class="dropdown-item py-2" href="<?= BASE_URL ?>/associate/bank-details"><i class="fas fa-university me-2 text-success"></i><?= htmlspecialchars(__('assoc_top_bank', [], 'Bank Accounts')) ?></a></li>
                        <li><a class="dropdown-item py-2" href="<?= BASE_URL ?>/associate/settings"><i class="fas fa-cog me-2 text-secondary"></i><?= htmlspecialchars(__('assoc_top_settings', [], 'Account Settings')) ?></a></li>
                        <li><hr class="dropdown-divider my-1"></li>
                        <li><a class="dropdown-item py-2 text-danger" href="<?= BASE_URL ?>/associate/logout"><i class="fas fa-sign-out-alt me-2"></i><?= htmlspecialchars(__('assoc_top_logout', [], 'Logout')) ?></a></li>
                    </ul>
                </div>
            </div>
        </header>

        <!-- Content Wrapper -->
        <div class="content-wrapper">
            <?php
            // Global flash renderer (success/error were set-but-never-shown on most pages).
            $flashOk = $_SESSION['flash_success'] ?? $_SESSION['success'] ?? null;
            $flashErr = $_SESSION['flash_error'] ?? $_SESSION['error'] ?? null;
            unset($_SESSION['flash_success'], $_SESSION['success'], $_SESSION['flash_error'], $_SESSION['error']);
            ?>
            <?php if ($flashOk): ?>
                <div class="alert alert-success alert-dismissible fade show rounded-3 shadow-sm">
                    <i class="fas fa-check-circle me-2"></i>
                    <?= is_array($flashOk) ? htmlspecialchars(implode(', ', array_filter($flashOk, 'is_scalar'))) : htmlspecialchars((string)$flashOk) ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>
            <?php if ($flashErr): ?>
                <div class="alert alert-danger alert-dismissible fade show rounded-3 shadow-sm">
                    <i class="fas fa-exclamation-circle me-2"></i>
                    <?= is_array($flashErr) ? htmlspecialchars(implode(', ', array_filter($flashErr, 'is_scalar'))) : htmlspecialchars((string)$flashErr) ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>
            <?php echo $content ?? ''; ?>
        </div>
    </main>

    <!-- Bootstrap JS -->
    <script src="<?= BASE_URL ?>/assets/js/bootstrap.bundle.min.js"></script>
<script defer src="<?= BASE_URL ?>/assets/js/aps-a11y.js?v=1"></script>

    <!-- Sidebar Toggle Script -->
    <script nonce="<?= $GLOBALS['csp_nonce'] ?? '' ?>">
        function toggleSidebar(forceState) {
            const sidebar = document.getElementById('sidebar');
            const overlay = document.getElementById('sidebarOverlay');
            const toggleBtn = document.getElementById('sidebarToggle');
            if (!sidebar) return;
            const willOpen = (typeof forceState === 'boolean') ? forceState : !sidebar.classList.contains('show');
            if (willOpen) {
                sidebar.classList.add('show');
                if (overlay) overlay.classList.add('show');
                if (toggleBtn) toggleBtn.setAttribute('aria-expanded', 'true');
                document.body.style.overflow = 'hidden';
            } else {
                sidebar.classList.remove('show');
                if (overlay) overlay.classList.remove('show');
                if (toggleBtn) toggleBtn.setAttribute('aria-expanded', 'false');
                document.body.style.overflow = '';
            }
        }

        function toggleSection(el) {
            el.classList.toggle('collapsed');
            try { sessionStorage.setItem('sidebar_section_' + el.querySelector('span').textContent, el.classList.contains('collapsed') ? '1' : '0'); } catch (e) { /* ignore */ }
        }

        // Restore section states and sidebar scroll from sessionStorage
        document.addEventListener('DOMContentLoaded', function() {
            const sidebar = document.getElementById('sidebar');
            if (sidebar) {
                try {
                    const savedScroll = sessionStorage.getItem('assoc_sidebar_scroll');
                    if (savedScroll !== null) {
                        sidebar.scrollTop = parseInt(savedScroll, 10);
                    }
                    sidebar.addEventListener('scroll', function() {
                        sessionStorage.setItem('assoc_sidebar_scroll', String(sidebar.scrollTop));
                    }, { passive: true });
                } catch (e) { /* ignore */ }
            }

            document.querySelectorAll('.sidebar-section').forEach(function(sec) {
                try {
                    var key = 'sidebar_section_' + sec.querySelector('span').textContent;
                    var val = sessionStorage.getItem(key);
                    if (val === '1') sec.classList.add('collapsed');
                } catch (e) { /* ignore */ }
            });
            var toggleBtn = document.getElementById('sidebarToggle');
            var overlay = document.getElementById('sidebarOverlay');
            if (toggleBtn) toggleBtn.addEventListener('click', function() { toggleSidebar(); });
            if (overlay) overlay.addEventListener('click', function() { toggleSidebar(false); });

            // Edge swipe: swipe right from left edge opens, swipe left closes (mobile/tablet only)
            var edgeStartX = null;
            document.addEventListener('touchstart', function(e) { edgeStartX = e.changedTouches[0].clientX; }, { passive: true });
            document.addEventListener('touchend', function(e) {
                if (edgeStartX === null || window.innerWidth > 1024) { edgeStartX = null; return; }
                var dx = e.changedTouches[0].clientX - edgeStartX;
                var fromEdge = edgeStartX < 28;
                var sb = document.getElementById('sidebar');
                var isOpen = sb && sb.classList.contains('show');
                edgeStartX = null;
                if (isOpen && dx < -60) toggleSidebar(false);
                else if (!isOpen && fromEdge && dx > 60) toggleSidebar(true);
            }, { passive: true });
            document.querySelectorAll('.sidebar-section').forEach(function(sec) {
                sec.addEventListener('click', function() { toggleSection(sec); });
            });

            // On mobile / tablet screens, auto-close sidebar when tapping navigation links
            document.querySelectorAll('.sidebar-link').forEach(function(link) {
                link.addEventListener('click', function() {
                    if (window.innerWidth <= 1024) {
                        toggleSidebar(false);
                    }
                });
            });
         });

        // Close sidebar on window resize if open
        window.addEventListener('resize', function() {
            if (window.innerWidth > 1024) {
                toggleSidebar(false);
            }
        });
    </script>

    <!-- ═══ LEGAL COMPLIANCE: Associate Code of Conduct Consent Modal ═══ -->
    <div id="legalConsentModal" class="modal fade" tabindex="-1" aria-labelledby="legalConsentModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-scrollable">
            <div class="modal-content" style="border-radius: 16px; border: 2px solid #d4af37;">
                <div class="modal-header" style="background: linear-gradient(135deg, #0a192f, #1e3a5f); color: #fff; border-radius: 14px 14px 0 0;">
                    <h5 class="modal-title fw-bold" id="legalConsentModalLabel">
                        <i class="fas fa-gavel me-2"></i>Associate Code of Conduct — Mandatory Acceptance
                    </h5>
                </div>
                <div class="modal-body p-4" style="max-height: 60vh; overflow-y: auto; font-size: 0.93rem; line-height: 1.7;">
                    <div class="alert alert-warning d-flex align-items-start mb-3" style="border-left: 4px solid #d4af37;">
                        <i class="fas fa-exclamation-triangle me-2 mt-1"></i>
                        <div>
                            <strong>First-Time Login Required:</strong> You must read and accept this Code of Conduct before accessing the Associate Portal. This constitutes a legally binding digital agreement under the Indian Information Technology Act, 2000.
                        </div>
                    </div>

                    <h6 class="fw-bold mt-3" style="color: #0a192f;"><i class="fas fa-handshake me-2 text-primary"></i>Parties to this Agreement</h6>
                    <p class="ms-4 mb-1"><strong>1. Company:</strong> APS Dream Home (hereinafter "the Company")</p>
                    <p class="ms-4 mb-3"><strong>2. Associate:</strong> The undersigned individual (hereinafter "the Associate")</p>

                    <h6 class="fw-bold mt-4" style="color: #0a192f;"><i class="fas fa-list-check me-2 text-success"></i>Associate Obligations</h6>
                    <ol class="ms-4">
                        <li><strong>Professional Conduct:</strong> The Associate shall conduct all business dealings in a professional, ethical, and lawful manner, consistent with the standards expected of a licensed real estate associate.</li>
                        <li><strong>Fiduciary Duty:</strong> The Associate shall act in the best interests of both the Company and the Client, disclosing all material facts regarding any property listing, transaction, or investment opportunity.</li>
                        <li><strong>Anti-Bribery &amp; Anti-Corruption:</strong> The Associate shall not offer, give, solicit, or accept any bribe, kickback, or improper inducement in connection with any Company business.</li>
                        <li><strong>Confidentiality:</strong> The Associate shall maintain strict confidentiality of all proprietary information, client data, pricing strategies, and business plans of the Company.</li>
                        <li><strong>Data Protection:</strong> The Associate shall handle all personal data of clients in compliance with the Digital Personal Data Protection Act, 2023, and shall not share client data with unauthorized third parties.</li>
                        <li><strong>Marketing Compliance:</strong> All marketing materials, advertisements, and promotional activities conducted by the Associate shall comply with the Real Estate (Regulation and Development) Act, 2016 (RERA), and shall not contain any misleading or false claims.</li>
                        <li><strong>Commission Structure:</strong> The Associate acknowledges and agrees to the commission structure as outlined in the <a href="<?= BASE_URL ?>/legal/terms-conditions" target="_blank" class="fw-bold text-decoration-underline">Tripartite Master Deed</a>. Any deviation from the approved commission structure must be authorized in writing by the Company.</li>
                        <li><strong>Compliance with Laws:</strong> The Associate shall comply with all applicable laws, rules, and regulations, including but not limited to RERA, the Indian Contract Act, 1872, the Transfer of Property Act, 1882, and the Stamp Act, 1899.</li>
                        <li><strong>No Unauthorized Representations:</strong> The Associate shall not make any unauthorized commitments or representations on behalf of the Company without prior written approval.</li>
                        <li><strong>Termination:</strong> Either party may terminate this agreement with 30 days' written notice. Upon termination, all outstanding commissions and obligations shall be settled as per the Company's settlement policy.</li>
                    </ol>

                    <h6 class="fw-bold mt-4" style="color: #0a192f;"><i class="fas fa-exclamation-circle me-2 text-danger"></i>Breach Consequences</h6>
                    <p class="ms-4">Any breach of this Code of Conduct may result in:</p>
                    <ul class="ms-5">
                        <li>Immediate suspension of the Associate's account</li>
                        <li>Forfeiture of pending commissions</li>
                        <li>Termination of the association</li>
                        <li>Legal action for damages, including recovery of any losses caused</li>
                    </ul>

                    <div class="border rounded-3 p-3 mt-4" style="background: #f8f9fa; border-color: #d4af37 !important;">
                        <div class="form-check mb-0">
                            <input aria-label="Legal consent checkbox" class="form-check-input" type="checkbox" id="legalConsentCheckbox"
                                   style="border-color: #d4af37; width: 1.4em; height: 1.4em; margin-top: 0.1em;">
                            <label class="form-check-label fw-bold" for="legalConsentCheckbox" style="font-size: 0.95rem; line-height: 1.6; color: #1a1a2e;">
                                <i class="fas fa-check-circle text-success me-1"></i>
                                I, the Associate, have carefully read, understood, and agree to be legally bound by all terms and conditions of this Associate Code of Conduct, the Tripartite Master Deed, and all Company policies referenced herein.
                            </label>
                        </div>
                        <div id="consentError" class="text-danger small mt-2 d-none">
                            <i class="fas fa-exclamation-circle me-1"></i>You must check this box to confirm acceptance of the Code of Conduct.
                        </div>
                    </div>
                </div>
                <div class="modal-footer" style="border-top: 2px solid #d4af37; background: #f8f9fa;">
                    <button type="button" class="btn btn-outline-danger px-3" id="consentDeclineBtn">
                        <i class="fas fa-times me-1"></i>I Decline
                    </button>
                    <button type="button" class="btn btn-warning fw-bold px-4" id="consentAcceptBtn">
                        <i class="fas fa-gavel me-1"></i>I Accept the Code of Conduct
                    </button>
                </div>
            </div>
        </div>
    </div>

    <script nonce="<?= $GLOBALS['csp_nonce'] ?? '' ?>">
    (function() {
        var csrfToken = <?= json_encode($_SESSION['csrf_token'] ?? '') ?>;

        // Check consent status ONCE per session (not every page load)
        if (!sessionStorage.getItem('legalConsentChecked')) {
            sessionStorage.setItem('legalConsentChecked', '1');
            fetch('<?= BASE_URL ?>/associate/legal-consent/status', {
                credentials: 'same-origin'
            })
            .then(function(r) { return r.json(); })
            .then(function(data) {
                if (!data.accepted) {
                    var modal = new bootstrap.Modal(document.getElementById('legalConsentModal'));
                    modal.show();
                }
            })
            .catch(function(err) {
                console.error('[LegalConsent] status check failed:', err);
            });
        // If user dismisses modal without accepting (click outside / ESC), don't re-show this session
            document.getElementById('legalConsentModal').addEventListener('hidden.bs.modal', function() {
                sessionStorage.setItem('legalConsentChecked', '1');
            });
        }

        window.handleConsentAccept = function() {
            var checkbox = document.getElementById('legalConsentCheckbox');
            var errorEl = document.getElementById('consentError');

            if (!checkbox.checked) {
                errorEl.classList.remove('d-none');
                checkbox.closest('.form-check').classList.add('shake');
                return;
            }
            errorEl.classList.add('d-none');

            var btn = document.getElementById('consentAcceptBtn');
            btn.disabled = true;
            btn.innerHTML = '<i class="fas fa-spinner fa-spin me-1"></i>Recording acceptance...';

            var formData = new FormData();
            formData.append('csrf_token', csrfToken);
            formData.append('consent_confirmed', '1');

            fetch('<?= BASE_URL ?>/associate/legal-consent/accept', {
                method: 'POST',
                body: formData,
                credentials: 'same-origin'
            })
            .then(function(r) { return r.json(); })
            .then(function(data) {
                if (data.success) {
                    var modal = bootstrap.Modal.getInstance(document.getElementById('legalConsentModal'));
                    modal.hide();
                    document.getElementById('legalConsentModal').remove();
                    var toast = document.createElement('div');
                    toast.className = 'alert alert-success alert-dismissible fade show position-fixed';
                    toast.style.cssText = 'top: 80px; right: 20px; z-index: 9999; min-width: 300px;';
                    toast.innerHTML = '<i class="fas fa-check-circle me-2"></i>' + (data.message || 'Welcome to the Associate Portal.') +
                        '<button type="button" class="btn-close" data-bs-dismiss="alert"></button>';
                    document.body.appendChild(toast);
                    setTimeout(function() { if (toast.parentNode) toast.remove(); }, 5000);
                } else {
                    alert(data.message || 'Failed to record acceptance. Please try again.');
                    btn.disabled = false;
                    btn.innerHTML = '<i class="fas fa-gavel me-1"></i>I Accept the Code of Conduct';
                }
            })
            .catch(function(err) {
                console.error('[LegalConsent] accept failed:', err);
                alert('Network error. Please try again.');
                btn.disabled = false;
                btn.innerHTML = '<i class="fas fa-gavel me-1"></i>I Accept the Code of Conduct';
            });
        };

        window.handleConsentDecline = function() {
            if (confirm('If you decline, you will be logged out and cannot access the Associate Portal.\n\nAre you sure you want to decline?')) {
                window.location.href = '<?= BASE_URL ?>/associate/logout';
            }
        };

        // Bind consent buttons (CSP-safe, no inline onclick)
        document.addEventListener('DOMContentLoaded', function() {
            var declineBtn = document.getElementById('consentDeclineBtn');
            var acceptBtn = document.getElementById('consentAcceptBtn');
            if (declineBtn) declineBtn.addEventListener('click', function() { window.handleConsentDecline(); });
            if (acceptBtn) acceptBtn.addEventListener('click', function() { window.handleConsentAccept(); });
        });
    })();
    </script>
    <!-- Customer & Portal Component Library JS -->
    <script defer src="<?= BASE_URL ?>/assets/js/customer-pages.js"></script>
    
    <!-- Real-time Notification System & Web Push -->
    <script nonce="<?= $GLOBALS['csp_nonce'] ?? '' ?>">
        window.NOTIFY_USER = {
            id: <?= (int)($_SESSION['user_id'] ?? 0) ?>,
            role: '<?= htmlspecialchars($_SESSION['role'] ?? 'associate', ENT_QUOTES, 'UTF-8') ?>'
        };
    </script>
    <script defer src="<?= BASE_URL ?>/assets/js/notification-system.js?v=5"></script>
    
    <?php include_once __DIR__ . '/../components/smart_chatbot.php'; ?>
    <!-- duplicate English chatbot removed — smart_chatbot.php is the single assistant (S528-fix) -->
</body>
</html>
