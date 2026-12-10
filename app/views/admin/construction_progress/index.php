<?php
$rows = $rows ?? [];
$colonies = $colonies ?? [];
$stages = $stages ?? [];
$csrf = htmlspecialchars($_SESSION['csrf_token'] ?? '');
$base = defined('BASE_URL') ? rtrim(BASE_URL, '/') : '';
?>
<div class="container-fluid py-4">
    <h4 class="mb-1"><i class="fas fa-hard-hat me-2 text-primary"></i>Construction Progress Capture</h4>
    <p class="text-muted mb-4">Site teams record stage progress with a photo (JPG/PNG/WebP ≤5MB, stored outside web root). Customers see these updates on their construction page.</p>

    <div class="card border-0 shadow-sm mb-4"><div class="card-body">
        <form method="POST" action="<?= $base ?>/admin/construction-progress/store" enctype="multipart/form-data">
            <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
            <div class="row g-2">
                <div class="col-md-3"><label class="form-label" for="colony_id">Colony *</label>
                    <select id="colony_id" name="colony_id" class="form-select" required>
                        <option value="">Select colony</option>
                        <?php foreach ($colonies as $c): ?><option value="<?= (int)$c['id'] ?>"><?= htmlspecialchars($c['name'] ?? '') ?></option><?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-2"><label class="form-label" for="plot_id">Plot ID (plots.id) *</label><input id="plot_id" type="number" name="plot_id" class="form-control" min="1" placeholder="plots.id" required></div>
                <div class="col-md-2"><label class="form-label" for="stage">Stage *</label>
                    <select id="stage" name="stage" class="form-select" required>
                        <?php foreach ($stages as $s): ?><option value="<?= htmlspecialchars($s) ?>"><?= htmlspecialchars(ucwords(str_replace('_', ' ', $s))) ?></option><?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-2"><label class="form-label" for="pct">Progress %</label><input id="pct" type="number" min="0" max="100" name="progress_pct" class="form-control" value="0"></div>
                <div class="col-md-1"><label class="form-label" for="qs">Quality /10</label><input id="qs" type="number" min="0" max="10" name="quality_score" class="form-control" placeholder="—"></div>
                <div class="col-md-2"><label class="form-label" for="exp">Expected completion</label><input id="exp" type="date" name="expected_completion" class="form-control"></div>
                <div class="col-md-6"><label class="form-label" for="photo">Site photo *</label><input id="photo" type="file" name="photo" class="form-control" accept=".jpg,.jpeg,.png,.webp" required></div>
                <div class="col-md-4"><label class="form-label" for="notes">Notes</label><input id="notes" type="text" name="notes" class="form-control" maxlength="2000"></div>
                <div class="col-md-2 d-flex align-items-end"><button class="btn btn-primary w-100" type="submit">Record progress</button></div>
                <div class="col-md-12">
                    <input type="hidden" name="latitude" id="geoLat" value="">
                    <input type="hidden" name="longitude" id="geoLng" value="">
                    <button type="button" class="btn btn-sm btn-outline-secondary" id="geoBtn" onclick="captureGeo()">Use my location (optional geo-tag)</button>
                    <small class="text-muted" id="geoStatus">No geo-tag captured — record works without it.</small>
                </div>
            </div>
        </form>
        <script>
        function captureGeo() {
            var status = document.getElementById('geoStatus');
            if (!navigator.geolocation) { status.textContent = 'Geolocation not supported in this browser — record works without a geo-tag.'; return; }
            status.textContent = 'Locating…';
            navigator.geolocation.getCurrentPosition(function (pos) {
                document.getElementById('geoLat').value = pos.coords.latitude.toFixed(7);
                document.getElementById('geoLng').value = pos.coords.longitude.toFixed(7);
                status.textContent = 'Geo-tag captured: ' + pos.coords.latitude.toFixed(5) + ', ' + pos.coords.longitude.toFixed(5) + ' (accuracy ±' + Math.round(pos.coords.accuracy || 0) + 'm)';
            }, function () {
                status.textContent = 'Location unavailable or denied — record works without a geo-tag.';
            }, { enableHighAccuracy: true, timeout: 10000 });
        }
        </script>
    </div></div>

    <div class="card border-0 shadow-sm"><div class="table-responsive">
        <table class="table table-hover align-middle mb-0 aps-mcards">
            <thead><tr><th scope="col">Recorded</th><th scope="col">Colony</th><th scope="col">Plot</th><th scope="col">Stage</th><th scope="col">Progress</th><th scope="col">Quality</th><th scope="col">Photo</th><th scope="col">Status</th></tr></thead>
            <tbody>
            <?php if (empty($rows)): ?>
                <tr><td colspan="8" class="text-center text-muted py-4">No progress records yet — capture the first site update above.</td></tr>
            <?php endif; ?>
            <?php foreach ($rows as $r): ?>
                <tr>
                    <td data-label="Recorded"><small><?= htmlspecialchars($r['created_at'] ?? '') ?></small></td>
                    <td data-label="Colony"><?= htmlspecialchars($r['colony_name'] ?? '-') ?></td>
                    <td data-label="Plot"><?= htmlspecialchars($r['plot_number'] ?? '-') ?></td>
                    <td data-label="Stage"><?= htmlspecialchars(ucwords(str_replace('_', ' ', (string)($r['stage'] ?? '-')))) ?></td>
                    <td data-label="Progress"><?= htmlspecialchars(number_format((float)($r['progress_pct'] ?? 0), 0)) ?>%</td>
                    <td data-label="Quality"><?= (($r['quality_score'] ?? null) !== null && $r['quality_score'] !== '') ? (int)$r['quality_score'] . '/10' : '<span class="text-muted">—</span>' ?></td>
                    <td data-label="Photo"><?= !empty($r['photo_path']) ? '<span class="badge bg-success">photo</span>' : '<span class="badge bg-secondary">none</span>' ?><?php if (!empty($r['latitude']) && !empty($r['longitude'])): ?><br><small class="text-muted"><?= htmlspecialchars((string)$r['latitude']) ?>, <?= htmlspecialchars((string)$r['longitude']) ?></small><?php endif; ?></td>
                    <td data-label="Status"><span class="badge bg-secondary"><?= htmlspecialchars(str_replace('_', ' ', (string)($r['status'] ?? '-'))) ?></span></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div></div>
</div>
