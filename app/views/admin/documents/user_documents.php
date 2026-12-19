<?php $page_title = $page_title ?? 'User Documents'; ?>
<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1 class="h3 mb-0"><i class="fas fa-users me-2"></i>User Documents</h1>
        <a href="<?= BASE_URL ?>/admin/document-organizer" class="btn btn-outline-primary"><i class="fas fa-folder-open me-1"></i>Organizer</a>
        <a href="<?= BASE_URL ?>/admin/document-sharing" class="btn btn-outline-primary"><i class="fas fa-share-nodes me-1"></i>Share Links</a>
        <a href="<?= BASE_URL ?>/admin/documents" class="btn btn-outline-secondary"><i class="fas fa-arrow-left me-1"></i>Back</a>
    </div>

    <div class="card shadow-sm">
        <div class="card-header aps-cp-card-header"><i class="fas fa-list me-2"></i>All User Documents</div>
        <div class="card-body aps-cp-card-body">
            <?php if (!empty($records)): ?>
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead class="table-light">
                            <tr><th scope="col">ID</th><th scope="col">User</th><th scope="col">Document Type</th><th scope="col">Document Name</th><th scope="col">Uploaded By</th><th scope="col">Verified</th><th scope="col">Date</th></tr>
                        </thead>
                        <tbody>
                            <?php foreach ($records as $r): ?>
                                <tr>
                                    <td><?= (int)$r['id'] ?></td>
                                    <td><?= htmlspecialchars($r['user_name'] ?? 'ID: ' . ($r['user_id'] ?? 0)) ?></td>
                                    <td><span class="badge bg-info"><?= htmlspecialchars($r['document_type'] ?? '-') ?></span></td>
                                    <td><?= htmlspecialchars($r['document_name'] ?? '-') ?></td>
                                    <td><?= htmlspecialchars($r['uploaded_by_name'] ?? '-') ?></td>
                                    <td><span class="badge bg-<?= ($r['is_verified'] ?? 0) ? 'success' : 'secondary' ?>"><?= ($r['is_verified'] ?? 0) ? 'Yes' : 'No' ?></span></td>
                                    <td><?= htmlspecialchars($r['created_at'] ?? '-') ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <div class="text-center py-5">
                    <i class="fas fa-users fa-3x text-muted mb-3"></i>
                    <p class="text-muted">No user documents found.</p>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <?php
    $uploads = $uploads ?? [];
    $csrf = htmlspecialchars($_SESSION['csrf_token'] ?? '', ENT_QUOTES, 'UTF-8');
    $badge = ['pending' => 'warning text-dark', 'verified' => 'success', 'rejected' => 'danger'];
    $typeLabels = ['aadhaar' => 'Aadhaar', 'pan' => 'PAN Card', 'bank_statement' => 'Bank Statement', 'other' => 'Other'];
    ?>
    <div class="card border-0 shadow-sm mt-4">
        <div class="card-header bg-white fw-bold d-flex justify-content-between align-items-center">
            <span><i class="fas fa-cloud-upload-alt me-1 text-primary"></i>Customer uploads (KYC)</span>
            <span class="badge bg-secondary"><?= count($uploads) ?></span>
        </div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead><tr><th scope="col">User</th><th scope="col">Document</th><th scope="col">Type</th><th scope="col">Status</th><th scope="col">Uploaded</th><th scope="col">Action</th></tr></thead>
                <tbody>
                <?php if (empty($uploads)): ?>
                    <tr><td colspan="6" class="text-center text-muted py-4">No customer uploads yet.</td></tr>
                <?php endif; ?>
                <?php foreach ($uploads as $up): $upId = (int)($up['id'] ?? 0); $upStatus = (string)($up['verification_status'] ?? 'pending'); ?>
                    <tr>
                        <td><?= htmlspecialchars((string)($up['user_name'] ?? ('#' . (int)($up['user_id'] ?? 0)))) ?>
                            <div class="small text-muted"><?= htmlspecialchars((string)($up['user_email'] ?? '')) ?></div></td>
                        <td class="small"><?= htmlspecialchars((string)($up['document_name'] ?? '')) ?>
                            <div class="small text-muted font-monospace"><?= htmlspecialchars((string)($up['document_path'] ?? '')) ?></div></td>
                        <td class="small"><?= htmlspecialchars($typeLabels[$up['document_type'] ?? ''] ?? (string)($up['document_type'] ?? '')) ?></td>
                        <td><span class="badge bg-<?= $badge[$upStatus] ?? 'secondary' ?>"><?= htmlspecialchars($upStatus) ?></span></td>
                        <td class="small text-muted"><?= htmlspecialchars((string)($up['created_at'] ?? '')) ?></td>
                        <td>
                            <?php if ($upStatus === 'pending'): ?>
                                <div class="d-flex gap-1">
                                    <form method="POST" action="<?= BASE_URL ?>/admin/customer-documents/upload/<?= $upId ?>/verify">
                                        <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
                                        <button class="btn btn-sm btn-outline-success" type="submit">Verify</button>
                                    </form>
                                    <form method="POST" action="<?= BASE_URL ?>/admin/customer-documents/upload/<?= $upId ?>/reject" onsubmit="return confirm('Reject this document?')">
                                        <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
                                        <button class="btn btn-sm btn-outline-danger" type="submit">Reject</button>
                                    </form>
                                </div>
                            <?php else: ?>
                                <span class="text-muted small">--</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
