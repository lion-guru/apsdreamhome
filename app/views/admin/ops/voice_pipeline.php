<?php
$voiceStatus = $voice_status ?? ['stored' => [], 'total' => 0, 'active' => null];
$stored = is_array($voiceStatus['stored'] ?? null) ? $voiceStatus['stored'] : [];
$total = (int) ($voiceStatus['total'] ?? count($stored));
$active = $voiceStatus['active'] ?? null;
$esc = static fn ($value): string => htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
$flashSuccess = $this->getFlash('success');
$flashError = $this->getFlash('error');
?>
<div class="container-fluid py-4">
    <div class="mb-4">
        <h4 class="mb-1"><i class="fas fa-phone-volume me-2 text-primary"></i>Voice Pipeline</h4>
        <p class="text-muted mb-0">Stored voice provider configurations. Provider names only — stored credential values are never shown. &ldquo;Stored&rdquo; means a config exists at rest, not that its keys are valid.</p>
    </div>

    <?php if ($flashSuccess): ?>
        <div class="alert alert-success alert-dismissible fade show"><?= $esc($flashSuccess) ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
    <?php endif; ?>
    <?php if ($flashError): ?>
        <div class="alert alert-danger alert-dismissible fade show"><?= $esc($flashError) ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
    <?php endif; ?>

    <div class="alert alert-warning">Voice STT/TTS conversation pipeline is not wired — provider credentials are stored but unproven; live dialing stays owner-gated (--execute).</div>

    <div class="card border-0 shadow-sm mb-3"><div class="card-body">
        <div class="d-flex justify-content-between flex-wrap gap-2">
            <strong>Stored provider configs</strong>
            <span class="badge bg-primary"><?= $esc((string) $total) ?> stored</span>
        </div>
        <?php if (empty($stored)): ?>
            <p class="small text-muted mb-0 mt-1">No voice provider configs stored yet.</p>
        <?php else: ?>
            <p class="small mb-1 mt-1">
                <?php foreach ($stored as $provider): ?>
                    <span class="badge bg-secondary"><?= $esc($provider) ?></span>
                <?php endforeach; ?>
            </p>
            <small class="text-muted"><?= $esc(implode(', ', array_map(static fn ($p): string => (string) $p, $stored))) ?></small>
        <?php endif; ?>
        <div class="mt-2">
            <small class="text-muted">
                Active provider:
                <?php if ($active !== null && (string) $active !== ''): ?>
                    <strong><?= $esc($active) ?></strong>
                <?php else: ?>
                    none selected
                <?php endif; ?>
            </small>
        </div>
    </div></div>
</div>
