<?php
$page_title = $page_title ?? 'Money Register';
$page_heading = $page_heading ?? 'Money Register / Cashflow Trail';
$from = $filters['from'] ?? date('Y-m-01');
$to = $filters['to'] ?? date('Y-m-d');
$type = $filters['type'] ?? 'all';
$q = $filters['q'] ?? '';
$rows = $rows ?? [];
$summary = $summary ?? ['in'=>0,'out'=>0,'net'=>0,'count'=>0];
$cash_gaps = $cash_gaps ?? ['pending_collections'=>[],'field_pending'=>[],'cashbook_pending'=>[],'pending_receipts'=>[],'counts'=>['pending_collections'=>0,'field_pending'=>0,'cashbook_pending'=>0,'pending_receipts'=>0]];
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
                                        | <a href="<?= BASE_URL ?>/admin/finance/voucher/<?= (int)$r['voucher_log_id'] ?>" target="_blank">View/Print</a>
                                    <?php endif; ?>
                                    <?php if (($r['source'] ?? '') === 'booking_receipt' && !empty($r['reference_id'])): ?>
                                        | <a href="<?= BASE_URL ?>/admin/payments/<?= (int)$r['reference_id'] ?>/receipt" target="_blank">Receipt</a>
                                    <?php endif; ?>
                                    <?php if (($r['source'] ?? '') === 'wallet' && !empty($r['party_user_id'])): ?>
                                        | <a href="<?= BASE_URL ?>/admin/users/<?= (int)$r['party_user_id'] ?>/wallet" target="_blank">Wallet</a>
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

    <div class="row g-3 mt-1">
        <div class="col-12">
            <div class="aps-cp-card">
                <div class="aps-cp-card-body">
                    <div class="d-flex justify-content-between align-items-center mb-2 flex-wrap gap-2">
                        <h5 class="mb-0"><i class="fas fa-shield-alt me-2 text-warning"></i>Cash Custody / Reconciliation Gaps (read-only)</h5>
                        <div class="d-flex gap-2 flex-wrap">
                            <a class="btn btn-sm btn-outline-primary" href="<?= BASE_URL ?>/admin/cash-collections">Cash Collections</a>
                            <a class="btn btn-sm btn-outline-primary" href="<?= BASE_URL ?>/admin/cash-collections/reconciliations">Reconciliations</a>
                            <a class="btn btn-sm btn-outline-secondary" href="<?= BASE_URL ?>/admin/finance/cash-book">Cash Book</a>
                            <a class="btn btn-sm btn-outline-secondary" href="<?= BASE_URL ?>/admin/finance/bank-accounts">Bank Accounts</a>
                        </div>
                    </div>
                    <div class="small text-muted mb-2">Submitted/unverified collections, receipt-missing field collections, pending cash-book entries. Action yahan se nahi, linked admin screens se lo (verify/reconcile/deposit proof).</div>
                    <div class="row g-2 mb-3">
                        <div class="col-md-3"><div class="border rounded p-2"><div class="small text-muted">Cash collections (submitted/verified, not reconciled)</div><div class="fw-bold fs-5"><?= (int)($cash_gaps['counts']['pending_collections'] ?? 0) ?></div></div></div>
                        <div class="col-md-3"><div class="border rounded p-2"><div class="small text-muted">Field collections pending / receipt missing</div><div class="fw-bold fs-5"><?= (int)($cash_gaps['counts']['field_pending'] ?? 0) ?></div></div></div>
                        <div class="col-md-3"><div class="border rounded p-2"><div class="small text-muted">Cash-book entries pending</div><div class="fw-bold fs-5"><?= (int)($cash_gaps['counts']['cashbook_pending'] ?? 0) ?></div></div></div>
                        <div class="col-md-3"><div class="border rounded p-2"><div class="small text-muted">Booking receipts pending/bounced (not cleared)</div><div class="fw-bold fs-5"><?= (int)($cash_gaps['counts']['pending_receipts'] ?? 0) ?></div></div></div>
                    </div>

                    <?php if (!empty($cash_gaps['pending_collections'])): ?>
                        <h6 class="mt-2">Cash Collections needing verify/reconcile</h6>
                        <div class="table-responsive mb-3"><table class="table table-sm table-bordered align-middle mb-0"><thead class="table-light"><tr><th>Date</th><th>Collection No</th><th>Booking</th><th>Customer</th><th>Collector</th><th>Mode/Ref</th><th>Status</th><th class="text-end">Amount</th><th>Action</th></tr></thead><tbody>
                        <?php foreach ($cash_gaps['pending_collections'] as $c): ?>
                            <tr>
                                <td><small><?= htmlspecialchars((string)($c['created_at'] ?? '')) ?></small></td>
                                <td><small><?= htmlspecialchars((string)($c['collection_number'] ?? '-')) ?></small></td>
                                <td><small><?= htmlspecialchars((string)($c['booking_number'] ?? '-')) ?></small></td>
                                <td><small><?= htmlspecialchars((string)($c['customer_name'] ?? '-')) ?></small></td>
                                <td><small><?= htmlspecialchars((string)($c['collector_name'] ?? '-')) ?></small></td>
                                <td><small><?= htmlspecialchars((string)($c['payment_method'] ?? '-')) ?> <?= htmlspecialchars((string)($c['reference_number'] ?? '')) ?></small></td>
                                <td><span class="badge bg-warning text-dark"><?= htmlspecialchars((string)($c['status'] ?? '-')) ?></span></td>
                                <td class="text-end fw-bold">₹<?= number_format((float)($c['amount'] ?? 0), 2) ?></td>
                                <td><a class="btn btn-sm btn-outline-primary py-0" href="<?= BASE_URL ?>/admin/cash-collections/<?= (int)($c['id'] ?? 0) ?>">Open</a></td>
                            </tr>
                        <?php endforeach; ?></tbody></table></div>
                    <?php endif; ?>

                    <?php if (!empty($cash_gaps['field_pending'])): ?>
                        <h6 class="mt-2">Field Collections pending / receipt missing</h6>
                        <div class="table-responsive mb-3"><table class="table table-sm table-bordered align-middle mb-0"><thead class="table-light"><tr><th>Date</th><th>Receipt No</th><th>Customer</th><th>Collector</th><th>Mode</th><th>Receipt</th><th>Status</th><th class="text-end">Amount</th></tr></thead><tbody>
                        <?php foreach ($cash_gaps['field_pending'] as $c): ?>
                            <tr>
                                <td><small><?= htmlspecialchars((string)($c['created_at'] ?? '')) ?></small></td>
                                <td><small><?= htmlspecialchars((string)($c['receipt_number'] ?? '-')) ?></small></td>
                                <td><small><?= htmlspecialchars((string)($c['customer_name'] ?? '-')) ?> <?= htmlspecialchars((string)($c['customer_phone'] ?? '')) ?></small></td>
                                <td><small><?= htmlspecialchars((string)($c['collector_name'] ?? '-')) ?></small></td>
                                <td><small><?= htmlspecialchars((string)($c['payment_mode'] ?? '-')) ?></small></td>
                                <td><small><?= !empty($c['receipt_generated']) ? 'Yes' : 'No' ?></small></td>
                                <td><span class="badge bg-warning text-dark"><?= htmlspecialchars((string)($c['status'] ?? '-')) ?></span></td>
                                <td class="text-end fw-bold">₹<?= number_format((float)($c['amount'] ?? 0), 2) ?></td>
                            </tr>
                        <?php endforeach; ?></tbody></table></div>
                    <?php endif; ?>

                    <?php if (!empty($cash_gaps['cashbook_pending'])): ?>
                        <h6 class="mt-2">Cash Book Entries pending</h6>
                        <div class="table-responsive mb-2"><table class="table table-sm table-bordered align-middle mb-0"><thead class="table-light"><tr><th>Date</th><th>Type</th><th>Description</th><th>Mode</th><th>Status</th><th class="text-end">Amount</th></tr></thead><tbody>
                        <?php foreach ($cash_gaps['cashbook_pending'] as $c): ?>
                            <tr>
                                <td><small><?= htmlspecialchars((string)($c['entry_date'] ?? $c['created_at'] ?? '')) ?></small></td>
                                <td><small><?= htmlspecialchars((string)($c['type'] ?? '-')) ?></small></td>
                                <td><small><?= htmlspecialchars((string)($c['description'] ?? '-')) ?></small></td>
                                <td><small><?= htmlspecialchars((string)($c['payment_mode'] ?? '-')) ?></small></td>
                                <td><span class="badge bg-warning text-dark"><?= htmlspecialchars((string)($c['status'] ?? '-')) ?></span></td>
                                <td class="text-end fw-bold">₹<?= number_format((float)($c['amount'] ?? 0), 2) ?></td>
                            </tr>
                        <?php endforeach; ?></tbody></table></div>
                    <?php endif; ?>

                    <?php if (!empty($cash_gaps['pending_receipts'])): ?>
                        <h6 class="mt-2">Booking Receipts pending/bounced (clearance needed)</h6>
                        <div class="table-responsive mb-2"><table class="table table-sm table-bordered align-middle mb-0"><thead class="table-light"><tr><th>Date</th><th>Receipt No</th><th>Booking</th><th>Customer</th><th>Mode/Ref</th><th>Status</th><th class="text-end">Amount</th></tr></thead><tbody>
                        <?php foreach ($cash_gaps['pending_receipts'] as $c): ?>
                            <tr>
                                <td><small><?= htmlspecialchars((string)($c['receipt_date'] ?? $c['created_at'] ?? '')) ?></small></td>
                                <td><small><?= htmlspecialchars((string)($c['receipt_number'] ?? '-')) ?></small></td>
                                <td><small>#<?= htmlspecialchars((string)($c['booking_id'] ?? '-')) ?></small></td>
                                <td><small><?= htmlspecialchars((string)($c['customer_name'] ?? '-')) ?></small></td>
                                <td><small><?= htmlspecialchars((string)($c['payment_mode'] ?? '-')) ?> <?= htmlspecialchars((string)($c['transaction_ref'] ?? '')) ?></small></td>
                                <td><span class="badge bg-warning text-dark"><?= htmlspecialchars((string)($c['status'] ?? '-')) ?></span></td>
                                <td class="text-end fw-bold">₹<?= number_format((float)($c['amount'] ?? 0), 2) ?></td>
                            </tr>
                        <?php endforeach; ?></tbody></table></div>
                    <?php endif; ?>

                    <?php if (empty($cash_gaps['pending_collections']) && empty($cash_gaps['field_pending']) && empty($cash_gaps['cashbook_pending']) && empty($cash_gaps['pending_receipts'])): ?>
                        <div class="text-muted small">Is date range me pending cash-custody gaps nahi mile (ya tables me data nahi).</div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>
