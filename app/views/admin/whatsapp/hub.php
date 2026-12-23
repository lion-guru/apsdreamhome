<?php
/** WhatsApp Business workflow hub. */
$base = rtrim((string)(defined('BASE_URL') ? BASE_URL : ''), '/');
$stats = $stats ?? [];
$recent = $recent ?? [];
?>
<div class="container-fluid py-4">
    <div class="row align-items-center mb-4 g-2">
        <div class="col">
            <h4 class="fw-bold mb-1"><i class="fab fa-whatsapp me-2 text-success"></i>WhatsApp Business Hub</h4>
            <p class="text-muted small mb-0">End-to-end catalog messaging workflow — configure &rarr; sync feed &rarr; preview &rarr; dry-run &rarr; send &rarr; monitor.</p>
        </div>
        <div class="col-auto">
            <a href="<?= e($base) ?>/admin/whatsapp/settings" class="btn btn-sm btn-outline-secondary">Settings</a>
            <a href="<?= e($base) ?>/admin/whatsapp/catalog-send" class="btn btn-sm btn-primary">Catalog Sender</a>
        </div>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-md-3"><div class="card shadow-sm h-100"><div class="card-body">
            <div class="text-muted small">Cloud API</div>
            <div class="fw-bold"><?= !empty($configured) ? 'Credentials Saved' : 'Not Configured' ?></div>
            <div class="small text-muted"><?= htmlspecialchars((string)($api_version ?? 'v21.0'), ENT_QUOTES, 'UTF-8') ?></div>
        </div></div></div>
        <div class="col-md-3"><div class="card shadow-sm h-100"><div class="card-body">
            <div class="text-muted small">Commerce Catalog ID</div>
            <div class="fw-bold small text-break"><?= !empty($catalog_id) ? htmlspecialchars(substr((string)$catalog_id, 0, 4) . '••••' . substr((string)$catalog_id, -4), ENT_QUOTES, 'UTF-8') : 'Not set' ?></div>
            <div class="small text-muted">Required for product_list / product</div>
        </div></div></div>
        <div class="col-md-3"><div class="card shadow-sm h-100"><div class="card-body">
            <div class="text-muted small">Active Available Plots</div>
            <div class="fw-bold"><?= (int)($active_plots ?? 0) ?></div>
            <div class="small text-muted">Mapped as <code>plot_&lt;id&gt;</code></div>
        </div></div></div>
        <div class="col-md-3"><div class="card shadow-sm h-100"><div class="card-body">
            <div class="text-muted small">Messages Logged</div>
            <div class="fw-bold"><?= (int)($stats['total'] ?? 0) ?></div>
            <div class="small text-muted">Delivered <?= (int)($stats['delivered'] ?? 0) ?> · Read <?= (int)($stats['read'] ?? 0) ?></div>
        </div></div></div>
    </div>

    <div class="card shadow-sm mb-4">
        <div class="card-header bg-white py-2 fw-bold small"><i class="fas fa-sitemap me-1 text-primary"></i>Workflow</div>
        <div class="card-body">
            <ol class="mb-3 small">
                <li><a href="<?= e($base) ?>/admin/whatsapp/settings">Settings</a>: save Phone Number ID, Access Token, Commerce Catalog ID, API Version (&ge; v21.0) and Webhook Verify Token.</li>
                <li>Add feed URL <code><?= e($base) ?>/api/whatsapp/catalog-feed</code> in Meta Commerce Manager &rarr; Catalog &rarr; Data Sources &rarr; Feed, and map <code>product_retailer_id</code> to your catalog ID.</li>
                <li><a href="<?= e($base) ?>/admin/whatsapp/catalog-preview">Catalog Preview</a>: verify active plots, prices and links.</li>
                <li><a href="<?= e($base) ?>/admin/whatsapp/catalog-send">Catalog Sender</a>: choose a lead or enter phone, select plots, pick <code>product_list</code> / <code>carousel</code> / <code>product</code>, review dry-run JSON.</li>
                <li>Approve an email/notification <code>carousel</code> template in Meta Business Manager before live Carousel sends; tick <strong>Live Send</strong> only when ready.</li>
                <li><a href="<?= e($base) ?>/admin/whatsapp/message-logs">Message Logs</a> + <code>/api/whatsapp/webhook</code> track <code>sent</code> / <code>delivered</code> / <code>read</code> and inbound replies.</li>
            </ol>
            <div class="d-flex flex-wrap gap-2">
                <a href="<?= e($base) ?>/admin/whatsapp/catalog-preview" class="btn btn-sm btn-outline-success">Catalog Preview</a>
                <a href="<?= e($base) ?>/admin/whatsapp/catalog-send" class="btn btn-sm btn-outline-primary">Multi-Product / Carousel Sender</a>
                <a href="<?= e($base) ?>/admin/whatsapp/message-logs" class="btn btn-sm btn-outline-secondary">Message Logs</a>
                <a href="<?= e($base) ?>/admin/whatsapp/templates" class="btn btn-sm btn-outline-secondary">Templates</a>
            </div>
        </div>
    </div>

    <div class="card shadow-sm">
        <div class="card-header bg-white py-2 fw-bold small">Recent WhatsApp Activity</div>
        <div class="table-responsive"><table class="table table-sm mb-0">
            <thead><tr><th>Phone</th><th>Direction</th><th>Type</th><th>Status</th><th>Created</th></tr></thead>
            <tbody>
                <?php if (!$recent): ?><tr><td colspan="5" class="text-muted small">No WhatsApp messages logged yet.</td></tr><?php endif; ?>
                <?php foreach ($recent as $r): ?>
                    <tr>
                        <td><?= htmlspecialchars((string)($r['phone_number'] ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= htmlspecialchars((string)($r['direction'] ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= htmlspecialchars((string)($r['message_type'] ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= htmlspecialchars((string)($r['status'] ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= htmlspecialchars((string)($r['created_at'] ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table></div>
    </div>
</div>
