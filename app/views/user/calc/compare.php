<?php
$plots = $plots ?? [];
$colonyPlots = $colonyPlots ?? [];
$money = static fn($v) => '₹' . number_format((float)$v);
$minPsf = null;
foreach ($plots as $p) {
    if (!empty($p['psf'])) {
        $minPsf = $minPsf === null ? (float)$p['psf'] : min($minPsf, (float)$p['psf']);
    }
}
?>
<div class="container-fluid px-4 py-4">
    <h4 class="mb-1">Compare Plots</h4>
    <p class="text-muted">Pick up to 4 available plots for a side-by-side view.</p>

    <div class="card border-0 shadow-sm mb-4"><div class="card-body">
        <form method="GET" action="<?= BASE_URL ?>/user/compare" id="compareForm">
            <div class="row g-2" style="max-height:240px;overflow:auto">
                <?php foreach ($colonyPlots as $cp): ?>
                    <div class="col-md-3">
                        <div class="form-check">
                            <input class="form-check-input cmp-check" type="checkbox" name="ids[]" value="<?= (int)$cp['id'] ?>" id="cmp<?= (int)$cp['id'] ?>" <?= in_array((int)$cp['id'], array_map('intval', $selected_ids ?? []), true) ? 'checked' : '' ?>>
                            <label class="form-check-label" for="cmp<?= (int)$cp['id'] ?>"><?= htmlspecialchars($cp['colony_name'] ?? '') ?> · Plot <?= htmlspecialchars($cp['plot_number'] ?? '') ?> (<?= htmlspecialchars($cp['area_sqft'] ?? '') ?> sq.ft.)</label>
                        </div>
                    </div>
                <?php endforeach; ?>
                <?php if (empty($colonyPlots)): ?><div class="text-muted">No available plots to compare right now.</div><?php endif; ?>
            </div>
            <input type="hidden" name="ids" id="idsJoined" value="<?= htmlspecialchars(implode(',', array_map('intval', $selected_ids ?? []))) ?>">
            <button class="btn btn-primary mt-2" type="submit">Compare selected</button>
        </form>
    </div></div>

    <?php if (!empty($plots)): ?>
    <div class="card border-0 shadow-sm"><div class="table-responsive">
        <table class="table table-bordered mb-0 align-middle">
            <thead><tr><th scope="col"></th><?php foreach ($plots as $p): ?><th scope="col"><?= htmlspecialchars(($p['colony_name'] ?? '') . ' · Plot ' . ($p['plot_number'] ?? '')) ?></th><?php endforeach; ?></tr></thead>
            <tbody>
            <?php
            $rows = [
                'Area (sq.ft.)' => static fn($p) => htmlspecialchars((string)($p['area_sqft'] ?? '-')),
                'Price' => static fn($p) => $money($p['total_price'] ?? 0),
                'Price / sq.ft.' => static function ($p) use ($minPsf, $money) {
                    $v = $money($p['psf'] ?? 0);
                    if ($minPsf !== null && (float)($p['psf'] ?? 0) === $minPsf) {
                        $v .= ' <span class="badge bg-success">lowest</span>';
                    }
                    return $v;
                },
                'Type' => static fn($p) => htmlspecialchars((string)($p['plot_type'] ?? '-')),
                'Facing' => static fn($p) => htmlspecialchars((string)($p['facing'] ?? '-')),
                'Road width (ft)' => static fn($p) => htmlspecialchars((string)($p['road_width_ft'] ?? '-')),
                'Corner plot' => static fn($p) => !empty($p['corner_plot']) ? 'Yes' : 'No',
                'Park facing' => static fn($p) => !empty($p['park_facing']) ? 'Yes' : 'No',
                'Status' => static fn($p) => htmlspecialchars((string)($p['status'] ?? '-')),
                'Location' => static fn($p) => htmlspecialchars(trim(($p['city'] ?? '') . ' ' . ($p['state'] ?? ''))),
            ];
            foreach ($rows as $label => $fn):
            ?>
                <tr><th scope="row"><?= htmlspecialchars($label) ?></th><?php foreach ($plots as $p): ?><td><?= $fn($p) ?></td><?php endforeach; ?></tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div></div>
    <?php endif; ?>
</div>
<script>
(function () {
    var form = document.getElementById('compareForm');
    if (!form) return;
    form.addEventListener('submit', function (ev) {
        var checked = form.querySelectorAll('.cmp-check:checked');
        if (checked.length > 4) {
            ev.preventDefault();
            alert('Please select at most 4 plots to compare.');
            return;
        }
        var ids = [];
        checked.forEach(function (c) { ids.push(c.value); });
        document.getElementById('idsJoined').value = ids.join(',');
        // Remove individual checkbox params so only joined ids is submitted.
        checked.forEach(function (c) { c.name = ''; });
    });
})();
</script>
