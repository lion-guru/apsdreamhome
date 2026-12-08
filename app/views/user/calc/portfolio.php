<?php
$rows = $rows ?? [];
$totals = $totals ?? ['paid' => 0, 'agreement' => 0, 'estimate' => 0, 'estimate_count' => 0];
$esc = static fn ($v): string => htmlspecialchars((string) ($v ?? ''), ENT_QUOTES, 'UTF-8');
$inr = static fn ($v): string => '₹' . number_format((float) ($v ?? 0), 2);
$overdueTotal = array_sum(array_column($rows, 'overdue_count'));
?>
<div class="container-fluid px-4 py-4">
    <h4 class="mb-1">My Investment Portfolio</h4>
    <p class="text-muted">All your bookings in one place: what you have paid from the payment schedule, what remains, and your next due date. Current-value figures are <strong>estimates</strong> (colony average listed ₹/sqft × your plot size, same basis as Instant Valuation) — shown only where pricing data exists.</p>

    <div class="row g-3 mb-4">
        <div class="col-md-3 col-sm-6">
            <div class="card border-0 shadow-sm h-100"><div class="card-body text-center">
                <div class="fs-5 fw-bold"><?= $inr($totals['paid'] ?? 0) ?></div>
                <div class="small text-muted">Invested so far (paid per schedule)</div>
            </div></div>
        </div>
        <div class="col-md-3 col-sm-6">
            <div class="card border-0 shadow-sm h-100"><div class="card-body text-center">
                <div class="fs-5 fw-bold"><?= $inr($totals['agreement'] ?? 0) ?></div>
                <div class="small text-muted">Total agreement value (all bookings)</div>
            </div></div>
        </div>
        <div class="col-md-3 col-sm-6">
            <div class="card border-0 shadow-sm h-100"><div class="card-body text-center">
                <div class="fs-5 fw-bold"><?= !empty($totals['estimate']) ? $inr($totals['estimate']) : '—' ?></div>
                <div class="small text-muted">Estimated current value (<?= (int) ($totals['estimate_count'] ?? 0) ?> of <?= count($rows) ?> bookings estimable)</div>
            </div></div>
        </div>
        <div class="col-md-3 col-sm-6">
            <div class="card border-0 shadow-sm h-100"><div class="card-body text-center">
                <div class="fs-5 fw-bold"><?= (int) $overdueTotal ?></div>
                <div class="small text-muted">Overdue installments</div>
            </div></div>
        </div>
    </div>

    <?php if (empty($rows)): ?>
        <div class="alert alert-info">No bookings on your account yet. Once you book a plot, your paid/pending summary will appear here.</div>
    <?php else: ?>
    <div class="card border-0 shadow-sm"><div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead><tr>
                <th scope="col">Booking</th><th scope="col">Plot / Colony</th>
                <th scope="col" class="text-end">Agreement value</th><th scope="col" class="text-end">Paid</th>
                <th scope="col" class="text-end">Balance vs agreement</th><th scope="col">Next due</th>
                <th scope="col" class="text-end">Est. current value</th>
            </tr></thead>
            <tbody>
            <?php foreach ($rows as $r): $b = $r['booking']; $agreement = (float) ($b['total_plot_value'] ?? 0); ?>
                <tr>
                    <td>
                        <strong><?= $esc($b['booking_number'] ?? ('#' . (int) $b['id'])) ?></strong><br>
                        <span class="small text-muted"><?= $esc($b['status'] ?? '') ?> · <?= $esc($b['created_at'] ?? '') ?></span>
                    </td>
                    <td>
                        <?= $esc($b['plot_number'] ?? '—') ?><?= !empty($b['area_sqft']) ? ' · ' . $esc(rtrim(rtrim(number_format((float) $b['area_sqft'], 2), '0'), '.')) . ' sqft' : '' ?><br>
                        <span class="small text-muted"><?= $esc($b['colony_name'] ?? '—') ?><?= !empty($b['colony_city']) ? ', ' . $esc($b['colony_city']) : '' ?></span>
                    </td>
                    <td class="text-end"><?= $agreement > 0 ? $inr($agreement) : '—' ?></td>
                    <td class="text-end">
                        <?= $inr($r['paid']) ?>
                        <?php if ($r['pending_count'] > 0): ?><br><span class="small text-muted"><?= (int) $r['pending_count'] ?> pending<?= $r['overdue_count'] > 0 ? ' · <span class="text-danger">' . (int) $r['overdue_count'] . ' overdue</span>' : '' ?></span><?php endif; ?>
                    </td>
                    <td class="text-end"><?= $agreement > 0 ? $inr(max(0, $agreement - (float) $r['paid'])) : '—' ?></td>
                    <td>
                        <?php if (!empty($r['next_due'])): ?>
                            <?= $esc($r['next_due']['due_date'] ?? '') ?> — <?= $inr($r['next_due']['amount'] ?? 0) ?>
                            <?php if (($r['next_due']['status'] ?? '') === 'overdue'): ?><span class="badge bg-danger">overdue</span><?php endif; ?>
                        <?php else: ?>
                            <span class="text-muted">none pending</span>
                        <?php endif; ?>
                    </td>
                    <td class="text-end">
                        <?php if ($r['estimate'] !== null): ?>
                            <?= $inr($r['estimate']) ?><br>
                            <span class="small text-muted">≈ ₹<?= number_format((float) $r['estimate_psf'], 2) ?>/sqft avg (<?= (int) $r['estimate_plots_used'] ?> plots)</span>
                            <?php if ($agreement > 0): $diff = ((float) $r['estimate'] - $agreement) / $agreement * 100; ?>
                                <br><span class="small <?= $diff >= 0 ? 'text-success' : 'text-danger' ?>"><?= $diff >= 0 ? '+' : '' ?><?= number_format($diff, 1) ?>% vs agreement</span>
                            <?php endif; ?>
                        <?php else: ?>
                            <span class="text-muted small">unavailable — plot size / colony pricing incomplete</span>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div></div>
    <p class="small text-muted mt-2">Paid/balance figures come from your booking payment schedule. Estimates use listed colony average prices and are not a sale promise or valuation certificate.</p>
    <?php endif; ?>
</div>
