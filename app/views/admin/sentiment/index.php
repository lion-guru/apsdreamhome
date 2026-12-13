<?php
$perLead = $per_lead ?? [];
$alertCount = $alert_count ?? 0;
$esc = static fn ($v): string => htmlspecialchars((string) ($v ?? ''), ENT_QUOTES, 'UTF-8');
$labelBadge = ['positive' => 'success', 'negative' => 'danger', 'neutral' => 'secondary'];
?>
<div class="container-fluid py-4">
    <div class="mb-4">
        <h4 class="mb-1"><i class="fas fa-heart-pulse me-2 text-primary"></i>Customer Sentiment Radar</h4>
        <p class="text-muted mb-0">Rule-based keyword heuristic over recorded lead activities — not NLP AI. A lead is flagged when its <strong>3 most recent interactions are all negative</strong> by the disclosed wordlists below. Review prompts only; nothing is auto-actioned.</p>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-md-4">
            <div class="card border-0 shadow-sm h-100"><div class="card-body text-center">
                <div class="fs-4 fw-bold"><?= count($perLead) ?></div>
                <div class="small text-muted">Leads with recorded activities</div>
            </div></div>
        </div>
        <div class="col-md-4">
            <div class="card border-0 shadow-sm h-100"><div class="card-body text-center">
                <div class="fs-4 fw-bold text-danger"><?= (int) $alertCount ?></div>
                <div class="small text-muted">3+ consecutive negative interactions — manager review</div>
            </div></div>
        </div>
        <div class="col-md-4">
            <div class="card border-0 shadow-sm h-100"><div class="card-body text-center">
                <div class="fs-4 fw-bold"><?= array_sum(array_column($perLead, 'count')) ?></div>
                <div class="small text-muted">Interactions scored</div>
            </div></div>
        </div>
    </div>

    <?php if (empty($perLead)): ?>
        <div class="alert alert-info">No lead activities recorded yet — sentiment appears once calls/notes are logged.</div>
    <?php else: ?>
    <div class="card border-0 shadow-sm"><div class="table-responsive">
        <table class="table table-hover align-middle mb-0 aps-mcards">
            <thead><tr>
                <th scope="col">Lead</th><th scope="col" class="text-end">Interactions</th>
                <th scope="col" class="text-end">Neg / Pos</th><th scope="col" class="text-end">Avg score</th>
                <th scope="col">Last interaction</th><th scope="col">Trend</th><th scope="col">Alert</th>
            </tr></thead>
            <tbody>
            <?php foreach ($perLead as $row): ?>
                <tr>
                    <td data-label="Lead">
                        <a href="<?= BASE_URL ?>/admin/leads/<?= (int) $row['lead_id'] ?>"><?= $esc($row['lead_name']) ?></a>
                        <br><span class="small text-muted"><?= $esc($row['lead_phone'] ?? '') ?> · <?= $esc(ucwords(str_replace('_', ' ', (string) ($row['lead_status'] ?? '')))) ?></span>
                    </td>
                    <td class="text-end" data-label="Interactions"><?= (int) $row['count'] ?></td>
                    <td class="text-end" data-label="Neg / Pos"><span class="text-danger"><?= (int) $row['negatives'] ?></span> / <span class="text-success"><?= (int) $row['positives'] ?></span></td>
                    <td class="text-end" data-label="Avg score"><?= number_format((float) $row['avg'], 2) ?></td>
                    <td data-label="Last interaction"><span class="badge bg-<?= $labelBadge[$row['last_label']] ?? 'secondary' ?>"><?= $esc(ucfirst($row['last_label'])) ?></span> <span class="small text-muted"><?= $esc($row['last_at'] ?? '') ?></span></td>
                    <td class="small" data-label="Trend">
                        <?php if ($row['trend'] === null): ?>
                            <span class="text-muted">— (needs 4+ interactions)</span>
                        <?php elseif ($row['trend'] > 0.05): ?>
                            <span class="text-success">improving (+<?= number_format((float) $row['trend'], 2) ?>)</span>
                        <?php elseif ($row['trend'] < -0.05): ?>
                            <span class="text-danger">worsening (<?= number_format((float) $row['trend'], 2) ?>)</span>
                        <?php else: ?>
                            <span class="text-muted">flat</span>
                        <?php endif; ?>
                    </td>
                    <td data-label="Alert">
                        <?php if ($row['streak'] >= 3): ?>
                            <span class="badge bg-danger"><?= (int) $row['streak'] ?>× negative in a row — review</span>
                        <?php else: ?>
                            <span class="text-muted small">—</span>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div></div>
    <?php endif; ?>

    <details class="mt-4">
        <summary class="fw-semibold">Scoring wordlists (exact, disclosed)</summary>
        <p class="small text-muted mt-2 mb-1">An interaction scores −1 per negative word matched and +1 per positive word matched (word-boundary matches, English + Hinglish roman). Neutral interactions score 0.</p>
        <p class="small mb-1"><strong class="text-danger">Negative:</strong> <?= $esc(implode(', ', $negative_words ?? [])) ?></p>
        <p class="small mb-0"><strong class="text-success">Positive:</strong> <?= $esc(implode(', ', $positive_words ?? [])) ?></p>
    </details>
</div>
