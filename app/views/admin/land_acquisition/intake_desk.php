<?php
/**
 * Land Document Intake Desk view (Phase 1, 2026-12-09).
 * Upload document -> draft JSON -> cross-check -> Approve & Apply.
 * Apply creates farmer_transactions 'pending' (DRAFT, totals me nahi ginata)
 * and/or bhulekh_records 'parsed' (verified nahi). Promotion baad me hoga.
 */
$colonies = $colonies ?? [];
$colony_id = (int)($colony_id ?? 0);
$jobs = $jobs ?? [];
$csrf = $_SESSION['csrf_token'] ?? '';
$flashSuccess = method_exists($this, 'getFlash') ? $this->getFlash('flash_success') : ($_SESSION['flash_success'] ?? null);
$flashError = method_exists($this, 'getFlash') ? $this->getFlash('flash_error') : ($_SESSION['flash_error'] ?? null);
$kindLabel = ['payment_register' => 'Kissan Payment Register', 'khatauni' => 'Khatauni'];
?>
<div class="container-fluid py-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <div>
            <h3 class="fw-bold mb-1"><i class="fas fa-file-contract text-primary me-2"></i>Land Document Intake</h3>
            <p class="text-muted small mb-0">Document upload karo &rarr; draft JSON bharo/attach karo &rarr; cross-check dekho &rarr; Approve &amp; Apply (sirf DRAFT paisa / parsed khatauni banega).</p>
        </div>
        <a href="<?= htmlspecialchars(BASE_URL) ?>/admin/bhulekh?colony_id=<?= $colony_id ?>" class="btn btn-outline-secondary btn-sm"><i class="fas fa-landmark me-1"></i>Bhulekh Fetch Desk</a>
    </div>

    <?php if (!empty($flashSuccess)): ?>
        <div class="alert alert-success alert-dismissible fade show" role="alert"><?= htmlspecialchars((string)$flashSuccess) ?><button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button></div>
    <?php endif; ?>
    <?php if (!empty($flashError)): ?>
        <div class="alert alert-danger alert-dismissible fade show" role="alert"><?= htmlspecialchars((string)$flashError) ?><button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button></div>
    <?php endif; ?>

    <div class="alert alert-warning small mb-4">
        <strong>Imandari wali baat:</strong> Approve &amp; Apply ka matlab hai sirf <strong>DRAFT</strong> banna —
        payments <code>farmer_transactions</code> me <strong>pending</strong> jayenge (completed totals me nahi ginenge; farmer history me Pending dikhega),
        khatauni <strong>parsed</strong> hogi (verified nahi). Asli confirmation baad ke alag kadam se hoga.
        Extraction engine abhi agent-assisted hai (CLI se draft JSON attach hota hai); khaali upload se
        koi paisa/khata data apne aap nahi banta.
    </div>

    <div class="card border-0 shadow-sm mb-4"><div class="card-body p-3">
        <form method="GET" action="<?= htmlspecialchars(BASE_URL) ?>/admin/land-intake" class="row g-2 align-items-center mb-3">
            <div class="col-md-5">
                <select aria-label="Colony id" name="colony_id" class="form-select form-select-sm" onchange="this.form.submit()">
                    <?php foreach ($colonies as $c): ?>
                        <option value="<?= (int)$c['id'] ?>" <?= ((int)$c['id'] === $colony_id) ? 'selected' : '' ?>><?= htmlspecialchars($c['name']) ?><?= empty($c['is_active']) ? ' (hidden)' : '' ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-auto"><span class="text-muted small">Colony badlo to upar wali list badlegi.</span></div>
        </form>

        <form method="POST" action="<?= htmlspecialchars(BASE_URL) ?>/admin/land-intake/upload" enctype="multipart/form-data" class="row g-2 align-items-end">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars((string)$csrf) ?>">
            <input type="hidden" name="colony_id" value="<?= $colony_id ?>">
            <div class="col-md-3">
                <label class="form-label small mb-1" for="intake-kind">Document type</label>
                <select class="form-select form-select-sm" id="intake-kind" name="kind" required>
                    <option value="payment_register">Kissan Payment Register</option>
                    <option value="khatauni">Khatauni (Bhulekh record)</option>
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label small mb-1" for="intake-gata">Gata No. (agar ek hi gate ka hai)</label>
                <input class="form-control form-control-sm" id="intake-gata" type="text" name="gata" placeholder="e.g. 508" maxlength="20">
            </div>
            <div class="col-md-4">
                <label class="form-label small mb-1" for="intake-file">Document file (PDF/photo, max 10 MB)</label>
                <input class="form-control form-control-sm" id="intake-file" type="file" name="file" accept=".pdf,.png,.jpg,.jpeg" required>
            </div>
            <div class="col-md-auto">
                <button type="submit" class="btn btn-primary btn-sm"><i class="fas fa-upload me-1"></i>Upload &amp; Job Banao</button>
            </div>
        </form>
    </div></div>

    <div class="card border-0 shadow-sm"><div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="bg-light">
                    <tr>
                        <th scope="col">Job</th>
                        <th scope="col">Type</th>
                        <th scope="col">Gata</th>
                        <th scope="col">File</th>
                        <th scope="col">Status</th>
                        <th scope="col">Applied?</th>
                        <th scope="col">Created</th>
                        <th scope="col">Action</th>
                    </tr>
                </thead>
                <tbody>
                <?php if (empty($jobs)): ?>
                    <tr><td colspan="8" class="text-center text-muted py-4">Is colony me abhi koi intake job nahi hai. Upar se pehla document upload karo.</td></tr>
                <?php else: ?>
                    <?php foreach ($jobs as $j):
                        $meta = json_decode((string)($j['metadata'] ?? ''), true);
                        $meta = is_array($meta) ? $meta : [];
                        $kind = (string)($meta['kind'] ?? '');
                        $isApplied = isset($meta['applied']) && is_array($meta['applied']);
                    ?>
                    <tr>
                        <td class="fw-bold">#<?= (int)$j['id'] ?></td>
                        <td><?= htmlspecialchars($kindLabel[$kind] ?? $kind) ?></td>
                        <td><?= htmlspecialchars((string)($meta['gata'] ?? '')) ?></td>
                        <td><?= htmlspecialchars((string)($j['original_filename'] ?? '')) ?></td>
                        <td><span class="badge bg-<?= ($j['status'] ?? '') === 'completed' ? 'info' : (($j['status'] ?? '') === 'failed' ? 'danger' : 'warning') ?>"><?= htmlspecialchars((string)($j['status'] ?? '')) ?></span></td>
                        <td><?= $isApplied ? '<span class="badge bg-success">Applied</span>' : '<span class="badge bg-secondary">Nahi</span>' ?></td>
                        <td><?= htmlspecialchars((string)($j['created_at'] ?? '')) ?></td>
                        <td><a href="<?= htmlspecialchars(BASE_URL) ?>/admin/land-intake/<?= (int)$j['id'] ?>" class="btn btn-sm btn-outline-primary">Review</a></td>
                    </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div></div>
</div>
