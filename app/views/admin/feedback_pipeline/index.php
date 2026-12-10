<?php
$page_title = 'Customer Feedback Pipeline';
?>
<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h1 class="h3 mb-0">Customer Feedback Pipeline</h1>
        <a href="<?= BASE_URL ?>/admin/feedback-pipeline/create" class="btn btn-primary">Dispatch Survey</a>
    </div>
    <div class="row mb-3">
        <div class="col-md-3"><div class="card"><div class="card-body"><strong>Total</strong><div><?= (int)$stats['total'] ?></div></div></div></div>
        <div class="col-md-3"><div class="card"><div class="card-body"><strong>Sent</strong><div><?= (int)$stats['sent'] ?></div></div></div></div>
        <div class="col-md-3"><div class="card"><div class="card-body"><strong>Responded</strong><div><?= (int)$stats['responded'] ?></div></div></div></div>
        <div class="col-md-3"><div class="card"><div class="card-body"><strong>Avg Rating</strong><div><?= htmlspecialchars((string)$stats['avg_rating']) ?></div></div></div></div>
    </div>
    <div class="card">
        <div class="card-body">
            <table class="table table-striped aps-mcards">
                <thead>
                    <tr>
                        <th scope="col">ID</th>
                        <th scope="col">Source</th>
                        <th scope="col">Customer</th>
                        <th scope="col">Channel</th>
                        <th scope="col">Status</th>
                        <th scope="col">Rating</th>
                        <th scope="col">Sent</th>
                        <th scope="col">Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($items as $item): ?>
                    <tr>
                        <td><?= (int)$item['id'] ?></td>
                        <td data-label="Source"><?= htmlspecialchars($item['source_type'] ?? '') ?> #<?= (int)($item['source_id'] ?? 0) ?></td>
                        <td data-label="Customer"><?= htmlspecialchars($item['user_name'] ?? '') ?></td>
                        <td data-label="Channel"><?= htmlspecialchars($item['channel'] ?? '') ?></td>
                        <td data-label="Status"><?= htmlspecialchars($item['status'] ?? '') ?></td>
                        <td data-label="Rating"><?= htmlspecialchars((string)($item['rating'] ?? '')) ?></td>
                        <td data-label="Sent"><?= htmlspecialchars($item['sent_at'] ?? '') ?></td>
                        <td data-label="Action"><a href="<?= BASE_URL ?>/admin/feedback-pipeline/show/<?= (int)$item['id'] ?>" class="btn btn-sm btn-outline-primary">View</a></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
