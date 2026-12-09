<?php
$subscribers = $subscribers ?? [];
$page_title = $page_title ?? 'Newsletter Subscribers';
?>
<div class="container-fluid py-4">
    <div class="row mb-4">
        <div class="col-12">
            <div class="d-flex justify-content-between align-items-center">
                <h4 class="mb-0"><i class="fas fa-envelope-open-text me-2"></i>Newsletter Subscribers</h4>
                <div class="d-flex gap-2 align-items-center">
                <a href="<?= BASE_URL ?>/admin/promotional-offers" class="btn btn-outline-danger btn-sm"><i class="fas fa-percent me-1"></i>Promotional Offers</a>
                <span class="badge bg-primary rounded-pill fs-6"><?= count($subscribers) ?> Total</span>
                </div>
            </div>
        </div>
    </div>
    <div class="row">
        <div class="col-12">
            <div class="card shadow-sm">
                <div class="card-body aps-cp-card-body">
                    <?php if (empty($subscribers)): ?>
                        <div class="text-center py-5 text-muted">
                            <i class="fas fa-inbox fa-4x d-block mb-3"></i>
                            <h5>No subscribers yet</h5>
                            <p>Newsletter signups will appear here.</p>
                        </div>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-hover aps-mcards">
                                <thead class="table-light">
                                    <tr>
                                        <th scope="col">#</th>
                                        <th scope="col">Email</th>
                                        <th scope="col">Name</th>
                                        <th scope="col">Subscribed</th>
                                        <th scope="col">Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php $i = 1; foreach ($subscribers as $s): ?>
                                    <tr>
                                        <td><?= $i++ ?></td>
                                        <td data-label="Email"><?= htmlspecialchars($s['email'] ?? '-') ?></td>
                                        <td data-label="Name"><?= htmlspecialchars($s['name'] ?? '-') ?></td>
                                        <td data-label="Subscribed"><?= isset($s['subscribed_at']) ? date('d M Y', strtotime($s['subscribed_at'])) : '-' ?></td>
                                        <td data-label="Status">
                                            <span class="badge bg-<?= ($s['is_active'] ?? 1) ? 'success' : 'secondary' ?>">
                                                <?= ($s['is_active'] ?? 1) ? 'Active' : 'Inactive' ?>
                                            </span>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>
