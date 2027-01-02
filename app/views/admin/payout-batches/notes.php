<?php
$notes = $payout_notes ?? [];
$batchId = (int)($payout_batch_id ?? 0);
$base = defined('BASE_URL') ? BASE_URL : '';
$csrf = '';
try { $csrf = class_exists(\App\Core\CSRFProtection::class) ? \App\Core\CSRFProtection::csrfField() : ''; } catch (\Throwable $e) { $csrf = ''; }
?>
<div class="container-fluid">
    <div class="row mb-4">
        <div class="col-8">
            <h2><i class="fas fa-sticky-note me-2"></i> Payout Batch Notes / Questions</h2>
            <p class="text-muted mb-0">Internal audit trail for batch #<?= $batchId ?>. Use this for questions, discrepancies, and approvals.</p>
        </div>
        <div class="col-4 text-end">
            <a href="<?= htmlspecialchars($base) ?>/admin/payout-batches/<?= $batchId ?>" class="btn btn-outline-secondary"><i class="fas fa-arrow-left me-1"></i> Back to Batch</a>
        </div>
    </div>

    <div class="card border-0 shadow-sm mb-4">
        <div class="card-header bg-white"><strong>Add Note / Question</strong></div>
        <div class="card-body">
            <form method="post" action="<?= htmlspecialchars($base) ?>/admin/payout-batches/<?= $batchId ?>/notes">
                <?= $csrf ?>
                <div class="row g-2">
                    <div class="col-md-3">
                        <label class="form-label">Type</label>
                        <select name="note_type" class="form-select">
                            <option value="comment">Comment</option>
                            <option value="question">Question</option>
                            <option value="discrepancy">Discrepancy</option>
                            <option value="approval_note">Approval Note</option>
                            <option value="followup">Follow-up</option>
                        </select>
                    </div>
                    <div class="col-md-7">
                        <label class="form-label">Note <span class="text-danger">*</span></label>
                        <input type="text" name="note" class="form-control" required maxlength="2000" placeholder="Write question/note for finance/ops/admin...">
                    </div>
                    <div class="col-md-2 d-flex align-items-end">
                        <button type="submit" class="btn btn-primary w-100"><i class="fas fa-plus me-1"></i>Add</button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <div class="card border-0 shadow-sm">
        <div class="card-header bg-white d-flex justify-content-between align-items-center">
            <strong>Notes</strong>
            <span class="badge bg-secondary"><?= count($notes) ?></span>
        </div>
        <div class="card-body p-0">
            <?php if (empty($notes)): ?>
                <div class="p-4 text-muted">No notes/questions yet.</div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-sm align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>When</th>
                                <th>Type</th>
                                <th>Author</th>
                                <th>Note</th>
                                <th>Status</th>
                                <th></th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php foreach ($notes as $n): ?>
                            <?php $resolved = (int)($n['is_resolved'] ?? 0) === 1; ?>
                            <tr>
                                <td class="small text-muted"><?= htmlspecialchars((string)($n['created_at'] ?? '')) ?></td>
                                <td><span class="badge bg-light text-dark border"><?= htmlspecialchars((string)($n['note_type'] ?? 'comment')) ?></span></td>
                                <td class="small"><?= htmlspecialchars((string)($n['author_name'] ?? 'Admin')) ?> <span class="text-muted">(<?= htmlspecialchars((string)($n['author_role'] ?? '')) ?>)</span></td>
                                <td><?= htmlspecialchars((string)($n['note'] ?? '')) ?></td>
                                <td>
                                    <?php if ($resolved): ?>
                                        <span class="badge bg-success">Resolved</span>
                                    <?php else: ?>
                                        <span class="badge bg-warning text-dark">Open</span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-end">
                                    <?php if (!$resolved): ?>
                                        <form method="post" action="<?= htmlspecialchars($base) ?>/admin/payout-notes/<?= (int)$n['id'] ?>/resolve" class="d-inline">
                                            <?= $csrf ?>
                                            <button type="submit" class="btn btn-sm btn-outline-success">Resolve</button>
                                        </form>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>
