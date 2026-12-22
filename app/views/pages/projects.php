<?php
$projects = $projects ?? [];
$project_stats = $project_stats ?? [];
$sc = $sc ?? function($k, $d='') { return $GLOBALS['_site_settings_cache'][$k] ?? $d; };
$phoneRaw = preg_replace('/[^0-9]/', '', $sc('contact_whatsapp', '919277121112'));
?>
<!-- Hero Section -->
<section class="hero-section text-white text-center py-5" style="background: linear-gradient(135deg, #0f172a 0%, #1e3a5f 100%);">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-lg-8">
                <h1 class="display-4 fw-bold mb-4" data-aos="fade-up">
                    Our <span class="text-warning">Projects</span>
                </h1>
                <p class="lead mb-4" data-aos="fade-up" data-aos-delay="100">
                    Discover premium residential and commercial real estate projects by APS Dream Home.
                </p>
                <div class="d-flex justify-content-center gap-3 flex-wrap">
                    <a href="#projects-container" class="btn btn-light btn-lg px-4 py-3">
                        <i class="fas fa-building me-2"></i>Explore Projects
                    </a>
                    <a href="tel:<?= e($phoneRaw) ?>" class="btn btn-outline-light btn-lg px-4 py-3">
                        <i class="fas fa-phone me-2"></i>Contact Us
                    </a>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Breadcrumb -->
<div class="bg-light py-2">
    <div class="container">
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb mb-0">
                <li class="breadcrumb-item"><a href="<?= BASE_URL ?>"><?= __('nav.menu.home') ?></a></li>
                <li class="breadcrumb-item active" aria-current="page">Projects</li>
            </ol>
        </nav>
    </div>
</div>

<!-- Statistics -->
<section class="py-4 bg-light">
    <div class="container">
        <div class="row text-center">
            <div class="col-md-3 col-6 mb-3">
                <div class="p-3">
                    <h2 class="fw-bold text-primary mb-1 fs-4"><?= e($project_stats['total_projects'] ?? 0) ?></h2>
                    <small class="text-muted">Total Projects</small>
                </div>
            </div>
            <div class="col-md-3 col-6 mb-3">
                <div class="p-3">
                    <h2 class="fw-bold text-success mb-1 fs-4"><?= e($project_stats['completed'] ?? 0) ?></h2>
                    <small class="text-muted">Completed</small>
                </div>
            </div>
            <div class="col-md-3 col-6 mb-3">
                <div class="p-3">
                    <h2 class="fw-bold text-warning mb-1 fs-4"><?= e($project_stats['under_construction'] ?? 0) ?></h2>
                    <small class="text-muted">Under Construction</small>
                </div>
            </div>
            <div class="col-md-3 col-6 mb-3">
                <div class="p-3">
                    <h2 class="fw-bold text-info mb-1 fs-4"><?= number_format($project_stats['total_plots'] ?? 0) ?></h2>
                    <small class="text-muted">Total Plots</small>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Projects Grid -->
<section class="py-5" id="projects-container">
    <div class="container">
        <?php $location = $location ?? ''; ?>
        <?php if ($location !== ''): ?>
            <div class="d-flex align-items-center flex-wrap gap-2 mb-3">
                <span class="badge bg-success-subtle text-success border border-success-subtle px-3 py-2">
                    <i class="fas fa-map-marker-alt me-1"></i>Showing projects &amp; colonies in <?= e(ucfirst($location)) ?>
                </span>
                <a href="<?= BASE_URL ?>/projects" class="small text-decoration-none">Clear location</a>
            </div>
        <?php endif; ?>
        <?php if (!empty($projects)): ?>
            <div class="row">
                <?php foreach ($projects as $project):
                    $imgPath = BASE_URL . '/assets/images/placeholder/property.svg';
                    if (!empty($project['images'][0])) {
                        $img = $project['images'][0];
                        if (strpos($img, '/') === 0 || strpos($img, 'assets/') === 0 || strpos($img, 'http') === 0) {
                            $imgPath = (strpos($img, 'http') === 0) ? $img : BASE_URL . '/' . ltrim($img, '/');
                        } else {
                            $imgPath = BASE_URL . '/uploads/projects/' . $img;
                        }
                    }
                    $statusClass = match($project['status'] ?? '') {
                        'completed' => 'success',
                        'under_construction' => 'warning',
                        'planning' => 'info',
                        'delayed' => 'danger',
                        default => 'secondary',
                    };
                    $statusLabel = ucwords(str_replace('_', ' ', $project['status'] ?? 'planning'));
                ?>
                <div class="col-lg-4 col-md-6 mb-4" data-aos="fade-up">
                    <div class="card h-100 shadow-sm border-0 overflow-hidden">
                        <div class="position-relative">
                            <img src="<?= e($imgPath) ?>" class="card-img-top" alt="<?= e($project['name']) ?>"
                                 style="height: 220px; object-fit: cover;"
                                 onerror="this.src='<?= BASE_URL ?>/assets/images/placeholder/property.svg'">
                            <div class="position-absolute top-0 start-0 m-2 d-flex gap-1">
                                <span class="badge bg-<?= $statusClass ?>"><?= e($statusLabel) ?></span>
                                <?php if ($project['is_featured']): ?>
                                    <span class="badge bg-warning text-dark"><i class="fas fa-star"></i> Featured</span>
                                <?php endif; ?>
                                <?php if ($project['is_hot_deal']): ?>
                                    <span class="badge bg-danger"><i class="fas fa-fire"></i> Hot Deal</span>
                                <?php endif; ?>
                            </div>
                            <?php if ($project['project_type']): ?>
                                <div class="position-absolute top-0 end-0 m-2">
                                    <span class="badge bg-dark"><?= e(ucfirst($project['project_type'])) ?></span>
                                </div>
                            <?php endif; ?>
                        </div>
                        <div class="card-body">
                            <h2 class="card-title fw-bold mb-2 fs-5"><?= e($project['name']) ?></h2>
                            <?php if ($project['developer_name']): ?>
                                <p class="text-muted small mb-2"><i class="fas fa-building me-1"></i><?= e($project['developer_name']) ?></p>
                            <?php endif; ?>
                            <p class="text-muted small mb-2"><i class="fas fa-map-marker-alt me-1"></i><?= e($project['location'] ?: $project['address']) ?></p>
                            <?php if ($project['description']): ?>
                                <p class="card-text text-muted small"><?= e(mb_substr($project['description'], 0, 120)) ?>...</p>
                            <?php endif; ?>
                            <?php if ($project['price_range_min'] > 0 || $project['price_range_max'] > 0): ?>
                                <div class="mb-2">
                                    <span class="fw-bold text-primary fs-5">
                                        ₹<?= number_format($project['price_range_min'] / 100000, 1) ?>L
                                    </span>
                                    <?php if ($project['price_range_max'] > $project['price_range_min']): ?>
                                        <span class="text-muted"> - ₹<?= number_format($project['price_range_max'] / 100000, 1) ?>L</span>
                                    <?php endif; ?>
                                </div>
                            <?php endif; ?>
                            <div class="d-flex flex-wrap gap-2 mb-3">
                                <?php if ($project['total_plots'] > 0): ?>
                                    <small class="text-muted"><i class="fas fa-map me-1"></i><?= $project['total_plots'] ?> plots</small>
                                <?php endif; ?>
                                <?php if ($project['available_plots'] > 0): ?>
                                    <small class="text-success"><i class="fas fa-check-circle me-1"></i><?= $project['available_plots'] ?> available</small>
                                <?php endif; ?>
                                <?php if (!empty($project['rera_number']) && substr((string)$project['rera_number'], 0, 7) !== 'PENDING'): ?>
                                    <small class="text-info"><i class="fas fa-certificate me-1"></i>RERA</small>
                                <?php endif; ?>
                            </div>
                            <?php if (!empty($project['amenities'])): ?>
                                <div class="mb-3">
                                    <?php foreach (array_slice($project['amenities'], 0, 4) as $amenity): ?>
                                        <span class="badge bg-light text-dark me-1 mb-1"><?= e($amenity) ?></span>
                                    <?php endforeach; ?>
                                    <?php if (count($project['amenities']) > 4): ?>
                                        <span class="badge bg-light text-muted">+<?= count($project['amenities']) - 4 ?> more</span>
                                    <?php endif; ?>
                                </div>
                            <?php endif; ?>
                        </div>
                        <div class="card-footer bg-white border-top-0 d-flex justify-content-between align-items-center">
                            <?php if ($project['completion_date']): ?>
                                <small class="text-muted"><i class="fas fa-calendar me-1"></i><?= e($project['completion_date']) ?></small>
                            <?php endif; ?>
                            <div class="d-flex gap-2 ms-auto">
                                <?php if (!empty($project['colony_slug'])): ?>
                                    <a href="<?= BASE_URL ?>/colony/<?= e($project['colony_slug']) ?>/plots" class="btn btn-sm btn-outline-success">
                                        View Plots
                                    </a>
                                <?php endif; ?>
                                <a href="<?= BASE_URL ?>/projects/<?= e($project['slug']) ?>" class="btn btn-sm btn-primary">
                                    View Details <i class="fas fa-arrow-right ms-1"></i>
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="text-center py-5">
                <i class="fas fa-building fa-4x text-muted mb-4"></i>
                <h2 class="text-muted fs-4">No Projects Available</h2>
                <p class="text-muted">We are currently developing new projects. Check back soon!</p>
                <a href="<?= BASE_URL ?>/colonies" class="btn btn-primary mt-3">
                    <i class="fas fa-map me-2"></i>Explore Our Colonies
                </a>
            </div>
        <?php endif; ?>
    </div>
</section>

<!-- Active Plotted Colonies -->
<?php if (!empty($active_colonies)): ?>
<section class="py-5 bg-light" id="active-colonies">
    <div class="container">
        <div class="text-center mb-4">
            <h2 class="fw-bold">Our Active Plotted Colonies</h2>
            <p class="text-muted mb-0">Explore live plot availability, dimensions, and 36-month 0% EMI options across all colonies.</p>
        </div>
        <div class="row g-4">
            <?php foreach ($active_colonies as $col):
                $colImg = $col['image_path'] ?? '';
                if (empty($colImg)) {
                    if (stripos($col['name'], 'Raghunath') !== false) $colImg = 'assets/images/projects/gorakhpur/raghunath-nagri-site-photo.jpg';
                    elseif (stripos($col['name'], 'Braj') !== false) $colImg = 'assets/images/projects/gorakhpur/braj-radha-nagri.jpg';
                    elseif (stripos($col['name'], 'Budh') !== false) $colImg = 'assets/images/projects/kushinagar/budh-bihar.jpg';
                    else $colImg = 'assets/images/projects/gorakhpur/suryoday.jpg';
                }
                $colImgUrl = (strpos($colImg, 'http') === 0) ? $colImg : (BASE_URL . '/' . ltrim($colImg, '/'));
            ?>
            <div class="col-md-6 col-lg-4">
                <div class="card h-100 shadow-sm border-0 overflow-hidden">
                    <img src="<?= e($colImgUrl) ?>" alt="<?= e($col['name']) ?>" class="card-img-top" style="height:200px;object-fit:cover;" onerror="this.onerror=null;this.src='<?= BASE_URL ?>/assets/images/placeholder/property.svg'">
                    <div class="card-body d-flex flex-column">
                        <h3 class="fs-5 fw-bold mb-1"><?= e($col['name']) ?></h3>
                        <p class="small text-muted mb-2"><i class="fas fa-map-marker-alt me-1 text-primary"></i><?= e($col['district_name'] ?? 'Gorakhpur') ?></p>
                        <p class="small text-muted flex-grow-1"><?= e(mb_substr($col['description'] ?? 'Clear-title residential & commercial plots.', 0, 110)) ?></p>
                        <div class="d-flex justify-content-between align-items-center pt-2 border-top">
                            <span class="badge bg-success-subtle text-success"><?= (int)($col['available_plots'] ?? 0) ?> Available Plots</span>
                            <a href="<?= BASE_URL ?>/colony/<?= e($col['slug']) ?>/plots" class="btn btn-sm btn-primary">
                                View Plots <i class="fas fa-arrow-right ms-1"></i>
                            </a>
                        </div>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>
<?php endif; ?>

<!-- CTA Section -->
<section class="py-5" style="background: linear-gradient(135deg, #0f172a 0%, #1e3a5f 100%);">
    <div class="container text-center">
        <h2 class="text-white fw-bold mb-3">Interested in Our Projects?</h2>
        <p class="text-white-50 mb-4">Get in touch with our team for site visits, pricing, and booking details.</p>
        <div class="d-flex justify-content-center gap-3 flex-wrap">
            <a href="tel:<?= e($phoneRaw) ?>" class="btn btn-warning btn-lg px-4">
                <i class="fas fa-phone me-2"></i>Call Now
            </a>
            <a href="<?= BASE_URL ?>/contact" class="btn btn-outline-light btn-lg px-4">
                <i class="fas fa-envelope me-2"></i>Contact Us
            </a>
        </div>
    </div>
</section>
