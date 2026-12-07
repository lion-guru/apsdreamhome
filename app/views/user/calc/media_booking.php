<?php
$bookings = $bookings ?? [];
$myRequests = $myRequests ?? [];
$csrf = htmlspecialchars((string) ($_SESSION['csrf_token'] ?? ''), ENT_QUOTES, 'UTF-8');
$flashSuccess = $this->getFlash('success');
$flashError = $this->getFlash('error');
$statusBadge = ['pending' => 'warning', 'confirmed' => 'primary', 'completed' => 'success', 'cancelled' => 'secondary'];
?>
<div class="container-fluid px-4 py-4">
    <h4 class="mb-1">Book Photography / Videography</h4>
    <p class="text-muted">Request a shoot for your booked property (progress capture, possession-day photos, plot showcase). Our media desk confirms crew and timing subject to availability — a request is confirmed only when its status below changes to Confirmed. Pricing is discussed by the desk, nothing is charged here.</p>

    <?php if ($flashSuccess): ?>
        <div class="alert alert-success alert-dismissible fade show"><?= htmlspecialchars((string) $flashSuccess, ENT_QUOTES, 'UTF-8') ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
    <?php endif; ?>
    <?php if ($flashError): ?>
        <div class="alert alert-danger alert-dismissible fade show"><?= htmlspecialchars((string) $flashError, ENT_QUOTES, 'UTF-8') ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
    <?php endif; ?>

    <div class="card border-0 shadow-sm mb-4"><div class="card-body">
        <form method="POST" action="<?= BASE_URL ?>/user/media-booking/submit">
            <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
            <div class="row g-2">
                <div class="col-md-4">
                    <label class="form-label" for="mb_booking">Related booking (optional)</label>
                    <select id="mb_booking" name="booking_id" class="form-select">
                        <option value="0">General / not tied to a booking</option>
                        <?php foreach ($bookings as $b): ?>
                            <option value="<?= (int) $b['id'] ?>"><?= htmlspecialchars($b['booking_number'] ?? ('#' . (int) $b['id'])) ?><?= !empty($b['colony_name']) ? ' · ' . htmlspecialchars($b['colony_name']) : '' ?><?= !empty($b['plot_number']) ? ' · Plot ' . htmlspecialchars($b['plot_number']) : '' ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label" for="mb_type">Service</label>
                    <select id="mb_type" name="service_type" class="form-select" required>
                        <option value="photo_video">Photo + Video</option>
                        <option value="photography">Photography only</option>
                        <option value="videography">Videography only</option>
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label" for="mb_date">Preferred date</label>
                    <input id="mb_date" type="date" name="preferred_date" class="form-control" min="<?= date('Y-m-d') ?>" required>
                </div>
                <div class="col-md-3">
                    <label class="form-label" for="mb_location">Shoot location (optional)</label>
                    <input id="mb_location" type="text" name="location_text" class="form-control" maxlength="255" placeholder="Colony / plot / venue">
                </div>
                <div class="col-12">
                    <label class="form-label" for="mb_notes">Notes for the crew (optional)</label>
                    <textarea id="mb_notes" name="notes" class="form-control" rows="2" maxlength="2000" placeholder="e.g. possession-day handover photos, drone shots of the colony, family portraits at the plot"></textarea>
                </div>
                <div class="col-12"><button type="submit" class="btn btn-primary"><i class="fas fa-camera me-1"></i>Submit request</button></div>
            </div>
        </form>
    </div></div>

    <h6 class="mt-4 mb-2">My requests</h6>
    <div class="card border-0 shadow-sm"><div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead><tr><th scope="col">Requested</th><th scope="col">Service</th><th scope="col">Preferred date</th><th scope="col">Location</th><th scope="col">Status</th></tr></thead>
            <tbody>
            <?php if (empty($myRequests)): ?>
                <tr><td colspan="5" class="text-center text-muted py-3">No media requests yet.</td></tr>
            <?php endif; ?>
            <?php foreach ($myRequests as $r): ?>
                <tr>
                    <td><?= htmlspecialchars((string) ($r['created_at'] ?? '')) ?></td>
                    <td><?= htmlspecialchars(ucwords(str_replace('_', ' ', (string) ($r['service_type'] ?? '')))) ?></td>
                    <td><?= htmlspecialchars((string) ($r['preferred_date'] ?? '')) ?></td>
                    <td><?= htmlspecialchars((string) ($r['location_text'] ?? '—')) ?></td>
                    <td><span class="badge bg-<?= $statusBadge[$r['status'] ?? ''] ?? 'secondary' ?>"><?= htmlspecialchars(ucfirst((string) ($r['status'] ?? ''))) ?></span></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div></div>
</div>
