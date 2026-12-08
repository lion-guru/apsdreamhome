<?php

if (php_sapi_name() !== 'cli') { http_response_code(403); exit('CLI only'); }

/**
 * create_whatsapp_utility_templates.php — create + register utility templates.
 *
 * Creates two UTILITY templates on the connected WhatsApp Business Account
 * (emi_reminder_due, payment_received) via the Meta Graph API using the
 * saved system token, and mirrors them into whatsapp_templates as
 * 'inactive' until Meta approval is synced. Idempotent: skips templates
 * that already exist locally.
 *
 * Usage: php scripts/create_whatsapp_utility_templates.php
 */

require __DIR__ . '/../config/bootstrap.php';

$db = App\Core\Database\Database::getInstance();
$pdo = $db->getConnection();

$getSetting = static function (string $key) use ($pdo): string {
    $stmt = $pdo->prepare("SELECT setting_value FROM site_settings WHERE setting_key = ? LIMIT 1");
    $stmt->execute([$key]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    return trim((string)($row['setting_value'] ?? ''));
};

$token = $getSetting('whatsapp_access_token');
$wabaId = $getSetting('whatsapp_business_account_id');
if ($token === '' || $wabaId === '') {
    echo "WhatsApp token/business id not configured in settings — aborting.\n";
    exit(1);
}

$templates = [
    [
        'name' => 'emi_reminder_due',
        'body' => 'Dear customer, your EMI of Rs {{1}} is due on {{2}}. Please pay on time to avoid late charges. - APS Dream Homes',
        'example' => [['10000', '15 Jan 2026']],
    ],
    [
        'name' => 'payment_received',
        'body' => 'Payment received with thanks. Amount: Rs {{1}}. Receipt: {{2}}. - APS Dream Homes, Gorakhpur',
        'example' => [['10000', 'REC-2026-001']],
    ],
];

foreach ($templates as $tpl) {
    $exists = $pdo->prepare("SELECT id FROM whatsapp_templates WHERE template_name = ? LIMIT 1");
    $exists->execute([$tpl['name']]);
    if ($exists->fetch(PDO::FETCH_ASSOC)) {
        echo "SKIP local exists: {$tpl['name']}\n";
        continue;
    }
    $payload = [
        'name' => $tpl['name'],
        'category' => 'UTILITY',
        'language' => 'en_US',
        'components' => [
            [
                'type' => 'BODY',
                'text' => $tpl['body'],
                'example' => ['body_text' => $tpl['example']],
            ],
        ],
    ];
    $ch = curl_init('https://graph.facebook.com/v21.0/' . $wabaId . '/message_templates');
    curl_setopt_array($ch, [
        CURLOPT_POST => true,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 30,
        CURLOPT_HTTPHEADER => ['Authorization: Bearer ' . $token, 'Content-Type: application/json'],
        CURLOPT_POSTFIELDS => json_encode($payload),
    ]);
    $resp = curl_exec($ch);
    $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    $data = is_string($resp) ? json_decode($resp, true) : null;
    $metaId = is_array($data) ? ($data['id'] ?? null) : null;
    if ($code !== 200 || empty($metaId)) {
        $err = $data['error']['message'] ?? ('HTTP ' . $code);
        // Template may already exist on Meta (created by an earlier partial
        // run) — look it up by name and mirror locally either way.
        $lookupCh = curl_init('https://graph.facebook.com/v21.0/' . $wabaId . '/message_templates?name=' . urlencode($tpl['name']) . '&fields=id,name,status,language');
        curl_setopt_array($lookupCh, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 30,
            CURLOPT_HTTPHEADER => ['Authorization: Bearer ' . $token],
        ]);
        $lookupResp = curl_exec($lookupCh);
        curl_close($lookupCh);
        $lookup = is_string($lookupResp) ? json_decode($lookupResp, true) : null;
        $found = is_array($lookup['data'][0] ?? null) ? $lookup['data'][0] : null;
        if (!$found) {
            echo "FAIL {$tpl['name']}: " . substr((string) $err, 0, 220) . "\n";
            continue;
        }
        echo "EXISTS-ON-META {$tpl['name']} status=" . ($found['status'] ?? '?') . " (mirroring locally)\n";
        $metaId = $found['id'] ?? null;
    }
    $stmt = $pdo->prepare("INSERT INTO whatsapp_templates (template_name, template_code, template_content, category, language, status, whatsapp_template_id, created_at, updated_at) VALUES (?, ?, ?, 'payment', 'en_US', 'pending_approval', ?, NOW(), NOW())");
    $stmt->execute([$tpl['name'], $tpl['name'], $tpl['body'], $metaId]);
    echo "CREATED {$tpl['name']} meta_id=" . ($metaId ?? 'unknown') . " status=" . ($data['status'] ?? 'PENDING') . " (local mirrored pending_approval until sync)\n";
}
echo "done\n";
