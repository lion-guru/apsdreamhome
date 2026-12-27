<?php
$page_title = $page_title ?? __('assoc_ap_title', [], 'Add Property');
$base = defined('BASE_URL') ? BASE_URL : '';
$states = $states ?? [];
$success = $_SESSION['flash_success'] ?? null;
$error = $_SESSION['flash_error'] ?? null;
unset($_SESSION['flash_success'], $_SESSION['flash_error']);
?>

<style>
    .prop-form .form-label { font-weight: 600; font-size: 0.85rem; color: #374151; margin-bottom: 4px; }
    .prop-form .form-control, .prop-form .form-select { border-radius: 10px; border: 1.5px solid #d1d5db; padding: 10px 14px; font-size: 0.95rem; }
    .prop-form .form-control:focus, .prop-form .form-select:focus { border-color: #6366f1; box-shadow: 0 0 0 3px rgba(99,102,241,0.15); }
    .prop-section { background: #fff; border-radius: 14px; padding: 20px; margin-bottom: 16px; box-shadow: 0 1px 4px rgba(0,0,0,0.06); border: 1px solid #e5e7eb; }
    .prop-section h6 { font-weight: 700; color: #0d9488; margin-bottom: 14px; font-size: 0.95rem; }
    .type-selector { display: grid; grid-template-columns: repeat(3, 1fr); gap: 8px; }
    .type-option { text-align: center; padding: 12px 8px; border: 2px solid #e5e7eb; border-radius: 10px; cursor: pointer; transition: all 0.2s; background: #fff; }
    .type-option input { display: none; }
    .type-option.active { border-color: #6366f1; background: #eef2ff; }
    .type-option i { font-size: 1.5rem; display: block; margin-bottom: 4px; }
    .type-option span { font-size: 0.75rem; font-weight: 600; }
    .photo-upload-zone { border: 2px dashed #c7d2fe; border-radius: 14px; padding: 30px 20px; text-align: center; background: #f5f3ff; cursor: pointer; position: relative; }
    .photo-upload-zone input[type="file"] { position: absolute; inset: 0; opacity: 0; cursor: pointer; }
    .photo-upload-zone i { font-size: 2rem; color: #6366f1; margin-bottom: 8px; }
    .quick-price { display: flex; gap: 6px; flex-wrap: wrap; margin-top: 8px; }
    .quick-price button { padding: 4px 12px; border: 1.5px solid #d1d5db; border-radius: 20px; background: #fff; font-size: 0.75rem; font-weight: 600; cursor: pointer; }
    .quick-price button:hover { border-color: #6366f1; color: #6366f1; }
    @media (max-width: 576px) { .type-selector { grid-template-columns: repeat(2, 1fr); } }
</style>

<div class="container-fluid px-3 py-3">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h5 class="m-0 fw-bold"><i class="fas fa-plus-circle me-2 text-primary"></i><?= __('assoc_ap_title', [], 'Add Property') ?></h5>
        <a href="<?= $base ?>/associate/properties" class="btn btn-outline-secondary btn-sm"><i class="fas fa-arrow-left me-1"></i><?= __('assoc_ap_my_properties', [], 'My Properties') ?></a>
    </div>

    <?php if (!empty($success)): ?>
        <div class="alert alert-success alert-dismissible fade show py-2"><i class="fas fa-check-circle me-2"></i><?= is_array($success) ? implode('<br>', array_map('htmlspecialchars', $success)) : htmlspecialchars((string)$success) ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
    <?php endif; ?>
    <?php if (!empty($error)): ?>
        <div class="alert alert-danger alert-dismissible fade show py-2"><i class="fas fa-exclamation-circle me-2"></i><?= is_array($error) ? implode('<br>', array_map('htmlspecialchars', $error)) : htmlspecialchars((string)$error) ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
    <?php endif; ?>

    <form action="<?= $base ?>/associate/add-property" method="POST" enctype="multipart/form-data" class="prop-form">
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'] ?? '') ?>">

        <div class="prop-section">
            <h6><i class="fas fa-building"></i><?= __('assoc_ap_property_type', [], 'Property Type') ?></h6>
            <div class="type-selector" id="typeSelector">
                <label class="type-option active" data-value="plot"><input aria-label="Property type" type="radio" name="property_type" value="plot" checked><i class="fas fa-map text-success"></i><span><?= __('assoc_ap_type_plot', [], 'Plot') ?></span></label>
                <label class="type-option" data-value="house"><input aria-label="Property type" type="radio" name="property_type" value="house"><i class="fas fa-home text-primary"></i><span><?= __('assoc_ap_type_house', [], 'House') ?></span></label>
                <label class="type-option" data-value="flat"><input aria-label="Property type" type="radio" name="property_type" value="flat"><i class="fas fa-building text-info"></i><span><?= __('assoc_ap_type_flat', [], 'Flat') ?></span></label>
                <label class="type-option" data-value="shop"><input aria-label="Property type" type="radio" name="property_type" value="shop"><i class="fas fa-store text-warning"></i><span><?= __('assoc_ap_type_shop', [], 'Shop') ?></span></label>
            </div>
        </div>

        <div class="prop-section">
            <h6><i class="fas fa-tag"></i><?= __('assoc_ap_purpose', [], 'Purpose') ?></h6>
            <div class="d-flex gap-3">
                <div class="form-check flex-fill"><input aria-label="Listing type" class="form-check-input" type="radio" name="listing_type" value="sell" id="sell" checked><label class="form-check-label fw-bold" for="sell"><i class="fas fa-indian-rupee-sign text-success me-1"></i><?= __('assoc_ap_sell', [], 'Sell') ?></label></div>
                <div class="form-check flex-fill"><input aria-label="Listing type" class="form-check-input" type="radio" name="listing_type" value="rent" id="rent"><label class="form-check-label fw-bold" for="rent"><i class="fas fa-key text-primary me-1"></i><?= __('assoc_ap_rent', [], 'Rent') ?></label></div>
            </div>
        </div>

        <div class="prop-section">
            <h6><i class="fas fa-info-circle"></i><?= __('assoc_ap_details', [], 'Details') ?></h6>
            <div class="mb-3">
                <label class="form-label"><?= __('assoc_ap_title_label', [], 'Property Title') ?> *</label>
                <input aria-label="Title" type="text" name="title" class="form-control" placeholder="<?= __('assoc_ap_title_placeholder', [], 'e.g. 3BHK House in Civil Lines') ?>" required>
            </div>
            <div class="row g-3">
                <div class="col-8">
                    <label class="form-label"><?= __('assoc_ap_price', [], 'Price (₹)') ?> *</label>
                    <input aria-label="Price" type="text" name="price" id="price" class="form-control" placeholder="<?= __('assoc_ap_price_placeholder', [], 'e.g. 25,00,000') ?>" required inputmode="numeric">
                </div>
                <div class="col-4">
                    <label class="form-label"><?= __('assoc_ap_area', [], 'Area (sq.ft.)') ?></label>
                    <input aria-label="Area" type="text" name="area_sqft" class="form-control" placeholder="<?= __('assoc_ap_area_placeholder', [], 'e.g. 1000') ?>" inputmode="numeric" required>
                </div>
            </div>
            <div class="quick-price">
                <button type="button" onclick="document.getElementById('price').value='10,00,000'">10L</button>
                <button type="button" onclick="document.getElementById('price').value='20,00,000'">20L</button>
                <button type="button" onclick="document.getElementById('price').value='35,00,000'">35L</button>
                <button type="button" onclick="document.getElementById('price').value='50,00,000'">50L</button>
                <button type="button" onclick="document.getElementById('price').value='75,00,000'">75L</button>
                <button type="button" onclick="document.getElementById('price').value='1,00,00,000'">1 Cr</button>
            </div>
        </div>

        <div class="prop-section">
            <h6><i class="fas fa-map-marker-alt"></i><?= __('assoc_ap_location', [], 'Location') ?></h6>
            <div class="row g-3">
                <div class="col-6">
                    <label class="form-label"><?= __('assoc_ap_state', [], 'State') ?></label>
                    <select aria-label="State id" name="state_id" class="form-select">
                        <option value=""><?= __('assoc_ap_select', [], 'Select') ?></option>
                        <?php foreach ($states as $s): ?>
                            <option value="<?= $s['id'] ?>"><?= htmlspecialchars($s['name'] ?? '') ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-6">
                    <label class="form-label"><?= __('assoc_ap_city', [], 'City/Location') ?> *</label>
                    <input aria-label="Location" type="text" name="city" class="form-control" placeholder="<?= __('assoc_ap_city_placeholder', [], 'e.g. Gorakhpur') ?>" required>
                </div>
            </div>
            <div class="mt-3">
                <label class="form-label"><?= __('assoc_ap_address', [], 'Full Address') ?></label>
                <textarea aria-label="Address" name="address" class="form-control" rows="2" placeholder="<?= __('assoc_ap_address_placeholder', [], 'Plot no, street, landmark...') ?>"></textarea>
            </div>
            <div class="mt-3">
                <label class="form-label">Colony *</label>
                <select aria-label="Colony" name="colony_id" class="form-select" required>
                    <option value="">Select colony</option>
                    <?php foreach (($colonies ?? []) as $c): ?>
                        <option value="<?= (int)($c['id'] ?? 0) ?>"><?= htmlspecialchars($c['name'] ?? '') ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>

        <div class="prop-section">
            <h6><i class="fas fa-align-left"></i><?= __('assoc_ap_description', [], 'Description') ?></h6>
            <textarea aria-label="Description" name="description" class="form-control" rows="3" placeholder="<?= __('assoc_ap_desc_placeholder', [], 'Plot size, road width, nearby landmarks, features...') ?>"></textarea>
        </div>

        <div class="prop-section">
            <h6><i class="fas fa-user"></i>Property Owner Details</h6>
            <div class="row g-3">
                <div class="col-md-4">
                    <label class="form-label">Owner Name *</label>
                    <input aria-label="Owner name" type="text" name="owner_name" class="form-control" placeholder="e.g. Ramesh Gupta" required>
                </div>
                <div class="col-md-4">
                    <label class="form-label">Owner Phone *</label>
                    <input aria-label="Owner phone" type="tel" name="owner_phone" class="form-control" placeholder="10-digit mobile" inputmode="numeric" required>
                </div>
                <div class="col-md-4">
                    <label class="form-label">Owner Email</label>
                    <input aria-label="Owner email" type="email" name="owner_email" class="form-control" placeholder="owner@example.com">
                </div>
            </div>
            <div class="text-muted small mt-2">You are posting this property on the owner's behalf. The owner will be contacted at these details during verification.</div>
        </div>

        <div class="prop-section">
            <h6><i class="fas fa-camera"></i><?= __('assoc_ap_photo', [], 'Photo') ?></h6>
            <div class="photo-upload-zone">
                <input aria-label="Property image" type="file" name="property_images[]" accept="image/*" multiple>
                <i class="fas fa-cloud-upload-alt d-block"></i>
                <div class="fw-bold text-primary"><?= __('assoc_ap_tap_photo', [], 'Tap to Add Photo') ?></div>
                <div class="text-muted small"><?= __('assoc_ap_tap_desc', [], 'Take photo or choose from gallery') ?></div>
            </div>
        </div>

        <div class="prop-section text-center">
            <button type="submit" class="btn btn-primary btn-lg w-100 py-3">
                <i class="fas fa-paper-plane me-2"></i><?= __('assoc_ap_submit', [], 'Submit Property') ?>
            </button>
            <div class="text-muted small mt-2"><i class="fas fa-shield-alt me-1"></i><?= __('assoc_ap_verified', [], 'Verified before publishing') ?></div>
        </div>
    </form>
</div>

<script>
document.querySelectorAll('#typeSelector .type-option').forEach(opt => {
    opt.addEventListener('click', function() {
        document.querySelectorAll('#typeSelector .type-option').forEach(o => o.classList.remove('active'));
        this.classList.add('active');
        this.querySelector('input').checked = true;
    });
});
</script>
