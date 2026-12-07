<?php
$result = $result ?? null;
?>
<div class="container-fluid px-4 py-4">
    <h4 class="mb-1">PMAY Eligibility Pre-Checker (Indicative)</h4>
    <p class="text-muted">Indicative only: based on the commonly published PMAY-Urban 2.0 household-income bands (EWS up to ₹3 lakh, LIG ₹3–6 lakh, MIG ₹6–9 lakh per year). Rules, components and coverage change by government notification — final eligibility is decided only by the official portal, your ULB/municipality, or the lender. Nothing here promises a subsidy or sanction.</p>

    <div class="alert alert-warning">
        <strong>Verify officially before acting:</strong> current rules and applications — <a href="https://pmay-urban.gov.in" target="_blank" rel="noopener">pmay-urban.gov.in</a> (Ministry of Housing &amp; Urban Affairs). Interest-subsidy components, caps and eligible categories are notified from time to time; this page intentionally shows no amounts.
    </div>

    <div class="card border-0 shadow-sm mb-4"><div class="card-body">
        <form method="GET" action="<?= BASE_URL ?>/user/pmay-checker" class="row g-2 align-items-end">
            <div class="col-md-4">
                <label class="form-label" for="annual_income">Household annual income (₹)</label>
                <input id="annual_income" type="number" min="1" step="1" name="annual_income" class="form-control" value="<?= isset($_GET['annual_income']) ? (float) $_GET['annual_income'] : '' ?>" placeholder="e.g. 450000" required>
            </div>
            <div class="col-md-4">
                <label class="form-label" for="owns_pucca_house">Does your household own a pucca house?</label>
                <select id="owns_pucca_house" name="owns_pucca_house" class="form-select" required>
                    <option value="">Select</option>
                    <option value="no" <?= (($_GET['owns_pucca_house'] ?? '') === 'no') ? 'selected' : '' ?>>No</option>
                    <option value="yes" <?= (($_GET['owns_pucca_house'] ?? '') === 'yes') ? 'selected' : '' ?>>Yes</option>
                </select>
            </div>
            <div class="col-md-3"><button class="btn btn-primary w-100" type="submit">Check indicative category</button></div>
        </form>
    </div></div>

    <?php if ($result): ?>
    <div class="card border-0 shadow-sm"><div class="card-body">
        <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
            <h5 class="mb-0">Indicative result for household income ₹<?= number_format((float) $result['income']) ?></h5>
            <span class="badge bg-primary fs-6"><?= htmlspecialchars($result['category'] ?? '') ?></span>
        </div>
        <?php if (!empty($result['owns_pucca_house'])): ?>
            <div class="alert alert-warning mb-3">You indicated the household already owns a pucca house. PMAY generally targets households without a pucca house, so the category above is unlikely to convert into eligibility — please confirm on the official portal.</div>
        <?php endif; ?>
        <h6>Documents typically kept ready (confirm the current list officially)</h6>
        <ul class="mb-3">
            <?php foreach (($result['documents'] ?? []) as $doc): ?>
                <li><?= htmlspecialchars($doc) ?></li>
            <?php endforeach; ?>
        </ul>
        <p class="text-muted small mb-0">This pre-checker uses only the income and pucca-house answers you entered. It does not check any government database, does not file an application, and does not guarantee inclusion in any beneficiary list.</p>
    </div></div>
    <?php endif; ?>
</div>
