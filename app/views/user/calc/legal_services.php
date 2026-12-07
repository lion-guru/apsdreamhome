<?php
$services = $services ?? [];
?>
<div class="container-fluid px-4 py-4">
    <h4 class="mb-1">Legal Services</h4>
    <p class="text-muted">Property legal assistance available through our legal desk partners. Contact your relationship manager to engage a service.</p>

    <div class="row g-3">
        <?php if (empty($services)): ?>
            <div class="col-12"><div class="alert alert-info mb-0">No legal services are listed right now. Please check again later.</div></div>
        <?php endif; ?>
        <?php foreach ($services as $s): ?>
            <div class="col-md-4"><div class="card border-0 shadow-sm h-100"><div class="card-body">
                <h6 class="mb-2"><?= htmlspecialchars($s['title'] ?? '') ?></h6>
                <?php if (!empty($s['description'])): ?><p class="small text-muted"><?= htmlspecialchars($s['description']) ?></p><?php endif; ?>
                <?php $feats = json_decode((string)($s['features'] ?? ''), true); if (is_array($feats) && !empty($feats)): ?>
                    <ul class="small mb-0"><?php foreach ($feats as $f): ?><li><?= htmlspecialchars((string)$f) ?></li><?php endforeach; ?></ul>
                <?php endif; ?>
            </div></div></div>
        <?php endforeach; ?>
    </div>
</div>
