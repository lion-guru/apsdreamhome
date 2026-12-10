<?php
/** Admin Document Vault - List */

$page_title = $page_title ?? 'Document Vault';
$documents = $documents ?? [];
$categories = $categories ?? [];
$employees = $employees ?? [];
$filters = $filters ?? [];
$stats = $stats ?? [];
?>

<style nonce="<?= $GLOBALS['csp_nonce'] ?? '' ?>">
.doc-row { transition: background 0.15s; }
.doc-row:hover { background: #fefcf6; }
.status-badge { font-size: 0.7rem; padding: 0.2rem 0.5rem; border-radius: 999px; }
</style>

<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h4 class="mb-1 fw-bold"><i class="fas fa-folder-open me-2 text-primary"></i>Document Vault</h4>
            <p class="text-muted mb-0 small">Manage employee documents, verification, and requests</p>
        </div>
        <div class="d-flex gap-2">
            <a href="<?= BASE_URL ?>/admin/document-vault/documents" class="btn btn-primary">
                <i class="fas fa-upload me-1"></i> Upload Document
            </a>
            <a href="<?= BASE_URL ?>/admin/document-vault/categories" class="btn btn-outline-secondary">
                <i class="fas fa-tags me-1"></i> Categories
            </a>
            <a href="<?= BASE_URL ?>/admin/document-vault/requests" class="btn btn-outline-info">
                <i class="fas fa-clipboard-list me-1"></i> Requests
            </a>
        </div>
    </div>

    <!-- Stats Cards -->
    <div class="row g-3 mb-4">
        <div class="col-md-3">
            <div class="card stat-card border-0 shadow-sm bg-primary text-white">
                <div class="card-body text-center">
                    <div class="fw-bold fs-3"><?= $stats['docs_by_status']['verified'] ?? 0 ?></div>
                    <div class="text-white-50 small">Verified</div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card stat-card border-0 shadow-sm bg-warning text-white">
                <div class="card-body text-center">
                    <div class="fw-bold fs-3"><?= $stats['docs_by_status']['pending'] ?? 0 ?></div>
                    <div class="text-white-50 small">Pending Verification</div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card stat-card border-0 shadow-sm bg-danger text-white">
                <div class="card-body text-center">
                    <div class="fw-bold fs-3"><?= $stats['expiring_30_days'] ?? 0 ?></div>
                    <div class="text-white-50 small">Expiring (30 days)</div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card stat-card border-0 shadow-sm bg-info text-white">
                <div class="card-body text-center">
                    <div class="fw-bold fs-3"><?= $stats['pending_requests'] ?? 0 ?></div>
                    <div class="text-white-50 small">Pending Requests</div>
                </div>
            </div>
        </div>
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
                    <select aria-label="Verification status" name="verification_status" class="form-select form-select-sm">
                        <option value="">All Status</option>
                        <option value="not_verified" <?= ($filters['verification_status'] ?? '') === 'not_verified' ? 'selected' : '' ?>>Not Verified</option>
                        <option value="pending" <?= ($filters['verification_status'] ?? '') === 'pending' ? 'selected' : '' ?>>Pending</option>
                        <option value="verified" <?= ($filters['verification_status'] ?? '') === 'verified' ? 'selected' : '' ?>>Verified</option>
                        <option value="rejected" <?= ($filters['verification_status'] ?? '') === 'rejected' ? 'selected' : '' ?>>Rejected</option>
                        <option value="expired" <?= ($filters['verification_status'] ?? '') === 'expired' ? 'selected' : '' ?>>Expired</option>
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label small fw-semibold">Expiring Within</label>
                    <select aria-label="Expiring within" name="expiring_within" class="form-select form-select-sm">
                        <option value="">None</option>
                        <option value="7" <?= ($filters['expiring_within'] ?? '') == '7' ? 'selected' : '' ?>>7 Days</option>
                        <option value="30" <?= ($filters['expiring_within'] ?? '') == '30' ? 'selected' : '' ?>>30 Days</option>
                        <option value="60" <?= ($filters['expiring_within'] ?? '') == '60' ? 'selected' : '' ?>>60 Days</option>
                        <option value="90" <?= ($filters['expiring_within'] ?? '') == '90' ? 'selected' : '' ?>>90 Days</option>
                    </select>
                </div>
                <div class="col-md-2 d-flex align-items-end">
                    <button type="submit" class="btn btn-primary btn-sm w-100"><i class="fas fa-search me-1"></i> Filter</button>
                </div>
                <div class="col-md-2 d-flex align-items-end">
                    <a href="<?= BASE_URL ?>/admin/document-vault" class="btn btn-outline-secondary btn-sm w-100">Clear</a>
                </div>
            </form>
        </div>
    </div>

    <!-- Documents Table -->
    <div class="card shadow-sm border-0">
        <div class="card-body p-0">
            <?php if (empty($documents)): ?>
            <div class="text-center py-5">
                <i class="fas fa-folder-open fa-3x text-muted mb-3"></i>
                <h5 class="text-muted">No Documents</h5>
                <p class="text-muted small mb-3">Upload your first document</p>
                <a href="<?= BASE_URL ?>/admin/document-vault/documents" class="btn btn-primary"><i class="fas fa-upload me-1"></i> Upload Document</a>
            </div>
            <?php else: ?>
            <div class="table-responsive">
                <table class="table table-hover mb-0 aps-mcards">
                    <thead class="table-light">
                        <tr>
                            <th scope="col" style="width: 120px">Doc #</th>
                            <th scope="col">Employee</th>
                            <th scope="col" style="width: 150px">Category</th>
                            <th scope="col">Name</th>
                            <th scope="col" style="width: 120px">Issue Date</th>
                            <th scope="col" style="width: 120px">Expiry</th>
                            <th scope="col" style="width: 120px">Status</th>
                            <th scope="col" style="width: 150px">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($documents as $doc): 
                            $statusClass = [
                                'not_verified' => 'secondary',
                                'pending' => 'warning',
                                'verified' => 'success',
                                'rejected' => 'danger',
                                'expired' => 'danger',
                            ][$doc['verification_status']] ?? 'secondary';
                            
                            $isExpiring = $doc['expiry_date'] && $doc['expiry_date'] < date('Y-m-d');
                            $isExpiringSoon = $doc['expiry_date'] && $doc['expiry_date'] <= date('Y-m-d', strtotime('+30 days')) && !$isExpiring;
                        ?>
                        <tr class="doc-row">
                            <td><code class="small"><?= htmlspecialchars($doc['document_number']) ?></code></td>
                            <td data-label="Employee">
                                <div class="fw-semibold"><?= htmlspecialchars($doc['employee_name']) ?></div>
                                <div class="small text-muted"><?= htmlspecialchars($doc['employee_email'] ?? '') ?></div>
                            </td>
                            <td data-label="Category">
                                <span class="badge bg-light text-dark" style="background: #f1f5f9; color: #475569;">
                                    <?= htmlspecialchars($doc['category_name'] ?? '—') ?>
                                </span>
                            </td>
                            <td data-label="Name">
                                <div class="fw-semibold"><?= htmlspecialchars($doc['document_name']) ?></div>
                                <div class="small text-muted"><?= htmlspecialchars($doc['file_name'] ?? '') ?></div>
                            </td>
                            <td data-label="Issue Date"><?= $doc['issue_date'] ? date('d M Y', strtotime($doc['issue_date'])) : '—' ?></td>
                            <td data-label="Expiry">
                                <?= $doc['expiry_date'] ? date('d M Y', strtotime($doc['expiry_date'])) : '—' ?>
                                <?php if ($isExpiring): ?><span class="badge bg-danger ms-1">Expired</span><?php endif; ?>
                                <?php if ($isExpiringSoon): ?><span class="badge bg-warning ms-1">Expiring Soon</span><?php endif; ?>
                            </td>
                            <td data-label="Status">
                                <span class="badge bg-<?= $statusClass ?> status-badge">
                                    <?= ucfirst(str_replace('_', ' ', $doc['verification_status'])) ?>
                                </span>
                            </td>
                            <td data-label="Actions">
                                <div class="btn-group btn-group-sm">
                                    <a href="<?= BASE_URL ?>/admin/document-vault/<?= $doc['id'] ?>" class="btn btn-outline-primary" title="View"><i class="fas fa-eye"></i></a>
                                    <?php if ($doc['verification_status'] !== 'verified'): ?>
                                        <a href="<?= BASE_URL ?>/admin/document-vault/<?= $doc['id'] ?>/verify" class="btn btn-outline-success" title="Verify"><i class="fas fa-check"></i></a>
                                    <?php endif; ?>
                                    <a href="<?= BASE_URL ?>/admin/document-vault/<?= $doc['id'] ?>/download" class="btn btn-outline-info" title="Download"><i class="fas fa-download"></i></a>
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