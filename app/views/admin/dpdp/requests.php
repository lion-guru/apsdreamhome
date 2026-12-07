<?php
$rows = $rows ?? [];
$statusFilter = $status_filter ?? '';
$base = defined('BASE_URL') ? rtrim(BASE_URL, '/') : '';
?>
<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
        <div>
            <h4 class="mb-1"><i class="fas fa-user-shield me-2 text-primary"></i>DPDP Requests &amp; Consent Log</h4>
            <p class="text-muted mb-0"><?= (int)($total ?? 0) ?> record(s). Deletion requests are processed manually after identity verification — this page is read-only.</p>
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
</div>
