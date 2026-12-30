<?php
$colonies = $colonies ?? [];
$colony = $colony ?? null;
$result = $result ?? null;
?>
<div class="container-fluid px-4 py-4">
    <h4 class="mb-1">Neighborhood Score</h4>
    <p class="text-muted">Distance-based score (20 pts per category): hospital, school, market/mall, police, park. Nearest landmark per category from our distance records.</p>

    <div class="card border-0 shadow-sm mb-4"><div class="card-body">
        <form method="GET" action="<?= BASE_URL ?>/user/neighborhood-score" class="row g-2 align-items-end">
            <div class="col-md-6"><label class="form-label" for="colony_id">Colony</label>
                <select id="colony_id" name="colony_id" class="form-select" required>
                    <option value="">Select colony</option>
                    <?php foreach ($colonies as $c): ?>
                        <option value="<?= (int)$c['id'] ?>" <?= !empty($colony) && (int)$colony['id'] === (int)$c['id'] ? 'selected' : '' ?>><?= htmlspecialchars($c['name'] ?? '') ?><?= !empty($c['city']) ? ' — ' . htmlspecialchars($c['city']) : '' ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-3"><button class="btn btn-primary w-100" type="submit">Check neighborhood</button></div>
        </form>
    </div></div>

    <?php if ($result): ?>
    <div class="card border-0 shadow-sm"><div class="card-body">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h5 class="mb-0"><?= htmlspecialchars($colony['name'] ?? '') ?></h5>
            <span class="badge bg-primary fs-6"><?= (int)$result['score'] ?>/100</span>
        </div>
        <div class="table-responsive"><table class="table table-sm mb-0">
            <thead><tr><th scope="col">Category</th><th scope="col">Nearest</th><th scope="col">Distance</th><th scope="col" class="text-end">Points</th></tr></thead>
            <tbody>
            <?php foreach ($result['breakup'] as $b): ?>
                <tr>
                    <td class="fw-semibold"><?= htmlspecialchars($b['label']) ?></td>
                    <td><?= $b['nearest'] ? htmlspecialchars($b['nearest']) : '<span class="text-muted">not recorded</span>' ?></td>
                    <td><?= $b['distance_km'] !== null ? htmlspecialchars(number_format((float)$b['distance_km'], 1)) . ' km' : '—' ?></td>
                    <td class="text-end"><?= (int)$b['points'] ?>/20</td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table></div>
        <p class="text-muted small mt-2 mb-0">Scoring: ≤1 km = 20, ≤2 km = 15, ≤5 km = 10, ≤10 km = 5. Missing distance records score 0 for that category.</p>
    </div></div>
    <?php endif; ?>
</div>
