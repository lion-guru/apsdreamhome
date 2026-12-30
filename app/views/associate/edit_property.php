<?php
$page_title = __('assoc_ep_title', [], 'Edit Property');
$property = $property ?? [];
$states = $states ?? [];
$__meta = json_decode((string)($property['metadata'] ?? ''), true);
$__colonyId = (int)($property['colony_id'] ?? (is_array($__meta) ? ($__meta['colony_id'] ?? 0) : 0));
$colonies = $colonies ?? [];
?>
<div class="container-fluid px-4 py-3">
    <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
        <div>
            <h4 class="mb-1"><i class="fas fa-edit text-primary me-2"></i><?= __('assoc_ep_title', [], 'Edit Property') ?></h4>
            <small class="text-muted"><?= __('assoc_ep_subtitle', [], 'Update your property listing details') ?></small>
        </div>
        <a href="<?= BASE_URL ?>/associate/properties" class="btn btn-outline-secondary btn-sm">
            <i class="fas fa-arrow-left me-1"></i><?= __('assoc_ep_back', [], 'Back to Properties') ?>
        </a>
    </div>

    <?php if (!empty($success)): ?>
        <div class="alert alert-success alert-dismissible fade show">
            <i class="fas fa-check-circle me-2"></i><?= is_array($success) ? implode('<br>', array_map('htmlspecialchars', $success)) : htmlspecialchars((string)$success) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>
    <?php if (!empty($error)): ?>
        <div class="alert alert-danger alert-dismissible fade show">
            <i class="fas fa-exclamation-circle me-2"></i><?= is_array($error) ? implode('<br>', array_map('htmlspecialchars', $error)) : htmlspecialchars((string)$error) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <div class="card border-0 shadow-sm">
        <div class="card-body p-4">
            <form action="<?= BASE_URL ?>/associate/properties/update/<?= (int)$property['id'] ?>" method="POST" enctype="multipart/form-data">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'] ?? '') ?>">

                <div class="row g-3">
                    <div class="col-md-8">
                        <label class="form-label fw-bold"><?= __('assoc_ep_title_label', [], 'Property Title') ?> *</label>
                        <input aria-label="Title" type="text" name="title" class="form-control" value="<?= htmlspecialchars(property_title($property)) ?>" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-bold"><?= __('assoc_ep_type', [], 'Property Type') ?> *</label>
                        <select aria-label="Property type" name="property_type" class="form-select" required>
                            <?php
                            // user_properties.property_type ENUM: plot|house|flat|shop|farmhouse|land|apartment|villa.
                            // The old options (residential_plot/commercial_plot/other) are NOT in the ENUM, so
                            // under STRICT_TRANS_TABLES the save threw "Data truncated" (raw leak, edit lost).
                            $typeOptions = [
                                'plot' => __('assoc_ap_type_plot', [], 'Plot'),
                                'house' => __('assoc_ap_type_house', [], 'House'),
                                'flat' => __('assoc_ap_type_flat', [], 'Flat'),
                                'shop' => __('assoc_ap_type_shop', [], 'Shop'),
                                'farmhouse' => __('assoc_ap_type_farmhouse', [], 'Farmhouse'),
                                'land' => __('assoc_ap_type_land', [], 'Land'),
                                'apartment' => __('assoc_ap_type_apartment', [], 'Apartment'),
                                'villa' => __('assoc_ap_type_villa', [], 'Villa'),
                            ];
                            $currentType = (string)($property['property_type'] ?? '');
                            if (!isset($typeOptions[$currentType])) {
                                $currentType = 'plot'; // legacy/empty value -> ENUM-safe default
                            }
                            foreach ($typeOptions as $val => $label): ?>
                                <option value="<?= e($val ?? '') ?>" <?= $currentType === $val ? 'selected' : '' ?>><?= e($label ?? '') ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-bold"><?= __('assoc_ep_listing_type', [], 'Listing Type') ?> *</label>
                        <select aria-label="Listing type" name="listing_type" class="form-select" required>
                            <option value="sell" <?= ($property['listing_type'] ?? '') === 'sell' ? 'selected' : '' ?>><?= __('assoc_ep_sell', [], 'Sell') ?></option>
                            <option value="rent" <?= ($property['listing_type'] ?? '') === 'rent' ? 'selected' : '' ?>><?= __('assoc_ep_rent', [], 'Rent') ?></option>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-bold"><?= __('assoc_ep_price', [], 'Price (₹)') ?> *</label>
                        <input aria-label="Price" type="number" name="price" class="form-control" value="<?= (int)($property['price'] ?? 0) ?>" min="1" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-bold"><?= __('assoc_ep_area', [], 'Area (sq ft)') ?></label>
                        <input aria-label="Area" type="number" name="area_sqft" class="form-control" value="<?= (int)($property['area_sqft'] ?? 0) ?>" min="0" required>
                    </div>
                    <div class="col-md-8">
                        <label class="form-label fw-bold"><?= __('assoc_ep_address', [], 'Full Address') ?></label>
                        <input aria-label="Address" type="text" name="address" class="form-control" value="<?= htmlspecialchars($property['address'] ?? '') ?>">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-bold"><?= __('assoc_ep_city', [], 'City') ?> *</label>
                        <input aria-label="City" type="text" name="city" class="form-control" value="<?= htmlspecialchars($property['city_name'] ?? $property['location'] ?? '') ?>" required>
                    </div>
                    <div class="col-12">
                        <label class="form-label fw-bold">Colony *</label>
                        <select aria-label="Colony" name="colony_id" class="form-select" required>
                            <option value="">Select colony</option>
                            <?php foreach ($colonies as $c): ?>
                                <option value="<?= (int)($c['id'] ?? 0) ?>" <?= $__colonyId === (int)($c['id'] ?? 0) ? 'selected' : '' ?>><?= htmlspecialchars($c['name'] ?? '') ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-bold">Owner Name *</label>
                        <input aria-label="Owner name" type="text" name="owner_name" class="form-control" value="<?= htmlspecialchars($property['name'] ?? '') ?>" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-bold">Owner Phone *</label>
                        <input aria-label="Owner phone" type="tel" name="owner_phone" class="form-control" value="<?= htmlspecialchars($property['phone'] ?? '') ?>" inputmode="numeric" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-bold">Owner Email</label>
                        <input aria-label="Owner email" type="email" name="owner_email" class="form-control" value="<?= htmlspecialchars($property['email'] ?? '') ?>">
                    </div>
                    <div class="col-12">
                        <label class="form-label fw-bold"><?= __('assoc_ep_description', [], 'Description') ?></label>
                        <textarea aria-label="Description" name="description" class="form-control" rows="4"><?= htmlspecialchars($property['description'] ?? '') ?></textarea>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-bold"><?= __('assoc_ep_replace_image', [], 'Replace Image (optional)') ?></label>
                        <input aria-label="Property image" type="file" name="property_images[]" class="form-control" accept="image/*" multiple>
                        <?php if (!empty($property['image'])): ?>
                            <div class="mt-2">
                                <small class="text-muted"><?= __('assoc_ep_current', [], 'Current') ?>:</small><br>
                                <img src="<?= BASE_URL ?>/assets/images/<?= htmlspecialchars($property['image'] ?? '') ?>" alt="Current" >
                            </div>
                        <?php endif; ?>
                    </div>
                    <div class="col-md-6 d-flex align-items-end">
                        <div class="w-100">
                            <span class="badge bg-<?= ($property['status'] ?? '') === 'approved' ? 'success' : (($property['status'] ?? '') === 'rejected' ? 'danger' : 'warning') ?> mb-2">
                                <?= __('assoc_ep_status', [], 'Status') ?>: <?= ucfirst($property['status'] ?? __('assoc_ep_pending', [], 'pending')) ?>
                            </span>
                            <?php if (($property['status'] ?? '') === 'pending'): ?>
                                <small class="text-muted d-block"><?= __('assoc_ep_under_review', [], 'Your property is under review. Changes will be re-verified.') ?></small>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <div class="d-flex justify-content-between mt-4">
                    <button type="button" class="btn btn-danger" onclick="if(confirm('<?= __('assoc_ep_archive_confirm', [], 'Archive this property? It will be hidden from listings.') ?>')) document.getElementById('deleteForm').submit();">
                        <i class="fas fa-archive me-1"></i><?= __('assoc_ep_archive', [], 'Archive Property') ?>
                    </button>
                    <button type="submit" class="btn btn-primary px-4">
                        <i class="fas fa-save me-1"></i><?= __('assoc_ep_save', [], 'Save Changes') ?>
                    </button>
                </div>
            </form>
            <form id="deleteForm" action="<?= BASE_URL ?>/associate/properties/delete/<?= (int)$property['id'] ?>" method="POST" class="d-none">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'] ?? '') ?>">
            </form>
        </div>
    </div>
</div>
