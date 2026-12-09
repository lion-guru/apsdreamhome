<div class="row justify-content-center">
    <div class="col-md-5">
        <div class="card shadow-sm mt-5"><div class="card-body p-4">
            <h4 class="mb-1 text-center">Partner Login</h4>
            <p class="text-muted text-center small mb-4">Use the phone number and referral code from your approved registration.</p>
            <form method="POST" action="<?= BASE_URL ?>/channel-partner/login">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                <div class="mb-3">
                    <label class="form-label" for="cp_phone">Phone</label>
                    <input id="cp_phone" type="tel" inputmode="tel" name="phone" class="form-control" required maxlength="20" autocomplete="tel">
                </div>
                <div class="mb-3">
                    <label class="form-label" for="cp_code">Referral code</label>
                    <input id="cp_code" type="text" name="referral_code" class="form-control" required maxlength="20" style="text-transform:uppercase">
                </div>
                <button type="submit" class="btn btn-primary w-100"><i class="fas fa-sign-in-alt me-1"></i>Login</button>
            </form>
            <p class="text-center small mt-3 mb-0">Not registered yet? <a href="<?= BASE_URL ?>/channel-partner/register">Register as a partner</a></p>
        </div></div>
    </div>
</div>
