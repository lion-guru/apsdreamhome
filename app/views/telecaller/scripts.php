<?php
$scripts = $scripts ?? [];
$base = BASE_URL ?? '';
?>
<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
        <div>
            <h4 class="mb-1"><i class="fas fa-scroll me-2 text-primary"></i>Calling Scripts</h4>
            <p class="text-muted mb-0">Published scripts for your calls</p>
        </div>
        <div class="d-flex gap-2">
            <span class="badge bg-primary fs-6"><?= count($scripts) ?> Scripts</span>
            <a class="btn btn-outline-primary btn-sm" href="<?= $base ?>/telecaller/dashboard"><i class="fas fa-phone-volume me-1"></i>My Desk</a>
            <a class="btn btn-outline-secondary btn-sm" href="<?= $base ?>/telecaller/performance"><i class="fas fa-chart-line me-1"></i>My Performance</a>
        </div>
    </div>

    <?php if (empty($scripts)): ?>
        <div class="card border-0 shadow-sm">
            <div class="card-body text-center text-muted py-4">No scripts published yet — ask your manager</div>
        </div>
    <?php endif; ?>

    <?php foreach ($scripts as $script): ?>
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header fw-bold d-flex justify-content-between align-items-center flex-wrap gap-2">
                <span><?= htmlspecialchars($script['script_name'] ?? 'Untitled script') ?></span>
                <span class="d-flex gap-1">
                    <?php if (!empty($script['category'])): ?>
                        <span class="badge bg-secondary"><?= htmlspecialchars($script['category']) ?></span>
                    <?php endif; ?>
                    <?php if (!empty($script['language'])): ?>
                        <span class="badge bg-info text-dark"><?= htmlspecialchars($script['language']) ?></span>
                    <?php endif; ?>
                    <?php if (!empty($script['target_persona'])): ?>
                        <span class="badge bg-light text-dark border"><?= htmlspecialchars($script['target_persona']) ?></span>
                    <?php endif; ?>
                </span>
            </div>
            <div class="card-body">
                <?php if (!empty($script['greeting_text'])): ?>
                    <h6 class="fw-bold">Greeting</h6>
                    <p class="mb-3"><?= nl2br(htmlspecialchars($script['greeting_text'])) ?></p>
                <?php endif; ?>
                <?php if (!empty($script['main_body'])): ?>
                    <h6 class="fw-bold">Main body</h6>
                    <p class="mb-3"><?= nl2br(htmlspecialchars($script['main_body'])) ?></p>
                <?php endif; ?>
                <?php if (!empty($script['objection_handling'])): ?>
                    <h6 class="fw-bold">Objection handling</h6>
                    <p class="mb-3"><?= nl2br(htmlspecialchars($script['objection_handling'])) ?></p>
                <?php endif; ?>
                <?php if (!empty($script['closing_text'])): ?>
                    <h6 class="fw-bold">Closing</h6>
                    <p class="mb-0"><?= nl2br(htmlspecialchars($script['closing_text'])) ?></p>
                <?php endif; ?>
            </div>
        </div>
    <?php endforeach; ?>
</div>
