<?php
/**
 * User Profile View
 */
$user = $user ?? [];
$preferences = $preferences ?? [];
$page_title = $page_title ?? 'User Profile - APS Dream Home';
$base = defined('BASE_URL') ? BASE_URL : '/' . trim(dirname($_SERVER['SCRIPT_NAME'] ?? ''), '/');
?>
    <style>
        .profile-header {
            background: linear-gradient(135deg, #0d9488 0%, #0f766e 100%);
            color: white;
            padding: 40px 0;
        }
        .profile-img {
            width: 120px;
            height: 120px;
            border-radius: 50%;
            border: 4px solid white;
            object-fit: cover;
        }
    </style>
    <?php if (!empty($user)): ?>
        <!-- Profile Header -->
        <div class="profile-header">
            <div class="container text-center">
                <?php
                $userId = (int)($user['id'] ?? $_SESSION['user_id'] ?? 0);
                $photoUrl = !empty($user['profile_image']) ? BASE_URL . '/' . $user['profile_image'] : null;
                $userName = $user['name'] ?? 'User';
                $size = 'lg';
                include __DIR__ . '/../shared/profile_photo_upload.php';
                ?>
                <h2 class="mb-1 mt-3"><?php echo htmlspecialchars($user['name'] ?? ''); ?></h2>
                <p class="mb-0"><?php echo htmlspecialchars($user['email'] ?? ''); ?></p>
                <span class="badge bg-light text-dark mt-2"><?php echo ucfirst($user['role'] ?? 'user'); ?></span>
            </div>
        </div>

        <div class="container py-4">
            <div class="row">
                <div class="col-md-8">
                    <div class="card border-0 shadow-sm mb-4">
                        <div class="card-header bg-white d-flex justify-content-between align-items-center">
                            <h5 class="mb-0"><i class="fas fa-info-circle me-2"></i>Profile Information</h5>
                            <a href="<?php echo e($base); ?>/users/edit/<?php echo (int)$user['id']; ?>" class="btn btn-sm btn-outline-primary">Edit Profile</a>
                        </div>
                        <div class="card-body aps-cp-card-body">
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <p class="text-muted mb-1">Phone</p>
                                    <p class="mb-0"><?php echo htmlspecialchars($user['phone'] ?? 'Not set'); ?></p>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <p class="text-muted mb-1">Status</p>
                                    <span class="badge bg-<?php echo ($user['status'] ?? '') === 'active' ? 'success' : 'warning'; ?>">
                                        <?php echo ucfirst($user['status'] ?? 'active'); ?>
                                    </span>
                                </div>
                            </div>
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <p class="text-muted mb-1">Member Since</p>
                                    <p class="mb-0"><?php echo isset($user['created_at']) ? date('F Y', strtotime($user['created_at'])) : '-'; ?></p>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <p class="text-muted mb-1">Last Updated</p>
                                    <p class="mb-0"><?php echo isset($user['updated_at']) ? date('M d, Y', strtotime($user['updated_at'])) : '-'; ?></p>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Activity -->
                    <div class="card border-0 shadow-sm">
                        <div class="card-header bg-white">
                            <h5 class="mb-0"><i class="fas fa-chart-line me-2"></i>Recent Activity</h5>
                        </div>
                        <div class="card-body aps-cp-card-body">
                            <p class="text-muted">No recent activity to display</p>
                        </div>
                    </div>
                </div>

                <div class="col-md-4">
                    <!-- Sponsor / Referral Attribution -->
                    <div class="card border-0 shadow-sm mb-4">
                        <div class="card-header bg-white">
                            <h5 class="mb-0"><i class="fas fa-user-friends me-2 text-primary"></i>Sponsor / Referrer</h5>
                        </div>
                        <div class="card-body aps-cp-card-body">
                            <?php if (!empty($user['sponsor_name'])): ?>
                                <p class="mb-1 fw-semibold"><?php echo htmlspecialchars($user['sponsor_name']); ?></p>
                                <p class="small text-muted mb-2">Code: <code><?php echo htmlspecialchars($user['sponsor_code'] ?? ''); ?></code></p>
                            <?php else: ?>
                                <p class="small text-muted mb-2">No sponsor assigned yet (Company Default).</p>
                            <?php endif; ?>

                            <?php if (!empty($can_claim_sponsor)): ?>
                                <form action="<?php echo e($base); ?>/user/claim-sponsor" method="post" class="mt-2">
                                    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token'] ?? '', ENT_QUOTES, 'UTF-8'); ?>">
                                    <label class="form-label small fw-semibold" for="sponsor_code">Update Sponsor Code (One-Time)</label>
                                    <div class="input-group input-group-sm">
                                        <input type="text" id="sponsor_code" name="sponsor_code" class="form-control text-uppercase" placeholder="e.g. APS1234" required>
                                        <button type="submit" class="btn btn-primary">Save</button>
                                    </div>
                                </form>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- Quick Actions -->
                    <div class="card border-0 shadow-sm mb-4">
                        <div class="card-header bg-white">
                            <h5 class="mb-0"><i class="fas fa-bolt me-2"></i>Quick Actions</h5>
                        </div>
                        <div class="card-body aps-cp-card-body">
                            <div class="d-grid gap-2">
                                <a href="<?php echo e($base); ?>/users/change-password/<?php echo (int)$user['id']; ?>" class="btn btn-outline-warning">
                                    <i class="fas fa-key me-2"></i>Change Password
                                </a>
                                <a href="<?php echo e($base); ?>/customer/settings" class="btn btn-outline-info">
                                    <i class="fas fa-cog me-2"></i>Settings
                                </a>
                            </div>
                        </div>
                    </div>

                    <!-- Preferences -->
                    <?php if (!empty($preferences)): ?>
                        <div class="card border-0 shadow-sm">
                            <div class="card-header bg-white">
                                <h5 class="mb-0"><i class="fas fa-sliders-h me-2"></i>Preferences</h5>
                            </div>
                            <div class="card-body aps-cp-card-body">
                                <div class="list-group list-group-flush">
                                    <?php foreach ($preferences as $key => $value): ?>
                                        <div class="list-group-item px-0 d-flex justify-content-between">
                                            <small><?php echo ucfirst(str_replace('_', ' ', $key)); ?></small>
                                            <small class="text-muted"><?php echo htmlspecialchars($value ?? ''); ?></small>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    <?php else: ?>
        <div class="container py-5">
            <div class="alert alert-danger">User not found</div>
            <a href="<?php echo e($base); ?>/users" class="btn btn-outline-secondary">Back to Users</a>
        </div>
    <?php endif; ?>

    <script src="<?= BASE_URL ?>/assets/js/bootstrap.bundle.min.js"></script>
