<?php
$page_title = $page_title ?? 'Builder Management - APS Dream Home';
$page_heading = $page_heading ?? 'Builder Management';
$builders = $builders ?? [];
?>
<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2 class="mb-0"><i class="fas fa-building me-2"></i><?= htmlspecialchars($page_heading ?? '') ?></h2>
        <span class="btn btn-primary disabled" title="Builder creation is not available yet"><i class="fas fa-plus me-2"></i>Add Builder</span>
    </div>

    <div class="card border-0 shadow-sm">
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-bordered table-hover aps-mcards" width="100%" cellspacing="0">
                    <thead class="table-light">
                        <tr>
                            <th scope="col">ID</th>
                            <th scope="col">Name</th>
                            <th scope="col">Company</th>
                            <th scope="col">Contact Person</th>
                            <th scope="col">Email</th>
                            <th scope="col">Phone</th>
                            <th scope="col">Projects</th>
                            <th scope="col">Status</th>
                            <th scope="col">Created</th>
                            <th scope="col">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!empty($builders)): ?>
                            <?php foreach ($builders as $b): ?>
                            <tr>
                                <td><?= $b['id'] ?? '' ?></td>
                                <td data-label="Name"><?= htmlspecialchars($b['name'] ?? '') ?></td>
                                <td data-label="Company"><?= htmlspecialchars($b['company_name'] ?? '') ?></td>
                                <td data-label="Contact Person"><?= htmlspecialchars($b['contact_person'] ?? '') ?></td>
                                <td data-label="Email"><?= htmlspecialchars($b['email'] ?? '') ?></td>
                                <td data-label="Phone"><?= htmlspecialchars($b['phone'] ?? '') ?></td>
                                <td data-label="Projects"><?= (int)($b['project_count'] ?? 0) ?></td>
                                <td data-label="Status">
                                    <?php
                                    $status = $b['status'] ?? 'active';
                                    $badgeClass = $status === 'active' ? 'bg-success' : ($status === 'inactive' ? 'bg-secondary' : 'bg-warning text-dark');
                                    ?>
                                    <span class="badge <?= $badgeClass ?>"><?= ucfirst($status) ?></span>
                                </td>
                                <td data-label="Created"><?= date('d M Y', strtotime($b['created_at'] ?? 'now')) ?></td>
                                <td data-label="Actions">
                                    <span class="btn btn-sm btn-outline-primary disabled" title="Builder detail is not available yet">View</span>
                                    <span class="btn btn-sm btn-outline-secondary disabled" title="Builder editing is not available yet">Edit</span>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr><td colspan="10" class="text-center text-muted py-4">No builders found</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>