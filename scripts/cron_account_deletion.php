<?php
/**
 * cron_account_deletion.php - nightly DPDP deletion executor (runner task 62).
 *
 * Executes account_deletion_requests rows that are 'scheduled' and past
 * their 30-day grace window. Execution is anonymize + retain, never a hard
 * delete: name/email/phone/address are anonymized, the account is marked
 * deleted, and sessions/api tokens/remember tokens are revoked. Financial
 * rows and KYC identifiers are deliberately untouched (8y tax / 5y PMLA
 * retention). Associate/agent/staff requests are 'admin_mediated' and are
 * NEVER executed here - they need a human offboarding.
 *
 * Idempotent: each request is a status CAS inside its own transaction, so
 * a rerun after a crash cannot anonymize twice.
 *
 * Dry-run by default (runner forwards --live only when the runner itself
 * gets --live): prints what WOULD be executed, writes nothing.
 *
 * Usage: php scripts/cron_account_deletion.php [--dry-run|--live]
 */

if (php_sapi_name() !== 'cli') {
    http_response_code(403);
    exit("CLI only\n");
}

require_once dirname(__DIR__) . '/config/bootstrap_cli.php';

$live = in_array('--live', $argv ?? [], true) || in_array('--execute', $argv ?? [], true);

try {
    $svc = new \App\Services\Privacy\AccountDeletionService();
    $res = $svc->executeDue($live, 50);
    $mode = $res['dry_run'] ? 'dry-run' : 'live';
    echo "account deletion executor ($mode): " . count($res['details']) . " due request(s)"
        . ($res['dry_run'] ? ' - nothing written. ' : " - executed={$res['executed']} skipped={$res['skipped']}. ")
        . PHP_EOL;
    foreach ($res['details'] as $d) {
        echo '  - ' . $d . PHP_EOL;
    }
    exit(0);
} catch (\Throwable $e) {
    fwrite(STDERR, 'account deletion executor failed: ' . $e->getMessage() . PHP_EOL);
    exit(1);
}
