<?php
$rows = $rows ?? [];
$dailyCap = (int) ($daily_cap ?? 0);
$esc = static fn ($value): string => htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
$flashSuccess = $this->getFlash('success');
$flashError = $this->getFlash('error');
?>
<div class="container-fluid py-4">
    <div class="mb-4">
        <h4 class="mb-1"><i class="fas fa-balance-scale me-2 text-primary"></i>Lead Assignment Fairness</h4>
        <p class="text-muted mb-0">Per-assignee open lead load from leads.assigned_to. Daily cap for new assignments (from SmartLeadAssignmentService): <strong><?= $dailyCap > 0 ? $dailyCap : '—' ?></strong> per day. Assigned today = created today and still active.</p>
    </div>

    <?php if ($flashSuccess): ?>
        <div class="alert alert-success alert-dismissible fade show"><?= $esc($flashSuccess) ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
    <?php endif; ?>
    <?php if ($flashError): ?>
        <div class="alert alert-danger alert-dismissible fade show"><?= $esc($flashError) ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
    <?php endif; ?>

    <?php if (empty($rows)): ?>
        <div class="alert alert-info">No leads are currently assigned to anyone.</div>
    <?php else: ?>
    <div class="card border-0 shadow-sm"><div class="card-body">
        <div class="table-responsive">
            <table class="table table-sm align-middle mb-0 aps-mcards">
                <thead>
                    <tr>
                        <th>Assignee</th><th>Role</th><th>Active leads</th><th>Assigned today</th><th>Flag</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($rows as $r): ?>
                    <?php
                    $assignedToday = (int) ($r['assigned_today'] ?? 0);
                    $overCap = $dailyCap > 0 && $assignedToday > $dailyCap;
                    ?>
                    <tr>
                        <td data-label="Assignee"><?= $esc($r['name'] ?? 'Unknown user') ?> <small class="text-muted">#<?= (int) ($r['user_id'] ?? 0) ?></small></td>
                        <td data-label="Role"><?= $esc($r['role'] ?? '') ?></td>
                        <td data-label="Active leads"><?= (int) ($r['active_leads'] ?? 0) ?></td>
                        <td data-label="Assigned today"><?= $assignedToday ?><?= $dailyCap > 0 ? ' / ' . $dailyCap : '' ?></td>
                        <td data-label="Flag">
                            <?php if ($overCap): ?>
                                <span class="badge bg-danger">Over daily cap</span>
                            <?php else: ?>
                                <span class="text-muted">—</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div></div>
    <?php endif; ?>
</div>
