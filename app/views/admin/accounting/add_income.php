<?php $mlSupport = $mlSupport ?? new class { public function translate($s) { return $s; } }; ?>
<?php $flashSuccess = $this->getFlash('success'); $flashError = $this->getFlash('error'); ?>
<?php if (!empty($flashSuccess)): ?><div class="alert alert-success alert-dismissible fade show"><?= h($flashSuccess) ?><button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button></div><?php endif; ?>
<?php if (!empty($flashError)): ?><div class="alert alert-danger alert-dismissible fade show"><?= h($flashError) ?><button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button></div><?php endif; ?>
<div class="container-fluid">
    <div class="page-header mb-4">
        <div class="row align-items-center">
            <div class="col">
                <h3 class="page-title"><?= h($mlSupport->translate('Add New Income')) ?></h3>
                <ul class="breadcrumb">
                    <li class="breadcrumb-item"><a href="<?= BASE_URL ?>/admin/dashboard"><?= h($mlSupport->translate('Dashboard')) ?></a></li>
                    <li class="breadcrumb-item"><a href="<?= BASE_URL ?>/admin/accounting"><?= h($mlSupport->translate('Accounting')) ?></a></li>
                    <li class="breadcrumb-item active"><?= h($mlSupport->translate('Add Income')) ?></li>
                </ul>
            </div>
        </div>
    </div>

    <div class="row justify-content-center">
        <div class="col-md-8">
            <div class="card shadow-sm border-0">
                <div class="card-body aps-cp-card-body">
                    <form action="<?= BASE_URL ?>/admin/accounting/store-income" method="POST" class="needs-validation" novalidate>
                        <input type="hidden" name="csrf_token" value="<?= $csrf_token ?>">

                        <div class="row mb-3">
                            <div class="col-md-6">
                                <label class="form-label"><?= h($mlSupport->translate('Date')) ?> <span class="text-danger">*</span></label>
                                <input aria-label="Income date" type="date" name="income_date" class="form-control" value="<?= date('Y-m-d') ?>" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label"><?= h($mlSupport->translate('Amount')) ?> <span class="text-danger">*</span></label>
                                <div class="input-group">
                                    <span class="input-group-text"><?= h($currency_symbol ?? '₹') ?></span>
                                    <input aria-label="Amount" type="number" step="0.01" name="amount" class="form-control" required min="0">
                                </div>
                            </div>
                        </div>

                        <div class="row mb-3">
                            <div class="col-md-6">
                                <label class="form-label"><?= h($mlSupport->translate('Category')) ?> <span class="text-danger">*</span></label>
                                <select aria-label="Category" name="category" class="form-select" required>
                                    <option value=""><?= h($mlSupport->translate('Select Category')) ?></option>
                                    <option value="Sales"><?= h($mlSupport->translate('Sales')) ?></option>
                                    <option value="Services"><?= h($mlSupport->translate('Services')) ?></option>
                                    <option value="Rental"><?= h($mlSupport->translate('Rental')) ?></option>
                                    <option value="Other"><?= h($mlSupport->translate('Other')) ?></option>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label"><?= h($mlSupport->translate('Payment Method')) ?></label>
                                <select aria-label="Payment method" name="payment_method" class="form-select">
                                    <option value="cash"><?= h($mlSupport->translate('Cash')) ?></option>
                                    <option value="bank_transfer"><?= h($mlSupport->translate('Bank Transfer')) ?></option>
                                    <option value="cheque"><?= h($mlSupport->translate('Cheque')) ?></option>
                                    <option value="online"><?= h($mlSupport->translate('Online')) ?></option>
                                </select>
                            </div>
                        </div>

                        <div class="row mb-3">
                            <div class="col-md-6">
                                <label class="form-label"><?= h($mlSupport->translate('Customer')) ?></label>
                                <select aria-label="Customer id" name="customer_id" class="form-select">
                                    <option value=""><?= h($mlSupport->translate('Select Customer (Optional)')) ?></option>
                                    <?php if (!empty($users)): ?>
                                        <?php foreach ($users as $customer): ?>
                                            <option value="<?= h($customer['id']) ?>"><?= h($customer['name']) ?></option>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label"><?= h($mlSupport->translate('Project')) ?></label>
                                <select aria-label="Project id" name="project_id" class="form-select">
                                    <option value=""><?= h($mlSupport->translate('Select Project (Optional)')) ?></option>
                                    <?php if (!empty($projects)): ?>
                                        <?php foreach ($projects as $project): ?>
                                            <option value="<?= h($project['id']) ?>"><?= h($project['pname']) ?></option>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </select>
                            </div>
                        </div>

                        <div class="mb-4">
                            <label class="form-label"><?= h($mlSupport->translate('Description')) ?> <span class="text-danger">*</span></label>
                            <textarea aria-label="Description" name="description" class="form-control" rows="3" required></textarea>
                        </div>

                        <div class="text-end">
                            <a href="<?= BASE_URL ?>/admin/accounting" class="btn btn-secondary me-2"><?= h($mlSupport->translate('Cancel')) ?></a>
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-save me-2"></i><?= h($mlSupport->translate('Save Income')) ?>
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>