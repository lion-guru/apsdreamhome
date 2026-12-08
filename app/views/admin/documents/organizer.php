<?php
$page_title = $page_title ?? 'Document Organizer';
$grouped = $grouped ?? [];
$typeCounts = $type_counts ?? [];
$statusCounts = $status_counts ?? [];
$filters = $filters ?? ['type' => '', 'status' => '', 'q' => ''];
$total = (int) ($total ?? 0);
$statusBadge = ['pending' => 'warning', 'verified' => 'success', 'rejected' => 'danger'];
$typeLabel = static function ($t) {
    $labels = [
        'pan' => 'PAN Card', 'aadhaar' => 'Aadhaar', 'passport' => 'Passport',
        'income_proof' => 'Income Proof', 'bank_statement' => 'Bank Statement',
        'property_doc' => 'Property Document', 'other' => 'Other',
    ];
    $t = (string) ($t ?: 'other');
    return $labels[$t] ?? ucwords(str_replace('_', ' ', $t));
};
?>
<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
        <h1 class="h3 mb-0"><i class="fas fa-folder-open me-2"></i>Document Organizer</h1>
        <div class="d-flex gap-2">
            <a href="<?= BASE_URL ?>/admin/document-sharing" class="btn btn-outline-primary"><i class="fas fa-share-nodes me-1"></i>Share Links</a>
            <a href="<?= BASE_URL ?>/admin/documents" class="btn btn-outline-secondary"><i class="fas fa-arrow-left me-1"></i>Back</a>
        </div>
    </div>

    <p class="text-muted">All customer locker documents in this tenant (<?= $total ?>), grouped by type. Customers manage their own files in their locker; this is the office-wide view.</p>

    <div class="card shadow-sm mb-4">
        <div class="card-body aps-cp-card-body">
            <form method="GET" action="<?= BASE_URL ?>/admin/document-organizer" class="row g-2 align-items-end">
                <div class="col-md-4">
                    <label class="form-label" for="org-q">Search file or owner</label>
                    <input type="search" id="org-q" name="q" class="form-control" value="<?= htmlspecialchars($filters['q'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                </div>
                <div class="col-md-3">
                    <label class="form-label" for="org-type">Type</label>
                    <select id="org-type" name="type" class="form-select">
                        <option value="">All types (<?= $total ?>)</option>
                        <?php foreach ($typeCounts as $k => $c): ?>
                            <option value="<?= htmlspecialchars($k, ENT_QUOTES, 'UTF-8') ?>"<?= ($filters['type'] ?? '') === $k ? ' selected' : '' ?>><?= htmlspecialchars($typeLabel($k)) ?> (<?= (int) $c ?>)</option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label" for="org-status">Verification</label>
                    <select id="org-status" name="status" class="form-select">
                        <option value="">Any status</option>
                        <?php foreach ($statusCounts as $k => $c): ?>
                            <option value="<?= htmlspecialchars($k, ENT_QUOTES, 'UTF-8') ?>"<?= ($filters['status'] ?? '') === $k ? ' selected' : '' ?>><?= htmlspecialchars(ucfirst(str_replace('_', ' ', $k))) ?> (<?= (int) $c ?>)</option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-3 d-flex gap-2">
                    <button type="submit" class="btn btn-primary"><i class="fas fa-filter me-1"></i>Filter</button>
                    <?php if (!empty(array_filter($filters))): ?>
                        <a class="btn btn-outline-secondary" href="<?= BASE_URL ?>/admin/document-organizer">Clear</a>
                    <?php endif; ?>
                </div>
            </form>
        </div>
    </div>

    <?php if (empty($grouped)): ?>
        <div class="card shadow-sm"><div class="card-body aps-cp-card-body text-center py-5">
            <i class="fas fa-folder-open fa-3x text-muted mb-3"></i>
            <p class="text-muted mb-0"><?= !empty(array_filter($filters)) ? 'No documents match these filters.' : 'No customer documents uploaded yet.' ?></p>
        </div></div>
    <?php endif; ?>

    <?php foreach ($grouped as $type => $docs): ?>
        <div class="card shadow-sm mb-3">
            <div class="card-header aps-cp-card-header"><?= htmlspecialchars($typeLabel($type)) ?> <span class="badge bg-secondary"><?= count($docs) ?></span></div>
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead class="table-light">
                        <tr><th scope="col">Document</th><th scope="col">Owner</th><th scope="col">Tags</th><th scope="col">Verification</th><th scope="col">Uploaded</th></tr>
                    </thead>
                    <tbody>
                    <?php foreach ($docs as $d): ?>
                        <?php $st = (string) ($d['verification_status'] ?: 'pending'); ?>
                        <tr>
                            <td><?= htmlspecialchars($d['document_name'] ?? ('Document #' . (int) $d['id'])) ?></td>
                            <td><?= htmlspecialchars($d['owner_name'] ?? '—') ?></td>
                            <td><?= htmlspecialchars($d['tags'] ?? '—') ?></td>
                            <td><span class="badge bg-<?= $statusBadge[$st] ?? 'secondary' ?>"><?= htmlspecialchars(ucfirst(str_replace('_', ' ', $st))) ?></span></td>
                            <td><?= htmlspecialchars(!empty($d['created_at']) ? date('d M Y', strtotime($d['created_at'])) : '—') ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    <?php endforeach; ?>
</div>
