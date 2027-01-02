<?php
$page_title = $page_title ?? 'Voucher / Receipt';
$v = $voucher ?? [];
$no = htmlspecialchars((string)($v['voucher_number'] ?? '-'));
$type = htmlspecialchars((string)($v['voucher_type'] ?? 'voucher'));
$date = htmlspecialchars((string)($v['voucher_date'] ?? ($v['created_at'] ?? '')));
$amount = (float)($v['amount'] ?? 0);
$narration = htmlspecialchars((string)($v['narration'] ?? ''));
$generatedFor = htmlspecialchars((string)($v['generated_for'] ?? ''));
$refId = htmlspecialchars((string)($v['reference_id'] ?? ''));
$createdBy = htmlspecialchars((string)($v['created_by_name'] ?? ($v['created_by'] ?? '')));
$approvedBy = htmlspecialchars((string)($v['approved_by'] ?? ''));
$createdAt = htmlspecialchars((string)($v['created_at'] ?? ''));
$deliveryLogs = $deliveryLogs ?? [];
$csrf = $_SESSION['csrf_token'] ?? '';
?>
<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <div>
            <h2 class="mb-1"><i class="fas fa-receipt me-2 text-primary"></i>Voucher / Receipt</h2>
            <div class="text-muted small">Read-only audit record from <code>payment_voucher_log</code>.</div>
        </div>
        <div class="d-flex gap-2 flex-wrap">
            <button onclick="window.print()" class="btn btn-outline-primary btn-sm"><i class="fas fa-print me-1"></i>Print</button>
            <?php
              $waText = rawurlencode("APS Dream Homes Receipt/Voucher\nNo: " . ($v['voucher_number'] ?? '-') . "\nDate: " . ($v['voucher_date'] ?? ($v['created_at'] ?? '-')) . "\nAmount: Rs " . number_format((float)($v['amount'] ?? 0), 2) . "\nRef: " . ($v['generated_for'] ?? '-') . " #" . ($v['reference_id'] ?? '-') . "\n" . ($v['narration'] ?? ''));
            ?>
            <a class="btn btn-outline-success btn-sm" target="_blank" href="https://wa.me/?text=<?= $waText ?>"><i class="fab fa-whatsapp me-1"></i>WhatsApp Share</a>
            <a href="<?= BASE_URL ?>/admin/finance/money-register" class="btn btn-outline-secondary btn-sm">Money Register</a>
        </div>
    </div>

    <div class="aps-cp-card">
        <div class="aps-cp-card-body">
            <div class="row g-3">
                <div class="col-md-4"><div class="small text-muted">Voucher No</div><div class="fw-bold fs-5"><?= $no ?></div></div>
                <div class="col-md-4"><div class="small text-muted">Type</div><div><span class="badge bg-light text-dark border"><?= $type ?></span></div></div>
                <div class="col-md-4"><div class="small text-muted">Date</div><div><?= $date ?></div></div>
                <div class="col-md-4"><div class="small text-muted">Amount</div><div class="fw-bold fs-4 text-success">₹<?= number_format($amount, 2) ?></div></div>
                <div class="col-md-4"><div class="small text-muted">Generated For</div><div><?= $generatedFor !== '' ? $generatedFor : '-' ?></div></div>
                <div class="col-md-4"><div class="small text-muted">Reference ID</div><div><?= $refId !== '' ? $refId : '-' ?></div></div>
                <div class="col-12"><div class="small text-muted">Narration / Audit Trail</div><div class="border rounded p-2 bg-light"><?= nl2br($narration !== '' ? $narration : '-') ?></div></div>
                <div class="col-md-4"><div class="small text-muted">Created By</div><div><?= $createdBy !== '' ? $createdBy : '-' ?></div></div>
                <div class="col-md-4"><div class="small text-muted">Approved By</div><div><?= $approvedBy !== '' ? $approvedBy : '-' ?></div></div>
                <div class="col-md-4"><div class="small text-muted">Created At</div><div><?= $createdAt !== '' ? $createdAt : '-' ?></div></div>
            </div>
            <hr>
            <div class="small text-muted">
                Ops note: Yeh record audit trail ke liye hai. Cash movement ke liye physical receipt + cash book + bank deposit proof bhi maintain karein.
            </div>
        </div>
    </div>

    <div class="aps-cp-card mt-4">
        <div class="aps-cp-card-body">
            <h5 class="mb-3"><i class="fas fa-paper-plane me-2 text-success"></i>Delivery Proof (WhatsApp/SMS/Print/Hand)</h5>
            <form method="post" action="<?= BASE_URL ?>/admin/finance/voucher-delivery-log" class="row g-2 align-items-end mb-3">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars((string)$csrf, ENT_QUOTES, 'UTF-8') ?>">
                <input type="hidden" name="reference_type" value="payment_voucher_log">
                <input type="hidden" name="reference_id" value="<?= (int)($v['id'] ?? 0) ?>">
                <input type="hidden" name="back" value="/admin/finance/voucher/<?= (int)($v['id'] ?? 0) ?>">
                <div class="col-md-2">
                    <label class="form-label small">Channel</label>
                    <select name="channel" class="form-select form-select-sm">
                        <option value="whatsapp">WhatsApp</option>
                        <option value="sms">SMS</option>
                        <option value="email">Email</option>
                        <option value="print">Print</option>
                        <option value="hand_delivered">Hand delivered</option>
                        <option value="other">Other</option>
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label small">Status</label>
                    <select name="status" class="form-select form-select-sm">
                        <option value="shared">Shared</option>
                        <option value="sent">Sent</option>
                        <option value="delivered">Delivered</option>
                        <option value="failed">Failed</option>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label small">Recipient (phone/email/name)</label>
                    <input type="text" name="recipient" class="form-control form-control-sm" placeholder="customer phone/email">
                </div>
                <div class="col-md-3">
                    <label class="form-label small">Note / proof</label>
                    <input type="text" name="note" class="form-control form-control-sm" placeholder="shared on WhatsApp / printed copy given">
                </div>
                <div class="col-md-2">
                    <button class="btn btn-sm btn-success w-100" type="submit">Log Proof</button>
                </div>
            </form>

            <?php if (empty($deliveryLogs)): ?>
                <div class="text-muted small">No delivery proof logged yet.</div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-sm table-bordered mb-0">
                        <thead class="table-light">
                            <tr><th>When</th><th>Channel</th><th>Recipient</th><th>Status</th><th>Note</th></tr>
                        </thead>
                        <tbody>
                        <?php foreach ($deliveryLogs as $dl): ?>
                            <tr>
                                <td><small><?= htmlspecialchars((string)($dl['created_at'] ?? '')) ?></small></td>
                                <td><small><?= htmlspecialchars((string)($dl['channel'] ?? '')) ?></small></td>
                                <td><small><?= htmlspecialchars((string)($dl['recipient'] ?? '')) ?></small></td>
                                <td><small><?= htmlspecialchars((string)($dl['status'] ?? '')) ?></small></td>
                                <td><small><?= htmlspecialchars((string)($dl['message'] ?? '')) ?></small></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>
