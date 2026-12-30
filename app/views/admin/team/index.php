
<div class="d-flex justify-content-between align-items-center mb-4">
    <h4 class="mb-0"><i class="fas fa-users me-2"></i>Team Members</h4>
    <a href="<?php echo BASE_URL; ?>/admin/team/create" class="btn btn-primary">
        <i class="fas fa-plus me-1"></i>Add Member
    </a>
</div>

<div class="card aps-cp-card">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover mb-0 aps-mcards">
                <thead class="table-light">
                    <tr>
                        <th scope="col">#</th>
                        <th scope="col" style="width:48px">#</th>
                        <th scope="col">Photo</th>
                        <th scope="col">Name</th>
                        <th scope="col">Position</th>
                        <th scope="col">Category</th>
                        <th scope="col">Group</th>
                        <th scope="col">Expertise</th>
                        <th scope="col">Order</th>
                        <th scope="col">Status</th>
                        <th scope="col" class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($members)): ?>
                    <tr>
                        <td colspan="10" class="text-center py-5">
                            <i class="fas fa-users fa-3x text-muted mb-3"></i>
                            <h5 class="text-muted">No team members found</h5>
                            <p class="text-muted mb-3">Add your leadership team, advisors, and key staff to showcase them on the website and build trust with customers.</p>
                            <a href="<?= BASE_URL ?>/admin/team/create" class="btn btn-primary">
                                <i class="fas fa-plus me-1"></i> Add Team Member
                            </a>
                        </td>
                    </tr>
                    <?php else: ?>
                    <?php foreach ($members as $i => $m): ?>
                    <tr>
                        <td data-label="#" class="text-muted small"><?php echo $i + 1; ?></td>
                        <td data-label="Photo">
                            <?php
                            $memberPhoto = trim((string)($m['photo'] ?? ''));
                            $memberPhotoSrc = '';
                            if ($memberPhoto !== '') {
                                if (preg_match('~^https?://~i', $memberPhoto)) {
                                    $memberPhotoSrc = $memberPhoto;
                                } else {
                                    $photoRel = ltrim($memberPhoto, '/');
                                    if (str_starts_with($photoRel, 'assets/images/')) {
                                        $photoRel = substr($photoRel, strlen('assets/images/'));
                                    } elseif (str_starts_with($photoRel, 'assets/')) {
                                        $photoRel = substr($photoRel, strlen('assets/'));
                                    }
                                    if (is_file(__DIR__ . '/../../../../assets/images/' . $photoRel)) {
                                        $memberPhotoSrc = BASE_URL . '/assets/images/' . $photoRel;
                                    }
                                }
                            }
                            ?>
                            <?php if ($memberPhotoSrc !== ''): ?>
                            <img src="<?= htmlspecialchars($memberPhotoSrc, ENT_QUOTES, 'UTF-8') ?>" alt="<?= htmlspecialchars((string)($m['name'] ?? ''), ENT_QUOTES, 'UTF-8') ?>" class="rounded-circle" style="width:40px;height:40px;object-fit:cover;">
                            <?php else: ?>
                            <div class="rounded-circle bg-secondary bg-opacity-10 d-inline-flex align-items-center justify-content-center" style="width:40px;height:40px;flex:0 0 40px;"><i class="fas fa-user text-muted" aria-hidden="true"></i></div>
                            <?php endif; ?>
                        </td>
                        <td class="fw-semibold" data-label="Name"><?php echo htmlspecialchars($m['name'] ?? ''); ?></td>
                        <td data-label="Position"><?php echo htmlspecialchars($m['position'] ?? ''); ?></td>
                        <td data-label="Category"><span class="badge bg-info"><?php echo htmlspecialchars(ucwords(str_replace('_', ' ', $m['category'] ?? 'team'))); ?></span></td>
                        <td data-label="Group"><?php echo htmlspecialchars($m['group_name'] ?? '-'); ?></td>
                        <td data-label="Expertise"><?php echo htmlspecialchars($m['expertise'] ?? '-'); ?></td>
                        <td data-label="Order"><?php echo (int)($m['sort_order'] ?? 0); ?></td>
                        <td data-label="Status">
                            <?php if (($m['status'] ?? 'active') === 'active'): ?>
                            <span class="badge bg-success">Active</span>
                            <?php else: ?>
                            <span class="badge bg-secondary">Inactive</span>
                            <?php endif; ?>
                        </td>
                        <td class="text-end" data-label="Actions">
                            <a href="<?php echo BASE_URL; ?>/admin/team/edit/<?php echo e($m['id']); ?>" class="btn btn-sm btn-outline-primary me-1"><i class="fas fa-edit"></i></a>
                            <form method="POST" action="<?php echo BASE_URL; ?>/admin/team/destroy/<?php echo e($m['id']); ?>" data-aps-confirm="Delete this team member?">
                                                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token'] ?? '', ENT_QUOTES, 'UTF-8'); ?>">
                                <button type="submit" class="btn btn-sm btn-outline-danger" aria-label="Delete"><i class="fas fa-trash"></i></button>
                            </form>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
