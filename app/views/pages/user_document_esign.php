<?php
$page_title = $page_title ?? __('user_document_esign_page_title', 'My Document E-Sign');
$documents = $documents ?? [];
?>
<div class="container py-4">
    <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
        <h3 class="mb-0"><i class="fas fa-file-signature me-2 text-primary"></i><?php echo __('user_document_esign_heading', 'My Document E-Sign'); ?></h3>
    </div>

    <div class="alert alert-info">
        Documents you created (owner = created_by) are listed here. Signing and cancelling is an admin-desk action — see <a href="<?= BASE_URL ?>/admin/document-esign">Document E-Sign Management</a>.
    </div>

    <?php if (empty($documents)): ?>
    <div class="card">
        <div class="card-body text-center py-5">
            <i class="fas fa-file-alt fa-4x text-muted mb-3"></i>
            <h5 class="text-muted">No document e-sign records yet</h5>
            <p class="text-muted">Documents created for your account will appear here.</p>
        </div>
    </div>
    <?php else: ?>
    <div class="card">
        <div class="card-body">
            <div class="overflow-x-auto">
                <div class="table-responsive"><table class="table table-zebra w-100 aps-mcards">
                    <thead>
                        <tr>
                            <th scope="col">ID</th>
                            <th scope="col">Document Type</th>
                            <th scope="col">Title</th>
                            <th scope="col">Status</th>
                            <th scope="col">Created At</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($documents as $doc): ?>
                        <tr>
                            <td>#<?= (int)($doc['id'] ?? 0) ?></td>
                            <td><span class="badge bg-info"><?= htmlspecialchars((string)($doc['document_type'] ?? '')) ?></span></td>
                            <td><?= htmlspecialchars((string)($doc['title'] ?? '')) ?></td>
                            <td>
                                <?php
                                $docStatus = (string)($doc['status'] ?? 'pending');
                                if ($docStatus === 'pending') {
                                    echo '<span class="badge bg-warning text-dark">Pending</span>';
                                } elseif ($docStatus === 'signed') {
                                    echo '<span class="badge bg-success">Signed</span>';
                                } elseif ($docStatus === 'cancelled') {
                                    echo '<span class="badge bg-danger">Cancelled</span>';
                                } else {
                                    echo '<span class="badge bg-secondary">Unknown</span>';
                                }
                                ?>
                            </td>
                            <td><?= htmlspecialchars((string)($doc['created_at'] ?? '')) ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table></div>
            </div>
        </div>
    </div>
    <?php endif; ?>
</div>
