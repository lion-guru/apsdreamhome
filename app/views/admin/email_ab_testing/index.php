<?php
$campaigns = $campaigns ?? [];
$esc = static fn ($value): string => htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
$flashSuccess = $this->getFlash('success');
$flashError = $this->getFlash('error');
$statusBadge = [
    'draft' => 'secondary', 'active' => 'success',
    'paused' => 'warning', 'archived' => 'dark',
];
?>
<div class="container-fluid py-4">
    <div class="mb-4">
        <h4 class="mb-1"><i class="fas fa-vial me-2 text-primary"></i>Email A/B Testing</h4>
        <p class="text-muted mb-0">Per-variant sent, opened and clicked counts from the drip email log for campaigns flagged as A/B tests.</p>
    </div>

    <?php if ($flashSuccess): ?>
        <div class="alert alert-success alert-dismissible fade show"><?= $esc($flashSuccess) ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
    <?php endif; ?>
    <?php if ($flashError): ?>
        <div class="alert alert-danger alert-dismissible fade show"><?= $esc($flashError) ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
    <?php endif; ?>

    <?php if (empty($campaigns)): ?>
        <div class="alert alert-info">No A/B campaigns yet — enable 'A/B test' on a drip campaign.</div>
    <?php endif; ?>

    <?php foreach ($campaigns as $c): ?>
    <div class="card border-0 shadow-sm mb-3"><div class="card-body">
        <div class="d-flex justify-content-between flex-wrap gap-2">
            <strong><?= $esc($c['name'] ?? 'Untitled campaign') ?></strong>
            <span class="badge bg-<?= $statusBadge[$c['status'] ?? ''] ?? 'secondary' ?>"><?= $esc(ucwords(str_replace('_', ' ', (string) ($c['status'] ?? '')))) ?></span>
        </div>
        <small class="text-muted">Campaign #<?= (int) ($c['id'] ?? 0) ?> · created <?= $esc($c['created_at'] ?? '') ?></small>

        <div class="table-responsive mt-2">
            <table class="table table-sm align-middle mb-0">
                <thead>
                    <tr>
                        <th>Variant</th><th>Sent</th><th>Opened</th><th>Open rate</th><th>Clicked</th><th>Click rate</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach (($c['variants'] ?? []) as $v): ?>
                    <?php
                    $sent = (int) ($v['sent'] ?? 0);
                    $opened = (int) ($v['opened'] ?? 0);
                    $clicked = (int) ($v['clicked'] ?? 0);
                    $variant = (string) ($v['variant'] ?? '');
                    ?>
                    <tr>
                        <td><?= $variant !== '' ? $esc(strtoupper($variant)) : '— (no sends logged)' ?></td>
                        <td><?= $sent ?></td>
                        <td><?= $opened ?></td>
                        <td><?= $sent > 0 ? number_format(($opened / $sent) * 100, 1) . '%' : '—' ?></td>
                        <td><?= $clicked ?></td>
                        <td><?= $sent > 0 ? number_format(($clicked / $sent) * 100, 1) . '%' : '—' ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div></div>
    <?php endforeach; ?>
</div>
