<?php
/**
 * Land Document Intake Review view (Phase 1).
 * Draft JSON edit + cross-check warnings + Approve & Apply.
 * Apply = farmer_transactions 'pending' (DRAFT) aur/ya bhulekh 'parsed' (verified nahi).
 */
$job = $job ?? [];
$meta = is_array($meta ?? null) ? $meta : [];
$draftRaw = (string)($draft_raw ?? '');
$issues = is_array($issues ?? null) ? $issues : [];
$csrf = $_SESSION['csrf_token'] ?? '';
$flashSuccess = method_exists($this, 'getFlash') ? $this->getFlash('flash_success') : ($_SESSION['flash_success'] ?? null);
$flashError = method_exists($this, 'getFlash') ? $this->getFlash('flash_error') : ($_SESSION['flash_error'] ?? null);
$applied = isset($meta['applied']) && is_array($meta['applied']) ? $meta['applied'] : null;
$levelBadge = ['E' => 'danger', 'W' => 'warning', 'Q' => 'info'];
$levelLabel = ['E' => 'Blocker', 'W' => 'Warning', 'Q' => 'Sawal'];
?>
<div class="container-fluid py-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <div>
            <h3 class="fw-bold mb-1"><i class="fas fa-file-contract text-primary me-2"></i>Intake Review #<?= (int)($job['id'] ?? 0) ?></h3>
            <p class="text-muted small mb-0"><?= htmlspecialchars((string)($meta['kind'] ?? '')) ?> &middot; colony #<?= (int)($meta['colony_id'] ?? 0) ?> &middot; gata <?= htmlspecialchars((string)($meta['gata'] ?? '-')) ?></p>
        </div>
        <a href="<?= htmlspecialchars(BASE_URL) ?>/admin/land-intake?colony_id=<?= (int)($meta['colony_id'] ?? 0) ?>" class="btn btn-outline-secondary btn-sm"><i class="fas fa-arrow-left me-1"></i>Intake Desk</a>
    </div>

    <?php if (!empty($flashSuccess)): ?>
        <div class="alert alert-success alert-dismissible fade show" role="alert"><?= htmlspecialchars((string)$flashSuccess) ?><button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button></div>
    <?php endif; ?>
    <?php if (!empty($flashError)): ?>
        <div class="alert alert-danger alert-dismissible fade show" role="alert"><?= htmlspecialchars((string)$flashError) ?><button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button></div>
    <?php endif; ?>

    <?php if ($applied !== null): ?>
        <div class="alert alert-success">
            <strong>Applied:</strong> <?= htmlspecialchars((string)($applied['applied_at'] ?? '')) ?>
            &middot; payment draft ids: <?= htmlspecialchars(implode(', ', array_map('strval', (array)($applied['farmer_transaction_ids'] ?? [])))) ?>
            &middot; bhulekh record: <?= !empty($applied['bhulekh_record_id']) ? '#' . (int)$applied['bhulekh_record_id'] : '-' ?>
            <div class="small">Ye job dobara apply nahi hogi (idempotent). Draft ab locked hai.</div>
        </div>
    <?php endif; ?>

    <div class="card border-0 shadow-sm mb-4"><div class="card-body p-3">
        <div class="row g-2 small">
            <div class="col-md-3"><strong>File:</strong> <?= htmlspecialchars((string)($job['original_filename'] ?? '')) ?></div>
            <div class="col-md-3"><strong>Status:</strong> <?= htmlspecialchars((string)($job['status'] ?? '')) ?></div>
            <div class="col-md-3"><strong>Confidence (draft diya hua, engine-naapa nahi):</strong> <?= htmlspecialchars((string)($job['confidence_score'] ?? '-')) ?></div>
            <div class="col-md-3"><strong>Created:</strong> <?= htmlspecialchars((string)($job['created_at'] ?? '')) ?></div>
            <div class="col-md-3"><strong>Engine:</strong> <?= htmlspecialchars((string)($job['extraction_engine'] ?? '-')) ?> (mock = agent/manual draft)</div>
            <div class="col-md-3"><strong>Draft source:</strong> <?= htmlspecialchars((string)($meta['draft_source'] ?? '-')) ?></div>
        </div>
        <p class="text-muted small mb-0 mt-2">Evidence file server par gated storage me hai (seedha link Phase 1 me nahi). Draft me har entry ke saath source page/ref likho taaki baad me asal document se mila sakte ho.</p>
        <?php if (!empty($job['review_notes'])): ?>
            <pre class="small bg-light p-2 mt-2 mb-0" style="white-space:pre-wrap"><?= htmlspecialchars((string)$job['review_notes']) ?></pre>
        <?php endif; ?>
    </div></div>

    <div class="card border-0 shadow-sm mb-4"><div class="card-body p-3">
        <h5 class="fw-bold mb-2"><i class="fas fa-check-double text-success me-1"></i>Cross-check</h5>
        <?php if (empty($issues)): ?>
            <p class="text-success small mb-0"><i class="fas fa-check-circle me-1"></i>Koi warning/sawal nahi — draft saaf lagta hai. Phir bhi apply se pehle rakam/gata human-check kar lena.</p>
        <?php else: ?>
        <div class="table-responsive"><table class="table table-sm align-middle mb-0">
            <thead class="bg-light"><tr><th scope="col" style="width:110px">Level</th><th scope="col" style="width:80px">Code</th><th scope="col">Message</th></tr></thead>
            <tbody>
            <?php foreach ($issues as $it): ?>
                <tr>
                    <td><span class="badge bg-<?= htmlspecialchars((string)($levelBadge[$it['level']] ?? 'secondary')) ?>"><?= htmlspecialchars((string)($levelLabel[$it['level']] ?? $it['level'])) ?></span></td>
                    <td><?= htmlspecialchars((string)($it['code'] ?? '')) ?></td>
                    <td><?= htmlspecialchars((string)($it['message'] ?? '')) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table></div>
        <p class="text-muted small mt-2 mb-0">Blocker (E) rehte apply nahi hoga. Sawal (Q) ke jawab draft JSON ke <code>questions[].answer</code> me bhar do, ya entry par note likh do.</p>
        <?php endif; ?>
    </div></div>

    <form method="POST" action="<?= htmlspecialchars(BASE_URL) ?>/admin/land-intake/<?= (int)$job['id'] ?>/draft">
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars((string)$csrf) ?>">
        <div class="card border-0 shadow-sm mb-3"><div class="card-body p-3">
            <label class="form-label fw-bold" for="draft-json">Draft JSON (payment_register / khatauni)</label>
            <textarea class="form-control font-monospace" id="draft-json" name="draft_json" rows="18" <?= $applied !== null ? 'readonly' : '' ?>><?= htmlspecialchars($draftRaw) ?></textarea>
            <div class="form-text">JSON galat ho to save nahi hoga aur wajah upar flash me dikhegi. Apply ke baad draft locked ho jata hai.</div>
            <div class="mt-2">
                <label class="form-label small mb-1" for="draft-notes">Correction note (optional)</label>
                <input class="form-control form-control-sm" id="draft-notes" type="text" name="notes" maxlength="200" placeholder="e.g. Girja Devi rakam khatauni se mila li">
            </div>
            <button type="submit" class="btn btn-outline-primary btn-sm mt-3" <?= $applied !== null ? 'disabled' : '' ?>><i class="fas fa-save me-1"></i>Save Draft</button>
        </div></div>
    </form>

    <form method="POST" action="<?= htmlspecialchars(BASE_URL) ?>/admin/land-intake/<?= (int)$job['id'] ?>/apply" onsubmit="return confirm('Approve &amp; Apply karein? Ye sirf DRAFT (pending) payments / parsed khatauni banayega — completed totals me abhi nahi ginata (farmer history me Pending dikhega).');">
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars((string)$csrf) ?>">
        <button type="submit" class="btn btn-success" <?= $applied !== null ? 'disabled' : '' ?>><i class="fas fa-check me-1"></i>Approve &amp; Apply (Draft only)</button>
        <span class="text-muted small ms-2">Dobara dabane par dusri entry nahi banegi (idempotent).</span>
    </form>
</div>
