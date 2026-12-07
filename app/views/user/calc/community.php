<?php
$colonies = $colonies ?? [];
$residents = $residents ?? [];
?>
<div class="container-fluid px-4 py-4">
    <h4 class="mb-1">My Colony Community</h4>
    <p class="text-muted">Fellow residents in your booking colonies. Names are partially masked (first name + last initial) for privacy.</p>

    <?php if (empty($colonies)): ?>
        <div class="alert alert-info">You have no bookings yet — your community directory appears once you book a plot.</div>
    <?php endif; ?>

    <?php foreach ($colonies as $c): ?>
        <h6 class="mt-4 mb-2"><?= htmlspecialchars($c['colony_name'] ?? 'My colony') ?></h6>
        <div class="card border-0 shadow-sm"><div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead><tr><th scope="col">Resident</th><th scope="col">Bookings in colony</th></tr></thead>
                <tbody>
                <?php $inColony = array_filter($residents, static fn($r) => (int)($r['colony_id'] ?? 0) === (int)($c['colony_id'] ?? 0)); ?>
                <?php if (empty($inColony)): ?>
                    <tr><td colspan="2" class="text-center text-muted py-3">No other residents recorded in this colony yet.</td></tr>
                <?php endif; ?>
                <?php foreach ($inColony as $r): ?>
                    <tr>
                        <td class="fw-semibold"><?= htmlspecialchars($r['display_name'] ?? 'Resident') ?></td>
                        <td><?= (int)($r['bookings_count'] ?? 0) ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div></div>
    <?php endforeach; ?>
</div>
