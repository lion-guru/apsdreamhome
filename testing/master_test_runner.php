<?php
/**
 * APS Dream Home — Master Test Orchestrator & Quality Gate
 *
 * Runs all levels of the testing pyramid in a single unified execution:
 *   [Level 1] Syntax & File Health
 *   [Level 2] Unit & Domain Engine Tests (Commission, Payout, Tenant Scoping, InputValidator, Captcha)
 *   [Level 3] End-to-End Workflow & Database Consistency Probe
 *   [Level 4] Live HTTP Production Smoke Test (38 Probes)
 *
 * Usage:
 *   php testing/master_test_runner.php
 *   php testing/master_test_runner.php --quick
 */

define('APS_ROOT', dirname(__DIR__));
require_once APS_ROOT . '/config/bootstrap.php';

$isQuick = in_array('--quick', $argv, true);
$startTime = microtime(true);

echo "\n";
echo "╔══════════════════════════════════════════════════════════════════════╗\n";
echo "║          APS DREAM HOME — MASTER TEST SUITE RUNNER                   ║\n";
echo "╚══════════════════════════════════════════════════════════════════════╝\n\n";

$suites = [
    'Syntax & File Health' => [
        // Catches the corruption class php -l CANNOT see: a file missing its
        // opening <?php executes as plain text (source echo + fatal 500).
        'PHP Open-Tag Scan' => 'php testing/open_tag_scan.php',
    ],
    'Unit Tests' => [
        'InputValidator & Captcha' => 'php testing/unit/test_input_validator_and_captcha.php',
        'Commission Engine'        => 'php testing/unit/test_commission.php',
        'Payout Processing'        => 'php testing/unit/test_payout.php',
        'Tenant Scoping'           => 'php testing/unit/test_tenant_scoping.php',
        'Rate Limit Path Tiers'    => 'php testing/unit/test_rate_limit_path.php',
        'EMI Statement Math'       => 'php testing/unit/test_emi_statement_math.php',
        'EMI Desk Permissions'     => 'php testing/unit/test_emi_permissions.php',
        'Cancellation Slab Policy' => 'php testing/unit/test_cancellation_policy.php',
        'Interest-Free EMI Schedule' => 'php testing/unit/test_interest_free_schedule.php',
        'Assistant Page Context (role gate + allowlist)' => 'php testing/unit/test_assistant_page_context.php',
        'WhatsApp Catalog Payload Builders' => 'php testing/unit/test_whatsapp_catalog_payloads.php',
        'Lead Scope Fallback & Privacy Controller Load' => 'php testing/unit/test_lead_scope_and_privacy.php',
    ],
    'Integration & E2E Workflows' => [
        'Business Workflow & DB Probe' => 'php testing/workflow_probe.php',
        'Mobile Admin Parity (registry + menu)' => 'php scripts/mobile_admin_parity.php',
        'Mobile Admin Write Path (rollback)' => 'php testing/mobile_admin_module_write_test.php',
        'Township Operations Health (21 Modules)' => 'php testing/township_health_probe.php',
        'Withdrawal Lifecycle Money Probe' => 'php testing/withdrawal_lifecycle_probe.php',
        'Portal Menu Links Probe' => 'php testing/portal_menu_links_probe.php',
        'Public RERA Placeholder Probe' => 'php testing/public_pending_rera_probe.php',
        'Township Lifecycle Full Chain (22 Steps)' => 'php testing/township_lifecycle_e2e_test.php',
        'Disbursement Dual-Approval E2E' => 'php testing/test_disbursement_e2e.php',
    ],
    'HTTP Production Smoke Tests' => [
        'Production Smoke Runner (38 Probes)' => 'php testing/production_smoke_runner.php',
    ]
];

$totalTests = 0;
$totalPassed = 0;
$totalFailed = 0;
$resultsSummary = [];

foreach ($suites as $category => $tests) {
    echo "────────────────────────────────────────────────────────────────────────\n";
    echo "  ▶ " . strtoupper($category) . "\n";
    echo "────────────────────────────────────────────────────────────────────────\n";

    foreach ($tests as $name => $cmd) {
        $totalTests++;
        $t0 = microtime(true);
        $output = [];
        $returnVar = 0;
        
        exec($cmd . ' 2>&1', $output, $returnVar);
        $duration = round((microtime(true) - $t0) * 1000, 1);
        $status = ($returnVar === 0) ? 'PASS' : 'FAIL';

        if ($status === 'PASS') {
            $totalPassed++;
            echo "  ✅ {$name} ({$duration}ms) — PASS\n";
            $resultsSummary[] = ['category' => $category, 'name' => $name, 'status' => 'PASS', 'time' => $duration];
        } else {
            $totalFailed++;
            echo "  ❌ {$name} ({$duration}ms) — FAILED (Exit Code: {$returnVar})\n";
            echo "     Output snippet:\n";
            $lastLines = array_slice($output, -6);
            foreach ($lastLines as $line) {
                echo "     | " . $line . "\n";
            }
            $resultsSummary[] = ['category' => $category, 'name' => $name, 'status' => 'FAIL', 'time' => $duration];
        }
    }
    echo "\n";
}

$elapsed = round(microtime(true) - $startTime, 2);

echo "════════════════════════════════════════════════════════════════════════\n";
echo "  TEST SUMMARY REPORT\n";
echo "════════════════════════════════════════════════════════════════════════\n";
echo "  Total Suites Run : {$totalTests}\n";
echo "  Passed           : {$totalPassed} ✅\n";
echo "  Failed           : {$totalFailed} " . ($totalFailed > 0 ? "❌" : "") . "\n";
echo "  Execution Time   : {$elapsed}s\n";
echo "════════════════════════════════════════════════════════════════════════\n";

if ($totalFailed === 0) {
    echo "  🎉 ALL TEST SUITES PASSED (100% HEALTHY). SYSTEM READY.\n\n";
    exit(0);
} else {
    echo "  ⚠️ SOME SUITES FAILED. PLEASE INSPECT LOGS ABOVE.\n\n";
    exit(1);
}
