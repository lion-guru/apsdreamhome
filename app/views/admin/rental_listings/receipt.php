<?php
/**
 * Printable rent-payment receipt for a manual register entry.
 * Standalone page (no admin layout) so it prints cleanly on A4/A5.
 */
$payment = $payment ?? [];
$receiptNo = (string)($payment['receipt_no'] ?? '');
$amount = (float)($payment['amount'] ?? 0);
$esc = static fn($v) => htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
$paidDate = (string)($payment['paid_date'] ?? '');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title><?= $esc($page_title ?? 'Rent Receipt') ?></title>
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/bootstrap.min.css">
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/fonts/fontawesome/css/all.min.css">
    <style>
        body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; background: #f8f9fa; color: #212529; }
        .receipt-box { max-width: 720px; margin: 30px auto; background: #fff; padding: 36px; border: 1px solid #dee2e6; box-shadow: 0 4px 15px rgba(0,0,0,.08); }
        .receipt-head { border-bottom: 2px solid #0d6efd; padding-bottom: 14px; margin-bottom: 20px; }
        .kv th { width: 34%; color: #475569; font-weight: 600; font-size: .85rem; text-transform: uppercase; }
        .kv td { font-size: .95rem; }
        .amount-line { font-size: 1.5rem; font-weight: 700; color: #0f766e; }
        @media print {
            body { background: #fff; margin: 0; }
            .receipt-box { border: none; box-shadow: none; margin: 0; padding: 12px; width: 100%; max-width: 100%; }
            .no-print { display: none !important; }
        }
    </style>
</head>
<body>

<div class="text-center my-3 no-print">
    <button onclick="window.print()" class="btn btn-primary px-4 shadow-sm">
        <i class="fas fa-print me-2"></i>Print Receipt
    </button>
    <a href="<?= htmlspecialchars($backUrl ?? (BASE_URL . '/admin/rental-listings')) ?>" class="btn btn-outline-secondary px-4 shadow-sm ms-2">
        <i class="fas fa-arrow-left me-2"></i><?= htmlspecialchars($backLabel ?? 'Back to listings') ?>
    </a>
</div>

<div class="receipt-box">
    <div class="receipt-head d-flex justify-content-between align-items-start">
        <div>
            <h4 class="fw-bold text-dark mb-0">APS DREAM HOME</h4>
            <div class="small text-muted">Rent Payment Receipt (manual register)</div>
        </div>
        <div class="text-end">
            <span class="badge bg-secondary text-uppercase px-3 py-2">Receipt</span>
            <div class="fw-bold font-monospace mt-2"><?= $esc($receiptNo) ?></div>
            <div class="small text-muted">Date: <?= $esc($paidDate !== '' ? date('d M Y', strtotime($paidDate)) : date('d M Y')) ?></div>
        </div>
    </div>

    <table class="table table-sm kv align-middle mb-4">
        <tbody>
            <tr><th scope="row">Listing</th><td>#<?= (int)($payment['listing_id'] ?? 0) ?> &mdash; <?= $esc($payment['listing_title'] ?? 'Listing deleted') ?><?= !empty($payment['listing_city']) ? ' (' . $esc($payment['listing_city']) . ')' : '' ?></td></tr>
            <tr><th scope="row">Property type</th><td><?= $esc($payment['property_type'] ?? 'not stated') ?></td></tr>
            <tr><th scope="row">Rent period</th><td><?= $esc($payment['period_label'] ?? 'not stated') ?></td></tr>
            <tr><th scope="row">Payer</th><td><?= $esc($payment['payer_name'] ?? 'not stated') ?> (user #<?= (int)($payment['customer_id'] ?? 0) ?>)</td></tr>
            <tr><th scope="row">Owner</th><td><?= $esc($payment['owner_name'] ?? 'not stated') ?></td></tr>
            <tr><th scope="row">Payment mode</th><td><?= $esc($payment['mode'] ?? 'not stated') ?></td></tr>
            <tr><th scope="row">Recorded by</th><td><?= $esc($payment['recorded_by_name'] ?? 'not stated') ?> on <?= $esc(!empty($payment['created_at']) ? date('d M Y H:i', strtotime($payment['created_at'])) : '') ?></td></tr>
            <tr><th scope="row">Notes</th><td><?= $esc($payment['notes'] ?? '—') ?></td></tr>
        </tbody>
    </table>

    <div class="d-flex justify-content-between align-items-center border-top border-bottom py-3 mb-3">
        <span class="text-uppercase small fw-semibold text-muted">Amount received</span>
        <span class="amount-line">&#8377;<?= number_format($amount, 2) ?></span>
    </div>

    <p class="small text-muted mb-0">
        This is a computer-generated receipt for a payment entry recorded in the manual rent register.
        It is <strong>not</strong> a lease or tenancy agreement, not a tax invoice, and not proof of a bank settlement.
    </p>
</div>

</body>
</html>
