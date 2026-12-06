<?php
/**
 * Pricing Plan History View
 */
$page_title = $page_title ?? 'Pricing Plan History';
$colony = $colony ?? [];
$plans = $plans ?? [];
$base = defined('BASE_URL') ? BASE_URL : '';
?>
<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
                <h1 class="h3 mb-0"><?= htmlspecialchars($page_title) ?></h1>
                <div>
                    <a href="<?= BASE_URL ?>/admin/colony-pipeline/<?= (int)$colony['id'] ?>/pricing" class="btn btn-outline-secondary">
                        <i class="fas fa-arrow-left me-1"></i>Back to Pricing
                    </a>
                    <form method="POST" action="<?= BASE_URL ?>/admin/colony-pipeline/<?= (int)$colony['id'] ?>/pricing-plan/save" class="d-inline ms-2">
                        <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?? '' ?>">
                        <button type="submit" class="btn btn-primary"><i class="fas fa-plus me-1"></i>New Plan Version</button>
                    </form>
                </div>
            </div>
            
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0">Colony: <?= htmlspecialchars($colony['name'] ?? '') ?></h5>
                </div>
                <div class="card-body">
                    <?php if (empty($plans)): ?>
                        <div class="text-center py-5">
                            <i class="fas fa-history fa-3x text-muted mb-3"></i>
                            <h5 class="text-muted">No pricing plans yet</h5>
                            <p class="text-muted">Create your first pricing plan version to get started.</p>
                            <form method="POST" action="<?= BASE_URL ?>/admin/colony-pipeline/<?= (int)$colony['id'] ?>/pricing-plan/save" class="d-inline">
                                <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?? '' ?>">
                                <button type="submit" class="btn btn-primary mt-3"><i class="fas fa-plus me-1"></i>Create First Plan</button>
                            </form>
                        </div>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-hover align-middle">
                                <thead class="table-light">
                                    <tr>
                                        <th scope="col">Version</th>
                                        <th scope="col">Name</th>
                                        <th scope="col">Base Price</th>
                                        <th scope="col">Premiums</th>
                                        <th scope="col">Status</th>
                                        <th scope="col">Created By</th>
                                        <th scope="col">Created At</th>
                                        <th scope="col">Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($plans as $plan): ?>
                                        <tr class="<?= $plan['is_active'] ? 'table-success' : '' ?>">
                                            <td><strong>v<?= (int)$plan['version'] ?></strong></td>
                                            <td><?= htmlspecialchars($plan['name']) ?></td>
                                            <td>₹<?= number_format($plan['base_price_per_sqft'], 2) ?>/sqft</td>
                                            <td>
                                                <small>
                                                    <?php 
                                                    $premiums = json_decode($plan['premiums'], true);
                                                    if ($premiums) {
                                                        echo 'Corner: ' . ($premiums['corner_premium_pct'] ?? 0) . '% ';
                                                        echo 'Park: ' . ($premiums['park_facing_premium_pct'] ?? 0) . '% ';
                                                        echo 'Road: ' . ($premiums['wide_road_premium_pct'] ?? 0) . '%';
                                                    }
                                                    ?>
                                                </small>
                                            </td>
                                            <td>
                                                <?php if ($plan['is_active']): ?>
                                                    <span class="badge bg-success"><i class="fas fa-check-circle me-1"></i>Active</span>
                                                <?php else: ?>
                                                    <span class="badge bg-secondary">Inactive</span>
                                                <?php endif; ?>
                                            </td>
                                            <td><?= htmlspecialchars($plan['created_by'] ?? '—') ?></td>
                                            <td><?= date('M d, Y H:i', strtotime($plan['created_at'])) ?></td>
                                            <td>
                                                <div class="btn-group btn-group-sm">
                                                    <?php if (!$plan['is_active']): ?>
                                                        <form method="POST" action="<?= BASE_URL ?>/admin/colony-pipeline/<?= (int)$colony['id'] ?>/pricing-plan/<?= (int)$plan['id'] ?>/activate">
                                                            <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?? '' ?>">
                                                            <button type="submit" class="btn btn-outline-success" title="Activate">
                                                                <i class="fas fa-check"></i>
                                                            </button>
                                                        </form>
                                                    <?php endif; ?>
                                                    <form method="POST" action="<?= BASE_URL ?>/admin/colony-pipeline/<?= (int)$colony['id'] ?>/pricing-plan/<?= (int)$plan['id'] ?>/apply" class="d-inline">
                                                        <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?? '' ?>">
                                                        <button type="submit" class="btn btn-outline-primary" title="Apply to plots"><i class="fas fa-magic"></i></button>
                                                    </form>
                                                    <span class="btn btn-outline-info disabled" title="Plan details are shown in this table"><i class="fas fa-eye"></i></span>
                                                </div>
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