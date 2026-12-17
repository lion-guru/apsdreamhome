<?php
$colony = $colony ?? [];
$states = $states ?? [];
$districts = $districts ?? [];
?>
<div class="container-fluid px-4">
    <h4 class="mb-4"><i class="fas fa-edit text-primary me-2"></i>Edit Colony: <?php echo htmlspecialchars($colony['name'] ?? ''); ?></h4>
    <form method="POST" action="<?php echo BASE_URL; ?>/admin/colonies/update/<?php echo $colony['id'] ?? 0; ?>" class="row g-4">
                        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token'] ?? '', ENT_QUOTES, 'UTF-8'); ?>">
        <div class="col-md-8">
            <div class="card border-0 shadow-sm"><div class="card-header bg-white"><h2  class="fs-6 fw-semibold mb-0">Basic Info</h2></div>
            <div class="card-body aps-cp-card-body">
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Colony Name *</label>
                        <input aria-label="Name" name="name" class="form-control" value="<?php echo htmlspecialchars($colony['name'] ?? ''); ?>" required>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Slug (URL)</label>
                        <input aria-label="Slug" name="slug" class="form-control" value="<?php echo htmlspecialchars($colony['slug'] ?? ''); ?>">
                    </div>
                </div>
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label class="form-label">State</label>
                        <select aria-label="State id" name="state_id" class="form-select" onchange="loadDistricts(this.value)">
                            <option value="">Select State</option>
                            <?php foreach ($states as $s): ?>
                            <option value="<?php echo $s['id']; ?>" <?php echo ($colony['state_id'] ?? 0) == $s['id'] ? 'selected' : ''; ?>><?php echo htmlspecialchars($s['name'] ?? ''); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label">District *</label>
                        <select aria-label="District id" name="district_id" class="form-select" id="district_select">
                            <?php foreach ($districts as $d): ?>
                            <option value="<?php echo $d['id']; ?>" <?php echo ($colony['district_id'] ?? 0) == $d['id'] ? 'selected' : ''; ?>><?php echo htmlspecialchars($d['name'] ?? ''); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div class="mb-3">
                    <label class="form-label">Description</label>
                    <textarea aria-label="Description" name="description" class="form-control" rows="4"><?php echo htmlspecialchars($colony['description'] ?? ''); ?></textarea>
                </div>
                <div class="mb-3">
                    <label class="form-label">Amenities (one per line, or pick below)</label>
                    <?php
                    $amenityRaw = (string)($colony['amenities'] ?? '');
                    $amenityDecoded = json_decode($amenityRaw, true);
                    $amenityLines = is_array($amenityDecoded) ? implode("\n", array_map('strval', $amenityDecoded)) : $amenityRaw;
                    $amenityCatalog = ['24/7 Security', 'Gated Community', 'Clubhouse', 'Swimming Pool', 'Gym', 'Kids Park', 'Temple Zone', 'Hospital Zone', 'Community Hall', 'Underground Drainage', 'Street Lights', 'Water Supply', 'Power Backup', 'Wide Roads', 'Park & Green Spaces', 'CCTV Surveillance', 'Fire Safety', 'Parking'];
                    ?>
                    <textarea aria-label="Amenities" name="amenities" id="amenitiesField" class="form-control" rows="3"><?php echo htmlspecialchars($amenityLines); ?></textarea>
                    <div class="d-flex flex-wrap gap-1 mt-2">
                        <?php foreach ($amenityCatalog as $amenity): ?>
                            <button type="button" class="btn btn-sm btn-outline-secondary" data-amenity="<?php echo htmlspecialchars($amenity); ?>">+ <?php echo htmlspecialchars($amenity); ?></button>
                        <?php endforeach; ?>
                    </div>
                    <div class="form-text">Saved as a JSON list (the app reads it as icons + names). Picking a chip appends it to the textarea.</div>
                </div>
                <script>
                (function () {
                    var field = document.getElementById('amenitiesField');
                    if (!field) return;
                    document.querySelectorAll('button[data-amenity]').forEach(function (btn) {
                        btn.addEventListener('click', function () {
                            var name = btn.getAttribute('data-amenity');
                            var lines = field.value.split('\n').map(function (s) { return s.trim(); }).filter(Boolean);
                            if (lines.indexOf(name) === -1) { lines.push(name); field.value = lines.join('\n'); }
                        });
                    });
                })();
                </script>
            </div></div>

            <div class="card border-0 shadow-sm mt-4"><div class="card-header bg-white"><h2  class="fs-6 fw-semibold mb-0">Land & Pricing</h2></div>
            <div class="card-body aps-cp-card-body">
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Land Cost (₹)</label>
                        <input aria-label="Land cost" name="land_cost" type="number" step="0.01" class="form-control" value="<?php echo $colony['land_cost'] ?? 0; ?>">
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Min Price per Sqft (₹)</label>
                        <input aria-label="Min price per sqft" name="min_price_per_sqft" type="number" step="0.01" class="form-control" value="<?php echo $colony['min_price_per_sqft'] ?? 0; ?>">
                    </div>
                </div>
                <div class="row">
                    <div class="col-md-4 mb-3">
                        <label class="form-label">Block Count</label>
                        <input aria-label="Block count" name="block_count" type="number" class="form-control" value="<?php echo $colony['block_count'] ?? 1; ?>" min="1">
                    </div>
                    <div class="col-md-4 mb-3">
                        <label class="form-label">Phase</label>
                        <input aria-label="Phase" name="phase" class="form-control" value="<?php echo htmlspecialchars($colony['phase'] ?? 'Phase 1'); ?>" placeholder="Phase 1">
                    </div>
                    <div class="col-md-4 mb-3">
                        <label class="form-label">Pipeline Stage</label>
                        <select aria-label="Pipeline stage" name="pipeline_stage" class="form-select">
                            <option value="planning" <?php echo ($colony['pipeline_stage'] ?? '') == 'planning' ? 'selected' : ''; ?>>Planning</option>
                            <option value="approval" <?php echo ($colony['pipeline_stage'] ?? '') == 'approval' ? 'selected' : ''; ?>>Approval</option>
                            <option value="development" <?php echo ($colony['pipeline_stage'] ?? '') == 'development' ? 'selected' : ''; ?>>Development</option>
                            <option value="sales" <?php echo ($colony['pipeline_stage'] ?? '') == 'sales' ? 'selected' : ''; ?>>Sales Ready</option>
                            <option value="completed" <?php echo ($colony['pipeline_stage'] ?? '') == 'completed' ? 'selected' : ''; ?>>Completed</option>
                        </select>
                    </div>
                </div>
            </div></div>

            <div class="card border-0 shadow-sm mt-4"><div class="card-header bg-white"><h2  class="fs-6 fw-semibold mb-0">Content & Media</h2></div>
            <div class="card-body aps-cp-card-body">
                <div class="mb-3">
                    <label class="form-label">Key Highlights (JSON array)</label>
                    <textarea aria-label="Key highlights" name="key_highlights" class="form-control" rows="3"><?php echo htmlspecialchars($colony['key_highlights'] ?? ''); ?></textarea>
                </div>
                <div class="mb-3">
                    <label class="form-label">Nearby Places (JSON)</label>
                    <textarea aria-label="Nearby places" name="nearby_places" class="form-control" rows="3"><?php echo htmlspecialchars($colony['nearby_places'] ?? ''); ?></textarea>
                </div>
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Image Path</label>
                        <input aria-label="Image path" name="image_path" class="form-control" value="<?php echo htmlspecialchars($colony['image_path'] ?? ''); ?>">
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Banner Image</label>
                        <input aria-label="Banner image" name="banner_image" class="form-control" value="<?php echo htmlspecialchars($colony['banner_image'] ?? ''); ?>">
                    </div>
                </div>
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Layout Image</label>
                        <input aria-label="Layout image" name="layout_image" class="form-control" value="<?php echo htmlspecialchars($colony['layout_image'] ?? ''); ?>">
                        <small class="text-muted">Colony layout/plan image</small>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Brochure Path</label>
                        <input aria-label="Brochure path" name="brochure_path" class="form-control" value="<?php echo htmlspecialchars($colony['brochure_path'] ?? ''); ?>">
                    </div>
                </div>
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label class="form-label">YouTube Video URL</label>
                        <input aria-label="Youtube video url" name="youtube_video_url" class="form-control" value="<?php echo htmlspecialchars($colony['youtube_video_url'] ?? ''); ?>">
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Virtual Tour URL</label>
                        <input aria-label="Virtual tour url" name="virtual_tour_url" class="form-control" value="<?php echo htmlspecialchars($colony['virtual_tour_url'] ?? ''); ?>">
                    </div>
                </div>
                <div class="mb-3">
                    <label class="form-label">Gallery Images (JSON array)</label>
                    <textarea aria-label="Gallery images" name="gallery_images" class="form-control" rows="2"><?php echo htmlspecialchars($colony['gallery_images'] ?? ''); ?></textarea>
                </div>
            </div></div>
        </div>

        <div class="col-md-4">
            <div class="card border-0 shadow-sm"><div class="card-header bg-white"><h2  class="fs-6 fw-semibold mb-0">Pricing & Plots</h2></div>
            <div class="card-body aps-cp-card-body">
                <div class="mb-3"><label class="form-label">Total Plots</label><input aria-label="Total plots" name="total_plots" type="number" class="form-control" value="<?php echo $colony['total_plots'] ?? 0; ?>"></div>
                <div class="mb-3"><label class="form-label">Available Plots</label><input aria-label="Available plots" name="available_plots" type="number" class="form-control" value="<?php echo $colony['available_plots'] ?? 0; ?>"></div>
                <div class="mb-3"><label class="form-label">Starting Price (₹)</label><input aria-label="Starting price" name="starting_price" type="number" step="0.01" class="form-control" value="<?php echo $colony['starting_price'] ?? 0; ?>"></div>
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Latitude</label>
                        <input aria-label="Latitude" name="latitude" type="number" step="0.00000001" class="form-control" value="<?php echo htmlspecialchars($colony['latitude'] ?? ''); ?>" placeholder="26.7606">
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Longitude</label>
                        <input aria-label="Longitude" name="longitude" type="number" step="0.00000001" class="form-control" value="<?php echo htmlspecialchars($colony['longitude'] ?? ''); ?>" placeholder="83.3732">
                    </div>
                </div>
                <div class="mb-3">
                    <label class="form-label">RERA Number</label>
                    <input aria-label="RERA number" name="rera_number" type="text" maxlength="50" class="form-control" value="<?php echo htmlspecialchars($colony['rera_number'] ?? ''); ?>" placeholder="Leave blank until legal desk supplies the real number">
                    <small class="text-muted">Only enter the real registered number from the legal desk NOC — never placeholder text.</small>
                </div>
                <?php include __DIR__ . '/../../partials/location_picker.php'; ?>
                <div class="mb-3">
                    <label class="form-label">Google Maps Link</label>
                    <input aria-label="Map link" name="map_link" class="form-control" value="<?php echo htmlspecialchars($colony['map_link'] ?? ''); ?>" id="map_link">
                    <small class="text-muted">Auto-generated from lat/lng if empty on save</small>
                </div>
            </div></div>

            <div class="card border-0 shadow-sm mt-4"><div class="card-header bg-white"><h2  class="fs-6 fw-semibold mb-0">Contact & SEO</h2></div>
            <div class="card-body aps-cp-card-body">
                <div class="mb-3"><label class="form-label">Phone</label><input type="tel" inputmode="tel" autocomplete="tel" aria-label="Contact phone" name="contact_phone" class="form-control" value="<?php echo htmlspecialchars($colony['contact_phone'] ?? ''); ?>"></div>
                <div class="mb-3"><label class="form-label">Email</label><input aria-label="Contact email" name="contact_email" class="form-control" value="<?php echo htmlspecialchars($colony['contact_email'] ?? ''); ?>"></div>
                <div class="mb-3"><label class="form-label">Meta Title</label><input aria-label="Meta title" name="meta_title" class="form-control" value="<?php echo htmlspecialchars($colony['meta_title'] ?? ''); ?>"></div>
                <div class="mb-3"><label class="form-label">Meta Description</label><textarea aria-label="Meta description" name="meta_description" class="form-control" rows="2"><?php echo htmlspecialchars($colony['meta_description'] ?? ''); ?></textarea></div>
            </div></div>

            <div class="card border-0 shadow-sm mt-4"><div class="card-header bg-white"><h2  class="fs-6 fw-semibold mb-0">Settings</h2></div>
            <div class="card-body aps-cp-card-body">
                <div class="form-check mb-2">
                    <input aria-label="Is active" type="checkbox" name="is_active" class="form-check-input" id="is_active" value="1" <?php echo ($colony['is_active'] ?? 0) ? 'checked' : ''; ?>>
                    <label class="form-check-label" for="is_active">Active</label>
                </div>
                <div class="form-check mb-2">
                    <input aria-label="Is featured" type="checkbox" name="is_featured" class="form-check-input" id="is_featured" value="1" <?php echo ($colony['is_featured'] ?? 0) ? 'checked' : ''; ?>>
                    <label class="form-check-label" for="is_featured">Featured</label>
                </div>
                <div class="form-check mb-2">
                    <input aria-label="Show plots publicly" type="checkbox" name="show_plots_publicly" class="form-check-input" id="show_plots_publicly" value="1" <?php echo ($colony['show_plots_publicly'] ?? 0) ? 'checked' : ''; ?>>
                    <label class="form-check-label" for="show_plots_publicly">Show plots publicly</label>
                </div>
            </div></div>

            <button type="submit" class="btn btn-primary w-100 mt-4"><i class="fas fa-save me-1"></i>Save Changes</button>
            <a href="<?php echo BASE_URL; ?>/admin/colonies" class="btn btn-outline-secondary w-100 mt-2">Cancel</a>
        </div>
    </form>
</div>

<script>
function loadDistricts(stateId) {
    if (!stateId) return;
    fetch('<?php echo BASE_URL; ?>/api/locations/districts?state_id=' + stateId)
        .then(r => r.json())
        .then(data => {
            const sel = document.getElementById('district_select');
            sel.innerHTML = '<option value="">Select District</option>';
            data.forEach(d => sel.innerHTML += '<option value="' + d.id + '">' + d.name + '</option>');
        });
}
function autoMapLink() {
    const lat = document.querySelector('input[name="latitude"]').value;
    const lng = document.querySelector('input[name="longitude"]').value;
    const mapInput = document.getElementById('map_link');
    if (lat && lng && !mapInput.value) {
        mapInput.value = 'https://maps.google.com/?q=' + lat + ',' + lng;
    }
}
document.querySelector('input[name="latitude"]')?.addEventListener('change', autoMapLink);
document.querySelector('input[name="longitude"]')?.addEventListener('change', autoMapLink);
</script>
