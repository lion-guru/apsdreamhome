<?php
/**
 * Unit Tests: manager lead scope fallback + privacy controller loadability
 * (fixes landed 2026-12-22)
 *
 * - users.reports_to does not exist in the live schema; CRMService must fall
 *   back to self scope instead of emitting a 1054 team predicate.
 * - getRoleDashboardData() must bind the lead-filter params for by_source /
 *   weekly_trend (was SQLSTATE[HY093] invalid parameter number).
 * - MobilePrivacyApiController must load: private json()/input() overrides of
 *   the parent chain used to be a compile-time fatal.
 *
 * Run: php testing/unit/test_lead_scope_and_privacy.php
 */

require_once dirname(__DIR__, 2) . '/config/bootstrap.php';

$pass = 0;
$fail = 0;

function assert_true(bool $cond, string $msg): void
{
    global $pass, $fail;
    if ($cond) { $pass++; echo "  OK $msg\n"; }
    else { $fail++; echo "  FAIL $msg\n"; }
}

echo "\n-- privacy controller loadability --\n";
assert_true(
    class_exists('App\\Http\\Controllers\\Api\\MobilePrivacyApiController'),
    'MobilePrivacyApiController loads without a fatal'
);

echo "\n-- manager lead scope fallback (users.reports_to absent) --\n";
$db = \App\Core\Database\Database::getInstance();
$hasReportsTo = $db->fetchAll("SHOW COLUMNS FROM users LIKE 'reports_to'");
echo '  (live users.reports_to columns: ' . count($hasReportsTo) . ")\n";

$manager = $db->fetchOne("SELECT id FROM users WHERE role = 'manager' ORDER BY id LIMIT 1");
if (!$manager) {
    echo "  SKIP no manager user in DB\n";
} else {
    $svc = new \App\Services\CRMService();

    $leads = $svc->getLeads([], (int) $manager['id'], 'manager');
    assert_true(is_array($leads) && array_key_exists('leads', $leads), 'getLeads(manager) returns the envelope without a SQL error');

    $dash = $svc->getRoleDashboardData((int) $manager['id'], 'manager');
    assert_true(!isset($dash['error']), 'manager dashboard has no error key' . (isset($dash['error']) ? ' (' . $dash['error'] . ')' : ''));
    assert_true(array_key_exists('by_source', $dash) && is_array($dash['by_source']), 'by_source rendered (HY093 param binding fixed)');
    assert_true(array_key_exists('weekly_trend', $dash) && is_array($dash['weekly_trend']), 'weekly_trend rendered (HY093 param binding fixed)');
}

echo "\n-- mobile GET endpoints run read-only (construction-track HY093 regression) --\n";
$withBookings = $db->fetchOne("SELECT customer_id FROM plot_bookings WHERE customer_id IS NOT NULL ORDER BY id DESC LIMIT 1");
if (!$withBookings) {
    echo "  SKIP no booking with a customer in DB\n";
} else {
    $GLOBALS['api_user_id'] = (int) $withBookings['customer_id'];
    $GLOBALS['api_user_role'] = 'customer';
    $ctrl = new \App\Http\Controllers\Api\MobileUserApiController();
    // Duplicate plot/colony ids used to make IN(...) placeholder count differ
    // from the bound params -> SQLSTATE[HY093] -> 500.
    // Direct CLI calls can emit "headers already sent" warnings from the
    // security-header traits; they are a CLI artifact, not a response error.
    $oldLevel = error_reporting(E_ERROR);
    ob_start();
    $ctrl->getConstructionTrack();
    $raw = ob_get_clean();
    error_reporting($oldLevel);
    $json = json_decode($raw, true);
    if (!is_array($json)) {
        // CLI artifact: security-header traits emit "headers already sent"
        // HTML warnings before the JSON body - parse from the JSON start.
        $pos = strrpos($raw, '{"success"');
        $json = $pos !== false ? json_decode(substr($raw, $pos), true) : null;
    }
    assert_true(is_array($json) && !empty($json['success']), 'getConstructionTrack returns success JSON' . (is_array($json) && empty($json['success']) ? ' (' . ($json['error'] ?? '?') . ')' : ''));
    assert_true(is_array($json['data'] ?? null), 'getConstructionTrack returns a data list');
}

echo "\n-- gratuity liability report (null legacy_id regression) --\n";
try {
    $report = (new \App\Services\GratuityService())->getLiabilityReport();
    assert_true(is_array($report), 'getLiabilityReport returns an array without a TypeError');
} catch (\Throwable $e) {
    assert_true(false, 'getLiabilityReport threw ' . get_class($e) . ': ' . $e->getMessage());
}

echo "\nResult: {$pass} passed, {$fail} failed\n";
exit($fail > 0 ? 1 : 0);
