<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h1 class="h3 mb-0"><i class="fas fa-user-plus me-2"></i>Associate Extensions</h1>
            <p class="text-muted small mb-0">Points, training and referral extension data for associate roles.</p>
        </div>
        <div>
            <span class="badge bg-primary fs-6"><?= count($users ?? []) ?> associates</span>
        </div>
    </div>
    <div class="card shadow-sm">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-striped table-hover mb-0 aps-mcards">
                    <thead class="table-dark">
                        <tr>
                            <th scope="col">#</th>
                            <th scope="col">Name</th>
                            <th scope="col">Email</th>
                            <th scope="col">Phone</th>
                            <th scope="col">Points</th>
                            <th scope="col">Badges</th>
                            <th scope="col">Training %</th>
                            <th scope="col">Visits</th>
                            <th scope="col">Referrals</th>
                            <th scope="col">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($users ?? [])): ?>
                            <tr><td colspan="10" class="text-center text-muted py-5">
                                <i class="fas fa-user-plus fa-3x text-muted mb-3"></i>
                                <h5 class="mt-2">No associates found</h5>
                                <p class="mb-0">No associate extension records exist yet.</p>
                            </td></tr>
                        <?php else: ?>
                            <?php foreach ($users as $a): ?>
                                <tr>
                                    <td><?= $a['id'] ?? '' ?></td>
                                    <td data-label="Name"><strong><?= htmlspecialchars($a['name'] ?? '') ?></strong></td>
                                    <td data-label="Email"><?= htmlspecialchars($a['email'] ?? '') ?></td>
                                    <td data-label="Phone"><?= htmlspecialchars($a['phone'] ?? '') ?></td>
                                    <td data-label="Points"><span class="badge bg-warning text-dark"><?= (int)($a['total_points'] ?? 0) ?></span></td>
                                    <td data-label="Badges"><?= htmlspecialchars($a['badges'] ?? '—') ?></td>
                                    <td data-label="Training %">
                                        <?php $tpct = max(0, min(100, (int)($a['training_progress'] ?? 0))); ?>
                                        <div class="progress" style="min-width: 90px;">
                                            <div class="progress-bar bg-info" role="progressbar" style="width: <?= $tpct ?>%;" aria-valuenow="<?= $tpct ?>" aria-valuemin="0" aria-valuemax="100"><?= $tpct ?>%</div>
                                        </div>
                                    </td>
                                    <td data-label="Visits"><?= (int)($a['total_visits'] ?? 0) ?></td>
                                    <td data-label="Referrals"><?= (int)($a['total_referrals'] ?? 0) ?></td>
                                    <td data-label="Actions">
                                        <a href="<?= BASE_URL ?>/admin/associate-extensions/show/<?= $a['id'] ?>" class="btn btn-sm btn-outline-primary"><i class="fas fa-eye"></i></a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
