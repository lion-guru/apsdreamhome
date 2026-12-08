<?php
$rows = $rows ?? [];
$esc = static fn ($v): string => htmlspecialchars((string) ($v ?? ''), ENT_QUOTES, 'UTF-8');
$stageLabel = static fn ($s): string => ucwords(str_replace('_', ' ', (string) ($s ?? '')));
?>
<div class="container-fluid">
    <div class="mb-4">
        <h4 class="mb-1 fw-bold"><i class="fas fa-exchange-alt me-2 text-primary"></i>Cross-Department Handoffs</h4>
        <p class="text-muted mb-0 small">Every department handoff on leads assigned to you (or performed by you) — sales → legal → finance → registration chain, newest first.</p>
    </div>

    <?php if (empty($rows)): ?>
        <div class="alert alert-info">No department handoffs recorded for your leads yet. Handoffs are created from the admin lead desk when a lead moves between departments.</div>
    <?php else: ?>
    <div class="card shadow-sm border-0"><div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead><tr>
                <th scope="col">Lead</th><th scope="col">Handoff</th><th scope="col">By</th><th scope="col">Note</th><th scope="col">When</th>
            </tr></thead>
            <tbody>
            <?php foreach ($rows as $r): ?>
                <tr>
                    <td><strong class="small"><?= $esc($r['lead_name'] ?? ('Lead #' . (int) $r['lead_id'])) ?></strong><br><span class="small text-muted"><?= $esc($r['lead_phone'] ?? '') ?> · <?= $esc($stageLabel($r['lead_status'] ?? '')) ?></span></td>
                    <td class="small"><?= $esc($stageLabel($r['from_stage'] ?? '')) ?> <i class="fas fa-arrow-right text-muted"></i> <strong><?= $esc($stageLabel($r['to_stage'] ?? '')) ?></strong></td>
                    <td class="small"><?= $esc($r['actor_name'] ?? '—') ?></td>
                    <td class="small text-muted"><?= $esc(mb_substr((string) ($r['note'] ?? ''), 0, 140)) ?></td>
                    <td class="small"><?= $esc($r['created_at'] ?? '') ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div></div>
    <?php endif; ?>
</div>
