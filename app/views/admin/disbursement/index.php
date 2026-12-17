<?php
/**
 * Phase A read-only disbursement register (docs/DISBURSEMENT_DESIGN.md).
 * Pure display of contractor_bills joined to work orders and colonies.
 * This page moves no money: no approve/pay actions live here.
 */
$summary = (isset($summary) && is_array($summary)) ? $summary : [];
$bills = (isset($bills) && is_array($bills)) ? $bills : [];
$base = defined('BASE_URL') ? rtrim((string)BASE_URL, '/') : '';

$submittedCnt = (int)($summary['submitted_cnt'] ?? 0);
$approvedCnt = (int)($summary['approved_cnt'] ?? 0);
$paidCnt = (int)($summary['paid_cnt'] ?? 0);
$rejectedCnt = (int)($summary['rejected_cnt'] ?? 0);
$grossTotal = (float)($summary['gross_total'] ?? 0);
$paidTotal = (float)($summary['paid_total'] ?? 0);
$outstanding = (float)($summary['outstanding_net_payable'] ?? 0);

$statusBadges = [
    'submitted' => 'warning',
    'approved' => 'primary',
    'paid' => 'success',
    'rejected' => 'danger',
];
?>
<div class="container-fluid py-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
        <div>
            <h3 class="fw-bold mb-0 text-dark">
                <i class="fas fa-money-check-wave text-primary me-2"></i>Disbursement Register
            </h3>
            <p class="text-muted small mb-0">Contractor RA bills by work order &mdash; read-only Phase A register.</p>
        </div>
        <a href="<?= htmlspecialchars($base, ENT_QUOTES, 'UTF-8') ?>/admin/work-orders" class="btn btn-outline-primary btn-sm">
            <i class="fas fa-hard-hat me-1"></i>Work Orders
        </a>
    </div>

    <div class="alert alert-info" role="note">
        <i class="fas fa-info-circle me-1"></i>
        Read-only register: this page <strong>moves no money</strong>. The dual-approval workflow
        (maker/checker, verification against construction progress evidence, recorded bank release) is
        <strong>Phase B</strong> &mdash; see <code>docs/DISBURSEMENT_DESIGN.md</code>. Nothing here approves or pays a bill.
    </div>

    <!-- Summary cards -->
    <div class="row g-3 mb-4">
        <div class="col-md-2 col-sm-4 col-6">
            <div class="card border-0 shadow-sm rounded-3 bg-white p-3 h-100">
                <span class="text-muted small d-block">Submitted bills</span>
                <h4 class="fw-bold mb-0 text-dark"><?= number_format($submittedCnt) ?></h4>
            </div>
        </div>
        <div class="col-md-2 col-sm-4 col-6">
            <div class="card border-0 shadow-sm rounded-3 bg-white p-3 h-100">
                <span class="text-muted small d-block">Approved bills</span>
                <h4 class="fw-bold mb-0 text-dark"><?= number_format($approvedCnt) ?></h4>
            </div>
        </div>
        <div class="col-md-2 col-sm-4 col-6">
            <div class="card border-0 shadow-sm rounded-3 bg-white p-3 h-100">
                <span class="text-muted small d-block">Paid bills</span>
                <h4 class="fw-bold mb-0 text-dark"><?= number_format($paidCnt) ?></h4>
                <?php if ($rejectedCnt > 0): ?>
                    <small class="text-muted"><?= number_format($rejectedCnt) ?> rejected</small>
                <?php endif; ?>
            </div>
        </div>
        <div class="col-md-2 col-sm-6 col-12">
            <div class="card border-0 shadow-sm rounded-3 bg-white p-3 h-100">
                <span class="text-muted small d-block">Gross billed total</span>
                <h5 class="fw-bold mb-0 text-dark">&#8377;<?= number_format($grossTotal, 2) ?></h5>
            </div>
        </div>
        <div class="col-md-2 col-sm-6 col-12">
            <div class="card border-0 shadow-sm rounded-3 bg-white p-3 h-100">
                <span class="text-muted small d-block">Paid total</span>
                <h5 class="fw-bold mb-0 text-dark">&#8377;<?= number_format($paidTotal, 2) ?></h5>
            </div>
        </div>
        <div class="col-md-2 col-sm-6 col-12">
            <div class="card border-0 shadow-sm rounded-3 bg-white p-3 h-100">
                <span class="text-muted small d-block">Outstanding net payable (approved)</span>
                <h5 class="fw-bold mb-0 text-dark">&#8377;<?= number_format($outstanding, 2) ?></h5>
                <small class="text-muted">Approved bills: net payable &minus; paid</small>
            </div>
        </div>
    </div>

    <!-- Register table -->
    <div class="card border-0 shadow-sm">
        <div class="card-header bg-white">
            <h5 class="mb-0 fw-bold">Contractor Bills Register</h5>
            <small class="text-muted">Latest 100 bills, newest first.</small>
        </div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0 aps-mcards">
                <thead class="table-light">
                    <tr>
                        <th scope="col">Bill #</th>
                        <th scope="col">Work Order</th>
                        <th scope="col">Colony</th>
                        <th scope="col">Contractor</th>
                        <th scope="col" class="text-end">Gross</th>
                        <th scope="col" class="text-end">Retention</th>
                        <th scope="col" class="text-end">TDS</th>
                        <th scope="col" class="text-end">Net Payable</th>
                        <th scope="col" class="text-end">Paid</th>
                        <th scope="col">Status</th>
                        <th scope="col">Bill Date</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($bills)): ?>
                        <tr>
                            <td colspan="11" class="text-center py-5 text-muted">
                                <i class="fas fa-file-invoice fa-2x mb-2 d-block text-secondary"></i>
                                No contractor bills found.
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($bills as $bill): ?>
                            <?php
                            $bill = is_array($bill) ? $bill : [];
                            $status = (string)($bill['status'] ?? '');
                            $badge = $statusBadges[$status] ?? 'secondary';
                            $billDateRaw = trim((string)($bill['bill_date'] ?? ''));
                            $billDateTs = $billDateRaw !== '' ? strtotime($billDateRaw) : false;
                            $billDate = $billDateTs !== false ? date('d M Y', $billDateTs) : $billDateRaw;
                            $workOrderRef = trim((string)($bill['work_order_number'] ?? ''));
                            if ($workOrderRef === '' && (int)($bill['work_order_id'] ?? 0) > 0) {
                                $workOrderRef = '#' . (int)$bill['work_order_id'];
                            }
                            $colonyName = trim((string)($bill['colony_name'] ?? ''));
                            if ($colonyName === '' && (int)($bill['colony_id'] ?? 0) > 0) {
                                $colonyName = 'Colony #' . (int)$bill['colony_id'];
                            }
                            ?>
                            <tr>
                                <td data-label="Bill #"><span class="fw-bold font-monospace"><?= htmlspecialchars((string)($bill['bill_number'] ?? ''), ENT_QUOTES, 'UTF-8') ?></span></td>
                                <td data-label="Work Order">
                                    <span class="fw-semibold"><?= htmlspecialchars($workOrderRef !== '' ? $workOrderRef : '—', ENT_QUOTES, 'UTF-8') ?></span>
                                    <?php if (trim((string)($bill['work_order_title'] ?? '')) !== ''): ?>
                                        <div class="text-muted small"><?= htmlspecialchars((string)$bill['work_order_title'], ENT_QUOTES, 'UTF-8') ?></div>
                                    <?php endif; ?>
                                </td>
                                <td data-label="Colony"><?= htmlspecialchars($colonyName !== '' ? $colonyName : '—', ENT_QUOTES, 'UTF-8') ?></td>
                                <td data-label="Contractor"><?= htmlspecialchars(trim((string)($bill['contractor_name'] ?? '')) !== '' ? (string)$bill['contractor_name'] : '—', ENT_QUOTES, 'UTF-8') ?></td>
                                <td class="text-end" data-label="Gross">&#8377;<?= number_format((float)($bill['gross_amount'] ?? 0), 2) ?></td>
                                <td class="text-end" data-label="Retention">&#8377;<?= number_format((float)($bill['retention_amount'] ?? 0), 2) ?></td>
                                <td class="text-end" data-label="TDS">&#8377;<?= number_format((float)($bill['tds_amount'] ?? 0), 2) ?></td>
                                <td class="text-end fw-semibold" data-label="Net Payable">&#8377;<?= number_format((float)($bill['net_payable_amount'] ?? 0), 2) ?></td>
                                <td class="text-end" data-label="Paid">&#8377;<?= number_format((float)($bill['paid_amount'] ?? 0), 2) ?></td>
                                <td data-label="Status"><span class="badge bg-<?= htmlspecialchars($badge, ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($status !== '' ? ucfirst($status) : '—', ENT_QUOTES, 'UTF-8') ?></span></td>
                                <td data-label="Bill Date"><?= htmlspecialchars($billDate !== '' ? $billDate : '—', ENT_QUOTES, 'UTF-8') ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <?php
    $signals = (isset($signals) && is_array($signals)) ? $signals : [];
    $overContract = $signals['wo_over_contract'] ?? [];
    $approvedUnpaid = $signals['approved_unpaid'] ?? [];
    $billsNoProgress = $signals['bills_no_progress'] ?? [];
    $photoless = $signals['photoless_progress'] ?? [];
    $completedNoWo = $signals['completed_no_wo'] ?? [];
    $reconMismatch = $signals['reconciliation_mismatch'] ?? [];
    ?>
    <div class="alert alert-secondary mt-4" role="note">
        <i class="fas fa-magnifying-glass me-1"></i>
        <strong>Evidence signals (advisory):</strong> these lists flag rows worth a human look before disbursing.
        They are not findings of wrongdoing &mdash; a bill can be legitimately paid before progress photos are uploaded, etc.
        This page moves no money.
    </div>

    <div class="row g-3">
        <div class="col-lg-6">
            <div class="card border-0 shadow-sm rounded-3 h-100">
                <div class="card-header bg-white fw-bold d-flex justify-content-between">
                    <span><i class="fas fa-triangle-exclamation text-warning me-1"></i>Billed over contract value</span>
                    <span class="badge bg-warning text-dark"><?= count($overContract) ?></span>
                </div>
                <div class="table-responsive">
                    <table class="table table-sm mb-0 align-middle">
                        <thead class="table-light"><tr><th scope="col">Work Order</th><th scope="col" class="text-end">Contract</th><th scope="col" class="text-end">Billed</th><th scope="col" class="text-end">Over</th></tr></thead>
                        <tbody>
                        <?php if (empty($overContract)): ?>
                            <tr><td colspan="4" class="text-muted text-center py-3">None &mdash; cumulative bills stay within contract value.</td></tr>
                        <?php else: foreach ($overContract as $r): ?>
                            <tr>
                                <td><span class="fw-semibold font-monospace"><?= htmlspecialchars((string)($r['order_number'] ?? ''), ENT_QUOTES, 'UTF-8') ?></span><div class="small text-muted"><?= htmlspecialchars((string)($r['work_title'] ?? ''), ENT_QUOTES, 'UTF-8') ?></div></td>
                                <td class="text-end">&#8377;<?= number_format((float)($r['contract_amount'] ?? 0)) ?></td>
                                <td class="text-end">&#8377;<?= number_format((float)($r['billed_total'] ?? 0)) ?></td>
                                <td class="text-end text-danger fw-bold">&#8377;<?= number_format((float)($r['billed_total'] ?? 0) - (float)($r['contract_amount'] ?? 0)) ?></td>
                            </tr>
                        <?php endforeach; endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="col-lg-6">
            <div class="card border-0 shadow-sm rounded-3 h-100">
                <div class="card-header bg-white fw-bold d-flex justify-content-between">
                    <span><i class="fas fa-hourglass-half text-primary me-1"></i>Approved but unpaid (ageing)</span>
                    <span class="badge bg-primary"><?= count($approvedUnpaid) ?></span>
                </div>
                <div class="table-responsive">
                    <table class="table table-sm mb-0 align-middle">
                        <thead class="table-light"><tr><th scope="col">Bill</th><th scope="col">Colony</th><th scope="col" class="text-end">Net Payable</th><th scope="col" class="text-end">Age</th></tr></thead>
                        <tbody>
                        <?php if (empty($approvedUnpaid)): ?>
                            <tr><td colspan="4" class="text-muted text-center py-3">None &mdash; no approved bill is waiting for payment.</td></tr>
                        <?php else: foreach ($approvedUnpaid as $r): ?>
                            <tr>
                                <td><span class="fw-semibold font-monospace"><?= htmlspecialchars((string)($r['bill_number'] ?? ''), ENT_QUOTES, 'UTF-8') ?></span><div class="small text-muted"><?= htmlspecialchars((string)($r['contractor_name'] ?? ''), ENT_QUOTES, 'UTF-8') ?></div></td>
                                <td class="small"><?= htmlspecialchars((string)($r['colony_name'] ?? '—'), ENT_QUOTES, 'UTF-8') ?></td>
                                <td class="text-end">&#8377;<?= number_format((float)($r['net_payable_amount'] ?? 0) - (float)($r['paid_amount'] ?? 0)) ?></td>
                                <td class="text-end"><span class="badge bg-<?= ((int)($r['age_days'] ?? 0) > 30) ? 'danger' : 'secondary' ?>"><?= (int)($r['age_days'] ?? 0) ?>d</span></td>
                            </tr>
                        <?php endforeach; endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="col-lg-6">
            <div class="card border-0 shadow-sm rounded-3 h-100">
                <div class="card-header bg-white fw-bold d-flex justify-content-between">
                    <span><i class="fas fa-link-slash text-secondary me-1"></i>Bills with no progress evidence in colony</span>
                    <span class="badge bg-secondary"><?= count($billsNoProgress) ?></span>
                </div>
                <div class="table-responsive">
                    <table class="table table-sm mb-0 align-middle">
                        <thead class="table-light"><tr><th scope="col">Bill</th><th scope="col">Work Order</th><th scope="col">Colony</th><th scope="col">Status</th></tr></thead>
                        <tbody>
                        <?php if (empty($billsNoProgress)): ?>
                            <tr><td colspan="4" class="text-muted text-center py-3">None &mdash; every billed colony has progress rows.</td></tr>
                        <?php else: foreach ($billsNoProgress as $r): ?>
                            <tr>
                                <td class="font-monospace"><?= htmlspecialchars((string)($r['bill_number'] ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
                                <td class="font-monospace small"><?= htmlspecialchars((string)($r['order_number'] ?? '—'), ENT_QUOTES, 'UTF-8') ?></td>
                                <td class="small"><?= htmlspecialchars((string)($r['colony_name'] ?? ('Colony #' . (int)($r['colony_id'] ?? 0))), ENT_QUOTES, 'UTF-8') ?></td>
                                <td><span class="badge bg-secondary"><?= htmlspecialchars((string)($r['status'] ?? ''), ENT_QUOTES, 'UTF-8') ?></span></td>
                            </tr>
                        <?php endforeach; endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="col-lg-6">
            <div class="card border-0 shadow-sm rounded-3 h-100">
                <div class="card-header bg-white fw-bold d-flex justify-content-between">
                    <span><i class="fas fa-camera text-secondary me-1"></i>Progress rows without photo</span>
                    <span class="badge bg-secondary"><?= count($photoless) ?></span>
                </div>
                <div class="table-responsive">
                    <table class="table table-sm mb-0 align-middle">
                        <thead class="table-light"><tr><th scope="col">ID</th><th scope="col">Colony</th><th scope="col">Stage</th><th scope="col" class="text-end">%</th><th scope="col">Status</th></tr></thead>
                        <tbody>
                        <?php if (empty($photoless)): ?>
                            <tr><td colspan="5" class="text-muted text-center py-3">None &mdash; recent progress rows all carry a photo.</td></tr>
                        <?php else: foreach ($photoless as $r): ?>
                            <tr>
                                <td class="font-monospace small">#<?= (int)($r['id'] ?? 0) ?></td>
                                <td class="small"><?= htmlspecialchars((string)($r['colony_name'] ?? ('Colony #' . (int)($r['colony_id'] ?? 0))), ENT_QUOTES, 'UTF-8') ?></td>
                                <td class="small"><?= htmlspecialchars((string)($r['stage'] ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
                                <td class="text-end"><?= number_format((float)($r['progress_pct'] ?? 0), 1) ?>%</td>
                                <td><span class="badge bg-secondary"><?= htmlspecialchars((string)($r['status'] ?? ''), ENT_QUOTES, 'UTF-8') ?></span></td>
                            </tr>
                        <?php endforeach; endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="col-12">
            <div class="card border-0 shadow-sm rounded-3">
                <div class="card-header bg-white fw-bold d-flex justify-content-between">
                    <span><i class="fas fa-scale-unbalanced text-secondary me-1"></i>Workflow reconciliation mismatches <small class="text-muted fw-normal">(request status ≠ latest transition)</small></span>
                    <span class="badge bg-secondary"><?= count($reconMismatch) ?></span>
                </div>
                <div class="table-responsive">
                    <table class="table table-sm mb-0 align-middle">
                        <thead class="table-light"><tr><th scope="col">Request</th><th scope="col">Ref</th><th scope="col">Current status</th><th scope="col">Last transition</th><th scope="col">When</th></tr></thead>
                        <tbody>
                        <?php if (empty($reconMismatch)): ?>
                            <tr><td colspan="5" class="text-muted text-center py-3">None &mdash; every request matches its transition trail.</td></tr>
                        <?php else: foreach ($reconMismatch as $r): ?>
                            <tr>
                                <td class="font-monospace small">#<?= (int)($r['id'] ?? 0) ?></td>
                                <td class="font-monospace small"><?= htmlspecialchars((string)($r['disbursement_ref'] ?? '—'), ENT_QUOTES, 'UTF-8') ?></td>
                                <td><span class="badge bg-primary"><?= htmlspecialchars((string)($r['current_status'] ?? ''), ENT_QUOTES, 'UTF-8') ?></span></td>
                                <td><span class="badge bg-secondary"><?= htmlspecialchars((string)($r['last_transition_status'] ?? 'no transitions'), ENT_QUOTES, 'UTF-8') ?></span></td>
                                <td class="small text-muted"><?= htmlspecialchars((string)($r['last_transition_at'] ?? '—'), ENT_QUOTES, 'UTF-8') ?></td>
                            </tr>
                        <?php endforeach; endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="col-12">
            <div class="card border-0 shadow-sm rounded-3">
                <div class="card-header bg-white fw-bold d-flex justify-content-between">
                    <span><i class="fas fa-clipboard-check text-secondary me-1"></i>Completed progress in colonies with no work order</span>
                    <span class="badge bg-secondary"><?= count($completedNoWo) ?></span>
                </div>
                <div class="table-responsive">
                    <table class="table table-sm mb-0 align-middle">
                        <thead class="table-light"><tr><th scope="col">Colony</th><th scope="col" class="text-end">Completed rows</th></tr></thead>
                        <tbody>
                        <?php if (empty($completedNoWo)): ?>
                            <tr><td colspan="2" class="text-muted text-center py-3">None &mdash; every colony with completed works has a work order.</td></tr>
                        <?php else: foreach ($completedNoWo as $r): ?>
                            <tr>
                                <td><?= htmlspecialchars((string)($r['colony_name'] ?? ('Colony #' . (int)($r['colony_id'] ?? 0))), ENT_QUOTES, 'UTF-8') ?></td>
                                <td class="text-end fw-semibold"><?= number_format((int)($r['completed_cnt'] ?? 0)) ?></td>
                            </tr>
                        <?php endforeach; endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
