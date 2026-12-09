<?php
$defaultCode = $default_code ?? '';
$esc = static fn ($value): string => htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
$csrf = $esc($_SESSION['csrf_token'] ?? '');
$base = defined('BASE_URL') ? rtrim((string) BASE_URL, '/') : '';
$flashError = $this->getFlash('error');
?>
<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h4 class="mb-0"><i class="fas fa-user-plus me-2 text-primary"></i>Register Channel Partner</h4>
        <a href="<?= $esc($base) ?>/admin/cp-partners" class="btn btn-outline-secondary btn-sm">Back</a>
    </div>

    <?php if ($flashError): ?>
        <div class="alert alert-danger alert-dismissible fade show"><?= $esc($flashError) ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
    <?php endif; ?>

    <div class="card border-0 shadow-sm"><div class="card-body">
        <p class="text-muted small">Registration starts as <strong>pending</strong>. Share the referral code with the partner after approving them — it is their login credential together with their phone number.</p>
        <form method="POST" action="<?= $esc($base) ?>/admin/cp-partners/store">
            <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
            <div class="row g-2">
                <div class="col-md-3"><label class="form-label small mb-0" for="cpan_name">Name / firm *</label><input id="cpan_name" type="text" name="name" class="form-control form-control-sm" maxlength="200" required></div>
                <div class="col-md-3"><label class="form-label small mb-0" for="cpan_phone">Phone *</label><input id="cpan_phone" type="tel" inputmode="tel" autocomplete="tel" name="phone" class="form-control form-control-sm" maxlength="20" required></div>
                <div class="col-md-3"><label class="form-label small mb-0" for="cpan_email">Email</label><input id="cpan_email" type="email" name="email" class="form-control form-control-sm" maxlength="200"></div>
                <div class="col-md-1"><label class="form-label small mb-0" for="cpan_rate">Commission %</label><input id="cpan_rate" type="number" name="commission_rate" class="form-control form-control-sm" min="0" max="50" step="0.01" value="1.00"></div>
                <div class="col-md-2"><label class="form-label small mb-0" for="cpan_code">Referral code</label><input id="cpan_code" type="text" name="referral_code" class="form-control form-control-sm" maxlength="20" value="<?= $esc($defaultCode) ?>" style="text-transform:uppercase"></div>
            </div>
            <button type="submit" class="btn btn-primary btn-sm mt-3"><i class="fas fa-save me-1"></i>Register partner</button>
        </form>
    </div></div>
</div>
