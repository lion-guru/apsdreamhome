<?php
$materials = $materials ?? [];
$history = $history ?? [];
$categories = $categories ?? [];
$csrf = htmlspecialchars($_SESSION['csrf_token'] ?? '');
$money = static fn($v) => '₹' . number_format((float)$v, 2);
$statusCls = ['in_stock' => 'success', 'low_stock' => 'warning text-dark', 'out_of_stock' => 'danger', 'discontinued' => 'secondary'];
?>
<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
        <div>
            <h4 class="mb-1"><i class="fas fa-boxes me-2 text-primary"></i>Material Price Tracker</h4>
            <p class="text-muted mb-0">Current unit costs with full change audit trail. Updating a cost records old → new with your admin id.</p>
        </div>
        <form method="GET" action="<?= BASE_URL ?>/admin/material-prices" class="d-flex gap-2">
            <select aria-label="Category filter" name="category" class="form-select form-select-sm">
                <option value="">All categories</option>
                <?php foreach ($categories as $cat): ?>
                    <option value="<?= htmlspecialchars($cat['material_category'] ?? '') ?>" <?= ($category_filter ?? '') === ($cat['material_category'] ?? '') ? 'selected' : '' ?>><?= htmlspecialchars($cat['material_category'] ?? '') ?></option>
                <?php endforeach; ?>
            </select>
            <button class="btn btn-primary btn-sm" type="submit">Filter</button>
        </form>
    </div>

    <div class="card border-0 shadow-sm mb-4"><div class="table-responsive">
        <table class="table table-hover align-middle mb-0 aps-mcards">
            <thead><tr><th scope="col">Material</th><th scope="col">Category</th><th scope="col">Supplier</th><th scope="col">Stock</th><th scope="col">Unit cost</th><th scope="col">Status</th><th scope="col">Update cost</th></tr></thead>
            <tbody>
            <?php if (empty($materials)): ?>
                <tr><td colspan="7" class="text-center text-muted py-4">No materials in this category.</td></tr>
            <?php endif; ?>
            <?php foreach ($materials as $m): ?>
                <tr>
                    <td class="fw-semibold" data-label="Material"><?= htmlspecialchars($m['material_name'] ?? '') ?></td>
                    <td data-label="Category"><?= htmlspecialchars($m['material_category'] ?? '-') ?></td>
                    <td data-label="Supplier"><?= htmlspecialchars($m['supplier_name'] ?? '-') ?></td>
                    <td data-label="Stock"><?= htmlspecialchars($m['current_stock'] ?? '0') ?> <?= htmlspecialchars($m['unit'] ?? '') ?><br><small class="text-muted">min <?= htmlspecialchars($m['minimum_stock'] ?? '0') ?></small></td>
                    <td class="fw-semibold" data-label="Unit cost"><?= $money($m['unit_cost'] ?? 0) ?>/<?= htmlspecialchars($m['unit'] ?? '') ?></td>
                    <td data-label="Status"><span class="badge bg-<?= $statusCls[strtolower((string)($m['status'] ?? 'in_stock'))] ?? 'secondary' ?>"><?= htmlspecialchars($m['status'] ?? '-') ?></span></td>
                    <td data-label="Update cost">
                        <form method="POST" action="<?= BASE_URL ?>/admin/material-prices/<?= (int)$m['id'] ?>/cost" class="d-flex gap-1">
                            <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
                            <input aria-label="New unit cost" type="number" step="any" min="0.01" name="unit_cost" class="form-control form-control-sm" style="width:110px" value="<?= htmlspecialchars((string)($m['unit_cost'] ?? '')) ?>" required>
                            <button class="btn btn-sm btn-outline-primary" type="submit">Update</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div></div>

    <div class="card border-0 shadow-sm">
        <div class="card-header fw-bold">Recent cost changes</div>
        <div class="table-responsive"><table class="table table-sm mb-0">
            <thead><tr><th scope="col">When</th><th scope="col">Material</th><th scope="col">Old</th><th scope="col">New</th><th scope="col">Changed by</th></tr></thead>
            <tbody>
            <?php if (empty($history)): ?>
                <tr><td colspan="5" class="text-center text-muted py-3">No cost changes recorded yet.</td></tr>
            <?php endif; ?>
            <?php foreach ($history as $h): ?>
                <tr><td><small><?= htmlspecialchars($h['created_at'] ?? '') ?></small></td><td><?= htmlspecialchars($h['material_name'] ?? '-') ?></td><td><?= $money($h['old_cost'] ?? 0) ?></td><td class="fw-semibold"><?= $money($h['new_cost'] ?? 0) ?></td><td>#<?= (int)($h['changed_by'] ?? 0) ?></td></tr>
            <?php endforeach; ?>
            </tbody>
        </table></div>
    </div>
</div>
