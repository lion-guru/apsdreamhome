<?php
$page_title = $page_title ?? 'Money Register';
$page_heading = $page_heading ?? 'Money Register / Cashflow Trail';
$from = $filters['from'] ?? date('Y-m-01');
$to = $filters['to'] ?? date('Y-m-d');
$type = $filters['type'] ?? 'all';
$q = $filters['q'] ?? '';
$rows = $rows ?? [];
$summary = $summary ?? ['in'=>0,'out'=>0,'net'=>0,'count'=>0];
?>
<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
        <div>
            <h2 class="mb-1"><i class="fas fa-money-check-alt me-2 text-primary"></i><?= htmlspecialchars($page_heading) ?></h2>
            <div class="text-muted small">Unified read-only trail: wallet, booking receipts, expenses, vouchers. Use this to spot missing receipt/reference/custody gaps.</div>
        </div>
        <div class="d-flex gap-2">
            <a href="<?= BASE_URL ?>/admin/wallet-topups" class="btn btn-outline-primary btn-sm"><i class="fas fa-clock me-1"></i>Pending Top-ups</a>
            <a href="<?= BASE_URL ?>/admin/finance" class="btn btn-outline-secondary btn-sm"><i class="fas fa-chart-line me-1"></i>Finance Dashboard</a>
        </div>
    </div>

    <div class="aps-cp-card mb-4">
        <div class="aps-cp-card-body">
            <form method="get" class="row g-2 align-items-end">
                <input type="hidden" name="url" value="/admin/finance/money-register">
                <div class="col-md-2"><label class="form-label small">From</label><input type="date" name="from" value="<?= htmlspecialchars($from) ?>" class="form-control form-control-sm"></div>
                <div class="col-md-2"><label class="form-label small">To</label><input type="date" name="to" value="<?= htmlspecialchars($to) ?>" class="form-control form-control-sm"></div>
                <div class="col-md-2">
                    <label class="form-label small">Type</label>
                    <select name="type" class="form-select form-select-sm">
                        <option value="all" <?= $type==='all'?'selected':'' ?>>All</option>
                        <option value="in" <?= $type==='in'?'selected':'' ?>>Money In</option>
                        <option value="out" <?= $type==='out'?'selected':'' ?>>Money Out</option>
                    </select>
                </div>
                <div class="col-md-4"><label class="form-label small">Search (name/phone/receipt/ref/narration)</label><input type="text" name="q" value="<?= htmlspecialchars($q) ?>" class="form-control form-control-sm" placeholder="receipt no, UTR, name, phone..."></div>
                <div class="col-md-2"><button type="submit" class="btn btn-sm btn-primary w-100"><i class="fas fa-filter me-1"></i>Filter</button></div>
            </form>
        </div>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-md-3"><div class="aps-cp-card"><div class="aps-cp-card-body"><div class="aps-cp-stat-label">Money In</div><div class="aps-cp-stat-value text-success">₹<?= number_format((float)$summary['in'], 2) ?></div></div></div></div>
        <div class="col-md-3"><div class="aps-cp-card"><div class="aps-cp-card-body"><div class="aps-cp-stat-label">Money Out</div><div class="aps-cp-stat-value text-danger">₹<?= number_format((float)$summary['out'], 2) ?></div></div></div></div>
        <div class="col-md-3"><div class="aps-cp-card"><div class="aps-cp-card-body"><div class="aps-cp-stat-label">Net</div><div class="aps-cp-stat-value <?= ((float)$summary['net']) >= 0 ? 'text-primary' : 'text-danger' ?>">₹<?= number_format((float)$summary['net'], 2) ?></div></div></div></div>
        <div class="col-md-3"><div class="aps-cp-card"><div class="aps-cp-card-body"><div class="aps-cp-stat-label">Entries</div><div class="aps-cp-stat-value"><?= (int)$summary['count'] ?></div></div></div></div>
    </div>

    <div class="alert alert-warning py-2 small">
        <strong>Ops discipline check:</strong> har entry me reason/reference/mode/collector-or-admin visible hona chahiye. Cash entries ke liye receipt issued + bank deposit/ref reconcile zaroor track karein (Cash Book / Booking Receipts).
    </div>

    <div class="aps-cp-card">
        <div class="aps-cp-card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0 table-sm">
                    <thead class="table-light">
                        <tr>
                            <th>Date/Time</th>
                            <th>Direction</th>
                            <th>Source</th>
                            <th>Party</th>
                            <th>Category/Mode</th>
                            <th>Narration / Reference</th>
                            <th>Status</th>
                            <th class="text-end">Amount</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php if (empty($rows)): ?>
                        <tr><td colspan="8" class="text-center text-muted py-4">No money entries found for selected filters.</td></tr>
                    <?php else: foreach ($rows as $r):
                        $dir = ($r['direction'] ?? '') === 'in' ? 'in' : 'out';
                        $badge = $dir === 'in' ? 'success' : 'danger';
                        $party = trim((string)($r['party_name'] ?? ''));
                        $phone = trim((string)($r['party_phone'] ?? ''));
                        $ref = trim((string)($r['reference_type'] ?? ''));
                        $refId = $r['reference_id'] ?? '';
                        ?>
                        <tr>
                            <td><small><?= htmlspecialchars((string)($r['dt'] ?? '')) ?></small></td>
                            <td><span class="badge bg-<?= $badge ?>"><?= $dir === 'in' ? 'IN' : 'OUT' ?></span></td>
                            <td><span class="badge bg-light text-dark border"><?= htmlspecialchars((string)($r['source'] ?? '')) ?></span></td>
                            <td>
                                <div><?= htmlspecialchars($party !== '' ? $party : '-') ?></div>
                                <?php if ($phone !== ''): ?><small class="text-muted"><?= htmlspecialchars($phone) ?></small><?php endif; ?>
                            </td>
                            <td><small><?= htmlspecialchars((string)($r['category'] ?? '-')) ?></small></td>
                            <td>
                                <div><small><?= htmlspecialchars((string)($r['narration'] ?? '')) ?></small></div>
                                <small class="text-muted">
                                    <?= htmlspecialchars($ref) ?><?= ($refId !== '' && $refId !== null) ? ' #' . htmlspecialchars((string)$refId) : '' ?>
                                    <?php if (($r['source'] ?? '') === 'voucher' && !empty($r['voucher_log_id'])): ?>
                                        · <a href="<?= BASE_URL ?>/admin/finance/voucher/<?= (int)$r['voucher_log_id'] ?>" target="_blank">View/Print</a>
                                    <?php endif; ?>
                                </small>
                            </td>
                            <td><small><?= htmlspecialchars((string)($r['status'] ?? '-')) ?></small></td>
                            <td class="text-end fw-bold text-<?= $badge ?>">₹<?= number_format((float)($r['amount'] ?? 0), 2) ?></td>
                        </tr>
                    <?php endforeach; endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
