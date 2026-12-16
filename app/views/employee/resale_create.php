<?php
$page_title = $page_title ?? 'Post Owner Property';
$base = defined('BASE_URL') ? BASE_URL : '';
$colonies = $colonies ?? [];
$success = $_SESSION['success'] ?? ($_SESSION['flash_success'] ?? null);
$error = $_SESSION['error'] ?? ($_SESSION['flash_error'] ?? null);
unset($_SESSION['success'], $_SESSION['error'], $_SESSION['flash_success'], $_SESSION['flash_error']);
?>
<div class="container-fluid px-3 py-3">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h5 class="m-0 fw-bold"><i class="fas fa-plus-circle me-2 text-primary"></i>Post Owner Property (Resale)</h5>
        <a href="<?= $base ?>/employee/user-properties" class="btn btn-outline-secondary btn-sm"><i class="fas fa-arrow-left me-1"></i>Moderation List</a>
    </div>
    <p class="text-muted small mb-3">Fill the owner's details for a walk-in listing. The property goes to <strong>pending</strong> for review — it is not published automatically.</p>

    <?php if (!empty($success)): ?>
        <div class="alert alert-success alert-dismissible fade show py-2"><?= htmlspecialchars((string)$success) ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
    <?php endif; ?>
    <?php if (!empty($error)): ?>
        <div class="alert alert-danger alert-dismissible fade show py-2"><?= htmlspecialchars(is_array($error) ? implode('<br>', array_map('htmlspecialchars', $error)) : (string)$error) ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
    <?php endif; ?>

    <form action="<?= $base ?>/employee/resale/store" method="POST" enctype="multipart/form-data">
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'] ?? '') ?>">

        <div class="card mb-3"><div class="card-body">
            <h6 class="fw-bold text-success mb-3"><i class="fas fa-user me-1"></i>Owner Details (required)</h6>
            <div class="row g-3">
                <div class="col-md-4"><label class="form-label">Owner Name *</label><input type="text" name="owner_name" class="form-control" required placeholder="Full name"></div>
                <div class="col-md-4"><label class="form-label">Owner Phone *</label><input type="tel" name="owner_phone" class="form-control" required inputmode="tel" placeholder="10-digit mobile"></div>
                <div class="col-md-4"><label class="form-label">Owner Email</label><input type="email" name="owner_email" class="form-control" placeholder="optional"></div>
            </div>
        </div></div>

        <div class="card mb-3"><div class="card-body">
            <h6 class="fw-bold text-success mb-3"><i class="fas fa-building me-1"></i>Property Details</h6>
            <div class="row g-3">
                <div class="col-md-6"><label class="form-label">Property Title *</label><input type="text" name="title" class="form-control" placeholder="e.g. 3BHK House in Civil Lines"></div>
                <div class="col-md-3"><label class="form-label">Type</label>
                    <select name="property_type" class="form-select"><option value="plot">Plot</option><option value="house">House</option><option value="flat">Flat</option><option value="shop">Shop</option></select></div>
                <div class="col-md-3"><label class="form-label">Purpose</label>
                    <select name="listing_type" class="form-select"><option value="sell">Sell</option><option value="rent">Rent</option></select></div>
                <div class="col-md-4"><label class="form-label">Price (₹) *</label><input type="text" name="price" class="form-control" required inputmode="numeric" placeholder="e.g. 25,00,000"></div>
                <div class="col-md-4"><label class="form-label">Area (sq.ft.) *</label><input type="text" name="area_sqft" class="form-control" required inputmode="numeric" placeholder="e.g. 1000"></div>
                <div class="col-md-2"><label class="form-label">Bedrooms</label><input type="number" name="bedrooms" class="form-control" min="0" value="0"></div>
                <div class="col-md-2"><label class="form-label">Bathrooms</label><input type="number" name="bathrooms" class="form-control" min="0" value="0"></div>
                <div class="col-md-4"><label class="form-label">Colony *</label>
                    <select name="colony_id" class="form-select" required>
                        <option value="">— Select colony —</option>
                        <?php foreach ($colonies as $c): ?><option value="<?= (int)$c['id'] ?>"><?= htmlspecialchars((string)$c['name']) ?></option><?php endforeach; ?>
                    </select></div>
                <div class="col-md-4"><label class="form-label">City</label><input type="text" name="city" class="form-control" placeholder="e.g. Gorakhpur"></div>
                <div class="col-md-4"><label class="form-label">Pincode</label><input type="text" name="pincode" class="form-control" inputmode="numeric" maxlength="6"></div>
                <div class="col-12"><label class="form-label">Address</label><input type="text" name="address" class="form-control" placeholder="Street / landmark"></div>
                <div class="col-12"><label class="form-label">Description</label><textarea name="description" class="form-control" rows="3"></textarea></div>
                <div class="col-12"><label class="form-label">Photos (max 5MB each)</label><input type="file" name="property_images[]" class="form-control" accept="image/jpeg,image/png,image/webp" multiple></div>
            </div>
        </div></div>

        <button type="submit" class="btn btn-primary"><i class="fas fa-paper-plane me-1"></i>Submit for Review</button>
    </form>
</div>
