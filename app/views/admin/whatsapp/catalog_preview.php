<?php
/** Active plots preview as mapped to Meta Commerce catalog. */
$base = rtrim((string)(defined('BASE_URL') ? BASE_URL : ''), '/');
$items = $items ?? [];
?>
<div class="container-fluid py-4">
    <div class="row align-items-center mb-3 g-2">
        <div class="col">
            <h4 class="fw-bold mb-1"><i class="fas fa-box-open me-2 text-success"></i>WhatsApp Catalog Preview</h4>
            <p class="text-muted small mb-0">Active available plots mapped to <code>product_retailer_id</code> for Meta Commerce Manager. Feed includes active properties too.</p>
        </div>
        <div class="col-auto">
            <a href="<?= e($base) ?>/admin/whatsapp/hub" class="btn btn-sm btn-outline-secondary">Hub</a>
            <a href="<?= e($base) ?>/admin/whatsapp/catalog-send" class="btn btn-sm btn-primary">Open Sender</a>
        </div>
    </div>

    <div class="card shadow-sm mb-3">
        <div class="card-body small">
            <div class="mb-1"><strong>Meta Feed URL:</strong> <code id="waFeedUrl"><?= htmlspecialchars((string)($feed_url ?? ''), ENT_QUOTES, 'UTF-8') ?></code>
                <button type="button" class="btn btn-sm btn-outline-secondary ms-2" onclick="navigator.clipboard && navigator.clipboard.writeText(document.getElementById('waFeedUrl').textContent)">Copy</button></div>
            <div><strong>Formats:</strong> <code>?format=xml</code> (default, Meta Commerce), <code>?format=json</code>, <code>?format=csv</code> &nbsp;·&nbsp; <strong>Catalog ID:</strong> <?= !empty($catalog_id) ? htmlspecialchars((string)$catalog_id, ENT_QUOTES, 'UTF-8') : 'Not configured in Settings' ?> &nbsp;·&nbsp; <strong>API:</strong> <?= htmlspecialchars((string)($api_version ?? 'v21.0'), ENT_QUOTES, 'UTF-8') ?></div>
        </div>
    </div>

    <div class="card shadow-sm">
        <div class="card-header bg-white py-2 small fw-bold">Active Plot Items (<?= count($items) ?>)</div>
        <div class="table-responsive"><table class="table table-sm mb-0">
            <thead><tr><th>retailer_id</th><th>Title</th><th>Colony / Location</th><th>Area (sqft)</th><th>Price (INR)</th><th>Image</th><th>Link</th></tr></thead>
            <tbody>
                <?php if (!$items): ?><tr><td colspan="7" class="text-muted small">No active available plots found.</td></tr><?php endif; ?>
                <?php foreach ($items as $item): ?>
                    <tr>
                        <td><code><?= htmlspecialchars((string)($item['product_retailer_id'] ?? ''), ENT_QUOTES, 'UTF-8') ?></code></td>
                        <td><?= htmlspecialchars((string)($item['title'] ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= htmlspecialchars(trim((string)($item['colony'] ?? '') . ' ' . (string)($item['location'] ?? '')), ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= number_format((float)($item['area_sqft'] ?? 0), 0) ?></td>
                        <td><?= number_format((float)($item['price'] ?? 0), 0) ?></td>
                        <td><?= !empty($item['image_url']) ? '<a href="' . htmlspecialchars((string)$item['image_url'], ENT_QUOTES, 'UTF-8') . '" target="_blank" rel="noopener">Image</a>' : '<span class="text-muted">—</span>' ?></td>
                        <td><a href="<?= htmlspecialchars((string)($item['link'] ?? '#'), ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener">View</a></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table></div>
    </div>
</div>
