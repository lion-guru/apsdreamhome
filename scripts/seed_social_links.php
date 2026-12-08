<?php

if (php_sapi_name() !== 'cli') { http_response_code(403); exit('CLI only'); }

/**
 * seed_social_links.php — fill social profile links from VERIFIED public
 * profiles (checked live 2026-12-08). Fill-if-empty only: never overwrites
 * values the owner already set in Site Settings.
 *
 *   Facebook : https://www.facebook.com/AbhaySinghSuryawansi/ (748 followers, "APS Dream Homes | Gorakhpur")
 *   Instagram: https://www.instagram.com/apsdreamhomes/       (343 followers, @apsdreamhomes)
 *   YouTube  : no own channel found — the @apsdreamhome handle 404s and the
 *              "abs dream home" channel belongs to a different company
 *              (ABS Dream Home & Height, Prayagraj); deliberately left unset.
 *
 * Idempotent. Also clears a previously-seeded dead YouTube URL
 * (youtube.com/@apsdreamhome returned 404 when verified).
 */
require __DIR__ . '/../config/bootstrap.php';

use App\Core\Database\Database;
use App\Services\SiteContentService;

$db = Database::getInstance();
$svc = SiteContentService::getInstance();
$settings = $svc->getSection('settings');

$verified = [
    'social_facebook' => 'https://www.facebook.com/AbhaySinghSuryawansi/',
    'social_instagram' => 'https://www.instagram.com/apsdreamhomes/',
];

foreach ($verified as $key => $url) {
    $current = trim((string) ($settings[$key] ?? ''));
    if ($current !== '') {
        echo "SKIP $key already set\n";
        continue;
    }
    $existing = $db->fetchOne("SELECT id FROM site_settings WHERE setting_key = ?", [$key]);
    if ($existing) {
        $db->execute("UPDATE site_settings SET setting_value = ?, `value` = ?, updated_at = NOW() WHERE setting_key = ?", [$url, $url, $key]);
    } else {
        $db->execute("INSERT INTO site_settings (setting_key, setting_value, `value`, category, created_at, updated_at) VALUES (?, ?, ?, 'appearance', NOW(), NOW())", [$key, $url, $url]);
    }
    if (!$svc->update('settings', $key, $url)) {
        $svc->create(['section' => 'settings', 'content_key' => $key, 'content_value' => $url, 'content_type' => 'text', 'content_group' => 'appearance', 'sort_order' => 0, 'is_active' => 1]);
    }
    echo "SET $key\n";
}

// Clear the dead YouTube handle (404 verified 2026-12-08) in both stores.
$db->execute("UPDATE site_settings SET setting_value = '', `value` = '', updated_at = NOW() WHERE setting_key = 'social_youtube'");
$db->execute("UPDATE site_content SET content_value = '' WHERE section = 'settings' AND content_key = 'social_youtube'");
echo "CLEARED social_youtube (dead @apsdreamhome handle)\n";
echo "social seed ready\n";
