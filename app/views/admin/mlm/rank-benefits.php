<?php
/** @var array $rankBenefits */
$rankBenefits = is_array($rankBenefits ?? null) ? $rankBenefits : [];
$base = defined('BASE_URL') ? BASE_URL : '';
?>
<div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
    <div>
        <h4 class="mb-0"><i class="fas fa-medal me-2 text-warning"></i>Rank Benefits & Tiers</h4>
        <p class="text-muted small mb-0">Configured rank commission rates and qualification thresholds.</p>
    </div>
    <a href="<?= htmlspecialchars((string)$base, ENT_QUOTES, 'UTF-8') ?>/admin/mlm/associate-ranks" class="btn btn-sm btn-outline-secondary">View Associates</a>
</div>
<div class="aps-cp-card mb-4">
    <div class="aps-cp-card-body">
        <?php if (empty($rankBenefits)): ?>
            <div class="text-center text-muted py-5">
                <i class="fas fa-medal fa-2x mb-2"></i>
                <div>No rank benefits configured yet.</div>
            </div>
        <?php endif; ?>
        <div class="row g-3">
            <?php foreach ($rankBenefits as $rb):
                $colorRaw = (string)($rb['color_code'] ?? '#94a3b8');
                $color = preg_match('/^#[0-9a-fA-F]{3,8}$/', $colorRaw) ? $colorRaw : '#94a3b8';
                $icon  = htmlspecialchars((string)($rb['badge_icon'] ?? 'fa-user'), ENT_QUOTES, 'UTF-8');
                $perksRaw = $rb['perks'] ?? [];
                $benefits = is_array($perksRaw) ? $perksRaw : (json_decode((string)$perksRaw, true) ?: []);
                $rankName = htmlspecialchars(ucfirst((string)($rb['rank_name'] ?? 'Rank')), ENT_QUOTES, 'UTF-8');
            ?>
                <div class="col-md-6 col-lg-4">
                    <div class="aps-cp-rank-card h-100 border rounded">
                        <div class="aps-cp-rank-banner d-flex align-items-center justify-content-center text-white" style="background: <?= $color ?>; min-height: 64px; font-size: 1.5rem;">
                            <i class="fas <?= $icon ?>"></i>
                        </div>
                        <div class="aps-cp-rank-body p-3">
                            <h4 class="m-0 mb-1" style="color: <?= $color ?>;"><?= $rankName ?></h4>
                            <small class="text-muted">Tier <?= (int)($rb['rank_order'] ?? 0) ?></small>
                            <hr class="my-2">
                            <div class="table-responsive"><table class="table table-sm m-0">
                                <tbody>
                                    <tr>
                                        <th scope="row">Direct %</th>
                                        <td class="text-end"><?= number_format((float)($rb['direct_sale_pct'] ?? 0), 2) ?>%</td>
                                    </tr>
                                    <tr>
                                        <th scope="row">L1 %</th>
                                        <td class="text-end"><?= number_format((float)($rb['l1_pct'] ?? 0), 2) ?>%</td>
                                    </tr>
                                    <tr>
                                        <th scope="row">L2 %</th>
                                        <td class="text-end"><?= number_format((float)($rb['l2_pct'] ?? 0), 2) ?>%</td>
                                    </tr>
                                    <tr>
                                        <th scope="row">L3 %</th>
                                        <td class="text-end"><?= number_format((float)($rb['l3_pct'] ?? 0), 2) ?>%</td>
                                    </tr>
                                    <tr>
                                        <th scope="row">Qualifying Volume</th>
                                        <td class="text-end">₹<?= number_format((float)($rb['min_qualifying_volume'] ?? 0)) ?></td>
                                    </tr>
                                    <tr>
                                        <th scope="row">Legs Required</th>
                                        <td class="text-end"><?= (int)($rb['min_leg_count'] ?? 0) ?></td>
                                    </tr>
                                </tbody>
                            </table></div>
                            <?php if (!empty($benefits)): ?>
                                <div class="mt-2">
                                    <small class="text-muted">Benefits:</small>
                                    <ul class="small mb-0 ps-3">
                                        <?php foreach ($benefits as $k => $v): ?>
                                            <li><strong><?= htmlspecialchars(ucwords(str_replace('_', ' ', (string)$k)), ENT_QUOTES, 'UTF-8') ?>:</strong> <?= htmlspecialchars((string)(is_array($v) ? implode(', ', $v) : $v), ENT_QUOTES, 'UTF-8') ?></li>
                                        <?php endforeach; ?>
                                    </ul>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</div>
