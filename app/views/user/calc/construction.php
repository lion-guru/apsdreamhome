<?php
$bookings = $bookings ?? [];
$progressByPlot = $progress_by_plot ?? [];
$stageOrder = ['foundation', 'plinth', 'ground_floor', 'first_floor', 'second_floor', 'roofing', 'plastering', 'finishing', 'completed'];
$stageLabel = static fn($s) => ucwords(str_replace('_', ' ', (string)$s));
?>
<div class="container-fluid px-4 py-4">
    <h4 class="mb-1">Construction Progress</h4>
    <p class="text-muted">Stage-wise updates recorded by our site teams for your bookings.</p>

    <?php if (empty($bookings)): ?>
        <div class="alert alert-info">You have no bookings yet. Construction updates will appear here once you book a plot.</div>
    <?php endif; ?>

    <?php foreach ($bookings as $b):
        $merged = [];
        foreach (($progressByPlot['plot:' . (int)($b['plot_id'] ?? 0)] ?? []) as $r) {
            $merged[$r['stage']] = $r;
        }
        foreach (($progressByPlot['colony:' . (int)($b['colony_id'] ?? 0)] ?? []) as $r) {
            $s = $r['stage'];
            if (!isset($merged[$s]) || (float)($r['progress_pct'] ?? 0) > (float)($merged[$s]['progress_pct'] ?? 0)) {
                $merged[$s] = $r;
            }
        }
    ?>
    <div class="card border-0 shadow-sm mb-4"><div class="card-body">
        <div class="d-flex justify-content-between flex-wrap gap-2 mb-3">
            <h6 class="mb-0"><?= htmlspecialchars($b['booking_number'] ?? ('Booking #' . (int)$b['id'])) ?> · Plot <?= htmlspecialchars($b['plot_number'] ?? '-') ?></h6>
            <span class="badge bg-secondary"><?= htmlspecialchars($b['colony_name'] ?? '') ?> · <?= htmlspecialchars($b['status'] ?? '') ?></span>
        </div>
        <?php if (empty($merged)): ?>
            <p class="text-muted mb-0">No construction updates recorded for this plot yet.</p>
        <?php else: ?>
            <div class="d-flex flex-wrap gap-1 mb-2">
                <?php foreach ($stageOrder as $stage): ?>
                    <?php $row = $merged[$stage] ?? null; ?>
                    <span class="badge <?= $row ? 'bg-primary' : 'bg-light text-dark border' ?>"><?= htmlspecialchars($stageLabel($stage)) ?><?= $row ? ' · ' . (int)($row['progress_pct'] ?? 0) . '%' : '' ?></span>
                <?php endforeach; ?>
            </div>
            <?php foreach ($stageOrder as $stage): if (!isset($merged[$stage])) continue; $row = $merged[$stage]; ?>
                <div class="small mb-1">
                    <strong><?= htmlspecialchars($stageLabel($stage)) ?></strong> — <?= htmlspecialchars($row['status'] ?? '') ?>
                    <?php if (!empty($row['expected_completion'])): ?><span class="text-muted">(expected <?= htmlspecialchars($row['expected_completion']) ?>)</span><?php endif; ?>
                    <?php if (!empty($row['notes'])): ?><span class="text-muted">· <?= htmlspecialchars(mb_substr((string)$row['notes'], 0, 120)) ?></span><?php endif; ?>
                    <?php if (!empty($row['photo_path']) && !empty($row['id'])): ?><div class="mt-1"><img src="<?= BASE_URL ?>/user/construction-photo/<?= (int)$row['id'] ?>" alt="Site photo" class="img-fluid rounded border" style="max-width:320px"></div><?php endif; ?>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div></div>
    <?php endforeach; ?>
</div>
