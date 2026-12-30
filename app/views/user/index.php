<?php
/**
 * User Index View - User List
 */
$users = $users ?? [];
$total_count = $total_count ?? 0;
$page_title = $page_title ?? 'Users - APS Dream Home';
$base = defined('BASE_URL') ? BASE_URL : '/' . trim(dirname($_SERVER['SCRIPT_NAME'] ?? ''), '/');
?>

    <div class="container-fluid py-4">
        <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
            <div>
                <h2 class="mb-1">All Users</h2>
                <p class="text-muted mb-0">Total: <?php echo number_format($total_count); ?> users</p>
            </div>
            <div>
                <a href="<?php echo e($base); ?>/users/create" class="btn btn-primary me-2">
                    <i class="fas fa-plus me-2"></i>Add User
                </a>
                <a href="<?php echo e($base); ?>/user/dashboard" class="btn btn-outline-secondary">Dashboard</a>
            </div>
        </div>

        <!-- Filters -->
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-body aps-cp-card-body">
                <div class="row g-3">
                    <div class="col-md-4">
                        <input aria-label="Search users" type="text" class="form-control" placeholder="Search users...">
                    </div>
                    <div class="col-md-3">
                        <select class="form-select">
                            <option value="">All Roles</option>
                            <option value="admin">Admin</option>
                            <option value="user">User</option>
                            <option value="agent">Agent</option>
                            <option value="associate">Associate</option>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <select class="form-select">
                            <option value="">All Status</option>
                            <option value="active">Active</option>
                            <option value="inactive">Inactive</option>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <button class="btn btn-primary w-100">Filter</button>
                    </div>
                </div>
            </div>
        </div>

        <!-- Users Table -->
        <div class="card border-0 shadow-sm">
            <div class="card-body aps-cp-card-body">
                <?php if (!empty($users)): ?>
                    <div class="table-responsive">
                        <div class="table-responsive"><table class="table table-hover table-responsive">
                            <thead>
                                <tr>
                                    <th scope="col">ID</th>
                                    <th scope="col">Name</th>
                                    <th scope="col">Email</th>
                                    <th scope="col">Phone</th>
                                    <th scope="col">Role</th>
                                    <th scope="col">Status</th>
                                    <th scope="col">Created</th>
                                    <th scope="col">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($users as $user): ?>
                                    <tr>
                                        <td><?php echo e($user['id'] ?? '-'); ?></td>
                                        <td><?php echo htmlspecialchars($user['name'] ?? '-'); ?></td>
                                        <td><?php echo htmlspecialchars($user['email'] ?? '-'); ?></td>
                                        <td><?php echo htmlspecialchars($user['phone'] ?? '-'); ?></td>
                                        <td>
                                            <span class="badge bg-<?php echo ($user['role'] ?? '') === 'admin' ? 'danger' : (($user['role'] ?? '') === 'agent' ? 'info' : 'secondary'); ?>">
                                                <?php echo ucfirst($user['role'] ?? 'user'); ?>
                                            </span>
                                        </td>
                                        <td>
                                            <span class="badge bg-<?php echo ($user['status'] ?? '') === 'active' ? 'success' : 'warning'; ?>">
                                                <?php echo ucfirst($user['status'] ?? 'active'); ?>
                                            </span>
                                        </td>
                                        <td><?php echo isset($user['created_at']) ? date('M d, Y', strtotime($user['created_at'])) : '-'; ?></td>
                                        <td>
                                            <a href="<?php echo e($base); ?>/users/show/<?php echo (int)$user['id']; ?>" class="btn btn-sm btn-outline-primary me-1">View</a>
                                            <a href="<?php echo e($base); ?>/users/edit/<?php echo (int)$user['id']; ?>" class="btn btn-sm btn-outline-secondary me-1">Edit</a>
                                            <button class="btn btn-sm btn-outline-danger" onclick="confirmDelete(<?php echo (int)$user['id']; ?>)">Delete</button>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table></div>
                    </div>
                <?php else: ?>
                    <div class="text-center py-5">
                        <i class="fas fa-users fa-3x text-muted mb-3"></i>
                        <p class="text-muted">No users found</p>
                        <a href="<?php echo e($base); ?>/users/create" class="btn btn-primary">Create First User</a>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <script src="<?= BASE_URL ?>/assets/js/bootstrap.bundle.min.js"></script>
    <script>
        function confirmDelete(id) {
            if (confirm('Are you sure you want to delete this user?')) {
                alert('Delete user ' + id + ' - This would be implemented with an API call');
            }
        }
    </script>

