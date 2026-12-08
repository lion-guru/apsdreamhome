<?php
$rows = $rows ?? [];
$esc = static fn ($v): string => htmlspecialchars((string) ($v ?? ''), ENT_QUOTES, 'UTF-8');
?>
<div class="container-fluid py-4">
    <div class="mb-4">
        <h4 class="mb-1"><i class="fas fa-microphone me-2 text-primary"></i>Call Recordings Review</h4>
        <p class="text-muted mb-0">Recent recorded calls for quality review. Playback/download lives in the associate portal with the recording owner — this list shows call context (who, lead, duration) for follow-up.</p>
    </div>

    <?php if (empty($rows)): ?>
        <div class="alert alert-info">No call recordings yet. Recordings made by associates will appear here for review.</div>
    <?php else: ?>
    <div class="card border-0 shadow-sm"><div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead><tr>
                <th scope="col">When</th><th scope="col">Associate</th><th scope="col">Lead</th>
                <th scope="col">Direction / Type</th><th scope="col">Duration</th><th scope="col">Notes</th>
            </tr></thead>
            <tbody>
            <?php foreach ($rows as $r): ?>
                <tr>
                    <td class="small"><?= $esc($r['created_at'] ?? '') ?></td>
                    <td><?= $esc($r['associate_name'] ?? ('Associate #' . (int) ($r['associate_id'] ?? 0))) ?></td>
                    <td><?= $esc($r['lead_name'] ?? ($r['lead_id'] ? ('Lead #' . (int) $r['lead_id']) : '—')) ?></td>
                    <td class="small"><?= $esc(ucfirst((string) ($r['direction'] ?? ''))) ?> / <?= $esc($r['call_type'] ?? '') ?></td>
                    <td class="small"><?= $esc($r['duration'] ?? '') ?><?= !empty($r['duration']) ? 's' : '' ?></td>
                    <td class="small text-muted"><?= $esc(mb_substr((string) ($r['notes'] ?? ''), 0, 120)) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div></div>
    <?php endif; ?>
</div>
