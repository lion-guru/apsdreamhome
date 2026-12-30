<?php $isEdit = !empty($member); ?>

<div class="card aps-cp-card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h5 class="mb-0"><i class="fas <?php echo $isEdit ? 'fa-edit' : 'fa-plus-circle'; ?> me-2"></i><?php echo $isEdit ? 'Edit Team Member' : 'Add Team Member'; ?></h5>
        <a href="<?php echo BASE_URL; ?>/admin/team" class="btn btn-sm btn-outline-secondary"><i class="fas fa-arrow-left me-1"></i>Back</a>
    </div>
    <div class="card-body aps-cp-card-body">
        <form method="POST" action="<?php echo BASE_URL; ?>/admin/team/<?php echo $isEdit ? 'update/' . $member['id'] : 'store'; ?>" enctype="multipart/form-data" class="needs-validation">
            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token'] ?? '', ENT_QUOTES, 'UTF-8'); ?>">
            <div class="row g-4">
                <div class="col-md-6">
                    <label class="form-label">Full Name <span class="text-danger">*</span></label>
                    <input aria-label="Name" type="text" name="name" class="form-control" value="<?php echo htmlspecialchars($member['name'] ?? ''); ?>" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label">Position / Title <span class="text-danger">*</span></label>
                    <input aria-label="Position" type="text" name="position" class="form-control" value="<?php echo htmlspecialchars($member['position'] ?? ''); ?>" required>
                </div>
                <div class="col-12">
                    <label class="form-label">Bio / Description</label>
                    <textarea aria-label="Bio" name="bio" class="form-control" rows="3"><?php echo htmlspecialchars($member['bio'] ?? ''); ?></textarea>
                </div>
                <div class="col-md-4">
                    <label class="form-label">Category <span class="text-danger">*</span></label>
                    <select aria-label="Category" name="category" class="form-select" required>
                        <option value="">Select...</option>
                        <option value="leadership" <?php echo (($member['category'] ?? '') === 'leadership') ? 'selected' : ''; ?>>Leadership</option>
                        <option value="department" <?php echo (($member['category'] ?? '') === 'department') ? 'selected' : ''; ?>>Department Head</option>
                        <option value="associate" <?php echo (($member['category'] ?? '') === 'associate') ? 'selected' : ''; ?>>President Associate</option>
                        <option value="women_wing" <?php echo (($member['category'] ?? '') === 'women_wing') ? 'selected' : ''; ?>>Women Wing / Nari Shakti</option>
                        <option value="tech_advisory" <?php echo (($member['category'] ?? '') === 'tech_advisory') ? 'selected' : ''; ?>>Tech / Advisory</option>
                        <option value="college_ambassador" <?php echo (($member['category'] ?? '') === 'college_ambassador') ? 'selected' : ''; ?>>College Ambassador</option>
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label">Group</label>
                    <select aria-label="Group name" name="group_name" class="form-select">
                        <option value="">None</option>
                        <option value="APS Warriors" <?php echo (($member['group_name'] ?? '') === 'APS Warriors') ? 'selected' : ''; ?>>APS Warriors</option>
                        <option value="Dream Builders" <?php echo (($member['group_name'] ?? '') === 'Dream Builders') ? 'selected' : ''; ?>>Dream Builders</option>
                        <option value="Nari Shakti" <?php echo (($member['group_name'] ?? '') === 'Nari Shakti') ? 'selected' : ''; ?>>Nari Shakti</option>
                        <option value="Tech Pioneers" <?php echo (($member['group_name'] ?? '') === 'Tech Pioneers') ? 'selected' : ''; ?>>Tech Pioneers</option>
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label">Experience</label>
                    <input aria-label="Experience" type="text" name="experience" class="form-control" value="<?php echo htmlspecialchars($member['experience'] ?? ''); ?>" placeholder="e.g. 10+ years">
                </div>
                <div class="col-md-6">
                    <label class="form-label">Email</label>
                    <input aria-label="Email" type="email" name="email" class="form-control" value="<?php echo htmlspecialchars($member['email'] ?? ''); ?>">
                </div>
                <div class="col-md-6">
                    <label class="form-label">Phone</label>
                    <input aria-label="Phone" type="tel" inputmode="tel" autocomplete="tel" name="phone" class="form-control" value="<?php echo htmlspecialchars($member['phone'] ?? ''); ?>">
                </div>
                <div class="col-md-4">
                    <label class="form-label">Expertise / Skills</label>
                    <input aria-label="Expertise" type="text" name="expertise" class="form-control" value="<?php echo htmlspecialchars($member['expertise'] ?? ''); ?>" placeholder="e.g. Sales, Legal, Marketing">
                </div>
                <div class="col-md-4">
                    <label class="form-label">Sort Order</label>
                    <input aria-label="Sort order" type="number" name="sort_order" class="form-control" value="<?php echo (int)($member['sort_order'] ?? 0); ?>" min="0">
                </div>
                <div class="col-md-4">
                    <label class="form-label">Status</label>
                    <select aria-label="Status" name="status" class="form-select">
                        <option value="active" <?php echo (($member['status'] ?? 'active') === 'active') ? 'selected' : ''; ?>>Active</option>
                        <option value="inactive" <?php echo (($member['status'] ?? '') === 'inactive') ? 'selected' : ''; ?>>Inactive</option>
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label">LinkedIn URL</label>
                    <input aria-label="Linkedin" type="url" name="linkedin" class="form-control" value="<?php echo htmlspecialchars($member['linkedin'] ?? ''); ?>" placeholder="https://linkedin.com/in/...">
                </div>
                <div class="col-md-4">
                    <label class="form-label">Facebook URL</label>
                    <input aria-label="Facebook url" type="url" name="facebook_url" class="form-control" value="<?php echo htmlspecialchars($member['facebook_url'] ?? ''); ?>" placeholder="https://facebook.com/...">
                </div>
                <div class="col-md-4">
                    <label class="form-label">Instagram URL</label>
                    <input aria-label="Instagram url" type="url" name="instagram_url" class="form-control" value="<?php echo htmlspecialchars($member['instagram_url'] ?? ''); ?>" placeholder="https://instagram.com/...">
                </div>
                <div class="col-12">
                    <label class="form-label">Photo</label>
                    <?php if ($isEdit && !empty($member['photo'])): ?>
                    <div class="mb-2">
                        <?php
                        $formPhoto = trim((string)($member['photo'] ?? ''));
                        $formPhotoRel = ltrim($formPhoto, '/');
                        if (str_starts_with($formPhotoRel, 'assets/images/')) {
                            $formPhotoRel = substr($formPhotoRel, strlen('assets/images/'));
                        } elseif (str_starts_with($formPhotoRel, 'assets/')) {
                            $formPhotoRel = substr($formPhotoRel, strlen('assets/'));
                        }
                        $formPhotoSrc = (preg_match('~^https?://~i', $formPhoto))
                            ? $formPhoto
                            : (is_file(__DIR__ . '/../../../../assets/images/' . $formPhotoRel) ? BASE_URL . '/assets/images/' . $formPhotoRel : '');
                        ?>
                        <?php if ($formPhotoSrc !== ''): ?>
                        <img src="<?= htmlspecialchars($formPhotoSrc, ENT_QUOTES, 'UTF-8') ?>" alt="<?= htmlspecialchars((string)($member['name'] ?? ''), ENT_QUOTES, 'UTF-8') ?>" class="rounded-circle" style="width:40px;height:40px;object-fit:cover;">
                        <?php endif; ?>
                    </div>
                    <?php endif; ?>
                    <input aria-label="Photo" type="file" name="photo" class="form-control" accept="image/jpeg,image/png,image/webp">
                    <small class="text-muted">Allowed: JPG, PNG, WEBP. Max 2MB.</small>
                </div>
            </div>
            <div class="mt-4">
                <button type="submit" class="btn btn-primary px-4">
                    <i class="fas fa-save me-1"></i><?php echo $isEdit ? 'Update' : 'Save'; ?> Member
                </button>
                <a href="<?php echo BASE_URL; ?>/admin/team" class="btn btn-outline-secondary ms-2">Cancel</a>
            </div>
        </form>
    </div>
</div>
