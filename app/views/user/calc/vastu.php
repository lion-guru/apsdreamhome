<?php
$colonies = $colonies ?? [];
$colony = $colony ?? null;
$result = $result ?? null;
?>
<div class="container-fluid px-4 py-4">
    <h4 class="mb-1">Vastu Guidance Score</h4>
    <p class="text-muted">Traditional vastu guidance computed only from what's recorded for each plot (facing direction, dimensions, corner/road, park-facing). This is a guidance aid based on commonly used vastu conventions — not a scientific measurement or certification. Please verify facing and dimensions on site.</p>

    <div class="card border-0 shadow-sm mb-4"><div class="card-body">
        <form method="GET" action="<?= BASE_URL ?>/user/vastu-score" class="row g-2 align-items-end">
            <div class="col-md-6"><label class="form-label" for="colony_id">Colony</label>
                <select id="colony_id" name="colony_id" class="form-select" required>
                    <option value="">Select colony</option>
                    <?php foreach ($colonies as $c): ?>
                        <option value="<?= (int)$c['id'] ?>" <?= !empty($colony) && (int)$colony['id'] === (int)$c['id'] ? 'selected' : '' ?>><?= htmlspecialchars($c['name'] ?? '') ?><?= !empty($c['city']) ? ' — ' . htmlspecialchars($c['city']) : '' ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-3"><button class="btn btn-primary w-100" type="submit">Check vastu scores</button></div>
        </form>
    </div></div>

    <?php if ($result): ?>
    <div class="card border-0 shadow-sm mb-4"><div class="card-body">
        <div class="d-flex justify-content-between align-items-center mb-2">
            <h5 class="mb-0"><?= htmlspecialchars($colony['name'] ?? '') ?></h5>
            <span class="badge bg-primary fs-6">Colony guidance average: <?= (int)$result['average'] ?>/100</span>
        </div>
        <p class="text-muted small mb-3">
            <?= (int)$result['count'] ?> plots scored · facing recorded for <?= (int)$result['facing_recorded'] ?> plots.
            Scoring: facing 50 (north-east 50, north/east 45, south-east/north-west 35, west/south 25, south-west 20, unrecorded 0) +
            shape regularity 20 (near-square dimensions score higher) + corner/road width 15 + park-facing 15.
            Unrecorded inputs score 0 for that component.
        </p>

        <?php if (empty($result['top'])): ?>
            <p class="text-muted mb-0">No plots recorded in this colony yet.</p>
        <?php else: ?>
            <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead><tr><th scope="col">Plot</th><th scope="col">Facing</th><th scope="col">Dimensions</th><th scope="col" class="text-end">Guidance score</th></tr></thead>
                <tbody>
                <?php foreach ($result['top'] as $p): ?>
                    <tr>
                        <td class="fw-semibold"><?= htmlspecialchars($p['plot_number'] ?? '') ?></td>
                        <td><?= htmlspecialchars($p['facing'] ?? '') ?></td>
                        <td><?= htmlspecialchars($p['shape_note'] ?? '') ?></td>
                        <td class="text-end">
                            <span class="badge bg-primary"><?= (int)($p['score'] ?? 0) ?>/100</span>
                            <?php if (!empty($p['breakup'])): ?>
                            <details class="text-start mt-1"><summary class="small text-muted">Breakup</summary>
                                <?php foreach ($p['breakup'] as $b): ?>
                                    <div class="mb-1">
                                        <div class="d-flex justify-content-between"><small><?= htmlspecialchars($b['label']) ?></small><small class="text-muted"><?= (int)$b['points'] ?>/<?= (int)$b['max'] ?></small></div>
                                        <div class="progress" style="height:6px"><div class="progress-bar bg-primary" style="width:<?= $b['max'] > 0 ? round($b['points'] / $b['max'] * 100) : 0 ?>%"></div></div>
                                    </div>
                                <?php endforeach; ?>
                            </details>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
            </div>
            <p class="text-muted small mt-3 mb-0">Top 10 of <?= (int)$result['count'] ?> plots shown. Scores move when facing/dimension records are corrected — absence of a record lowers the score even if the plot itself is fine.</p>
        <?php endif; ?>
    </div></div>
    <?php endif; ?>
</div>
