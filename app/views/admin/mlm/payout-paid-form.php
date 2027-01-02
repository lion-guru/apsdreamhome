<?php
$csrf_token = $csrf_token ?? '';
$base = defined('BASE_URL') ? BASE_URL : '';
$payout = $payout ?? [];
$amount = (float)($payout['net_amount'] ?? $payout['amount'] ?? 0);
$associate = $payout['associate_name'] ?? ('#' . ($payout['associate_user_id'] ?? ''));
$batchNo = $payout['batch_number'] ?? ('#' . ($payout['payout_batch_id'] ?? $payout['batch_id'] ?? ''));
?>
<div class="aps-cp-card mb-4">
    <div class="aps-cp-card-header">
        <h5 class="m-0"><i class="fas fa-check-circle me-2"></i>Mark Payout Paid</h5>
    </div>
    <div class="aps-cp-card-body">
        <div class="alert alert-warning">
            <strong>Manual disbursement rule:</strong> Transfer money via bank/UPI first, then mark paid with real UTR/reference.
            This creates the audit trail. Do not mark paid without a verified reference.
        </div>
        <?php if (!empty($payout)): ?>
            <div class="row g-2 mb-3">
                <div class="col-md-3"><div class="border rounded p-2"><div class="small text-muted">Associate</div><strong><?= htmlspecialchars((string)$associate) ?></strong></div></div>
                <div class="col-md-3"><div class="border rounded p-2"><div class="small text-muted">Batch</div><strong><?= htmlspecialchars((string)$batchNo) ?></strong></div></div>
                <div class="col-md-3"><div class="border rounded p-2"><div class="small text-muted">Net Amount</div><strong class="text-success">₹<?= number_format($amount, 2) ?></strong></div></div>
                <div class="col-md-3"><div class="border rounded p-2"><div class="small text-muted">Current Status</div><strong><?= htmlspecialchars((string)($payout['status'] ?? 'pending')) ?></strong></div></div>
            </div>
        <?php endif; ?>
        <form method="post" action="<?= htmlspecialchars($base ?? '') ?>/admin/mlm/payouts/<?= (int)($payout['id'] ?? 0) ?>/mark-paid">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf_token ?? '') ?>">
            <div class="row g-3">
                <div class="col-md-4">
                    <label class="form-label">Payment Mode <span class="text-danger">*</span></label>
                    <select aria-label="Payment mode" name="payment_mode" class="form-select" required>
                        <option value="bank_transfer">Bank Transfer (NEFT/RTGS/IMPS)</option>
                        <option value="upi">UPI</option>
                        <option value="cheque">Cheque</option>
                        <option value="cash">Cash</option>
                        <option value="wallet">Wallet Credit</option>
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label">Bank Account</label>
                    <input aria-label="Bank account" type="text" name="bank_account" class="form-control" placeholder="XXXX1234" value="<?= htmlspecialchars((string)($payout['bank_account'] ?? '')) ?>">
                </div>
                <div class="col-md-4">
                    <label class="form-label">IFSC</label>
                    <input aria-label="Ifsc" type="text" name="ifsc" class="form-control" placeholder="SBIN0001234" value="<?= htmlspecialchars((string)($payout['ifsc_code'] ?? '')) ?>">
                </div>
                <div class="col-md-4">
                    <label class="form-label">UPI ID</label>
                    <input aria-label="Upi id" type="text" name="upi_id" class="form-control" placeholder="name@bank" value="<?= htmlspecialchars((string)($payout['upi_id'] ?? '')) ?>">
                </div>
                <div class="col-md-4">
                    <label class="form-label">Cheque Number</label>
                    <input aria-label="Cheque number" type="text" name="cheque_number" class="form-control" placeholder="000123">
                </div>
                <div class="col-md-4">
                    <label class="form-label">UTR / Transaction Reference <span class="text-danger">*</span></label>
                    <input aria-label="Transaction ref" type="text" name="transaction_ref" class="form-control" placeholder="UTR / ref no." required>
                    <small class="text-muted">Required for manual payout audit trail (or enter cheque no. in cheque field).</small>
                </div>
                <div class="col-12">
                    <button type="submit" class="btn btn-success">
                        <i class="fas fa-check me-1"></i>Confirm Payment (UTR Required)
                    </button>
                    <a href="<?= htmlspecialchars($base ?? '') ?>/admin/mlm/payouts/batches" class="btn btn-outline-secondary">Cancel</a>
                </div>
            </div>
        </form>
    </div>
</div>
