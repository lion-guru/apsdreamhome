<?php
/**
 * Unit Tests: rate-limit tier path normalization (D-071)
 *
 * A sub-directory deployment (/apsdreamhome/api/...) used to downgrade every
 * API request to the 'web' tier because the check was a raw REQUEST_URI
 * prefix. rateLimitTypeForUri() now strips BASE_URL's path first.
 *
 * Run: php testing/unit/test_rate_limit_path.php
 */

require_once dirname(__DIR__, 2) . '/config/bootstrap.php';

class RateLimitPathProbe
{
    use \App\Http\Controllers\Traits\HasRateLimiting;

    public function typeFor(string $uri): string
    {
        return $this->rateLimitTypeForUri($uri);
    }
}

$pass = 0;
$fail = 0;

function assert_equals($expected, $actual, string $msg): void
{
    global $pass, $fail;
    if ($expected === $actual) { $pass++; echo "  OK $msg\n"; }
    else { $fail++; echo "  FAIL $msg - expected " . var_export($expected, true) . ", got " . var_export($actual, true) . "\n"; }
}

echo "\n-- rate limit tier resolution --\n";

$probe = new RateLimitPathProbe();
$basePath = rtrim((string)(parse_url(defined('BASE_URL') ? BASE_URL : '', PHP_URL_PATH) ?: ''), '/');
echo "BASE_URL path: '{$basePath}'\n";

assert_equals('api', $probe->typeFor($basePath . '/api/v2/mobile/admin/menu'), 'API under the deployment path is the api tier');
assert_equals('api', $probe->typeFor('/api/v2/mobile/admin/menu'), 'API at host root is still the api tier');
assert_equals('auth', $probe->typeFor($basePath . '/auth/login'), 'login under the deployment path is the auth tier');
assert_equals('auth', $probe->typeFor($basePath . '/login'), 'plain /login is the auth tier');
assert_equals('web', $probe->typeFor($basePath . '/admin/dashboard'), 'admin pages stay on the web tier');
assert_equals('web', $probe->typeFor('/apiary/not-an-api'), "'/apiary' must not be mistaken for '/api/'");
assert_equals('api', $probe->typeFor($basePath . '/api/x?query=1'), 'query string is ignored');
assert_equals('web', $probe->typeFor(''), 'empty URI falls back to the web tier');

echo "\nResult: {$pass} passed, {$fail} failed\n";
exit($fail > 0 ? 1 : 0);
