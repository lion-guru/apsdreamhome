<?php
$summary = $summary ?? [];
$monthly = $monthly ?? [];
$invoices = $invoices ?? [];
$csrf = htmlspecialchars($_SESSION['csrf_token'] ?? '');
$money = static fn($v) => '₹' . number_format((float)$v, 2);
?>
<div class="container-fluid py-4">
    <h4 class="mb-1"><i class="fas fa-file-invoice-dollar me-2 text-primary"></i>GST ITC Tracker</h4>
    <p class="text-muted">Vendor GST invoices and input-tax-credit position. ITC-eligible = total tax on validated invoices. Filing happens on the GST portal — this register tracks readiness.</p>

    <div class="row g-3 mb-4">
        <div class="col-md-3"><div class="card border-0 shadow-sm"><div class="card-body text-center"><div class="text-muted small">Invoices</div><div class="fs-5 fw-semibold"><?= (int)($summary['invoices'] ?? 0) ?></div></div></div></div>
        <div class="col-md-3"><div class="card border-0 shadow-sm"><div class="card-body text-center"><div class="text-muted small">Taxable value</div><div class="fs-5 fw-semibold"><?= $money($summary['taxable'] ?? 0) ?></div></div></div></div>
        <div class="col-md-3"><div class="card border-0 shadow-sm"><div class="card-body text-center"><div class="text-muted small">Total tax</div><div class="fs-5 fw-semibold"><?= $money($summary['total_tax'] ?? 0) ?></div></div></div></div>
        <div class="col-md-3"><div class="card border-0 shadow-sm border-success"><div class="card-body text-center"><div class="text-muted small">ITC eligible (validated)</div><div class="fs-5 fw-semibold text-success"><?= $money($summary['itc_eligible'] ?? 0) ?></div></div></div></div>
    </div>

    <div class="card border-0 shadow-sm mb-4"><div class="card-body">
        <h6 class="mb-3">Record vendor invoice</h6>
        <form method="POST" action="<?= BASE_URL ?>/admin/gst-itc/store">
            <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
            <div class="row g-2">
                <div class="col-md-2"><label class="form-label" for="inv_no">Invoice no.</label><input id="inv_no" type="text" name="invoice_number" class="form-control" maxlength="50" required></div>
                <div class="col-md-2"><label class="form-label" for="inv_date">Date</label><input id="inv_date" type="date" name="invoice_date" class="form-control" required></div>
                <div class="col-md-3"><label class="form-label" for="party">Vendor name</label><input id="party" type="text" name="customer_name" class="form-control" maxlength="200"></div>
                <div class="col-md-2"><label class="form-label" for="gstin">Vendor GSTIN</label><input id="gstin" type="text" name="customer_gstin" class="form-control" maxlength="15" placeholder="15-char GSTIN"></div>
                <div class="col-md-3"><label class="form-label" for="supply">Supply type</label>
                    <select id="supply" name="supply_type" class="form-select"><option value="intra_state">Intra-state (CGST+SGST)</option><option value="inter_state">Inter-state (IGST)</option></select>
                </div>
                <div class="col-md-2"><label class="form-label" for="taxable">Taxable value (₹)</label><input id="taxable" type="number" step="any" min="0" name="taxable_value" class="form-control" required></div>
                <div class="col-md-2"><label class="form-label" for="cgst">CGST (₹)</label><input id="cgst" type="number" step="any" min="0" name="cgst_amount" class="form-control" value="0"></div>
                <div class="col-md-2"><label class="form-label" for="sgst">SGST (₹)</label><input id="sgst" type="number" step="any" min="0" name="sgst_amount" class="form-control" value="0"></div>
                <div class="col-md-2"><label class="form-label" for="igst">IGST (₹)</label><input id="igst" type="number" step="any" min="0" name="igst_amount" class="form-control" value="0"></div>
                <div class="col-md-2"><label class="form-label" for="cess">Cess (₹)</label><input id="cess" type="number" step="any" min="0" name="cess_amount" class="form-control" value="0"></div>
                <div class="col-md-2"><label class="form-label" for="inv_status">Status</label>
                    <select id="inv_status" name="status" class="form-select"><option value="draft">Draft</option><option value="validated">Validated</option></select>
                </div>
                <div class="col-12"><button class="btn btn-primary btn-sm" type="submit">Record invoice</button></div>
            </div>
        </form>
    </div></div>

    <?php if (!empty($monthly)): ?>
    <div class="card border-0 shadow-sm mb-4"><div class="card-body">
        <h6 class="mb-3">Monthly ITC position</h6>
        <table class="table table-sm mb-0">
            <thead><tr><th scope="col">Month</th><th scope="col">Invoices</th><th scope="col">Tax</th><th scope="col">Eligible (validated)</th></tr></thead>
            <tbody>
            <?php foreach ($monthly as $m): ?>
                <tr><td><?= htmlspecialchars($m['month'] ?? '') ?></td><td><?= (int)($m['c'] ?? 0) ?></td><td><?= $money($m['tax'] ?? 0) ?></td><td class="fw-semibold"><?= $money($m['eligible'] ?? 0) ?></td></tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div></div>
    <?php endif; ?>

    <div class="card border-0 shadow-sm"><div class="table-responsive">
        <table class="table table-hover align-middle mb-0 aps-mcards">
            <thead><tr><th scope="col">Invoice</th><th scope="col">Date</th><th scope="col">Party</th><th scope="col">GSTIN</th><th scope="col">Taxable</th><th scope="col">Tax</th><th scope="col">Status</th><th scope="col">GSTR-1</th><th scope="col">GSTR-3B</th></tr></thead>
            <tbody>
            <?php if (empty($invoices)): ?>
                <tr><td colspan="9" class="text-center text-muted py-4">No GST invoices recorded yet.</td></tr>
            <?php endif; ?>
            <?php foreach ($invoices as $inv): ?>
                <tr>
                    <td class="fw-semibold" data-label="Invoice"><?= htmlspecialchars($inv['invoice_number'] ?? '') ?></td>
                    <td data-label="Date"><small><?= htmlspecialchars($inv['invoice_date'] ?? '') ?></small></td>
                    <td data-label="Party"><?= htmlspecialchars($inv['customer_name'] ?? '-') ?></td>
                    <td data-label="GSTIN"><small><?= htmlspecialchars($inv['customer_gstin'] ?? '-') ?></small></td>
                    <td data-label="Taxable"><?= $money($inv['taxable_value'] ?? 0) ?></td>
                    <td data-label="Tax"><?= $money($inv['total_tax'] ?? 0) ?></td>
                    <td data-label="Status"><span class="badge bg-secondary"><?= htmlspecialchars($inv['status'] ?? '-') ?></span></td>
                    <td data-label="GSTR-1"><small><?= htmlspecialchars($inv['gstr1_status'] ?? '-') ?></small></td>
                    <td data-label="GSTR-3B"><small><?= htmlspecialchars($inv['gstr3b_status'] ?? '-') ?></small></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div></div>
</div>
