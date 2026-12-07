<?php
$disputes = $disputes ?? [];
$timeline = $timeline ?? [];
$csrf = htmlspecialchars($_SESSION['csrf_token'] ?? '');
$byDispute = [];
foreach ($timeline as $t) {
    $byDispute[(int)($t['dispute_id'] ?? 0)][] = $t;
}
$statusCls = ['open' => 'warning text-dark', 'under_review' => 'info', 'approved' => 'success', 'rejected' => 'danger'];
?>
<div class="container-fluid px-4">
    <h4 class="mb-1"><i class="fas fa-gavel me-2 text-primary"></i>Commission Disputes</h4>
    <p class="text-muted">Think a commission is wrong? Raise a dispute — admin reviews and records the decision here. Nothing is adjusted automatically.</p>

    <div class="card border-0 shadow-sm mb-4"><div class="card-body">
        <h6 class="mb-3">Raise a dispute</h6>
        <form method="POST" action="<?= BASE_URL ?>/associate/commission-disputes">
            <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
            <div class="row g-2">
                <div class="col-md-4"><label class="form-label" for="dtitle">Title</label><input id="dtitle" type="text" name="title" class="form-control" maxlength="200" required placeholder="e.g. Commission missing for Plot 42 booking"></div>
                <div class="col-md-2"><label class="form-label" for="damount">Amount claimed (₹, optional)</label><input id="damount" type="number" step="any" min="0" name="amount_claimed" class="form-control"></div>
                <div class="col-md-6"><label class="form-label" for="ddesc">What happened?</label><input id="ddesc" type="text" name="description" class="form-control" maxlength="2000" required placeholder="Booking/date/amount details of the disputed commission"></div>
                <div class="col-12"><button class="btn btn-primary" type="submit">Raise dispute</button></div>
            </div>
        </form>
    </div></div>

    <div class="card border-0 shadow-sm"><div class="card-body">
        <h6 class="mb-3">My disputes</h6>
        <?php if (empty($disputes)): ?>
            <p class="text-muted mb-0">No disputes raised yet.</p>
        <?php endif; ?>
        <?php foreach ($disputes as $d): ?>
            <div class="border rounded p-3 mb-3">
                <div class="d-flex justify-content-between flex-wrap gap-2">
                    <strong><?= htmlspecialchars($d['title'] ?? '') ?></strong>
                    <span class="badge bg-<?= $statusCls[strtolower((string)($d['status'] ?? 'open'))] ?? 'secondary' ?>"><?= htmlspecialchars($d['status'] ?? 'open') ?></span>
                </div>
                <p class="small mb-1 mt-1"><?= htmlspecialchars($d['description'] ?? '') ?></p>
                <small class="text-muted">Raised <?= htmlspecialchars($d['created_at'] ?? '') ?><?= !empty($d['amount_claimed']) ? ' · claimed ₹' . number_format((float)$d['amount_claimed']) : '' ?></small>
                <?php if (!empty($d['resolution_note'])): ?><div class="small mt-1"><strong>Decision:</strong> <?= htmlspecialchars($d['resolution_note']) ?></div><?php endif; ?>
                <?php if (!empty($byDispute[(int)$d['id']])): ?>
                    <ul class="small mt-2 mb-0">
                    <?php foreach ($byDispute[(int)$d['id']] as $t): ?>
                        <li><?= htmlspecialchars($t['created_at'] ?? '') ?> — <?= htmlspecialchars($t['action'] ?? '') ?><?= !empty($t['description']) ? ': ' . htmlspecialchars(mb_substr((string)$t['description'], 0, 160)) : '' ?></li>
                    <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </div>
        <?php endforeach; ?>
    </div></div>
</div>
