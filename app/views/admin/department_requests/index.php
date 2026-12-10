<?php
/**
 * Department Requests List - filtered by department
 */
?>

<div class="row mb-4">
    <div class="col-12 d-flex justify-content-between align-items-center">
        <h1 class="h3 mb-0">
            Department Requests: <?= htmlspecialchars($department_name ?? $department_code) ?>
        </h1>
        <a href="<?= BASE_URL ?>/admin/department-requests/submit" class="btn btn-primary">
            <i class="fas fa-plus"></i> Submit Request
        </a>
    </div>
</div>

<div class="row mb-3">
    <div class="col-12">
        <div class="d-flex gap-2">
            <a href="?department=<?= $department_code ?>" class="btn btn-outline-secondary btn-sm <?= empty($statusFilter) ? 'active' : '' ?>">All</a>
            <a href="?department=<?= $department_code ?>&status=open" class="btn btn-outline-secondary btn-sm <?= $statusFilter === 'open' ? 'active' : '' ?>">Open</a>
            <a href="?department=<?= $department_code ?>&status=in_progress" class="btn btn-outline-secondary btn-sm <?= $statusFilter === 'in_progress' ? 'active' : '' ?>">In Progress</a>
            <a href="?department=<?= $department_code ?>&status=resolved" class="btn btn-outline-secondary btn-sm <?= $statusFilter === 'resolved' ? 'active' : '' ?>">Resolved</a>
            <a href="?department=<?= $department_code ?>&status=closed" class="btn btn-outline-secondary btn-sm <?= $statusFilter === 'closed' ? 'active' : '' ?>">Closed</a>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-body">
        <?php if (empty($requests)): ?>
        <p class="text-muted text-center py-4">No requests found</p>
        <?php else: ?>
        <div class="table-responsive">
            <table class="table table-hover aps-mcards">
                <thead>
                    <tr>
                        <th scope="col">ID</th>
                        <th scope="col">Type</th>
                        <th scope="col">Title</th>
                        <th scope="col">Priority</th>
                        <th scope="col">Status</th>
                        <th scope="col">Requester</th>
                        <th scope="col">Assignee</th>
                        <th scope="col">Created</th>
                        <th scope="col">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($requests as $req): ?>
                    <tr>
                        <td><a href="<?= BASE_URL ?>/admin/department-requests/<?= $req['id'] ?>">#<?= $req['id'] ?></a></td>
                        <td data-label="Type"><span class="badge bg-info"><?= ucfirst($req['request_type']) ?></span></td>
                        <td data-label="Title"><?= htmlspecialchars($req['title'] ?? '') ?></td>
                        <td data-label="Priority">
                            <span class="badge bg-<?= $req['priority'] === 'urgent' ? 'danger' : ($req['priority'] === 'high' ? 'warning' : ($req['priority'] === 'medium' ? 'info' : 'secondary')) ?>">
                                <?= ucfirst($req['priority']) ?>
                            </span>
                        </td>
                        <td data-label="Status">
                            <span class="badge bg-<?= $req['status'] === 'open' ? 'secondary' : ($req['status'] === 'in_progress' ? 'warning' : ($req['status'] === 'resolved' ? 'success' : ($req['status'] === 'rejected' ? 'danger' : 'info'))) ?>">
                                <?= ucfirst($req['status']) ?>
                            </span>
                        </td>
                        <td data-label="Requester"><?= htmlspecialchars($req['requester_name_full'] ?? $req['requester_name'] ?? '') ?></td>
                        <td data-label="Assignee"><?= htmlspecialchars($req['assignee_name'] ?? 'Unassigned') ?></td>
                        <td data-label="Created"><?= date('M j, Y', strtotime($req['created_at'])) ?></td>
                        <td data-label="Actions">
                            <a href="<?= BASE_URL ?>/admin/department-requests/<?= $req['id'] ?>" class="btn btn-sm btn-outline-primary">View</a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>
    </div>
</div>

<div class="row mt-3">
    <div class="col-12">
        <h5>Stats for <?= htmlspecialchars($department_name ?? $department_code) ?></h5>
        <div class="row g-2">
            <div class="col-2"><span class="badge bg-secondary">Total: <?= $stats['total'] ?? 0 ?></span></div>
            <div class="col-2"><span class="badge bg-warning">In Progress: <?= $stats['in_progress'] ?? 0 ?></span></div>
            <div class="col-2"><span class="badge bg-info">Open: <?= $stats['open'] ?? 0 ?></span></div>
            <div class="col-2"><span class="badge bg-success">Resolved: <?= $stats['resolved'] ?? 0 ?></span></div>
            <div class="col-2"><span class="badge bg-danger">Rejected: <?= $stats['rejected'] ?? 0 ?></span></div>
        </div>
    </div>
</div>