<?php
$bookings = $bookings ?? [];
$reports = $reports ?? [];
$csrf = htmlspecialchars($_SESSION['csrf_token'] ?? '');
$sevCls = ['critical' => 'dark', 'high' => 'danger', 'medium' => 'warning text-dark', 'low' => 'secondary'];
?>
<div class="container-fluid px-4 py-4">
    <h4 class="mb-1">Report a Defect (Snagging)</h4>
    <p class="text-muted">Found an issue with your plot/property? Report it here — our team inspects and tracks the fix below.</p>

    <div class="card border-0 shadow-sm mb-4"><div class="card-body">
        <form method="POST" action="<?= BASE_URL ?>/user/snagging/submit" enctype="multipart/form-data">
            <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
            <div class="row g-2">
                <div class="col-md-4"><label class="form-label" for="booking_id">Booking</label>
                    <select id="booking_id" name="booking_id" class="form-select" required>
                        <option value="">Select booking</option>
                        <?php foreach ($bookings as $b): ?>
                            <option value="<?= (int)$b['id'] ?>"><?= htmlspecialchars($b['booking_number'] ?? ('#' . (int)$b['id'])) ?> · Plot <?= htmlspecialchars($b['plot_number'] ?? '-') ?><?= !empty($b['colony_name']) ? ' (' . htmlspecialchars($b['colony_name']) . ')' : '' ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-3"><label class="form-label" for="defect_type">Defect type</label><input id="defect_type" type="text" name="defect_type" class="form-control" maxlength="100" placeholder="e.g. Water leakage" required></div>
                <div class="col-md-2"><label class="form-label" for="severity">Severity</label>
                    <select id="severity" name="severity" class="form-select">
                        <option value="low">Low</option><option value="medium" selected>Medium</option><option value="high">High</option><option value="critical">Critical</option>
                    </select>
                </div>
                <div class="col-md-3"><label class="form-label" for="description">Description</label><input id="description" type="text" name="description" class="form-control" maxlength="2000" placeholder="Where exactly, since when…" required></div>
                <div class="col-md-4"><label class="form-label" for="photo">Photo (optional, JPG/PNG/WebP ≤5MB)</label><input id="photo" type="file" name="photo" class="form-control" accept="image/jpeg,image/png,image/webp"></div>
                <div class="col-12"><button class="btn btn-primary" type="submit">Submit defect report</button></div>
            </div>
        </form>
    </div></div>

    <div class="card border-0 shadow-sm"><div class="card-body">
        <h6 class="mb-3">My reports</h6>
        <?php if (empty($reports)): ?>
            <p class="text-muted mb-0">No defect reports yet.</p>
        <?php else: ?>
            <div class="table-responsive"><table class="table table-sm mb-0">
                <thead><tr><th scope="col">When</th><th scope="col">Type</th><th scope="col">Description</th><th scope="col">Photo</th><th scope="col">Contractor</th><th scope="col">Severity</th><th scope="col">Status</th></tr></thead>
                <tbody>
                <?php foreach ($reports as $r): ?>
                    <tr>
                        <td class="text-nowrap"><small><?= htmlspecialchars($r['created_at'] ?? '') ?></small></td>
                        <td><?= htmlspecialchars($r['defect_type'] ?? '-') ?></td>
                        <td><small><?= htmlspecialchars(mb_substr((string)($r['description'] ?? ''), 0, 140)) ?></small></td>
                        <td><?php if (!empty($r['photo_path'])): ?><a href="<?= BASE_URL ?>/user/snagging-photo/<?= (int)$r['id'] ?>" target="_blank" rel="noopener">View photo</a><?php else: ?><span class="text-muted">—</span><?php endif; ?></td>
                        <td><small><?= htmlspecialchars($r['assigned_vendor_name'] ?? 'Not assigned yet') ?></small></td>
                        <td><span class="badge bg-<?= $sevCls[strtolower((string)($r['severity'] ?? 'medium'))] ?? 'secondary' ?>"><?= htmlspecialchars($r['severity'] ?? 'medium') ?></span></td>
                        <td><span class="badge bg-secondary"><?= htmlspecialchars($r['status'] ?? 'open') ?></span></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table></div>
        <?php endif; ?>
    </div></div>
</div>
