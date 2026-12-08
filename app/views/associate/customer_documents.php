<?php
$rows = $rows ?? [];
$esc = static fn ($v): string => htmlspecialchars((string) ($v ?? ''), ENT_QUOTES, 'UTF-8');
$verifyBadge = ['verified' => 'success', 'pending' => 'warning', 'rejected' => 'danger'];
?>
<div class="container-fluid py-4">
    <div class="mb-4">
        <h4 class="mb-1"><i class="fas fa-folder-open me-2 text-primary"></i>My Customers' Documents</h4>
        <p class="text-muted mb-0">Documents uploaded by customers who booked through you (from their secure locker). Read/download for your customer work — the customer keeps ownership and can revoke sharing anytime.</p>
    </div>

    <?php if (empty($rows)): ?>
        <div class="alert alert-info">No documents from your booked customers yet. When they upload to their locker, documents appear here.</div>
    <?php else: ?>
    <div class="card border-0 shadow-sm"><div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead><tr>
                <th scope="col">Customer</th><th scope="col">Document</th><th scope="col">Type</th>
                <th scope="col">Tags</th><th scope="col">Verification</th><th scope="col">Uploaded</th><th scope="col">Action</th>
            </tr></thead>
            <tbody>
            <?php foreach ($rows as $d): ?>
                <tr>
                    <td><?= $esc($d['customer_name'] ?? 'Customer') ?><br><span class="small text-muted"><?= $esc($d['customer_phone'] ?? '') ?></span></td>
                    <td class="small"><?= $esc($d['document_name'] ?? '') ?></td>
                    <td><span class="badge bg-secondary"><?= $esc(ucfirst((string) ($d['document_type'] ?? ''))) ?></span></td>
                    <td class="small text-muted"><?= $esc($d['tags'] ?? '') ?></td>
                    <td><span class="badge bg-<?= $verifyBadge[strtolower((string) ($d['verification_status'] ?? ''))] ?? 'secondary' ?>"><?= $esc(ucfirst((string) ($d['verification_status'] ?? 'pending'))) ?></span></td>
                    <td class="small"><?= $esc($d['created_at'] ?? '') ?></td>
                    <td><a class="btn btn-outline-primary btn-sm" href="<?= BASE_URL ?>/associate/customer-documents/download/<?= (int) $d['id'] ?>"><i class="fas fa-download me-1"></i>Download</a></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div></div>
    <?php endif; ?>
</div>
