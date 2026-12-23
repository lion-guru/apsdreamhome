<?php
/**
 * RAG Knowledge Base admin desk (Session 341)
 * Health card + model switch + re-embed + document inventory.
 */
$page_title = $page_title ?? 'RAG Knowledge Base';
$health = $health ?? [];
$documents = $documents ?? [];
$csrf = $csrf ?? ($_SESSION['csrf_token'] ?? '');
$base = defined('BASE_URL') ? BASE_URL : '';
$degraded = !empty($health['degraded']);
$stale = (int)($health['stale_chunks'] ?? 0);
$total = (int)($health['total_chunks'] ?? 0);
$stored = $health['stored_models'] ?? [];
?>
<div class="container-fluid px-4 py-3">

    <div class="d-flex justify-content-between align-items-center mb-3">
        <div>
            <h2 class="mb-1 fw-bold"><i class="fas fa-brain me-2 text-primary"></i>RAG Knowledge Base</h2>
            <p class="text-muted mb-0">Semantic search over your own documents. Embedding provider, health and re-indexing.</p>
        </div>
        <a href="<?= $base ?>/admin/ai-settings" class="btn btn-outline-primary"><i class="fas fa-cog me-1"></i>API Keys</a>
    </div>

    <?php if ($degraded): ?>
    <div class="alert alert-danger">
        <i class="fas fa-exclamation-triangle me-2"></i>
        <strong>Embedding provider degraded.</strong> The last probe fell back to <code>hash-placeholder-v2</code>,
        which means RAG search quality is NOT real semantic matching right now.
        <?php if (empty($health['gemini_key_set']) && empty($health['hf_key_set'])): ?>
        No embedding key is configured — add a Gemini API key in
        <a href="<?= $base ?>/admin/ai-settings">AI Settings</a> (free tier is enough).
        <?php endif; ?>
    </div>
    <?php endif; ?>

    <?php if (($health['corpus_dim_coverage_pct'] ?? 100) < 100): ?>
    <div class="alert alert-danger">
        <i class="fas fa-search-minus me-2"></i>
        <strong>Search unreachable for <?= htmlspecialchars(number_format(100 - (float)($health['corpus_dim_coverage_pct'] ?? 0), 1)) ?>% of the corpus.</strong>
        Only <code><?= (int)($health['corpus_dim_searchable'] ?? 0) ?> of <?= (int)($health['corpus_dim_checked'] ?? 0) ?> chunks</code>
        match the query embedding's dimension (<?= (int)($health['probe_dimension'] ?? 0) ?>-dim).
        Chunks stored at other dimensions are silently skipped by search — wait for the provider quota reset and
        re-embed the tail chunks, or restore from <code>backups/db/ai_knowledge_chunks_pre_reindex_s555.sql</code>.
    </div>
    <?php endif; ?>

    <?php if ($stale > 0): ?>
    <div class="alert alert-warning">
        <i class="fas fa-sync-alt me-2"></i>
        <strong><?= $stale ?> of <?= $total ?> chunks</strong> still carry a placeholder vector.
        Run <strong>Re-embed</strong> below to upgrade them to the active provider.
    </div>
    <?php endif; ?>

    <!-- Health card -->
    <div class="row g-3 mb-3">
        <div class="col-md-3">
            <div class="card h-100"><div class="card-body">
                <div class="text-muted small">Provider</div>
                <div class="h5 mb-0">
                    <?php if ($degraded): ?>
                        <span class="text-danger"><i class="fas fa-times-circle me-1"></i>degraded</span>
                    <?php else: ?>
                        <span class="text-success"><i class="fas fa-check-circle me-1"></i><?= htmlspecialchars($health['probe_provider'] ?? '?') ?></span>
                    <?php endif; ?>
                </div>
                <div class="small text-muted"><?= htmlspecialchars($health['probe_model'] ?? '') ?></div>
            </div></div>
        </div>
        <div class="col-md-3">
            <div class="card h-100"><div class="card-body">
                <div class="text-muted small">Vector dimension</div>
                <div class="h5 mb-0"><?= (int)($health['probe_dimension'] ?? 0) ?><span class="fs-6 text-muted">-dim</span></div>
                <div class="small text-muted"><?= htmlspecialchars($health['configured_model'] ?? '') ?></div>
            </div></div>
        </div>
        <div class="col-md-3">
            <div class="card h-100"><div class="card-body">
                <div class="text-muted small">Search coverage</div>
                <div class="h5 mb-0">
                    <?php if (($health['corpus_dim_coverage_pct'] ?? 100) >= 100): ?>
                        <span class="text-success">100%</span>
                    <?php else: ?>
                        <span class="text-danger"><?= htmlspecialchars(number_format((float)($health['corpus_dim_coverage_pct'] ?? 0), 1)) ?>%</span>
                    <?php endif; ?>
                </div>
                <div class="small text-muted">chunks match query dimension</div>
            </div></div>
        </div>
        <div class="col-md-3">
            <div class="card h-100"><div class="card-body">
                <div class="text-muted small">Chunks</div>
                <div class="h5 mb-0"><?= $total ?></div>
                <div class="small text-muted">
                    <?php if ($stale > 0): ?>
                        <span class="text-warning"><?= $stale ?> stale</span>
                    <?php else: ?>
                        <span class="text-success">all real</span>
                    <?php endif; ?>
                </div>
            </div></div>
        </div>
        <div class="col-md-3">
            <div class="card h-100"><div class="card-body">
                <div class="text-muted small">Keys</div>
                <div class="h6 mb-0">
                    <i class="fas fa-key me-1 text-<?= !empty($health['gemini_key_set']) ? 'success' : 'secondary' ?>"></i>Gemini
                    <i class="fas fa-key ms-2 me-1 text-<?= !empty($health['openrouter_key_set']) ? 'success' : 'secondary' ?>"></i>OpenRouter
                    <i class="fas fa-key ms-2 me-1 text-<?= !empty($health['hf_key_set']) ? 'success' : 'secondary' ?>"></i>HF
                </div>
                <?php if (!empty($health['openrouter_last_error'])): ?>
                    <div class="small text-warning">OpenRouter: <?= htmlspecialchars((string)$health['openrouter_last_error']) ?></div>
                <?php endif; ?>
                <div class="small text-muted">corpus OR vectors: <?= (int)($health['openrouter_filled'] ?? 0) ?>/<?= (int)($health['total_chunks'] ?? 0) ?> (<?= htmlspecialchars(number_format((float)($health['openrouter_coverage_pct'] ?? 0), 1)) ?>%)</div>
                <?php if (!empty($health['hf_last_error'])): ?>
                    <div class="small text-warning">HF: <?= htmlspecialchars((string)$health['hf_last_error']) ?></div>
                <?php endif; ?>
                <?php if (!empty($health['gemini_last_error'])): ?>
                    <div class="small text-warning">Gemini: <?= htmlspecialchars((string)$health['gemini_last_error']) ?></div>
                <?php endif; ?>
            </div></div>
        </div>
    </div>

    <!-- Model + re-embed -->
    <div class="card mb-3">
        <div class="card-header"><h5 class="mb-0"><i class="fas fa-sliders-h me-2"></i>Embedding provider &amp; re-index</h5></div>
        <div class="card-body">
            <form id="ragModelForm" class="row g-3 align-items-end">
                <div class="col-md-4">
                    <label class="form-label small">Embedding model</label>
                    <select aria-label="Model" class="form-select" name="model" id="ragModel">
                        <option value="gemini-embedding-001" <?= (($health['configured_model'] ?? '') === 'gemini-embedding-001') ? 'selected' : '' ?>>Gemini gemini-embedding-001 (FREE, 3072-dim)</option>
                        <option value="openrouter-text-embedding-3-small" <?= (($health['configured_model'] ?? '') === 'openrouter-text-embedding-3-small') ? 'selected' : '' ?>>OpenRouter text-embedding-3-small (1536-dim)</option>
                        <option value="hf-all-MiniLM-L6-v2" <?= (($health['configured_model'] ?? '') === 'hf-all-MiniLM-L6-v2') ? 'selected' : '' ?>>HuggingFace all-MiniLM-L6-v2 (needs PRO)</option>
                    </select>
                    <div class="form-text">Embedding chain: Gemini &rarr; OpenRouter &rarr; HuggingFace &rarr; placeholder. A provider switch is only saved after a live probe succeeds.</div>
                </div>
                <div class="col-md-3">
                    <label class="form-label small">Mode</label>
                    <select aria-label="Mode" class="form-select" name="mode">
                        <option value="incremental">Stale chunks only (idempotent)</option>
                        <option value="force">Force — rewrite every chunk</option>
                    </select>
                </div>
                <div class="col-md-5 d-flex gap-2">
                    <button type="button" class="btn btn-outline-success" id="ragTestBtn"><i class="fas fa-vial me-1"></i>Test probe</button>
                    <button type="submit" class="btn btn-primary"><i class="fas fa-save me-1"></i>Save model</button>
                    <button type="button" class="btn btn-outline-secondary" id="ragReembedBtn"><i class="fas fa-sync-alt me-1"></i>Re-embed now</button>
                </div>
            </form>
            <div id="ragProbeResult" class="mt-2"></div>
            <div id="ragResult" class="mt-3"></div>
        </div>
    </div>

    <!-- Stored model composition -->
    <?php if ($stored): ?>
    <div class="card mb-3">
        <div class="card-header"><h2  class="fs-6 fw-semibold mb-0">Stored chunk composition</h2></div>
        <div class="card-body py-2">
            <?php foreach ($stored as $model => $n): ?>
                <span class="badge <?= str_contains((string)$model, 'hash-placeholder') ? 'bg-warning text-dark' : 'bg-success' ?> me-1">
                    <?= htmlspecialchars((string)$model) ?> = <?= (int)$n ?>
                </span>
            <?php endforeach; ?>
        </div>
    </div>
    <?php endif; ?>

    <!-- Upload document -->
    <div class="card mb-3">
        <div class="card-header"><h5 class="mb-0"><i class="fas fa-upload me-2"></i>Upload document to knowledge base</h5></div>
        <div class="card-body">
            <form method="post" action="<?= $base ?>/admin/rag/upload" enctype="multipart/form-data" class="row g-3 align-items-end">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf, ENT_QUOTES, 'UTF-8') ?>">
                <div class="col-md-4">
                    <label class="form-label small" for="ragDocument">File (.txt, .md)</label>
                    <input class="form-control" type="file" id="ragDocument" name="document" accept=".txt,.md,text/plain,text/markdown" required>
                    <div class="form-text">Max 5MB. PDF is not supported yet (no PDF text extractor is installed) — upload PDF content as .txt/.md instead. The file is stored with a server-generated name, then chunked and embedded with the current provider.</div>
                </div>
                <div class="col-md-5">
                    <label class="form-label small" for="ragTitle">Title (optional)</label>
                    <input class="form-control" type="text" id="ragTitle" name="title" maxlength="255" placeholder="Defaults to the file name">
                </div>
                <div class="col-md-3">
                    <button class="btn btn-primary" type="submit"><i class="fas fa-upload me-1"></i>Upload &amp; index</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Documents -->
    <div class="card">
        <div class="card-header"><h5 class="mb-0"><i class="fas fa-book me-2"></i>Indexed documents</h5></div>
        <div class="table-responsive">
            <table class="table table-hover mb-0 align-middle aps-mcards">
                <thead>
                    <tr>
                        <th scope="col">#</th><th scope="col">Title</th><th scope="col">Category</th><th scope="col">Source</th>
                        <th scope="col" class="text-center">Chunks</th><th scope="col">Status</th><th scope="col" class="text-center">Versions</th>
                    </tr>
                </thead>
                <tbody>
                <?php if (!$documents): ?>
                    <tr><td colspan="7" class="text-center text-muted py-4">No knowledge-base documents yet.</td></tr>
                <?php else: foreach ($documents as $doc): ?>
                    <tr>
                        <td><?= (int)$doc['id'] ?></td>
                        <td data-label="Title"><?= htmlspecialchars((string)$doc['title']) ?></td>
                        <td data-label="Category"><?= htmlspecialchars((string)($doc['tags'] ?? '-')) ?></td>
                        <td class="text-muted small" data-label="Source"><?= htmlspecialchars((string)($doc['source'] ?? '-')) ?></td>
                        <td class="text-center" data-label="Chunks"><?= (int)($doc['chunk_count'] ?? 0) ?></td>
                        <td data-label="Status">
                            <?php if ((int)$doc['is_active'] === 1): ?>
                                <span class="badge bg-success">active</span>
                            <?php else: ?>
                                <span class="badge bg-secondary">off</span>
                            <?php endif; ?>
                        </td>
                        <td class="text-center" data-label="Versions">
                            <a href="<?= $base ?>/admin/rag/documents/<?= (int)$doc['id'] ?>/versions" class="text-decoration-none">
                                <span class="badge bg-secondary"><?= (int)($doc['version_count'] ?? 0) ?></span> History
                            </a>
                        </td>
                    </tr>
                <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script nonce="<?= $GLOBALS['csp_nonce'] ?? '' ?>">
(function () {
    const CSRF = <?= json_encode($csrf) ?>;
    const BASE = <?= json_encode($base) ?>;
    const out = document.getElementById('ragResult');

    function render(d) {
        if (!out) return;
        if (d.success) {
            let extra = '';
            if (d.reembed) {
                extra = `<div class="small mt-1">re-embedded ${d.reembed.reembedded}/${d.reembed.total}, ` +
                        `${d.reembed.skipped} skipped, ${d.reembed.failed} failed (provider: ${d.reembed.active_provider}).</div>`;
            }
            out.innerHTML = `<div class="alert alert-success mb-0">${d.message}${extra}</div>`;
            setTimeout(() => location.reload(), 2500);
        } else {
            out.innerHTML = `<div class="alert alert-danger mb-0">${d.message || 'Failed'}</div>`;
        }
    }

    document.getElementById('ragModelForm')?.addEventListener('submit', function (e) {
        e.preventDefault();
        const fd = new FormData(this);
        fd.append('csrf_token', CSRF);
        fd.append('reembed', '1');
        out.innerHTML = '<div class="text-muted"><i class="fas fa-spinner fa-spin me-1"></i>Saving and re-embedding…</div>';
        fetch(BASE + '/admin/rag/set-model', {
            method: 'POST', body: new URLSearchParams(fd),
            headers: { 'X-CSRF-Token': CSRF }
        }).then(r => r.json()).then(render).catch(x => render({ success: false, message: x.message }));
    });

    document.getElementById('ragTestBtn')?.addEventListener('click', function () {
        var model = document.querySelector('[name=model]').value;
        var out = document.getElementById('ragProbeResult');
        out.innerHTML = '<div class="text-muted"><i class="fas fa-spinner fa-spin me-1"></i>Probing…</div>';
        fetch(BASE + '/admin/rag/test-provider', {
            method: 'POST',
            headers: { 'X-CSRF-Token': CSRF, 'Content-Type': 'application/x-www-form-urlencoded' },
            body: 'csrf_token=' + encodeURIComponent(CSRF) + '&model=' + encodeURIComponent(model)
        }).then(r => r.json()).then(function (d) {
            if (d.ok) {
                out.innerHTML = '<div class="alert alert-success mb-0 py-2 small"><i class="fas fa-check-circle"></i> <strong>Provider answered</strong> (' + (d.reason || '') + '). Safe to save &amp; re-embed.</div>';
            } else {
                out.innerHTML = '<div class="alert alert-warning mb-0 py-2 small"><i class="fas fa-exclamation-triangle"></i> <strong>Provider not reachable:</strong> ' + (d.reason || 'unknown') + ' &mdash; do NOT save this switch.</div>';
            }
        }).catch(x => { out.innerHTML = '<div class="alert alert-danger mb-0 py-2 small">Probe failed: ' + x.message + '</div>'; });
    });

    document.getElementById('ragReembedBtn')?.addEventListener('click', function () {
        const mode = document.querySelector('[name=mode]').value;
        out.innerHTML = '<div class="text-muted"><i class="fas fa-spinner fa-spin me-1"></i>Re-embedding chunks…</div>';
        fetch(BASE + '/admin/rag/reembed', {
            method: 'POST',
            headers: { 'X-CSRF-Token': CSRF, 'Content-Type': 'application/x-www-form-urlencoded' },
            body: 'csrf_token=' + encodeURIComponent(CSRF) + '&mode=' + encodeURIComponent(mode)
        }).then(r => r.json()).then(render).catch(x => render({ success: false, message: x.message }));
    });
})();
</script>

<!-- Feedback -> knowledge curation (human review, never automatic) -->
<div class="card shadow-sm mb-4">
    <div class="card-header bg-white py-3">
        <h5 class="mb-0"><i class="fas fa-graduation-cap me-2 text-primary"></i>Teach the AI from vetted answers</h5>
    </div>
    <div class="card-body">
        <p class="text-muted small mb-3">
            The index never learns from the model on its own: promote an AI answer, then approve or reject it.
            Approved answers are embedded and become searchable knowledge.
        </p>

        <?php if (!empty($pending_feedback)): ?>
            <h6 class="fw-bold">Review queue (<?= count($pending_feedback) ?>)</h6>
            <div class="table-responsive mb-3">
                <table class="table table-sm align-middle mb-0">
                    <thead><tr><th scope="col">#</th><th scope="col">Answer</th><th scope="col">Note</th><th scope="col">Action</th></tr></thead>
                    <tbody>
                    <?php foreach ($pending_feedback as $fb): ?>
                        <tr>
                            <td><?= (int)$fb['id'] ?></td>
                            <td class="small"><?= nl2br(htmlspecialchars(mb_substr((string)$fb['feedback_text'], 0, 220))) ?></td>
                            <td class="small text-muted"><?= htmlspecialchars((string)($fb['feedback'] ?? '')) ?></td>
                            <td class="text-nowrap">
                                <form method="post" action="<?= BASE_URL ?>/admin/rag/feedback/<?= (int)$fb['id'] ?>/approve" class="d-inline">
                                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars((string)($csrf ?? '')) ?>">
                                    <button class="btn btn-sm btn-success"><i class="fas fa-check"></i> Approve</button>
                                </form>
                                <form method="post" action="<?= BASE_URL ?>/admin/rag/feedback/<?= (int)$fb['id'] ?>/reject" class="d-inline">
                                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars((string)($csrf ?? '')) ?>">
                                    <button class="btn btn-sm btn-outline-danger"><i class="fas fa-times"></i> Reject</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>

        <h6 class="fw-bold">Recent AI answers</h6>
        <?php if (empty($curatable_answers)): ?>
            <p class="text-muted small mb-0">No AI answers recorded yet.</p>
        <?php else: ?>
            <div class="list-group">
                <?php foreach ($curatable_answers as $ans): ?>
                    <div class="list-group-item d-flex justify-content-between align-items-start gap-2">
                        <div class="small">
                            <div class="text-muted mb-1">
                                #<?= (int)$ans['id'] ?> &middot; <?= htmlspecialchars((string)($ans['created_at'] ?? '')) ?><?= !empty($ans['intent']) ? ' &middot; ' . htmlspecialchars((string)$ans['intent']) : '' ?>
                            </div>
                            <?= htmlspecialchars(mb_substr((string)$ans['message'], 0, 240)) ?>
                        </div>
                        <?php if ((int)($ans['feedback_count'] ?? 0) === 0): ?>
                            <form method="post" action="<?= BASE_URL ?>/admin/rag/feedback/capture" class="flex-shrink-0">
                                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars((string)($csrf ?? '')) ?>">
                                <input type="hidden" name="message_id" value="<?= (int)$ans['id'] ?>">
                                <button class="btn btn-sm btn-outline-primary"><i class="fas fa-plus me-1"></i>Promote</button>
                            </form>
                        <?php else: ?>
                            <span class="badge bg-secondary">queued</span>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</div>
