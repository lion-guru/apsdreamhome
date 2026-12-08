<?php
$factors = $factors ?? [];
$score = $score ?? null;
$factorsUsed = (int) ($factors_used ?? 0);
$band = '—';
if ($score !== null) {
    $band = $score >= 75 ? 'Strong' : ($score >= 50 ? 'Moderate' : 'Developing');
}
$weightSum = array_sum(array_column($factors, 'weight'));
?>
<div class="container-fluid px-4 py-4">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-1">
        <h4 class="mb-0">My Health Score</h4>
        <a class="btn btn-outline-primary btn-sm" href="<?= BASE_URL ?>/user/document-locker"><i class="fas fa-vault me-1"></i>My Locker</a>
    </div>
    <p class="text-muted">A transparent summary computed live from your own records. Every factor below shows its real numbers and weight — nothing is estimated or carried over from other customers.</p>

    <?php if ($score === null): ?>
        <div class="card border-0 shadow-sm"><div class="card-body text-center py-4">
            <div class="fs-4 fw-bold text-muted">Not enough data yet</div>
            <p class="text-muted mb-0">We need at least one of: a due installment, a locker document, a booking, or a support ticket before a score can be calculated. It appears here automatically as soon as your records exist.</p>
        </div></div>
    <?php else: ?>
        <div class="card border-0 shadow-sm mb-4"><div class="card-body text-center py-4">
            <div class="display-4 fw-bold"><?= (int) $score ?><span class="fs-4 text-muted">/100</span></div>
            <span class="badge bg-<?= $score >= 75 ? 'success' : ($score >= 50 ? 'primary' : 'warning text-dark') ?> fs-6"><?= $band ?></span>
            <div class="text-muted small mt-2">Based on <?= $factorsUsed ?> of 4 factors (weights renormalized over available factors).</div>
        </div></div>

        <div class="card border-0 shadow-sm">
            <div class="card-header fw-bold">How your score is calculated</div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr><th>Factor</th><th>Your records</th><th>Weight</th><th>Factor score</th><th>Contribution</th></tr>
                    </thead>
                    <tbody>
                    <?php foreach ($factors as $f): ?>
                        <tr>
                            <td class="fw-bold"><?= htmlspecialchars($f['label']) ?></td>
                            <td><?= htmlspecialchars($f['detail']) ?></td>
                            <td><?= (int) $f['weight'] ?></td>
                            <td><?= (int) $f['percent'] ?>%</td>
                            <td><?= $weightSum > 0 ? round($f['percent'] * $f['weight'] / $weightSum, 1) : 0 ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <div class="card-footer text-muted small">
                Formula: weighted average of available factor percentages. Factors with no records are excluded, not scored zero.
                This score is informational for your own planning — it is not a credit decision and does not affect your bookings.
            </div>
        </div>
    <?php endif; ?>
</div>
