<?php
$rows = $rows ?? [];
$esc = static fn ($v): string => htmlspecialchars((string) ($v ?? ''), ENT_QUOTES, 'UTF-8');
$platformBadge = ['facebook' => 'primary', 'instagram' => 'danger', 'youtube' => 'danger', 'linkedin' => 'info', 'twitter' => 'dark', 'x' => 'dark'];
?>
<div class="container-fluid py-4">
    <div class="mb-4">
        <h4 class="mb-1"><i class="fas fa-share-alt me-2 text-primary"></i>Company Social Posts</h4>
        <p class="text-muted mb-0">Approved posts from the marketing desk (AI-drafted, human-approved). Copy a caption and share it on your own social channels to support company pages — posting to company pages stays with the marketing desk.</p>
    </div>

    <?php if (empty($rows)): ?>
        <div class="alert alert-info">No scheduled or published posts right now. New approved posts will appear here.</div>
    <?php else: ?>
    <div class="row g-3">
        <?php foreach ($rows as $p): ?>
        <div class="col-md-6">
            <div class="card border-0 shadow-sm h-100"><div class="card-body">
                <div class="d-flex justify-content-between flex-wrap gap-2 mb-2">
                    <span class="badge bg-<?= $platformBadge[strtolower((string) ($p['platform'] ?? ''))] ?? 'secondary' ?>"><?= $esc(ucfirst((string) ($p['platform'] ?? ''))) ?></span>
                    <span class="badge bg-<?= ($p['status'] ?? '') === 'published' ? 'success' : 'warning' ?>"><?= $esc(ucfirst((string) ($p['status'] ?? ''))) ?></span>
                </div>
                <p class="small mb-2" style="white-space:pre-wrap"><?= $esc($p['post_content'] ?? '') ?></p>
                <small class="text-muted d-block mb-2">
                    <?= !empty($p['scheduled_date']) ? 'Scheduled: ' . $esc($p['scheduled_date']) . ' · ' : '' ?>created <?= $esc($p['created_at'] ?? '') ?>
                </small>
                <div class="d-flex gap-2 flex-wrap">
                    <button type="button" class="btn btn-outline-primary btn-sm copy-caption" data-caption="<?= $esc($p['post_content'] ?? '') ?>"><i class="fas fa-copy me-1"></i>Copy caption</button>
                    <?php if (!empty($p['post_url'])): ?>
                        <a class="btn btn-outline-success btn-sm" href="<?= $esc($p['post_url']) ?>" target="_blank" rel="noopener"><i class="fas fa-external-link-alt me-1"></i>View live post</a>
                    <?php endif; ?>
                </div>
            </div></div>
        </div>
        <?php endforeach; ?>
    </div>
    <script>
    document.querySelectorAll('.copy-caption').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var text = btn.getAttribute('data-caption') || '';
            function done() {
                var old = btn.innerHTML;
                btn.innerHTML = '<i class="fas fa-check me-1"></i>Copied';
                setTimeout(function () { btn.innerHTML = old; }, 1800);
            }
            if (navigator.clipboard && navigator.clipboard.writeText) {
                navigator.clipboard.writeText(text).then(done, function () { window.prompt('Copy this caption:', text); });
            } else {
                window.prompt('Copy this caption:', text);
            }
        });
    });
    </script>
    <?php endif; ?>
</div>
