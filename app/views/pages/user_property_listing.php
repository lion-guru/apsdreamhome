<?php
// Unified public listing for owner-posted properties (customer/associate/agent).
// Canonical table: user_properties (status verified/approved only). The legacy
// resell_properties table was merged into it on 2026-12-05 (it held 0 rows).
$properties = $properties ?? [];
$filters = $filters ?? ['q' => '', 'type' => '', 'listing_type' => '', 'sort' => 'newest'];
$typeLabels = ['plot' => 'Plot', 'house' => 'House', 'flat' => 'Flat', 'apartment' => 'Apartment', 'villa' => 'Villa', 'shop' => 'Shop', 'farmhouse' => 'Farmhouse', 'land' => 'Land'];
?>
<div class="container py-5">
    <div class="d-flex justify-content-between align-items-start flex-wrap gap-3 mb-3">
        <div>
            <h1 class="mb-1"><i class="fas fa-shield-alt text-success me-2"></i>Verified Resale Properties</h1>
            <p class="text-muted mb-0">Properties posted by owners, associates and agents — listed only after verification by the APS Dream Home team. Company colonies &amp; plots are shown separately under <a href="<?= BASE_URL ?>/plots">Plots</a>.</p>
        </div>
        <a href="<?= BASE_URL ?>/list-property" class="btn btn-primary"><i class="fas fa-plus me-1"></i>List Your Property</a>
    </div>

    <form method="GET" class="row g-2 mb-4">
        <div class="col-md-4">
            <input type="search" name="q" class="form-control" placeholder="Search name, area or city…" value="<?= htmlspecialchars($filters['q'] ?? '') ?>">
        </div>
        <div class="col-md-2">
            <select name="type" class="form-select">
                <option value="">All Types</option>
                <?php foreach ($typeLabels as $v => $label): ?>
                    <option value="<?= htmlspecialchars($v) ?>" <?= (($filters['type'] ?? '') === $v) ? 'selected' : '' ?>><?= htmlspecialchars($label) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-2">
            <select name="listing_type" class="form-select">
                <option value="">Sell / Rent</option>
                <?php foreach (['sell' => 'For Sale', 'rent' => 'For Rent', 'lease' => 'Lease'] as $v => $label): ?>
                    <option value="<?= htmlspecialchars($v) ?>" <?= (($filters['listing_type'] ?? '') === $v) ? 'selected' : '' ?>><?= htmlspecialchars($label) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-2">
            <select name="sort" class="form-select">
                <option value="newest" <?= (($filters['sort'] ?? 'newest') === 'newest') ? 'selected' : '' ?>>Newest First</option>
                <option value="price_low" <?= (($filters['sort'] ?? '') === 'price_low') ? 'selected' : '' ?>>Price: Low to High</option>
                <option value="price_high" <?= (($filters['sort'] ?? '') === 'price_high') ? 'selected' : '' ?>>Price: High to Low</option>
            </select>
        </div>
        <div class="col-md-2"><button type="submit" class="btn btn-outline-primary w-100"><i class="fas fa-search me-1"></i>Search</button></div>
    </form>

    <?php if (empty($properties)): ?>
        <div class="alert alert-info text-center py-4">
            <h5>No verified property listed here yet</h5>
            <p class="mb-3">New owner listings appear here after verification. Yours can be the first in your area.</p>
            <a href="<?= BASE_URL ?>/list-property" class="btn btn-primary">List Your Property</a>
        </div>
    <?php else: ?>
        <div class="row g-4">
            <?php foreach ($properties as $p): ?>
                <?php
                $img = trim((string)($p['image'] ?? ''));
                $imgSrc = $img !== '' ? (strpos($img, 'http') === 0 ? $img : BASE_URL . (strpos($img, '/') === 0 ? $img : '/' . $img)) : BASE_URL . '/assets/images/placeholder/property.svg';
                $meta = json_decode((string)($p['metadata'] ?? ''), true);
                $typeLabel = (is_array($meta) && (($meta['subtype'] ?? '') === 'agricultural_land'))
                    ? 'Agricultural Land (Khet)'
                    : ($typeLabels[$p['property_type'] ?? ''] ?? ucfirst((string)($p['property_type'] ?? 'Property')));
                $loc = trim(implode(', ', array_filter([$p['city_name'] ?? '', $p['district_name'] ?? '', $p['state_name'] ?? ''])));
                if ($loc === '') $loc = (string)($p['location'] ?? ($p['address'] ?? ''));
                // user_properties.name is the poster's personal name, not a
                // property title — the card headline comes from type + location.
                $cardTitle = ($typeLabel !== '' ? $typeLabel : 'Property') . ($loc !== '' ? ' in ' . $loc : '');
                ?>
                <div class="col-md-6 col-lg-4">
                    <div class="card h-100 shadow-sm">
                        <img src="<?= htmlspecialchars($imgSrc) ?>" class="card-img-top" alt="<?= htmlspecialchars($cardTitle) ?>" style="height:200px;object-fit:cover" loading="lazy">
                        <div class="card-body">
                            <div class="d-flex gap-2 mb-2">
                                <span class="badge bg-info"><?= htmlspecialchars($typeLabel) ?></span>
                                <span class="badge bg-success"><i class="fas fa-check-circle me-1"></i>Verified</span>
                                <span class="badge bg-secondary"><?= htmlspecialchars(ucfirst((string)($p['listing_type'] ?? 'sell'))) ?></span>
                            </div>
                            <h5 class="card-title"><?= htmlspecialchars($cardTitle) ?></h5>
                            <p class="text-muted small mb-2"><i class="fas fa-map-marker-alt me-1"></i><?= htmlspecialchars($loc) ?></p>
                            <p class="mb-1"><strong class="text-primary fs-5">₹<?= number_format((float)($p['price'] ?? 0)) ?></strong> <span class="text-muted small"><?= htmlspecialchars($p['price_type'] ?? '') ?></span></p>
                            <?php if (!empty($p['area_sqft'])): ?><p class="text-muted small mb-3"><i class="fas fa-ruler-combined me-1"></i><?= number_format((float)$p['area_sqft']) ?> sqft</p><?php endif; ?>
                            <a href="<?= BASE_URL ?>/listing/<?= (int)$p['id'] ?>" class="btn btn-primary w-100">View Details</a>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>
