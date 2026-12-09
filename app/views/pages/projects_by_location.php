<?php if (!isset($sc)) { $sc = function($k, $d='') { return $GLOBALS['_site_settings_cache'][$k] ?? $d; }; }$phoneRaw = preg_replace('/[^0-9]/', '', $sc('contact_whatsapp', '919277121112')); $phoneDisplay = $sc('contact_phone', '<?= $phoneDisplay ?>'); ?>
<?php
/**
 * Projects by Location Page
 */
$projects = $projects ?? [];
$location = $location ?? '';
$locationName = ucfirst($location);
?>
<!-- Hero Section -->
<section class="py-5 text-white">
    <div class="container text-center py-5">
        <h1 class="display-4 fw-bold mb-3"><i class="fas fa-map-marker-alt me-3"></i><?php echo e($locationName); ?> <?= __('projects_location_hero') ?></h1>
        <p class="lead"><?= __('projects_location_explore') ?> <?php echo e($locationName); ?></p>
    </div>
</section>

<!-- Projects Grid -->
<section class="py-5">
    <div class="container">
        <?php if (!empty($projects)): ?>
            <div class="row">
                <?php foreach ($projects as $project):
                    $colonySlugMap = [
                        'Suryoday Colony' => 'suryoday-colony',
                        'Raghunath Nagri' => 'raghunath-nagri-motiram',
                        'Braj Radha Nagri' => 'braj-radha-nagri',
                        'Budh Bihar Colony' => 'budh-bihar-colony',
                    ];
                    $slug = $colonySlugMap[$project->site_name] ?? strtolower(preg_replace('/[^a-zA-Z0-9]+/', '-', $project->site_name));
                    $imgPath = '/assets/images/placeholder/property.svg';
                    if (stripos($project->site_name, 'Suryoday') !== false) {
                        $imgPath = '/assets/images/projects/gorakhpur/suryoday.jpg';
                    } elseif (stripos($project->site_name, 'Raghunath') !== false) {
                        $imgPath = '/assets/images/projects/gorakhpur/raghunath-nagri-site-photo.jpg';
                    } elseif (stripos($project->site_name, 'Braj') !== false || stripos($project->site_name, 'Radha') !== false) {
                        $imgPath = '/assets/images/projects/lucknow/braj-radha-nagri.jpg';
                    } elseif (stripos($project->site_name, 'Budh') !== false) {
                        $imgPath = '/assets/images/projects/kushinagar/budh-bihar.jpg';
                    } elseif (stripos($project->site_name, 'Awadhpuri') !== false) {
                        $imgPath = '/assets/images/projects/lucknow/awadhpuri.jpg';
                    } elseif (stripos($project->site_name, 'Ganga') !== false) {
                        $imgPath = '/assets/images/projects/varanasi/ganga-nagri.jpg';
                    }
                    $detailUrl = in_array($slug, ['suryoday-colony','raghunath-nagri-motiram','braj-radha-nagri','budh-bihar-colony','motiram-jhangha-road'])
                        ? BASE_URL . '/colony/' . $slug
                        : BASE_URL . '/colonies';
                ?>
                <div class="col-lg-4 col-md-6 mb-4">
                    <div class="card h-100 shadow-sm border-0 overflow-hidden">
                        <div class="position-relative">
                            <img src="<?= BASE_URL . $imgPath ?>" class="w-100 h-100 img-fluid" alt="<?php echo htmlspecialchars($project->site_name); ?>" onerror="this.src='<?php echo BASE_URL; ?>/assets/images/placeholder/property.svg'">
                            <div class="position-absolute top-0 start-0 m-2">
                                <span class="badge bg-<?php echo $project->status === 'active' ? 'success' : 'primary'; ?>">
                                    <?php echo $project->status === 'active' ? __('colony_available') : __('projects_completed'); ?>
                                </span>
                            </div>
                        </div>
                        <div class="card-body aps-cp-card-body">
                            <h5 class="card-title fw-bold"><?php echo htmlspecialchars($project->site_name); ?></h5>
                            <p class="text-muted small mb-2">
                                <i class="fas fa-map-marker-alt me-1"></i>
                                <?php echo htmlspecialchars(($project->location ?? '') . ', ' . ($project->district ?? '')); ?>
                            </p>
                            <?php if (!empty($project->total_area)): ?>
                                <p class="small text-primary mb-2">
                                    <i class="fas fa-expand me-1"></i> <?php echo htmlspecialchars($project->total_area); ?> Acres
                                </p>
                            <?php endif; ?>
                            <?php if (!empty($project->description)): ?>
                                <p class="card-text small text-muted"><?php echo htmlspecialchars(substr($project->description, 0, 100)); ?>...</p>
                            <?php endif; ?>
                            <div class="d-flex gap-2 mt-3">
                                <a href="<?php echo $detailUrl; ?>" class="btn btn-primary btn-sm flex-grow-1">
                                    <i class="fas fa-eye me-1"></i><?= __('featured_view_details') ?>
                                </a>
                                <a href="https://wa.me/<?= $phoneRaw ?>?text=Hi, I'm interested in <?php echo urlencode($project->site_name); ?>" target="_blank" class="btn btn-success btn-sm" aria-label="WhatsApp enquiry">
                                    <i class="fab fa-whatsapp" aria-hidden="true"></i>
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
                <h3 class="text-muted"><?= __('projects_location_empty') ?> <?php echo e($locationName); ?></h3>
                <p class="text-muted"><?= __('projects_location_empty_desc') ?></p>
                <a href="<?php echo BASE_URL; ?>/company/projects" class="btn btn-primary"><?= __('projects_location_view_all') ?></a>
            </div>
        <?php endif; ?>
    </div>
</section>

<!-- Other Locations -->
<section class="py-5 bg-light">
    <div class="container">
        <h4 class="mb-4 text-center"><?= __('projects_other_locations') ?></h4>
        <div class="row justify-content-center">
            <div class="col-auto">
                <div class="d-flex gap-2 flex-wrap justify-content-center">
                    <a href="<?php echo BASE_URL; ?>/projects/gorakhpur" class="btn btn-outline-primary <?php echo $location === 'gorakhpur' ? 'active' : ''; ?>">Gorakhpur</a>
                    <a href="<?php echo BASE_URL; ?>/projects/lucknow" class="btn btn-outline-primary <?php echo $location === 'lucknow' ? 'active' : ''; ?>">Lucknow</a>
                    <a href="<?php echo BASE_URL; ?>/projects/kushinagar" class="btn btn-outline-primary <?php echo $location === 'kushinagar' ? 'active' : ''; ?>">Kushinagar</a>
                    <a href="<?php echo BASE_URL; ?>/projects/varanasi" class="btn btn-outline-primary <?php echo $location === 'varanasi' ? 'active' : ''; ?>">Varanasi</a>
                    <a href="<?php echo BASE_URL; ?>/company/projects" class="btn btn-primary"><?= __('projects_view_all') ?></a>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- CTA -->
<section class="py-5 text-center text-white">
    <div class="container">
        <h3><?= __('projects_location_interested') ?> <?php echo e($locationName); ?> <?= __('projects_location_properties') ?></h3>
        <p class="mb-4"><?= __('projects_location_cta_desc') ?></p>
        <div class="d-flex justify-content-center gap-3 flex-wrap">
            <a href="tel:<?= $phoneRaw ?>" class="btn btn-warning btn-lg">
                <i class="fas fa-phone me-2"></i><?= __('project_call_now') ?>
            </a>
            <a href="https://wa.me/919277121112" target="_blank" class="btn btn-success btn-lg">
                <i class="fab fa-whatsapp me-2"></i><?= __('contact_whatsapp') ?>
            </a>
        </div>
    </div>
</section>
