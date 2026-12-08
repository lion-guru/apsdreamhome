<?php

if (php_sapi_name() !== 'cli') { http_response_code(403); exit('CLI only'); }

/**
 * setup_production.php — one-command production bring-up (owner request
 * 2026-12-08: "jo bhi chize website ko chalne ke liye chahiye wo server par
 * khud se install ho jani chahiye").
 *
 * What it does, in order:
 *   1. Checks PHP version + required extensions (reports, never installs
 *      system packages — that needs root; see deploy/setup-server.sh).
 *   2. Verifies .env essentials exist (never prints secret values).
 *   3. Creates storage directories the app writes to.
 *   4. Checks the tesseract OCR binary (optional feature).
 *   5. Runs the AUDITED, IDEMPOTENT migration allowlist below.
 *      Historical one-off/data scripts (phase*, drop/archive/reassign
 *      fixes) are deliberately NOT auto-run — they are listed at the end
 *      for manual review against the imported DB dump.
 *
 * Usage:
 *   php scripts/setup_production.php           # plan + checks only (dry)
 *   php scripts/setup_production.php --yes     # actually run migrations
 *
 * Fresh-server order: composer install -> import DB dump -> this script --yes.
 */

// ---------------------------------------------------------------------------
// Audited idempotent migrations (CREATE TABLE IF NOT EXISTS / ADD COLUMN if
// missing / INSERT IGNORE / guarded ALTER). Re-running any of these is a
// no-op once applied. Keep this list curated — never glob scripts/migrate_*.
const MIGRATION_ALLOWLIST = [
    'migrate_admin_menu_desk_pages.php',
    'migrate_admin_menu_disbursement_media.php',
    'migrate_admin_menu_renovation.php',
    'migrate_agent_executions_columns.php',
    'migrate_agent_state_columns.php',
    'migrate_agent_tasks_queue.php',
    'migrate_builder_applications.php',
    'migrate_builder_portal.php',
    'migrate_channel_partners.php',
    'migrate_commission_disputes.php',
    'migrate_commission_dispute_timeline.php',
    'migrate_consent_logs.php',
    'migrate_construction_geo.php',
    'migrate_construction_photo.php',
    'migrate_crm_sla_escalations.php',
    'migrate_developers.php',
    'migrate_disbursement.php',
    'migrate_document_acknowledgements.php',
    'migrate_document_share_links.php',
    'migrate_document_tags.php',
    'migrate_drip_ab_tracking.php',
    'migrate_insurance_claims.php',
    'migrate_forecast_suggestion_tables.php',
    'migrate_land_approvals.php',
    'migrate_legal_enquiries.php',
    'migrate_loan_applications.php',
    'migrate_market_intel.php',
    'migrate_marketing_spend.php',
    'migrate_material_price_history.php',
    'migrate_media_bookings.php',
    'migrate_moving_requests.php',
    'migrate_partner_login_attempts.php',
    'migrate_purchase_order_lifecycle.php',
    'migrate_rag_versions.php',
    'migrate_refund_rejected_status.php',
    'migrate_referral_lead_fields.php',
    'migrate_renovation_requests.php',
    'migrate_rental_enquiries.php',
    'migrate_smart_home_requests.php',
    'migrate_social_image_url.php',
    'migrate_rental_listings.php',
    'migrate_muhurat_dates.php',
    'migrate_snagging_photos_assign.php',
    'migrate_support_ticket_sla.php',
    'migrate_task_logs_fk.php',
    'migrate_visitor_blacklist.php',
    'migrate_visitor_entries.php',
    'migrate_workflow_unification.php',
    'migrate_workflow_branches.php',
    'migrate_social_agent.php',
    'seed_social_links.php',
];

$root = dirname(__DIR__);
$run = in_array('--yes', $argv ?? [], true);

echo "=== APS Dream Home production setup ===\n";
echo 'Mode: ' . ($run ? 'APPLY (migrations will run)' : 'PLAN ONLY (add --yes to apply)') . "\n\n";

// 1. PHP version + extensions -------------------------------------------------
echo "[1] PHP " . PHP_VERSION . ' (' . PHP_SAPI . ")\n";
$fail = 0;
if (version_compare(PHP_VERSION, '8.0.0', '<')) {
    echo "    FAIL php >= 8.0 required\n";
    $fail++;
}
foreach (['pdo_mysql', 'mbstring', 'gd', 'curl', 'json', 'fileinfo', 'openssl', 'zip', 'xml'] as $ext) {
    $ok = extension_loaded($ext);
    echo '    ' . ($ok ? 'OK  ' : 'MISS') . " ext-$ext\n";
    if (!$ok) {
        $fail++;
    }
}
echo $fail === 0 ? "    extensions OK\n\n" : "    -> install missing extensions (see deploy/setup-server.sh or your host panel)\n\n";

// 2. .env essentials (presence only) -----------------------------------------
echo "[2] .env checks\n";
$envPath = $root . '/.env';
if (!is_file($envPath)) {
    echo "    MISS .env not found — create it from .env.example (DB creds, APP_ENV=production, BASE_URL)\n";
    $fail++;
} else {
    $env = (string) file_get_contents($envPath);
    foreach (['DB_HOST', 'DB_DATABASE', 'DB_USERNAME', 'APP_ENV'] as $key) {
        $present = (bool) preg_match('/^' . preg_quote($key, '/') . '=\S+/m', $env);
        echo '    ' . ($present ? 'OK  ' : 'MISS') . " $key\n";
        if (!$present) {
            $fail++;
        }
    }
    // BASE_URL is optional locally (derived from server vars) — recommend
    // setting it explicitly in production, but absence is not a failure.
    $hasBaseUrl = (bool) preg_match('/^BASE_URL=\S+/m', $env);
    echo '    ' . ($hasBaseUrl ? 'OK  ' : 'NOTE') . " BASE_URL " . ($hasBaseUrl ? '' : '(absent — derived from server vars; set explicitly in production)') . "\n";
}
echo "\n";

// 3. Storage directories ------------------------------------------------------
echo "[3] Storage directories\n";
foreach ([
    'storage/app/construction',
    'storage/app/snagging_photos',
    'storage/app/customer_documents',
    'storage/app/rag_uploads',
    'storage/logs',
    'storage/logs/code_review',
    'uploads/ocr',
] as $dir) {
    $path = $root . '/' . $dir;
    if (!is_dir($path)) {
        if ($run) {
            mkdir($path, 0775, true);
            echo "    CREATED $dir\n";
        } else {
            echo "    MISSING $dir (will create with --yes)\n";
        }
    } else {
        echo "    OK $dir\n";
    }
}
echo "\n";

// 4. OCR engine (optional feature) -------------------------------------------
echo "[4] OCR engine (optional)\n";
require_once $root . '/config/bootstrap.php';
try {
    $ocr = new \App\Services\OcrService(\App\Core\Database\Database::getInstance());
    $engine = $ocr->ocrEngineStatus();
    if ($engine['available']) {
        echo '    OK tesseract: ' . $engine['binary'] . "\n";
    } else {
        echo "    SKIP tesseract not found — website runs normally; install with: apt install tesseract-ocr (Linux) or winget (Windows), or set OCR_TESSERACT_BIN\n";
    }
} catch (\Throwable $e) {
    echo '    SKIP engine check failed: ' . $e->getMessage() . "\n";
}
echo "\n";

// 5. Migrations ---------------------------------------------------------------
echo '[5] Migrations (' . count(MIGRATION_ALLOWLIST) . " audited idempotent)\n";
$passed = 0;
$failed = [];
foreach (MIGRATION_ALLOWLIST as $file) {
    $path = $root . '/scripts/' . $file;
    if (!is_file($path)) {
        echo "    SKIP missing $file\n";
        continue;
    }
    if (!$run) {
        echo "    PLAN $file\n";
        continue;
    }
    $out = [];
    $code = 0;
    exec('php ' . escapeshellarg($path) . ' 2>&1', $out, $code);
    if ($code === 0) {
        $passed++;
        echo "    OK $file\n";
    } else {
        $failed[] = $file;
        echo "    FAIL $file (exit $code)\n";
        foreach (array_slice($out, -3) as $line) {
            echo "         $line\n";
        }
    }
}
echo "\n";

// 6. Manual-review scripts (never auto-run) -----------------------------------
$all = array_map('basename', glob($root . '/scripts/migrate_*.php') ?: []);
$manual = array_values(array_diff($all, MIGRATION_ALLOWLIST));
echo '[6] NOT auto-run (' . count($manual) . " historical one-off scripts — review against your imported dump before running any):\n";
foreach ($manual as $file) {
    echo "    - $file\n";
}
echo "\n=== SUMMARY ===\n";
echo 'checks failed: ' . $fail . "\n";
if ($run) {
    echo 'migrations passed: ' . $passed . '/' . count(MIGRATION_ALLOWLIST) . "\n";
    echo 'migrations failed: ' . count($failed) . ($failed ? ' (' . implode(', ', $failed) . ')' : '') . "\n";
} else {
    echo "plan only — re-run with --yes to apply (take a DB backup first)\n";
}
echo "Cron (Linux): 15 2 * * * php $root/scripts/run_all_crons.php\n";
exit($fail > 0 || $failed !== [] ? 1 : 0);
