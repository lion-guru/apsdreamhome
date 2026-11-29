<?php
/**
 * S814: five notification views include this partial, but the file never
 * existed — so every notification desk silently rendered with no stat cards.
 * Values come only from NotificationController::getDashboardData() ($stats):
 * emails_sent_today, sms_sent_today, failed_messages, total_templates.
 * No data is fabricated here; missing keys render as 0.
 */
$stats = isset($stats) && is_array($stats) ? $stats : [];
$ncCards = [
    ['label' => 'Emails sent today', 'value' => (int)($stats['emails_sent_today'] ?? 0), 'icon' => 'fas fa-envelope', 'color' => 'primary'],
    ['label' => 'SMS sent today', 'value' => (int)($stats['sms_sent_today'] ?? 0), 'icon' => 'fas fa-comment-dots', 'color' => 'info'],
    ['label' => 'Failed messages', 'value' => (int)($stats['failed_messages'] ?? 0), 'icon' => 'fas fa-exclamation-triangle', 'color' => 'danger'],
    ['label' => 'Active templates', 'value' => (int)($stats['total_templates'] ?? 0), 'icon' => 'fas fa-layer-group', 'color' => 'success'],
];
?>
<div class="row g-3 mb-4">
    <?php foreach ($ncCards as $card): ?>
        <div class="col-6 col-lg-3">
            <div class="card aps-cp-card h-100 border-0 shadow-sm">
                <div class="card-body aps-cp-card-body d-flex align-items-center gap-3">
                    <div class="flex-shrink-0 text-<?= htmlspecialchars($card['color'], ENT_QUOTES, 'UTF-8') ?>">
                        <i class="<?= htmlspecialchars($card['icon'], ENT_QUOTES, 'UTF-8') ?> fa-2x"></i>
                    </div>
                    <div>
                        <div class="fs-4 fw-bold"><?= number_format($card['value']) ?></div>
                        <div class="small text-muted"><?= htmlspecialchars($card['label'], ENT_QUOTES, 'UTF-8') ?></div>
                    </div>
                </div>
            </div>
        </div>
    <?php endforeach; ?>
</div>
