<?php
$posts = $posts ?? [];
$status = $status ?? 'draft';
$base = defined('BASE_URL') ? rtrim(BASE_URL, '/') : '';
$csrf = htmlspecialchars((string) ($_SESSION['csrf_token'] ?? ''), ENT_QUOTES, 'UTF-8');
$esc = static fn ($value): string => htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
$flashSuccess = $this->getFlash('success');
$flashError = $this->getFlash('error');
$statusCls = ['draft' => 'warning', 'scheduled' => 'primary', 'published' => 'success', 'failed' => 'danger'];
?>
<div class="container-fluid py-4">
    <div class="mb-4 d-flex justify-content-between align-items-center flex-wrap gap-2">
        <div>
            <h4 class="mb-1"><i class="fas fa-robot me-2 text-primary"></i>Social Content Queue</h4>
            <p class="text-muted mb-0">AI drafts from real signals (colony availability, site progress). Approve to schedule; auto-post works only for Facebook when META_FB_PAGE_ID + META_ACCESS_TOKEN are configured — otherwise post manually and mark published.</p>
        </div>
        <div class="btn-group btn-group-sm">
            <?php foreach (['draft', 'scheduled', 'published', 'failed'] as $st): ?>
                <a class="btn btn-<?= $status === $st ? 'primary' : 'outline-primary' ?>" href="<?= $base ?>/admin/social-media/content?status=<?= $st ?>"><?= ucfirst($st) ?></a>
            <?php endforeach; ?>
        </div>
    </div>

    <?php if (empty($meta_configured)): ?>
        <div class="alert alert-warning">Facebook auto-post abhi <strong>configured nahi</strong> hai — "Publish now" se manual post karna padega. Token jodna hai to <a href="<?= $base ?>/admin/social-media/settings">Social Media Settings</a> me Page ID + Token daalo (guide wahi page par hai).</div>
    <?php else: ?>
        <div class="alert alert-success">Facebook auto-post <strong>configured</strong> hai — scheduled posts par "Publish now" dabate hi seedha Facebook page par chale jayenge.</div>
    <?php endif; ?>

    <?php if ($flashSuccess): ?>
        <div class="alert alert-success alert-dismissible fade show"><?= $esc($flashSuccess) ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
    <?php endif; ?>
    <?php if ($flashError): ?>
        <div class="alert alert-danger alert-dismissible fade show"><?= $esc($flashError) ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
    <?php endif; ?>

    <?php if (empty($posts)): ?>
        <div class="alert alert-info">No posts in "<?= $esc($status) ?>" right now. Drafts appear here after the daily generator runs (admin AI Employee "Promo AI" or cron_social_content).</div>
    <?php endif; ?>

    <?php foreach ($posts as $p): ?>
    <div class="card border-0 shadow-sm mb-3"><div class="card-body">
        <div class="d-flex justify-content-between flex-wrap gap-2">
            <strong><?= $esc($p['platform'] ?? '') ?></strong>
            <span class="badge bg-<?= $statusCls[$p['status'] ?? ''] ?? 'secondary' ?>"><?= $esc($p['status'] ?? '') ?></span>
        </div>
        <p class="mt-2 mb-2" style="white-space:pre-wrap"><?= $esc($p['post_content'] ?? '') ?></p>
        <p class="small text-muted mb-2">
            Created <?= $esc($p['created_at'] ?? '') ?>
            <?php if (!empty($p['scheduled_date'])): ?>· Scheduled <?= $esc($p['scheduled_date']) ?><?php endif; ?>
            <?php if (!empty($p['post_url'])): ?>· <a href="<?= $esc($p['post_url']) ?>" target="_blank" rel="noopener">Live post</a><?php endif; ?>
        </p>
        <?php if (($p['status'] ?? '') === 'draft'): ?>
        <div class="d-flex gap-2 flex-wrap">
            <form method="POST" action="<?= $base ?>/admin/social-media/content/<?= (int) $p['id'] ?>/approve">
                <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
                <button class="btn btn-sm btn-success" type="submit">Approve &amp; schedule</button>
            </form>
            <form method="POST" action="<?= $base ?>/admin/social-media/content/<?= (int) $p['id'] ?>/reject" onsubmit="return confirm('Delete this draft?');">
                <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
                <button class="btn btn-sm btn-outline-danger" type="submit">Reject</button>
            </form>
        </div>
        <?php elseif (($p['status'] ?? '') === 'scheduled'): ?>
        <div class="d-flex gap-2 flex-wrap align-items-center">
            <form method="POST" action="<?= $base ?>/admin/social-media/content/<?= (int) $p['id'] ?>/publish">
                <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
                <button class="btn btn-sm btn-primary" type="submit">Publish now</button>
            </form>
            <form method="POST" action="<?= $base ?>/admin/social-media/content/<?= (int) $p['id'] ?>/mark-posted" class="d-flex gap-1">
                <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
                <input aria-label="Live post URL" type="url" name="post_url" class="form-control form-control-sm" style="width:280px" placeholder="Paste live post URL" required>
                <button class="btn btn-sm btn-outline-success" type="submit">Mark posted</button>
            </form>
        </div>
        <?php endif; ?>
    </div></div>
    <?php endforeach; ?>
</div>
