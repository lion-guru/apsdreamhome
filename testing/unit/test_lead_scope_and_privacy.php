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

echo "\nResult: {$pass} passed, {$fail} failed\n";
exit($fail > 0 ? 1 : 0);
