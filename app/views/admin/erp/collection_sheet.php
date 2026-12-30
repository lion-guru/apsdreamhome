<?php
/** @var string $month */
/** @var array $rows */
/** @var array $summary */
$month = $month ?? date('Y-m');
$rows = $rows ?? [];
$summary = $summary ?? ['due' => 0, 'collected' => 0, 'outstanding' => 0, 'count' => 0, 'rate' => 0];
$base = defined('BASE_URL') ? BASE_URL : '';
?>
<div class="container-fluid py-4">
    <input type="hidden" id="erpCsrfToken" value="<?= htmlspecialchars($_SESSION['csrf_token'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
    <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
        <h4 class="mb-0"><i class="fas fa-file-invoice-dollar me-2"></i>Monthly Collection Sheet</h4>
        <div class="d-flex gap-2 align-items-center">
            <form method="GET" action="<?= BASE_URL ?>/admin/erp/collection-sheet" class="d-flex gap-2">
                <input aria-label="Month" type="month" name="month" class="form-control form-control-sm" value="<?= htmlspecialchars($month) ?>">
                <button type="submit" class="btn btn-sm btn-primary">View</button>
            </form>
            <a href="<?= BASE_URL ?>/admin/erp/collection-sheet.csv?month=<?= htmlspecialchars($month) ?>" class="btn btn-sm btn-success"><i class="fas fa-download me-1"></i>Export CSV</a>
        </div>
    </div>

    <div class="row g-3 mb-4">
        <div class="col">
            <div class="card h-100"><div class="card-body text-center">
                <h3>Rs.<?= number_format((float)$summary['due']) ?></h3>
                <small class="text-muted">Due in <?= htmlspecialchars(date('M Y', strtotime($month . '-01'))) ?> (<?= (int)$summary['count'] ?> EMIs)</small>
            </div></div>
        </div>
        <div class="col">
            <div class="card h-100"><div class="card-body text-center">
                <h3 class="text-success">Rs.<?= number_format((float)$summary['collected']) ?></h3>
                <small class="text-muted">Collected (<?= (float)$summary['rate'] ?>%)</small>
            </div></div>
        </div>
        <div class="col">
            <div class="card h-100"><div class="card-body text-center">
                <h3 class="text-danger">Rs.<?= number_format((float)$summary['outstanding']) ?></h3>
                <small class="text-muted">Still in market</small>
            </div></div>
        </div>
    </div>
    <div class="progress mb-4" style="height: 10px;">
        <div class="progress-bar bg-success" role="progressbar" style="width: <?= (float)$summary['rate'] ?>%"><?= (float)$summary['rate'] ?>%</div>
    </div>

    <div class="card border-0 shadow-sm">
        <div class="card-body p-0">
            <?php if (empty($rows)): ?>
                <div class="text-center py-5 text-muted"><i class="fas fa-inbox fa-3x mb-3"></i><p>No EMIs due in this month.</p></div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead class="table-light">
                            <tr><th scope="col">#</th><th scope="col">Booking</th><th scope="col">Plot</th><th scope="col">Customer</th><th scope="col">Due Date</th><th scope="col" class="text-end">Due</th><th scope="col" class="text-end">Paid</th><th scope="col" class="text-end">Outstanding</th><th scope="col">Status</th><th scope="col">Action</th></tr>
                        </thead>
                        <tbody>
                            <?php $sr = 0; foreach ($rows as $r): $sr++;
                                $out = max(0, (float)($r['amount'] ?? 0) - (float)($r['paid_amount'] ?? 0));
                                $status = strtolower((string)($r['status'] ?? ''));
                                $statusClass = match ($status) {
                                    'paid' => 'success',
                                    'overdue' => 'danger',
                                    'partial' => 'info',
                                    'pending' => 'warning',
                                    default => 'secondary',
                                };
                            ?>
                            <tr>
                                <td><?= $sr ?><br><small class="text-muted">EMI #<?= (int)($r['installment_no'] ?? 0) ?></small></td>
                                <td><?= htmlspecialchars($r['booking_number'] ?? '-') ?></td>
                                <td><?= htmlspecialchars($r['plot_number'] ?? '-') ?> <small class="text-muted"><?= htmlspecialchars($r['colony_name'] ?? '') ?></small></td>
                                <td><?= htmlspecialchars($r['customer_name'] ?? '-') ?><br><small class="text-muted"><?= htmlspecialchars($r['customer_phone'] ?? '') ?></small></td>
                                <td><?= htmlspecialchars(substr((string)($r['due_date'] ?? ''), 0, 10)) ?></td>
                                <td class="text-end">Rs.<?= number_format((float)($r['amount'] ?? 0)) ?></td>
                                <td class="text-end text-success">Rs.<?= number_format((float)($r['paid_amount'] ?? 0)) ?></td>
                                <td class="text-end <?= $out > 0 ? 'text-danger fw-bold' : '' ?>">Rs.<?= number_format($out) ?></td>
                                <td><span class="badge bg-<?= ($r['status'] ?? '') === 'paid' ? 'success' : 'warning' ?>"><?= htmlspecialchars($r['status'] ?? '') ?></span></td>
                                <td>
                                    <?php if ($out > 0 && (($r['status'] ?? '') !== 'paid')): ?>
                                    <button type="button" class="btn btn-sm btn-outline-success erp-remind-btn" data-schedule-id="<?= (int)($r['schedule_id'] ?? 0) ?>"><i class="fas fa-paper-plane me-1"></i>WhatsApp</button>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>
<script>
document.addEventListener('DOMContentLoaded', function() {
    var csrf = document.getElementById('erpCsrfToken');
    document.querySelectorAll('.erp-remind-btn').forEach(function(btn) {
        btn.addEventListener('click', function() {
            var sid = btn.getAttribute('data-schedule-id');
            if (!sid || sid === '0') return;
            if (!window.confirm('Send WhatsApp EMI reminder to this customer?')) return;
            btn.disabled = true;
            var fd = new FormData();
            fd.append('schedule_id', sid);
            if (csrf) fd.append('csrf_token', csrf.value);
            fetch('<?= BASE_URL ?>/admin/erp/send-emi-reminder', { method: 'POST', body: fd, credentials: 'same-origin' })
                .then(function(r) { return r.json(); })
                .then(function(res) {
                    if (res && res.success && res.whatsapp_url) {
                        var a = document.createElement('a');
                        a.href = res.whatsapp_url;
                        a.target = '_blank';
                        a.rel = 'noopener';
                        a.className = 'btn btn-sm btn-success';
                        a.title = res.api_status || '';
                        a.innerHTML = '<i class="fas fa-paper-plane me-1"></i>Open chat';
                        btn.replaceWith(a);
                    } else {
                        btn.disabled = false;
                        window.alert('Reminder failed: ' + ((res && res.error) ? res.error : 'unknown error'));
                    }
                })
                .catch(function() { btn.disabled = false; window.alert('Reminder request failed. Please try again.'); });
        });
    });
});
</script>
