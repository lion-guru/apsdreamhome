<?php
$page_title = $page_title ?? 'Add Employee';
?>
<div class="d-flex justify-content-between align-items-center mb-4">
    <h4 class="mb-0"><i class="fas fa-user-plus me-2"></i>Add Employee</h4>
    <a href="<?= BASE_URL ?>/admin/hr/users" class="btn btn-outline-secondary"><i class="fas fa-arrow-left me-2"></i>Back</a>
</div>

<div class="card border-0 shadow-sm">
    <div class="card-body aps-cp-card-body">
        <form method="POST" action="<?= BASE_URL ?>/admin/hr/users/store">
            <input type="hidden" name="csrf_token" value="<?php echo $csrf_token ?? $_SESSION['csrf_token'] ?? ''; ?>">
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label">Full Name <span class="text-danger">*</span></label>
                    <input aria-label="Name" type="text" name="name" class="form-control" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label">Email <span class="text-danger">*</span></label>
                    <input aria-label="Email" type="email" name="email" class="form-control" required>
                </div>
                <div class="col-md-4">
                    <label class="form-label">Phone</label>
                    <input aria-label="Phone" type="tel" inputmode="tel" autocomplete="tel" name="phone" class="form-control">
                </div>
                <div class="col-md-4">
                    <label class="form-label">Department</label>
                    <input aria-label="Department" type="text" name="department" class="form-control" value="General" placeholder="e.g. General, HR, IT, Operations, Sales, Marketing, Marketplace">
                </div>
                <div class="col-md-4">
                    <label class="form-label">Designation</label>
                    <input aria-label="Designation" type="text" name="designation" class="form-control">
                </div>
                <div class="col-md-4">
                    <label class="form-label">Salary (₹)</label>
                    <input aria-label="Salary" type="number" name="salary" class="form-control" step="0.01">
                </div>
                <div class="col-md-4">
                    <label class="form-label">Joining Date</label>
                    <input aria-label="Join date" type="date" name="join_date" class="form-control" value="<?= date('Y-m-d') ?>">
                </div>
                <div class="col-md-4">
                    <label class="form-label">Password</label>
                    <input aria-label="Password" type="text" name="password" class="form-control" value="employee@123">
                    <div class="form-text">Default: employee@123</div>
                </div>
                
                <hr class="my-4">
                <h5 class="mb-3">Incentives & MLM Integration</h5>
                
                <div class="col-md-4">
                    <label class="form-label">Incentive Model</label>
                    <select aria-label="Incentive model" name="incentive_model" class="form-select">
                        <option value="salary_only" selected>Salary Only</option>
                        <option value="commission_only">Commission Only (Freelance)</option>
                        <option value="salary_plus_commission">Salary + Commission</option>
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label">Commission Rate</label>
                    <input aria-label="Commission rate" type="number" name="commission_rate" class="form-control" step="0.01" value="0.00">
                </div>
                <div class="col-md-4">
                    <label class="form-label">Commission Type</label>
                    <select aria-label="Commission type" name="commission_type" class="form-select">
                        <option value="percentage" selected>Percentage (%)</option>
                        <option value="flat">Flat Rate (₹ per SqFt)</option>
                    </select>
                </div>
                
                <hr class="my-4">
            </div>
            <div class="mt-4">
                <button type="submit" class="btn btn-primary"><i class="fas fa-save me-2"></i>Create Employee</button>
                <a href="<?= BASE_URL ?>/admin/hr/users" class="btn btn-secondary ms-2">Cancel</a>
            </div>
        </form>
    </div>
</div>
