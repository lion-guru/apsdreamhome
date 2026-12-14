<?php
/**
 * Onboarding Dashboard
*/

$page_title = $page_title ?? 'Employee Onboarding';
$templates = $templates ?? [];
$stats = $stats ?? [];
$employees = $employees ?? [];
?>

<style nonce="<?= $GLOBALS['csp_nonce'] ?? '' ?>">
.onb-card { border: 1px solid #e2e8f0; border-radius: 12px; transition: all 0.2s; }
.onb-card:hover { border-color: #7c2d12; box-shadow: 0 4px 15px rgba(124,45,18,0.1); transform: translateY(-2px); }
.onb-progress { height: 8px; border-radius: 4px; background: #e2e8f0; overflow: hidden; }
.onb-progress-fill { height: 100%; border-radius: 4px; background: linear-gradient(90deg, #7c2d12, #b45309); transition: width 0.5s ease; }
.onb-template-card { border: 1px solid #e2e8f0; border-radius: 10px; transition: all 0.2s; cursor: pointer; }
.onb-template-card:hover { border-color: #7c2d12; box-shadow: 0 4px 15px rgba(124,45,18,0.1); }
</style>
<!-- DataTables (desktop only init below; CSS is inert for mobile card-view) -->
<link rel="stylesheet" media="(min-width: 769px)" href="<?= BASE_URL ?>/assets/plugins/datatables/dataTables.bootstrap5.min.css">

<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h4 class="mb-1 fw-bold"><i class="fas fa-user-plus me-2 text-primary"></i>Employee Onboarding</h4>
            <p class="text-muted mb-0 small">Manage employee onboarding workflows and track progress</p>
        </div>
        <a href="<?= BASE_URL ?>/admin/onboarding/create-template" class="btn btn-primary">
            <i class="fas fa-plus me-1"></i> Create Template
        </a>
    </div>

    <!-- Stats Cards -->
    <div class="row g-3 mb-4">
        <div class="col-6 col-md-3">
            <div class="card stat-card border-0 shadow-sm bg-primary text-white">
                <div class="card-body text-center">
                    <div class="fw-bold fs-3"><?= $stats['total_items'] ?? 0 ?></div>
                    <div class="text-white-50 small">Total Checklist Items</div>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card stat-card border-0 shadow-sm bg-success text-white">
                <div class="card-body text-center">
                    <div class="fw-bold fs-4"><?= $stats['completed'] ?? 0 ?></div>
                    <div class="text-white-50 small">Completed</div>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card stat-card border-0 shadow-sm bg-warning text-white">
                <div class="card-body text-center">
                    <div class="fw-bold fs-4"><?= $stats['in_progress'] ?? 0 ?></div>
                    <div class="text-white-50 small">In Progress</div>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card stat-card border-0 shadow-sm bg-info text-white">
                <div class="card-body text-center">
                    <div class="fw-bold fs-4"><?= $stats['pending'] ?? 0 ?></div>
                    <div class="text-white-50 small">Pending</div>
                </div>
            </div>
        </div>
    </div>

    <!-- Templates -->
    <div class="card shadow-sm border-0 mb-4">
        <div class="card-header bg-white d-flex justify-content-between align-items-center">
            <h5 class="mb-0 fw-semibold"><i class="fas fa-file-alt me-2"></i>Onboarding Templates</h5>
            <a href="<?= BASE_URL ?>/admin/onboarding/create-template" class="btn btn-sm btn-primary">
                <i class="fas fa-plus me-1"></i> New Template
            </a>
        </div>
        <div class="card-body">
            <?php if (empty($templates)): ?>
            <div class="text-center py-5">
                <i class="fas fa-file-alt fa-3x text-muted mb-3"></i>
                <h5 class="text-muted">No Templates Yet</h5>
                <p class="text-muted small mb-3">Create your first onboarding template to get started</p>
                <a href="<?= BASE_URL ?>/admin/onboarding/create-template" class="btn btn-primary">
                    <i class="fas fa-plus me-1"></i> Create Template
                </a>
            </div>
            <?php else: ?>
            <div class="row g-3">
                <?php foreach ($templates as $t): ?>
                <div class="col-md-6 col-lg-4">
                    <div class="onb-template-card card h-100">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-start mb-2">
                                <h6 class="mb-1 fw-semibold"><?= htmlspecialchars($t['name']) ?></div>
                                <span class="badge bg-primary"><?= $t['item_count'] ?? 0 ?> items</span>
                            </div>
                            <p class="text-muted small mb-3"><?= htmlspecialchars($t['description'] ?? 'No description') ?></p>
                            <div class="d-flex gap-2">
                                <a href="<?= BASE_URL ?>/admin/onboarding/template/<?= $t['id'] ?>" class="btn btn-sm btn-outline-primary flex-fill">
                                    <i class="fas fa-edit me-1"></i> Edit
                                </a>
                                <form method="POST" action="<?= BASE_URL ?>/admin/onboarding/template/<?= $t['id'] ?>/delete" class="d-inline" onsubmit="return confirm('Delete this template?')">
                                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'] ?? '') ?>">
                                    <button type="submit" class="btn btn-sm btn-outline-danger flex-fill" title="Delete">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Employee Onboarding Status -->
    <div class="card shadow-sm border-0">
        <div class="card-header bg-white d-flex justify-content-between align-items-center">
            <h5 class="mb-0 fw-semibold"><i class="fas fa-users me-2"></i>Employee Onboarding Status</h5>
            <a href="<?= BASE_URL ?>/admin/onboarding/assign" class="btn btn-sm btn-outline-primary">
                <i class="fas fa-plus me-1"></i> Assign Template
            </a>
        </div>
        <div class="card-body p-0">
            <?php if (!empty($employees)): ?>
            <!-- Mobile-only card filter (DataTables search is desktop-gated on this page) -->
            <div class="aps-msearch px-3 pt-3">
                <label class="visually-hidden" for="onbMobileSearch">Search employees</label>
                <div class="input-group">
                    <span class="input-group-text"><i class="fas fa-search"></i></span>
                    <input type="search" id="onbMobileSearch" class="form-control aps-msearch-input" placeholder="Search employee, department, status..." autocomplete="off">
                </div>
                <div class="aps-msearch-count small text-muted mt-1" aria-live="polite"></div>
                <div class="aps-msearch-empty alert alert-secondary mt-2 mb-0 py-2 d-none" role="status">
                    No matching employees. <button type="button" class="btn btn-link p-0 align-baseline aps-msearch-clear">Clear search</button>
                </div>
            </div>
            <?php endif; ?>
            <div class="table-responsive">
                <table class="table table-hover mb-0 aps-mcards" id="onboardingTable">
                    <thead class="table-light">
                        <tr>
                            <th scope="col">Employee</th>
                            <th scope="col">Department</th>
                            <th scope="col">Progress</th>
                            <th scope="col">Status</th>
                            <th scope="col">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($employees as $emp): 
                            $progress = $emp['total_items'] > 0 ? round(($emp['completed_items'] / $emp['total_items']) * 100) : 0;
                            $statusClass = $emp['completed_items'] == $emp['total_items'] && $emp['total_items'] > 0 ? 'success' : ($emp['total_items'] > 0 ? 'warning' : 'secondary');
                        ?>
                        <tr>
                            <td data-label="Employee">
                                <div class="fw-semibold"><?= htmlspecialchars($emp['name']) ?></div>
                                <small class="text-muted"><?= htmlspecialchars($emp['employee_code']) ?></small>
                            </td>
                            <td data-label="Department"><?= htmlspecialchars($emp['department'] ?? 'N/A') ?></td>
                            <td data-label="Progress">
                                <div class="progress" style="height: 8px;">
                                    <div class="progress-bar bg-<?= $progress === 100 ? 'success' : 'primary' ?>" style="width: <?= $progress ?>%"></div>
                                </div>
                                <small class="text-muted"><?= $progress ?>% (<?= $emp['completed_items'] ?>/<?= $emp['total_items'] ?>)</small>
                            </td>
                            <td data-label="Status">
                                <span class="badge bg-<?= $statusClass ?>"><?= 
                                    $progress === 100 ? 'Complete' : ($progress > 0 ? 'In Progress' : 'Not Started') 
                                ?></span>
                            </td>
                            <td data-label="Actions">
                                <a href="<?= BASE_URL ?>/admin/onboarding/assign/<?= $emp['id'] ?>" class="btn btn-sm btn-outline-primary">
                                    <i class="fas fa-eye me-1"></i> View
                                </a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                        <?php if (empty($employees)): ?>
                        <tr>
                            <td colspan="5" class="text-center py-5 text-muted">
                                <i class="fas fa-user-plus fa-2x mb-2"></i>
                                <div>No active employees found</div>
                            </td>
                        </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<script nonce="<?= $GLOBALS['csp_nonce'] ?? '' ?>">
// Mobile card filter: vanilla JS (no jQuery dependency), hides/shows tbody
// rows by text. The empty-state colspan row is excluded. Resizing back to
// desktop clears the filter so no row stays hidden under DataTables.
(function () {
    var input = document.getElementById('onbMobileSearch');
    var table = document.getElementById('onboardingTable');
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
// DataTables initialization if needed. jQuery loads AFTER view content
// (layouts/admin.php line ~955), so defer to the load event, not document.ready.
var apsInitOnboardingDataTable = function () {
    // Desktop only: on mobile the table renders as stacked cards (.aps-mcards)
    // with the vanilla filter above, and no DataTables asset is loaded at all.
    // The plugin JS is not part of the admin layout, so load it lazily here
    // (jQuery is guaranteed present by window-load time) and fail soft to the
    // plain table if the files ever go missing.
    if (!window.matchMedia('(min-width: 769px)').matches || !window.jQuery || !document.querySelector('#onboardingTable')) return;
    // Only the designed empty-state colspan row present: DataTables cannot
    // index colspan rows (throws), and the plain table shows it best anyway.
    var onbTbody = document.querySelector('#onboardingTable tbody');
    if (onbTbody && onbTbody.rows.length && !Array.prototype.some.call(onbTbody.rows, function (r) { return !r.querySelector('td[colspan]'); })) return;
    var initTable = function () {
        if (window.$.fn.DataTable.isDataTable('#onboardingTable')) return;
        window.$('#onboardingTable').DataTable({
            pageLength: 10,
            order: [[3, 'asc']],
            columnDefs: [{ orderable: false, targets: [4] }]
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
if (document.readyState === 'complete') { apsInitOnboardingDataTable(); }
else { window.addEventListener('load', apsInitOnboardingDataTable); }
</script>