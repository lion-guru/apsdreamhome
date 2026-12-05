<?php
/**
 * Bhulekh parser probe (2026-12-05) — asserts pure helpers + manual HTML
 * parser against a clearly-labelled TEST fixture. Zero DB writes.
 */
require_once __DIR__ . '/../config/bootstrap.php';

use App\Services\Land\BhulekhFetchService;
use App\Core\Database\Database;

$pass = 0;
$fail = 0;
$check = static function (string $label, bool $cond) use (&$pass, &$fail): void {
    if ($cond) {
        $pass++;
        echo "PASS {$label}\n";
    } else {
        $fail++;
        echo "FAIL {$label}\n";
    }
};

$check("normalizeGata('Gata 1208')", BhulekhFetchService::normalizeGata('Gata 1208') === '1208');
$check("normalizeGata('1208')", BhulekhFetchService::normalizeGata('1208') === '1208');
$check("normalizeGata(' gata 0508 ')", BhulekhFetchService::normalizeGata(' gata 0508 ') === '508');
$check("villageKey Tal Kandala == Talkandala", BhulekhFetchService::villageKey('Tal Kandala') === BhulekhFetchService::villageKey('Talkandala'));
$check("villageKey Talkandra close", BhulekhFetchService::villageKey('Talkandra') === 'talkandra');

$pdo = Database::getInstance()->getPdo();
$check('PDO available', $pdo !== null);
if ($pdo !== null) {
    $svc = new BhulekhFetchService($pdo);
    $fixtureBase = tempnam(sys_get_temp_dir(), 'bhulekh_fixture_');
    $fixture = $fixtureBase . '.html';
    file_put_contents($fixture, '<html><body><table><tr><td>खाता संख्या: 452</td></tr>'
        . '<tr><td>रकबा 0.1210 हेक्टेयर</td></tr></table></body></html>');
    $parsed = $svc->parseManualHtml($fixture);
    $check('parseManualHtml khata=452', ($parsed['khata_number'] ?? null) === '452');
    $check('parseManualHtml rakba ha->acre', isset($parsed['total_area_acres']) && abs((float)$parsed['total_area_acres'] - 0.2990) < 0.001);
    @unlink($fixture);
    @unlink($fixtureBase);

    // Tables-safety: migration must have created cache tables before desk works.
    $t = $pdo->query("SHOW TABLES LIKE 'bhulekh_records'")->fetchColumn();
    $check('bhulekh_records table exists', $t === 'bhulekh_records');
}

echo "RESULT pass={$pass} fail={$fail}\n";
exit($fail === 0 ? 0 : 1);
