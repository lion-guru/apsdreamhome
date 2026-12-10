<?php
$delayed = $delayed ?? [];
$upcoming = $upcoming ?? [];
$ratePerDay = (float) ($rate_per_day ?? 0);
$money = static fn($v) => '₹' . number_format((float)$v);
?>
<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
        <div>
            <h4 class="mb-1"><i class="fas fa-hourglass-half me-2 text-primary"></i>Possession Delay Watch</h4>
            <p class="text-muted mb-0">Projects past their committed possession date. Penalty estimates appear only when you enter a per-day rate from the agreement — the system invents no rate.</p>
        </div>
        <form method="GET" action="<?= BASE_URL ?>/admin/delay-penalty" class="d-flex gap-2 align-items-end">
            <div><label class="form-label mb-0" for="rate">Penalty ₹/day (agreement rate)</label><input id="rate" type="number" step="any" min="0" name="rate_per_day" class="form-control form-control-sm" style="width:170px" value="<?= htmlspecialchars((string)($_GET['rate_per_day'] ?? '')) ?>" placeholder="e.g. 5000"></div>
            <button class="btn btn-primary btn-sm" type="submit">Estimate</button>
        </form>
    </div>

    <div class="card border-0 shadow-sm mb-4"><div class="table-responsive">
        <table class="table table-hover align-middle mb-0 aps-mcards">
            <thead><tr><th scope="col">Project</th><th scope="col">Developer</th><th scope="col">Promised possession</th><th scope="col">Days overdue</th><th scope="col">Progress</th><th scope="col">Status</th><?php if ($ratePerDay > 0): ?><th scope="col">Est. penalty @ entered rate</th><?php endif; ?></tr></thead>
            <tbody>
            <?php if (empty($delayed)): ?>
                <tr><td colspan="<?= $ratePerDay > 0 ? 7 : 6 ?>" class="text-center text-muted py-4">No delayed projects right now.</td></tr>
            <?php endif; ?>
            <?php foreach ($delayed as $p): ?>
                <tr>
                    <td class="fw-semibold" data-label="Project"><?= htmlspecialchars($p['name'] ?? '') ?></td>
                    <td data-label="Developer"><?= htmlspecialchars($p['developer_name'] ?? '-') ?></td>
                    <td data-label="Promised possession"><?= htmlspecialchars($p['possession_date'] ?? '') ?></td>
                    <td data-label="Days overdue"><span class="badge bg-danger"><?= (int)($p['days_overdue'] ?? 0) ?> days</span></td>
                    <td data-label="Progress"><?= htmlspecialchars(number_format((float)($p['progress_pct'] ?? 0), 0)) ?>%</td>
                    <td data-label="Status"><span class="badge bg-secondary"><?= htmlspecialchars($p['status'] ?? '-') ?></span></td>
                    <?php if ($ratePerDay > 0): ?><td data-label="Est. penalty @ entered rate"><?= $money(((int)($p['days_overdue'] ?? 0)) * $ratePerDay) ?></td><?php endif; ?>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div></div>

    <?php if (!empty($upcoming)): ?>
    <div class="card border-0 shadow-sm"><div class="card-body">
        <h6 class="mb-3">Possessions due in next 90 days</h6>
        <table class="table table-sm mb-0">
            <thead><tr><th scope="col">Project</th><th scope="col">Developer</th><th scope="col">Possession date</th><th scope="col">Days left</th><th scope="col">Progress</th></tr></thead>
            <tbody>
            <?php foreach ($upcoming as $p): ?>
                <tr><td><?= htmlspecialchars($p['name'] ?? '') ?></td><td><?= htmlspecialchars($p['developer_name'] ?? '-') ?></td><td><?= htmlspecialchars($p['possession_date'] ?? '') ?></td><td><?= (int)($p['days_left'] ?? 0) ?></td><td><?= htmlspecialchars(number_format((float)($p['progress_pct'] ?? 0), 0)) ?>%</td></tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div></div>
    <?php endif; ?>
</div>
