<?php
/** @var array $card */
$card = $card ?? ['composite' => 0, 'grade' => 'F', 'dimensions' => [], 'generated_at' => ''];
$gradeColors = ['A+' => 'success', 'A' => 'success', 'B' => 'info', 'C' => 'warning', 'D' => 'danger', 'F' => 'danger'];
$gradeColor = $gradeColors[$card['grade']] ?? 'secondary';
$barColor = static fn(float $s): string => $s >= 70 ? 'success' : ($s >= 40 ? 'warning' : 'danger');
?>
<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
        <div>
            <h2 class="mb-1"><i class="fas fa-chart-pie me-2"></i>Business Scorecard</h2>
            <p class="text-muted mb-0">
                Live KPIs from the database - every score is a counted formula, no AI guesswork.
                Generated <?= htmlspecialchars((string)$card['generated_at']) ?>.
            </p>
        </div>
        <a href="<?= htmlspecialchars((string)(defined('BASE_URL') ? BASE_URL : '')) ?>/admin/analytics" class="btn btn-outline-secondary btn-sm"><i class="fas fa-chart-line me-1"></i>Analytics Dashboard</a>
    </div>

    <div class="card border-0 shadow-sm mb-4">
        <div class="card-body d-flex align-items-center justify-content-between flex-wrap gap-3">
            <div>
                <div class="text-muted small text-uppercase">Composite score</div>
                <div class="display-5 fw-bold"><?= number_format((float)$card['composite'], 1) ?><span class="fs-4 text-muted"> / 100</span></div>
            </div>
            <div class="text-center">
                <div class="badge bg-<?= $gradeColor ?> px-4 py-3 fs-3">Grade <?= htmlspecialchars((string)$card['grade']) ?></div>
            </div>
        </div>
    </div>

    <div class="row g-4">
        <?php foreach (($card['dimensions'] ?? []) as $dim): ?>
            <div class="col-md-6 col-xl-4">
                <div class="card border-0 shadow-sm h-100">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <h5 class="mb-0"><?= htmlspecialchars((string)$dim['label']) ?></h5>
                            <span class="badge bg-light text-dark border">weight <?= (int)$dim['weight'] ?>%</span>
                        </div>
                        <div class="d-flex justify-content-between align-items-end mb-1">
                            <span class="fs-4 fw-bold"><?= number_format((float)$dim['score'], 1) ?></span>
                            <small class="text-muted">/ 100</small>
                        </div>
                        <div class="progress mb-3" style="height: 8px;">
                            <div class="progress-bar bg-<?= $barColor((float)$dim['score']) ?>" role="progressbar" style="width: <?= max(0, min(100, (float)$dim['score'])) ?>%" aria-valuenow="<?= (float)$dim['score'] ?>" aria-valuemin="0" aria-valuemax="100"></div>
                        </div>
                        <ul class="list-unstyled small mb-2">
                            <?php foreach (($dim['metrics'] ?? []) as $m): ?>
                                <li class="d-flex justify-content-between border-bottom py-1">
                                    <span class="text-muted"><?= htmlspecialchars((string)$m['label']) ?></span>
                                    <span class="fw-semibold"><?= htmlspecialchars((string)$m['value']) ?></span>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                        <div class="text-muted" style="font-size: .75rem;">
                            <i class="fas fa-calculator me-1"></i><?= htmlspecialchars((string)$dim['formula']) ?>
                        </div>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
</div>
