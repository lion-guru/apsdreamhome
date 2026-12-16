<?php
$page_title = $page_title ?? 'Edit Listing';
$base = defined('BASE_URL') ? BASE_URL : '';
$listing = $listing ?? [];
$colonies = $colonies ?? [];
$images = $images ?? [];
$meta = json_decode((string) ($listing['metadata'] ?? ''), true);
$colonyId = (int) ($meta['colony_id'] ?? 0);
$success = $_SESSION['success'] ?? ($_SESSION['flash_success'] ?? null);
$error = $_SESSION['error'] ?? ($_SESSION['flash_error'] ?? null);
unset($_SESSION['success'], $_SESSION['error'], $_SESSION['flash_success'], $_SESSION['flash_error']);
$val = static function ($k, $d = '') use ($listing) { return htmlspecialchars((string)($listing[$k] ?? $d)); };
?>
<div class="container-fluid px-3 py-3">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h5 class="m-0 fw-bold"><i class="fas fa-pen me-2 text-primary"></i>Edit Listing</h5>
        <a href="<?= $base ?>/user/properties" class="btn btn-outline-secondary btn-sm"><i class="fas fa-arrow-left me-1"></i>My Properties</a>
    </div>
    <p class="text-muted small mb-3">Saving sends this listing back to <strong>pending</strong> for review. Photos are kept unless you add new ones.</p>

    <?php if (!empty($error)): ?>
        <div class="alert alert-danger alert-dismissible fade show py-2"><?= is_array($error) ? implode('<br>', array_map('htmlspecialchars', $error)) : htmlspecialchars((string)$error) ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
    <?php endif; ?>
    <?php if (!empty($success)): ?>
        <div class="alert alert-success alert-dismissible fade show py-2"><?= htmlspecialchars((string)$success) ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
    <?php endif; ?>

    <form action="<?= $base ?>/user/properties/<?= (int)($listing['id'] ?? 0) ?>/update" method="POST" enctype="multipart/form-data">
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'] ?? '') ?>">

        <div class="card mb-3"><div class="card-body">
            <h6 class="fw-bold text-success mb-3"><i class="fas fa-user me-1"></i>Contact Details</h6>
            <div class="row g-3">
                <div class="col-md-4"><label class="form-label">Name</label><input type="text" name="title" class="form-control" value="<?= $val('name') ?>"></div>
                <div class="col-md-4"><label class="form-label">Phone *</label><input type="tel" name="phone" class="form-control" required inputmode="tel" value="<?= $val('phone') ?>"></div>
                <div class="col-md-4"><label class="form-label">Email (read-only)</label><input type="email" class="form-control" readonly value="<?= $val('email') ?>" title="Email is your account contact key and cannot be changed here"></div>
            </div>
        </div></div>

        <div class="card mb-3"><div class="card-body">
            <h6 class="fw-bold text-success mb-3"><i class="fas fa-building me-1"></i>Property Details</h6>
            <div class="row g-3">
                <div class="col-md-3"><label class="form-label">Type</label>
                    <select name="property_type" class="form-select">
                        <?php foreach (['plot','house','flat','shop'] as $t): ?><option value="<?= $t ?>"<?= ($listing['property_type'] ?? '') === $t ? ' selected' : '' ?>><?= ucfirst($t) ?></option><?php endforeach; ?>
                    </select></div>
                <div class="col-md-3"><label class="form-label">Purpose</label>
                    <select name="listing_type" class="form-select">
                        <option value="sell"<?= ($listing['listing_type'] ?? '') === 'sell' ? ' selected' : '' ?>>Sell</option>
                        <option value="rent"<?= ($listing['listing_type'] ?? '') === 'rent' ? ' selected' : '' ?>>Rent</option>
                    </select></div>
                <div class="col-md-3"><label class="form-label">Price (₹) *</label><input type="text" name="price" class="form-control" required inputmode="numeric" value="<?= $val('price') ?>"></div>
                <div class="col-md-3"><label class="form-label">Area (sq.ft.) *</label><input type="text" name="area_sqft" class="form-control" required inputmode="numeric" value="<?= $val('area_sqft') ?>"></div>
                <div class="col-md-3"><label class="form-label">Bedrooms</label><input type="number" name="bedrooms" class="form-control" min="0" value="<?= $val('bedrooms', '0') ?>"></div>
                <div class="col-md-3"><label class="form-label">Bathrooms</label><input type="number" name="bathrooms" class="form-control" min="0" value="<?= $val('bathrooms', '0') ?>"></div>
                <div class="col-md-3"><label class="form-label">Colony</label>
                    <select name="colony_id" class="form-select">
                        <option value="">— Keep current —</option>
                        <?php foreach ($colonies as $c): ?><option value="<?= (int)$c['id'] ?>"<?= $colonyId === (int)$c['id'] ? ' selected' : '' ?>><?= htmlspecialchars((string)$c['name']) ?></option><?php endforeach; ?>
                    </select></div>
                <div class="col-md-3"><label class="form-label">City</label><input type="text" name="city" class="form-control" value="<?= $val('city_name', (string)($listing['location'] ?? '')) ?>"></div>
                <div class="col-md-6"><label class="form-label">Pincode</label><input type="text" name="pincode" class="form-control" inputmode="numeric" maxlength="6" value="<?= $val('pincode') ?>"></div>
                <div class="col-12"><label class="form-label">Address</label><input type="text" name="address" class="form-control" value="<?= $val('address') ?>"></div>
                <div class="col-12"><label class="form-label">Description</label><textarea name="description" class="form-control" rows="3"><?= $val('description') ?></textarea></div>
                <div class="col-12"><label class="form-label">Add Photos (existing kept)</label><input type="file" name="property_images[]" class="form-control" accept="image/jpeg,image/png,image/webp" multiple></div>
            </div>
            <?php if ($images): ?>
                <div class="mt-3 d-flex flex-wrap gap-2">
                    <?php foreach ($images as $img): ?><img src="<?= $base ?><?= htmlspecialchars((string)$img) ?>" alt="" style="width:96px;height:96px;object-fit:cover;border-radius:8px"><?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div></div>

        <button type="submit" class="btn btn-primary"><i class="fas fa-save me-1"></i>Save &amp; Resubmit</button>
    </form>

    <form action="<?= $base ?>/user/properties/<?= (int)($listing['id'] ?? 0) ?>/resubmit" method="POST" class="mt-2">
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'] ?? '') ?>">
        <button type="submit" class="btn btn-outline-secondary btn-sm"><i class="fas fa-paper-plane me-1"></i>Resubmit Without Changes</button>
    </form>
</div>
