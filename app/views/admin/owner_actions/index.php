<?php
$items = $items ?? [];
$pendingCount = (int) ($pending_count ?? 0);
$base = defined('BASE_URL') ? rtrim((string) BASE_URL, '/') : '';
$esc = static fn($v): string => htmlspecialchars((string) ($v ?? ''), ENT_QUOTES, 'UTF-8');
$badge = static fn($s) => match($s) { 'ok' => 'success', 'review' => 'primary', 'manual' => 'warning text-dark', default => 'danger' };
$label = static fn($s) => match($s) { 'ok' => 'OK', 'review' => 'Review', 'manual' => 'Manual check', default => 'Pending' };
?>
<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-4">
        <div>
            <h4 class="mb-1"><i class="fas fa-clipboard-check me-2 text-primary"></i>Owner Action Center</h4>
            <p class="text-muted mb-0">External/owner decisions and verifications that agents cannot safely complete. No secrets shown.</p>
        </div>
        <span class="badge bg-<?= $pendingCount > 0 ? 'danger' : 'success' ?> fs-6"><?= $pendingCount ?> pending/manual</span>
    </div>

    <div class="alert alert-info border-0 shadow-sm">This page shows <strong>presence/status only</strong>. It does not expose secret values, does not make live calls, and does not invent legal/financial numbers.</div>

    <div class="card border-0 shadow-sm">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead><tr><th>Item</th><th>Status</th><th>Owner</th><th>Detail</th><th>Action</th></tr></thead>
                <tbody>
                <?php foreach ($items as $it): ?>
                    <tr>
                        <td class="fw-semibold"><?= $esc($it['title'] ?? '') ?></td>
                        <td><span class="badge bg-<?= $esc($badge($it['status'] ?? 'pending')) ?>"><?= $esc($label($it['status'] ?? 'pending')) ?></span></td>
                        <td class="small"><?= $esc($it['owner'] ?? '') ?></td>
                        <td class="small text-muted"><?= $esc($it['detail'] ?? '') ?></td>
                        <td><?php $a = (string)($it['action'] ?? '#'); if ($a !== '#'): ?><a class="btn btn-sm btn-outline-primary" href="<?= $esc($base . $a) ?>">Open</a><?php else: ?><span class="text-muted small">Manual</span><?php endif; ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
