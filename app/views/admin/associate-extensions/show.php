<?php $associate = $associate ?? []; ?>
<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1 class="h3 mb-0"><i class="fas fa-user me-2"></i><?= htmlspecialchars($associate['name'] ?? 'Associate') ?></h1>
        <a href="<?= BASE_URL ?>/admin/associate-extensions" class="btn btn-outline-secondary"><i class="fas fa-arrow-left me-1"></i>Back</a>
    </div>
    <div class="row">
        <div class="col-md-6">
            <div class="card shadow-sm mb-4">
                <div class="card-header aps-cp-card-header"><h5 class="mb-0"><i class="fas fa-info-circle me-2"></i>Basic Info</h5></div>
                <div class="card-body aps-cp-card-body">
                    <div class="table-responsive"><table class="table table-sm">
                        <tr><th scope="col">Name</th><td><?= htmlspecialchars($associate['name'] ?? '') ?></td></tr>
                        <tr><th scope="col">Email</th><td><?= htmlspecialchars($associate['email'] ?? '') ?></td></tr>
                        <tr><th scope="col">Phone</th><td><?= htmlspecialchars($associate['phone'] ?? '') ?></td></tr>
                        <tr><th scope="col">Role</th><td><span class="badge bg-info"><?= htmlspecialchars($associate['role'] ?? '') ?></span></td></tr>
                        <tr><th scope="col">Status</th><td><span class="badge bg-<?= ($associate['user_status'] ?? '') === 'active' ? 'success' : 'secondary' ?>"><?= htmlspecialchars($associate['user_status'] ?? '') ?></span></td></tr>
                    </table></div>
                </div>
            </div>
        </div>
        <div class="col-md-6">
            <div class="card shadow-sm mb-4">
                <div class="card-header aps-cp-card-header"><h5 class="mb-0"><i class="fas fa-star me-2"></i>Extension Data</h5></div>
                <div class="card-body aps-cp-card-body">
                    <div class="table-responsive"><table class="table table-sm">
                        <?php $pointsVal = (int)($associate['total_points'] ?? $associate['points'] ?? 0); ?>
                        <?php $trainingPct = max(0, min(100, (int)($associate['training_progress'] ?? 0))); ?>
                        <tr><th scope="col">Points</th><td><span class="badge bg-warning text-dark fs-6"><?= $pointsVal ?></span></td></tr>
                        <tr><th scope="col">Badges</th><td><?= htmlspecialchars((string)($associate['badges'] ?? '-'), ENT_QUOTES, 'UTF-8') ?></td></tr>
                        <tr><th scope="col">Training Progress</th><td>
                            <div class="progress" style="min-width: 120px;">
                                <div class="progress-bar bg-info" role="progressbar" style="width: <?= $trainingPct ?>%;" aria-valuenow="<?= $trainingPct ?>" aria-valuemin="0" aria-valuemax="100"><?= $trainingPct ?>%</div>
                            </div>
                        </td></tr>
                        <tr><th scope="col">Total Visits</th><td><?= (int)($associate['total_visits'] ?? 0) ?></td></tr>
                        <tr><th scope="col">Total Appointments</th><td><?= (int)($associate['total_appointments'] ?? 0) ?></td></tr>
                        <tr><th scope="col">Total Referrals</th><td><?= (int)($associate['total_referrals'] ?? 0) ?></td></tr>
                    </table></div>
                </div>
            </div>
            <div class="card shadow-sm">
                <div class="card-header aps-cp-card-header"><h5 class="mb-0"><i class="fas fa-edit me-2"></i>Update Points</h5></div>
                <div class="card-body aps-cp-card-body">
                    <form method="post" action="<?= BASE_URL ?>/admin/associate-extensions/update-points/<?= (int)($associate['id'] ?? 0) ?>">
                        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token'] ?? '', ENT_QUOTES, 'UTF-8'); ?>">
                        <div class="mb-3">
                            <label class="form-label" for="assocPoints">Points</label>
                            <input id="assocPoints" aria-label="Points" type="number" name="points" min="0" step="1" class="form-control" value="<?= $pointsVal ?>">
                            <div class="form-text">Updates the associate's total points. Badges and training progress are shown as read-only records.</div>
                        </div>
                        <button type="submit" class="btn btn-primary"><i class="fas fa-save me-1"></i>Update Points</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
