<?php
$overview = $overview ?? [];
$sales = $sales ?? [];
$finance = $finance ?? [];
$showSales = !empty($show_sales);
$showFinance = !empty($show_finance);
$base = defined('BASE_URL') ? rtrim(BASE_URL, '/') : '';
$esc = static fn ($value): string => htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
$renderCards = static function (array $widgets) use ($base, $esc): void {
    foreach ($widgets as $w): ?>
        <div class="col-md-3 col-sm-6">
            <div class="card border-0 shadow-sm h-100"><div class="card-body text-center">
                <div class="fs-4 fw-semibold"><?= $esc($w['value'] ?? 'n/a') ?></div>
                <div class="text-muted small"><?= $esc($w['label'] ?? '') ?></div>
                <?php if (!empty($w['link'])): ?>
                    <a class="small" href="<?= $esc($base . $w['link']) ?>">Open desk</a>
                <?php endif; ?>
            </div></div>
        </div>
    <?php endforeach;
};
?>
<div class="container-fluid py-4">
    <div class="mb-4">
        <h4 class="mb-1"><i class="fas fa-chart-pie me-2 text-primary"></i>Analytics</h4>
        <p class="text-muted mb-0">Live operational counts for role <strong><?= $esc($role ?? '') ?></strong>. Widgets are snapshots from operational tables at page load — not audited financials.</p>
    </div>

    <h6 class="fw-bold mb-3">Overview</h6>
    <div class="row g-3 mb-4"><?php $renderCards($overview); ?></div>

    <?php if ($showSales): ?>
    <h6 class="fw-bold mb-3">Sales</h6>
    <div class="row g-3 mb-4"><?php $renderCards($sales); ?></div>
    <?php endif; ?>

    <?php if ($showFinance): ?>
    <h6 class="fw-bold mb-3">Finance</h6>
    <div class="row g-3 mb-4"><?php $renderCards($finance); ?></div>
    <?php endif; ?>

    <?php if (!$showSales && !$showFinance): ?>
        <div class="alert alert-info">No sales or finance widgets for your role — overview counts only.</div>
    <?php endif; ?>
</div>
