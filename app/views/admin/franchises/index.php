<?php
$rows = $rows ?? [];
$memberCounts = $memberCounts ?? [];
$csrf = htmlspecialchars((string) ($_SESSION['csrf_token'] ?? ''), ENT_QUOTES, 'UTF-8');
$base = defined('BASE_URL') ? rtrim((string) BASE_URL, '/') : '';
$esc = static fn ($value): string => htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
$flashSuccess = $this->getFlash('success');
$flashError = $this->getFlash('error');
?>
<div class="container-fluid py-4">
    <div class="mb-4 d-flex justify-content-between flex-wrap gap-2">
        <div>
            <h4 class="mb-1"><i class="fas fa-store me-2 text-primary"></i>Franchises</h4>
            <p class="text-muted mb-0">Partner franchises. League owner seats log in with role <code>franchise_owner</code> and land on their scoped dashboard at <code>/franchise/dashboard</code>. Public applications arrive at <a href="<?= $esc($base) ?>/admin/franchise-applications">Franchise Applications</a>.</p>
        </div>
    </div>

    <?php if ($flashSuccess): ?>
        <div class="alert alert-success alert-dismissible fade show"><?= $esc($flashSuccess) ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
    <?php endif; ?>
    <?php if ($flashError): ?>
        <div class="alert alert-danger alert-dismissible fade show"><?= $esc($flashError) ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
    <?php endif; ?>

    <div class="card border-0 shadow-sm mb-4"><div class="card-body">
        <h6 class="mb-3">Create franchise + owner seat</h6>
        <form method="POST" action="<?= $esc($base) ?>/admin/franchises" class="row g-2 align-items-end">
            <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
            <div class="col-md-3"><label class="form-label small mb-0">Franchise name *</label>
                <input aria-label="Franchise name" type="text" name="name" class="form-control form-control-sm" required maxlength="255" placeholder="e.g. APS Gorakhpur Central">
            </div>
            <div class="col-md-2"><label class="form-label small mb-0">City</label>
                <input aria-label="City" type="text" name="city" class="form-control form-control-sm" maxlength="100" placeholder="Gorakhpur">
            </div>
            <div class="col-md-2"><label class="form-label small mb-0">Territory</label>
                <input aria-label="Territory" type="text" name="territory" class="form-control form-control-sm" maxlength="255" placeholder="Areas covered">
            </div>
            <div class="col-md-2"><label class="form-label small mb-0">Commission terms</label>
                <input aria-label="Commission terms" type="text" name="commission_terms" class="form-control form-control-sm" maxlength="2000" placeholder="e.g. As per agreement dated...">
            </div>
            <div class="col-md-3"><label class="form-label small mb-0">Owner name *</label>
                <input aria-label="Owner name" type="text" name="owner_name" class="form-control form-control-sm" required maxlength="255">
            </div>
            <div class="col-md-3"><label class="form-label small mb-0">Owner email *</label>
                <input aria-label="Owner email" type="email" name="owner_email" class="form-control form-control-sm" required maxlength="190">
            </div>
            <div class="col-md-2"><label class="form-label small mb-0">Owner phone</label>
                <input aria-label="Owner phone" type="tel" name="owner_phone" class="form-control form-control-sm" maxlength="20">
            </div>
            <div class="col-md-2"><label class="form-label small mb-0">Owner password</label>
                <input aria-label="Owner password" type="text" name="owner_password" class="form-control form-control-sm" maxlength="72" placeholder="Blank = dev default">
            </div>
            <div class="col-md-2"><button type="submit" class="btn btn-primary btn-sm w-100">Create franchise</button></div>
        </form>
        <small class="text-muted">Blank owner password uses the dev default — always set a real password for production seats and share it securely.</small>
    </div></div>

    <?php if (empty($rows)): ?>
        <div class="alert alert-info">No franchises yet. Create the first one above or approve a public application.</div>
    <?php endif; ?>

    <?php foreach ($rows as $r): ?>
    <div class="card border-0 shadow-sm mb-3"><div class="card-body">
        <div class="d-flex justify-content-between flex-wrap gap-2">
            <strong><?= $esc($r['name'] ?? '') ?></strong>
            <span class="badge bg-<?= (($r['status'] ?? '') === 'active') ? 'success' : 'secondary' ?>"><?= $esc(ucwords((string) ($r['status'] ?? ''))) ?></span>
        </div>
        <small class="text-muted d-block mt-1">
            Franchise #<?= (int) $r['id'] ?> · <?= $esc($r['city'] ?? '—') ?> · <?= $esc($r['territory'] ?? '—') ?> ·
            Team members: <?= (int) ($memberCounts[(int) $r['id']] ?? 0) ?> ·
            Owner user: <?= !empty($r['owner_user_id']) ? '#' . (int) $r['owner_user_id'] : 'not created yet' ?>
        </small>
        <?php if (!empty($r['commission_terms'])): ?><p class="small mb-1 mt-1"><?= $esc($r['commission_terms']) ?></p><?php endif; ?>
        <form method="POST" action="<?= $esc($base) ?>/admin/franchises/<?= (int) $r['id'] ?>/toggle" class="mt-2">
            <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
            <button type="submit" class="btn btn-outline-secondary btn-sm"><?= (($r['status'] ?? '') === 'active') ? 'Deactivate' : 'Activate' ?></button>
        </form>
        <?php if (empty($r['owner_user_id'])): ?>
        <form method="POST" action="<?= $esc($base) ?>/admin/franchises/<?= (int) $r['id'] ?>/add-owner" class="row g-2 mt-2 align-items-end">
            <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
            <div class="col-md-3"><label class="form-label small mb-0">Owner name *</label>
                <input aria-label="Owner name" type="text" name="owner_name" class="form-control form-control-sm" required maxlength="255">
            </div>
            <div class="col-md-3"><label class="form-label small mb-0">Owner email *</label>
                <input aria-label="Owner email" type="email" name="owner_email" class="form-control form-control-sm" required maxlength="190">
            </div>
            <div class="col-md-2"><label class="form-label small mb-0">Owner phone</label>
                <input aria-label="Owner phone" type="tel" name="owner_phone" class="form-control form-control-sm" maxlength="20">
            </div>
            <div class="col-md-2"><label class="form-label small mb-0">Owner password</label>
                <input aria-label="Owner password" type="text" name="owner_password" class="form-control form-control-sm" maxlength="72" placeholder="Blank = dev default">
            </div>
            <div class="col-md-2"><button type="submit" class="btn btn-dark btn-sm w-100">Add owner seat</button></div>
        </form>
        <?php endif; ?>
    </div></div>
    <?php endforeach; ?>
</div>
