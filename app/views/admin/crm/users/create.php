<?php $roles = $roles ?? ['manager', 'agent', 'staff', 'viewer']; ?>
<div class="d-flex justify-content-between align-items-center mb-3">
    <h4 class="mb-0">Add CRM User</h4>
    <a href="<?= BASE_URL ?>/admin/crm/users" class="btn btn-outline-secondary btn-sm"><i class="fas fa-arrow-left"></i> Back</a>
</div>
<div class="card aps-cp-card">
    <div class="card-body aps-cp-card-body">
        <form method="post" action="<?= esc_url($_SERVER['REQUEST_URI'] ?? '') ?>">
                            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token'] ?? '', ENT_QUOTES, 'UTF-8'); ?>">
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label">Full Name <span class="text-danger">*</span></label>
                    <input aria-label="Name" type="text" name="name" class="form-control" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label">Email <span class="text-danger">*</span></label>
                    <input aria-label="Email" type="email" name="email" class="form-control" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label">Phone</label>
                    <input aria-label="Phone" type="tel" inputmode="tel" autocomplete="tel" name="phone" class="form-control">
                </div>
                <div class="col-md-6">
                    <label class="form-label">Password <span class="text-danger">*</span></label>
                    <input aria-label="Password" type="password" name="password" class="form-control" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label">Role</label>
                    <select aria-label="Role" name="role" class="form-select">
                        <?php foreach ($roles as $r): ?>
                            <option value="<?= $r ?>"><?= ucfirst($r) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-6">
                    <label class="form-label">Status</label>
                    <select aria-label="Status" name="status" class="form-select">
                        <option value="active">Active</option>
                        <option value="inactive">Inactive</option>
                        <option value="suspended">Suspended</option>
                    </select>
                </div>
            </div>
            <div class="mt-4">
                <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Create User</button>
                <a href="<?= BASE_URL ?>/admin/crm/users" class="btn btn-secondary">Cancel</a>
            </div>
        </form>
    </div>
</div>
