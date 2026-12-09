<?php
/**
 * Admin Jobs Index View
 * HR/Admin can view and manage all job postings
 */

$base = defined('BASE_URL') ? BASE_URL : '/' . trim(dirname($_SERVER['SCRIPT_NAME'] ?? ''), '/');
$page_title = $page_title ?? 'Job Management';
$jobs = $jobs ?? [];
$error = $error ?? null;
?>

<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h1 class="h3 mb-0"><i class="fas fa-briefcase me-2"></i>Job Management</h1>
            <p class="text-muted mb-0">Manage job postings and view applications</p>
        </div>
        <div>
            <a href="<?php echo e($base); ?>/admin/jobs/applications" class="btn btn-outline-primary me-2">
                <i class="fas fa-users me-1"></i>Applications
            </a>
            <a href="<?php echo e($base); ?>/admin/jobs/create" class="btn btn-primary">
                <i class="fas fa-plus me-1"></i>Post New Job
            </a>
        </div>
    </div>

    <?php if ($error): ?>
        <div class="alert alert-danger"><?php echo e($error); ?></div>
    <?php endif; ?>

    <div class="card shadow-sm">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover mb-0 aps-mcards">
                    <thead class="bg-light">
                        <tr>
                            <th scope="col">Job Title</th>
                            <th scope="col">Department</th>
                            <th scope="col">Location</th>
                            <th scope="col">Type</th>
                            <th scope="col">Posted</th>
                            <th scope="col">Status</th>
                            <th scope="col">Applications</th>
                            <th scope="col">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($jobs)): ?>
                            <tr>
                                <td colspan="8" class="text-center py-4 text-muted">
                                    <i class="fas fa-inbox fa-2x mb-2"></i>
                                    <p>No jobs posted yet. <a href="<?php echo e($base); ?>/admin/jobs/create">Post your first job</a></p>
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($jobs as $job): ?>
                                <tr>
                                    <td data-label="Job Title">
                                        <strong><?php echo htmlspecialchars($job['title'] ?? ''); ?></strong>
                                        <br><small class="text-muted"><?php echo htmlspecialchars($job['experience'] ?? ''); ?></small>
                                    </td>
                                    <td data-label="Department"><?php echo htmlspecialchars($job['department'] ?? ''); ?></td>
                                    <td data-label="Location"><?php echo htmlspecialchars($job['location'] ?? ''); ?></td>
                                    <td data-label="Type">
                                        <span class="badge bg-info"><?php echo htmlspecialchars($job['job_type'] ?? ''); ?></span>
                                    </td>
                                    <td data-label="Posted">
                                        <?php echo isset($job['posted_date']) ? date('M d, Y', strtotime($job['posted_date'])) : 'N/A'; ?>
                                        <br><small class="text-muted">by <?php echo htmlspecialchars($job['posted_by_name'] ?? 'Admin'); ?></small>
                                    </td>
                                    <td data-label="Status">
                                        <span class="badge bg-<?php echo ($job['status'] ?? '') === 'active' ? 'success' : (($job['status'] ?? '') === 'closed' ? 'danger' : 'secondary'); ?>">
                                            <?php echo ucfirst($job['status'] ?? 'unknown'); ?>
                                        </span>
                                    </td>
                                    <td data-label="Applications">
                                        <a href="<?php echo e($base); ?>/admin/jobs/applications/<?php echo $job['id']; ?>" class="btn btn-sm btn-outline-primary">
                                            <i class="fas fa-users me-1"></i><?php echo $job['application_count'] ?? 0; ?> Applications
                                        </a>
                                    </td>
                                    <td data-label="Actions">
                                        <div class="btn-group btn-group-sm">
                                            <a href="<?php echo e($base); ?>/admin/jobs/edit/<?php echo $job['id']; ?>" class="btn btn-outline-secondary" title="Edit">
                                                <i class="fas fa-edit"></i>
                                            </a>
                                            <button type="button" class="btn btn-outline-danger" onclick="deleteJob(<?php echo e($job['id']); ?>)" title="Delete">
                                                <i class="fas fa-trash"></i>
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
// S835: layout meta token never reached native fetch(); send it explicitly.
const JB_CSRF = <?= json_encode($_SESSION['csrf_token'] ?? '') ?>;
function deleteJob(id) {
    apsConfirm('Are you sure you want to delete this job posting? All applications will also be deleted.').then(function(ok) {
        if (!ok) return;
        showLoader();
        fetch('<?php echo e($base); ?>/admin/jobs/manage/' + id + '/delete', {
            method: 'POST',
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
                'X-CSRF-Token': JB_CSRF
            }
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                location.reload();
            } else {
                showToast('Error: ' + data.error, 'danger');
            }
        }).finally(() => hideLoader());
    });
}
</script>
