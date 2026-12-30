<?php
$commissions = $commissions ?? [];
$total_earned = $total_earned ?? 0;
$base = BASE_URL ?? ('/' . trim(dirname($_SERVER['SCRIPT_NAME'] ?? ''), '/'));
?>

<div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
    <div>
        <h4 class="mb-1"><i class="fas fa-coins me-2"></i>My Commissions</h4>
        <p class="text-muted mb-0">Track your earnings and commission history</p>
    </div>
</div>

<?php if (!empty($projection) && ($projection['month_count'] ?? 0) > 0): ?>
<div class="alert alert-light border mb-4">
    <i class="fas fa-chart-line me-2 text-primary"></i>
    <strong>This month so far:</strong>
    ₹<?= number_format((float) $projection['month_earned']) ?> from <?= (int) $projection['month_count'] ?> approved commission rows.
    At your current average, 2 more closes ≈ <strong>₹<?= number_format((float) $projection['two_more_est']) ?></strong> (estimate from your own ledger average, not a payout promise).
</div>
<?php endif; ?>

<div class="row mb-4">
    <div class="col-md-4 mb-3">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body text-center">
                <div >
                    <i class="fas fa-wallet fa-lg"></i>
                </div>
                <h3 >₹<?= number_format($total_earned) ?></h3>
                <p class="text-muted mb-0">Total Earned</p>
            </div>
        </div>
    </div>
    <div class="col-md-4 mb-3">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body text-center">
                <div >
                    <i class="fas fa-file-invoice fa-lg"></i>
                </div>
                <h3 ><?= count($commissions) ?></h3>
                <p class="text-muted mb-0">Total Entries</p>
            </div>
        </div>
    </div>
    <div class="col-md-4 mb-3">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body text-center">
                <div >
                    <i class="fas fa-chart-line fa-lg"></i>
                </div>
                <h3 >₹<?= number_format($total_earned > 0 ? round($total_earned / max(count($commissions), 1)) : 0) ?></h3>
                <p class="text-muted mb-0">Avg per Entry</p>
            </div>
        </div>
    </div>
</div>

<?php if (empty($commissions)): ?>
<div class="card border-0 shadow-sm">
    <div class="card-body text-center py-5">
        <div >
            <i class="fas fa-hand-holding-usd fa-2x"></i>
        </div>
        <h5 class="text-muted">No commissions yet</h5>
        <p class="text-muted mb-0">Your commission history will appear here</p>
    </div>
</div>
<?php else: ?>
<div class="card border-0 shadow-sm">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead >
                    <tr>
                        <th scope="col" class="px-3 py-3">Type</th>
                        <th scope="col" class="px-3 py-3">Amount</th>
                        <th scope="col" class="px-3 py-3">Description</th>
                        <th scope="col" class="px-3 py-3">Date</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($commissions as $c): ?>
                    <tr>
                        <td class="px-3">
                            <?php
                            $type = $c['type'] ?? 'unknown';
                            $typeIcons = [
                                'direct_sale' => ['fas fa-tag', 'bg-success'],
                                'override' => ['fas fa-layer-group', 'bg-info'],
                                'level_bonus' => ['fas fa-level-up-alt', 'bg-primary'],
                                'generation_bonus' => ['fas fa-users', 'bg-info'],
                                'matching_bonus' => ['fas fa-exchange-alt', 'bg-warning text-dark'],
                                'rank_bonus' => ['fas fa-trophy', 'bg-danger'],
                                'royalty_pool' => ['fas fa-crown', 'bg-dark'],
                            ];
                            $icon = $typeIcons[$type] ?? ['fas fa-question-circle', 'bg-secondary'];
                            ?>
                            <span class="badge <?= e($icon[1]) ?> me-1"><i class="<?= e($icon[0]) ?>"></i></span>
                            <?= ucfirst(str_replace('_', ' ', $type)) ?>
                        </td>
                        <td class="px-3 fw-bold">₹<?= number_format($c['amount'] ?? 0) ?></td>
                        <td class="px-3"><small class="text-muted"><?= htmlspecialchars($c['description'] ?? '-') ?></small></td>
                        <td class="px-3"><small class="text-muted"><?= date('d M Y', strtotime($c['created_at'] ?? 'now')) ?></small></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<?php endif; ?>
