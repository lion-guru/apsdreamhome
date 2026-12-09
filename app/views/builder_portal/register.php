<div class="row justify-content-center">
    <div class="col-md-6">
        <div class="card shadow-sm mt-4"><div class="card-body p-4">
            <h4 class="mb-1 text-center">Builder Registration</h4>
            <p class="text-muted text-center small mb-4">For firms already approved in our builder register. Enter the firm name and the phone number on your approved record, then choose a password. If we have no approved record for your phone, please apply first at <a href="<?= BASE_URL ?>/builder-apply">/builder-apply</a>.</p>
            <form method="POST" action="<?= BASE_URL ?>/builder-portal/register">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                <div class="mb-3">
                    <label class="form-label" for="bp_firm">Firm / company name *</label>
                    <input id="bp_firm" type="text" name="firm_name" class="form-control" required maxlength="150">
                </div>
                <div class="mb-3">
                    <label class="form-label" for="bp_rphone">Phone (as on your approved record) *</label>
                    <input id="bp_rphone" type="tel" inputmode="tel" name="phone" class="form-control" required maxlength="20" autocomplete="tel">
                </div>
                <div class="mb-3">
                    <label class="form-label" for="bp_password">Password (min. 8 characters) *</label>
                    <input id="bp_password" type="password" name="password" class="form-control" required minlength="8" autocomplete="new-password">
                </div>
                <button type="submit" class="btn btn-primary w-100"><i class="fas fa-user-plus me-1"></i>Create account</button>
            </form>
            <p class="text-center small mt-3 mb-0">Already registered? <a href="<?= BASE_URL ?>/builder-portal/login">Login</a></p>
        </div></div>
    </div>
</div>
