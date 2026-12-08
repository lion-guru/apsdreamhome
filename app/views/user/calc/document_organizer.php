<?php
$grouped = $grouped ?? [];
$typeCounts = $type_counts ?? [];
$statusCounts = $status_counts ?? [];
$tagCounts = $tag_counts ?? [];
$filters = $filters ?? ['type' => '', 'status' => '', 'tag' => '', 'q' => ''];
$total = (int) ($total ?? 0);
$csrf = htmlspecialchars((string) ($_SESSION['csrf_token'] ?? ''), ENT_QUOTES, 'UTF-8');
$flashSuccess = $this->getFlash('success');
$flashError = $this->getFlash('error');
$typeLabels = [
    'pan' => 'PAN Card', 'aadhaar' => 'Aadhaar', 'passport' => 'Passport',
    'income_proof' => 'Income Proof', 'bank_statement' => 'Bank Statement',
    'property_doc' => 'Property Document', 'other' => 'Other',
];
$statusBadge = ['pending' => 'warning', 'verified' => 'success', 'rejected' => 'danger'];
$typeLabel = static function ($t) use ($typeLabels) {
    $t = (string) ($t ?: 'other');
    return $typeLabels[$t] ?? ucwords(str_replace('_', ' ', $t));
};
$activeFilters = array_filter($filters);
?>
<div class="container-fluid px-4 py-4">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-1">
        <h4 class="mb-0">Document Organizer</h4>
        <a class="btn btn-outline-primary btn-sm" href="<?= BASE_URL ?>/user/document-locker"><i class="fas fa-vault me-1"></i>My Locker</a>
    </div>
    <p class="text-muted">Your <?= $total ?> locker document<?= $total === 1 ? '' : 's' ?>, grouped by type. Filter by type, verification status or tag — or search by file name.</p>

    <?php if ($flashSuccess): ?>
        <div class="alert alert-success alert-dismissible fade show"><?= htmlspecialchars((string) $flashSuccess, ENT_QUOTES, 'UTF-8') ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
    <?php endif; ?>
    <?php if ($flashError): ?>
        <div class="alert alert-danger alert-dismissible fade show"><?= htmlspecialchars((string) $flashError, ENT_QUOTES, 'UTF-8') ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
    <?php endif; ?>

    <div class="card border-0 shadow-sm mb-4"><div class="card-body">
        <form method="GET" action="<?= BASE_URL ?>/user/document-organizer" class="row g-2 align-items-end">
            <div class="col-md-3">
                <label class="form-label" for="org-q">Search file name</label>
                <input type="search" id="org-q" name="q" class="form-control" value="<?= htmlspecialchars($filters['q'] ?? '', ENT_QUOTES, 'UTF-8') ?>" placeholder="e.g. pan_scan">
            </div>
            <div class="col-md-2">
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
            <div class="col-md-2">
                <label class="form-label" for="org-tag">Tag</label>
                <select id="org-tag" name="tag" class="form-select">
                    <option value="">Any tag</option>
                    <?php foreach ($tagCounts as $k => $c): ?>
                        <option value="<?= htmlspecialchars($k, ENT_QUOTES, 'UTF-8') ?>"<?= ($filters['tag'] ?? '') === $k ? ' selected' : '' ?>><?= htmlspecialchars($k) ?> (<?= (int) $c ?>)</option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-3 d-flex gap-2">
                <button type="submit" class="btn btn-primary"><i class="fas fa-filter me-1"></i>Filter</button>
                <?php if (!empty($activeFilters)): ?>
                    <a class="btn btn-outline-secondary" href="<?= BASE_URL ?>/user/document-organizer">Clear</a>
                <?php endif; ?>
            </div>
        </form>
    </div></div>

    <?php if (empty($grouped)): ?>
        <div class="card border-0 shadow-sm"><div class="card-body text-center text-muted py-4">
            <?php if (!empty($activeFilters)): ?>
                No documents match these filters. <a href="<?= BASE_URL ?>/user/document-organizer">Clear filters</a>
            <?php elseif ($total === 0): ?>
                Your locker is empty. <a href="<?= BASE_URL ?>/user/document-locker">Upload your first document</a>
            <?php else: ?>
                No documents found.
            <?php endif; ?>
        </div></div>
    <?php endif; ?>

    <?php foreach ($grouped as $type => $docs): ?>
        <div class="card border-0 shadow-sm mb-3">
            <div class="card-header fw-bold"><?= htmlspecialchars($typeLabel($type)) ?> <span class="badge bg-secondary"><?= count($docs) ?></span></div>
            <ul class="list-group list-group-flush">
                <?php foreach ($docs as $d): ?>
                    <?php $st = (string) ($d['verification_status'] ?: 'pending'); ?>
                    <li class="list-group-item">
                        <div class="d-flex justify-content-between flex-wrap gap-2">
                            <div>
                                <div class="fw-bold"><?= htmlspecialchars($d['document_name'] ?? ('Document #' . (int) $d['id'])) ?></div>
                                <div class="text-muted small">
                                    <?= htmlspecialchars(!empty($d['created_at']) ? date('d M Y', strtotime($d['created_at'])) : '—') ?>
                                    · <span class="badge bg-<?= $statusBadge[$st] ?? 'secondary' ?>"><?= htmlspecialchars(ucfirst(str_replace('_', ' ', $st))) ?></span>
                                    <?php if (!empty($d['tags'])): ?>
                                        · <span class="text-primary"><?= htmlspecialchars($d['tags']) ?></span>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <a class="btn btn-outline-primary btn-sm align-self-start" href="<?= BASE_URL ?>/user/document-locker/download/<?= (int) $d['id'] ?>"><i class="fas fa-download me-1"></i>Download</a>
                        </div>
                        <form method="POST" action="<?= BASE_URL ?>/user/document-locker/<?= (int) $d['id'] ?>/tags" class="d-flex gap-2 mt-2">
                            <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
                            <input type="text" name="tags" class="form-control form-control-sm" maxlength="255" value="<?= htmlspecialchars($d['tags'] ?? '', ENT_QUOTES, 'UTF-8') ?>" placeholder="Tags, comma separated (e.g. home-loan, 2026)">
                            <button type="submit" class="btn btn-outline-secondary btn-sm">Save tags</button>
                        </form>
                    </li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endforeach; ?>
</div>
