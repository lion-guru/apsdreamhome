<?php $pageTitle = 'Construction Dashboard'; ?>
<div class="container-fluid py-4">
    <nav aria-label="breadcrumb">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="<?= BASE_URL ?>"><i class="fas fa-home me-1"></i>Home</a></li>
            <li class="breadcrumb-item"><a href="<?= BASE_URL ?>/employee/dashboard">Employee</a></li>
            <li class="breadcrumb-item active" aria-current="page">Construction Dashboard</li>
        </ol>
    </nav>
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h4 class="mb-0"><i class="fas fa-hard-hat me-2"></i>Construction Dashboard</h4>
        <span class="text-muted small"><i class="far fa-calendar-alt me-1"></i><?= date('l, F j, Y') ?></span>
    </div>
    <div class="row g-3 mb-4">
        <div class="col-xl-3 col-md-6">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body text-center">
                    <div class="display-6 text-primary mb-2"><i class="fas fa-project-diagram"></i></div>
                    <h3 class="fw-bold mb-1"><?= e($activeProjects ?? 0) ?></h3>
                    <p class="text-muted mb-0">Active Projects</p>
                </div>
            </div>
        </div>
        <div class="col-xl-3 col-md-6">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body text-center">
                    <div class="display-6 text-secondary mb-2"><i class="fas fa-building"></i></div>
                    <h3 class="fw-bold mb-1"><?= e($totalProjects ?? 0) ?></h3>
                    <p class="text-muted mb-0">Total Projects</p>
                </div>
            </div>
        </div>
        <div class="col-xl-3 col-md-6">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body text-center">
                    <div class="display-6 text-warning mb-2"><i class="fas fa-clipboard-check"></i></div>
                    <h3 class="fw-bold mb-1"><?= e($pendingApprovals ?? 0) ?></h3>
                    <p class="text-muted mb-0">Pending Approvals</p>
                </div>
            </div>
        </div>
        <div class="col-xl-3 col-md-6">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body text-center">
                    <div class="display-6 text-info mb-2"><i class="fas fa-calendar-day"></i></div>
                    <h3 class="fw-bold mb-1"><?= e($siteVisitsToday ?? 0) ?></h3>
                    <p class="text-muted mb-0">Site Visits Today</p>
                </div>
            </div>
        </div>
    </div>
    <div class="row g-3">
        <div class="col-lg-6">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white border-bottom-0"><h2  class="fs-6 fw-semibold mb-0"><i class="fas fa-tasks me-2"></i>Recent Projects</h2></div>
                <div class="card-body aps-cp-card-body">
                    <?php if (!empty($recentProjects)): ?>
                        <div class="table-responsive"><table class="table table-sm table-hover mb-0">
                            <thead><tr><th scope="col">Project</th><th scope="col">Status</th><th scope="col">Created</th></tr></thead>
                            <tbody>
                                <?php foreach ($recentProjects as $p): ?>
                                <tr>
                                    <td class="small"><?= htmlspecialchars($p['name'] ?? '') ?></td>
                                    <td><span class="badge bg-primary"><?= htmlspecialchars(ucfirst((string)($p['status'] ?? ''))) ?></span></td>
                                    <td class="small"><?= htmlspecialchars($p['created_at'] ?? '') ?></td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table></div>
                    <?php else: ?>
                        <div class="text-center py-4"><i class="fas fa-hard-hat fa-2x text-muted mb-2"></i><p class="text-muted mb-0">No projects yet</p></div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        <div class="col-lg-6">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white border-bottom-0"><h2  class="fs-6 fw-semibold mb-0"><i class="fas fa-chart-bar me-2"></i>Projects by Status</h2></div>
                <div class="card-body aps-cp-card-body">
                    <?php if (!empty($projectStatus)): ?>
                        <?php foreach ($projectStatus as $ps): ?>
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <span><?= htmlspecialchars($ps['label'] ?? '') ?></span>
                            <span class="badge bg-primary"><?= e($ps['count'] ?? 0) ?></span>
                        </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="text-center py-4"><i class="fas fa-chart-pie fa-2x text-muted mb-2"></i><p class="text-muted mb-0">No project data</p></div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>
