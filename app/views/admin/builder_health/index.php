<?php
$rows = $rows ?? [];
$segCls = ['Green' => 'success', 'Yellow' => 'warning text-dark', 'Red' => 'danger'];
?>
<div class="container-fluid py-4">
    <h4 class="mb-1"><i class="fas fa-building me-2 text-primary"></i>Builder Health</h4>
    <p class="text-muted">Per-developer delivery record from projects: completion share ×70 + average progress ×30 − 10 per delayed project (possession date passed, not completed). Heuristic for review, not a credit rating.</p>

    <div class="card border-0 shadow-sm"><div class="table-responsive">
        <table class="table table-hover align-middle mb-0 aps-mcards">
            <thead><tr><th scope="col">Developer</th><th scope="col">Contact</th><th scope="col">Register</th><th scope="col">Health</th><th scope="col">Projects</th><th scope="col">Completed</th><th scope="col">In progress</th><th scope="col">Delayed</th><th scope="col">Cancelled</th><th scope="col">Avg progress</th><th scope="col">Nearest possession</th></tr></thead>
            <tbody>
            <?php if (empty($rows)): ?>
                <tr><td colspan="11" class="text-center text-muted py-4">No projects recorded yet.</td></tr>
            <?php endif; ?>
            <?php foreach ($rows as $r): ?>
                <tr>
                    <td data-label="Developer" class="fw-semibold"><?= htmlspecialchars($r['developer_name'] ?? 'Unspecified') ?></td>
                    <td data-label="Contact"><small><?= htmlspecialchars($r['developer_contact'] ?? '') ?><?= !empty($r['developer_phone']) ? '<br>' . htmlspecialchars($r['developer_phone']) : '' ?><?= !empty($r['developer_email']) ? '<br>' . htmlspecialchars($r['developer_email']) : '' ?><?= empty($r['developer_contact']) && empty($r['developer_phone']) && empty($r['developer_email']) ? '<span class="text-muted">—</span>' : '' ?></small></td>
                    <td data-label="Register"><?php if (!empty($r['registered_id'])): ?><span class="badge bg-<?= ($r['registered_kyc'] ?? '') === 'verified' ? 'success' : 'warning text-dark' ?>">Registered · KYC <?= htmlspecialchars($r['registered_kyc'] ?? 'pending') ?></span><?php else: ?><span class="badge bg-secondary">Not in register</span><?php endif; ?></td>
                    <td data-label="Health"><span class="badge bg-<?= $segCls[$r['segment'] ?? 'Yellow'] ?? 'secondary' ?>"><?= (int)($r['health_score'] ?? 0) ?> · <?= htmlspecialchars($r['segment'] ?? 'Yellow') ?></span></td>
                    <td data-label="Projects"><?= (int)($r['total'] ?? 0) ?></td>
                    <td data-label="Completed"><?= (int)($r['completed'] ?? 0) ?> (<?= htmlspecialchars((string)($r['completion_rate'] ?? 0)) ?>%)</td>
                    <td data-label="In progress"><?= (int)($r['in_progress'] ?? 0) ?></td>
                    <td data-label="Delayed"><?= !empty($r['delayed_count']) ? '<span class="badge bg-danger">' . (int)$r['delayed_count'] . '</span>' : '0' ?></td>
                    <td data-label="Cancelled"><?= (int)($r['cancelled'] ?? 0) ?></td>
                    <td data-label="Avg progress"><?= htmlspecialchars(number_format((float)($r['avg_progress'] ?? 0), 0)) ?>%</td>
                    <td data-label="Nearest possession"><small><?= htmlspecialchars($r['nearest_possession'] ?? '—') ?></small></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div></div>
</div>
