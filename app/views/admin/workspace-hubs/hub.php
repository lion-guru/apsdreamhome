<?php
$page_title = $hub['name'];
$active_page = 'workspace-hubs';
$hubColorRaw = $hub['color'] ?? '#0d6efd';
$hubColor = preg_match('/^#[0-9a-fA-F]{3,8}$/', $hubColorRaw) ? $hubColorRaw : '#0d6efd';
$hubKey = preg_replace('/[^a-z0-9_-]/i', '', (string)($hub['key'] ?? 'hub'));
$hubIcon = htmlspecialchars((string)($hub['icon'] ?? 'fas fa-th-large'), ENT_QUOTES, 'UTF-8');
$hubName = htmlspecialchars((string)($hub['name'] ?? 'Workspace Hub'), ENT_QUOTES, 'UTF-8');
$hubDesc = htmlspecialchars((string)($hub['description'] ?? ''), ENT_QUOTES, 'UTF-8');

$sections = is_array($hub['sections'] ?? null) ? $hub['sections'] : [];
$totalItems = 0;
$allUrls = [];
foreach ($sections as $section) {
    foreach (($section['menus'] ?? []) as $menuUrl) {
        if (is_string($menuUrl) && $menuUrl !== '') {
            $allUrls[] = $menuUrl;
            $totalItems++;
        }
    }
}
$allUrls = array_values(array_unique($allUrls));

$menuByUrl = [];
if (!empty($allUrls)) {
    try {
        $db = \App\Core\Database\Database::getInstance();
        $ph = implode(',', array_fill(0, count($allUrls), '?'));
        $rows = $db->fetchAll(
            "SELECT url, name, icon, is_active FROM admin_menu_items WHERE url IN ($ph) AND is_active = 1",
            $allUrls
        ) ?: [];
        foreach ($rows as $row) {
            $url = (string)($row['url'] ?? '');
            if ($url !== '' && !isset($menuByUrl[$url])) {
                $menuByUrl[$url] = $row;
            }
        }
    } catch (\Throwable $e) {
        error_log('Workspace hub menu batch fetch: ' . $e->getMessage());
        $menuByUrl = [];
    }
}

$humanizeSlug = static function (string $url): string {
    $slug = basename(rtrim($url, '/'));
    $slug = str_replace(['-', '_'], ' ', $slug);
    $slug = trim($slug);
    if ($slug === '') {
        return 'Menu Item';
    }
    return ucwords($slug);
};
?>
<div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
    <div>
        <h1 class="h2 mb-1">
            <i class="<?= $hubIcon ?> me-2" style="color: <?= $hubColor ?>;"></i>
            <?= $hubName ?>
        </h1>
        <p class="text-muted mb-0">
            <?= $hubDesc ?>
            <span class="badge bg-light text-dark ms-2" style="border:1px solid <?= $hubColor ?>33;"><?= (int)$totalItems ?> items</span>
        </p>
    </div>
    <div class="btn-toolbar mb-2 mb-md-0 gap-2">
        <a href="<?= BASE_URL ?>/admin/workspace-hubs" class="btn btn-outline-secondary">
            <i class="fas fa-arrow-left me-1"></i> All Hubs
        </a>
        <a href="<?= BASE_URL ?>/admin/erp" class="btn btn-outline-primary">
            <i class="fas fa-tachometer-alt me-1"></i> ERP Dashboard
        </a>
    </div>
</div>

<div class="card aps-cp-card mb-3">
    <div class="card-body py-2">
        <div class="row g-2 align-items-center">
            <div class="col-md-6">
                <label for="hubMenuSearch" class="visually-hidden">Search menu items</label>
                <div class="input-group input-group-sm">
                    <span class="input-group-text bg-white"><i class="fas fa-search text-muted"></i></span>
                    <input type="search" id="hubMenuSearch" class="form-control" placeholder="Search menu items in this hub..." autocomplete="off">
                </div>
            </div>
            <div class="col-md-6 text-md-end">
                <small class="text-muted" id="hubMenuSearchMeta">Showing all <?= (int)$totalItems ?> items</small>
            </div>
        </div>
    </div>
</div>

<!-- Hub Navigation Tabs -->
<ul class="nav nav-tabs mb-4 hub-tabs" id="hubSectionTabs" role="tablist">
    <?php $tabIndex = 0; foreach ($sections as $sectionKey => $section): ?>
        <?php $menus = is_array($section['menus'] ?? null) ? $section['menus'] : []; ?>
        <?php if (!empty($menus)): ?>
            <?php
                $safeSectionKey = preg_replace('/[^a-z0-9_-]/i', '', (string)$sectionKey);
                $sectionName = htmlspecialchars((string)($section['name'] ?? $sectionKey), ENT_QUOTES, 'UTF-8');
                $sectionIcon = htmlspecialchars((string)($section['icon'] ?? 'fas fa-folder'), ENT_QUOTES, 'UTF-8');
            ?>
            <li class="nav-item" role="presentation">
                <button class="nav-link <?= $tabIndex === 0 ? 'active' : '' ?>"
                        data-bs-toggle="tab"
                        data-bs-target="#hub-<?= $safeSectionKey ?>"
                        data-section-key="<?= $safeSectionKey ?>"
                        type="button"
                        role="tab"
                        style="border-color: <?= $hubColor ?>; color: <?= $hubColor ?>;"
                        aria-selected="<?= $tabIndex === 0 ? 'true' : 'false' ?>">
                    <i class="<?= $sectionIcon ?> me-1"></i>
                    <?= $sectionName ?>
                    <span class="badge bg-light text-dark ms-1" style="border: 1px solid <?= $hubColor ?>;"><?= count($menus) ?></span>
                </button>
            </li>
            <?php $tabIndex++; ?>
        <?php endif; ?>
    <?php endforeach; ?>
</ul>

<!-- Tab Panes -->
<div class="tab-content" id="hubSectionTabsContent">
    <?php $tabIndex = 0; foreach ($sections as $sectionKey => $section): ?>
        <?php $menus = is_array($section['menus'] ?? null) ? $section['menus'] : []; ?>
        <?php if (!empty($menus)): ?>
            <?php $safeSectionKey = preg_replace('/[^a-z0-9_-]/i', '', (string)$sectionKey); ?>
            <div class="tab-pane fade <?= $tabIndex === 0 ? 'show active' : '' ?>"
                 id="hub-<?= $safeSectionKey ?>"
                 role="tabpanel">
                <div class="row g-3 hub-menu-grid">
                    <?php foreach ($menus as $menuUrl): ?>
                        <?php
                            $menuUrlStr = is_string($menuUrl) ? $menuUrl : '';
                            $menuItem = $menuByUrl[$menuUrlStr] ?? null;
                            $menuName = htmlspecialchars((string)($menuItem['name'] ?? $humanizeSlug($menuUrlStr)), ENT_QUOTES, 'UTF-8');
                            $menuIcon = htmlspecialchars((string)($menuItem['icon'] ?? 'fas fa-circle'), ENT_QUOTES, 'UTF-8');
                            $menuUrlEsc = htmlspecialchars($menuUrlStr, ENT_QUOTES, 'UTF-8');
                            $menuHref = BASE_URL . $menuUrlStr;
                            $searchHay = strtolower(trim(($menuItem['name'] ?? $humanizeSlug($menuUrlStr)) . ' ' . $menuUrlStr));
                        ?>
                        <div class="col-xl-4 col-lg-6 hub-menu-col" data-search="<?= htmlspecialchars($searchHay, ENT_QUOTES, 'UTF-8') ?>">
                            <a href="<?= htmlspecialchars($menuHref, ENT_QUOTES, 'UTF-8') ?>" class="card aps-cp-card h-100 hub-menu-card text-decoration-none"
                               style="border-left: 3px solid <?= $hubColor ?>; transition: all 0.2s ease;">
                                <div class="card-body aps-cp-card-body d-flex flex-column">
                                    <div class="d-flex align-items-start mb-3">
                                        <div class="menu-icon me-3" style="width: 48px; height: 48px; border-radius: 10px; background: <?= $hubColor ?>15; display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
                                            <i class="<?= $menuIcon ?> fa-lg" style="color: <?= $hubColor ?>;"></i>
                                        </div>
                                        <div class="flex-grow-1 min-w-0">
                                            <h6 class="mb-1 fw-bold text-truncate" style="color: #1e293b;" title="<?= $menuName ?>"><?= $menuName ?></h6>
                                            <p class="text-muted small mb-0 text-truncate" title="<?= $menuUrlEsc ?>"><code><?= $menuUrlEsc ?></code></p>
                                            <?php if ($menuItem === null): ?>
                                                <span class="badge bg-light text-muted mt-1" style="border:1px solid #e5e7eb;">Not in menu registry</span>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                    <div class="mt-auto pt-2 border-top d-flex justify-content-between align-items-center">
                                        <span class="btn btn-sm" style="background: <?= $hubColor ?>; border-color: <?= $hubColor ?>; color: white;">
                                            <i class="fas fa-external-link-alt me-1"></i> Open
                                        </span>
                                        <small class="text-muted">Admin</small>
                                    </div>
                                </div>
                            </a>
                        </div>
                    <?php endforeach; ?>
                </div>
                <div class="hub-empty-search text-center py-5 d-none">
                    <i class="fas fa-search fa-2x text-muted mb-3"></i>
                    <h6 class="text-muted mb-1">No matching menu items</h6>
                    <p class="text-muted small mb-0">Try a different search term.</p>
                </div>
            </div>
            <?php $tabIndex++; ?>
        <?php endif; ?>
    <?php endforeach; ?>
</div>

<?php if ($totalItems === 0): ?>
    <div class="text-center py-5">
        <i class="fas fa-folder-open fa-3x text-muted mb-3"></i>
        <h5 class="text-muted">No menu items configured</h5>
        <p class="text-muted">This hub has no sections with menu items yet.</p>
    </div>
<?php endif; ?>

<script>
(function () {
    const hubKey = <?= json_encode($hubKey) ?>;
    const storageKey = 'activeHubTab:' + hubKey;
    const hubTabs = document.querySelectorAll('#hubSectionTabs button[data-bs-toggle="tab"]');
    hubTabs.forEach(function (tab) {
        tab.addEventListener('shown.bs.tab', function (e) {
            try { localStorage.setItem(storageKey, e.target.getAttribute('data-section-key') || ''); } catch (err) {}
            applyHubSearch();
        });
    });

    const savedTab = (function () { try { return localStorage.getItem(storageKey); } catch (e) { return null; } })();
    if (savedTab) {
        const tabEl = document.querySelector('#hubSectionTabs button[data-section-key="' + CSS.escape(savedTab) + '"]');
        if (tabEl && window.bootstrap && bootstrap.Tab) {
            bootstrap.Tab.getOrCreateInstance(tabEl).show();
        }
    }

    const searchInput = document.getElementById('hubMenuSearch');
    const meta = document.getElementById('hubMenuSearchMeta');
    const totalItems = <?= (int)$totalItems ?>;

    function activePane() {
        return document.querySelector('#hubSectionTabsContent .tab-pane.active');
    }

    function applyHubSearch() {
        const q = ((searchInput && searchInput.value) || '').trim().toLowerCase();
        const pane = activePane();
        if (!pane) return;
        const cols = pane.querySelectorAll('.hub-menu-col');
        let visible = 0;
        cols.forEach(function (col) {
            const hay = (col.getAttribute('data-search') || '').toLowerCase();
            const show = !q || hay.indexOf(q) !== -1;
            col.classList.toggle('d-none', !show);
            if (show) visible++;
        });
        const empty = pane.querySelector('.hub-empty-search');
        if (empty) empty.classList.toggle('d-none', visible !== 0);
        if (meta) {
            meta.textContent = q
                ? ('Showing ' + visible + ' of ' + cols.length + ' items in this section')
                : ('Showing all ' + totalItems + ' items');
        }
    }

    if (searchInput) {
        searchInput.addEventListener('input', applyHubSearch);
    }
    applyHubSearch();
})();
</script>

<style>
.hub-tabs .nav-link {
    border-radius: 8px 8px 0 0 !important;
    font-weight: 500;
}
.hub-tabs .nav-link.active {
    background: <?= $hubColor ?>;
    color: white !important;
    border-color: <?= $hubColor ?> <?= $hubColor ?> transparent <?= $hubColor ?> !important;
}
.hub-tabs .nav-link:hover:not(.active) {
    background: <?= $hubColor ?>10;
    border-color: <?= $hubColor ?> <?= $hubColor ?> transparent <?= $hubColor ?> !important;
}
.hub-menu-card:hover {
    border-left-width: 6px !important;
    transform: translateY(-3px);
    box-shadow: 0 6px 20px rgba(0,0,0,0.12);
}
.hub-menu-card .menu-icon {
    transition: all 0.2s ease;
}
.hub-menu-card:hover .menu-icon {
    background: <?= $hubColor ?> !important;
}
.hub-menu-card:hover .menu-icon i {
    color: #fff !important;
}
</style>
