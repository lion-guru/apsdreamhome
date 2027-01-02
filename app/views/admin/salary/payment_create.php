<!-- Select2 (employee dropdown; JS lazy-loaded below after jQuery) -->
<link rel="stylesheet" href="<?= BASE_URL ?>/assets/plugins/select2/select2.min.css">
<link rel="stylesheet" href="<?= BASE_URL ?>/assets/plugins/select2/select2-bootstrap-5-theme.min.css">
<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1 class="h3 mb-0 text-gray-800"><i class="fas fa-plus-circle text-primary me-2"></i>Create Salary Payment</h1>
        <a href="<?= BASE_URL ?>/admin/salary/payments" class="btn btn-outline-secondary shadow-sm">
            <i class="fas fa-arrow-left me-1"></i> Back to Payments
        </a>
    </div>

    <div class="row">
        <div class="col-xl-8 col-lg-10 mx-auto">
            <div class="card shadow mb-4 border-top-primary">
                <div class="card-header py-3 bg-white d-flex align-items-center">
                    <h6 class="m-0 fw-bold text-primary"><i class="fas fa-file-invoice-dollar me-2"></i>Payment Details</h6>
                </div>
                <div class="card-body p-4">
                    <form method="post" action="<?= BASE_URL ?>/admin/salary/payments/store">
                        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token'] ?? '', ENT_QUOTES, 'UTF-8'); ?>">
                        
                        <div class="row mb-4">
                            <div class="col-md-6 mb-3">
                                <label class="form-label text-muted small text-uppercase fw-bold">Employee <span class="text-danger">*</span></label>
                                <select aria-label="Employee id" name="employee_id" id="empSelect" class="form-select select2-init" required>
                                    <option value="">Search and select employee...</option>
                                    <?php foreach ($users ?? [] as $e): ?>
                                    <option value="<?= $e['id'] ?>"><?= htmlspecialchars($e['name'] ?? '') ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label text-muted small text-uppercase fw-bold">Apply Salary Structure</label>
                                <select aria-label="Structure id" name="structure_id" id="structSelect" class="form-select select2-init">
                                    <option value="">Select structure to auto-fill...</option>
                                    <?php foreach ($structures ?? [] as $s): ?>
                                    <option value="<?= $s['id'] ?>" 
                                            data-basic="<?= $s['basic_salary'] ?? 0 ?>" 
                                            data-gross="<?= $s['gross_salary'] ?? 0 ?>" 
                                            data-deductions="<?= $s['total_deductions'] ?? 0 ?>">
                                        <?= htmlspecialchars($s['employee_name'] ?? '') ?> - Net: ₹<?= number_format($s['net_salary'] ?? 0, 0) ?>
                                    </option>
                                    <?php endforeach; ?>
                                </select>
                                <small class="text-muted"><i class="fas fa-magic me-1"></i> Selecting a structure will auto-fill amounts.</small>
                            </div>
                        </div>

                        <div class="card bg-light border-0 shadow-sm mb-4">
                            <div class="card-body">
                                <h6 class="text-primary mb-3"><i class="fas fa-calculator me-2"></i>Financial Breakdown</h6>
                                <div class="row align-items-end">
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label text-muted small fw-bold">Basic Amount</label>
                                        <div class="input-group">
                                            <span class="input-group-text bg-white">₹</span>
                                            <input aria-label="Basic amount" type="number" step="0.01" name="basic_amount" id="basicAmount" class="form-control" value="0" required>
                                        </div>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label text-success small fw-bold">Gross Amount</label>
                                        <div class="input-group">
                                            <span class="input-group-text bg-white">₹</span>
                                            <input aria-label="Gross amount" type="number" step="0.01" name="gross_amount" id="grossAmount" class="form-control text-success fw-bold" value="0" required>
                                        </div>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label text-danger small fw-bold">Total Deductions</label>
                                        <div class="input-group">
                                            <span class="input-group-text bg-white">₹</span>
                                            <input aria-label="Deduction amount" type="number" step="0.01" name="deduction_amount" id="totalDeductions" class="form-control text-danger fw-bold" value="0">
                                        </div>
                                    </div>
                                </div>
                                <div class="d-flex justify-content-end align-items-center mt-2 pt-3 border-top">
                                    <span class="text-muted me-3 text-uppercase fw-bold">Net Payable:</span>
                                    <span class="fs-3 fw-bold text-primary" id="netSalaryDisplay">₹0.00</span>
                                </div>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-4 mb-3">
                                <label class="form-label text-muted small text-uppercase fw-bold">Payment Date <span class="text-danger">*</span></label>
                                <input aria-label="Payment date" type="date" name="payment_date" class="form-control" value="<?= date('Y-m-d') ?>" required>
                            </div>
                            <div class="col-md-4 mb-3">
                                <label class="form-label text-muted small text-uppercase fw-bold">Payment Method</label>
                                <select aria-label="Payment method" name="payment_method" class="form-select">
                                    <option value="bank_transfer">Bank Transfer</option>
                                    <option value="cheque">Cheque</option>
                                    <option value="cash">Cash</option>
                                    <option value="upi">UPI</option>
                                </select>
                            </div>
                            <div class="col-md-4 mb-3">
                                <label class="form-label text-muted small text-uppercase fw-bold">Transaction ID / Ref <span class="text-danger">*</span> <small class="text-muted">(required for non-cash paid)</small></label>
                                <input aria-label="Transaction id" type="text" name="transaction_id" class="form-control" placeholder="UTR / cheque / ref">
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-4 mb-3">
                                <label class="form-label text-muted small text-uppercase fw-bold">Paid From / Deposit To</label>
                                <input aria-label="Deposit to" type="text" name="deposit_to" class="form-control" placeholder="Bank account / cash counter">
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-4 mb-3">
                                <label class="form-label text-muted small text-uppercase fw-bold">Payment Status</label>
                                <select aria-label="Payment status" name="payment_status" class="form-select">
                                    <option value="pending">Pending</option>
                                    <option value="paid">Paid</option>
                                    <option value="cancelled">Cancelled</option>
                                </select>
                            </div>
                            <div class="col-md-8 mb-3">
                                <label class="form-label text-muted small text-uppercase fw-bold">Remarks / Notes</label>
                                <input aria-label="Remarks" type="text" name="remarks" class="form-control" placeholder="Any additional notes...">
                            </div>
                        </div>
                        
                        <hr class="mt-4 mb-4">
                        
                        <div class="d-grid gap-2 d-md-flex justify-content-md-end">
                            <button type="submit" class="btn btn-primary btn-lg px-5 shadow-sm">
                                <i class="fas fa-check-circle me-2"></i> Record Payment
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function(){
    // Initialize Select2 (plugin is not in the admin layout, so lazy-load
    // it here; the native <select> keeps working if it ever fails)
    var initPaymentCreateSelect2 = function () {
        $('.select2-init').select2({
            theme: 'bootstrap-5',
            width: '100%'
        });
        // Bind the autofill at actual plugin-init time: Select2 signals a
        // selection via jQuery events only (select2:select / trigger('change')
        // never reach native addEventListener listeners), so a handler bound
        // at DOMContentLoaded - before this async load - would never fire and
        // amounts would stay 0. autoFillFromStructure is idempotent.
        var structEl = document.getElementById('structSelect');
        if (structEl) { $(structEl).off('select2:select', autoFillFromStructure).on('select2:select', autoFillFromStructure); }
    };
    if (window.$ && $.fn.select2) { initPaymentCreateSelect2(); }
    else if (!document.getElementById('apsSelect2Js')) {
        var pcSelect2Script = document.createElement('script');
        pcSelect2Script.id = 'apsSelect2Js';
        pcSelect2Script.src = <?= json_encode(BASE_URL . '/assets/plugins/select2/select2.min.js') ?>;
        pcSelect2Script.onload = initPaymentCreateSelect2;
        pcSelect2Script.onerror = function () { pcSelect2Script.remove(); console.warn('Select2 failed to load; native dropdown kept.'); };
        document.head.appendChild(pcSelect2Script);
    }

    const structSelect = document.getElementById('structSelect');
    const basicInput = document.getElementById('basicAmount');
    const grossInput = document.getElementById('grossAmount');
    const dedInput = document.getElementById('totalDeductions');
    const netDisplay = document.getElementById('netSalaryDisplay');

    function formatCurrency(num) {
        return '₹' + parseFloat(num).toFixed(2).replace(/\d(?=(\d{3})+\.)/g, '$&,');
    }

    function calculateNet(){
        const g = parseFloat(grossInput.value) || 0;
        const d = parseFloat(dedInput.value) || 0;
        const net = g - d;
        netDisplay.textContent = formatCurrency(net);
    }

    function autoFillFromStructure(){
        const opt = structSelect.options[structSelect.selectedIndex];
        if(opt && opt.value){
            const basic = parseFloat(opt.dataset.basic || 0);
            const gross = parseFloat(opt.dataset.gross || 0);
            const deds = parseFloat(opt.dataset.deductions || 0);
            
            basicInput.value = basic.toFixed(2);
            grossInput.value = gross.toFixed(2);
            dedInput.value = deds.toFixed(2);
        }
        calculateNet();
    }

    // Event listeners: native change is the pre-load / fail-soft fallback
    // (the select2:select handler is bound in initPaymentCreateSelect2 above,
    // because at this point the plugin may not have loaded yet).
    if (structSelect) {
        structSelect.addEventListener('change', autoFillFromStructure);
    }
    
    basicInput.addEventListener('input', calculateNet);
    grossInput.addEventListener('input', calculateNet);
    dedInput.addEventListener('input', calculateNet);
    
    // Initial calculation
    calculateNet();
});
</script>
