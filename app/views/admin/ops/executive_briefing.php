<?php
$reports = $reports ?? [];
$esc = static fn ($value): string => htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
$flashSuccess = $this->getFlash('success');
$flashError = $this->getFlash('error');
?>
<div class="container-fluid py-4">
    <div class="mb-4">
        <h4 class="mb-1"><i class="fas fa-newspaper me-2 text-primary"></i>Executive Briefings</h4>
        <p class="text-muted mb-0">Executive brief reports from <code>storage/logs/</code>. Filename, date and size only — report contents are not rendered here.</p>
    </div>

    <?php if ($flashSuccess): ?>
        <div class="alert alert-success alert-dismissible fade show"><?= $esc($flashSuccess) ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
    <?php endif; ?>
    <?php if ($flashError): ?>
        <div class="alert alert-danger alert-dismissible fade show"><?= $esc($flashError) ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
    <?php endif; ?>

    <?php if (empty($reports)): ?>
        <div class="alert alert-info">No executive brief reports yet — briefs are written to storage/logs/executive_brief_*.md by the scheduled briefing job.</div>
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
