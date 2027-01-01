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
?>
<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <div>
            <h2 class="mb-1"><i class="fas fa-receipt me-2 text-primary"></i>Voucher / Receipt</h2>
            <div class="text-muted small">Read-only audit record from <code>payment_voucher_log</code>.</div>
        </div>
        <div class="d-flex gap-2">
            <button onclick="window.print()" class="btn btn-outline-primary btn-sm"><i class="fas fa-print me-1"></i>Print</button>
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
</div>
