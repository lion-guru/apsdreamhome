<?php
/**
 * @var array $batch
 * @var array $entries
 * @var int $total_entries
 * @var int $entry_page
 * @var int $entry_total_pages
 */
?>
<div class="container-fluid">
    <div class="row mb-4">
        <div class="col-8">
            <a href="<?= BASE_URL ?>/admin/payout-batches" class="btn btn-sm btn-outline-secondary mb-2"><i class="fas fa-arrow-left me-1"></i> Back</a>
            <h2 ><i class="fas fa-money-check-alt me-2"></i> <?= htmlspecialchars($batch['batch_name'] ?? '') ?></h2>
            <small >Created <?= date('d M Y H:i', strtotime($batch['created_at'])) ?> by <?= htmlspecialchars($batch['created_by_name'] ?? 'Admin') ?></small>
        </div>
        <div class="col-4 text-end">
            <!-- Action Buttons Based on Status -->
            <?php if ($batch['status'] === 'draft'): ?>
                <form method="POST" action="<?= BASE_URL ?>/admin/payout-batches/submit/<?= $batch['id'] ?>" >
                    <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?? '' ?>">
                    <button type="submit" class="btn btn-warning"><i class="fas fa-paper-plane me-1"></i> Submit for Approval</button>
                </form>
            <?php elseif ($batch['status'] === 'pending_approval'): ?>
                <form method="POST" action="<?= BASE_URL ?>/admin/payout-batches/approve/<?= $batch['id'] ?>" >
                    <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?? '' ?>">
                    <button type="submit" class="btn btn-success" data-aps-confirm="Approve this payout batch?"><i class="fas fa-check me-1"></i> Approve</button>
                </form>
                <button class="btn btn-danger" data-bs-toggle="modal" data-bs-target="#rejectModal"><i class="fas fa-times me-1"></i> Reject</button>
            <?php elseif ($batch['status'] === 'approved'): ?>
                <form method="POST" action="<?= BASE_URL ?>/admin/payout-batches/process/<?= $batch['id'] ?>" >
                    <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?? '' ?>">
                    <button type="submit" class="btn btn-info" data-aps-confirm="Start processing this batch?"><i class="fas fa-play me-1"></i> Start Processing</button>
                </form>
                <form method="POST" action="<?= BASE_URL ?>/admin/payout-batches/export/<?= $batch['id'] ?>" >
                    <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?? '' ?>">
                    <button type="submit" class="btn btn-outline-success"><i class="fas fa-download me-1"></i> Bank Export</button>
                </form>
            <?php elseif ($batch['status'] === 'processing'): ?>
                <form method="POST" action="<?= BASE_URL ?>/admin/payout-batches/export/<?= $batch['id'] ?>" >
                    <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?? '' ?>">
                    <button type="submit" class="btn btn-outline-success"><i class="fas fa-download me-1"></i> Bank Export</button>
                </form>
            <?php endif; ?>
        </div>
    </div>

    <!-- Status Banner -->
    <?php
    if (!defined('PAYOUT_COLOR_MUTED')) {
        define('PAYOUT_COLOR_MUTED', '#6c757d');
    }
    $statusColors = [
        'draft' => PAYOUT_COLOR_MUTED, 'pending_approval' => '#ffc107', 'approved' => '#28a745',
        'processing' => '#17a2b8', 'completed' => '#20c997', 'rejected' => '#dc3545',
    ];
    $sc = $statusColors[$batch['status']] ?? PAYOUT_COLOR_MUTED;
    ?>
    <div class="alert mb-4">
        <i class="fas fa-info-circle me-2"></i>
        Status: <strong><?= str_replace('_', ' ', ucfirst($batch['status'])) ?></strong>
        <?php if ($batch['approved_by_name']): ?>
            — Approved by <?= htmlspecialchars($batch['approved_by_name'] ?? '') ?> on <?= date('d M Y H:i', strtotime($batch['approved_at'])) ?>
        <?php endif; ?>
    </div>

    <!-- Summary Cards -->
    <div class="row mb-4">
        <div class="col">
            <div class="card h-100">
                <div class="card-body text-center">
                    <h3 ><?= number_format($batch['total_entries']) ?></h3>
                    <small >Total Entries</small>
                </div>
            </div>
        </div>
        <div class="col">
            <div class="card h-100">
                <div class="card-body text-center">
                    <h3 >₹<?= number_format(floatval($batch['total_amount'])) ?></h3>
                    <small >Gross Amount</small>
                </div>
            </div>
        </div>
        <div class="col">
            <div class="card h-100">
                <div class="card-body text-center">
                    <?php
                    $entries = $entries ?? [];
                    $totalTds = array_sum(array_map(function($e) { return floatval($e['tds_amount'] ?? 0); }, $entries));
                    $totalAdmin = array_sum(array_map(function($e) { return floatval($e['admin_fee'] ?? 0); }, $entries));
                    $totalNet = array_sum(array_map(function($e) { return floatval($e['net_amount'] ?? 0); }, $entries));
                    ?>
                    <h3 >₹<?= number_format($totalTds) ?></h3>
                    <small >TDS Deducted (194H)</small>
                </div>
            </div>
        </div>
        <div class="col">
            <div class="card h-100">
                <div class="card-body text-center">
                    <h3 >₹<?= number_format($totalAdmin) ?></h3>
                    <small >Admin Fee (5%)</small>
                </div>
            </div>
        </div>
        <div class="col">
            <div class="card h-100">
                <div class="card-body text-center">
                    <h3 >₹<?= number_format($totalNet) ?></h3>
                    <small >Net Payout</small>
                </div>
            </div>
        </div>
    </div>
    <div class="row g-3 mb-4">
        <div class="col-12">
            <div class="alert alert-light border mb-0 small">
                <i class="fas fa-receipt me-1"></i>
                Voucher formula per entry: <strong>Gross − 5% TDS (194H) − 5% Admin fee = Net payable</strong>.
            </div>
        </div>
    </div>

    <!-- Bank Bulk Payout Engine (NEFT/RTGS CSV + UTR reconciliation) -->
    <?php if (in_array($batch['status'] ?? '', ['approved', 'processing', 'completed'], true)): ?>
        <div class="card mb-4 border-success">
            <div class="card-header bg-success text-white">
                <h5 class="mb-0"><i class="fas fa-university me-2"></i>Bank Bulk Payout (NEFT/RTGS)</h5>
            </div>
            <div class="card-body">
                <div class="row align-items-center">
                    <div class="col-md-7">
                        <p class="mb-2"><strong>Step 1 — Export Bank File:</strong> download the Corporate NetBanking bulk-upload CSV (Beneficiary, Account, IFSC, Net Amount after 194H TDS, NEFT/RTGS split, Reference <code>APS-COMM-{batch}-{entry}</code>).</p>
                        <div class="btn-group" aria-label="Export bank file">
                            <a href="<?= BASE_URL ?>/admin/payout-batches/<?= intval($batch['id']) ?>/export-bank-csv?format=generic" class="btn btn-sm btn-outline-success"><i class="fas fa-download me-1"></i>Generic CSV</a>
                            <a href="<?= BASE_URL ?>/admin/payout-batches/<?= intval($batch['id']) ?>/export-bank-csv?format=sbi" class="btn btn-sm btn-outline-success"><i class="fas fa-download me-1"></i>SBI CMP</a>
                            <a href="<?= BASE_URL ?>/admin/payout-batches/<?= intval($batch['id']) ?>/export-bank-csv?format=icici" class="btn btn-sm btn-outline-success"><i class="fas fa-download me-1"></i>ICICI Bank</a>
                            <a href="<?= BASE_URL ?>/admin/payout-batches/<?= intval($batch['id']) ?>/export-bank-csv?format=hdfc" class="btn btn-sm btn-outline-success"><i class="fas fa-download me-1"></i>HDFC</a>
                        </div>
                    </div>
                    <div class="col-md-5 text-md-end mt-3 mt-md-0">
                        <p class="mb-2"><strong>Step 2 — Import UTR Report:</strong> after the bank processes the file, upload its reconciliation CSV to auto-mark payouts completed with UTR + SMS/WhatsApp alerts.</p>
                        <button class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#utrImportModal"><i class="fas fa-upload me-1"></i>Import Bank UTR File</button>
                    </div>
                </div>
            </div>
        </div>
    <?php endif; ?>

    <!-- Auto-Populate (for draft batches) -->
    <?php if ($batch['status'] === 'draft'): ?>
        <div class="card mb-4">
            <div class="card-header">
                <h5 ><i class="fas fa-magic me-2"></i> Auto-populate with Pending Entries</h5>
            </div>
            <div class="card-body">
                <form method="POST" action="<?= BASE_URL ?>/admin/payout-batches/populate/<?= $batch['id'] ?>">
                    <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?? '' ?>">
                    <div class="row">
                        <div class="col-md-3">
                            <label for="populate_type" class="form-label">Type Filter</label>
                            <select aria-label="Populate type" id="populate_type" name="populate_type" class="form-select form-select-sm">
                                <option value="">All Types</option>
                                <option value="direct_sale">Direct Sale</option>
                                <option value="override">Override</option>
                                <option value="rank_bonus">Rank Bonus</option>
                                <option value="level_bonus">Level Bonus</option>
                                <option value="matching_bonus">Matching Bonus</option>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label for="populate_from" class="form-label">Date From</label>
                            <input aria-label="Populate from" type="date" id="populate_from" name="populate_from" class="form-control form-control-sm">
                        </div>
                        <div class="col-md-3">
                            <label for="populate_to" class="form-label">Date To</label>
                            <input aria-label="Populate to" type="date" id="populate_to" name="populate_to" class="form-control form-control-sm">
                        </div>
                        <div class="col-md-3 d-flex align-items-end">
                            <button type="submit" class="btn btn-success btn-sm w-100"><i class="fas fa-plus me-1"></i> Add Entries</button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    <?php endif; ?>

    <!-- Entries Table -->
    <div class="card">
        <div class="card-header">
            <h5 ><i class="fas fa-list me-2"></i> Payout Entries (<?= number_format($total_entries) ?>)</h5>
        </div>
        <div class="card-body p-0">
            <?php if (empty($entries)): ?>
                <div class="text-center p-4">
                    <i class="fas fa-inbox fa-2x"></i>
                    <p >No entries in this batch yet.</p>
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-dark table-hover mb-0">
                        <thead>
                            <tr >
                                <th scope="col" >#</th>
                                <th scope="col" >Beneficiary</th>
                                <th scope="col" >Type</th>
                                <th scope="col" >Gross (₹)</th>
                                <th scope="col" >TDS (₹)</th>
                                <th scope="col" >Admin (₹)</th>
                                <th scope="col" >Net (₹)</th>
                                <th scope="col" >Status</th>
                                <th scope="col" >Ref</th>
                                <?php if ($batch['status'] === 'processing'): ?>
                                    <th scope="col" >Action</th>
                                <?php endif; ?>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($entries as $e): ?>
                                <tr >
                                    <td><?= $e['id'] ?></td>
                                    <td><?= htmlspecialchars($e['beneficiary_name'] ?? 'User #' . $e['beneficiary_user_id']) ?></td>
                                    <td><span class="badge bg-info"><?= $e['commission_type'] ?? 'N/A' ?></span></td>
                                    <td>₹<?= number_format(floatval($e['amount'])) ?></td>
                                    <td >₹<?= number_format(floatval($e['tds_amount'])) ?></td>
                                    <td >₹<?= number_format(floatval($e['admin_fee'] ?? 0)) ?></td>
                                    <td >₹<?= number_format(floatval($e['net_amount'])) ?></td>
                                    <td>
                                        <?php
                                        $eColors = ['pending' => '#ffc107', 'processing' => '#17a2b8', 'completed' => '#28a745', 'failed' => '#dc3545', 'cancelled' => PAYOUT_COLOR_MUTED];
                                        $ec = $eColors[$e['status']] ?? PAYOUT_COLOR_MUTED;
                                        ?>
                                        <span ><?= ucfirst($e['status']) ?></span>
                                    </td>
                                    <td><small ><?= htmlspecialchars($e['payment_reference'] ?? '-') ?></small></td>
                                    <?php if ($batch['status'] === 'processing'): ?>
                                        <td>
                                            <?php if (in_array($e['status'], ['pending', 'processing'])): ?>
                                                <button class="btn btn-xs btn-outline-success" onclick="completeEntry(<?= $e['id'] ?>, '<?= $e['beneficiary_name'] ?>')">
                                                    <i class="fas fa-check"></i>
                                                </button>
                                            <?php endif; ?>
                                        </td>
                                    <?php endif; ?>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                        <tfoot>
                            <tr >
                                <td colspan="3"><strong >Total</strong></td>
                                <td><strong>₹<?= number_format(array_sum(array_map(fn($e) => floatval($e['amount']), $entries))) ?></strong></td>
                                <td><strong >₹<?= number_format(array_sum(array_map(fn($e) => floatval($e['tds_amount']), $entries))) ?></strong></td>
                                <td><strong >₹<?= number_format(array_sum(array_map(fn($e) => floatval($e['admin_fee'] ?? 0), $entries))) ?></strong></td>
                                <td><strong >₹<?= number_format(array_sum(array_map(fn($e) => floatval($e['net_amount']), $entries))) ?></strong></td>
                                <td colspan="3"></td>
                            </tr>
                        </tfoot>
                    </table>
                </div>

                <?php if ($entry_total_pages > 1): ?>
                    <div class="d-flex justify-content-between align-items-center p-3">
                        <small >Page <?= $entry_page ?> of <?= $entry_total_pages ?></small>
                        <div>
                            <?php for ($i = max(1, $entry_page - 2); $i <= min($entry_total_pages, $entry_page + 2); $i++): ?>
                                <a href="?page=<?= $i ?>" class="btn btn-sm <?= $i === $entry_page ? 'btn-success' : 'btn-outline-secondary' ?>"><?= $i ?></a>
                            <?php endfor; ?>
                        </div>
                    </div>
                <?php endif; ?>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Reject Modal -->
<div class="modal fade" id="rejectModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Reject Batch</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" action="<?= BASE_URL ?>/admin/payout-batches/reject/<?= $batch['id'] ?>">
                <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?? '' ?>">
                <div class="modal-body">
                    <label for="reject_reason" class="form-label">Reason for rejection</label>
                    <textarea aria-label="Reason" id="reject_reason" name="reason" class="form-control" rows="3" required></textarea>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-danger">Reject</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Complete Entry Modal -->
<div class="modal fade" id="completeModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Mark Payment Complete</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" action="<?= BASE_URL ?>/admin/payout-batches/complete-entry">
                <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?? '' ?>">
                <input type="hidden" name="batch_id" value="<?= $batch['id'] ?>">
                <input type="hidden" name="entry_id" id="completeEntryId">
                <div class="modal-body">
                    <p >Mark payment for: <strong id="completeEntryName"></strong></p>
                    <label for="complete_payment_ref" class="form-label">Payment Reference (UTR/Ref No)</label>
                    <input aria-label="Complete payment ref" type="text" id="complete_payment_ref" name="payment_ref" class="form-control" placeholder="e.g. UTR123456789">
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-success">Mark Complete</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Payout Notes / Question System -->
<div class="card shadow-sm mt-4">
    <div class="card-header bg-white d-flex justify-content-between align-items-center">
        <h6 class="m-0 fw-bold text-primary"><i class="fas fa-comment-dots me-1"></i>Notes &amp; Questions</h6>
        <span class="badge bg-info"><?= count($payout_notes ?? []) ?> note(s)</span>
    </div>
    <div class="card-body aps-cp-card-body">
        <form method="POST" action="<?= BASE_URL ?>/admin/payout-batches/<?= intval($batch['id']) ?>/notes">
            <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?? '' ?>">
            <div class="row g-2 mb-3">
                <div class="col-md-4">
                    <label class="form-label small">Note Type</label>
                    <select name="note_type" class="form-select form-select-sm">
                        <option value="comment">Comment</option>
                        <option value="question">Question</option>
                        <option value="approval_note">Approval Note</option>
                        <option value="discrepancy">Discrepancy</option>
                        <option value="followup">Follow-up</option>
                    </select>
                </div>
                <div class="col-md-6">
                    <label class="form-label small">Note</label>
                    <textarea name="note" class="form-control form-control-sm" rows="2" placeholder="Add a note or question about this payout batch..." required></textarea>
                </div>
                <div class="col-md-2 d-flex align-items-end">
                    <button type="submit" class="btn btn-primary btn-sm w-100">Add</button>
                </div>
            </div>
        </form>

        <?php if (!empty($payout_notes)): ?>
            <div class="table-responsive">
                <table class="table table-sm table-hover">
                    <thead>
                        <tr>
                            <th style="width: 160px;">Author / Role</th>
                            <th style="width: 110px;">Type</th>
                            <th>Note</th>
                            <th style="width: 150px;">Created</th>
                            <th style="width: 100px;">Status</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($payout_notes as $n): ?>
                        <tr>
                            <td>
                                <small class="text-muted d-block"><?= htmlspecialchars($n['author_name'] ?? 'Unknown') ?></small>
                                <span class="badge bg-secondary"><?= htmlspecialchars($n['author_role'] ?? '-') ?></span>
                            </td>
                            <td>
                                <span class="badge bg-<?= $n['note_type'] === 'question' ? 'info' : ($n['note_type'] === 'discrepancy' ? 'danger' : ($n['note_type'] === 'approval_note' ? 'success' : 'secondary')) ?>">
                                    <?= ucfirst(htmlspecialchars($n['note_type'])) ?>
                                </span>
                            </td>
                            <td><?= nl2br(htmlspecialchars($n['note'])) ?></td>
                            <td><small><?= date('d M Y H:i', strtotime($n['created_at'])) ?></small></td>
                            <td>
                                <?php if ((int)$n['is_resolved']): ?>
                                    <span class="badge bg-success">Resolved</span>
                                <?php else: ?>
                                    <form method="POST" action="<?= BASE_URL ?>/admin/payout-notes/<?= intval($n['id']) ?>/resolve" style="display:inline;">
                                        <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?? '' ?>">
                                        <button type="submit" class="btn btn-sm btn-outline-primary">Resolve</button>
                                    </form>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <div class="text-center text-muted py-3">
                <i class="fas fa-comment-slash fa-2x mb-2 opacity-50"></i>
                <p class="mb-0">No notes yet. Add a comment or question about this payout batch.</p>
            </div>
        <?php endif; ?>
    </div>
</div>

<script>
function completeEntry(id, name) {
    document.getElementById('completeEntryId').value = id;
    document.getElementById('completeEntryName').textContent = name;
    new bootstrap.Modal(document.getElementById('completeModal')).show();
}
</script>

<!-- UTR Reconciliation Import Modal -->
<div class="modal fade" id="utrImportModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="fas fa-upload me-2"></i>Import Bank UTR Reconciliation File</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" action="<?= BASE_URL ?>/admin/payout-batches/<?= intval($batch['id']) ?>/import-utr" enctype="multipart/form-data">
                <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?? '' ?>">
                <div class="modal-body">
                    <p class="text-muted small">Upload the bank's processed-report CSV. Rows match on <code>Payment Reference</code> (APS-COMM-{batch}-{entry}) or <code>Account Number + Amount</code>. Matched payouts flip to completed with UTR + auto SMS/WhatsApp alerts.</p>
                    <label for="utr_file_input" class="form-label">UTR CSV File (max 10MB)</label>
                    <input aria-label="Utr file input" type="file" id="utr_file_input" name="utr_file" class="form-control" accept=".csv" required>
                    <small class="text-muted">Expected columns: Reference, UTR, Amount, Account (header names are flexible).</small>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary"><i class="fas fa-upload me-1"></i>Import &amp; Reconcile</button>
                </div>
            </form>
        </div>
    </div>
</div>
