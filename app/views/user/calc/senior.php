<?php
$rows = $rows ?? [];
?>
<div class="container-fluid px-4 py-4">
    <h4 class="mb-1">Senior Friendly Colonies</h4>
    <p class="text-muted">Ranked by nearest hospital distance from our landmark records, with market and park proximity. For plot purchases, medical access is usually the deciding factor.</p>

    <div class="card border-0 shadow-sm"><div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead><tr><th scope="col">Colony</th><th scope="col">Nearest hospital</th><th scope="col">Nearest market</th><th scope="col">Nearest park</th><th scope="col">Note</th></tr></thead>
            <tbody>
            <?php if (empty($rows)): ?>
                <tr><td colspan="5" class="text-center text-muted py-4">No colony distance data recorded yet.</td></tr>
            <?php endif; ?>
            <?php foreach ($rows as $r): ?>
                <tr>
                    <td class="fw-semibold"><?= htmlspecialchars($r['name'] ?? '') ?><?= !empty($r['city']) ? ' <small class="text-muted">' . htmlspecialchars($r['city']) . '</small>' : '' ?></td>
                    <td><?= $r['hospital_km'] !== null ? htmlspecialchars(number_format((float)$r['hospital_km'], 1)) . ' km' : '—' ?></td>
                    <td><?= $r['market_km'] !== null ? htmlspecialchars(number_format((float)$r['market_km'], 1)) . ' km' : '—' ?></td>
                    <td><?= $r['park_km'] !== null ? htmlspecialchars(number_format((float)$r['park_km'], 1)) . ' km' : '—' ?></td>
                    <td><?php if ($r['hospital_km'] !== null && (float)$r['hospital_km'] <= 2): ?><span class="badge bg-success">Hospital within 2 km</span><?php else: ?><span class="text-muted">—</span><?php endif; ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div></div>
    <p class="text-muted small mt-2">Distances are straight-line records in our system; please verify travel time for any specific property before deciding.</p>
</div>
