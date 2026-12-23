<?php
/** WhatsApp delivery / inbound logs. */
$base = rtrim((string)(defined('BASE_URL') ? BASE_URL : ''), '/');
$logs = $logs ?? [];
$filter = (string)($status_filter ?? '');
$statuses = ['sent', 'delivered', 'read', 'failed', 'pending'];
?>
<div class="container-fluid py-4">
    <div class="row align-items-center mb-3 g-2">
        <div class="col">
            <h4 class="fw-bold mb-1"><i class="fas fa-comment-dots me-2 text-success"></i>WhatsApp Message Logs</h4>
            <p class="text-muted small mb-0">Outbound catalog messages, status callbacks (<code>sent</code> / <code>delivered</code> / <code>read</code>) and inbound replies.</p>
        </div>
        <div class="col-auto">
            <a href="<?= e($base) ?>/admin/whatsapp/hub" class="btn btn-sm btn-outline-secondary">Hub</a>
            <a href="<?= e($base) ?>/admin/whatsapp/catalog-send" class="btn btn-sm btn-primary">Catalog Sender</a>
        </div>
    </div>

    <div class="mb-3 d-flex flex-wrap gap-2">
        <a href="<?= e($base) ?>/admin/whatsapp/message-logs" class="btn btn-sm <?= $filter === '' ? 'btn-primary' : 'btn-outline-secondary' ?>">All</a>
        <?php foreach ($statuses as $st): ?>
            <a href="<?= e($base) ?>/admin/whatsapp/message-logs?status=<?= e($st) ?>" class="btn btn-sm <?= $filter === $st ? 'btn-primary' : 'btn-outline-secondary' ?>"><?= e(ucfirst($st)) ?></a>
        <?php endforeach; ?>
    </div>

    <div class="card shadow-sm">
        <div class="table-responsive"><table class="table table-sm mb-0">
            <thead><tr><th>Created</th><th>Phone</th><th>Direction</th><th>Type</th><th>Status</th><th>WhatsApp Message ID</th></tr></thead>
            <tbody>
                <?php if (!$logs): ?><tr><td colspan="6" class="text-muted small">No messages match this filter.</td></tr><?php endif; ?>
                <?php foreach ($logs as $l): ?>
                    <tr>
                        <td><?= htmlspecialchars((string)($l['created_at'] ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= htmlspecialchars((string)($l['phone_number'] ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= htmlspecialchars((string)($l['direction'] ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= htmlspecialchars((string)($l['message_type'] ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= htmlspecialchars((string)($l['status'] ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
                        <td class="small text-muted text-break"><?= htmlspecialchars((string)($l['whatsapp_message_id'] ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table></div>
    </div>
</div>
