<?php
$ticket = $ticket ?? null;
$replies = $replies ?? [];
$esc = static fn ($v): string => htmlspecialchars((string) ($v ?? ''), ENT_QUOTES, 'UTF-8');
$statusBadge = [
    'open' => 'warning', 'in_progress' => 'primary', 'on_hold' => 'secondary',
    'resolved' => 'success', 'closed' => 'dark', 'reopened' => 'danger',
];
?>
<div class="container-fluid py-4">
    <div class="mb-4 d-flex justify-content-between align-items-start flex-wrap gap-2">
        <div>
            <h4 class="mb-1"><i class="fas fa-life-ring me-2 text-primary"></i><?= $esc($ticket['ticket_number'] ?? ('Ticket #' . (int) ($ticket['id'] ?? 0))) ?></h4>
            <p class="text-muted mb-0"><?= $esc($ticket['subject'] ?? '') ?></p>
        </div>
        <a class="btn btn-outline-secondary btn-sm" href="<?= BASE_URL ?>/associate/complaints"><i class="fas fa-arrow-left me-1"></i>All assigned complaints</a>
    </div>

    <div class="row g-3">
        <div class="col-md-4">
            <div class="card border-0 shadow-sm"><div class="card-body">
                <h6 class="mb-3">Ticket details</h6>
                <dl class="row small mb-0">
                    <dt class="col-5 text-muted">Customer</dt><dd class="col-7"><?= $esc($ticket['customer_name'] ?? 'Customer') ?></dd>
                    <dt class="col-5 text-muted">Phone</dt><dd class="col-7"><?= $esc($ticket['customer_phone'] ?? '') ?></dd>
                    <dt class="col-5 text-muted">Email</dt><dd class="col-7"><?= $esc($ticket['customer_email'] ?? '') ?></dd>
                    <dt class="col-5 text-muted">Category</dt><dd class="col-7"><?= $esc($ticket['category'] ?? '—') ?></dd>
                    <dt class="col-5 text-muted">Priority</dt><dd class="col-7"><?= $esc(ucfirst((string) ($ticket['priority'] ?? ''))) ?></dd>
                    <dt class="col-5 text-muted">Status</dt><dd class="col-7"><span class="badge bg-<?= $statusBadge[$ticket['status'] ?? ''] ?? 'secondary' ?>"><?= $esc(ucwords(str_replace('_', ' ', (string) ($ticket['status'] ?? '')))) ?></span></dd>
                    <dt class="col-5 text-muted">Response by</dt><dd class="col-7"><?= $esc($ticket['sla_deadline'] ?? '—') ?><?php if (!empty($ticket['sla_breached'])): ?> <span class="badge bg-danger">overdue</span><?php endif; ?></dd>
                    <dt class="col-5 text-muted">Filed</dt><dd class="col-7"><?= $esc($ticket['created_at'] ?? '') ?></dd>
                </dl>
                <p class="small text-muted mt-3 mb-0">Resolution updates are recorded by the support desk on the ticket — please coordinate with the customer directly and keep the desk informed.</p>
            </div></div>
        </div>
        <div class="col-md-8">
            <div class="card border-0 shadow-sm mb-3"><div class="card-body">
                <h6 class="mb-2">Customer message</h6>
                <p class="mb-0" style="white-space:pre-wrap"><?= $esc($ticket['message'] ?? '') ?></p>
            </div></div>

            <h6 class="mt-3 mb-2">Conversation</h6>
            <?php if (empty($replies)): ?>
                <div class="alert alert-info">No replies yet.</div>
            <?php else: ?>
                <?php foreach ($replies as $r): $isStaff = !empty($r['is_admin']); ?>
                <div class="card border-0 shadow-sm mb-2"><div class="card-body py-2">
                    <div class="d-flex justify-content-between flex-wrap gap-2">
                        <strong class="small"><?= $esc($r['author_name'] ?? ($isStaff ? 'Support desk' : 'Customer')) ?></strong>
                        <span class="small text-muted"><?= $esc($r['created_at'] ?? '') ?></span>
                    </div>
                    <span class="badge bg-<?= $isStaff ? 'primary' : 'secondary' ?> mb-1"><?= $isStaff ? 'Support desk' : 'Customer' ?></span>
                    <p class="mb-0 small" style="white-space:pre-wrap"><?= $esc($r['message'] ?? '') ?></p>
                </div></div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>
</div>
