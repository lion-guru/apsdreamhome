<?php
$history = $history ?? [];
$csrf = htmlspecialchars($_SESSION['csrf_token'] ?? '');
?>
<div class="container-fluid px-4 py-4">
    <h4 class="mb-1">Privacy &amp; Consent</h4>
    <p class="text-muted">Your rights under the DPDP Act: control marketing consent, download your data, or request deletion. Deletion anonymizes your personal details after a 30-day grace window (you can cancel any time before it); financial records are retained as required by tax law.</p>

    <div class="card border-0 shadow-sm mb-4"><div class="card-body">
        <h6 class="mb-3">Marketing communications</h6>
        <p class="mb-2">Current status:
            <?php if (($marketing_consent ?? null) === null): ?>
                <span class="badge bg-secondary">not recorded</span>
            <?php elseif ((int)$marketing_consent === 1): ?>
                <span class="badge bg-success">granted</span>
            <?php else: ?>
                <span class="badge bg-warning text-dark">withdrawn</span>
            <?php endif; ?>
        </p>
        <div class="d-flex gap-2 flex-wrap">
            <form method="POST" action="<?= BASE_URL ?>/user/privacy/marketing">
                <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
                <input type="hidden" name="consent" value="1">
                <button class="btn btn-sm btn-success" type="submit">Grant marketing consent</button>
            </form>
            <form method="POST" action="<?= BASE_URL ?>/user/privacy/marketing">
                <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
                <input type="hidden" name="consent" value="0">
                <button class="btn btn-sm btn-outline-danger" type="submit">Withdraw marketing consent</button>
            </form>
        </div>
    </div></div>

    <div class="card border-0 shadow-sm mb-4"><div class="card-body">
        <h6 class="mb-3">Your data</h6>
        <?php $deletionRequest = $deletion_request ?? null; ?>
        <?php if (is_array($deletionRequest)): ?>
            <div class="alert alert-warning">
                <i class="fas fa-hourglass-half me-1"></i>
                <?php if (($deletionRequest['status'] ?? '') === 'scheduled'): ?>
                    Deletion request active — your data will be anonymized on
                    <strong><?= htmlspecialchars(date('d M Y', strtotime((string) $deletionRequest['scheduled_for']))) ?></strong>
                    unless you cancel before then.
                <?php else: ?>
                    Deletion request is pending manual review by our team (your role needs an assisted offboarding).
                <?php endif; ?>
            </div>
            <?php if (($deletionRequest['status'] ?? '') === 'scheduled'): ?>
                <form method="POST" action="<?= BASE_URL ?>/user/privacy/delete-cancel" onsubmit="return confirm('Cancel your deletion request?')" class="mb-2">
                    <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
                    <button class="btn btn-sm btn-outline-secondary" type="submit"><i class="fas fa-undo me-1"></i>Cancel deletion request</button>
                </form>
            <?php endif; ?>
        <?php else: ?>
        <div class="d-flex gap-2 flex-wrap">
            <a class="btn btn-sm btn-primary" href="<?= BASE_URL ?>/user/privacy/export"><i class="fas fa-download me-1"></i>Download my data (JSON)</a>
            <form method="POST" action="<?= BASE_URL ?>/user/privacy/delete-request" onsubmit="return confirm('Request deletion of your personal data? You get a 30-day grace window; nothing is deleted right now.')">
                <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
                <button class="btn btn-sm btn-outline-danger" type="submit">Request data deletion</button>
            </form>
        </div>
        <?php endif; ?>
        <p class="text-muted small mt-2 mb-0">Export includes your profile, bookings and consent history — never passwords or tokens. Deletion anonymizes your personal details after the grace window; financial records are retained as required by tax and KYC law.</p>
    </div></div>

    <div class="card border-0 shadow-sm"><div class="card-body">
        <h6 class="mb-3">Consent history</h6>
        <?php if (empty($history)): ?>
            <p class="text-muted mb-0">No consent events recorded yet.</p>
        <?php else: ?>
            <div class="table-responsive"><table class="table table-sm mb-0">
                <thead><tr><th scope="col">When</th><th scope="col">Type</th><th scope="col">Status</th><th scope="col">Source</th></tr></thead>
                <tbody>
                <?php foreach ($history as $h): ?>
                    <tr><td><?= htmlspecialchars($h['created_at'] ?? '') ?></td><td><?= htmlspecialchars($h['consent_type'] ?? '') ?></td><td><?= htmlspecialchars($h['status'] ?? '') ?></td><td><?= htmlspecialchars($h['source'] ?? '') ?></td></tr>
                <?php endforeach; ?>
                </tbody>
            </table></div>
        <?php endif; ?>
    </div></div>
</div>
