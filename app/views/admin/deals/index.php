<?php

/**
 * Deal Tracking - List View
 */

$page_title = 'Deal Tracking - APS Dream Home';
?>

<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h1 class="h3 mb-2"><i class="fas fa-handshake me-2"></i>Deal Tracking</h1>
            <p class="text-muted">Manage sales deals through the pipeline</p>
        </div>
        <div class="btn-group">
            <a href="<?= BASE_URL ?>/admin/deals/create" class="btn btn-primary">
                <i class="fas fa-plus me-2"></i>Create Deal
            </a>
            <a href="<?= BASE_URL ?>/admin/deals/kanban" class="btn btn-outline-secondary">
                <i class="fas fa-columns me-2"></i>Kanban View
            </a>
        </div>
    </div>

    <!-- Stats Cards -->
    <div class="row mb-4">
        <div class="col-md-3">
            <div class="card bg-primary text-white">
                <div class="card-body aps-cp-card-body">
                    <div class="d-flex justify-content-between">
                        <div>
                            <h2  class="fs-6 fw-semibold card-title mb-0">Pipeline Value</h2>
                            <h3 class="mb-0">₹<?= number_format(floatval($stats['pipeline_value'] ?? 0), 0) ?>L</h3>
                        </div>
                        <i class="fas fa-funnel-dollar fa-2x opacity-50"></i>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card bg-success text-white">
                <div class="card-body aps-cp-card-body">
                    <div class="d-flex justify-content-between">
                        <div>
                            <h2  class="fs-6 fw-semibold card-title mb-0">Won Deals</h2>
                            <h3 class="mb-0"><?= $stats['won_count'] ?? 0 ?></h3>
                        </div>
                        <i class="fas fa-trophy fa-2x opacity-50"></i>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card bg-info text-white">
                <div class="card-body aps-cp-card-body">
                    <div class="d-flex justify-content-between">
                        <div>
                            <h2  class="fs-6 fw-semibold card-title mb-0">Total Revenue</h2>
                            <h3 class="mb-0">₹<?= number_format(floatval($stats['total_revenue'] ?? 0), 0) ?>L</h3>
                        </div>
                        <i class="fas fa-rupee-sign fa-2x opacity-50"></i>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card bg-warning text-dark">
                <div class="card-body aps-cp-card-body">
                    <div class="d-flex justify-content-between">
                        <div>
                            <h2  class="fs-6 fw-semibold card-title mb-0">Win Rate</h2>
                            <h3 class="mb-0">
                                <?php
                                $total = ($stats['won_count'] ?? 0) + ($stats['lost_count'] ?? 0);
                                echo $total > 0 ? round(($stats['won_count'] / $total) * 100) : 0;
                                ?>%
                            </h3>
                        </div>
                        <i class="fas fa-percentage fa-2x opacity-50"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Filters -->
    <div class="card mb-4">
        <div class="card-header bg-light">
            <h5 class="mb-0"><i class="fas fa-filter me-2"></i>Filters</h5>
        </div>
        <div class="card-body aps-cp-card-body">
            <form method="GET" class="row g-3">
                <div class="col-md-3">
                    <label class="form-label">Stage</label>
                    <select aria-label="Stage" class="form-select" name="stage">
                        <option value="">All Stages</option>
                        <?php foreach (($stages ?? []) as $stage): ?>
                            <option value="<?= $stage['id'] ?>" <?= ($filters['stage'] ?? '') == $stage['id'] ? 'selected' : '' ?>>
                                <?= $stage['name'] ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-5">
                    <label class="form-label">Search</label>
                    <input aria-label="Search" type="text" class="form-control" name="search" value="<?= htmlspecialchars($filters['search'] ?? '') ?>" placeholder="Lead name, email, property...">
                </div>
                <div class="col-md-4 d-flex align-items-end">
                    <button type="submit" class="btn btn-primary me-2">
                        <i class="fas fa-search me-2"></i>Apply
                    </button>
                    <a href="<?= BASE_URL ?>/admin/deals" class="btn btn-outline-secondary">Reset</a>
                </div>
            </form>
        </div>
    </div>

    <!-- Deals Table -->
    <div class="card aps-cp-card">
        <div class="card-header bg-light">
            <h5 class="mb-0"><i class="fas fa-list me-2"></i>Deals (<?= count($deals ?? []) ?>)</h5>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover mb-0 aps-mcards">
                    <thead class="table-light">
                        <tr>
                            <th scope="col">Lead</th>
                            <th scope="col">Property</th>
                            <th scope="col">Deal Value</th>
                            <th scope="col">Stage</th>
                            <th scope="col">Expected Close</th>
                            <th scope="col">Assigned To</th>
                            <th scope="col">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($deals ?? [])): ?>
                        <tr>
                            <td colspan="7" class="text-center py-5">
                                <i class="fas fa-handshake fa-3x text-muted mb-3"></i>
                                <h5 class="text-muted">No deals in pipeline</h5>
                                <p class="text-muted mb-3">Start tracking your sales deals through the pipeline. Create a deal from a qualified lead to begin managing your sales process.</p>
                                <a href="<?= BASE_URL ?>/admin/deals/create" class="btn btn-primary me-2">
                                    <i class="fas fa-plus me-1"></i> Create Deal
                                </a>
                                <a href="<?= BASE_URL ?>/admin/deals/kanban" class="btn btn-outline-secondary">
                                    <i class="fas fa-columns me-1"></i> Kanban View
                                </a>
                            </td>
                        </tr>
                        <?php else: ?>
                        <?php foreach ($deals as $deal):
                            $stageColor = array_column($stages, 'color', 'id')[$deal['stage_id']] ?? 'secondary';
                            $stageName = array_column($stages, 'name', 'id')[$deal['stage_id']] ?? 'New Lead';
                        ?>
                            <tr>
                                <td data-label="Lead">
                                    <strong><?= htmlspecialchars($deal['lead_name'] ?? '') ?></strong>
                                    <br><small class="text-muted"><?= htmlspecialchars($deal['lead_email'] ?? '') ?></small>
                                </td>
                                <td data-label="Property"><?= htmlspecialchars($deal['property_title'] ?? 'Not specified') ?></td>
                                <td data-label="Deal Value"><strong>₹<?= number_format(floatval($deal['deal_value'] ?? 0), 0) ?>L</strong></td>
                                <td data-label="Stage">
                                    <span class="badge bg-<?= $stageColor ?>">
                                        <?= htmlspecialchars($stageName) ?>
                                    </span>
                                </td>
                                <td data-label="Expected Close">
                                    <?= $deal['expected_close_date'] ? date('M d, Y', strtotime($deal['expected_close_date'])) : 'Not set' ?>
                                </td>
                                <td data-label="Assigned To"><?= htmlspecialchars($deal['assigned_to_name'] ?? 'Unassigned') ?></td>
                                <td data-label="Actions">
                                    <div class="btn-group btn-group-sm">
                                        <button class="btn btn-outline-success" onclick="updateStage(<?= $deal['id'] ?>, 'won')" title="Mark as Won">
                                            <i class="fas fa-check"></i>
                                        </button>
                                        <button class="btn btn-outline-danger" onclick="updateStage(<?= $deal['id'] ?>, 'lost')" title="Mark as Lost">
                                            <i class="fas fa-times"></i>
                                        </button>
                                    </div>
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

<script>
    function updateStage(dealId, stage) {
        apsConfirm('Are you sure you want to mark this deal as ' + stage.toUpperCase() + '?').then(function(ok) {
            if (!ok) return;

            var csrf = '<?= htmlspecialchars($_SESSION['csrf_token'] ?? '') ?>';
            showLoader();
            fetch('<?= BASE_URL ?>/admin/deals/' + dealId + '/stage', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded'
                },
                body: 'stage=' + stage + '&csrf_token=' + csrf
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    location.reload();
                } else {
                    showToast('Failed to update deal stage', 'danger');
                }
            })
            .catch(error => {
                showToast('Error updating deal stage', 'danger');
            }).finally(() => hideLoader());
        });
    }
</script>
