<?php
/** Admin Document Vault - Requests */

$page_title = $page_title ?? 'Document Requests';
$requests = $requests ?? [];
$categories = $categories ?? [];
$employees = $employees ?? [];
$filters = $filters ?? [];
?>

<style nonce="<?= $GLOBALS['csp_nonce'] ?? '' ?>">
.req-row { transition: background 0.15s; }
.req-row:hover { background: #fefcf6; }
.status-badge { font-size: 0.7rem; padding: 0.2rem 0.5rem; border-radius: 999px; }
</style>

<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h4 class="mb-1 fw-bold"><i class="fas fa-clipboard-list me-2 text-primary"></i>Document Requests</h4>
            <p class="text-muted mb-0 small">Manage document requests from employees</p>
        </div>
        <a href="<?= BASE_URL ?>/admin/document-vault/requests" class="btn btn-primary">
            <i class="fas fa-plus me-1"></i> Create Request
        </a>
    </div>

    <!-- Filters -->
    <div class="card shadow-sm border-0 mb-4">
        <div class="card-body">
            <form method="GET" class="row g-3">
                <div class="col-md-3">
                    <label class="form-label small fw-semibold">Employee</label>
                    <select aria-label="Employee id" name="employee_id" class="form-select form-select-sm">
                        <option value="">All Employees</option>
                        <?php foreach ($employees as $emp): ?>
                            <option value="<?= $emp['id'] ?>" <?= ($filters['employee_id'] ?? '') == $emp['id'] ? 'selected' : '' ?>><?= htmlspecialchars($emp['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label small fw-semibold">Category</label>
                    <select aria-label="Category id" name="category_id" class="form-select form-select-sm">
                        <option value="">All Categories</option>
                        <?php foreach ($categories as $cat): ?>
                            <option value="<?= $cat['id'] ?>" <?= ($filters['category_id'] ?? '') == $cat['id'] ? 'selected' : '' ?>><?= htmlspecialchars($cat['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label small fw-semibold">Status</label>
                    <select aria-label="Status" name="status" class="form-select form-select-sm">
                        <option value="">All Status</option>
                        <option value="pending" <?= ($filters['status'] ?? '') === 'pending' ? 'selected' : '' ?>>Pending</option>
                        <option value="submitted" <?= ($filters['status'] ?? '') === 'submitted' ? 'selected' : '' ?>>Submitted</option>
                        <option value="verified" <?= ($filters['status'] ?? '') === 'verified' ? 'selected' : '' ?>>Verified</option>
                        <option value="rejected" <?= ($filters['status'] ?? '') === 'rejected' ? 'selected' : '' ?>>Rejected</option>
                        <option value="overdue" <?= ($filters['status'] ?? '') === 'overdue' ? 'selected' : '' ?>>Overdue</option>
                        <option value="cancelled" <?= ($filters['status'] ?? '') === 'cancelled' ? 'selected' : '' ?>>Cancelled</option>
                    </select>
                </div>
                <div class="col-md-2 d-flex align-items-end">
                    <button type="submit" class="btn btn-primary btn-sm w-100"><i class="fas fa-search me-1"></i> Filter</button>
                </div>
                <div class="col-md-2 d-flex align-items-end">
                    <a href="<?= BASE_URL ?>/admin/document-vault/requests" class="btn btn-outline-secondary btn-sm w-100">Clear</a>
                </div>
            </form>
        </div>
    </div>

    <!-- Requests Table -->
    <div class="card shadow-sm border-0">
        <div class="card-body p-0">
            <?php if (empty($requests)): ?>
            <div class="text-center py-5">
                <i class="fas fa-clipboard-list fa-3x text-muted mb-3"></i>
                <h5 class="text-muted">No Document Requests</h5>
                <p class="text-muted small mb-3">Create a request to request documents from employees</p>
                <a href="<?= BASE_URL ?>/admin/document-vault/requests" class="btn btn-primary"><i class="fas fa-plus me-1"></i> Create Request</a>
            </div>
            <?php else: ?>
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead class="table-light">
                        <tr>
                            <th scope="col" style="width: 120px">Request #</th>
                            <th scope="col">Employee</th>
                            <th scope="col" style="width: 150px">Category</th>
                            <th scope="col" style="width: 120px">Due Date</th>
                            <th scope="col" style="width: 100px">Priority</th>
                            <th scope="col" style="width: 120px">Status</th>
                            <th scope="col" style="width: 150px">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($requests as $req): 
                            $statusClass = [
                                'pending' => 'warning',
                                'submitted' => 'info',
                                'verified' => 'success',
                                'rejected' => 'danger',
                                'overdue' => 'danger',
                                'cancelled' => 'secondary',
                            ][$req['status']] ?? 'secondary';
                            
                            $isOverdue = $req['due_date'] && $req['due_date'] < date('Y-m-d') && $req['status'] !== 'verified';
                        ?>
                        <tr class="req-row">
                            <td><code class="small"><?= htmlspecialchars($req['request_number']) ?></code></td>
                            <td>
                                <div class="fw-semibold"><?= htmlspecialchars($req['employee_name']) ?></div>
                                <div class="small text-muted"><?= htmlspecialchars($req['employee_email'] ?? '') ?></div>
                            </td>
                            <td>
                                <span class="badge bg-light text-dark" style="background: #f1f5f9; color: #475569;">
                                    <?= htmlspecialchars($req['category_name'] ?? '—') ?>
                                </span>
                            </td>
                            <td>
                                <?= $req['due_date'] ? date('d M Y', strtotime($req['due_date'])) : '—' ?>
                                <?php if ($isOverdue): ?><span class="badge bg-danger ms-1">Overdue</span><?php endif; ?>
                            </td>
                            <td>
                                <span class="badge bg-<?= 
                                    $req['priority'] === 'urgent' ? 'danger' : 
                                    ($req['priority'] === 'high' ? 'warning' : 
                                    ($req['priority'] === 'low' ? 'secondary' : 'primary')) ?>">
                                    <?= ucfirst($req['priority']) ?>
                                </span>
                            </td>
                            <td>
                                <span class="badge bg-<?= $statusClass ?> status-badge">
                                    <?= ucfirst($req['status']) ?>
                                </span>
                            </td>
                            <td>
                                <div class="btn-group btn-group-sm">
                                    <span class="btn btn-outline-primary disabled" title="Request detail is not available yet"><i class="fas fa-eye"></i></span>
                                    <?php if ($req['status'] === 'pending'): ?>
                                        <form method="post" action="<?= BASE_URL ?>/admin/document-vault/requests/<?= $req['id'] ?>/verify" class="d-inline" onsubmit="return confirm('Verify this request?')"><input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'] ?? '', ENT_QUOTES, 'UTF-8') ?>"><button type="submit" class="btn btn-outline-success" title="Verify"><i class="fas fa-check"></i></button></form>
                                    <?php endif; ?>
                                    <?php if ($req['status'] === 'pending'): ?>
                                        <span class="btn btn-outline-danger disabled" title="Request cancellation is not available yet"><i class="fas fa-times"></i></span>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>