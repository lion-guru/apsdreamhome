<?php
$bookings = $bookings ?? [];
$myListings = $my_listings ?? [];
$csrf = htmlspecialchars($_SESSION['csrf_token'] ?? '');
$money = static fn($v) => '₹' . number_format((float)$v);
?>
<div class="container-fluid px-4 py-4">
    <h4 class="mb-1">Resell My Plot</h4>
    <p class="text-muted">List one of your booked plots for resale. Submissions go to admin review before they become visible.</p>

    <div class="card border-0 shadow-sm mb-4"><div class="card-body">
        <form method="POST" action="<?= BASE_URL ?>/user/resell/submit">
            <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
            <div class="row g-2">
                <div class="col-md-5"><label class="form-label" for="booking_id">Your booking</label>
                    <select id="booking_id" name="booking_id" class="form-select" required>
                        <option value="">Select booking</option>
                        <?php foreach ($bookings as $b): ?>
                            <option value="<?= (int)$b['id'] ?>"><?= htmlspecialchars($b['booking_number'] ?? ('#' . (int)$b['id'])) ?> · Plot <?= htmlspecialchars($b['plot_number'] ?? '-') ?><?= !empty($b['colony_name']) ? ' (' . htmlspecialchars($b['colony_name']) . ')' : '' ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-3"><label class="form-label" for="asking">Asking price (₹)</label><input id="asking" type="number" step="any" min="1" name="asking_price" class="form-control" required></div>
                <div class="col-md-4"><label class="form-label" for="desc">Description (optional)</label><input id="desc" type="text" name="description" class="form-control" maxlength="2000" placeholder="Reason for selling, highlights…"></div>
                <div class="col-12"><button class="btn btn-primary" type="submit">Submit for review</button></div>
            </div>
        </form>
        <?php if (empty($bookings)): ?><p class="text-muted small mt-2 mb-0">You have no bookings yet — resale listing requires a booked plot.</p><?php endif; ?>
    </div></div>

    <div class="card border-0 shadow-sm"><div class="card-body">
        <h6 class="mb-3">My resale submissions</h6>
        <?php if (empty($myListings)): ?>
            <p class="text-muted mb-0">No submissions yet.</p>
        <?php else: ?>
            <div class="table-responsive"><table class="table table-sm mb-0">
                <thead><tr><th scope="col">Title</th><th scope="col">Asking</th><th scope="col">Status</th><th scope="col">Submitted</th></tr></thead>
                <tbody>
                <?php foreach ($myListings as $l): ?>
                    <tr><td><?= htmlspecialchars($l['title'] ?? '') ?></td><td><?= $money($l['asking_price'] ?? 0) ?></td><td><span class="badge bg-secondary"><?= htmlspecialchars($l['status'] ?? 'pending') ?></span></td><td><small class="text-muted"><?= htmlspecialchars($l['created_at'] ?? '') ?></small></td></tr>
                <?php endforeach; ?>
                </tbody>
            </table></div>
        <?php endif; ?>
    </div></div>
</div>
