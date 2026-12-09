<div class="row justify-content-center">
    <div class="col-md-5">
        <div class="card shadow-sm mt-5"><div class="card-body p-4">
            <h4 class="mb-1 text-center">Builder Login</h4>
            <p class="text-muted text-center small mb-4">Use the phone number and password from your builder account registration.</p>
            <form method="POST" action="<?= BASE_URL ?>/builder-portal/login">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                <div class="mb-3">
                    <label class="form-label" for="bp_phone">Phone</label>
                    <input id="bp_phone" type="tel" inputmode="tel" name="phone" class="form-control" required maxlength="20" autocomplete="tel">
                </div>
                <div class="mb-3">
                    <label class="form-label" for="bp_password">Password</label>
                    <input id="bp_password" type="password" name="password" class="form-control" required autocomplete="current-password">
                </div>
                <button type="submit" class="btn btn-primary w-100"><i class="fas fa-sign-in-alt me-1"></i>Login</button>
            </form>
            <p class="text-center small mt-3 mb-0">No account yet? <a href="<?= BASE_URL ?>/builder-portal/register">Register as a builder</a></p>
        </div></div>
    </div>
</div>
