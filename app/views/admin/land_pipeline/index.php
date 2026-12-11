<?php
$deals = $deals ?? [];
$counts = $counts ?? [];
$flow = $flow ?? [];
$csrf = htmlspecialchars($_SESSION['csrf_token'] ?? '');
$base = defined('BASE_URL') ? rtrim(BASE_URL, '/') : '';
$money = static fn($v) => '₹' . number_format((float)$v);
$statusCls = ['in_progress' => 'warning text-dark', 'registered' => 'primary', 'mutated' => 'info', 'closed' => 'success', 'cancelled' => 'danger'];
$countBy = [];
foreach ($counts as $c) { $countBy[(string)($c['status'] ?? '')] = (int)($c['c'] ?? 0); }
?>
<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
        <div>
            <h4 class="mb-1"><i class="fas fa-map-marked-alt me-2 text-primary"></i>Land Acquisition Pipeline</h4>
            <p class="text-muted mb-0">Deal flow: <?= htmlspecialchars(implode(' → ', array_map(static fn($s) => ucwords(str_replace('_', ' ', $s)), $flow))) ?>. Advance moves one guarded step.</p>
        </div>
        <div class="d-flex gap-1 flex-wrap">
            <?php foreach ($flow as $s): ?>
                <span class="badge bg-<?= $statusCls[$s] ?? 'secondary' ?>"><?= htmlspecialchars(ucwords(str_replace('_', ' ', $s))) ?>: <?= $countBy[$s] ?? 0 ?></span>
            <?php endforeach; ?>
        </div>
    </div>

    <div class="card border-0 shadow-sm"><div class="table-responsive">
        <table class="table table-hover align-middle mb-0 aps-mcards">
            <thead><tr><th scope="col">Colony</th><th scope="col">Area (sq.ft.)</th><th scope="col">Consideration</th><th scope="col">Advance / Balance</th><th scope="col">Agreement · Registration</th><th scope="col">Mutation</th><th scope="col">Status</th><th scope="col">Action</th></tr></thead>
            <tbody>
            <?php if (empty($deals)): ?>
                <tr><td colspan="8" class="text-center text-muted py-4">No land deals recorded yet.</td></tr>
            <?php endif; ?>
            <?php foreach ($deals as $d): ?>
                <tr>
                    <td class="fw-semibold" data-label="Colony"><?= htmlspecialchars($d['colony_name'] ?? ('Colony #' . (int)($d['colony_id'] ?? 0))) ?></td>
                    <td data-label="Area (sq.ft.)"><?= htmlspecialchars(number_format((float)($d['acquired_area_sqft'] ?? $d['total_area_sqft'] ?? 0))) ?></td>
                    <td data-label="Consideration"><?= $money($d['total_consideration'] ?? 0) ?></td>
                    <td data-label="Advance / Balance"><small><?= $money($d['advance_paid'] ?? 0) ?> / <?= $money($d['balance_amount'] ?? 0) ?> bal.</small></td>
                    <td data-label="Agreement · Registration"><small><?= htmlspecialchars($d['sale_agreement_number'] ?? '-') ?><br><span class="text-muted"><?= htmlspecialchars($d['registration_number'] ?? '-') ?></span></small></td>
                    <td data-label="Mutation"><span class="badge bg-secondary"><?= htmlspecialchars(str_replace('_', ' ', (string)($d['mutation_status'] ?? '-'))) ?></span></td>
                    <td data-label="Status"><span class="badge bg-<?= $statusCls[strtolower((string)($d['status'] ?? ''))] ?? 'secondary' ?>"><?= htmlspecialchars(str_replace('_', ' ', (string)($d['status'] ?? '-'))) ?></span></td>
                    <td data-label="Action">
                        <?php $idx = array_search((string)($d['status'] ?? ''), $flow, true); if ($idx !== false && $idx < count($flow) - 1): ?>
                        <form method="POST" action="<?= $base ?>/admin/land-pipeline/<?= (int)$d['id'] ?>/advance">
                            <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
                            <button class="btn btn-sm btn-outline-primary" type="submit">Advance to <?= htmlspecialchars(ucwords(str_replace('_', ' ', $flow[$idx + 1]))) ?></button>
                        </form>
                        <?php else: ?><span class="text-muted small">—</span><?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div></div>
</div>
