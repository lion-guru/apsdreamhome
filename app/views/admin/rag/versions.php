<?php
/**
 * RAG document version history (backlog #12): snapshot list, summary diff
 * vs current content, rollback (which snapshots current content first and
 * re-embeds through the existing pipeline — external provider calls).
 */
$doc = $doc ?? [];
$versions = $versions ?? [];
$diff = $diff ?? null;
$csrf = $csrf ?? ($_SESSION['csrf_token'] ?? '');
$base = defined('BASE_URL') ? BASE_URL : '';
$esc = static fn ($value): string => htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
$docId = (int) ($doc['id'] ?? 0);
?>
<div class="container-fluid px-4 py-3">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <div>
            <h2 class="mb-1 fw-bold"><i class="fas fa-history me-2 text-primary"></i>Version History</h2>
            <p class="text-muted mb-0">
                <a href="<?= $base ?>/admin/rag">RAG Knowledge Base</a> /
                <strong><?= $esc($doc['title'] ?? ('Document #' . $docId)) ?></strong>
                (source: <?= $esc($doc['source'] ?? '-') ?>, visibility: <?= $esc($doc['visibility'] ?? '-') ?>)
            </p>
        </div>
        <form method="POST" action="<?= $base ?>/admin/rag/documents/<?= $docId ?>/snapshot">
            <input type="hidden" name="csrf_token" value="<?= $esc($csrf) ?>">
            <button type="submit" class="btn btn-outline-primary btn-sm"><i class="fas fa-camera me-1"></i>Snapshot current now</button>
        </form>
    </div>

    <?php if ($flash = ($this->getFlash('success') ?? null)): ?>
        <div class="alert alert-success"><?= $esc($flash) ?></div>
    <?php endif; ?>
    <?php if ($flash = ($this->getFlash('error') ?? null)): ?>
        <div class="alert alert-danger"><?= $esc($flash) ?></div>
    <?php endif; ?>

    <div class="alert alert-warning small">
        Re-uploading an existing title replaces its content — the previous version is saved first as a snapshot.
        Rollback restores a snapshot and **re-embeds every chunk (external provider calls)**; the content being replaced is snapshotted first, so nothing is lost.
        Diff below is a summary (field equality + counts + line added/removed counts), not a word diff.
    </div>

    <?php if ($diff): ?>
    <div class="card mb-4">
        <div class="card-header"><h5 class="mb-0">Summary diff — v<?= (int) ($diff['version']['version_no'] ?? 0) ?> vs current</h5></div>
        <div class="card-body">
            <div class="row g-3">
                <div class="col-md-4">
                    <h6>Fields</h6>
                    <ul class="list-unstyled small mb-0">
                        <?php foreach (($diff['fields'] ?? []) as $field => $same): ?>
                            <li><?= $esc(ucfirst($field)) ?>: <?= $same ? '<span class="text-success">same</span>' : '<span class="text-danger">changed</span>' ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
                <div class="col-md-4">
                    <h6>Counts (version → current)</h6>
                    <ul class="list-unstyled small mb-0">
                        <li>Characters: <?= (int) ($diff['version']['char_count'] ?? 0) ?> → <?= (int) ($diff['current']['char_count'] ?? 0) ?></li>
                        <li>Words: <?= (int) ($diff['version']['word_count'] ?? 0) ?> → <?= (int) ($diff['current']['word_count'] ?? 0) ?></li>
                        <li>Chunks: <?= (int) ($diff['version']['chunk_count'] ?? 0) ?> → <?= (int) ($diff['current']['chunk_count'] ?? 0) ?></li>
                    </ul>
                </div>
                <div class="col-md-4">
                    <h6>Lines (count, not aligned diff)</h6>
                    <ul class="list-unstyled small mb-0">
                        <li>Added vs version: <?= (int) ($diff['lines_added'] ?? 0) ?></li>
                        <li>Removed vs version: <?= (int) ($diff['lines_removed'] ?? 0) ?></li>
                        <li class="text-muted">Version hash: <code><?= $esc(substr((string) ($diff['version']['content_hash'] ?? ''), 0, 12)) ?>…</code></li>
                        <li class="text-muted">Current hash: <code><?= $esc(substr((string) ($diff['current']['content_hash'] ?? ''), 0, 12)) ?>…</code></li>
                    </ul>
                </div>
            </div>
            <?php if (!empty($diff['content_preview'])): ?>
            <details class="mt-3">
                <summary class="small text-muted">Version content preview (first 4000 chars)</summary>
                <pre class="border rounded p-2 mt-2 small" style="white-space:pre-wrap"><?= $esc($diff['content_preview']) ?></pre>
            </details>
            <?php endif; ?>
        </div>
    </div>
    <?php endif; ?>

    <div class="card">
        <div class="card-header"><h5 class="mb-0">Snapshots</h5></div>
        <div class="table-responsive">
            <table class="table table-hover mb-0 align-middle">
                <thead>
                    <tr><th scope="col">Version</th><th scope="col">Reason</th><th scope="col">Created</th><th scope="col">By</th><th scope="col">Chars / Words / Chunks</th><th scope="col">Embedding model</th><th scope="col">Hash</th><th scope="col">Actions</th></tr>
                </thead>
                <tbody>
                <?php if (!$versions): ?>
                    <tr><td colspan="8" class="text-center text-muted py-4">No versions yet — a snapshot is saved automatically when this title is re-uploaded with changed content, or use “Snapshot current now” above.</td></tr>
                <?php else: foreach ($versions as $v): ?>
                    <tr>
                        <td><span class="badge bg-primary">v<?= (int) $v['version_no'] ?></span></td>
                        <td><?= $esc($v['reason'] ?? '-') ?></td>
                        <td><?= $esc($v['created_at'] ?? '-') ?></td>
                        <td><?= (int) ($v['created_by'] ?? 0) ?: '—' ?></td>
                        <td><?= (int) ($v['char_count'] ?? 0) ?> / <?= (int) ($v['word_count'] ?? 0) ?> / <?= (int) ($v['chunk_count'] ?? 0) ?></td>
                        <td class="small"><?= $esc($v['embedding_model'] ?? 'unknown') ?></td>
                        <td><code class="small"><?= $esc(substr((string) ($v['content_hash'] ?? ''), 0, 12)) ?>…</code></td>
                        <td class="text-nowrap">
                            <a href="<?= $base ?>/admin/rag/documents/<?= $docId ?>/versions?diff=<?= (int) $v['id'] ?>" class="btn btn-sm btn-outline-secondary">Diff</a>
                            <form method="POST" action="<?= $base ?>/admin/rag/documents/<?= $docId ?>/rollback" class="d-inline" onsubmit="return confirm('Roll back to v<?= (int) $v['version_no'] ?>? Current content will be snapshotted first, then re-embedded (provider calls). Visibility stays as it is now — it is not restored from the snapshot.')">
                                <input type="hidden" name="csrf_token" value="<?= $esc($csrf) ?>">
                                <input type="hidden" name="version_id" value="<?= (int) $v['id'] ?>">
                                <button type="submit" class="btn btn-sm btn-outline-warning">Roll back</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
