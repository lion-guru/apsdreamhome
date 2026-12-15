<?php
$base = defined('BASE_URL') ? rtrim(BASE_URL, '/') : '';
$requests = $requests ?? [];
$status = $status ?? 'pending';
$flash = $flash ?? null;
$esc = static fn($v) => htmlspecialchars((string)($v ?? ''), ENT_QUOTES, 'UTF-8');
$statusBadge = static function ($s) {
    return match ($s) {
        'approved' => 'success',
        'rejected' => 'danger',
        'cancelled' => 'secondary',
        default => 'warning',
    };
};
$filterTabs = [
    'pending' => 'Pending',
    'approved' => 'Approved',
    'rejected' => 'Rejected',
    'cancelled' => 'Cancelled',
    'all' => 'All',
];
?>
<div class="container-fluid px-4 py-3">
    <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
        <div>
            <h2 class="mb-1"><i class="fas fa-exchange-alt me-2 text-primary"></i>Sponsor Change Requests</h2>
            <div class="small text-muted">Members reason ke saath sponsor change request karte hain. Approve karne par unki poori team saath move hoti hai — reason aur team size dekh kar decide karein. Bina approval ke sponsor kabhi nahi badalta.</div>
        </div>
    </div>

    <?php if ($flash): ?>
        <div class="alert alert-<?= $esc($flash['type'] ?? 'info') ?> alert-dismissible fade show" role="alert">
            <?= $esc($flash['text'] ?? '') ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    <?php endif; ?>

    <div class="card border-0 shadow-sm mb-3">
        <div class="card-header fw-bold bg-white">
            <i class="fas fa-exchange-alt me-2 text-primary"></i>Admin Transfer (Company Reassignment)
            <span class="small fw-normal text-muted">— member request ka wait kiye bina seedha transfer. Wahi audit trail, notifications aur team-move rules lagenge.</span>
        </div>
        <div class="card-body">
            <form method="post" action="<?= $base ?>/admin/sponsor-change-requests/admin-transfer" class="row g-2 align-items-end" onsubmit="return confirm('Transfer turant execute hoga — member ka sponsor badal jayega aur poori team saath move hogi. Sure?')">
                <input type="hidden" name="csrf_token" value="<?= $esc($_SESSION['csrf_token'] ?? '') ?>">
                <div class="col-md-3">
                    <label class="form-label small mb-1">Member Code (uska referral code)</label>
                    <input type="text" name="member_code" class="form-control" placeholder="e.g. APS12345" required style="text-transform:uppercase">
                </div>
                <div class="col-md-3">
                    <label class="form-label small mb-1">Naya Sponsor Code</label>
                    <input type="text" name="sponsor_code" class="form-control" placeholder="e.g. APS0001" required style="text-transform:uppercase">
                </div>
                <div class="col-md-4">
                    <label class="form-label small mb-1">Note (optional, audit me jayega)</label>
                    <input type="text" name="note" class="form-control" placeholder="e.g. Purana sponsor inactive hai" maxlength="500">
                </div>
                <div class="col-md-2">
                    <button type="submit" class="btn btn-primary w-100"><i class="fas fa-exchange-alt me-1"></i>Transfer Karein</button>
                </div>
            </form>
        </div>
    </div>

    <ul class="nav nav-pills mb-3">
        <?php foreach ($filterTabs as $key => $label): ?>
            <li class="nav-item">
                <a class="nav-link <?= $status === $key ? 'active' : '' ?>" href="<?= $base ?>/admin/sponsor-change-requests?status=<?= $esc($key) ?>"><?= $esc($label) ?></a>
            </li>
        <?php endforeach; ?>
    </ul>

    <div class="d-flex justify-content-end mb-2">
        <a class="btn btn-outline-secondary btn-sm" href="<?= $base ?>/admin/sponsor-change-requests/export?status=<?= $esc($status) ?>"><i class="fas fa-file-csv me-1"></i>CSV Export (is filter ke max 200)</a>
    </div>

    <div class="card border-0 shadow-sm">
        <div class="card-body p-0">
            <?php if (!$requests): ?>
                <div class="p-4 text-center text-muted">
                    <i class="fas fa-inbox fa-2x mb-2 d-block"></i>
                    Is filter me koi sponsor change request nahi hai.
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead>
                            <tr>
                                <th>Member</th>
                                <th>Sponsor Change</th>
                                <th>Category / Reason</th>
                                <th class="text-center">Team Size</th>
                                <th>Submitted</th>
                                <th>Status</th>
                                <?php if ($status === 'pending'): ?><th style="min-width:280px">Decision</th><?php endif; ?>
                            </tr>
                        </thead>
                        <tbody>
                        <?php foreach ($requests as $r): ?>
                            <tr>
                                <td>
                                    <div class="fw-bold"><?= $esc($r['requester_name'] ?? ('#' . ($r['user_id'] ?? ''))) ?></div>
                                    <div class="small text-muted"><?= $esc($r['requester_phone'] ?? '') ?> · <?= $esc($r['requester_role'] ?? '') ?></div>
                                </td>
                                <td>
                                    <div><span class="text-muted">From:</span> <?= $esc($r['from_sponsor_name'] ?? '—') ?> <code><?= $esc($r['from_sponsor_code'] ?? '—') ?></code></div>
                                    <div><span class="text-muted">To:</span> <?= $esc($r['to_sponsor_name'] ?? '—') ?> <code><?= $esc($r['to_sponsor_code'] ?? '') ?></code></div>
                                </td>
                                <td style="max-width:340px">
                                    <div class="fw-semibold"><?= $esc($r['category_label'] ?? ($r['category'] ?? '')) ?></div>
                                    <div class="small"><?= $esc($r['reason'] ?? '') ?></div>
                                    <?php if (!empty($r['review_note'])): ?>
                                        <div class="small text-muted mt-1">Admin note: <?= $esc($r['review_note']) ?></div>
                                    <?php endif; ?>
                                </td>
                                <td class="text-center">
                                    <span class="badge bg-light text-dark border"><?= (int)($r['subtree_size'] ?? 1) ?> member<?= ((int)($r['subtree_size'] ?? 1)) === 1 ? '' : 's' ?></span>
                                </td>
                                <?php $ageDays = !empty($r['created_at']) ? (int)((time() - strtotime((string)$r['created_at'])) / 86400) : 0; ?>
                                <td class="small text-nowrap"><?= $esc($r['created_at'] ?? '') ?>
                                <?php if (($r['status'] ?? '') === 'pending' && $ageDays >= 7): ?>
                                    <span class="badge bg-<?= $ageDays >= 30 ? 'danger' : 'warning' ?> ms-1"><?= $ageDays ?> din pending</span>
                                <?php endif; ?>
                                </td>
                                <td><span class="badge bg-<?= $statusBadge($r['status'] ?? '') ?>"><?= $esc(strtoupper($r['status'] ?? '')) ?></span></td>
                                <?php if ($status === 'pending'): ?>
                                    <td>
                                        <form method="post" action="<?= $base ?>/admin/sponsor-change-requests/<?= (int)($r['id'] ?? 0) ?>/decide" class="d-flex gap-2 align-items-start">
                                            <input type="hidden" name="csrf_token" value="<?= $esc($_SESSION['csrf_token'] ?? '') ?>">
                                            <input type="text" name="note" class="form-control form-control-sm" placeholder="Review note (optional)" maxlength="500">
                                            <button type="submit" name="action" value="approve" class="btn btn-success btn-sm text-nowrap" onclick="return confirm('Approve karne par sponsor turant badal jayega aur poori team saath move hogi. Sure?')">Approve</button>
                                            <button type="submit" name="action" value="reject" class="btn btn-outline-danger btn-sm text-nowrap" onclick="return confirm('Request reject kar dein? Member 30 din baad hi nayi request kar payega.')">Reject</button>
                                        </form>
                                    </td>
                                <?php endif; ?>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <div class="small text-muted mt-3">
        Rules: ek samay par ek pending request · reject ke baad 30 din cooldown · approved change ke baad 90 din gap · apni team ke andar sponsor nahi ban sakta (cycle) · naya account pehle 7 din sirf galat-code correction de sakta hai.
    </div>
</div>
