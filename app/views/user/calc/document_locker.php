<?php
$documents = $documents ?? [];
$csrf = htmlspecialchars((string) ($_SESSION['csrf_token'] ?? ''), ENT_QUOTES, 'UTF-8');
$flashSuccess = $this->getFlash('success');
$flashError = $this->getFlash('error');
$statusBadge = ['pending' => 'warning', 'verified' => 'success', 'rejected' => 'danger'];
$typeLabels = [
    'pan' => 'PAN Card', 'aadhaar' => 'Aadhaar', 'passport' => 'Passport',
    'income_proof' => 'Income Proof', 'bank_statement' => 'Bank Statement',
    'property_doc' => 'Property Document', 'other' => 'Other',
];
?>
<div class="container-fluid px-4 py-4">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-1">
        <h4 class="mb-0">My Document Locker</h4>
        <div class="d-flex gap-2">
            <a class="btn btn-outline-primary btn-sm" href="<?= BASE_URL ?>/user/document-organizer"><i class="fas fa-folder-open me-1"></i>Organizer</a>
            <a class="btn btn-outline-secondary btn-sm" href="<?= BASE_URL ?>/user/customer-health-score"><i class="fas fa-heart-pulse me-1"></i>Health Score</a>
        </div>
    </div>
    <p class="text-muted">Upload your KYC and property documents for desk verification (JPG, PNG, WebP or PDF up to 5 MB). Files are private to your account other than authorised desk verification and share links you create yourself; verification status updates here.</p>

    <?php if ($flashSuccess): ?>
        <div class="alert alert-success alert-dismissible fade show"><?= htmlspecialchars((string) $flashSuccess, ENT_QUOTES, 'UTF-8') ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
    <?php endif; ?>
    <?php if ($flashError): ?>
        <div class="alert alert-danger alert-dismissible fade show"><?= htmlspecialchars((string) $flashError, ENT_QUOTES, 'UTF-8') ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
    <?php endif; ?>

    <div class="card border-0 shadow-sm mb-4"><div class="card-body">
        <form method="POST" action="<?= BASE_URL ?>/user/document-locker/upload" enctype="multipart/form-data">
            <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
            <div class="row g-2 align-items-end">
                <div class="col-md-3">
                    <label class="form-label" for="dl_type">Document type</label>
                    <select id="dl_type" name="document_type" class="form-select" required>
                        <?php foreach ($typeLabels as $value => $label): ?>
                            <option value="<?= htmlspecialchars($value) ?>"><?= htmlspecialchars($label) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-5">
                    <label class="form-label" for="dl_file">File (JPG / PNG / WebP / PDF, max 5 MB)</label>
                    <input id="dl_file" type="file" name="document" class="form-control" accept=".jpg,.jpeg,.png,.webp,.pdf" required>
                </div>
                <div class="col-md-3"><button type="submit" class="btn btn-primary w-100"><i class="fas fa-upload me-1"></i>Upload document</button></div>
            </div>
        </form>
    </div></div>

    <h6 class="mt-4 mb-2">My documents</h6>
    <form method="GET" action="<?= BASE_URL ?>/user/document-locker" class="row g-2 mb-3">
        <div class="col-md-4">
            <input type="text" name="tag" class="form-control" maxlength="100" placeholder="Filter by tag…" value="<?= htmlspecialchars((string) ($tag_filter ?? ''), ENT_QUOTES, 'UTF-8') ?>">
        </div>
        <div class="col-md-2"><button type="submit" class="btn btn-outline-primary w-100">Filter</button></div>
        <?php if (!empty($tag_filter)): ?>
            <div class="col-md-2"><a class="btn btn-outline-secondary w-100" href="<?= BASE_URL ?>/user/document-locker">Clear</a></div>
        <?php endif; ?>
    </form>
    <div class="card border-0 shadow-sm"><div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead><tr><th scope="col">Type</th><th scope="col">File name</th><th scope="col">Tags</th><th scope="col">Uploaded</th><th scope="col">Verification</th><th scope="col">Action</th></tr></thead>
            <tbody>
            <?php if (empty($documents)): ?>
                <tr><td colspan="6" class="text-center text-muted py-3"><?= !empty($tag_filter) ? 'No documents match this tag.' : 'No documents uploaded yet.' ?></td></tr>
            <?php endif; ?>
            <?php foreach ($documents as $d): ?>
                <tr>
                    <td><?= htmlspecialchars($typeLabels[$d['document_type'] ?? ''] ?? ($d['document_type'] ?? 'Document')) ?></td>
                    <td><?= htmlspecialchars((string) ($d['document_name'] ?? '')) ?></td>
                    <td>
                        <form method="POST" action="<?= BASE_URL ?>/user/document-locker/<?= (int) $d['id'] ?>/tags" class="d-flex gap-1">
                            <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
                            <input type="text" name="tags" class="form-control form-control-sm" maxlength="255" placeholder="comma, separated, tags" value="<?= htmlspecialchars((string) ($d['tags'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
                            <button type="submit" class="btn btn-sm btn-outline-secondary">Save</button>
                        </form>
                    </td>
                    <td><?= htmlspecialchars((string) ($d['created_at'] ?? '')) ?></td>
                    <td><span class="badge bg-<?= $statusBadge[$d['verification_status'] ?? ''] ?? 'secondary' ?>"><?= htmlspecialchars(ucfirst((string) ($d['verification_status'] ?? 'pending'))) ?></span></td>
                    <td class="text-nowrap">
                        <a class="btn btn-sm btn-outline-primary" href="<?= BASE_URL ?>/user/document-locker/download/<?= (int) $d['id'] ?>"><i class="fas fa-download me-1"></i>Download</a>
                        <?php if (!empty($d['ack_at'])): ?>
                            <span class="badge bg-success" title="Acknowledgement recorded (viewing log, not a legal e-signature)"><i class="fas fa-check me-1"></i>Acknowledged <?= htmlspecialchars(date('d M Y', strtotime((string) $d['ack_at']))) ?></span>
                        <?php else: ?>
                            <form method="POST" action="<?= BASE_URL ?>/user/document-locker/<?= (int) $d['id'] ?>/acknowledge" class="d-inline" onsubmit="return confirm('Acknowledge that you have viewed this document? This records a viewing acknowledgement with timestamp — it is not a legal e-signature.');">
                                <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
                                <button type="submit" class="btn btn-sm btn-outline-success"><i class="fas fa-pen me-1"></i>Acknowledge</button>
                            </form>
                        <?php endif; ?>
                        <form method="POST" action="<?= BASE_URL ?>/user/document-locker/share/<?= (int) $d['id'] ?>" class="d-inline-flex gap-1 align-items-center">
                            <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
                            <select aria-label="Share link expiry" name="expiry_days" class="form-select form-select-sm" style="width:auto">
                                <option value="1">1 day</option>
                                <option value="7" selected>7 days</option>
                                <option value="30">30 days</option>
                            </select>
                            <button type="submit" class="btn btn-sm btn-outline-success"><i class="fas fa-share-alt me-1"></i>Share link</button>
                        </form>
                        <form method="POST" action="<?= BASE_URL ?>/user/document-locker/delete/<?= (int) $d['id'] ?>" class="d-inline" onsubmit="return confirm('Delete this document? This cannot be undone.')">
                            <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
                            <button type="submit" class="btn btn-sm btn-outline-danger"><i class="fas fa-trash me-1"></i>Delete</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div></div>

    <h6 class="mt-4 mb-2">Active share links</h6>
    <p class="text-muted small">Anyone with a link can download that document until it expires or you revoke it. Links are shown only once at creation — keep them like passwords.</p>
    <div class="card border-0 shadow-sm"><div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead><tr><th scope="col">Document</th><th scope="col">Expires</th><th scope="col">Downloads</th><th scope="col">Last accessed</th><th scope="col">Action</th></tr></thead>
            <tbody>
            <?php if (empty($shares ?? [])): ?>
                <tr><td colspan="5" class="text-center text-muted py-3">No active share links.</td></tr>
            <?php endif; ?>
            <?php foreach (($shares ?? []) as $s): ?>
                <tr>
                    <td><?= htmlspecialchars((string) ($s['document_name'] ?? '')) ?></td>
                    <td><?= htmlspecialchars((string) ($s['expires_at'] ?? '')) ?></td>
                    <td><?= (int) ($s['access_count'] ?? 0) ?></td>
                    <td><?= htmlspecialchars((string) ($s['last_accessed_at'] ?? 'never')) ?></td>
                    <td>
                        <form method="POST" action="<?= BASE_URL ?>/user/document-locker/share/<?= (int) $s['id'] ?>/revoke" onsubmit="return confirm('Revoke this share link? Anyone using it will be blocked immediately.')">
                            <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
                            <button type="submit" class="btn btn-sm btn-outline-danger"><i class="fas fa-ban me-1"></i>Revoke</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div></div>
</div>
