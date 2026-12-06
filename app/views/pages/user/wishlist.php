<?php
$page_title = $page_title ?? 'My Wishlist - APS Dream Home';
$current_page = 'wishlist';
$items = $items ?? [];
?>

<div class="container py-4">
    <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
        <div>
            <h3 class="fw-bold mb-1"><i class="fas fa-heart text-danger me-2"></i>My Wishlist</h3>
            <p class="text-muted mb-0">Properties you have saved for later.</p>
        </div>
        <a href="<?= BASE_URL ?>/properties" class="btn btn-primary rounded-pill px-3 shadow-sm">
            <i class="fas fa-search me-2"></i>Browse Properties
        </a>
    </div>

    <?= \App\Helpers\SecurityHelper::csrfField() ?>

    <?php if (!$items): ?>
        <div class="card border-0 shadow-sm">
            <div class="card-body text-center py-5">
                <i class="far fa-heart fa-3x text-muted mb-3 d-block"></i>
                <h5>No saved properties yet</h5>
                <p class="text-muted">Tap the heart icon on any property to save it here.</p>
                <a href="<?= BASE_URL ?>/properties" class="btn btn-primary rounded-pill px-4">Browse Properties</a>
            </div>
        </div>
    <?php else: ?>
        <div class="row g-3" id="wishlistGrid">
            <?php foreach ($items as $it): ?>
                <?php $imgSrc = !empty($it['image']) ? $it['image'] : BASE_URL . '/assets/images/placeholder/property.svg'; ?>
                <div class="col-md-4 wishlist-card">
                    <div class="card h-100 border-0 shadow-sm">
                        <img src="<?= htmlspecialchars($imgSrc) ?>" class="card-img-top" style="height:190px;object-fit:cover" alt="<?= htmlspecialchars($it['title'] ?? 'Property') ?>" loading="lazy" onerror="this.src='<?= BASE_URL ?>/assets/images/placeholder/property.svg'">
                        <div class="card-body">
                            <h6 class="card-title mb-1">
                                <a href="<?= BASE_URL ?>/property/<?= (int)($it['id'] ?? 0) ?>" class="text-decoration-none text-dark"><?= htmlspecialchars($it['title'] ?? 'Property') ?></a>
                            </h6>
                            <div class="fw-bold text-primary mb-2">₹<?= number_format((float)($it['price'] ?? 0)) ?></div>
                            <div class="d-flex gap-2">
                                <a href="<?= BASE_URL ?>/property/<?= (int)($it['id'] ?? 0) ?>" class="btn btn-sm btn-primary flex-fill">View Details</a>
                                <button type="button" class="btn btn-sm btn-outline-danger wishlist-remove" data-id="<?= (int)($it['id'] ?? 0) ?>"><i class="fas fa-trash me-1"></i>Remove</button>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<script>
document.querySelectorAll('.wishlist-remove').forEach(function(btn) {
    btn.addEventListener('click', function() {
        var csrfInput = document.querySelector('input[name="csrf_token"]');
        var fd = new FormData();
        fd.append('csrf_token', csrfInput ? csrfInput.value : '');
        fd.append('property_id', btn.getAttribute('data-id'));
        fetch('<?= BASE_URL ?>/user/wishlist/toggle', {method: 'POST', body: fd})
            .then(function(r) { return r.json(); })
            .then(function(d) {
                if (d && d.success && !d.wishlisted) {
                    var card = btn.closest('.wishlist-card');
                    if (card) { card.remove(); }
                    if (!document.querySelector('.wishlist-card')) { location.reload(); }
                } else {
                    alert((d && d.message) || 'Could not remove this property.');
                }
            })
            .catch(function() {});
    });
});
</script>
