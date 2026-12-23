<?php
/**
 * Unit Tests: Meta WhatsApp catalog / carousel payload builders.
 *
 * Pure builders — no DB queries, no HTTP calls, no live sends.
 * Run: php testing/unit/test_whatsapp_catalog_payloads.php
 */

require_once dirname(__DIR__, 2) . '/config/bootstrap.php';

use App\Services\Communication\WhatsAppService;

$svc = new WhatsAppService([
    'access_token' => 'TEST_ONLY_TOKEN',
    'phone_number_id' => '123456789',
    'catalog_id' => 'CAT_TEST',
    'api_version' => 'v21.0',
    'verify_token' => 'TEST_VERIFY_TOKEN',
]);

$pass = 0;
$fail = 0;
function check(bool $ok, string $label): void
{
    global $pass, $fail;
    if ($ok) { $pass++; echo "  OK {$label}\n"; }
    else { $fail++; echo "  FAIL {$label}\n"; }
}

echo "\n-- config / phone normalization --\n";
check($svc->getApiVersion() === 'v21.0', 'api_version v21.0');
check($svc->getCatalogId() === 'CAT_TEST', 'catalog_id from config');
check($svc->isConfigured(), 'configured flag');

echo "\n-- single product (product) --\n";
$single = $svc->buildSingleProductPayload('9876543210', 'CAT_TEST', 'plot_1', 'Plot details');
check($single['type'] === 'interactive' && $single['interactive']['type'] === 'product', 'interactive/product');
check($single['to'] === '919876543210', '10-digit phone gets India code');
check($single['interactive']['action']['catalog_id'] === 'CAT_TEST', 'catalog_id in action');
check($single['interactive']['action']['product_retailer_id'] === 'plot_1', 'retailer id in action');

echo "\n-- multi-product (product_list) caps --\n";
$sections = [];
for ($s = 0; $s < 12; $s++) {
    $items = [];
    for ($i = 0; $i < 4; $i++) {
        $items[] = ['product_retailer_id' => 'plot_' . ($s * 4 + $i)];
    }
    $sections[] = ['title' => 'Section ' . $s, 'product_items' => $items];
}
$list = $svc->buildProductListPayload('919876543210', 'APS Plots', 'Available', 'View Plots', $sections, 'CAT_TEST');
$outSections = $list['interactive']['action']['sections'];
$itemCount = 0;
foreach ($outSections as $sec) { $itemCount += count($sec['product_items']); }
check($list['interactive']['type'] === 'product_list', 'interactive/product_list');
check($list['interactive']['action']['catalog_id'] === 'CAT_TEST', 'catalog_id in product_list action');
check(count($outSections) <= 10, 'sections capped at 10 (' . count($outSections) . ')');
check($itemCount <= 30, 'items capped at 30 (' . $itemCount . ')');
check($list['interactive']['action']['button'] === 'View Plots', 'CTA button preserved');

echo "\n-- interactive carousel template --\n";
$cards = [];
for ($c = 0; $c < 12; $c++) {
    $cards[] = [
        'image_url' => 'https://example.com/plot' . $c . '.jpg',
        'body' => 'Suryoday Plot ' . $c,
        'cta_type' => $c === 1 ? 'quick_reply' : 'url',
        'url_suffix' => 'plot=' . $c,
        'button_payload' => 'VIEW_PLOT_' . $c,
    ];
}
$carousel = $svc->buildCarouselTemplatePayload('919876543210', 'Available plots', $cards);
$components = $carousel['template']['components'];
$cardList = $components[1]['cards'] ?? [];
check($carousel['type'] === 'template' && $carousel['template']['name'] === 'carousel', 'template/carousel');
check($components[0]['type'] === 'body' && $components[1]['type'] === 'carousel', 'body + carousel components');
check(count($cardList) === 10, 'cards capped at 10 (' . count($cardList) . ')');
check($cardList[0]['components'][0]['type'] === 'header', 'card image header present');
check($cardList[0]['components'][2]['sub_type'] === 'url', 'url CTA');
check($cardList[1]['components'][2]['sub_type'] === 'quick_reply', 'quick_reply CTA');

echo "\n-- catalog item mapping + webhook verification --\n";
$items = [
    ['product_retailer_id' => 'plot_1', 'title' => 'Suryoday Plot 1', 'price' => 550000, 'area_sqft' => 1000, 'image_url' => '', 'location' => 'Gorakhpur'],
    ['product_retailer_id' => 'plot_2', 'title' => 'Suryoday Plot 2', 'price' => 660000, 'area_sqft' => 1200, 'image_url' => '', 'location' => 'Gorakhpur'],
];
check(count($svc->catalogItemsToProductSections($items)[0]['product_items']) === 2, 'items -> product sections');
$cards2 = $svc->catalogItemsToCarouselCards($items);
check(count($cards2) === 2 && strpos($cards2[0]['body'], 'Rs.550,000') !== false, 'items -> carousel cards with price');
check($svc->verifyWebhook('subscribe', 'TEST_VERIFY_TOKEN', 'CHALLENGE_123') === 'CHALLENGE_123', 'webhook challenge accepted');
check($svc->verifyWebhook('subscribe', 'WRONG', 'CHALLENGE_123') === null, 'webhook wrong token rejected');
check(!str_contains(json_encode([$single, $list, $carousel]), 'TEST_ONLY_TOKEN'), 'access token never appears in payloads');

echo "\n-- webhook HMAC signature verification --\n";
$secretSvc = new WhatsAppService([
    'access_token' => 'TEST_ONLY_TOKEN',
    'phone_number_id' => '123456789',
    'catalog_id' => 'CAT_TEST',
    'api_version' => 'v21.0',
    'verify_token' => 'TEST_VERIFY_TOKEN',
    'app_secret' => 'TEST_APP_SECRET',
]);
$raw = '{"object":"whatsapp_business_account"}';
$sig = 'sha256=' . hash_hmac('sha256', $raw, 'TEST_APP_SECRET');
check($secretSvc->hasWebhookSecret(), 'app secret present');
check($secretSvc->verifyWebhookSignature($raw, $sig), 'valid X-Hub-Signature-256 accepted');
check(!$secretSvc->verifyWebhookSignature($raw, 'sha256=deadbeef'), 'bad signature rejected');
check(!$secretSvc->verifyWebhookSignature($raw, null), 'missing signature rejected');
check(!$svc->hasWebhookSecret() && $svc->verifyWebhookSignature($raw, null), 'legacy pass-through when no secret configured');

echo "\nResult: {$pass} passed, {$fail} failed\n";
exit($fail > 0 ? 1 : 0);
