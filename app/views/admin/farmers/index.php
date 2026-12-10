<?php
$page_title = $page_title ?? 'Farmers Management';
$farmers = $farmers ?? [];
$totalFarmers = $totalFarmers ?? 0;
$activeAgreements = $activeAgreements ?? 0;
$activeLoans = $activeLoans ?? 0;
?>
<div class="container-fluid px-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h4><i class="fas fa-tractor text-success me-2"></i> Farmers Management</h4>
        <div>
            <input aria-label="Farmer search" type="text" id="farmerSearch" class="form-control form-control-sm d-inline-block w-auto me-2" placeholder="Search farmers..." onkeyup="filterFarmers()">
        </div>
    </div>

    <?php if ($msg = \App\Core\Session::flash('success')): ?>
        <div class="alert alert-success alert-dismissible fade show"><?php echo e($msg); ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
    <?php endif; ?>
    <?php if ($msg = \App\Core\Session::flash('error')): ?>
        <div class="alert alert-danger alert-dismissible fade show"><?php echo e($msg); ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
    <?php endif; ?>

    <div class="row mb-4">
        <div class="col-xl-4 col-md-4">
            <div class="card border-0 shadow-sm">
                <div class="card-body aps-cp-card-body">
                    <div class="d-flex align-items-center">
                        <div class="flex-shrink-0 me-3"><div class="bg-success bg-opacity-10 text-success rounded p-3"><i class="fas fa-tractor fa-2x"></i></div></div>
                        <div class="flex-grow-1"><h2  class="fs-6 fw-semibold text-muted mb-1">Total Farmers</h2><h3 class="mb-0"><?php echo e($totalFarmers); ?></h3></div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-xl-4 col-md-4">
            <div class="card border-0 shadow-sm">
                <div class="card-body aps-cp-card-body">
                    <div class="d-flex align-items-center">
                        <div class="flex-shrink-0 me-3"><div class="bg-primary bg-opacity-10 text-primary rounded p-3"><i class="fas fa-file-signature fa-2x"></i></div></div>
                        <div class="flex-grow-1"><h2  class="fs-6 fw-semibold text-muted mb-1">Active Agreements</h2><h3 class="mb-0"><?php echo e($activeAgreements); ?></h3></div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-xl-4 col-md-4">
            <div class="card border-0 shadow-sm">
                <div class="card-body aps-cp-card-body">
                    <div class="d-flex align-items-center">
                        <div class="flex-shrink-0 me-3"><div class="bg-warning bg-opacity-10 text-warning rounded p-3"><i class="fas fa-hand-holding-usd fa-2x"></i></div></div>
                        <div class="flex-grow-1"><h2  class="fs-6 fw-semibold text-muted mb-1">Active Loans</h2><h3 class="mb-0"><?php echo e($activeLoans); ?></h3></div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="card border-0 shadow-sm">
        <div class="card-header bg-white py-3"><h5 class="mb-0"><i class="fas fa-list me-2"></i>All Farmers</h5></div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover mb-0 aps-mcards" id="farmersTable">
                    <thead class="table-light">
                        <tr>
                            <th scope="col">Farmer Name</th>
                            <th scope="col">Mobile</th>
                            <th scope="col">Holdings</th>
                            <th scope="col">Total Land Area</th>
                            <th scope="col">Location</th>
                            <th scope="col">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($farmers as $f): ?>
                        <tr class="farmer-row">
                            <td data-label="Farmer Name"><strong><?php echo htmlspecialchars($f['name'] ?? ''); ?></strong></td>
                            <td data-label="Mobile"><?php echo htmlspecialchars($f['phone'] ?? ''); ?></td>
                            <td data-label="Holdings"><?php echo htmlspecialchars($f['holdings_count'] ?? '0'); ?></td>
                            <td data-label="Total Land Area"><?php echo htmlspecialchars($f['total_land_area'] ?? '0'); ?> sq.ft</td>
                            <td data-label="Location"><?php echo htmlspecialchars(($f['district'] ?? '') . ($f['city'] ? ', ' . $f['city'] : '')); ?></td>
                            <td data-label="Actions" class="text-nowrap">
                                <a href="<?php echo BASE_URL; ?>/admin/farmers/show/<?php echo e($f['id']); ?>" class="btn btn-sm btn-info" title="View"><i class="fas fa-eye"></i></a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                        <?php if (empty($farmers)): ?>
                        <tr><td colspan="6" class="text-center text-muted py-4"><i class="fas fa-inbox fa-2x d-block mb-2 text-muted" aria-hidden="true"></i>No farmers found.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<script>
function filterFarmers() {
    var input = document.getElementById('farmerSearch').value.toLowerCase();
    document.querySelectorAll('.farmer-row').forEach(function(row) {
        row.style.display = row.textContent.toLowerCase().indexOf(input) > -1 ? '' : 'none';
    });
}
</script>
