<div class="row justify-content-center">
    <div class="col-md-6">
        <div class="card shadow-sm mt-4"><div class="card-body p-4">
            <h4 class="mb-1 text-center">Partner Registration</h4>
            <p class="text-muted text-center small mb-4">Register your details for approval. Once approved, you will receive a referral code (also shown right after registration) to log in with your phone number.</p>
            <form method="POST" action="<?= BASE_URL ?>/channel-partner/register">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                <div class="mb-3">
                    <label class="form-label" for="cp_name">Full name / firm *</label>
                    <input id="cp_name" type="text" name="name" class="form-control" required maxlength="200">
                </div>
                <div class="mb-3">
                    <label class="form-label" for="cp_rphone">Phone *</label>
                    <input id="cp_rphone" type="tel" inputmode="tel" name="phone" class="form-control" required maxlength="20" autocomplete="tel">
                </div>
                <div class="mb-3">
                    <label class="form-label" for="cp_email">Email (optional)</label>
                    <input id="cp_email" type="email" name="email" class="form-control" maxlength="200">
                </div>
                <button type="submit" class="btn btn-primary w-100"><i class="fas fa-user-plus me-1"></i>Submit for approval</button>
            </form>
            <p class="text-center small mt-3 mb-0">Already approved? <a href="<?= BASE_URL ?>/channel-partner/login">Login</a></p>
        </div></div>
    </div>
</div>
