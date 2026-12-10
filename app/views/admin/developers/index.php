<?php
$rows = $rows ?? [];
$csrf = htmlspecialchars((string) ($_SESSION['csrf_token'] ?? ''), ENT_QUOTES, 'UTF-8');
$base = defined('BASE_URL') ? rtrim((string) BASE_URL, '/') : '';
$esc = static fn ($value): string => htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
$flashSuccess = $this->getFlash('success');
$flashError = $this->getFlash('error');
$kycBadge = ['pending' => 'warning', 'verified' => 'success', 'rejected' => 'danger'];
?>
<div class="container-fluid py-4">
    <div class="mb-4">
        <h4 class="mb-1"><i class="fas fa-building me-2 text-primary"></i>Developers</h4>
        <p class="text-muted mb-0">Builder register. Project counts match <code>projects.developer_name</code> by exact trimmed name — rows matching 0 projects usually mean the project spells the builder differently.</p>
    </div>

    <?php if ($flashSuccess): ?>
        <div class="alert alert-success alert-dismissible fade show"><?= $esc($flashSuccess) ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
    <?php endif; ?>
    <?php if ($flashError): ?>
        <div class="alert alert-danger alert-dismissible fade show"><?= $esc($flashError) ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
    <?php endif; ?>

    <div class="card border-0 shadow-sm mb-4"><div class="card-body">
        <h6 class="mb-3 fw-bold">Register a developer</h6>
        <form method="POST" action="<?= $esc($base) ?>/admin/developers/store">
            <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
            <div class="row g-2">
                <div class="col-md-3"><label class="form-label small mb-0">Name *</label><input aria-label="Name" type="text" name="name" class="form-control form-control-sm" maxlength="255" required></div>
                <div class="col-md-2"><label class="form-label small mb-0">Contact person</label><input aria-label="Contact person" type="text" name="contact_person" class="form-control form-control-sm" maxlength="255"></div>
                <div class="col-md-2"><label class="form-label small mb-0">Phone</label><input aria-label="Phone" type="tel" inputmode="tel" autocomplete="tel" name="phone" class="form-control form-control-sm" maxlength="50"></div>
                <div class="col-md-2"><label class="form-label small mb-0">Email</label><input aria-label="Email" type="email" name="email" class="form-control form-control-sm" maxlength="255"></div>
                <div class="col-md-1"><label class="form-label small mb-0">City</label><input aria-label="City" type="text" name="city" class="form-control form-control-sm" maxlength="100"></div>
                <div class="col-md-1"><label class="form-label small mb-0">KYC</label>
                    <select aria-label="KYC status" name="kyc_status" class="form-select form-select-sm">
                        <option value="pending">Pending</option><option value="verified">Verified</option><option value="rejected">Rejected</option>
                    </select>
                </div>
                <div class="col-md-1 d-flex align-items-end"><button type="submit" class="btn btn-primary btn-sm w-100">Register</button></div>
            </div>
        </form>
    </div></div>

    <div class="card border-0 shadow-sm"><div class="table-responsive">
        <table class="table table-hover align-middle mb-0 aps-mcards">
            <thead><tr><th scope="col">Developer</th><th scope="col">Contact</th><th scope="col" class="text-center">Projects</th><th scope="col">KYC</th><th scope="col">Status</th><th scope="col" style="min-width:280px">Desk update</th></tr></thead>
            <tbody>
            <?php if (empty($rows)): ?>
                <tr><td colspan="6" class="text-center text-muted py-4">No developers registered yet.</td></tr>
            <?php endif; ?>
            <?php foreach ($rows as $r): ?>
                <tr>
                    <td data-label="Developer">
                        <strong><?= $esc($r['name'] ?? '') ?></strong>
                        <?php if (!empty($r['city'])): ?><div class="text-muted small"><?= $esc($r['city']) ?></div><?php endif; ?>
                    </td>
                    <td data-label="Contact" class="small">
                        <?= $esc($r['contact_person'] ?? '—') ?><br>
                        <?= $esc($r['phone'] ?? '') ?><?= !empty($r['email']) ? '<br>' . $esc($r['email']) : '' ?>
                    </td>
                    <td data-label="Projects" class="text-center"><span class="badge bg-secondary"><?= (int) ($r['project_count'] ?? 0) ?></span></td>
                    <td data-label="KYC"><span class="badge bg-<?= $kycBadge[$r['kyc_status'] ?? ''] ?? 'secondary' ?>"><?= $esc(ucfirst((string) ($r['kyc_status'] ?? ''))) ?></span></td>
                    <td data-label="Status"><span class="badge bg-<?= ($r['status'] ?? '') === 'active' ? 'success' : 'dark' ?>"><?= $esc(ucfirst((string) ($r['status'] ?? ''))) ?></span></td>
                    <td data-label="Desk update">
                        <form method="POST" action="<?= $esc($base) ?>/admin/developers/<?= (int) $r['id'] ?>/update" class="d-flex gap-1 align-items-center">
                            <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
                            <select aria-label="KYC status" name="kyc_status" class="form-select form-select-sm" style="width:auto">
                                <?php foreach (['pending', 'verified', 'rejected'] as $s): ?><option value="<?= $esc($s) ?>" <?= ($r['kyc_status'] ?? '') === $s ? 'selected' : '' ?>><?= $esc(ucfirst($s)) ?></option><?php endforeach; ?>
                            </select>
                            <select aria-label="Status" name="status" class="form-select form-select-sm" style="width:auto">
                                <?php foreach (['active', 'inactive'] as $s): ?><option value="<?= $esc($s) ?>" <?= ($r['status'] ?? '') === $s ? 'selected' : '' ?>><?= $esc(ucfirst($s)) ?></option><?php endforeach; ?>
                            </select>
                            <input aria-label="Notes" type="text" name="notes" class="form-control form-control-sm" maxlength="2000" placeholder="Notes" value="<?= $esc($r['notes'] ?? '') ?>">
                            <button type="submit" class="btn btn-sm btn-primary">Save</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div></div>
</div>
