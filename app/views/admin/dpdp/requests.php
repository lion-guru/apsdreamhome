<?php
$rows = $rows ?? [];
$statusFilter = $status_filter ?? '';
$base = defined('BASE_URL') ? rtrim(BASE_URL, '/') : '';
?>
<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
        <div>
            <h4 class="mb-1"><i class="fas fa-user-shield me-2 text-primary"></i>DPDP Requests &amp; Consent Log</h4>
            <p class="text-muted mb-0"><?= (int)($total ?? 0) ?> consent record(s). Deletion requests below can be rejected here; admin-mediated offboarding is executed from this page after the checklist.</p>
        </div>
        <form method="GET" action="<?= $base ?>/admin/dpdp/requests" class="d-flex gap-2">
            <select aria-label="Status filter" name="status" class="form-select form-select-sm">
                <option value="">All statuses</option>
                <?php foreach (['pending', 'granted', 'withdrawn', 'completed'] as $s): ?>
                    <option value="<?= $s ?>" <?= $statusFilter === $s ? 'selected' : '' ?>><?= ucfirst($s) ?></option>
                <?php endforeach; ?>
            </select>
            <button class="btn btn-primary btn-sm" type="submit">Filter</button>
        </form>
    </div>

    <div class="card border-0 shadow-sm"><div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead><tr><th scope="col">When</th><th scope="col">User</th><th scope="col">Type</th><th scope="col">Status</th><th scope="col">Source</th><th scope="col">IP</th><th scope="col">Note</th></tr></thead>
            <tbody>
            <?php if (empty($rows)): ?>
                <tr><td colspan="7" class="text-center text-muted py-4">No consent records yet.</td></tr>
            <?php endif; ?>
            <?php foreach ($rows as $r): ?>
                <tr>
                    <td class="text-nowrap"><small><?= htmlspecialchars($r['created_at'] ?? '') ?></small></td>
                    <td><?= htmlspecialchars($r['user_name'] ?? ('#' . (int)($r['user_id'] ?? 0))) ?><?php if (!empty($r['user_email'])): ?> <small class="text-muted"><?= htmlspecialchars($r['user_email']) ?></small><?php endif; ?></td>
                    <td><?= htmlspecialchars($r['consent_type'] ?? '') ?></td>
                    <td><span class="badge bg-<?= ($r['status'] ?? '') === 'pending' ? 'warning text-dark' : (($r['status'] ?? '') === 'granted' ? 'success' : 'secondary') ?>"><?= htmlspecialchars($r['status'] ?? '') ?></span></td>
                    <td><?= htmlspecialchars($r['source'] ?? '') ?></td>
                    <td><small><?= htmlspecialchars($r['ip_address'] ?? '') ?></small></td>
                    <td><small><?= htmlspecialchars(mb_substr((string)($r['note'] ?? ''), 0, 120)) ?></small></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div></div>

    <?php
    $deletionRequests = $deletion_requests ?? [];
    $csrf = htmlspecialchars($_SESSION['csrf_token'] ?? '', ENT_QUOTES, 'UTF-8');
    $statusClasses = ['scheduled' => 'warning text-dark', 'admin_mediated' => 'info text-dark', 'cancelled' => 'secondary', 'rejected' => 'danger', 'executed' => 'success'];
    ?>
    <div class="card border-0 shadow-sm mt-4">
        <div class="card-header bg-white fw-bold d-flex justify-content-between align-items-center">
            <span><i class="fas fa-user-slash me-1 text-danger"></i>Account deletion requests</span>
            <span class="badge bg-secondary"><?= count($deletionRequests) ?></span>
        </div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead><tr><th scope="col">#</th><th scope="col">User</th><th scope="col">Role at request</th><th scope="col">Status</th><th scope="col">Scheduled</th><th scope="col">Executed / finished</th><th scope="col">Action</th></tr></thead>
                <tbody>
                <?php if (empty($deletionRequests)): ?>
                    <tr><td colspan="7" class="text-center text-muted py-4">No deletion requests yet.</td></tr>
                <?php endif; ?>
                <?php foreach ($deletionRequests as $dr): $drId = (int)($dr['id'] ?? 0); $drStatus = (string)($dr['status'] ?? ''); ?>
                    <tr>
                        <td class="font-monospace small">#<?= $drId ?></td>
                        <td><?= htmlspecialchars((string)($dr['user_name'] ?? ('#' . (int)($dr['user_id'] ?? 0)))) ?>
                            <div class="small text-muted"><?= htmlspecialchars((string)($dr['user_email'] ?? '')) ?></div></td>
                        <td><small><?= htmlspecialchars((string)($dr['role_at_request'] ?? '')) ?></small></td>
                        <td><span class="badge bg-<?= $statusClasses[$drStatus] ?? 'secondary' ?>"><?= htmlspecialchars(str_replace('_', ' ', $drStatus)) ?></span></td>
                        <td><small><?= htmlspecialchars((string)($dr['scheduled_for'] ?? '—')) ?></small></td>
                        <td><small><?= htmlspecialchars((string)($dr['executed_at'] ?? $dr['cancelled_at'] ?? $dr['rejected_at'] ?? '—')) ?></small>
                            <?php if (!empty($dr['anonymized_email'])): ?><div class="small text-muted">→ <?= htmlspecialchars((string)$dr['anonymized_email']) ?></div><?php endif; ?></td>
                        <td>
                            <?php if (in_array($drStatus, ['scheduled', 'admin_mediated'], true)): ?>
                                <form method="POST" action="<?= $base ?>/admin/dpdp/deletion/<?= $drId ?>/reject" class="d-flex gap-1 mb-1" onsubmit="return confirm('Reject this deletion request?')">
                                    <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
                                    <input aria-label="Reason" name="reason" class="form-control form-control-sm" placeholder="Reason (optional)" maxlength="150">
                                    <button class="btn btn-sm btn-outline-danger" type="submit">Reject</button>
                                </form>
                                <?php if ($drStatus === 'admin_mediated'): ?>
                                    <?php $ck = is_array($dr['checklist'] ?? null) ? $dr['checklist'] : []; ?>
                                    <div class="small text-muted mb-1">
                                        Downline: <strong><?= (int)($ck['downline'] ?? 0) ?></strong> ·
                                        Pending commission: <strong>₹<?= number_format((float)($ck['pending_commission_amount'] ?? 0), 2) ?></strong> (<?= (int)($ck['pending_commission_count'] ?? 0) ?>) ·
                                        Open leads: <strong><?= (int)($ck['open_leads'] ?? 0) ?></strong>
                                    </div>
                                    <form method="POST" action="<?= $base ?>/admin/dpdp/deletion/<?= $drId ?>/execute" class="d-flex gap-1" onsubmit="return confirm('Anonymize this account now? Sessions and tokens will be revoked; financial rows are retained.')">
                                        <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
                                        <label class="form-check small d-flex align-items-center gap-1 mb-0">
                                            <input class="form-check-input" type="checkbox" name="force" value="1">
                                            force (blockers remain)
                                        </label>
                                        <button class="btn btn-sm btn-outline-warning" type="submit">Anonymize now</button>
                                    </form>
                                <?php endif; ?>
                            <?php else: ?>
                                <span class="text-muted small">—</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <div class="card-footer bg-white small text-muted">
            Scheduled requests are anonymized by the nightly executor after the 30-day grace window (dry-run unless the runner is live).
            Accounts are anonymized, never hard-deleted: financial rows are retained 8 years (tax) and KYC 5 years (PMLA).
            Requests from associate/agent/staff stay <em>admin mediated</em> for a human offboarding (settle commissions → reassign leads → deactivate).
        </div>
    </div>
</div>
