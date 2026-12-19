<?php
$disputes = $disputes ?? [];
$timeline = $timeline ?? [];
$csrf = htmlspecialchars($_SESSION['csrf_token'] ?? '');
$base = defined('BASE_URL') ? rtrim(BASE_URL, '/') : '';
$byDispute = [];
foreach ($timeline as $t) {
    $byDispute[(int)($t['dispute_id'] ?? 0)][] = $t;
}
$statusCls = ['open' => 'warning text-dark', 'under_review' => 'info', 'approved' => 'success', 'rejected' => 'danger'];
?>
<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
        <div>
            <h4 class="mb-1"><i class="fas fa-gavel me-2 text-primary"></i>Commission Disputes</h4>
            <p class="text-muted mb-0">Review queue. Approving posts a commission ledger adjustment to the claimant. Rejection records the decision only.</p>
        </div>
        <form method="GET" action="<?= $base ?>/admin/commission/disputes" class="d-flex gap-2">
            <select aria-label="Status filter" name="status" class="form-select form-select-sm">
                <option value="">All statuses</option>
                <?php foreach (['open', 'under_review', 'approved', 'rejected'] as $s): ?>
                    <option value="<?= $s ?>" <?= ($status_filter ?? '') === $s ? 'selected' : '' ?>><?= ucfirst(str_replace('_', ' ', $s)) ?></option>
                <?php endforeach; ?>
            </select>
            <button class="btn btn-primary btn-sm" type="submit">Filter</button>
        </form>
    </div>

    <?php $slaSummary = $sla_summary ?? ['breached' => 0, 'sla_days' => 7]; ?>
    <?php if (!empty($slaSummary['breached'])): ?>
        <div class="alert alert-danger"><i class="fas fa-triangle-exclamation me-1"></i>
            <strong><?= (int) $slaSummary['breached'] ?> dispute(s) past the <?= (int) $slaSummary['sla_days'] ?>-day SLA</strong> - escalate or resolve.
        </div>
    <?php endif; ?>

    <?php if (empty($disputes)): ?>
        <div class="alert alert-info">No disputes at this filter.</div>
    <?php endif; ?>

    <?php foreach ($disputes as $d): ?>
    <div class="card border-0 shadow-sm mb-3"><div class="card-body">
        <div class="d-flex justify-content-between flex-wrap gap-2">
            <strong><?= htmlspecialchars($d['title'] ?? '') ?></strong>
            <span>
                <span class="badge bg-<?= $statusCls[strtolower((string)($d['status'] ?? 'open'))] ?? 'secondary' ?>"><?= htmlspecialchars($d['status'] ?? 'open') ?></span>
                <?php if (!empty($d['sla_breached'])): ?>
                    <span class="badge bg-danger">SLA breached · <?= (int)($d['age_days'] ?? 0) ?>d</span>
                <?php elseif (in_array(strtolower((string)($d['status'] ?? '')), ['open', 'under_review'], true)): ?>
                    <span class="badge bg-secondary"><?= (int)($d['age_days'] ?? 0) ?>d open</span>
                <?php endif; ?>
            </span>
        </div>
        <p class="small mb-1 mt-1"><?= htmlspecialchars($d['description'] ?? '') ?></p>
        <small class="text-muted">Raised by <?= htmlspecialchars($d['raised_by_name'] ?? ('#' . (int)($d['raised_by'] ?? 0))) ?> · <?= htmlspecialchars($d['created_at'] ?? '') ?><?= !empty($d['amount_claimed']) ? ' · claimed ₹' . number_format((float)$d['amount_claimed']) : '' ?><?= !empty($d['ledger_id']) ? ' · orig ledger #' . (int)$d['ledger_id'] : '' ?><?= !empty($d['adjustment_ledger_id']) ? ' · adjustment #' . (int)$d['adjustment_ledger_id'] : '' ?></small>
        <?php if (!empty($d['resolution_note'])): ?><div class="small mt-1"><strong>Resolution note:</strong> <?= htmlspecialchars($d['resolution_note']) ?></div><?php endif; ?>

        <?php if (!empty($byDispute[(int)$d['id']])): ?>
            <ul class="small mt-2 mb-0">
            <?php foreach ($byDispute[(int)$d['id']] as $t): ?>
                <li><?= htmlspecialchars($t['created_at'] ?? '') ?> — <?= htmlspecialchars($t['action'] ?? '') ?><?= !empty($t['description']) ? ': ' . htmlspecialchars(mb_substr((string)$t['description'], 0, 160)) : '' ?> <span class="text-muted">(by #<?= (int)($t['performed_by'] ?? 0) ?>)</span></li>
            <?php endforeach; ?>
            </ul>
        <?php endif; ?>

        <div class="row g-2 mt-3">
            <div class="col-md-6">
                <form method="POST" action="<?= $base ?>/admin/commission/disputes/<?= (int)$d['id'] ?>/status" class="d-flex gap-1 flex-wrap">
                    <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
                    <select aria-label="New status" name="status" class="form-select form-select-sm" style="width:170px">
                        <?php foreach (['open', 'under_review', 'approved', 'rejected'] as $s): ?>
                            <option value="<?= $s ?>" <?= ($d['status'] ?? '') === $s ? 'selected' : '' ?>><?= ucfirst(str_replace('_', ' ', $s)) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <input aria-label="Resolution note" type="text" name="resolution_note" class="form-control form-control-sm" style="width:220px" maxlength="500" placeholder="Resolution note (optional)">
                    <button class="btn btn-sm btn-primary" type="submit">Update</button>
                </form>
            </div>
            <div class="col-md-6">
                <form method="POST" action="<?= $base ?>/admin/commission/disputes/<?= (int)$d['id'] ?>/comment" class="d-flex gap-1">
                    <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
                    <input aria-label="Comment" type="text" name="comment" class="form-control form-control-sm" maxlength="2000" placeholder="Add a comment for the timeline" required>
                    <button class="btn btn-sm btn-outline-primary" type="submit">Comment</button>
                </form>
            </div>
        </div>
    </div></div>
    <?php endforeach; ?>
</div>
