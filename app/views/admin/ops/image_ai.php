<?php
$ocrEngine = $ocr_engine ?? ['available' => false, 'binary' => null];
$available = !empty($ocrEngine['available']);
$binary = $ocrEngine['binary'] ?? null;
$esc = static fn ($value): string => htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
$flashSuccess = $this->getFlash('success');
$flashError = $this->getFlash('error');
?>
<div class="container-fluid py-4">
    <div class="mb-4">
        <h4 class="mb-1"><i class="fas fa-image me-2 text-primary"></i>Image AI</h4>
        <p class="text-muted mb-0">Image analysis status. Tesseract availability is checked via the same lookup the OCR desk uses — <code>OcrService::ocrEngineStatus()</code> — which checks <code>OCR_TESSERACT_BIN</code>, known install paths, then PATH.</p>
    </div>

    <?php if ($flashSuccess): ?>
        <div class="alert alert-success alert-dismissible fade show"><?= $esc($flashSuccess) ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
    <?php endif; ?>
    <?php if ($flashError): ?>
        <div class="alert alert-danger alert-dismissible fade show"><?= $esc($flashError) ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
    <?php endif; ?>

    <?php if ($available): ?>
        <div class="alert alert-success">Tesseract OCR engine: <strong>active</strong> (<?= $esc($binary) ?>). Document images can be text-extracted for real via the OCR desk.</div>
    <?php else: ?>
        <div class="alert alert-warning">Tesseract OCR engine: <strong>not installed</strong> on this server. Processing will fail honestly with an engine-missing message — install tesseract or set <code>OCR_TESSERACT_BIN</code> to enable real extraction. No sample data is fabricated.</div>
    <?php endif; ?>

    <div class="card border-0 shadow-sm mb-3"><div class="card-body">
        <div class="d-flex justify-content-between flex-wrap gap-2">
            <strong>Property-photo analysis</strong>
            <span class="badge bg-<?= $available ? 'success' : 'warning' ?>"><?= $available ? 'OCR engine found' : 'OCR engine missing' ?></span>
        </div>
        <p class="small mb-1 mt-1">Property-photo analysis is filename-inference only; a true vision provider is not wired.</p>
        <small class="text-muted">
            Tesseract performs text extraction only — its presence does not mean photo content is understood by a vision model.
        </small>
    </div></div>
</div>
