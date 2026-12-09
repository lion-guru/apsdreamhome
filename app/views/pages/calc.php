<?php
/**
 * Plot Price & 36-Month 0% EMI Calculator + Print Quotation - APS Dream Home
 */

$page_title = $page_title ?? 'Plot Price & 36-Month 0% EMI Calculator | APS Dream Home';
$colonies = $colonies ?? [];

// General Loan EMI Calculation (with 0% interest support)
$amount = isset($_REQUEST['amount']) ? (float)$_REQUEST['amount'] : 0;
$mon = isset($_REQUEST['month']) ? (int)$_REQUEST['month'] : 0;
$int = isset($_REQUEST['interest']) ? (float)$_REQUEST['interest'] : 0;

$interest = 0;
$pay = 0;
$month_pay = 0;

if ($amount > 0 && $mon > 0 && $int >= 0) {
    if ($int == 0.0) {
        $month_pay = $amount / $mon;
        $pay = $amount;
        $interest = 0;
    } else {
        $rate = ($int / 12) / 100;
        $month_pay = ($amount * $rate * pow(1 + $rate, $mon)) / (pow(1 + $rate, $mon) - 1);
        $pay = $month_pay * $mon;
        $interest = $pay - $amount;
    }
}
?>

<!-- Page Header -->
<div class="page-header py-5 bg-dark text-white text-center mb-0 position-relative overflow-hidden calc-header no-print">
    <div class="container py-5 mt-4" data-aos="fade-up">
        <span class="badge bg-warning text-dark px-3 py-2 rounded-pill mb-3 fw-bold">
            <i class="fas fa-percentage me-1"></i> 36-MONTH 0% INTEREST EMI PLAN
        </span>
        <h1 class="display-4 fw-bold mb-3"><?php echo __('emi_calculator_title', 'Plot Price & EMI Calculator'); ?></h1>
        <p class="lead opacity-75 mb-0 mx-auto header-desc"><?php echo __('emi_calculator_desc', 'Select your preferred colony & plot area to get an instant 25% booking + 36-month 0% EMI quotation.'); ?></p>
    </div>
</div>

<!-- 1. Instant Plot Price & 36-Month 0% EMI Quotation Generator -->
<div class="container py-5 no-print">
    <div class="card border-0 shadow-lg rounded-4 overflow-hidden mb-5">
        <div class="card-header bg-primary text-white py-3 px-4 d-flex justify-content-between align-items-center flex-wrap gap-2">
            <div>
                <h2 class="fs-5 fw-bold mb-0"><i class="fas fa-file-invoice-dollar me-2"></i>Plot Cost &amp; 36-Month 0% EMI Quotation</h2>
                <small class="opacity-75">25% Down Payment &bull; 75% Balance in 36 Monthly 0% Installments</small>
            </div>
            <span class="badge bg-light text-primary fw-bold">CIN: U70109UP2022PTC163047</span>
        </div>
        <div class="card-body p-4 p-md-5">
            <div class="row g-4">
                <div class="col-lg-5">
                    <div class="mb-3">
                        <label class="form-label fw-semibold" for="qColony">Select Colony / Project</label>
                        <select id="qColony" class="form-select bg-light">
                            <?php if (!empty($colonies)): ?>
                                <?php foreach ($colonies as $col): ?>
                                    <option value="<?= htmlspecialchars($col['name'], ENT_QUOTES, 'UTF-8') ?>"
                                            data-rate="<?= (float)($col['rate_per_sqft'] ?? 999) ?>"
                                            data-slug="<?= htmlspecialchars($col['slug'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                                        <?= htmlspecialchars($col['name'], ENT_QUOTES, 'UTF-8') ?>
                                        <?= !empty($col['district_name']) ? ' (' . htmlspecialchars($col['district_name'], ENT_QUOTES, 'UTF-8') . ')' : '' ?>
                                        — ₹<?= number_format((float)($col['rate_per_sqft'] ?? 999)) ?>/sq.ft
                                    </option>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <option value="Suryoday Colony" data-rate="999" data-slug="suryoday-colony">Suryoday Colony (Gorakhpur) — ₹999/sq.ft</option>
                                <option value="Raghunath Nagri" data-rate="1150" data-slug="raghunath-nagri-motiram">Raghunath Nagri (Gorakhpur) — ₹1,150/sq.ft</option>
                                <option value="Braj Radha Nagri" data-rate="1250" data-slug="braj-radha-nagri">Braj Radha Nagri (Gorakhpur) — ₹1,250/sq.ft</option>
                            <?php endif; ?>
                        </select>
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-6">
                            <label class="form-label fw-semibold" for="qArea">Plot Area (sq.ft)</label>
                            <input type="number" id="qArea" class="form-control bg-light" value="1000" min="100" step="50">
                        </div>
                        <div class="col-6">
                            <label class="form-label fw-semibold" for="qRate">Rate (₹ / sq.ft)</label>
                            <input type="number" id="qRate" class="form-control bg-light" value="<?= !empty($colonies) ? (float)($colonies[0]['rate_per_sqft'] ?? 999) : 999 ?>" min="100" step="10">
                        </div>
                    </div>

                    <div class="mb-3 d-flex flex-wrap gap-2">
                        <span class="small text-muted align-self-center me-1">Quick Area:</span>
                        <?php foreach ([800, 1000, 1200, 1500, 2000] as $preset): ?>
                            <button type="button" class="btn btn-sm btn-outline-primary rounded-pill q-area-preset" data-area="<?= $preset ?>"><?= $preset ?> sq.ft</button>
                        <?php endforeach; ?>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-semibold" for="qCustomer">Customer / Associate Name (Optional)</label>
                        <input type="text" id="qCustomer" class="form-control bg-light" placeholder="e.g. Rajesh Kumar">
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-semibold" for="qPhone">Mobile Number (Optional)</label>
                        <input type="tel" inputmode="tel" autocomplete="tel" id="qPhone" class="form-control bg-light" placeholder="e.g. 9876543210">
                    </div>

                    <div class="d-grid gap-2 mt-4">
                        <button type="button" id="btnPrintQuotation" class="btn btn-success btn-lg rounded-pill fw-bold shadow-sm">
                            <i class="fas fa-print me-2"></i>Generate / Print Quotation
                        </button>
                        <a id="btnViewColonyPlots" href="<?= defined('BASE_URL') ? BASE_URL : '' ?>/plots" class="btn btn-outline-primary rounded-pill fw-semibold">
                            <i class="fas fa-th me-2"></i>View Available Plots in Selected Colony
                        </a>
                    </div>
                </div>

                <div class="col-lg-7">
                    <div class="bg-light rounded-4 p-4 h-100 border">
                        <h3 class="fs-5 fw-bold text-dark mb-4">Instant 36-Month 0% EMI Breakdown</h3>
                        <div class="row g-3 mb-4">
                            <div class="col-sm-6">
                                <div class="p-3 bg-white rounded-3 border h-100">
                                    <div class="small text-muted text-uppercase fw-bold">Total Plot Price</div>
                                    <div id="outTotal" class="fs-3 fw-bold text-dark mt-1">₹9,99,000</div>
                                </div>
                            </div>
                            <div class="col-sm-6">
                                <div class="p-3 bg-white rounded-3 border h-100">
                                    <div class="small text-muted text-uppercase fw-bold">25% Booking Amount</div>
                                    <div id="outBooking" class="fs-3 fw-bold text-primary mt-1">₹2,49,750</div>
                                </div>
                            </div>
                            <div class="col-sm-6">
                                <div class="p-3 bg-white rounded-3 border h-100">
                                    <div class="small text-muted text-uppercase fw-bold">Balance (75%)</div>
                                    <div id="outBalance" class="fs-4 fw-bold text-secondary mt-1">₹7,49,250</div>
                                </div>
                            </div>
                            <div class="col-sm-6">
                                <div class="p-3 bg-success bg-opacity-10 border border-success rounded-3 h-100">
                                    <div class="small text-success text-uppercase fw-bold">36-Month 0% EMI / Mo</div>
                                    <div id="outEmi" class="fs-3 fw-bold text-success mt-1">₹20,813</div>
                                </div>
                            </div>
                        </div>

                        <div class="table-responsive">
                            <table class="table table-sm table-bordered bg-white mb-0">
                                <tbody>
                                    <tr><th class="ps-3">Selected Colony</th><td id="tblColony" class="text-end pe-3 fw-semibold">—</td></tr>
                                    <tr><th class="ps-3">Plot Area &amp; Rate</th><td id="tblAreaRate" class="text-end pe-3">—</td></tr>
                                    <tr><th class="ps-3">Interest Rate</th><td class="text-end pe-3 text-success fw-bold">0% p.a. (Interest-Free)</td></tr>
                                    <tr><th class="ps-3">EMI Tenure</th><td class="text-end pe-3">36 Monthly Installments</td></tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- 2. General Loan EMI Calculator -->
    <div class="row g-4">
        <div class="col-lg-5">
            <div class="card border-0 shadow-sm rounded-4 p-4 p-md-5 h-100" data-aos="fade-right" style="max-width:100%">
                <h2 class="fs-4 fw-bold text-dark mb-4"><?php echo __('emi_calculate_your_emi', 'Custom Loan EMI Calculator'); ?></h2>
                <form action="" method="post">
                    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token'] ?? '', ENT_QUOTES, 'UTF-8'); ?>">
                    <div class="mb-4">
                        <label class="form-label fw-medium text-secondary" for="amount"><?php echo __('emi_loan_amount', 'Loan Amount (₹)'); ?></label>
                        <div class="input-group">
                            <span class="input-group-text bg-light border-end-0 text-primary">₹</span>
                            <input aria-label="Amount" type="number" id="amount" name="amount" class="form-control bg-light border-start-0 ps-0" placeholder="e.g. 500000" value="<?= $amount > 0 ? $amount : '' ?>" required>
                        </div>
                    </div>
                    <div class="mb-4">
                        <label class="form-label fw-medium text-secondary" for="month"><?php echo __('emi_duration_months', 'Duration (Months)'); ?></label>
                        <div class="input-group">
                            <span class="input-group-text bg-light border-end-0 text-primary"><i class="far fa-calendar-alt"></i></span>
                            <input aria-label="Month" type="number" id="month" name="month" class="form-control bg-light border-start-0 ps-0" placeholder="e.g. 36" value="<?= $mon > 0 ? $mon : '' ?>" required>
                        </div>
                    </div>
                    <div class="mb-4">
                        <label class="form-label fw-medium text-secondary" for="interest"><?php echo __('emi_interest_rate', 'Interest Rate (%)'); ?></label>
                        <div class="input-group">
                            <span class="input-group-text bg-light border-end-0 text-primary"><i class="fas fa-percent"></i></span>
                            <input aria-label="Interest" type="number" step="0.01" min="0" id="interest" name="interest" class="form-control bg-light border-start-0 ps-0" placeholder="e.g. 0 or 8.5" value="<?= isset($_REQUEST['interest']) ? htmlspecialchars((string)$int, ENT_QUOTES, 'UTF-8') : '' ?>" required>
                        </div>
                    </div>
                    <button type="submit" name="calc" class="btn btn-primary btn-lg w-100 rounded-pill py-3 fw-bold mt-2 shadow-sm">
                        <i class="fas fa-calculator me-2"></i> <?php echo __('emi_calculate_now', 'Calculate Now'); ?>
                    </button>
                </form>
            </div>
        </div>

        <div class="col-lg-7">
            <div class="card border-0 shadow-sm rounded-4 p-4 p-md-5 h-100 bg-white" data-aos="fade-left" style="max-width:100%">
                <h2 class="fs-4 fw-bold text-dark mb-4"><?php echo __('emi_results_summary', 'Results Summary'); ?></h2>
                <?php if ($amount > 0 && $mon > 0): ?>
                    <div class="row g-4 mb-5">
                        <div class="col-md-6">
                            <div class="p-4 bg-light rounded-4 h-100">
                                <p class="small text-muted mb-1 text-uppercase fw-bold"><?php echo __('emi_monthly_emi', 'Monthly EMI'); ?></p>
                                <h2 class="fw-bold text-primary mb-0">₹<?= number_format($month_pay, 2) ?></h2>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="p-4 bg-light rounded-4 h-100">
                                <p class="small text-muted mb-1 text-uppercase fw-bold"><?php echo __('emi_total_interest', 'Total Interest'); ?></p>
                                <h2 class="fw-bold text-dark mb-0">₹<?= number_format($interest, 2) ?></h2>
                            </div>
                        </div>
                    </div>
                    <div class="table-responsive">
                        <table class="table table-hover align-middle">
                            <thead class="table-light">
                                <tr>
                                    <th scope="col" class="py-3 ps-4 border-0 rounded-start"><?php echo __('emi_description', 'Description'); ?></th>
                                    <th scope="col" class="py-3 text-end pe-4 border-0 rounded-end"><?php echo __('emi_amount', 'Amount'); ?></th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr><td class="py-3 ps-4 text-secondary"><?php echo __('emi_principal_amount', 'Principal Amount'); ?></td><td class="py-3 text-end pe-4 fw-bold">₹<?= number_format($amount, 2) ?></td></tr>
                                <tr><td class="py-3 ps-4 text-secondary"><?php echo __('emi_loan_duration', 'Loan Duration'); ?></td><td class="py-3 text-end pe-4 fw-bold"><?= htmlspecialchars((string)$mon, ENT_QUOTES, 'UTF-8') ?> <?php echo __('emi_months', 'Months'); ?></td></tr>
                                <tr><td class="py-3 ps-4 text-secondary"><?php echo __('emi_interest_rate_label', 'Interest Rate'); ?></td><td class="py-3 text-end pe-4 fw-bold"><?= htmlspecialchars((string)$int, ENT_QUOTES, 'UTF-8') ?>%</td></tr>
                                <tr><td class="py-3 ps-4 text-secondary"><?php echo __('emi_total_interest_payable', 'Total Interest Payable'); ?></td><td class="py-3 text-end pe-4 fw-bold">₹<?= number_format($interest, 2) ?></td></tr>
                                <tr class="table-primary border-top"><td class="py-3 ps-4 fw-bold"><?php echo __('emi_total_amount_payable', 'Total Amount Payable'); ?></td><td class="py-3 text-end pe-4 fw-bold">₹<?= number_format($pay, 2) ?></td></tr>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <div class="d-flex flex-column align-items-center justify-content-center h-100 py-5 text-center">
                        <div class="bg-light rounded-circle p-4 mb-4"><i class="fas fa-chart-pie fa-4x text-muted opacity-25"></i></div>
                        <h3 class="fs-6 fw-bold text-secondary"><?php echo __('emi_no_data', 'No Data to Display'); ?></h3>
                        <p class="text-muted small"><?php echo __('emi_fill_form', 'Fill in the form on the left to see your EMI breakdown.'); ?></p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- Print-Only Official APS Dream Home Quotation Sheet -->
<div id="printQuotationSheet" class="d-none d-print-block p-4">
    <div style="border: 2px solid #0b194c; padding: 28px; border-radius: 8px; font-family: Arial, sans-serif;">
        <div style="display:flex; justify-content:space-between; align-items:flex-start; border-bottom:2px solid #0b194c; padding-bottom:16px; margin-bottom:20px;">
            <div>
                <h2 style="margin:0; color:#0b194c; font-weight:800;">APS DREAM HOME PVT. LTD.</h2>
                <p style="margin:4px 0 0; font-size:12px; color:#475569;">CIN: <strong>U70109UP2022PTC163047</strong> &bull; Gorakhpur, Uttar Pradesh</p>
                <p style="margin:2px 0 0; font-size:12px; color:#475569;">Web: apsdreamhome.com &bull; Email: info@apsdreamhome.com</p>
            </div>
            <div style="text-align:right;">
                <h4 style="margin:0; color:#b45309;">PLOT COST QUOTATION</h4>
                <p style="margin:4px 0 0; font-size:12px;">Date: <span id="pqDate"></span></p>
                <p style="margin:2px 0 0; font-size:12px;">Ref: <span id="pqRef"></span></p>
            </div>
        </div>
        <div style="margin-bottom:18px; font-size:14px;">
            <strong>Prepared For:</strong> <span id="pqCustomer">Valued Customer</span>
            <span id="pqPhoneWrap" style="margin-left:16px;"></span>
        </div>
        <table style="width:100%; border-collapse:collapse; margin-bottom:20px; font-size:14px;">
            <tr style="background:#f1f5f9;">
                <th style="padding:10px; border:1px solid #cbd5e1; text-align:left;">Particulars</th>
                <th style="padding:10px; border:1px solid #cbd5e1; text-align:right;">Details / Amount</th>
            </tr>
            <tr><td style="padding:10px; border:1px solid #cbd5e1;">Project / Colony</td><td id="pqColony" style="padding:10px; border:1px solid #cbd5e1; text-align:right; font-weight:bold;"></td></tr>
            <tr><td style="padding:10px; border:1px solid #cbd5e1;">Plot Area</td><td id="pqArea" style="padding:10px; border:1px solid #cbd5e1; text-align:right;"></td></tr>
            <tr><td style="padding:10px; border:1px solid #cbd5e1;">Basic Rate per sq.ft</td><td id="pqRate" style="padding:10px; border:1px solid #cbd5e1; text-align:right;"></td></tr>
            <tr><td style="padding:10px; border:1px solid #cbd5e1; font-weight:bold;">Total Plot Price</td><td id="pqTotal" style="padding:10px; border:1px solid #cbd5e1; text-align:right; font-weight:bold;"></td></tr>
            <tr><td style="padding:10px; border:1px solid #cbd5e1;">Booking / Down Payment (25%)</td><td id="pqBooking" style="padding:10px; border:1px solid #cbd5e1; text-align:right; color:#0b194c; font-weight:bold;"></td></tr>
            <tr><td style="padding:10px; border:1px solid #cbd5e1;">Balance Payable (75%)</td><td id="pqBalance" style="padding:10px; border:1px solid #cbd5e1; text-align:right;"></td></tr>
            <tr style="background:#ecfdf5;"><td style="padding:10px; border:1px solid #cbd5e1; font-weight:bold; color:#065f46;">36-Month 0% Interest EMI</td><td id="pqEmi" style="padding:10px; border:1px solid #cbd5e1; text-align:right; font-weight:bold; color:#065f46; font-size:16px;"></td></tr>
        </table>
        <p style="font-size:11px; color:#64748b; margin-bottom:0;">
            * Terms: Subject to plot availability at the time of booking. Registry/stamp duty &amp; PLC (if applicable for corner/park-facing plots) extra as per company norms. Valid for 7 days from date of issue.
        </p>
    </div>
</div>

<script>
(function () {
    var baseUrl = <?= json_encode(defined('BASE_URL') ? rtrim(BASE_URL, '/') : '') ?>;
    var colonyEl = document.getElementById('qColony');
    var areaEl = document.getElementById('qArea');
    var rateEl = document.getElementById('qRate');
    var custEl = document.getElementById('qCustomer');
    var phoneEl = document.getElementById('qPhone');
    var plotsBtn = document.getElementById('btnViewColonyPlots');

    function fmtINR(n) {
        return '₹' + Math.round(n).toLocaleString('en-IN');
    }

    function recalcQuotation() {
        var opt = colonyEl.options[colonyEl.selectedIndex];
        var colonyName = opt ? opt.value : 'APS Colony';
        var slug = opt ? (opt.getAttribute('data-slug') || '') : '';
        var area = Math.max(1, parseFloat(areaEl.value) || 0);
        var rate = Math.max(1, parseFloat(rateEl.value) || 0);

        var total = area * rate;
        var booking = total * 0.25;
        var balance = total - booking;
        var emi36 = balance / 36;

        document.getElementById('outTotal').textContent = fmtINR(total);
        document.getElementById('outBooking').textContent = fmtINR(booking);
        document.getElementById('outBalance').textContent = fmtINR(balance);
        document.getElementById('outEmi').textContent = fmtINR(emi36);
        document.getElementById('tblColony').textContent = colonyName;
        document.getElementById('tblAreaRate').textContent = area.toLocaleString('en-IN') + ' sq.ft × ' + fmtINR(rate) + '/sq.ft';

        if (plotsBtn) {
            plotsBtn.href = slug ? (baseUrl + '/colony/' + encodeURIComponent(slug) + '/plots') : (baseUrl + '/plots');
        }

        // Sync print sheet
        document.getElementById('pqDate').textContent = new Date().toLocaleDateString('en-IN');
        document.getElementById('pqRef').textContent = 'APS-Q-' + Date.now().toString().slice(-6);
        document.getElementById('pqCustomer').textContent = (custEl.value || '').trim() || 'Valued Customer';
        document.getElementById('pqPhoneWrap').textContent = (phoneEl.value || '').trim() ? ('Phone: ' + phoneEl.value.trim()) : '';
        document.getElementById('pqColony').textContent = colonyName;
        document.getElementById('pqArea').textContent = area.toLocaleString('en-IN') + ' sq.ft';
        document.getElementById('pqRate').textContent = fmtINR(rate) + ' / sq.ft';
        document.getElementById('pqTotal').textContent = fmtINR(total);
        document.getElementById('pqBooking').textContent = fmtINR(booking);
        document.getElementById('pqBalance').textContent = fmtINR(balance);
        document.getElementById('pqEmi').textContent = fmtINR(emi36) + ' / month × 36';
    }

    colonyEl.addEventListener('change', function () {
        var opt = colonyEl.options[colonyEl.selectedIndex];
        var r = opt ? parseFloat(opt.getAttribute('data-rate')) : 999;
        if (r > 0) rateEl.value = r;
        recalcQuotation();
    });
    areaEl.addEventListener('input', recalcQuotation);
    rateEl.addEventListener('input', recalcQuotation);
    custEl.addEventListener('input', recalcQuotation);
    phoneEl.addEventListener('input', recalcQuotation);

    document.querySelectorAll('.q-area-preset').forEach(function (btn) {
        btn.addEventListener('click', function () {
            areaEl.value = btn.getAttribute('data-area');
            recalcQuotation();
        });
    });

    document.getElementById('btnPrintQuotation').addEventListener('click', function () {
        recalcQuotation();
        window.print();
    });

    recalcQuotation();
})();
</script>

<style>
    .calc-header {
        background: linear-gradient(rgba(0,0,0,0.8), rgba(0,0,0,0.8)), url('<?= get_asset_url('assets/images/breadcrumb.jpg') ?>') center/cover no-repeat;
    }
    .header-desc {
        max-width: 700px;
    }
    .table-primary {
        background-color: rgba(var(--bs-primary-rgb), 0.1) !important;
    }
    @media print {
        header, nav, footer, .no-print, .chatbot-widget, #chatbotWidget {
            display: none !important;
        }
        #printQuotationSheet {
            display: block !important;
        }
    }
</style>
