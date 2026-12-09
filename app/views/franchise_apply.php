<div class="row justify-content-center">
    <div class="col-md-7">
        <div class="card shadow-sm mt-4"><div class="card-body p-4">
            <h4 class="mb-1 text-center">Franchise Partner Application</h4>
            <p class="text-muted text-center small mb-4">Interested in running an APS Dream Home franchise in your city? Submit your business details for verification. On approval, our desk creates your franchise and shares owner login details. No fee is charged for applying, and applying is not a guarantee of approval.</p>
            <form method="POST" action="<?= BASE_URL ?>/franchise-apply/submit">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label" for="fa_firm">Business / firm name *</label>
                        <input id="fa_firm" type="text" name="firm_name" class="form-control" required maxlength="255" placeholder="e.g. Sharma Estates">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="fa_person">Contact person</label>
                        <input id="fa_person" type="text" name="contact_person" class="form-control" maxlength="120">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="fa_phone">Phone *</label>
                        <input id="fa_phone" type="tel" name="phone" class="form-control" required maxlength="20" autocomplete="tel" placeholder="10-digit mobile">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="fa_email">Email</label>
                        <input id="fa_email" type="email" name="email" class="form-control" maxlength="190">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="fa_city">City</label>
                        <input id="fa_city" type="text" name="city" class="form-control" maxlength="100" placeholder="e.g. Gorakhpur">
                    </div>
                    <div class="col-12">
                        <label class="form-label" for="fa_notes">About your business (optional)</label>
                        <textarea id="fa_notes" name="notes" class="form-control" rows="3" maxlength="2000" placeholder="Your experience, team size, areas you want to cover"></textarea>
                    </div>
                </div>
                <button type="submit" class="btn btn-primary w-100 mt-3"><i class="fas fa-paper-plane me-1"></i>Submit application</button>
            </form>
            <p class="text-center small text-muted mt-3 mb-0">Our desk verifies details before approval. Commission terms are shared separately in the franchise agreement.</p>
        </div></div>
    </div>
</div>
