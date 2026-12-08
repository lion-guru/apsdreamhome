<div class="row justify-content-center">
    <div class="col-md-7">
        <div class="card shadow-sm mt-4"><div class="card-body p-4">
            <h4 class="mb-1 text-center">Builder Onboarding</h4>
            <p class="text-muted text-center small mb-4">Are you a builder/developer who would like to work with APS Dream Home? Submit your firm details for verification. On approval, your firm is added to our builder register and our desk will guide you on KYC documents and next steps. No fee is charged for applying.</p>
            <form method="POST" action="<?= BASE_URL ?>/builder-apply/submit">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label" for="ba_firm">Firm / company name *</label>
                        <input id="ba_firm" type="text" name="firm_name" class="form-control" required maxlength="150" placeholder="e.g. Sharma Constructions">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="ba_person">Contact person</label>
                        <input id="ba_person" type="text" name="contact_person" class="form-control" maxlength="120">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="ba_phone">Phone *</label>
                        <input id="ba_phone" type="tel" name="phone" class="form-control" required maxlength="20" autocomplete="tel" placeholder="10-digit mobile">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="ba_email">Email</label>
                        <input id="ba_email" type="email" name="email" class="form-control" maxlength="190">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label" for="ba_city">City</label>
                        <input id="ba_city" type="text" name="city" class="form-control" maxlength="100" placeholder="e.g. Gorakhpur">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label" for="ba_pan">PAN number</label>
                        <input id="ba_pan" type="text" name="pan_number" class="form-control" maxlength="20" placeholder="ABCDE1234F">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label" for="ba_gst">GST number</label>
                        <input id="ba_gst" type="text" name="gst_number" class="form-control" maxlength="20" placeholder="22ABCDE1234F1Z5">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="ba_rera">RERA registration no. (if any)</label>
                        <input id="ba_rera" type="text" name="rera_number" class="form-control" maxlength="50">
                    </div>
                    <div class="col-12">
                        <label class="form-label" for="ba_notes">About your firm (optional)</label>
                        <textarea id="ba_notes" name="notes" class="form-control" rows="3" maxlength="2000" placeholder="Years in business, areas you develop, anything our desk should know"></textarea>
                    </div>
                </div>
                <button type="submit" class="btn btn-primary w-100 mt-3"><i class="fas fa-paper-plane me-1"></i>Submit application</button>
            </form>
            <p class="text-center small text-muted mt-3 mb-0">Numbers entered above are references for verification — please keep the original documents ready for the KYC step.</p>
        </div></div>
    </div>
</div>
