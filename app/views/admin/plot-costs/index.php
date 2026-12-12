<?php
/**
 * Plot Cost Calculator - Index
 * Lists all colonies with cost summary
 */

$page_title = 'Plot Development Cost Calculator - APS Dream Home';
?>

<div class="container-fluid py-4">
    <!-- Header -->
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h1 class="h3 mb-2"><i class="fas fa-calculator me-2"></i>Plot Development Cost Calculator</h1>
            <p class="text-muted">Manage colony development costs and plot pricing</p>
        </div>
    </div>



    <!-- Colonies List -->
    <div class="card aps-cp-card">
        <div class="card-header bg-primary text-white">
            <h5 class="mb-0"><i class="fas fa-home me-2"></i>Colonies</h5>
        </div>
        <div class="card-body aps-cp-card-body">
            <?php if (empty($colonies)): ?>
                <div class="text-center py-5">
                    <i class="fas fa-folder-open fa-4x text-muted mb-3"></i>
                    <p class="text-muted">No colonies found. <a href="<?= BASE_URL ?>/admin/colonies/add">Add a colony</a> to start tracking costs.</p>
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-hover aps-mcards">
                        <thead class="table-light">
                            <tr>
                                <th scope="col">Colony Name</th>
                                <th scope="col">Location</th>
                                <th scope="col">Total Plots</th>
                                <th scope="col">Total Area (sqft)</th>
                                <th scope="col">Total Cost</th>
                                <th scope="col">Cost/Plot</th>
                                <th scope="col">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($colonies as $colony): ?>
                            <tr>
                                <td data-label="Colony Name">
                                    <strong><?= htmlspecialchars($colony['name'] ?? 'N/A') ?></strong>
                                </td>
                                <td data-label="Location"><?= htmlspecialchars($colony['location'] ?? 'N/A') ?></td>
                                <td data-label="Total Plots"><span class="badge bg-info"><?= intval($colony['total_plots']) ?></span></td>
                                <td data-label="Total Area (sqft)"><?= number_format(floatval($colony['total_area_sqft'] ?? 0) ?? 0) ?></td>
                                <td data-label="Total Cost">
                                    <strong class="text-success">₹<?= number_format(floatval($colony['total_cost'] ?? 0) ?? 0) ?></strong>
                                </td>
                                <td data-label="Cost/Plot">
                                    <?php 
                                    $perPlot = $colony['total_plots'] > 0 
                                        ? ($colony['total_cost'] ?? 0) / $colony['total_plots'] 
                                        : 0;
                                    ?>
                                    ₹<?= number_format($perPlot, 0) ?>
                                </td>
                                <td data-label="Actions">
                                    <div class="btn-group btn-group-sm">
                                        <a href="<?= BASE_URL ?>/admin/plot-costs/colony/<?= $colony['id'] ?>" class="btn btn-primary" title="View Details">
                                            <i class="fas fa-eye"></i>
                                        </a>
                                        <a href="<?= BASE_URL ?>/admin/plot-costs/report/<?= $colony['id'] ?>" class="btn btn-info" title="Cost Report">
                                            <i class="fas fa-file-alt"></i>
                                        </a>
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

    <!-- Cost Types Legend -->
    <div class="card mt-4">
        <div class="card-header bg-secondary text-white">
            <h5 class="mb-0"><i class="fas fa-info-circle me-2"></i>Cost Categories</h5>
        </div>
        <div class="card-body aps-cp-card-body">
            <div class="row">
                <div class="col-md-3">
                    <div class="d-flex align-items-center mb-2">
                        <span class="badge bg-primary me-2">Land</span>
                        <small>Land purchase, registry, mutation</small>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="d-flex align-items-center mb-2">
                        <span class="badge bg-success me-2">Development</span>
                        <small>Roads, drainage, electricity</small>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="d-flex align-items-center mb-2">
                        <span class="badge bg-warning me-2">Amenities</span>
                        <small>Park, club, garden</small>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="d-flex align-items-center mb-2">
                        <span class="badge bg-info me-2">Legal</span>
                        <small>Agreement, NOC, approvals</small>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>


