<?php
$colonies = $colonies ?? [];
$colony = $colony ?? null;
$result = $result ?? null;
?>
<div class="container-fluid px-4 py-4">
    <h4 class="mb-1">Green Score</h4>
    <p class="text-muted">Indicative eco score from listing data only: amenity mentions in the colony description, share of park-facing plots, road width, and location-data completeness. Methodology shown below — no external certifications implied.</p>

    <div class="card border-0 shadow-sm mb-4"><div class="card-body">
        <form method="GET" action="<?= BASE_URL ?>/user/green-score" class="row g-2 align-items-end">
            <div class="col-md-6"><label class="form-label" for="colony_id">Colony</label>
                <select id="colony_id" name="colony_id" class="form-select" required>
                    <option value="">Select colony</option>
                    <?php foreach ($colonies as $c): ?>
                        <option value="<?= (int)$c['id'] ?>" <?= !empty($colony) && (int)$colony['id'] === (int)$c['id'] ? 'selected' : '' ?>><?= htmlspecialchars($c['name'] ?? '') ?><?= !empty($c['city']) ? ' — ' . htmlspecialchars($c['city']) : '' ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-3"><button class="btn btn-primary w-100" type="submit">Check green score</button></div>
        </form>
    </div></div>

    <?php if ($result): ?>
    <div class="card border-0 shadow-sm"><div class="card-body">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h5 class="mb-0"><?= htmlspecialchars($colony['name'] ?? '') ?></h5>
            <span class="badge bg-success fs-6"><?= (int)$result['score'] ?>/100</span>
        </div>
        <?php foreach ($result['breakup'] as $b): ?>
            <div class="mb-2">
                <div class="d-flex justify-content-between"><small><?= htmlspecialchars($b['label']) ?></small><small class="text-muted"><?= (int)$b['points'] ?>/<?= (int)$b['max'] ?></small></div>
                <div class="progress" style="height:8px"><div class="progress-bar bg-success" style="width:<?= $b['max'] > 0 ? round($b['points'] / $b['max'] * 100) : 0 ?>%"></div></div>
            </div>
        <?php endforeach; ?>
        <p class="text-muted small mb-0 mt-3">Score reflects only what's recorded in our listings for this colony. Absence of a signal (e.g. no park-facing plots listed) lowers the score even if the feature exists on the ground.</p>
    </div></div>
    <?php endif; ?>
</div>
