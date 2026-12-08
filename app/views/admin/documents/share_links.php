<?php
$page_title = $page_title ?? 'Document Share Links';
$records = $records ?? [];
$stats = $stats ?? ['active' => 0, 'expired' => 0, 'revoked' => 0, 'total' => 0];
$csrf = htmlspecialchars($_SESSION['csrf_token'] ?? '');
$fmt = static function ($dt) {
    $ts = $dt ? strtotime((string) $dt) : false;
    return $ts ? date('d M Y, h:i A', $ts) : '—';
};
?>
<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
        <h1 class="h3 mb-0"><i class="fas fa-share-nodes me-2"></i>Document Share Links</h1>
        <div class="d-flex gap-2 flex-wrap">
            <span class="badge bg-success fs-6"><?= (int) $stats['active'] ?> Active</span>
            <span class="badge bg-warning text-dark fs-6"><?= (int) $stats['expired'] ?> Expired</span>
            <span class="badge bg-dark fs-6"><?= (int) $stats['revoked'] ?> Revoked</span>
            <a href="<?= BASE_URL ?>/admin/customer-documents" class="btn btn-outline-secondary"><i class="fas fa-arrow-left me-1"></i>Customer Documents</a>
        </div>
    </div>

    <div class="alert alert-info border-0 shadow-sm py-2 mb-4">
        <i class="fas fa-circle-info me-1"></i>
        Customers create these links from their document locker. Revoking a link stops its public download immediately.
    </div>

    <div class="card shadow-sm">
        <div class="card-header aps-cp-card-header"><i class="fas fa-list me-2"></i>All share links (latest 100)</div>
        <div class="card-body aps-cp-card-body">
            <?php if (!empty($records)): ?>
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead class="table-light">
                            <tr>
                                <th scope="col">Document</th>
                                <th scope="col">Owner</th>
                                <th scope="col">Created</th>
                                <th scope="col">Expires</th>
                                <th scope="col">Accesses</th>
                                <th scope="col">Status</th>
                                <th scope="col">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($records as $r): ?>
                                <?php
                                if (!empty($r['revoked_at'])) {
                                    $stLabel = 'Revoked';
                                    $stBadge = 'bg-dark';
                                } elseif (strtotime((string) ($r['expires_at'] ?? '')) <= time()) {
                                    $stLabel = 'Expired';
                                    $stBadge = 'bg-warning text-dark';
                                } else {
                                    $stLabel = 'Active';
                                    $stBadge = 'bg-success';
                                }
                                $docLabel = trim((string) ($r['doc_title'] ?? '')) !== ''
                                    ? $r['doc_title']
                                    : (($r['doc_name'] ?? '') !== '' ? $r['doc_name'] : ('Document #' . (int) ($r['document_id'] ?? 0)));
                                ?>
                                <tr>
                                    <td><?= htmlspecialchars($docLabel) ?></td>
                                    <td><?= htmlspecialchars($r['owner_name'] ?? ('User #' . (int) ($r['user_id'] ?? 0))) ?></td>
                                    <td><?= htmlspecialchars($fmt($r['created_at'] ?? null)) ?></td>
                                    <td><?= htmlspecialchars($fmt($r['expires_at'] ?? null)) ?></td>
                                    <td>
                                        <?= (int) ($r['access_count'] ?? 0) ?>
                                        <?php if (!empty($r['last_accessed_at'])): ?>
                                            <div class="text-muted small">Last: <?= htmlspecialchars(date('d M, h:i A', strtotime($r['last_accessed_at']))) ?></div>
                                        <?php endif; ?>
                                    </td>
                                    <td><span class="badge <?= $stBadge ?>"><?= $stLabel ?></span></td>
                                    <td>
                                        <?php if (empty($r['revoked_at'])): ?>
                                            <form method="POST" action="<?= BASE_URL ?>/admin/document-sharing/<?= (int) $r['id'] ?>/revoke" onsubmit="return confirm('Revoke this share link? The public download will stop working.')">
                                                <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
                                                <button type="submit" class="btn btn-outline-danger btn-sm"><i class="fas fa-ban me-1"></i>Revoke</button>
                                            </form>
                                        <?php else: ?>
                                            <span class="text-muted small">—</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <div class="text-center py-5">
                    <i class="fas fa-share-nodes fa-3x text-muted mb-3"></i>
                    <p class="text-muted">No share links created yet. Customers create them from their document locker.</p>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>
