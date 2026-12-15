<?php
$colony = $colony ?? [];
$availablePlots = $availablePlots ?? [];
$highlights = !empty($colony['key_highlights']) ? (json_decode($colony['key_highlights'], true) ?? []) : [];
$nearbyPlaces = !empty($colony['nearby_places']) ? (json_decode($colony['nearby_places'], true) ?? []) : [];
$galleryImages = !empty($colony['gallery_images']) ? (json_decode($colony['gallery_images'], true) ?? []) : [];
$amenitiesRaw = $colony['amenities'] ?? '';
$amenities = [];
if (!empty($amenitiesRaw)) {
    $decodedStr = html_entity_decode($amenitiesRaw, ENT_QUOTES, 'UTF-8');
    $decoded = json_decode($decodedStr, true);
    if (is_string($decoded)) {
        $decoded = json_decode($decoded, true);
    }
    if (is_array($decoded)) {
        $amenities = $decoded;
    } else {
        $clean = trim($decodedStr, '[]"\' ');
        $amenities = array_filter(array_map(function($a) { return trim(trim($a, '"\'')); }, explode(",", $clean)));
    }
}
$page_title = $colony['meta_title'] ?: ($colony['name'] . ' - APS Dream Home');
$page_description = $colony['meta_description'] ?: ($colony['name'] . ' - Premium residential plots and properties');
$bannerRaw = $colony['banner_image'] ?? '';
$bannerImage = !empty($bannerRaw) && (str_starts_with($bannerRaw, 'http://') || str_starts_with($bannerRaw, 'https://')) ? $bannerRaw : ($bannerRaw ? BASE_URL . '/' . ltrim($bannerRaw, '/') : '');
?>
<style nonce="<?= $GLOBALS['csp_nonce'] ?? '' ?>">
.hero-section { position:relative; min-height:60vh; display:flex; align-items:center; background:linear-gradient(135deg,#1a1a2e 0%,#16213e 50%,#0f3460 100%); overflow:hidden; }
.hero-overlay { position:absolute; top:0; left:0; width:100%; height:100%; background:url('<?php echo e($bannerImage ?: BASE_URL . '/assets/images/default-banner.jpg'); ?>') center/cover no-repeat; opacity:0.3; }
.hero-content { position:relative; z-index:2; color:#fff; padding:80px 0; }
.hero-content h1 { font-size:3rem; font-weight:800; margin-bottom:1rem; text-shadow:0 2px 10px rgba(0,0,0,0.3); }
.hero-content .badge-feat { background:rgba(255,193,7,0.9); color:#000; padding:8px 20px; border-radius:50px; font-weight:600; }
.stat-card { background:rgba(255,255,255,0.1); backdrop-filter:blur(10px); border:1px solid rgba(255,255,255,0.2); border-radius:16px; padding:24px; text-align:center; }
.stat-card .num { font-size:2rem; font-weight:700; }
.stat-card .lbl { font-size:.85rem; opacity:.8; }
.highlight-card { background:#fff; border-radius:16px; padding:24px; text-align:center; box-shadow:0 4px 20px rgba(0,0,0,0.08); transition:transform .3s; height:100%; }
.highlight-card:hover { transform:translateY(-5px); }
.highlight-card .icon { width:60px; height:60px; border-radius:50%; display:flex; align-items:center; justify-content:center; margin:0 auto 16px; font-size:1.5rem; }
.amenity-tag { display:inline-block; padding:8px 20px; background:#f0f4ff; color:#2563eb; border-radius:50px; font-size:.9rem; margin:4px; font-weight:500; }
.plot-card { border:1px solid #e2e8f0; border-radius:12px; padding:16px; transition:all .2s; }
.plot-card:hover { box-shadow:0 4px 15px rgba(0,0,0,0.1); }
.plot-card .price { font-size:1.2rem; font-weight:700; color:#2563eb; }
.contact-card { background:linear-gradient(135deg,#0d9488,#0f766e); border-radius:16px; padding:32px; color:#fff; }
.contact-card a { color:#fff; text-decoration:none; }
.gallery-img { border-radius:12px; width:100%; height:200px; object-fit:cover; }
@media (max-width:576px){
  .hero-section { min-height:0; }
  .hero-content { padding:44px 0; }
  .hero-content h1 { font-size:1.9rem; }
  .hero-content .lead { font-size:1rem; }
  .stat-card { padding:14px 8px; }
  .stat-card .num { font-size:1.15rem; }
  .plot-card { padding:12px; height:100%; }
  .plot-card .price { font-size:1rem; }
}
</style>

<!-- Hero -->
<section class="hero-section">
    <div class="hero-overlay"></div>
    <div class="container hero-content">
        <div class="row align-items-center">
            <div class="col-lg-7">
                <?php if ($colony['is_featured'] ?? 0): ?><span class="badge-feat mb-3 d-inline-block"><i class="fas fa-star me-1"></i><?= __('colony_featured_project') ?></span><?php endif; ?>
                <h1><?php echo htmlspecialchars($colony['name'] ?? 'Our Project'); ?></h1>
                <p class="lead mb-4 opacity-75"><?php echo htmlspecialchars(substr($colony['description'] ?? '', 0, 200)); ?></p>
                <?php $colRera = trim((string) ($colony['rera_number'] ?? '')); ?>
                <?php if ($colRera !== '' && stripos($colRera, 'PENDING') === false): ?>
                <p class="mb-4">
                    <i class="fas fa-shield-alt text-success"></i>
                    RERA: <?= htmlspecialchars($colRera) ?>
                </p>
                <?php elseif (stripos((string) ($colony['description'] ?? ''), 'RERA') === false): ?>
                <p class="mb-4">
                    <i class="fas fa-shield-alt text-success"></i>
                    <?= __('receipt_footer_rera') ?>
                </p>
                <?php endif; ?>
                <div class="d-flex flex-wrap gap-3">
                    <a href="#contact" class="btn btn-primary btn-lg"><i class="fas fa-phone me-2"></i><?= __('colony_enquire_now') ?></a>
                    <?php if ($colony['brochure_path'] ?? ''): ?>
                    <a href="<?php echo BASE_URL . '/' . ltrim($colony['brochure_path'], '/'); ?>" class="btn btn-outline-light btn-lg" target="_blank"><i class="fas fa-download me-2"></i><?= __('colony_download_brochure') ?></a>
                    <?php endif; ?>
                </div>
            </div>
            <div class="col-lg-5 mt-4 mt-lg-0">
                <div class="row g-3">
                    <div class="col-6"><div class="stat-card"><div class="num"><?php echo e($colony['total_plots'] ?? 0); ?></div><div class="lbl"><?= __('colony_total_plots') ?></div></div></div>
                    <div class="col-6"><div class="stat-card"><div class="num"><?php echo e($colony['available_plots'] ?? 0); ?></div><div class="lbl"><?= __('colony_available') ?></div></div></div>
                    <div class="col-6"><div class="stat-card"><div class="num"><?php if (!empty($colony['min_price_per_sqft']) && (float)$colony['min_price_per_sqft'] > 0): ?>₹<?php echo e(number_format((float)$colony['min_price_per_sqft'])); ?><small style="font-size:.55em;font-weight:600;">/sq.ft</small><?php else: ?><?php echo '&#8377;' . number_format((float)($colony['starting_price'] ?? 0)); ?><?php endif; ?></div><div class="lbl"><?= __('colony_starting_price') ?></div></div></div>
                    <div class="col-6"><div class="stat-card"><div class="num"><?php echo count($amenities); ?>+</div><div class="lbl"><?= __('colony_amenities') ?></div></div></div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Key Highlights -->
<?php if (!empty($highlights)): ?>
<section class="py-5 bg-white">
    <div class="container">
        <h2 class="text-center mb-5"><?= sprintf(__('colony_why_choose'), '<span class="text-primary">' . htmlspecialchars($colony['name'] ?? '') . '</span>') ?></h2>
        <div class="row g-4">
            <?php foreach ($highlights as $h): ?>
            <div class="col-md-4 col-sm-6">
                <div class="highlight-card">
                    <?php if (is_array($h)): ?>
                        <div class="icon bg-primary bg-opacity-10 text-primary"><i class="<?php echo e($h['icon'] ?? 'fas fa-check-circle'); ?>"></i></div>
                        <h5><?php echo htmlspecialchars($h['title'] ?? ''); ?></h5>
                        <p class="text-muted mb-0"><?php echo htmlspecialchars($h['desc'] ?? ''); ?></p>
                    <?php else: ?>
                        <div class="icon bg-primary bg-opacity-10 text-primary"><i class="fas fa-check-circle"></i></div>
                        <h5><?php echo htmlspecialchars($h ?? ''); ?></h5>
                    <?php endif; ?>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>
<?php endif; ?>

<!-- About / Description -->
<?php if ($colony['description'] ?? ''): ?>
<section class="py-5 bg-light">
    <div class="container">
        <div class="row g-5 align-items-center">
            <?php if ($colony['image_path'] ?? ''): ?>
            <div class="col-lg-6">
                <?php $imgSrc = $colony['image_path'] ?? '';
                      $imgSrc = (str_starts_with($imgSrc, 'http://') || str_starts_with($imgSrc, 'https://')) ? $imgSrc : BASE_URL . '/' . $imgSrc; ?>
                <img src="<?= htmlspecialchars($imgSrc ?? '') ?>" alt="<?= htmlspecialchars($colony['name'] ?? ''); ?>" class="img-fluid rounded-4 shadow" loading="lazy">
            </div>
            <?php endif; ?>
            <div class="col-lg-<?php echo ($colony['image_path'] ?? '') ? '6' : '12'; ?>">
                <h2 class="mb-4"><?= sprintf(__('colony_about'), '<span class="text-primary">' . htmlspecialchars($colony['name'] ?? '') . '</span>') ?></h2>
                <?php echo nl2br(htmlspecialchars($colony['description'] ?? '')); ?>
            </div>
        </div>
    </div>
</section>
<?php endif; ?>

<!-- Layout Map -->
<?php if (!empty($colony['layout_image'] ?? '')): ?>
<section class="py-5 bg-white">
    <div class="container">
        <h2 class="text-center mb-4"><i class="fas fa-map-marked-alt text-primary me-2"></i>Layout Map</h2>
        <div class="row justify-content-center">
            <div class="col-lg-9">
                <?php $layoutSrc = $colony['layout_image'];
                      $layoutSrc = (str_starts_with($layoutSrc, 'http://') || str_starts_with($layoutSrc, 'https://')) ? $layoutSrc : BASE_URL . '/' . ltrim($layoutSrc, '/'); ?>
                <?php if (!empty($colony['brochure_path'] ?? '')): ?>
                <a href="<?php echo BASE_URL . '/' . ltrim($colony['brochure_path'], '/'); ?>" target="_blank" rel="noopener">
                <?php endif; ?>
                <img src="<?= htmlspecialchars($layoutSrc) ?>" alt="<?= htmlspecialchars($colony['name'] ?? ''); ?> layout map" class="img-fluid rounded-4 shadow w-100" loading="lazy">
                <?php if (!empty($colony['brochure_path'] ?? '')): ?>
                </a>
                <p class="text-center text-muted small mt-2 mb-0">Tap the map to open the full-size layout (PDF)</p>
                <?php endif; ?>
            </div>
        </div>
    </div>
</section>
<?php endif; ?>

<!-- Amenities -->
<?php if (!empty($amenities)): ?>
<section class="py-5 bg-white">
    <div class="container">
        <h2 class="text-center mb-5"><i class="fas fa-concierge-bell text-primary me-2"></i><?= __('colony_amenities_heading') ?></h2>
        <div class="text-center">
            <?php foreach ($amenities as $a): ?><span class="amenity-tag"><i class="fas fa-check-circle me-1"></i><?php echo htmlspecialchars($a ?? ''); ?></span><?php endforeach; ?>
        </div>
    </div>
</section>
<?php endif; ?>

<!-- Available Plots (if public) -->
<?php if (($colony['show_plots_publicly'] ?? 0) && !empty($availablePlots)): ?>
<section class="py-5 bg-light">
    <div class="container">
        <h2 class="text-center mb-5"><i class="fas fa-map-marked-alt text-primary me-2"></i><?= __('colony_available_plots_heading') ?></h2>
        <div class="row g-4">
            <?php foreach (array_slice($availablePlots, 0, 12) as $p): ?>
            <div class="col-6 col-lg-4">
                <div class="plot-card bg-white">
                    <div class="d-flex justify-content-between align-items-start mb-2">
                        <h3 class="fs-5 fw-bold mb-0"><?= sprintf(__('colony_plot_number'), htmlspecialchars($p['plot_number'] ?? 'N/A')) ?></h3>
                        <span class="badge bg-success"><?= __('colony_available') ?></span>
                    </div>
                    <p class="text-muted small mb-2">Block <?php echo htmlspecialchars($p['block'] ?? ''); ?> &bull; <?php echo e(number_format((float)($p['area_sqft'] ?? 0), 2)); ?> sqft</p>
                    <div class="price"><?php echo '&#8377;' . number_format((float)($p['total_price'] ?? 0)); ?></div>
                    <?php if (!empty($p['price_per_sqft']) && (float)$p['price_per_sqft'] > 0): ?><div class="text-muted small">&#8377;<?php echo e(number_format((float)$p['price_per_sqft'])); ?>/sq.ft</div><?php endif; ?>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        <?php if (count($availablePlots) > 12): ?>
        <div class="text-center mt-4"><a href="<?php echo BASE_URL; ?>/colony/<?php echo htmlspecialchars($colony['slug'] ?? ''); ?>/plots" class="btn btn-outline-primary"><?= sprintf(__('colony_view_all_plots'), count($availablePlots)) ?></a></div>
        <?php endif; ?>
    </div>
</section>
<?php endif; ?>

<!-- Interactive Plot Map -->
<?php if (!empty($mapData['features'])): ?>
<link rel="stylesheet" href="<?= BASE_URL ?>/assets/plugins/leaflet/leaflet.css" />
<section class="py-5 bg-white">
    <div class="container">
        <h2 class="text-center mb-4"><i class="fas fa-map-marked-alt text-primary me-2"></i><?= __('colony_plot_map_heading') ?? 'Plot Map' ?></h2>
        <div class="d-flex flex-wrap gap-2 mb-3 justify-content-center" id="plotFilterBar">
            <button class="btn btn-sm btn-outline-secondary active" data-filter="all">All</button>
            <button class="btn btn-sm btn-outline-success" data-filter="available">Available</button>
            <button class="btn btn-sm btn-outline-warning" data-filter="booked">Booked</button>
            <button class="btn btn-sm btn-outline-danger" data-filter="sold">Sold</button>
            <button class="btn btn-sm btn-outline-secondary" data-filter="hold">On Hold</button>
        </div>
        <div >
            <div id="customerPlotMap" style="height: 65vh; min-height: 340px; width: 100%; border-radius: 12px; border: 1px solid #e2e8f0;"></div>
        </div>
        <div class="d-flex flex-wrap gap-3 justify-content-center mt-3 small text-muted">
            <span><span style="display:inline-block;width:12px;height:12px;border-radius:3px;background:#22c55e;vertical-align:-1px;"></span> Available</span>
            <span><span style="display:inline-block;width:12px;height:12px;border-radius:3px;background:#eab308;vertical-align:-1px;"></span> Booked</span>
            <span><span style="display:inline-block;width:12px;height:12px;border-radius:3px;background:#ef4444;vertical-align:-1px;"></span> Sold</span>
            <span><span style="display:inline-block;width:12px;height:12px;border-radius:3px;background:#6b7280;vertical-align:-1px;"></span> On Hold</span>
        </div>
    </div>
</section>
<script src="<?= BASE_URL ?>/assets/plugins/leaflet/leaflet.js"></script>
<script>
(function() {
    var mapData = <?php echo json_encode($mapData ?? []); ?>;
    var container = document.getElementById('customerPlotMap');
    if (!container || !mapData.features || !mapData.features.length) return;
    var map = L.map('customerPlotMap', { zoomControl: true, attributionControl: false });
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', { maxZoom: 19 }).addTo(map);
    var geojsonLayer = L.geoJSON(mapData, {
        style: function(f) {
            var colors = { available: '#22c55e', booked: '#eab308', sold: '#ef4444', hold: '#6b7280', reserved: '#f97316' };
            return { fillColor: colors[f.properties.status] || '#94a3b8', color: '#1e293b', weight: 1, fillOpacity: 0.7 };
        },
        onEachFeature: function(f, layer) {
            var p = f.properties;
            var statusBadge = { available: 'success', booked: 'warning text-dark', sold: 'danger', hold: 'secondary', reserved: 'warning' };
            var html = '<div >' +
                '<h6 >Plot #' + p.plot_number +
                ' <span class="badge bg-' + (statusBadge[p.status] || 'secondary') + '">' + p.status + '</span></h6>' +
                '<div ><span >Block</span><span >' + (p.block || '-') + '</span></div>' +
                '<div ><span >Area</span><span >' + (p.area_sqft || 0) + ' sqft</span></div>' +
                '<div ><span >Size</span><span >' + (p.width_ft || '-') + 'x' + (p.length_ft || '-') + '</span></div>' +
                (p.corner_plot ? '<div ><span >Corner Plot</span><span >&#10003;</span></div>' : '') +
                (p.park_facing ? '<div ><span >Park Facing</span><span >&#10003;</span></div>' : '') +
                '<hr ><div ><span >Price</span><span >&#8377;' + Number(p.total_price || 0).toLocaleString() + '</span></div></div>';
            layer.bindPopup(html, { maxWidth: 300 });
            layer.on('mouseover', function() { this.setStyle({ fillOpacity: 0.95, weight: 2 }); });
            layer.on('mouseout', function() { geojsonLayer.resetStyle(this); });
        }
    }).addTo(map);
    if (mapData.features.length) {
        map.fitBounds(geojsonLayer.getBounds(), { padding: [30, 30], maxZoom: 18 });
    } else {
        map.setView([26.76, 83.37], 13);
    }
    document.querySelectorAll('#plotFilterBar .btn').forEach(function(btn) {
        btn.addEventListener('click', function() {
            document.querySelectorAll('#plotFilterBar .btn').forEach(function(b) { b.classList.remove('active'); });
            this.classList.add('active');
            var filter = this.getAttribute('data-filter');
            geojsonLayer.eachLayer(function(layer) {
                var s = layer.feature.properties.status;
                var match = filter === 'all' || s === filter || (filter === 'hold' && (s === 'hold' || s === 'reserved'));
                if (layer._path) layer._path.style.display = match ? '' : 'none';
            });
        });
    });
})();
</script>
<?php endif; ?>

<!-- Gallery -->
<?php if (!empty($galleryImages)): ?>
<section class="py-5 bg-white">
    <div class="container">
        <h2 class="text-center mb-5"><i class="fas fa-images text-primary me-2"></i><?= __('colony_gallery_heading') ?></h2>
        <div class="row g-3">
            <?php foreach ($galleryImages as $img): ?>
            <?php $imgIsExternal = (strpos($img, 'http://') === 0 || strpos($img, 'https://') === 0); ?>
            <div class="col-6 col-lg-4">
                <a href="<?php echo $imgIsExternal ? htmlspecialchars($img ?? '') : BASE_URL . '/' . htmlspecialchars(ltrim($img, '/')); ?>" data-lightbox="gallery">
                    <img src="<?php echo $imgIsExternal ? htmlspecialchars($img ?? '') : BASE_URL . '/' . htmlspecialchars(ltrim($img, '/')); ?>" alt="Gallery" class="gallery-img" loading="lazy">
                </a>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>
<?php endif; ?>

<!-- Video -->
<?php
// Normalize common YouTube URL shapes to an embeddable URL - YouTube refuses
// to frame watch?v= URLs (X-Frame-Options), embed URLs frame fine.
function aps_youtube_embed(string $url): string {
    $url = trim($url);
    if ($url === '') return '';
    if (preg_match('#youtube\.com/embed/([A-Za-z0-9_-]{6,})#', $url, $m)) return 'https://www.youtube.com/embed/' . $m[1];
    if (preg_match('#(?:youtube\.com/watch\?v=|youtu\.be/|youtube\.com/shorts/)([A-Za-z0-9_-]{6,})#', $url, $m)) return 'https://www.youtube.com/embed/' . $m[1];
    return $url;
}
$apsYoutubeUrl = aps_youtube_embed((string)($colony['youtube_video_url'] ?? ''));
?>
<?php if ($apsYoutubeUrl !== ''): ?>
<section class="py-5 bg-light">
    <div class="container">
        <h2 class="text-center mb-5"><i class="fas fa-video text-primary me-2"></i><?= __('colony_video_tour_heading') ?></h2>
        <div class="row justify-content-center">
            <div class="col-lg-8">
                <div class="ratio ratio-16x9 rounded-4 overflow-hidden shadow">
                    <iframe src="<?php echo htmlspecialchars($apsYoutubeUrl); ?>" allowfullscreen title="Colony walkthrough video"></iframe>
                </div>
            </div>
        </div>
    </div>
</section>
<?php endif; ?>

<!-- Nearby Places -->
<?php if (!empty($nearbyPlaces)): ?>
<section class="py-5 bg-white">
    <div class="container">
        <h2 class="text-center mb-5"><i class="fas fa-location-dot text-primary me-2"></i><?= __('colony_nearby_places_heading') ?></h2>
        <div class="row g-4">
            <?php foreach ($nearbyPlaces as $np): ?>
            <div class="col-md-4 col-sm-6">
                <div class="d-flex align-items-center gap-3 p-3 border rounded-3 bg-light">
                    <div class="icon-circle bg-primary bg-opacity-10 text-primary">
                        <i class="fas fa-map-marker-alt"></i>
                    </div>
                    <div>
                        <strong><?php echo htmlspecialchars(is_array($np) ? ($np['name'] ?? '') : $np); ?></strong>
                        <br><small class="text-muted"><?php echo htmlspecialchars(is_array($np) ? ($np['distance'] ?? '') : ''); ?></small>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>
<?php endif; ?>

<!-- Map -->
<?php if ($colony['map_link'] ?? ''): ?>
<?php
// Normalize map_link for iframe embedding: Google refuses to frame maps.google.com/?q=... (X-Frame-Options).
// Convert to the embeddable /maps?q=...&output=embed format; non-Google or already-embed URLs pass through.
$__mapSrc = htmlspecialchars($colony['map_link'] ?? '');
if (preg_match('~!3d(-?\d+(?:\.\d+)?)!4d(-?\d+(?:\.\d+)?)~i', $colony['map_link'] ?? '', $__mm)) {
    // Full Google Place URL (.../place/Name/@lat,lng/data=!...!3d<lat>!4d<lng>...):
    // embed by the place's exact pin coordinates.
    $__mapSrc = 'https://maps.google.com/maps?q=' . urlencode($__mm[1] . ',' . $__mm[2]) . '&z=16&output=embed';
} elseif (preg_match('~/place/[^/]+/@(-?\d+(?:\.\d+)?),(-?\d+(?:\.\d+)?)~i', $colony['map_link'] ?? '', $__mm)) {
    $__mapSrc = 'https://maps.google.com/maps?q=' . urlencode($__mm[1] . ',' . $__mm[2]) . '&z=16&output=embed';
} elseif (preg_match('~/@(-?\d+(?:\.\d+)?),(-?\d+(?:\.\d+)?)~i', $colony['map_link'] ?? '', $__mm)) {
    // View-center URL (google.com/maps/@lat,lng,<zoom>) — owner-pinned site point.
    $__mapSrc = 'https://maps.google.com/maps?q=' . urlencode($__mm[1] . ',' . $__mm[2]) . '&z=16&output=embed';
} elseif (preg_match('~maps\.google\.com/?\?q=([^&]+)~i', $colony['map_link'] ?? '', $__mm)) {
    $__mapSrc = 'https://maps.google.com/maps?q=' . urlencode($__mm[1]) . '&z=14&output=embed';
} elseif (preg_match('~maps\.google\.com/maps\?q=~i', $colony['map_link'] ?? '') && stripos($colony['map_link'], 'output=embed') === false) {
    $__mapSrc = htmlspecialchars($colony['map_link']) . '&output=embed';
}
?>
<section class="py-5 bg-light">
    <div class="container">
        <h2 class="text-center mb-5"><i class="fas fa-map text-primary me-2"></i><?= __('colony_location_map_heading') ?></h2>
        <div class="rounded-4 overflow-hidden shadow">
            <iframe src="<?= $__mapSrc ?>" width="100%" height="400" allowfullscreen loading="lazy" title="Colony location map"></iframe>
        </div>
        <?php if (!empty($colony['address'])): ?>
            <p class="text-center text-muted mt-3 mb-0"><i class="fas fa-map-marker-alt me-1"></i><?= htmlspecialchars($colony['address']) ?></p>
        <?php endif; ?>
    </div>
</section>
<?php endif; ?>

<!-- Contact CTA -->
<section class="py-5" id="contact">
    <div class="container">
        <div class="contact-card text-center">
            <h3 class="mb-3"><?= sprintf(__('colony_interested_in'), htmlspecialchars($colony['name'] ?? '')) ?></h3>
            <p class="mb-4 opacity-75"><?= __('colony_get_in_touch') ?></p>
            <div class="d-flex flex-wrap justify-content-center gap-4 mb-4">
                <?php if ($colony['contact_phone'] ?? ''): ?>
                <a href="tel:<?php echo htmlspecialchars($colony['contact_phone'] ?? ''); ?>" class="btn btn-primary btn-lg"><i class="fas fa-phone me-2"></i><?php echo htmlspecialchars($colony['contact_phone'] ?? ''); ?></a>
                <?php endif; ?>
                <?php if ($colony['contact_email'] ?? ''): ?>
                <a href="mailto:<?php echo htmlspecialchars($colony['contact_email'] ?? ''); ?>" class="btn btn-outline-dark btn-lg"><i class="fas fa-envelope me-2"></i><?php echo htmlspecialchars($colony['contact_email'] ?? ''); ?></a>
                <?php endif; ?>
            </div>
            <a href="<?php echo BASE_URL; ?>/contact" class="btn btn-lg" style="background:#f4c542;color:#1e293b;border-color:#f4c542;"><i class="fas fa-paper-plane me-2"></i><?= __('colony_send_enquiry') ?></a>
        </div>
    </div>
</section>
