<!-- DataTables (desktop only init below; CSS is inert for mobile card-view) -->
<link rel="stylesheet" media="(min-width: 769px)" href="<?= BASE_URL ?>/assets/plugins/datatables/dataTables.bootstrap5.min.css">
<!-- Select2 (employee filter dropdown; JS lazy-loaded below after jQuery) -->
<link rel="stylesheet" href="<?= BASE_URL ?>/assets/plugins/select2/select2.min.css">
<link rel="stylesheet" href="<?= BASE_URL ?>/assets/plugins/select2/select2-bootstrap-5-theme.min.css">
<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1 class="h3 mb-0 text-gray-800"><i class="fas fa-money-check-alt text-primary me-2"></i>Salary Payments</h1>
        <div>
            <button class="btn btn-outline-primary me-2 shadow-sm" data-bs-toggle="modal" data-bs-target="#bulkModal">
                <i class="fas fa-layer-group me-1"></i> Bulk Process
            </button>
            <a href="<?= BASE_URL ?>/admin/salary/payments/create" class="btn btn-primary shadow-sm">
                <i class="fas fa-plus fa-sm text-white-50 me-1"></i> New Payment
            </a>
        </div>
    </div>

    <!-- Filters -->
    <div class="card shadow mb-4">
        <div class="card-header py-3 bg-white">
            <h6 class="m-0 font-weight-bold text-primary"><i class="fas fa-filter me-2"></i>Filter Payments</h6>
        </div>
        <div class="card-body">
            <form method="get" class="row g-3 align-items-end">
                <div class="col-md-3">
                    <label class="form-label text-muted small fw-bold text-uppercase">Payment Status</label>
                    <select aria-label="Status" name="status" class="form-select">
                        <option value="">All Status</option>
                        <option value="paid" <?= ($filter_status ?? '') === 'paid' ? 'selected' : '' ?>>Paid</option>
                        <option value="pending" <?= ($filter_status ?? '') === 'pending' ? 'selected' : '' ?>>Pending</option>
                        <option value="cancelled" <?= ($filter_status ?? '') === 'cancelled' ? 'selected' : '' ?>>Cancelled</option>
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label text-muted small fw-bold text-uppercase">Employee</label>
                    <select aria-label="Employee id" name="employee_id" class="form-select select2-filter">
                        <option value="">All Employees</option>
                        <?php foreach ($users ?? [] as $e): ?>
                        <option value="<?= $e['id'] ?>" <?= ($filter_employee ?? 0) == $e['id'] ? 'selected' : '' ?>><?= htmlspecialchars($e['name'] ?? '') ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-2">
                    <button type="submit" class="btn btn-primary w-100"><i class="fas fa-search me-1"></i>Filter</button>
                </div>
                <?php if (!empty($filter_status) || !empty($filter_employee)): ?>
                <div class="col-md-2">
                    <a href="<?= BASE_URL ?>/admin/salary/payments" class="btn btn-light border w-100">Clear</a>
                </div>
                <?php endif; ?>
            </form>
        </div>
    </div>

    <!-- Payments Table -->
    <div class="card shadow mb-4">
        <div class="card-body">
            <?php if (!empty($payments)): ?>
            <!-- Mobile-only card filter (DataTables search is desktop-gated on this page) -->
            <div class="aps-msearch">
                <label class="visually-hidden" for="payMobileSearch">Search payments</label>
                <div class="input-group">
                    <span class="input-group-text"><i class="fas fa-search"></i></span>
                    <input type="search" id="payMobileSearch" class="form-control aps-msearch-input" placeholder="Search employee, ID, month, status..." autocomplete="off">
                </div>
                <div class="aps-msearch-count small text-muted mt-1" aria-live="polite"></div>
                <div class="aps-msearch-empty alert alert-secondary mt-2 mb-0 py-2 d-none" role="status">
                    No matching payments. <button type="button" class="btn btn-link p-0 align-baseline aps-msearch-clear">Clear search</button>
                </div>
            </div>
            <?php endif; ?>
            <div class="table-responsive">
                <table class="table table-bordered table-hover w-100 aps-mcards" id="paymentsTable">
                    <thead class="table-light">
                        <tr>
                            <th scope="col">Payment ID</th>
                            <th scope="col">Employee</th>
                            <th scope="col">Month/Year</th>
                            <th scope="col" class="text-success">Gross Amount</th>
                            <th scope="col" class="text-danger">Deductions</th>
                            <th scope="col" class="text-primary">Net Amount</th>
                            <th scope="col">Date</th>
                            <th scope="col">Method</th>
                            <th scope="col">Status</th>
                            <th scope="col">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!empty($payments)): ?>
                            <?php foreach ($payments as $p): ?>
                            <tr>
                                <td data-label="Payment ID" data-order="<?= (int)($p['id'] ?? 0) ?>">#<?= $p['id'] ?></td>
                                <td data-label="Employee">
                                    <div class="d-flex align-items-center">
                                        <div class="avatar bg-info text-white rounded-circle me-2 d-flex align-items-center justify-content-center">
                                            <?= strtoupper(substr(htmlspecialchars($p['employee_name'] ?? 'E'), 0, 1)) ?>
                                        </div>
                                        <strong><?= htmlspecialchars($p['employee_name'] ?? '') ?></strong>
                                    </div>
                                </td>
                                <td data-label="Month/Year" data-order="<?= sprintf('%04d-%02d', (int)($p['payment_year'] ?? 0), (int)($p['payment_month'] ?? 0)) ?>">
                                    <?php
                                        $monthName = date('F', mktime(0, 0, 0, $p['payment_month'] ?? 1, 10));
                                        echo $monthName . ' ' . ($p['payment_year'] ?? '');
                                    ?>
                                </td>
                                <td data-label="Gross Amount" data-order="<?= (float)($p['gross_amount'] ?? 0) ?>">₹<?= number_format($p['gross_amount'] ?? 0, 2) ?></td>
                                <td data-label="Deductions" data-order="<?= (float)($p['deduction_amount'] ?? 0) ?>" class="text-danger">₹<?= number_format($p['deduction_amount'] ?? 0, 2) ?></td>
                                <td data-label="Net Amount" data-order="<?= (float)($p['net_amount'] ?? 0) ?>" class="text-primary fw-bold">₹<?= number_format($p['net_amount'] ?? 0, 2) ?></td>
                                <td data-label="Date" data-order="<?= date('Y-m-d', strtotime($p['payment_date'] ?? 'now')) ?>"><?= date('d M Y', strtotime($p['payment_date'] ?? 'now')) ?></td>
                                <td data-label="Method">
                                    <span class="badge bg-light text-dark border">
                                        <?= ucwords(str_replace('_',' ', $p['payment_method'] ?? 'bank_transfer')) ?>
                                    </span>
                                    <?php if(!empty($p['transaction_id'])): ?>
                                        <div class="small text-muted mt-1">Txn: <?= htmlspecialchars($p['transaction_id'] ?? '') ?></div>
                                    <?php endif; ?>
                                </td>
                                <td data-label="Status">
                                    <?php
                                        $statusClass = match($p['payment_status'] ?? 'pending') {
                                            'paid' => 'success',
                                            'pending' => 'warning',
                                            'cancelled' => 'danger',
                                            default => 'secondary'
                                        };
                                    ?>
                                    <span class="badge bg-<?= $statusClass ?>-subtle text-<?= $statusClass ?> border border-<?= $statusClass ?>-subtle rounded-pill px-3">
                                        <?= ucfirst($p['payment_status'] ?? 'pending') ?>
                                    </span>
                                </td>
                                <td data-label="Actions">
                                    <a href="<?= BASE_URL ?>/admin/salary/payments/view/<?= $p['id'] ?>" class="btn btn-sm btn-outline-info" title="View Details">
                                        <i class="fas fa-eye"></i> View
                                    </a>
                                    <?php if (($p['payment_status'] ?? '') === 'pending' || ($p['payment_status'] ?? '') === 'processed'): ?>
                                    <form method="post" action="<?= BASE_URL ?>/admin/salary/payments/mark-paid/<?= $p['id'] ?>" class="d-inline" onsubmit="return confirm('Mark payment #<?= $p['id'] ?> as paid?');">
                                        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token'] ?? '', ENT_QUOTES, 'UTF-8'); ?>">
                                        <button type="submit" class="btn btn-sm btn-success" title="Mark as Paid"><i class="fas fa-check"></i></button>
                                    </form>
                                    <form method="post" action="<?= BASE_URL ?>/admin/salary/payments/cancel/<?= $p['id'] ?>" class="d-inline" onsubmit="return confirm('Cancel payment #<?= $p['id'] ?>?');">
                                        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token'] ?? '', ENT_QUOTES, 'UTF-8'); ?>">
                                        <button type="submit" class="btn btn-sm btn-outline-danger" title="Cancel Payment"><i class="fas fa-times"></i></button>
                                    </form>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="10" class="text-center py-5 text-muted">
                                    <i class="fas fa-money-check-alt fa-2x mb-2 d-block"></i>
                                    <div>No payments found for the selected criteria.</div>
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Bulk Process Modal -->
<div class="modal fade" id="bulkModal" tabindex="-1" aria-labelledby="bulkModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content border-0 shadow">
            <form method="post" action="<?= BASE_URL ?>/admin/salary/payments/bulk">
                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token'] ?? '', ENT_QUOTES, 'UTF-8'); ?>">
                
                <div class="modal-header bg-primary text-white border-0">
                    <h5 class="modal-title" id="bulkModalLabel"><i class="fas fa-layer-group me-2"></i>Bulk Process Salaries</h5>
                    <button type="button" class="btn-close btn-close-white shadow-none" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                
                <div class="modal-body p-4 bg-light">
                    <div class="alert alert-info border-info-subtle bg-info-subtle text-info-emphasis">
                        <i class="fas fa-info-circle me-2"></i> This will automatically generate pending payment records for all employees who have an <strong>Active Salary Structure</strong>, but haven't been paid for the selected month.
                    </div>
                    
                    <div class="row mt-4">
                        <div class="col-md-6 mb-3">
                            <label class="form-label text-muted small text-uppercase fw-bold">Salary Month</label>
                            <select aria-label="Month" name="month" class="form-select form-select-lg" required>
                                <?php for ($m=1;$m<=12;$m++): ?>
                                <option value="<?= $m ?>" <?= $m==date('n')?'selected':'' ?>><?= date('F', mktime(0,0,0,$m,1)) ?></option>
                                <?php endfor; ?>
                            </select>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label text-muted small text-uppercase fw-bold">Salary Year</label>
                            <select aria-label="Year" name="year" class="form-select form-select-lg" required>
                                <?php for ($y=date('Y')-1;$y<=date('Y')+1;$y++): ?>
                                <option value="<?= $y ?>" <?= $y==date('Y')?'selected':'' ?>><?= $y ?></option>
                                <?php endfor; ?>
                            </select>
                        </div>
                    </div>
                </div>
                
                <div class="modal-footer border-0 p-3 bg-white">
                    <button type="button" class="btn btn-light px-4" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary px-4"><i class="fas fa-play me-2"></i>Generate Payments</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Mobile card filter + desktop DataTables lazy loader (plugin is not in the admin layout) -->
<script>
// Mobile card filter: vanilla JS (no jQuery dependency), hides/shows tbody rows by text.
(function () {
    var input = document.getElementById('payMobileSearch');
    var table = document.getElementById('paymentsTable');
    if (!input || !table || !table.tBodies.length) return;
    var wrap = input.closest('.aps-msearch');
    var countEl = wrap.querySelector('.aps-msearch-count');
    var emptyEl = wrap.querySelector('.aps-msearch-empty');
    var clearBtn = wrap.querySelector('.aps-msearch-clear');
    var rows = Array.prototype.filter.call(table.tBodies[0].rows, function (r) {
        return !r.querySelector('td[colspan]');
    });
    function apply() {
        var q = input.value.trim().toLowerCase();
        var visible = 0;
        rows.forEach(function (r) {
            var show = !q || r.textContent.toLowerCase().indexOf(q) > -1;
            r.style.display = show ? '' : 'none';
            if (show) visible++;
        });
        countEl.textContent = q ? (visible + ' of ' + rows.length + ' shown') : '';
        emptyEl.classList.toggle('d-none', !(q && visible === 0));
    }
    input.addEventListener('input', apply);
    if (clearBtn) clearBtn.addEventListener('click', function () { input.value = ''; apply(); input.focus(); });
    var mq = window.matchMedia('(min-width: 769px)');
    var onMqChange = function (e) { if (e.matches) { input.value = ''; apply(); } };
    if (mq.addEventListener) mq.addEventListener('change', onMqChange);
})();

var apsInitPaymentsDataTable = function () {
    // Desktop only: on mobile the table renders as stacked cards (.aps-mcards)
    // with the vanilla filter above, and no DataTables asset is loaded at all.
    // Fail soft to the plain table if the files ever go missing.
    if (!window.matchMedia('(min-width: 769px)').matches || !window.jQuery || !document.querySelector('#paymentsTable')) return;
    // Only the designed empty-state colspan row present: DataTables cannot
    // index colspan rows (throws), and the plain table shows it best anyway.
    // (Payments with rows are unaffected; the guard only fires when empty.)
    var payTbody = document.querySelector('#paymentsTable tbody');
    if (payTbody && payTbody.rows.length && !Array.prototype.some.call(payTbody.rows, function (r) { return !r.querySelector('td[colspan]'); })) return;
    var initTable = function () {
        if (window.$.fn.DataTable.isDataTable('#paymentsTable')) return;
        window.$('#paymentsTable').DataTable({
            pageLength: 25,
            order: [[0, 'desc']],
            language: {
                search: "_INPUT_",
                searchPlaceholder: "Search payments...",
                emptyTable: "No payments found for the selected criteria."
            }
        });
    };
    if (window.$.fn && window.$.fn.DataTable) { initTable(); return; }
    if (document.getElementById('apsDataTablesJs')) return; // lazy load already in flight
    var s = document.createElement('script');
    s.id = 'apsDataTablesJs';
    s.src = <?= json_encode(BASE_URL . '/assets/plugins/datatables/jquery.dataTables.min.js') ?>;
    s.onload = function () {
        if (document.getElementById('apsDataTablesBs5')) return;
        var s2 = document.createElement('script');
        s2.id = 'apsDataTablesBs5';
        s2.src = <?= json_encode(BASE_URL . '/assets/plugins/datatables/dataTables.bootstrap5.min.js') ?>;
        s2.onload = initTable;
        s2.onerror = function () { s2.remove(); console.warn('DataTables bootstrap5 integration failed to load; plain table kept.'); };
        document.head.appendChild(s2);
    };
    s.onerror = function () { s.remove(); console.warn('DataTables failed to load; plain table kept.'); };
    document.head.appendChild(s);
};
// Run on window load normally; if this script executes after load already
// fired (layout AJAX re-injection path), run immediately instead of never.
if (document.readyState === 'complete') { apsInitPaymentsDataTable(); }
else { window.addEventListener('load', apsInitPaymentsDataTable); }
</script>

<!-- Scripts -->
<script>
document.addEventListener('DOMContentLoaded', function() {
    // Initialize Select2 (plugin is not in the admin layout, so lazy-load
    // it here; the native <select> keeps working if it ever fails)
    var initPaySelect2 = function () {
        $('.select2-filter').select2({
            theme: 'bootstrap-5',
            width: '100%'
        });
    };
    if (window.$ && $.fn.select2) { initPaySelect2(); }
    else if (!document.getElementById('apsSelect2Js')) {
        var paySelect2Script = document.createElement('script');
        paySelect2Script.id = 'apsSelect2Js';
        paySelect2Script.src = <?= json_encode(BASE_URL . '/assets/plugins/select2/select2.min.js') ?>;
        paySelect2Script.onload = initPaySelect2;
        paySelect2Script.onerror = function () { paySelect2Script.remove(); console.warn('Select2 failed to load; native dropdown kept.'); };
        document.head.appendChild(paySelect2Script);
    }
});
</script>
