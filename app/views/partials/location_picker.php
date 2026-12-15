<?php
// Shared location pin controls (admin colony form + owner listing form).
// Uses the existing global picker stack: Leaflet + aps-map-picker.js
// (modal map) + aps-location-autofill.js (GPS button). Both scripts fill
// [name="latitude"]/[name="longitude"] in the enclosing form and dispatch
// change events (colony forms auto-generate map_link from them).
// Optional vars: $lpLatName, $lpLngName, $lpInitLat, $lpInitLng, $lpRenderInputs (bool, render hidden inputs)
$lpLatName = $lpLatName ?? 'latitude';
$lpLngName = $lpLngName ?? 'longitude';
$lpInitLat = $lpInitLat ?? '';
$lpInitLng = $lpInitLng ?? '';
$lpRenderInputs = $lpRenderInputs ?? false;
?>
<div class="aps-loc-picker mb-3">
    <div class="d-flex gap-2 flex-wrap align-items-center">
        <button type="button" class="btn btn-outline-primary btn-sm" data-map-picker="true" title="Map kholkar site par pin lagao">
            <i class="fas fa-map-marked-alt me-1"></i>Map par pin lagao
        </button>
        <button type="button" class="btn btn-outline-secondary btn-sm" data-action="gps" title="Site par khade hokar apni current location pakdo">
            <i class="fas fa-location-crosshairs me-1"></i>Meri Location (GPS)
        </button>
        <span class="small text-muted">Office se map par click, ya site se GPS — dono se lat/lng bhar jayega.</span>
    </div>
    <?php if ($lpRenderInputs): ?>
        <input type="hidden" name="<?= htmlspecialchars($lpLatName, ENT_QUOTES, 'UTF-8') ?>" value="<?= htmlspecialchars((string)$lpInitLat, ENT_QUOTES, 'UTF-8') ?>">
        <input type="hidden" name="<?= htmlspecialchars($lpLngName, ENT_QUOTES, 'UTF-8') ?>" value="<?= htmlspecialchars((string)$lpInitLng, ENT_QUOTES, 'UTF-8') ?>">
    <?php endif; ?>
</div>
<link href="<?= BASE_URL ?>/assets/plugins/leaflet/leaflet.css" rel="stylesheet">
<script defer src="<?= BASE_URL ?>/assets/js/aps-location-autofill.js"></script>
<script defer src="<?= BASE_URL ?>/assets/plugins/leaflet/leaflet.js"></script>
<script defer src="<?= BASE_URL ?>/assets/js/aps-map-picker.js"></script>
