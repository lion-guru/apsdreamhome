<?php
$rows = $rows ?? [];
$grouped = $grouped ?? [];
$esc = static fn ($value): string => htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
?>
<div class="container-fluid px-4 py-4">
    <h4 class="mb-1">Muhurat Dates</h4>
    <p class="text-muted">Upcoming auspicious dates our desk has entered for planning.</p>

    <div class="alert alert-warning">
        Dates are entered by our desk from traditional calendars — please verify with your family priest/panchang before finalising.
    </div>

    <?php $flashSuccess = $this->getFlash('success'); $flashError = $this->getFlash('error'); ?>
    <?php if ($flashSuccess): ?>
        <div class="alert alert-success alert-dismissible fade show"><?= $esc($flashSuccess) ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
    <?php endif; ?>
    <?php if ($flashError): ?>
        <div class="alert alert-danger alert-dismissible fade show"><?= $esc($flashError) ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
    <?php endif; ?>

    <?php if (empty($grouped)): ?>
        <div class="alert alert-info">No upcoming muhurat dates have been entered by our desk yet.</div>
    <?php endif; ?>

    <?php foreach ($grouped as $group): ?>
        <h6 class="mt-4 mb-2 text-uppercase text-muted"><?= $esc($group['label'] ?? '') ?></h6>
        <div class="card border-0 shadow-sm mb-3"><div class="card-body">
            <div class="table-responsive"><table class="table table-sm mb-0">
                <thead><tr><th scope="col">Date</th><th scope="col">Label</th><th scope="col">Notes</th></tr></thead>
                <tbody>
                <?php foreach (($group['rows'] ?? []) as $r): ?>
                    <?php $ts = strtotime((string) ($r['muhurat_date'] ?? '')); ?>
                    <tr>
                        <td class="fw-semibold"><?= $esc($ts !== false ? date('d M Y (l)', $ts) : ($r['muhurat_date'] ?? '')) ?></td>
                        <td><?= $esc($r['label'] ?? '') ?></td>
                        <td><?= $esc($r['notes'] ?? '—') ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table></div>
        </div></div>
    <?php endforeach; ?>
</div>
