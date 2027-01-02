<?php
$emi_plan = $emi_plan ?? [];
$schedule = $schedule ?? [];
$payments = $payments ?? [];
$page_title = $page_title ?? 'EMI Plan Details';
$base = defined('BASE_URL') ? BASE_URL : '/' . trim(dirname($_SERVER['SCRIPT_NAME'] ?? ''), '/');
$flashSuccess = $this->getFlash('success');
$flashError = $this->getFlash('error');
?>
<div class="container-fluid py-4">
        <?php if ($flashSuccess): ?>
            <div class="alert alert-success alert-dismissible fade show"><?php echo htmlspecialchars((string)$flashSuccess); ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
        <?php endif; ?>
        <?php if ($flashError): ?>
            <div class="alert alert-danger alert-dismissible fade show"><?php echo htmlspecialchars((string)$flashError); ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
        <?php endif; ?>
        <!-- Header -->
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h2 class="mb-1">EMI Plan Details</h2>
                <p class="text-muted mb-0">View payment schedule and history</p>
            </div>
            <div class="d-flex gap-2 flex-wrap">
                <?php if (!empty($can_cancel)): ?>
                    <form method="post" action="<?php echo e($base); ?>/admin/emi/<?php echo (int)($emi_plan['id'] ?? 0); ?>/cancel"
                          onsubmit="return confirm('Cancel this EMI plan? Payment collection stops; history is kept.');" class="d-inline">
                        <?php echo CSRFProtection::csrfField(); ?>
                        <button type="submit" class="btn btn-outline-danger"><i class="fas fa-ban me-2"></i>Cancel Plan</button>
                    </form>
                <?php endif; ?>
                <a href="<?php echo e($base); ?>/admin/emi" class="btn btn-outline-secondary">
                    <i class="fas fa-arrow-left me-2"></i>Back to EMI Plans
                </a>
            </div>
        </div>
        
        <?php if (!empty($emi_plan)): ?>
        <!-- EMI Plan Info -->
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-white">
                <h5 class="mb-0">Plan Information</h5>
            </div>
            <div class="card-body aps-cp-card-body">
                <div class="row">
                    <div class="col-md-3">
                        <p class="text-muted mb-1">Booking</p>
                        <h6><?php echo htmlspecialchars($emi_plan['booking_number'] ?? '-'); ?></h6>
                    </div>
                    <div class="col-md-3">
                        <p class="text-muted mb-1">Customer</p>
                        <h6><?php echo htmlspecialchars($emi_plan['customer_name'] ?? '-'); ?></h6>
                    </div>
                    <div class="col-md-3">
                        <p class="text-muted mb-1">Property</p>
                        <h6><?php echo htmlspecialchars($emi_plan['property_title'] ?? '-'); ?></h6>
                    </div>
                    <div class="col-md-3">
                        <p class="text-muted mb-1">Status</p>
                        <span class="badge bg-<?php echo ($emi_plan['status'] ?? '') === 'active' ? 'success' : (($emi_plan['status'] ?? '') === 'completed' ? 'info' : 'danger'); ?>">
                            <?php echo ucfirst($emi_plan['status'] ?? 'unknown'); ?>
                        </span>
                    </div>
                </div>
                <hr>
                <div class="row">
                    <div class="col-md-2">
                        <p class="text-muted mb-1">Total Amount</p>
                        <h6>₹<?php echo number_format(floatval($emi_plan['total_amount'] ?? 0) ?? 0); ?></h6>
                    </div>
                    <div class="col-md-2">
                        <p class="text-muted mb-1">Down Payment</p>
                        <h6>₹<?php echo number_format(floatval($emi_plan['down_payment'] ?? 0) ?? 0); ?></h6>
                    </div>
                    <div class="col-md-2">
                        <p class="text-muted mb-1">Loan Amount</p>
                        <h6>₹<?php echo number_format(floatval($emi_plan['loan_amount'] ?? 0) ?? 0); ?></h6>
                    </div>
                    <div class="col-md-2">
                        <p class="text-muted mb-1">Interest Rate</p>
                        <h6><?php echo $emi_plan['interest_rate'] ?? 0; ?>%</h6>
                    </div>
                    <div class="col-md-2">
                        <p class="text-muted mb-1">Tenure</p>
                        <h6><?php echo $emi_plan['tenure_months'] ?? 0; ?> months</h6>
                    </div>
                    <div class="col-md-2">
                        <p class="text-muted mb-1">Monthly EMI</p>
                        <h6>₹<?php echo number_format(floatval($emi_plan['emi_amount'] ?? 0) ?? 0); ?></h6>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- EMI Statement (shared with the customer view) -->
        <?php if (!empty($statement)): ?>
            <?php $emiStatementPdfUrl = ($base ?? '') . '/admin/emi/statement/' . (int)($statement['booking']['id'] ?? 0); ?>
            <?php include __DIR__ . '/../../components/emi_statement_card.php'; ?>
        <?php endif; ?>

        <!-- Payment Schedule -->
        <div class="row">
            <div class="col-12">
                <div class="card border-0 shadow-sm mb-4">
                    <div class="card-header bg-white">
                        <h5 class="mb-0"><i class="fas fa-calendar-alt me-2"></i>Payment Schedule</h5>
                    </div>
                    <div class="card-body aps-cp-card-body">
                        <?php if (!empty($schedule)): ?>
                            <?php
                            // Per-row late-charge estimate from the shared statement.
                            $lateEst = [];
                            foreach (($statement['late']['rows'] ?? []) as $lr) {
                                $lateEst[(int)$lr['id']] = (float)$lr['estimated_penalty'];
                            }
                            ?>
                            <div class="alert alert-light border small py-2 px-3 mb-3">
                                <i class="fas fa-info-circle me-1"></i>
                                Interest is part of every EMI. While the interest-free offer is active it is waived
                                (see the Waived column). <strong>3 consecutive missed EMIs</strong> (or completed
                                registration) end the offer: interest then applies to the remaining balance, and
                                overdue rows also accrue penalty after the grace period.
                            </div>
                            <div class="table-responsive">
                                <table class="table table-hover table-sm align-middle">
                                    <thead>
                                        <tr>
                                            <th scope="col">#</th>
                                            <th scope="col">Due Date</th>
                                            <th scope="col">Due</th>
                                            <th scope="col">Principal</th>
                                            <th scope="col">Interest</th>
                                            <th scope="col">Waived</th>
                                            <th scope="col">Penalty</th>
                                            <th scope="col">Balance</th>
                                            <th scope="col">Status</th>
                                            <th scope="col">Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($schedule as $item): ?>
                                            <?php $est = (float)($lateEst[(int)($item['id'] ?? 0)] ?? 0); ?>
                                            <tr>
                                                <td><?php echo e($item['installment_number']); ?></td>
                                                <td><?php echo isset($item['due_date']) ? date('M d, Y', strtotime($item['due_date'])) : '-'; ?></td>
                                                <td>₹<?php echo number_format(floatval($item['due_amount'] ?? 0) ?? 0); ?></td>
                                                <td>₹<?php echo number_format((float)($item['principal'] ?? 0), 2); ?></td>
                                                <td>₹<?php echo number_format((float)($item['interest'] ?? 0), 2); ?></td>
                                                <td>
                                                    <?php if ((float)($item['waived_interest'] ?? 0) > 0): ?>
                                                        <span class="text-success">₹<?php echo number_format((float)$item['waived_interest'], 2); ?></span>
                                                    <?php else: ?>
                                                        <span class="text-muted">-</span>
                                                    <?php endif; ?>
                                                </td>
                                                <td>
                                                    ₹<?php echo number_format((float)($item['accrued_penalty'] ?? 0), 2); ?>
                                                    <?php if ($est > 0): ?>
                                                        <br><small class="text-danger">est. ₹<?php echo number_format($est, 2); ?></small>
                                                    <?php endif; ?>
                                                </td>
                                                <td>₹<?php echo number_format((float)($item['closing_balance'] ?? 0), 2); ?></td>
                                                <td>
                                                    <span class="badge bg-<?php echo ($item['status'] ?? '') === 'paid' ? 'success' : (($item['status'] ?? '') === 'pending' ? 'warning' : 'danger'); ?>">
                                                        <?php echo ucfirst($item['status'] ?? 'unknown'); ?>
                                                    </span>
                                                </td>
                                                <td>
                                                    <?php if (in_array($item['status'] ?? '', ['pending', 'overdue', 'partial'], true) && !empty($can_pay)): ?>
                                                        <button class="btn btn-sm btn-primary" onclick="processPayment(<?php echo (int)($item['id'] ?? 0); ?>, <?php echo (float)($item['due_amount'] ?? 0); ?>)">
                                                            <i class="fas fa-money-bill-wave me-1"></i>Pay
                                                        </button>
                                                    <?php else: ?>
                                                        <span class="text-muted">-</span>
                                                    <?php endif; ?>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php else: ?>
                            <div class="text-center py-4">
                                <p class="text-muted">No schedule found</p>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            
            <!-- Payment History -->
            <div class="col-12">
                <div class="card border-0 shadow-sm mb-4">
                    <div class="card-header bg-white">
                        <h5 class="mb-0"><i class="fas fa-history me-2"></i>Payment History</h5>
                    </div>
                    <div class="card-body aps-cp-card-body">
                        <?php if (!empty($payments)): ?>
                            <div class="list-group list-group-flush">
                                <?php foreach ($payments as $payment): ?>
                                    <div class="list-group-item">
                                        <div class="d-flex justify-content-between">
                                            <span>Installment #<?php echo $payment['installment_number'] ?? '-'; ?></span>
                                            <span class="fw-bold">₹<?php echo number_format(floatval($payment['amount'] ?? 0) ?? 0); ?></span>
                                        </div>
                                        <small class="text-muted">
                                            <?php echo isset($payment['payment_date']) ? date('M d, Y', strtotime($payment['payment_date'])) : '-'; ?> | 
                                            <?php echo htmlspecialchars($payment['payment_method'] ?? '-'); ?>
                                        </small>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php else: ?>
                            <div class="text-center py-4">
                                <i class="fas fa-inbox fa-2x text-muted mb-2"></i>
                                <p class="text-muted small">No payments recorded yet</p>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
        <?php else: ?>
        <div class="alert alert-warning">
            <i class="fas fa-exclamation-triangle me-2"></i>
            EMI plan not found.
        </div>
        <?php endif; ?>
    </div>
    
    <!-- Payment Modal -->
    <div class="modal fade" id="paymentModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Process Payment</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <form id="paymentForm">
    <?php echo CSRFProtection::csrfField(); ?>
                        <input type="hidden" id="scheduleId">
                        <div class="mb-3">
                            <label class="form-label">Amount</label>
                            <input aria-label="Payment amount" type="number" id="paymentAmount" class="form-control" step="0.01" readonly>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Payment Method</label>
                            <select aria-label="Payment method" id="paymentMethod" class="form-select" required>
                                <option value="">Select method...</option>
                                <option value="cash">Cash</option>
                                <option value="cheque">Cheque</option>
                                <option value="bank_transfer">Bank Transfer</option>
                                <option value="online">Online Payment</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Transaction / UTR / Cheque Ref <span class="text-danger" id="emiRefReq">*</span></label>
                            <input aria-label="Transaction id" type="text" id="transactionId" class="form-control" placeholder="UTR / cheque no / receipt ref">
                            <div class="form-text">Cash ke alawa ref required. Cash me receipt/ref no daalna recommended hai.</div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Received In / Deposited To</label>
                            <input aria-label="Deposit location" type="text" id="depositTo" class="form-control" placeholder="Cash drawer / bank account / teller">
                        </div>
                    </form>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="button" class="btn btn-primary" onclick="submitPayment()">Process Payment</button>
                </div>
            </div>
        </div>
    </div>
    
    
    <script>
        // The layout loads Bootstrap's bundle after this inline block, so the
        // modal must be resolved lazily: a top-level `new bootstrap.Modal()`
        // threw ReferenceError and killed processPayment/submitPayment.
        function paymentModalInstance() {
            const el = document.getElementById('paymentModal');
            if (!el || !window.bootstrap || !window.bootstrap.Modal) return null;
            return bootstrap.Modal.getOrCreateInstance(el);
        }

        function processPayment(scheduleId, amount) {
            document.getElementById('scheduleId').value = scheduleId;
            document.getElementById('paymentAmount').value = amount;
            const modal = paymentModalInstance();
            if (modal) {
                modal.show();
            } else {
                alert('Payment dialog is unavailable on this page load. Please reload and try again.');
            }
        }
        
        function submitPayment() {
            const method = document.getElementById('paymentMethod').value;
            const ref = document.getElementById('transactionId').value.trim();
            const depositTo = document.getElementById('depositTo').value.trim();
            if (method !== 'cash' && !ref) {
                showToast('Transaction/UTR/cheque reference is required for non-cash payments.', 'warning');
                return;
            }
            const formData = new FormData();
            formData.append('schedule_id', document.getElementById('scheduleId').value);
            formData.append('amount', document.getElementById('paymentAmount').value);
            formData.append('payment_method', method);
            formData.append('transaction_id', ref);
            formData.append('deposit_to', depositTo);

            showLoader();
            fetch('<?php echo e($base); ?>/admin/emi/payment/<?php echo $emi_plan['id'] ?? 0; ?>', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    showToast('Payment processed successfully!', 'success');
                    location.reload();
                } else {
                    showToast(data.message || 'Payment failed', 'danger');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                showToast('An error occurred', 'danger');
            }).finally(() => hideLoader());

            paymentModalInstance()?.hide();
        }
    </script>

