<?php $calculations = $calculations ?? []; ?>
<div class="container-fluid">
    <div class="row">
        <div class="col-12">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h2><i class="fas fa-coins"></i> Calculations</h2>
                <div>
                    <a href="<?= BASE_URL ?>/admin/commission" class="btn btn-secondary">
                        <i class="fas fa-arrow-left"></i> Commission
                    </a>
                </div>
            </div>

            <div class="card aps-cp-card">
                <div class="card-body aps-cp-card-body">
                    <?php if (!empty($calculations)): ?>
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th scope="col">Date</th>
                                        <th scope="col">Associate</th>
                                        <th scope="col">Type</th>
                                        <th scope="col">Amount</th>
                                        <th scope="col">Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($calculations as $c): ?>
                                        <tr>
                                            <td><?= e(!empty($c['created_at']) ? date('M d, Y H:i', strtotime((string)$c['created_at'])) : '—') ?></td>
                                            <td><?= e($c['associate_name'] ?? 'Unknown') ?></td>
                                            <td><span class="badge bg-info"><?= e($c['commission_type'] ?? 'commission') ?></span></td>
                                            <td>₹<?= number_format((float)($c['amount'] ?? 0), 2) ?></td>
                                            <td><?= e($c['status'] ?? '—') ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php else: ?>
                        <div class="alert alert-info mb-0">
                            <i class="fas fa-info-circle"></i> No commission calculations recorded yet.
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>
