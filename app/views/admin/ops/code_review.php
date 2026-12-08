<?php
$reports = $reports ?? [];
$esc = static fn ($value): string => htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
$flashSuccess = $this->getFlash('success');
$flashError = $this->getFlash('error');
?>
<div class="container-fluid py-4">
    <div class="mb-4">
        <h4 class="mb-1"><i class="fas fa-clipboard-check me-2 text-primary"></i>Nightly Code Review</h4>
        <p class="text-muted mb-0">Nightly code-review reports from <code>storage/logs/code_review/</code>. Filename, date and size only — report contents are not rendered here.</p>
    </div>

    <?php if ($flashSuccess): ?>
        <div class="alert alert-success alert-dismissible fade show"><?= $esc($flashSuccess) ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
    <?php endif; ?>
    <?php if ($flashError): ?>
        <div class="alert alert-danger alert-dismissible fade show"><?= $esc($flashError) ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
    <?php endif; ?>

    <?php if (empty($reports)): ?>
        <div class="alert alert-info">No nightly code-review reports yet — script scripts/nightly_code_review.php runs via the master cron runner (DAILY task).</div>
    <?php endif; ?>

    <?php foreach ($reports as $r): ?>
    <div class="card border-0 shadow-sm mb-3"><div class="card-body">
        <div class="d-flex justify-content-between flex-wrap gap-2">
            <strong><?= $esc($r['filename'] ?? '') ?></strong>
            <span class="badge bg-secondary"><?= $esc(number_format((float) ($r['size_kb'] ?? 0), 1)) ?> KB</span>
        </div>
        <small class="text-muted">
            Modified <?= $esc($r['modified_at'] ?? '') ?>
        </small>
    </div></div>
    <?php endforeach; ?>
</div>
