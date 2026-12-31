<?php
$GLOBALS['_html_doc_started'] = true;
use App\Services\PortalMenuService;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $page_title ?? 'Customer Portal - APS Dream Home'; ?></title>
    <meta name="description" content="<?php echo $page_description ?? 'Customer Portal'; ?>">
    <?php if (isset($_SESSION['user_id'])): ?>
    <meta name="user-id" content="<?= (int)$_SESSION['user_id'] ?>">
    <?php endif; ?>

    <!-- CSRF Token -->
    <?php
    if (!isset($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    ?>
    <meta name="csrf-token" content="<?php echo htmlspecialchars($_SESSION['csrf_token'] ?? '', ENT_QUOTES); ?>">
    <script nonce="<?= $GLOBALS['csp_nonce'] ?? '' ?>">window.BASE_URL = '<?= defined('BASE_URL') ? BASE_URL : '' ?>';</script>

    <!-- Fonts & Bootstrap -->
    <link href="<?= BASE_URL ?>/assets/fonts/google/inter.css" rel="stylesheet">
    <link href="<?= BASE_URL ?>/assets/css/bootstrap.min.css" rel="stylesheet">
    <link href="<?= BASE_URL ?>/assets/fonts/fontawesome/css/all.min.css" rel="stylesheet">
    <!-- Design Tokens & Components -->
    <link href="<?php echo BASE_URL; ?>/assets/css/style.css?v=7" rel="stylesheet">
    <link href="<?php echo BASE_URL; ?>/assets/css/consolidated/aps-components.css?v=3" rel="stylesheet">
    <link href="<?php echo BASE_URL; ?>/assets/css/notification-system.css?v=5" rel="stylesheet">
    <link href="<?php echo BASE_URL; ?>/assets/css/mobile-responsive.css?v=30" rel="stylesheet">

    <style nonce="<?= $GLOBALS['csp_nonce'] ?? '' ?>">
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Inter', system-ui, sans-serif; background: #f8fafc; color: #1e293b; }

        /* Unified Dark Sidebar */
        .sidebar {
            position: fixed; top: 0; left: 0; width: 260px; height: 100vh;
            background: linear-gradient(180deg, #0f172a 0%, #1e293b 100%);
            z-index: 1000; overflow-y: auto; transition: transform 0.3s ease;
            box-shadow: 2px 0 10px rgba(0, 0, 0, 0.15);
        }
        .sidebar::-webkit-scrollbar { width: 4px; }
        .sidebar::-webkit-scrollbar-thumb { background: rgba(255,255,255,0.2); border-radius: 2px; }
        .sidebar-header { padding: 20px; border-bottom: 1px solid rgba(255,255,255,0.08); }
        .sidebar-logo { color: #fff; font-size: 1.1rem; font-weight: 700; text-decoration: none; display: flex; align-items: center; gap: 10px; }
        .sidebar-logo i { font-size: 1.3rem; color: #38bdf8; }
        .sidebar-sub { color: rgba(255,255,255,0.6); font-size: 0.72rem; margin-top: 4px; }
        
        .user-card { padding: 15px 20px; border-bottom: 1px solid rgba(255,255,255,0.08); color: #fff; }
        .user-avatar { width: 44px; height: 44px; background: linear-gradient(135deg, #0284c7 0%, #0369a1 100%); border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 1.1rem; margin-bottom: 8px; color: #fff; }
        .user-name { font-weight: 600; font-size: 0.92rem; margin-bottom: 2px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .user-role { font-size: 0.75rem; color: rgba(255,255,255,0.6); white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        
        .sidebar-section { padding: 14px 20px 4px; font-size: 0.68rem; text-transform: uppercase; color: rgba(255,255,255,0.45); font-weight: 700; letter-spacing: 0.05em; cursor: pointer; display: flex; align-items: center; justify-content: space-between; gap: 8px; user-select: none; }
        .sidebar-section:hover { color: rgba(255,255,255,0.75); }
        .sidebar-section:focus-visible { outline: 2px solid #38bdf8; outline-offset: -2px; border-radius: 6px; }
        .sidebar-section .chev { font-size: 0.62rem; transition: transform 0.2s ease; opacity: 0.8; }
        .sidebar-section.collapsed .chev { transform: rotate(-90deg); }
        .sidebar-menu.aps-collapsed { display: none; }
        .sidebar-menu { list-style: none; padding: 0 10px; margin: 0 0 8px; }
        .sidebar-item { margin-bottom: 2px; }
        .sidebar-link { display: flex; align-items: center; padding: 9px 14px; color: #cbd5e1; text-decoration: none; border-radius: 8px; transition: all 0.2s ease; font-size: 0.88rem; }
        .sidebar-link:hover, .sidebar-link.active { background: rgba(255,255,255,0.1); color: #fff; }
        .sidebar-link.active { background: rgba(56, 189, 248, 0.15); color: #38bdf8; font-weight: 600; }
        .sidebar-link i { width: 22px; margin-right: 10px; font-size: 0.95rem; text-align: center; }
        .sidebar-badge { margin-left: auto; background: rgba(56, 189, 248, 0.25); color: #38bdf8; padding: 2px 8px; border-radius: 10px; font-size: 0.7rem; font-weight: 600; }

        /* Main Content Layout */
        .main-content { margin-left: 260px; min-height: 100vh; transition: margin-left 0.3s ease; }
        .top-header { background: #fff; padding: 14px 28px; border-bottom: 1px solid #e2e8f0; display: flex; justify-content: space-between; align-items: center; position: sticky; top: 0; z-index: 100; }
        .page-title { font-size: 1.3rem; font-weight: 700; color: #0f172a; margin: 0; }
        .breadcrumb { margin: 0; font-size: 0.82rem; }
        .header-actions { display: flex; gap: 12px; align-items: center; }
        .btn-icon { width: 38px; height: 38px; border-radius: 10px; border: 1px solid #e2e8f0; background: #fff; color: #64748b; display: flex; align-items: center; justify-content: center; transition: all 0.2s ease; text-decoration: none; position: relative; }
        .btn-icon:hover { background: #f1f5f9; color: #0f172a; }
        .content-wrapper { padding: 28px; }
        
        .sidebar-toggle { display: none; position: fixed; top: 16px; left: 16px; z-index: 1001; width: 40px; height: 40px; background: #0f172a; border: none; border-radius: 8px; color: #fff; font-size: 1.1rem; cursor: pointer; align-items: center; justify-content: center; }
        .sidebar-overlay { display: none; position: fixed; top: 0; left: 0; right: 0; bottom: 0; background: rgba(0,0,0,0.5); z-index: 999; }
        .sidebar-overlay.show { display: block; }

        /* Skip link must stay hidden until keyboard focus (header.css/aps-core.css are not loaded here) */
        .aps-skip-link {
            position: absolute;
            top: -100px;
            left: 0;
            z-index: 10000;
            background: #0d9488;
            color: #fff;
            padding: 12px 20px;
            text-decoration: none;
            font-weight: 600;
            border-radius: 0 0 6px 0;
        }
        .aps-skip-link:focus {
            top: 0;
            color: #fff;
            outline: 3px solid #0f766e;
            outline-offset: 2px;
        }

        @media (max-width: 1024px) {
            .sidebar { transform: translateX(-100%); }
            .sidebar.show { transform: translateX(0); }
            .main-content { margin-left: 0; }
            .sidebar-toggle { display: flex; width: 44px; height: 44px; }
            .btn-icon { width: 44px; height: 44px; min-width: 44px; }
            .top-header { padding-left: 68px; }
            .content-wrapper { padding: 16px; }
        }

        @media (max-width: 576px) {
            .top-header { flex-wrap: wrap; gap: 8px; padding: 12px 16px 12px 68px; }
            .top-header > div:first-child { flex: 1 1 140px; min-width: 0; }
            .page-title { font-size: 1.1rem; overflow-wrap: anywhere; }
            .header-actions { gap: 6px; flex-shrink: 0; }
        }
    </style>
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>/assets/css/uiux-fixes.css?v=14">
</head>
<body>
    <a href="#aps-main-content" class="aps-skip-link">Skip to main content</a>
    <?php include __DIR__ . '/../components/impersonation-banner.php'; ?>
    <!-- Mobile Sidebar Toggle -->
    <button class="sidebar-toggle" id="sidebarToggle" aria-label="Toggle sidebar menu">
        <i class="fas fa-bars"></i>
    </button>
    <div class="sidebar-overlay" id="sidebarOverlay"></div>

    <!-- Sidebar -->
    <aside class="sidebar" id="sidebar">
        <div class="sidebar-header">
            <a href="<?php echo BASE_URL; ?>" class="sidebar-logo">
                <i class="fas fa-home"></i>
                <span>APS Dream Home</span>
            </a>
            <div class="sidebar-sub">Customer Account Portal</div>
        </div>

        <!-- User Info Card -->
        <div class="user-card">
            <div class="user-avatar">
                <i class="fas fa-user"></i>
            </div>
            <div class="user-name"><?php echo htmlspecialchars($_SESSION['user_name'] ?? 'Customer'); ?></div>
            <div class="user-role"><?php echo htmlspecialchars($_SESSION['user_email'] ?? 'customer@example.com'); ?></div>
        </div>

        <!-- RBAC-Driven Portal Menu -->
        <?php
        try {
            $portalMenu = PortalMenuService::forSession();
        } catch (\Throwable $e) {
            $portalMenu = [];
        }
        $currentUri = parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH);
        $activeKey = $current_page ?? '';
        $sectionIndex = 0;
        foreach ($portalMenu as $section):
            if (empty($section['items'])) {
                continue;
            }
            $sectionIndex++;
        ?>
        <div class="sidebar-section" role="button" tabindex="0" data-section-toggle="<?= $sectionIndex ?>" aria-expanded="true" aria-controls="sidebar-list-<?= $sectionIndex ?>"><span><?= htmlspecialchars(__($section['name'], null, $section['name'])) ?></span><i class="fas fa-chevron-down chev" aria-hidden="true"></i></div>
        <ul class="sidebar-menu" id="sidebar-list-<?= $sectionIndex ?>" data-section-list="<?= $sectionIndex ?>">
            <?php foreach ($section['items'] as $menuItem):
                $itemUrl = $menuItem['url'] ?? '';
                $isUrlMatch = (!empty($itemUrl) && ($currentUri === $itemUrl || (strlen($itemUrl) > 6 && strpos($currentUri, $itemUrl) === 0)));
                $isActive = ($activeKey === $menuItem['key']) || (empty($activeKey) && $isUrlMatch);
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
                <h1 class="page-title"><?php echo preg_replace('/\s*-\s*APS Dream Home\s*$/', '', $page_title ?? 'Customer Dashboard'); ?></h1>
                <nav aria-label="breadcrumb">
                    <ol class="breadcrumb">
                        <li class="breadcrumb-item"><a href="<?= BASE_URL ?>/user/dashboard" class="text-decoration-none">Home</a></li>
                        <li class="breadcrumb-item active"><?php echo preg_replace('/\s*-\s*APS Dream Home\s*$/', '', $page_title ?? 'Dashboard'); ?></li>
                    </ol>
                </nav>
            </div>
            <div class="header-actions">
                <div id="notification-bell-placeholder"></div>
                <a href="<?= BASE_URL ?>/user/ai-assistant" class="btn-icon" title="AI Assistant" aria-label="AI Assistant" style="background:linear-gradient(135deg,#0d9488,#0f766e);color:#fff;border-color:transparent;">
                    <i class="fas fa-robot"></i>
                </a>
                <a href="<?= BASE_URL ?>/user/inquiries/threads" class="btn-icon" title="Messages">
                    <i class="fas fa-envelope"></i>
                </a>
                <div class="dropdown">
                    <button class="btn-icon" data-bs-toggle="dropdown" aria-expanded="false" title="Account Menu">
                        <i class="fas fa-user-circle"></i>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end shadow-sm border-0" style="border-radius: 12px; min-width: 180px;">
                        <li><a class="dropdown-item" href="<?= BASE_URL ?>/user/profile"><i class="fas fa-user me-2 text-muted"></i>My Profile</a></li>
                        <li><a class="dropdown-item" href="<?= BASE_URL ?>/user/settings"><i class="fas fa-cog me-2 text-muted"></i>Settings</a></li>
                        <li><hr class="dropdown-divider"></li>
                        <li><a class="dropdown-item text-danger" href="<?= BASE_URL ?>/auth/logout"><i class="fas fa-sign-out-alt me-2"></i>Logout</a></li>
                    </ul>
                </div>
            </div>
        </header>

        <!-- Flash messages -->
        <?php include __DIR__ . "/flash-block.php"; ?>

<div class="content-wrapper" id="aps-main-content">
            <?php echo $content ?? ''; ?>
        </div>
    </main>

    <!-- Scripts -->
    <script src="<?= BASE_URL ?>/assets/js/bootstrap.bundle.min.js"></script>
<script defer src="<?= BASE_URL ?>/assets/js/aps-a11y.js?v=1"></script>
    <script defer src="<?php echo BASE_URL; ?>/assets/js/frontend-enhancements.js"></script>
    <script defer src="<?php echo BASE_URL; ?>/assets/js/customer-pages.js"></script>
    <script nonce="<?= $GLOBALS['csp_nonce'] ?? '' ?>">
        function setSectionCollapsed(sec, list, collapsed) {
            sec.classList.toggle('collapsed', collapsed);
            sec.setAttribute('aria-expanded', collapsed ? 'false' : 'true');
            if (list) list.classList.toggle('aps-collapsed', collapsed);
        }

        function initSidebarSections() {
            var sections = document.querySelectorAll('.sidebar-section[data-section-toggle]');
            if (!sections.length) return;
            var saved = [];
            try { saved = JSON.parse(sessionStorage.getItem('aps_customer_collapsed') || '[]'); } catch (e) {}
            sections.forEach(function(sec) {
                var idx = sec.getAttribute('data-section-toggle');
                var list = document.querySelector('[data-section-list="' + idx + '"]');
                var hasActive = list ? !!list.querySelector('.sidebar-link.active') : false;
                // First visit (no saved state): keep only the section with the active link open.
                var shouldCollapse = saved.length ? (saved.indexOf(idx) !== -1 && !hasActive) : !hasActive;
                setSectionCollapsed(sec, list, shouldCollapse);
                var toggle = function() {
                    var nowCollapsed = !sec.classList.contains('collapsed');
                    setSectionCollapsed(sec, list, nowCollapsed);
                    var state = [];
                    document.querySelectorAll('.sidebar-section.collapsed').forEach(function(s) {
                        state.push(s.getAttribute('data-section-toggle'));
                    });
                    try { sessionStorage.setItem('aps_customer_collapsed', JSON.stringify(state)); } catch (e) {}
                };
                sec.addEventListener('click', toggle);
                sec.addEventListener('keydown', function(e) {
                    if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); toggle(); }
                });
            });
        }

        function toggleSidebar() {
            const sidebar = document.getElementById('sidebar');
            const overlay = document.getElementById('sidebarOverlay');
            sidebar.classList.toggle('show');
            overlay.classList.toggle('show');
        }

        document.addEventListener('DOMContentLoaded', function() {
            initSidebarSections();
            const toggleBtn = document.getElementById('sidebarToggle');
            const overlay = document.getElementById('sidebarOverlay');
            if (toggleBtn) toggleBtn.addEventListener('click', toggleSidebar);
            if (overlay) overlay.addEventListener('click', toggleSidebar);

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
                if (isOpen && dx < -60) toggleSidebar();
                else if (!isOpen && fromEdge && dx > 60) toggleSidebar();
            }, { passive: true });

            window.addEventListener('resize', function() {
                if (window.innerWidth > 1024) {
                    const sidebar = document.getElementById('sidebar');
                    const overlay = document.getElementById('sidebarOverlay');
                    if (sidebar) sidebar.classList.remove('show');
                    if (overlay) overlay.classList.remove('show');
                }
            });
        });
    </script>
    <script nonce="<?= $GLOBALS['csp_nonce'] ?? '' ?>">
        window.NOTIFY_USER = {
            id: <?= (int)($_SESSION['user_id'] ?? 0) ?>,
            role: '<?= htmlspecialchars($_SESSION['role'] ?? 'customer', ENT_QUOTES) ?>'
        };
    </script>
    <script defer src="<?= BASE_URL ?>/assets/js/notification-system.js?v=5"></script>
    <?php include __DIR__ . '/../components/smart_chatbot.php'; ?>
<!-- duplicate English chatbot removed — smart_chatbot.php is the single assistant (S528-fix) -->
</body>
</html>
