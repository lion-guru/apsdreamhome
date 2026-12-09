<?php
/** @var array $refunds */
/** @var array $summary */
$refunds = $refunds ?? [];
$summary = $summary ?? ['total' => 0.0, 'pending' => 0, 'processed' => 0];
$base = defined('BASE_URL') ? BASE_URL : '';
?>
<div class="aps-cp-card mb-3">
    <div class="aps-cp-card-header"><h5 class="m-0"><i class="fas fa-undo me-2"></i><?= __('sale_booking_refunds') ?></h5></div>
    <div class="aps-cp-card-body">
        <?php $flashSuccess = $this->getFlash('success'); $flashError = $this->getFlash('error'); ?>
        <?php if ($flashSuccess): ?>
            <div class="alert alert-success alert-dismissible fade show"><?= htmlspecialchars($flashSuccess) ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
        <?php endif; ?>
        <?php if ($flashError): ?>
            <div class="alert alert-danger alert-dismissible fade show"><?= htmlspecialchars($flashError) ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
        <?php endif; ?>
        <p class="text-muted small">Recording desk: assess charges per agreement, then record the bank transaction accounts executed. This page moves no money itself.</p>
        <div class="row g-3 mb-3">
            <div class="col-md-4">
                <div class="aps-cp-stat bg-info text-white">
                    <div class="aps-cp-stat-value">&#8377;<?= number_format((float)$summary['total']) ?></div>
                    <div class="aps-cp-stat-label"><?= __('sale_total_refundable') ?></div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="aps-cp-stat bg-warning text-dark">
                    <div class="aps-cp-stat-value"><?= (int)$summary['pending'] ?></div>
                    <div class="aps-cp-stat-label"><?= __('sale_pending_label') ?></div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="aps-cp-stat bg-success text-white">
                    <div class="aps-cp-stat-value"><?= (int)$summary['processed'] ?></div>
                    <div class="aps-cp-stat-label"><?= __('sale_processed_approved') ?></div>
                </div>
            </div>
        </div>
        <div class="table-responsive">
            <table class="table table-sm table-hover">
                <thead>
                    <tr>
                        <th scope="col"><?= __('sale_booking_num') ?></th>
                        <th scope="col"><?= __('sale_customer') ?></th>
                        <th scope="col"><?= __('sale_reason') ?></th>
                        <th scope="col" class="text-end"><?= __('sale_paid') ?></th>
                        <th scope="col" class="text-end"><?= __('sale_charge') ?></th>
                        <th scope="col" class="text-end"><?= __('sale_refund') ?></th>
                        <th scope="col"><?= __('sale_status') ?></th>
                        <th scope="col"><?= __('sale_created') ?></th>
                        <th scope="col">Record outcome</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($refunds)): ?>
                        <tr><td colspan="9" class="text-center text-muted py-4"><?= __('sale_no_refunds') ?></td></tr>
                    <?php else: foreach ($refunds as $r):
                        $st = $r['status'] ?? 'pending';
                        $cls = ['processed'=>'success','approved'=>'success','paid'=>'success','pending'=>'warning','rejected'=>'danger','failed'=>'danger'][$st] ?? 'secondary';
                        $paidBase = (float) ($r['refund_amount'] ?? 0) + (($st === 'pending') ? 0 : (float) ($r['cancellation_charge'] ?? 0));
                    ?>
                        <tr>
                            <td>
                                <a href="<?= htmlspecialchars($base ?? '') ?>/admin/sales/bookings/<?= (int)($r['booking_id'] ?? 0) ?>">
                                    <?= htmlspecialchars((string)($r['booking_number'] ?? '')) ?>
                                </a>
                            </td>
                            <td><?= htmlspecialchars((string)($r['customer_name'] ?? '—')) ?></td>
                            <td><?= htmlspecialchars((string)($r['deduction_reason'] ?? '')) ?></td>
                            <td class="text-end">&#8377;<?= number_format($paidBase) ?></td>
                            <td class="text-end">&#8377;<?= number_format((float)($r['cancellation_charge'] ?? 0)) ?></td>
                            <td class="text-end text-danger">&#8377;<?= number_format((float)($r['refund_amount'] ?? 0)) ?></td>
                            <td><span class="badge bg-<?= $cls ?>"><?= htmlspecialchars($st ?? '') ?></span><?php if (!empty($r['transaction_ref'])): ?><br><small class="text-muted"><?= htmlspecialchars((string)$r['transaction_ref']) ?></small><?php endif; ?>
                            <?php if (!empty($r['installments'])):
                                $instPaid = 0.0; $instPaidCount = 0;
                                foreach ($r['installments'] as $inst) {
                                    if (($inst['status'] ?? '') === 'paid') { $instPaid += (float)($inst['paid_amount'] ?? 0); $instPaidCount++; }
                                }
                                $instTotal = count($r['installments']);
                            ?>
                                <div class="small mt-1">
                                    <span class="badge bg-info">Kist <?= $instPaidCount ?>/<?= $instTotal ?> paid</span>
                                    <span class="text-muted">Bacha: &#8377;<?= number_format(max(0, (float)$r['refund_amount'] - $instPaid), 2) ?></span>
                                    <details><summary><small>Schedule dekho / kist record karo</small></summary>
                                        <table class="table table-sm mb-1 mt-1">
                                            <thead><tr><th>#</th><th>Due</th><th class="text-end">Amount</th><th>Status</th><th>Action</th></tr></thead>
                                            <tbody>
                                            <?php foreach ($r['installments'] as $inst): ?>
                                                <tr>
                                                    <td><?= (int)$inst['installment_no'] ?></td>
                                                    <td><?= htmlspecialchars((string)($inst['due_date'] ?? '')) ?></td>
                                                    <td class="text-end">&#8377;<?= number_format((float)($inst['amount'] ?? 0), 2) ?></td>
                                                    <td><span class="badge bg-<?= ($inst['status'] ?? '') === 'paid' ? 'success' : 'warning' ?>"><?= htmlspecialchars((string)($inst['status'] ?? '')) ?></span><?php if (!empty($inst['transaction_ref'])): ?><br><small class="text-muted"><?= htmlspecialchars((string)$inst['transaction_ref']) ?></small><?php endif; ?></td>
                                                    <td>
                                                        <?php if (($inst['status'] ?? '') !== 'paid'): ?>
                                                        <form method="POST" action="<?= htmlspecialchars($base ?? '') ?>/admin/sales/refunds/installment/<?= (int)$inst['id'] ?>/paid" class="d-flex gap-1" style="min-width:230px">
                                                            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'] ?? '') ?>">
                                                            <input aria-label="Paid date" type="date" name="paid_date" class="form-control form-control-sm" value="<?= date('Y-m-d') ?>" required>
                                                            <input aria-label="Transaction ref" type="text" name="transaction_ref" class="form-control form-control-sm" maxlength="100" placeholder="Txn ref" required>
                                                            <button class="btn btn-sm btn-success" type="submit">Paid</button>
                                                        </form>
                                                        <?php else: ?><span class="text-muted">—</span><?php endif; ?>
                                                    </td>
                                                </tr>
                                            <?php endforeach; ?>
                                            </tbody>
                                        </table>
                                    </details>
                                </div>
                            <?php endif; ?>
                            </td>
                            <td><?= htmlspecialchars((string)($r['created_at'] ?? '')) ?></td>
                            <td>
                                <?php if ($st === 'pending'): ?>
                                <details><summary><small>Record…</small></summary>
                                    <form method="POST" action="<?= htmlspecialchars($base ?? '') ?>/admin/sales/refunds/<?= (int)($r['id'] ?? 0) ?>/process" class="mt-1" style="min-width:280px">
                                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'] ?? '') ?>">
                                        <label class="small">Charge (%), deduction reason, mode, txn ref</label>
                                        <input aria-label="Cancellation charge" type="number" name="cancellation_charge" class="form-control form-control-sm mb-1" min="0" step="0.01" placeholder="Charge ₹" required>
                                        <input aria-label="Deduction reason" type="text" name="deduction_reason" class="form-control form-control-sm mb-1" maxlength="1000" placeholder="Reason (per agreement clause)">
                                        <div class="d-flex gap-1">
                                            <select aria-label="Refund mode" name="refund_mode" class="form-select form-select-sm">
                                                <option value="bank_transfer">Bank transfer</option><option value="neft">NEFT</option><option value="rtgs">RTGS</option><option value="upi">UPI</option><option value="cheque">Cheque</option><option value="cash">Cash</option>
                                            </select>
                                            <input aria-label="Transaction reference" type="text" name="transaction_ref" class="form-control form-control-sm" maxlength="100" placeholder="Txn ref">
                                        </div>
                                        <div class="d-flex gap-1 mt-1">
                                            <input aria-label="Refund date" type="date" name="refund_date" class="form-control form-control-sm" value="<?= date('Y-m-d') ?>">
                                            <button class="btn btn-sm btn-success" type="submit" name="decision" value="processed">Record processed</button>
                                            <button class="btn btn-sm btn-outline-danger" type="submit" name="decision" value="rejected">Reject</button>
                                        </div>
                                    </form>
                                </details>
                                <?php else: ?><span class="text-muted">—</span><?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
