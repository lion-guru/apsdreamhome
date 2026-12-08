<?php
$rows = $rows ?? [];
$esc = static fn ($v): string => htmlspecialchars((string) ($v ?? ''), ENT_QUOTES, 'UTF-8');
$statusBadge = [
    'open' => 'warning', 'in_progress' => 'primary', 'on_hold' => 'secondary',
    'resolved' => 'success', 'closed' => 'dark', 'reopened' => 'danger',
];
$priorityBadge = ['low' => 'secondary', 'normal' => 'info', 'medium' => 'info', 'high' => 'warning', 'urgent' => 'danger', 'critical' => 'dark'];
?>
<div class="container-fluid py-4">
    <div class="mb-4">
        <h4 class="mb-1"><i class="fas fa-life-ring me-2 text-primary"></i>Complaints Assigned to Me</h4>
        <p class="text-muted mb-0">Customer support tickets the admin desk has assigned to you. This is your work queue — please contact the customer and coordinate the resolution; status/reply updates are recorded on the admin ticket desk.</p>
    </div>

    <?php if (empty($rows)): ?>
        <div class="alert alert-info">No customer complaints are assigned to you right now.</div>
    <?php else: ?>
    <div class="card border-0 shadow-sm"><div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead><tr>
                <th scope="col">Ticket</th><th scope="col">Customer</th><th scope="col">Subject</th>
                <th scope="col">Priority</th><th scope="col">Status</th><th scope="col">Response by (SLA)</th><th scope="col">Filed</th>
            </tr></thead>
            <tbody>
            <?php foreach ($rows as $t): ?>
                <tr>
                    <td class="small"><a href="<?= BASE_URL ?>/associate/complaints/<?= (int) $t['id'] ?>"><?= $esc($t['ticket_number'] ?? ('#' . (int) $t['id'])) ?></a></td>
                    <td><?= $esc($t['customer_name'] ?? 'Customer') ?><br><span class="small text-muted"><?= $esc($t['customer_phone'] ?? '') ?></span></td>
                    <td>
                        <strong class="small"><?= $esc($t['subject'] ?? '') ?></strong><br>
                        <span class="small text-muted"><?= $esc(mb_substr((string) ($t['message'] ?? ''), 0, 140)) ?></span>
                    </td>
                    <td><span class="badge bg-<?= $priorityBadge[strtolower((string) ($t['priority'] ?? ''))] ?? 'secondary' ?>"><?= $esc(ucfirst((string) ($t['priority'] ?? ''))) ?></span></td>
                    <td><span class="badge bg-<?= $statusBadge[$t['status'] ?? ''] ?? 'secondary' ?>"><?= $esc(ucwords(str_replace('_', ' ', (string) ($t['status'] ?? '')))) ?></span></td>
                    <td class="small">
                        <?php if (!empty($t['sla_deadline'])): ?>
                            <?= $esc($t['sla_deadline']) ?>
                            <?php if (!empty($t['sla_breached'])): ?><span class="badge bg-danger">overdue</span><?php endif; ?>
                        <?php else: ?>
                            <span class="text-muted">—</span>
                        <?php endif; ?>
                    </td>
                    <td class="small"><?= $esc($t['created_at'] ?? '') ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div></div>
    <?php endif; ?>
</div>
