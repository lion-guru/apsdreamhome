<?php
$vendors = $vendors ?? [];
?>
<div class="container-fluid px-4 py-4">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
        <div>
            <h4 class="mb-1">Verified Vendors</h4>
            <p class="text-muted mb-0">Active vendors on our directory. Ratings appear only when recorded in the system.</p>
        </div>
        <form method="GET" action="<?= BASE_URL ?>/user/vendors" class="d-flex gap-2">
            <select aria-label="Vendor type filter" name="type" class="form-select form-select-sm">
                <option value="">All types</option>
                <?php foreach (['contractor', 'supplier', 'service_provider', 'consultant', 'transport', 'other'] as $t): ?>
                    <option value="<?= $t ?>" <?= ($type_filter ?? '') === $t ? 'selected' : '' ?>><?= ucwords(str_replace('_', ' ', $t)) ?></option>
                <?php endforeach; ?>
            </select>
            <button class="btn btn-primary btn-sm" type="submit">Filter</button>
        </form>
    </div>

    <div class="card border-0 shadow-sm"><div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead><tr><th scope="col">Vendor</th><th scope="col">Type</th><th scope="col">City</th><th scope="col">Rating</th><th scope="col">Payment terms</th></tr></thead>
            <tbody>
            <?php if (empty($vendors)): ?>
                <tr><td colspan="5" class="text-center text-muted py-4">No active vendors in this category yet.</td></tr>
            <?php endif; ?>
            <?php foreach ($vendors as $v): ?>
                <tr>
                    <td class="fw-semibold"><?= htmlspecialchars($v['vendor_name'] ?? '') ?></td>
                    <td><span class="badge bg-secondary"><?= htmlspecialchars(str_replace('_', ' ', (string)($v['vendor_type'] ?? '-'))) ?></span></td>
                    <td><?= htmlspecialchars(trim(($v['city'] ?? '') . ' ' . ($v['state'] ?? ''))) ?></td>
                    <td><?= !empty($v['rating']) ? htmlspecialchars((string)$v['rating']) . ' / 5' : '<span class="text-muted">not rated yet</span>' ?></td>
                    <td><small><?= htmlspecialchars($v['payment_terms'] ?? '-') ?></small></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div></div>
</div>
