<!-- DataTables (desktop only init below; CSS is inert for mobile card-view) -->
<link rel="stylesheet" media="(min-width: 769px)" href="<?= BASE_URL ?>/assets/plugins/datatables/dataTables.bootstrap5.min.css">
<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1 class="h3 mb-0 text-gray-800"><i class="fas fa-chart-line text-primary me-2"></i>Attendance Report</h1>
        <a href="<?= BASE_URL ?>/admin/hr/attendance" class="btn btn-outline-secondary shadow-sm">
            <i class="fas fa-arrow-left me-1"></i> Back to Roster
        </a>
    </div>

    <!-- Filters -->
    <div class="card shadow mb-4">
        <div class="card-header py-3 bg-white">
            <h6 class="m-0 font-weight-bold text-primary"><i class="fas fa-calendar-alt me-2"></i>Select Period</h6>
        </div>
        <div class="card-body">
            <form method="GET" class="row g-3 align-items-end">
    <?php echo CSRFProtection::csrfField(); ?>
                <div class="col-md-4">
                    <label class="form-label text-muted small fw-bold text-uppercase">Month</label>
                    <select aria-label="Month" name="month" class="form-select">
                        <?php for ($m = 1; $m <= 12; $m++): ?>
                            <option value="<?= str_pad($m, 2, '0', STR_PAD_LEFT) ?>" <?= ($month ?? date('m')) === str_pad($m, 2, '0', STR_PAD_LEFT) ? 'selected' : '' ?>>
                                <?= date('F', mktime(0, 0, 0, $m, 1)) ?>
                            </option>
                        <?php endfor; ?>
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label text-muted small fw-bold text-uppercase">Year</label>
                    <select aria-label="Year" name="year" class="form-select">
                        <?php for ($y = date('Y') - 2; $y <= date('Y') + 1; $y++): ?>
                            <option value="<?= $y ?>" <?= ($year ?? date('Y')) == $y ? 'selected' : '' ?>><?= $y ?></option>
                        <?php endfor; ?>
                    </select>
                </div>
                <div class="col-md-4">
                    <button type="submit" class="btn btn-primary w-100 shadow-sm"><i class="fas fa-sync-alt me-2"></i>Generate Report</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Report Table -->
    <div class="card shadow mb-4 border-bottom-primary">
        <div class="card-header py-3 bg-white d-flex align-items-center justify-content-between">
            <h6 class="m-0 font-weight-bold text-primary">
                <i class="fas fa-table me-2"></i> Report for <?= date('F Y', mktime(0, 0, 0, $month ?? 1, 1, $year ?? date('Y'))) ?>
            </h6>
            <button class="btn btn-sm btn-outline-primary" onclick="window.print()">
                <i class="fas fa-print me-1"></i> Print
            </button>
        </div>
        <div class="card-body p-0">
            <?php if (!empty($report ?? [])): ?>
            <!-- Mobile-only card filter (DataTables search is desktop-gated on this page) -->
            <div class="aps-msearch px-3 pt-3">
                <label class="visually-hidden" for="attMobileSearch">Search attendance report</label>
                <div class="input-group">
                    <span class="input-group-text"><i class="fas fa-search"></i></span>
                    <input type="search" id="attMobileSearch" class="form-control aps-msearch-input" placeholder="Search employee..." autocomplete="off">
                </div>
                <div class="aps-msearch-count small text-muted mt-1" aria-live="polite"></div>
                <div class="aps-msearch-empty alert alert-secondary mt-2 mb-0 py-2 d-none" role="status">
                    No matching employees. <button type="button" class="btn btn-link p-0 align-baseline aps-msearch-clear">Clear search</button>
                </div>
            </div>
            <?php endif; ?>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0 aps-mcards" id="reportTable">
                    <thead class="table-light">
                        <tr>
                            <th scope="col" class="ps-4">Employee</th>
                            <th scope="col" class="text-center text-success"><i class="fas fa-check-circle me-1"></i> Present</th>
                            <th scope="col" class="text-center text-danger"><i class="fas fa-times-circle me-1"></i> Absent</th>
                            <th scope="col" class="text-center text-warning"><i class="fas fa-adjust me-1"></i> Half Day</th>
                            <th scope="col" class="text-center text-info"><i class="fas fa-plane-departure me-1"></i> Leave</th>
                            <th scope="col" class="text-center text-secondary"><i class="fas fa-calendar-day me-1"></i> Holiday</th>
                            <th scope="col" class="text-center">Total Days</th>
                            <th scope="col" >Attendance Rate</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($report ?? [])): ?>
                            <tr><td colspan="8" class="text-center text-muted py-5"><i class="fas fa-folder-open fa-3x d-block mb-3 text-gray-300" aria-hidden="true"></i>No attendance data for this period.</td></tr>
                        <?php else: ?>
                            <?php foreach ($report ?? [] as $r): ?>
                                <?php 
                                    $totalPresent = ($r['present'] ?? 0) + ($r['half_day'] ?? 0) * 0.5; 
                                    $rate = ($r['total_days'] ?? 0) > 0 ? round(($totalPresent / ($r['total_days'] ?? 1)) * 100, 1) : 0; 
                                    $rateClass = $rate >= 90 ? 'success' : ($rate >= 75 ? 'warning' : 'danger');
                                ?>
                                <tr>
                                    <td data-label="Employee" class="ps-4 fw-bold text-gray-800">
                                        <div class="d-flex align-items-center">
                                            <div class="avatar bg-light text-primary rounded-circle me-3 d-flex align-items-center justify-content-center border">
                                                <?= strtoupper(substr(htmlspecialchars($r['name'] ?? 'E'), 0, 1)) ?>
                                            </div>
                                            <?= htmlspecialchars($r['name'] ?? '') ?>
                                        </div>
                                    </td>
                                    <td data-label="Present" class="text-center"><span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill px-3 fs-6"><?= (int)($r['present'] ?? 0) ?></span></td>
                                    <td data-label="Absent" class="text-center"><span class="badge bg-danger-subtle text-danger border border-danger-subtle rounded-pill px-3 fs-6"><?= (int)($r['absent'] ?? 0) ?></span></td>
                                    <td data-label="Half Day" class="text-center"><span class="badge bg-warning-subtle text-warning border border-warning-subtle rounded-pill px-3 fs-6"><?= (int)($r['half_day'] ?? 0) ?></span></td>
                                    <td data-label="Leave" class="text-center"><span class="badge bg-info-subtle text-info border border-info-subtle rounded-pill px-3 fs-6"><?= (int)($r['leave_count'] ?? 0) ?></span></td>
                                    <td data-label="Holiday" class="text-center"><span class="badge bg-secondary-subtle text-secondary border border-secondary-subtle rounded-pill px-3 fs-6"><?= (int)($r['holiday'] ?? 0) ?></span></td>
                                    <td data-label="Total Days" class="text-center fw-bold text-gray-700 fs-5"><?= (int)($r['total_days'] ?? 0) ?></td>
                                    <td data-label="Attendance Rate" data-order="<?= (float)$rate ?>" class="pe-4">
                                        <div class="d-flex align-items-center justify-content-between mb-1">
                                            <span class="small font-weight-bold text-<?= $rateClass ?>"><?= $rate ?>%</span>
                                        </div>
                                        <div class="progress">
                                            <div class="progress-bar bg-<?= $rateClass ?>" role="progressbar" aria-valuenow="<?= $rate ?>" aria-valuemin="0" aria-valuemax="100"></div>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<style>
@media print {
    body * {
        visibility: hidden;
    }
    #reportTable, #reportTable * {
        visibility: visible;
    }
    #reportTable {
        position: absolute;
        left: 0;
        top: 0;
    }
    .btn, form, .card-header button {
        display: none !important;
    }
}
</style>

<!-- Mobile card filter + desktop DataTables lazy loader (plugin is not in the admin layout) -->
<script>
// Mobile card filter: vanilla JS (no jQuery dependency), hides/shows tbody rows by text.
(function () {
    var input = document.getElementById('attMobileSearch');
    var table = document.getElementById('reportTable');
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

var apsInitAttendanceDataTable = function () {
    // Desktop only: on mobile the table renders as stacked cards (.aps-mcards)
    // with the vanilla filter above, and no DataTables asset is loaded at all.
    // Fail soft to the plain table if the files ever go missing.
    if (!window.matchMedia('(min-width: 769px)').matches || !window.jQuery || !document.querySelector('#reportTable')) return;
    // Only the designed empty-state colspan row present: DataTables cannot
    // index colspan rows (throws), and the plain table shows it best anyway.
    var attTbody = document.querySelector('#reportTable tbody');
    if (attTbody && attTbody.rows.length && !Array.prototype.some.call(attTbody.rows, function (r) { return !r.querySelector('td[colspan]'); })) return;
    var initTable = function () {
        if (window.$.fn.DataTable.isDataTable('#reportTable')) return;
        window.$('#reportTable').DataTable({
            pageLength: 50,
            order: [[0, 'asc']],
            bInfo: false,
            language: {
                search: "_INPUT_",
                searchPlaceholder: "Search employee..."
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
if (document.readyState === 'complete') { apsInitAttendanceDataTable(); }
else { window.addEventListener('load', apsInitAttendanceDataTable); }
</script>
