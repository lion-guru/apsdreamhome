<!-- DataTables (desktop only init below; CSS is inert for mobile card-view) -->
<link rel="stylesheet" media="(min-width: 769px)" href="<?= BASE_URL ?>/assets/plugins/datatables/dataTables.bootstrap5.min.css">
<!-- Select2 (employee dropdown in the create modal; JS lazy-loaded below after jQuery) -->
<link rel="stylesheet" href="<?= BASE_URL ?>/assets/plugins/select2/select2.min.css">
<link rel="stylesheet" href="<?= BASE_URL ?>/assets/plugins/select2/select2-bootstrap-5-theme.min.css">
<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1 class="h3 mb-0 text-gray-800"><i class="fas fa-layer-group text-primary me-2"></i>Salary Structures</h1>
        <button class="btn btn-primary shadow-sm" data-bs-toggle="modal" data-bs-target="#createModal">
            <i class="fas fa-plus fa-sm text-white-50 me-1"></i> New Structure
        </button>
    </div>

    <?php if (isset($edit_structure)): ?>
    <div class="card shadow mb-4 border-left-warning">
        <div class="card-header py-3 bg-warning text-white d-flex align-items-center">
            <h6 class="m-0 font-weight-bold"><i class="fas fa-edit me-2"></i>Edit Structure #<?= $edit_structure['id'] ?> - <?= htmlspecialchars($edit_structure['employee_name'] ?? '') ?></h6>
        </div>
        <div class="card-body">
            <form method="post" action="<?= BASE_URL ?>/admin/salary/structures/update/<?= $edit_structure['id'] ?>" class="salary-calc-form">
                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token'] ?? '', ENT_QUOTES, 'UTF-8'); ?>">
                
                <h5 class="text-success mb-3 border-bottom pb-2">Earnings</h5>
                <div class="row">
                    <div class="col-md-3 mb-3">
                        <label class="form-label font-weight-bold">Basic Salary <span class="text-danger">*</span></label>
                        <div class="input-group">
                            <span class="input-group-text">₹</span>
                            <input aria-label="Basic salary" type="number" step="0.01" name="basic_salary" class="form-control calc-earning" value="<?= $edit_structure['basic_salary'] ?? 0 ?>" required>
                        </div>
                    </div>
                    <div class="col-md-3 mb-3">
                        <label class="form-label font-weight-bold">HRA</label>
                        <div class="input-group">
                            <span class="input-group-text">₹</span>
                            <input aria-label="Hra" type="number" step="0.01" name="hra" class="form-control calc-earning" value="<?= $edit_structure['hra'] ?? 0 ?>">
                        </div>
                    </div>
                    <div class="col-md-3 mb-3">
                        <label class="form-label font-weight-bold">Conveyance</label>
                        <div class="input-group">
                            <span class="input-group-text">₹</span>
                            <input aria-label="Conveyance" type="number" step="0.01" name="conveyance" class="form-control calc-earning" value="<?= $edit_structure['conveyance'] ?? 0 ?>">
                        </div>
                    </div>
                    <div class="col-md-3 mb-3">
                        <label class="form-label font-weight-bold">Medical Allowance</label>
                        <div class="input-group">
                            <span class="input-group-text">₹</span>
                            <input aria-label="Medical allowance" type="number" step="0.01" name="medical_allowance" class="form-control calc-earning" value="<?= $edit_structure['medical_allowance'] ?? 0 ?>">
                        </div>
                    </div>
                    <div class="col-md-3 mb-3">
                        <label class="form-label font-weight-bold">Special Allowance</label>
                        <div class="input-group">
                            <span class="input-group-text">₹</span>
                            <input aria-label="Special allowance" type="number" step="0.01" name="special_allowance" class="form-control calc-earning" value="<?= $edit_structure['special_allowance'] ?? 0 ?>">
                        </div>
                    </div>
                    <div class="col-md-3 mb-3">
                        <label class="form-label font-weight-bold">Other Allowances</label>
                        <div class="input-group">
                            <span class="input-group-text">₹</span>
                            <input aria-label="Other allowances" type="number" step="0.01" name="other_allowances" class="form-control calc-earning" value="<?= $edit_structure['other_allowances'] ?? 0 ?>">
                        </div>
                    </div>
                </div>

                <h5 class="text-danger mt-4 mb-3 border-bottom pb-2">Deductions</h5>
                <div class="row">
                    <div class="col-md-4 mb-3">
                        <label class="form-label font-weight-bold">Employee PF</label>
                        <div class="input-group">
                            <span class="input-group-text">₹</span>
                            <input aria-label="Pf employee" type="number" step="0.01" name="pf_employee" class="form-control calc-deduction" value="<?= $edit_structure['pf_employee'] ?? 0 ?>">
                        </div>
                    </div>
                    <div class="col-md-4 mb-3">
                        <label class="form-label font-weight-bold">TDS (Tax)</label>
                        <div class="input-group">
                            <span class="input-group-text">₹</span>
                            <input aria-label="Tds" type="number" step="0.01" name="tds" class="form-control calc-deduction" value="<?= $edit_structure['tds'] ?? 0 ?>">
                        </div>
                    </div>
                </div>

                <div class="row mt-4 mb-4 bg-light p-3 rounded">
                    <div class="col-md-4">
                        <h5 class="text-muted">Gross Salary</h5>
                        <h3 class="text-success" id="edit_gross_display">₹<?= number_format($edit_structure['gross_salary'] ?? 0, 2) ?></h3>
                    </div>
                    <div class="col-md-4">
                        <h5 class="text-muted">Total Deductions</h5>
                        <h3 class="text-danger" id="edit_deduction_display">₹<?= number_format($edit_structure['total_deductions'] ?? 0, 2) ?></h3>
                    </div>
                    <div class="col-md-4 border-start">
                        <h5 class="text-muted">Net Payable</h5>
                        <h3 class="text-primary fw-bold" id="edit_net_display">₹<?= number_format($edit_structure['net_salary'] ?? 0, 2) ?></h3>
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-4 mb-3">
                        <label class="form-label font-weight-bold">Effective Date</label>
                        <input aria-label="Effective date" type="date" name="effective_date" class="form-control" value="<?= $edit_structure['effective_date'] ?? date('Y-m-d') ?>">
                    </div>
                    <div class="col-md-4 mb-3">
                        <label class="form-label font-weight-bold">Status</label>
                        <select aria-label="Status" name="status" class="form-select">
                            <option value="active" <?= ($edit_structure['status'] ?? '') === 'active' ? 'selected' : '' ?>>Active</option>
                            <option value="inactive" <?= ($edit_structure['status'] ?? '') === 'inactive' ? 'selected' : '' ?>>Inactive</option>
                        </select>
                    </div>
                </div>
                
                <hr>
                <div class="d-flex justify-content-end">
                    <a href="<?= BASE_URL ?>/admin/salary/structures" class="btn btn-secondary me-2"><i class="fas fa-times me-1"></i>Cancel</a>
                    <button type="submit" class="btn btn-warning"><i class="fas fa-save me-1"></i>Update Structure</button>
                </div>
            </form>
        </div>
    </div>
    <?php endif; ?>

    <div class="card shadow mb-4">
        <div class="card-header py-3 d-flex flex-row align-items-center justify-content-between">
            <h6 class="m-0 font-weight-bold text-primary">Active Employee Structures</h6>
        </div>
        <div class="card-body">
            <?php if (!empty($structures)): ?>
            <!-- Mobile-only card filter (DataTables search is desktop-gated on this page) -->
            <div class="aps-msearch">
                <label class="visually-hidden" for="structMobileSearch">Search structures</label>
                <div class="input-group">
                    <span class="input-group-text"><i class="fas fa-search"></i></span>
                    <input type="search" id="structMobileSearch" class="form-control aps-msearch-input" placeholder="Search employee, ID, status..." autocomplete="off">
                </div>
                <div class="aps-msearch-count small text-muted mt-1" aria-live="polite"></div>
                <div class="aps-msearch-empty alert alert-secondary mt-2 mb-0 py-2 d-none" role="status">
                    No matching structures. <button type="button" class="btn btn-link p-0 align-baseline aps-msearch-clear">Clear search</button>
                </div>
            </div>
            <?php endif; ?>
            <div class="table-responsive">
                <table class="table table-bordered table-hover w-100 aps-mcards" id="structuresTable">
                    <thead class="table-light">
                        <tr>
                            <th scope="col">ID</th>
                            <th scope="col">Employee</th>
                            <th scope="col">Basic</th>
                            <th scope="col">HRA</th>
                            <th scope="col">Conv.</th>
                            <th scope="col">Med+Spl+Oth</th>
                            <th scope="col" class="text-success">Gross</th>
                            <th scope="col" class="text-danger">Deductions</th>
                            <th scope="col" class="text-primary">Net Salary</th>
                            <th scope="col">Effective</th>
                            <th scope="col">Status</th>
                            <th scope="col">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!empty($structures)): ?>
                            <?php foreach ($structures as $s): ?>
                            <tr>
                                <td data-label="ID" data-order="<?= (int)($s['id'] ?? 0) ?>">#<?= $s['id'] ?></td>
                                <td data-label="Employee">
                                    <div class="d-flex align-items-center">
                                        <div class="avatar bg-primary text-white rounded-circle me-2 d-flex align-items-center justify-content-center">
                                            <?= strtoupper(substr(htmlspecialchars($s['employee_name'] ?? 'U'), 0, 1)) ?>
                                        </div>
                                        <div>
                                            <strong><?= htmlspecialchars($s['employee_name'] ?? '') ?></strong>
                                            <div class="small text-muted"><?= htmlspecialchars($s['employee_email'] ?? '') ?></div>
                                        </div>
                                    </div>
                                </td>
                                <td data-label="Basic" data-order="<?= (float)($s['basic_salary'] ?? 0) ?>">₹<?= number_format($s['basic_salary'] ?? 0, 2) ?></td>
                                <td data-label="HRA" data-order="<?= (float)($s['hra'] ?? 0) ?>">₹<?= number_format($s['hra'] ?? 0, 2) ?></td>
                                <td data-label="Conv." data-order="<?= (float)($s['conveyance'] ?? 0) ?>">₹<?= number_format($s['conveyance'] ?? 0, 2) ?></td>
                                <?php
                                    $other_earnings = ($s['medical_allowance'] ?? 0) + ($s['special_allowance'] ?? 0) + ($s['other_allowances'] ?? 0);
                                ?>
                                <td data-label="Med+Spl+Oth" data-order="<?= (float)$other_earnings ?>">₹<?= number_format($other_earnings, 2) ?></td>
                                <td data-label="Gross" data-order="<?= (float)($s['gross_salary'] ?? 0) ?>" class="text-success fw-bold">₹<?= number_format($s['gross_salary'] ?? 0, 2) ?></td>
                                <td data-label="Deductions" data-order="<?= (float)($s['total_deductions'] ?? 0) ?>" class="text-danger fw-bold">₹<?= number_format($s['total_deductions'] ?? 0, 2) ?></td>
                                <td data-label="Net Salary" data-order="<?= (float)($s['net_salary'] ?? 0) ?>" class="text-primary fw-bold">₹<?= number_format($s['net_salary'] ?? 0, 2) ?></td>
                                <td data-label="Effective" data-order="<?= date('Y-m-d', strtotime($s['effective_date'] ?? 'now')) ?>"><?= date('d M Y', strtotime($s['effective_date'] ?? 'now')) ?></td>
                                <td data-label="Status">
                                    <?php if(($s['status'] ?? 'inactive') === 'active'): ?>
                                        <span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill px-3">Active</span>
                                    <?php else: ?>
                                        <span class="badge bg-secondary-subtle text-secondary border border-secondary-subtle rounded-pill px-3">Inactive</span>
                                    <?php endif; ?>
                                </td>
                                <td data-label="Actions">
                                    <a href="<?= BASE_URL ?>/admin/salary/structures/edit/<?= $s['id'] ?>" class="btn btn-sm btn-outline-warning" title="Edit Structure">
                                        <i class="fas fa-edit"></i> Edit
                                    </a>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="12" class="text-center py-5 text-muted">
                                    <i class="fas fa-layer-group fa-2x mb-2 d-block"></i>
                                    <div>No salary structures found.</div>
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Create Modal -->
<div class="modal fade" id="createModal" tabindex="-1" aria-labelledby="createModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-xl">
        <div class="modal-content border-0 shadow-lg">
            <form method="post" action="<?= BASE_URL ?>/admin/salary/structures/store" class="salary-calc-form">
                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token'] ?? '', ENT_QUOTES, 'UTF-8'); ?>">
                
                <div class="modal-header bg-primary text-white border-0">
                    <h5 class="modal-title" id="createModalLabel"><i class="fas fa-plus-circle me-2"></i>New Salary Structure</h5>
                    <button type="button" class="btn-close btn-close-white shadow-none" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                
                <div class="modal-body p-4 bg-light">
                    <div class="card shadow-sm border-0 mb-4">
                        <div class="card-body">
                            <label class="form-label font-weight-bold text-primary">Select Employee <span class="text-danger">*</span></label>
                            <select aria-label="Employee id" name="employee_id" class="form-select select2-modal" required >
                                <option value="">Search and select an employee...</option>
                                <?php foreach ($users ?? [] as $e): ?>
                                <option value="<?= $e['id'] ?>"><?= htmlspecialchars($e['name'] ?? '') ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="card shadow-sm border-0 h-100">
                                <div class="card-header bg-white border-bottom-0 pt-4 pb-0">
                                    <h6 class="m-0 font-weight-bold text-success"><i class="fas fa-arrow-up me-2"></i>Earnings</h6>
                                </div>
                                <div class="card-body">
                                    <div class="mb-3">
                                        <label class="form-label text-muted small text-uppercase fw-bold">Basic Salary <span class="text-danger">*</span></label>
                                        <div class="input-group">
                                            <span class="input-group-text bg-light">₹</span>
                                            <input aria-label="Basic salary" type="number" step="0.01" name="basic_salary" class="form-control form-control-lg calc-earning" value="0" required>
                                        </div>
                                    </div>
                                    <div class="row">
                                        <div class="col-6 mb-3">
                                            <label class="form-label text-muted small text-uppercase fw-bold">HRA</label>
                                            <div class="input-group">
                                                <span class="input-group-text bg-light">₹</span>
                                                <input aria-label="Hra" type="number" step="0.01" name="hra" class="form-control calc-earning" value="0">
                                            </div>
                                        </div>
                                        <div class="col-6 mb-3">
                                            <label class="form-label text-muted small text-uppercase fw-bold">Conveyance</label>
                                            <div class="input-group">
                                                <span class="input-group-text bg-light">₹</span>
                                                <input aria-label="Conveyance" type="number" step="0.01" name="conveyance" class="form-control calc-earning" value="0">
                                            </div>
                                        </div>
                                    </div>
                                    <div class="row">
                                        <div class="col-4 mb-3">
                                            <label class="form-label text-muted small text-uppercase fw-bold">Medical</label>
                                            <div class="input-group input-group-sm">
                                                <span class="input-group-text bg-light">₹</span>
                                                <input aria-label="Medical allowance" type="number" step="0.01" name="medical_allowance" class="form-control calc-earning" value="0">
                                            </div>
                                        </div>
                                        <div class="col-4 mb-3">
                                            <label class="form-label text-muted small text-uppercase fw-bold">Special</label>
                                            <div class="input-group input-group-sm">
                                                <span class="input-group-text bg-light">₹</span>
                                                <input aria-label="Special allowance" type="number" step="0.01" name="special_allowance" class="form-control calc-earning" value="0">
                                            </div>
                                        </div>
                                        <div class="col-4 mb-3">
                                            <label class="form-label text-muted small text-uppercase fw-bold">Other</label>
                                            <div class="input-group input-group-sm">
                                                <span class="input-group-text bg-light">₹</span>
                                                <input aria-label="Other allowances" type="number" step="0.01" name="other_allowances" class="form-control calc-earning" value="0">
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <div class="col-md-6">
                            <div class="card shadow-sm border-0 h-100">
                                <div class="card-header bg-white border-bottom-0 pt-4 pb-0">
                                    <h6 class="m-0 font-weight-bold text-danger"><i class="fas fa-arrow-down me-2"></i>Deductions</h6>
                                </div>
                                <div class="card-body">
                                    <div class="mb-3">
                                        <label class="form-label text-muted small text-uppercase fw-bold">Employee PF</label>
                                        <div class="input-group">
                                            <span class="input-group-text bg-light">₹</span>
                                            <input aria-label="Pf employee" type="number" step="0.01" name="pf_employee" class="form-control calc-deduction" value="0">
                                        </div>
                                    </div>
                                    <div class="mb-4">
                                        <label class="form-label text-muted small text-uppercase fw-bold">TDS (Tax)</label>
                                        <div class="input-group">
                                            <span class="input-group-text bg-light">₹</span>
                                            <input aria-label="Tds" type="number" step="0.01" name="tds" class="form-control calc-deduction" value="0">
                                        </div>
                                    </div>
                                    
                                    <div class="p-3 bg-light rounded border">
                                        <div class="d-flex justify-content-between mb-2">
                                            <span class="text-muted fw-bold">Gross Salary:</span>
                                            <span class="text-success fw-bold" id="create_gross_display">₹0.00</span>
                                        </div>
                                        <div class="d-flex justify-content-between mb-2 border-bottom pb-2">
                                            <span class="text-muted fw-bold">Total Deductions:</span>
                                            <span class="text-danger fw-bold" id="create_deduction_display">₹0.00</span>
                                        </div>
                                        <div class="d-flex justify-content-between pt-2">
                                            <span class="text-primary fw-bold fs-5">Net Payable:</span>
                                            <span class="text-primary fw-bold fs-5" id="create_net_display">₹0.00</span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="card shadow-sm border-0 mt-4">
                        <div class="card-body row">
                            <div class="col-md-6">
                                <label class="form-label text-muted small text-uppercase fw-bold">Effective Date <span class="text-danger">*</span></label>
                                <input aria-label="Effective date" type="date" name="effective_date" class="form-control" value="<?= date('Y-m-d') ?>" required>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="modal-footer border-0 p-4 bg-white">
                    <button type="button" class="btn btn-light px-4" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary px-4 shadow-sm"><i class="fas fa-check-circle me-2"></i>Save Structure</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Mobile card filter + desktop DataTables lazy loader (plugin is not in the admin layout) -->
<script>
// Mobile card filter: vanilla JS (no jQuery dependency), hides/shows tbody rows by text.
(function () {
    var input = document.getElementById('structMobileSearch');
    var table = document.getElementById('structuresTable');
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

var apsInitStructuresDataTable = function () {
    // Desktop only: on mobile the table renders as stacked cards (.aps-mcards)
    // with the vanilla filter above, and no DataTables asset is loaded at all.
    // Fail soft to the plain table if the files ever go missing.
    if (!window.matchMedia('(min-width: 769px)').matches || !window.jQuery || !document.querySelector('#structuresTable')) return;
    // Only the designed empty-state colspan row present: DataTables cannot
    // index colspan rows (throws), and the plain table shows it best anyway.
    var structTbody = document.querySelector('#structuresTable tbody');
    if (structTbody && structTbody.rows.length && !Array.prototype.some.call(structTbody.rows, function (r) { return !r.querySelector('td[colspan]'); })) return;
    var initTable = function () {
        if (window.$.fn.DataTable.isDataTable('#structuresTable')) return;
        window.$('#structuresTable').DataTable({
            pageLength: 25,
            order: [[0, 'desc']],
            language: {
                search: "_INPUT_",
                searchPlaceholder: "Search structures..."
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
if (document.readyState === 'complete') { apsInitStructuresDataTable(); }
else { window.addEventListener('load', apsInitStructuresDataTable); }
</script>

<!-- Select2 & Calculator Initialization -->
<script>
document.addEventListener('DOMContentLoaded', function() {
    // Initialize Select2 in Modal (plugin is not in the admin layout, so
    // lazy-load it here; the native <select> keeps working if it ever fails)
    var initStructSelect2 = function () {
        $('.select2-modal').select2({
            dropdownParent: $('#createModal'),
            theme: 'bootstrap-5'
        });
    };
    if (window.$ && $.fn.select2) { initStructSelect2(); }
    else if (!document.getElementById('apsSelect2Js')) {
        var structSelect2Script = document.createElement('script');
        structSelect2Script.id = 'apsSelect2Js';
        structSelect2Script.src = <?= json_encode(BASE_URL . '/assets/plugins/select2/select2.min.js') ?>;
        structSelect2Script.onload = initStructSelect2;
        structSelect2Script.onerror = function () { structSelect2Script.remove(); console.warn('Select2 failed to load; native dropdown kept.'); };
        document.head.appendChild(structSelect2Script);
    }

    // Live Calculation Logic
    function formatCurrency(num) {
        return '₹' + parseFloat(num).toFixed(2).replace(/\d(?=(\d{3})+\.)/g, '$&,');
    }

    function attachCalculator(formElement, prefix) {
        const earningInputs = formElement.querySelectorAll('.calc-earning');
        const deductionInputs = formElement.querySelectorAll('.calc-deduction');
        const grossDisplay = document.getElementById(`${prefix}_gross_display`);
        const dedDisplay = document.getElementById(`${prefix}_deduction_display`);
        const netDisplay = document.getElementById(`${prefix}_net_display`);

        function calculate() {
            let gross = 0;
            let deds = 0;

            earningInputs.forEach(input => {
                gross += parseFloat(input.value) || 0;
            });

            deductionInputs.forEach(input => {
                deds += parseFloat(input.value) || 0;
            });

            let net = gross - deds;

            if (grossDisplay) grossDisplay.textContent = formatCurrency(gross);
            if (dedDisplay) dedDisplay.textContent = formatCurrency(deds);
            if (netDisplay) netDisplay.textContent = formatCurrency(net);
        }

        earningInputs.forEach(input => input.addEventListener('input', calculate));
        deductionInputs.forEach(input => input.addEventListener('input', calculate));
    }

    // Attach to create modal
    const createForm = document.querySelector('#createModal form');
    if (createForm) attachCalculator(createForm, 'create');

    // Attach to edit form
    const editForm = document.querySelector('form.salary-calc-form:not(#createModal form)');
    if (editForm) attachCalculator(editForm, 'edit');
});
</script>
