<?php
$bookings = $bookings ?? [];
$myRequests = $my_requests ?? [];
$csrf = htmlspecialchars($_SESSION['csrf_token'] ?? '');
$statusCls = ['pending' => 'warning', 'confirmed' => 'primary', 'assigned' => 'info', 'completed' => 'success', 'cancelled' => 'secondary'];
?>
<div class="container-fluid px-4 py-4">
    <h4 class="mb-1">Moving &amp; Packing</h4>
    <p class="text-muted">Tell us about your move — our desk assigns a vendor from the verified register and confirms here. Quotes and payments are handled directly with the vendor; nothing is charged through this request.</p>

    <div class="card border-0 shadow-sm mb-4"><div class="card-body">
        <form method="POST" action="<?= BASE_URL ?>/user/moving/submit">
            <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
            <div class="row g-2">
                <div class="col-md-3"><label class="form-label" for="mv_from">Moving from (city)</label><input id="mv_from" type="text" name="from_city" class="form-control" maxlength="120" required></div>
                <div class="col-md-3"><label class="form-label" for="mv_to">Moving to (city)</label><input id="mv_to" type="text" name="to_city" class="form-control" maxlength="120" required></div>
                <div class="col-md-2"><label class="form-label" for="mv_date">Move date (optional)</label><input id="mv_date" type="date" name="move_date" class="form-control" min="<?= date('Y-m-d') ?>"></div>
                <div class="col-md-4"><label class="form-label" for="mv_booking">Related booking (optional)</label>
                    <select id="mv_booking" name="booking_id" class="form-select">
                        <option value="">None</option>
                        <?php foreach ($bookings as $b): ?>
                            <option value="<?= (int)$b['id'] ?>"><?= htmlspecialchars($b['booking_number'] ?? ('#' . (int)$b['id'])) ?> - Plot <?= htmlspecialchars($b['plot_number'] ?? '-') ?><?= !empty($b['colony_name']) ? ' (' . htmlspecialchars($b['colony_name']) . ')' : '' ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-6"><label class="form-label" for="mv_items">Items summary</label><input id="mv_items" type="text" name="items_summary" class="form-control" maxlength="500" placeholder="e.g. 2BHK furniture + appliances"></div>
                <div class="col-md-6"><label class="form-label" for="mv_budget">Indicative budget (optional)</label><input id="mv_budget" type="text" name="budget" class="form-control" maxlength="100" placeholder="e.g. Rs 25,000 - 40,000"></div>
                <div class="col-md-12"><label class="form-label" for="mv_notes">Notes for the vendor desk</label><textarea id="mv_notes" name="notes" class="form-control" rows="3" maxlength="2000"></textarea></div>
                <div class="col-12"><button class="btn btn-primary" type="submit">Submit moving request</button></div>
            </div>
        </form>
    </div></div>

    <?php if (!empty($myRequests)): ?>
    <div class="card border-0 shadow-sm"><div class="card-body">
        <h6 class="mb-3">My moving requests</h6>
        <div class="table-responsive"><table class="table table-sm align-middle mb-0">
            <thead><tr><th scope="col">Submitted</th><th scope="col">Route</th><th scope="col">Move date</th><th scope="col">Status</th></tr></thead>
            <tbody>
            <?php foreach ($myRequests as $r): ?>
                <tr>
                    <td><small><?= htmlspecialchars($r['created_at'] ?? '') ?></small></td>
                    <td><?= htmlspecialchars($r['from_city'] ?? '') ?> &rarr; <?= htmlspecialchars($r['to_city'] ?? '') ?></td>
                    <td><?= htmlspecialchars($r['move_date'] ?? 'Flexible') ?></td>
                    <td><span class="badge bg-<?= $statusCls[$r['status'] ?? ''] ?? 'secondary' ?>"><?= htmlspecialchars(ucwords(str_replace('_', ' ', (string)($r['status'] ?? '')))) ?></span></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table></div>
    </div></div>
    <?php endif; ?>
</div>
