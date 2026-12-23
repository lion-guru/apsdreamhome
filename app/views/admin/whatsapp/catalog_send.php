<?php
/** Admin WhatsApp Multi-Product / Carousel sender view. */
$base = rtrim((string)(defined('BASE_URL') ? BASE_URL : ''), '/');
?>
<div class="container-fluid py-4">
    <div class="row mb-3">
        <div class="col">
            <h4 class="fw-bold mb-1"><i class="fab fa-whatsapp me-2 text-success"></i>WhatsApp Catalog &amp; Carousel Sender</h4>
            <p class="text-muted small mb-0">Send real active plots as a Multi-Product (<code>product_list</code>) or Interactive Carousel message. Dry-run by default — nothing is sent until you tick Live Send.</p>
        </div>
        <div class="col-auto">
            <a href="<?= e($base) ?>/admin/whatsapp/hub" class="btn btn-sm btn-outline-secondary">Hub</a>
            <a href="<?= e($base) ?>/admin/whatsapp/catalog-preview" class="btn btn-sm btn-outline-secondary">Catalog Preview</a>
            <a href="<?= e($base) ?>/admin/whatsapp/message-logs" class="btn btn-sm btn-outline-secondary">Logs</a>
            <a href="<?= e($base) ?>/admin/whatsapp/settings" class="btn btn-sm btn-outline-secondary">Settings</a>
        </div>
    </div>

    <div class="card shadow-sm mb-3">
        <div class="card-body">
            <div class="row g-3 mb-3">
                <div class="col-md-3">
                    <label class="form-label small fw-bold">Select Lead (optional)</label>
                    <select id="waLead" class="form-select">
                        <option value="">— Enter phone manually —</option>
                        <?php foreach (($leads ?? []) as $lead): ?>
                            <?php $leadPhone = preg_replace('/[^0-9]/', '', (string)($lead['whatsapp_number'] ?? $lead['phone'] ?? '')); ?>
                            <?php if (strlen($leadPhone) < 10) continue; ?>
                            <option value="<?= htmlspecialchars(substr($leadPhone, -10), ENT_QUOTES, 'UTF-8') ?>">
                                <?= htmlspecialchars((string)($lead['name'] ?? 'Lead') . ' — ' . substr($leadPhone, -10), ENT_QUOTES, 'UTF-8') ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label small fw-bold">Customer Phone (10 digits)</label>
                    <input type="text" id="waPhone" class="form-control" placeholder="9876543210" maxlength="15">
                </div>
                <div class="col-md-3">
                    <label class="form-label small fw-bold">Message Mode</label>
                    <select id="waMode" class="form-select">
                        <option value="product_list">Multi-Product (product_list)</option>
                        <option value="carousel">Interactive Carousel</option>
                        <option value="product">Single Product</option>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label small fw-bold">Catalog ID</label>
                    <input type="text" id="waCatalog" class="form-control" value="<?= htmlspecialchars((string)($catalog_id ?? ''), ENT_QUOTES, 'UTF-8') ?>" placeholder="Meta Commerce Catalog ID">
                </div>
                <div class="col-md-3">
                    <label class="form-label small fw-bold">Carousel Template Name</label>
                    <input type="text" id="waTemplate" class="form-control" value="carousel" placeholder="Approved Meta carousel template">
                </div>
                <div class="col-md-6">
                    <label class="form-label small fw-bold">Header</label>
                    <input type="text" id="waHeader" class="form-control" value="APS Dream Home — Available Plots">
                </div>
                <div class="col-md-6">
                    <label class="form-label small fw-bold">Body</label>
                    <input type="text" id="waBody" class="form-control" value="Explore our available plots and current pricing.">
                </div>
            </div>

            <label class="form-label small fw-bold">Select Active Plots (up to 30 for product_list, 10 for carousel)</label>
            <div class="row g-2 mb-3" style="max-height:260px;overflow-y:auto;">
                <?php if (empty($plots)): ?>
                    <div class="col-12 text-muted small">No active available plots found.</div>
                <?php else: ?>
                    <?php foreach ($plots as $p): ?>
                        <div class="col-md-4">
                            <label class="form-check small border rounded p-2">
                                <input class="form-check-input wa-plot" type="checkbox" name="plot_ids[]" value="<?= (int)$p['id'] ?>">
                                <?= htmlspecialchars(trim((string)($p['colony_name'] ?? '')) . ' — Plot ' . (string)($p['plot_number'] ?? $p['plot_code'] ?? $p['id']), ENT_QUOTES, 'UTF-8') ?>
                                <span class="text-muted">(<?= number_format((float)($p['total_price'] ?? 0)) ?> INR)</span>
                            </label>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>

            <div class="form-check mb-3">
                <input class="form-check-input" type="checkbox" id="waLive">
                <label class="form-check-label small fw-bold text-danger" for="waLive">Live Send (requires configured Meta credentials &amp; approved carousel template)</label>
            </div>
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars((string)($csrf_token ?? ''), ENT_QUOTES, 'UTF-8') ?>">
            <button type="button" id="waSendBtn" class="btn btn-primary btn-sm"><i class="fas fa-paper-plane me-1"></i> Build / Send Message</button>
        </div>
    </div>

    <div class="card shadow-sm">
        <div class="card-header bg-white py-2 small fw-bold">Payload Preview / API Response</div>
        <div class="card-body"><pre id="waResult" class="small mb-0" style="white-space:pre-wrap;">Dry-run JSON will appear here.</pre></div>
    </div>
</div>

<script>
(function() {
    const btn = document.getElementById('waSendBtn');
    if (!btn) return;
    const leadSelect = document.getElementById('waLead');
    if (leadSelect) {
        leadSelect.addEventListener('change', function() {
            if (leadSelect.value) document.getElementById('waPhone').value = leadSelect.value;
        });
    }
    btn.addEventListener('click', function() {
        const ids = Array.from(document.querySelectorAll('.wa-plot:checked')).map(el => el.value);
        const fd = new URLSearchParams();
        fd.set('csrf_token', <?= json_encode((string)($csrf_token ?? ''), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT) ?>);
        fd.set('phone', document.getElementById('waPhone').value);
        fd.set('mode', document.getElementById('waMode').value);
        fd.set('catalog_id', document.getElementById('waCatalog').value);
        fd.set('header', document.getElementById('waHeader').value);
        fd.set('body', document.getElementById('waBody').value);
        fd.set('template_name', document.getElementById('waTemplate').value);
        if (document.getElementById('waLive').checked) fd.set('live_send', '1');
        ids.forEach(id => fd.append('plot_ids[]', id));
        fetch(<?= json_encode(e($base) . '/admin/whatsapp/catalog-send') ?>, {
            method: 'POST',
            credentials: 'same-origin',
            headers: {'Content-Type': 'application/x-www-form-urlencoded'},
            body: fd.toString()
        }).then(r => r.json()).then(data => {
            document.getElementById('waResult').textContent = JSON.stringify(data, null, 2);
        }).catch(err => {
            document.getElementById('waResult').textContent = 'Request error: ' + err.message;
        });
    });
})();
</script>
