<?php $pageTitle = 'Create Workflow'; ?>
<div class="container-fluid">
    <div class="page-header mb-4">
        <div class="row align-items-center">
            <div class="col">
                <h3 class="page-title"><i class="fas fa-plus-circle me-2"></i>Create Workflow</h3>
                <ul class="breadcrumb">
                    <li class="breadcrumb-item"><a href="<?= BASE_URL ?>/admin/dashboard">Dashboard</a></li>
                    <li class="breadcrumb-item"><a href="<?= BASE_URL ?>/admin/workflows">Workflows</a></li>
                    <li class="breadcrumb-item active">Create</li>
                </ul>
            </div>
        </div>
    </div>
    <div class="card shadow-sm border-0">
        <div class="card-body p-4">
            <form method="POST" action="<?= BASE_URL ?>/admin/workflows/create">
                                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token'] ?? '', ENT_QUOTES, 'UTF-8'); ?>">
                <div class="row g-3">
                    <div class="col-md-4"><label class="form-label">Workflow Code <span class="text-danger">*</span></label><input aria-label="Code" type="text" name="code" class="form-control" required placeholder="e.g. lead_approval"></div>
                    <div class="col-md-8"><label class="form-label">Workflow Name <span class="text-danger">*</span></label><input aria-label="Name" type="text" name="name" class="form-control" required></div>
                    <div class="col-md-6"><label class="form-label">Entity Type <span class="text-danger">*</span></label><select aria-label="Entity type" name="entity_type" class="form-select" required><option value="lead">Lead</option><option value="booking">Booking</option><option value="commission">Commission</option><option value="payment">Payment</option><option value="customer">Customer</option></select></div>
                    <div class="col-12"><label class="form-label">Description</label><textarea aria-label="Description" name="description" class="form-control" rows="3"></textarea></div>
                    <p class="text-muted small mb-0 col-12">Approvers are configured per step on the next screen after creation.</p>
                    <div class="col-12"><button type="submit" class="btn btn-primary"><i class="fas fa-save me-1"></i>Create Workflow</button> <a href="<?= BASE_URL ?>/admin/workflows" class="btn btn-secondary">Cancel</a></div>
                </div>
            </form>
        </div>
    </div>
</div>
