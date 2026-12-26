#!/usr/bin/env php
<?php
/**
 * Master Cron Runner — APS Dream Home
 * =====================================
 * Single entry point for ALL automated tasks. Run daily via Windows Task Scheduler.
 *
 * Tasks executed:
 *   DAILY:
 *     1. EMI Penalty Accrual (overdue installments → penalty)
 *     2. Commission Clawback (30+ day defaulters → debit upline)
 *     3. Rank Auto-Promotion (evaluate all associates → promote)
 *     4. Investment Maturity (matured investments → payout)
 *     5. Agent Auto-Deactivate (90+ days inactive → deactivate)
 *     6. Milestone Bonus Auto-Credit (25/50/75/100% payment milestones)
 *     7. Follow-up Reminders / 8. EMI Auto-Payment / 9. NACH Auto-Debit
 *    10. Log Retention Purge (ab_events 90d, visitor_page_views 60d, csp_violations 30d)
 *    11. Leave Accrual (per leave-type frequency)
 *    12. Payroll Auto-Lock (2+ mo) / Auto-Close (6+ mo)
 *    13. API Token Prune (expired > 30 days - the mobile app mints 30-day
 *        tokens and api_tokens otherwise only ever grows)
 *    14. Fast-Start 30-Day Bonus Evaluation
 *    15. AI Health Check (writes ai_health.degraded so the public chatbot
 *        falls back to the offline corpus instead of erroring)
 *    16. Churn Prediction Refresh (scores up to 300 open leads into the
 *        recomputable lead_churn_predictions cache - keeps the admin
 *        Morning Brief AI Insight Panel + the lead-desk AI Council fresh)
 *    17. AI Employee Worker (Aira->Vivaan->Sahil chain, dry-run unless --live)
 *    18. PHP Error Probe (nightly php_error.log signature summary; SQL/HY093/
 *        Fatal/SMTP/View classes; writes an in-app admin notification when
 *        any SQL/fatal class is seen)
 *    19. Daily Metrics Refresh (Analytics v2 fact table - honest counts from
 *        live tables; keeps /admin/features/analytics + the forecast API fed)
 *    20. ERP Daily Digest (yesterday summary; dry-run unless --live)
 *    21-44. Formerly orphaned scripts, wired 2026-12-06 (D-047): Backup
 *        Verify + Lead Score Recalc + AI Autodialer (dry inside script) +
 *        Weight Refit run plain; scripts with a real --dry-run get it
 *        unless --live; external/money scripts without dry support are
 *        SKIPPED unless --live is passed to this runner
 *    45. SLA Breach Check (marks overdue pending crm_sla_logs breached for
 *        the runner tenant context via SLATriggerService::checkBreaches;
 *        operational tracking only - no money, no customer contact)
 *    46. Daily Search Alerts (saved-search email alerts; dry-run unless
 *        --live - script honors --dry-run: no emails, no deletes)
 *    47. Outbound Autopilot (paced outreach; runner --dry-run forces dry
 *        even if APS_ALLOW_AUTOPILOT_LIVE=1 is set in the environment)
 *    48. [RETIRED 2026-12-17] Firebase Block-C RTDB sync removed before
 *        launch (app never used RTDB; config had no databaseURL so it
 *        always self-skipped; script archived to _archive/). FCM push
 *        is unaffected — only the RTDB booking sync was retired.
 *    49. Workflow Automations (emi.due_soon / customer.birthday; script is
 *        dry-run by default, runner --live passes --live through)
 *    50. SLA Escalation Check (read-only dry-run reporter, backlog #7)
 *    51. Executive Brief (report file only, no send, backlog #18)
 *    52. Nurture Enrollment Sweep (script dry-run default; live enrolment
 *        stays the operator's explicit --execute, backlog R2-48)
 *    53. Stale Lead Reassign Check (script dry-run default; live writes
 *        stay the operator's explicit --execute)
 *    54. Nightly Code Review (report file only, backlog #17)
 *    55. AI Social Content Drafts (drafts only, approval-gated posting)
 *    56. Sentiment Alerts (3+ consecutive negative interactions per lead;
 *        in-app admin notification, one per lead per day; dry-run unless
 *        --live)
 *    57. Overdue Status Marker (pending past due_date -> overdue via
 *        EMIAutomationService::updateInstallmentStatus ONLY - no penalties,
 *        emails or auto-payments; rows with a receipt pending verification
 *        excluded inside the service)
 *    58. Stale Visit Expiry (scheduled visits >30d past visit_date ->
 *        cancelled; operational only, no money, no customer contact)
 *    59. Stale Voice Session Expiry (ai_call_sessions in_progress >7d
 *        without end -> failed; operational only)
 *    59. AI Insight Digest (churn risk + colony runway + unassigned leads;
 *        one advisory in-app admin notification per day, signal-gated;
 *        dry-run unless --live)
 *    60. Document Expiry Alerts (legal docs + insurance policies expired
 *        or due in 7 days; one advisory in-app admin notification per
 *        day, signal-gated; dry-run unless --live)
 *    61. SMS Queue Processor (dry unless --live; drains pending sms_queue
 *        via SmsService::processQueue; Twilio/MSG91/log fallback, bounded 50/run)
 *    64. Site Visit SLA Escalation (unassigned open visits waiting >30 min ->
 *        one in-app admin bell per visit per 12h + sla_escalated event;
 *        in-app only, no customer contact, no money; dry-run unless --live)
 *    65. Inquiry SLA Follow-up (open inquiries past crm_sla_response_hours ->
 *        one in-app admin bell per inquiry per 24h; no email/SMS, no money;
 *        dry-run unless --live)
 *    66. Rent Due Reminder (approved rental listings with no rent recorded
 *        this month -> one in-app bell to the listing owner per month;
 *        no email/SMS/WhatsApp, no money; dry-run unless --live)
 *
 *   MONTHLY (1st of each month):
 *     7. Royalty Pool Distribution (2% →' qualified site managers)
 *     8. Generation Bonus (gen volume →' president/site_manager)
 *     9. Infinity Override (1% →' VP+ leaders)
 *    10. Matching Bonus (match earnings 100%/50%/25% →' president+)
 *
 * Schedule (Windows Task Scheduler — see below):
 *   Daily:    php C:\xampp\htdocs\apsdreamhome\scripts\run_all_crons.php
 *   Monthly:  php C:\xampp\htdocs\apsdreamhome\scripts\run_all_crons.php --mode=monthly
 *
 * Usage:
 *   php scripts/run_all_crons.php                    # Auto-detect (daily on non-1st, monthly on 1st)
 *   php scripts/run_all_crons.php --mode=daily       # Force daily only
 *   php scripts/run_all_crons.php --mode=monthly     # Force monthly only
 *   php scripts/run_all_crons.php --mode=all         # Run both daily + monthly
 *   php scripts/run_all_crons.php --status           # Show summary without running
 *   php scripts/run_all_crons.php --dry-run          # Show what would run without executing
 *
 * WINDOWS TASK SCHEDULER SETUP:
 *   1. Open Task Scheduler (taskschd.msc)
 *   2. Create Task (not Basic Task)
 *   3. Name: "APS Dream Home - Daily Cron"
 *   4. Triggers →' New:
 *      - Daily at 1:00 AM
 *   5. Actions →' New:
 *      - Program: C:\xampp\php\php.exe
 *      - Arguments: C:\xampp\htdocs\apsdreamhome\scripts\run_all_crons.php --mode=daily
 *   6. Conditions →' Uncheck "Start only if on AC power"
 *   7. OK →' Enter admin password
 *
 *   For monthly (royalty pool etc.), create a second task:
 *   - Name: "APS Dream Home - Monthly Cron"
 *   - Trigger: Monthly on day 1 at 2:00 AM
 *   - Action: C:\xampp\php\php.exe C:\xampp\htdocs\apsdreamhome\scripts\run_all_crons.php --mode=monthly
 */

// Match app bootstrap (app/Core/Bootstrap/base.php) + Windows local time.
// php.ini defaults to Europe/Berlin, which made this runner's log
// timestamps 4.5h behind IST vs Task Scheduler / Windows clock.
date_default_timezone_set('Asia/Kolkata');

$root   = dirname(__DIR__);
$config = require $root . '/config/database.php';

// Parse arguments
$mode       = 'auto';
$statusOnly = false;
$dryRun     = false;
$specificTenantId = null;
foreach ($argv as $arg) {
    if ($arg === '--mode=daily')   $mode = 'daily';
    if ($arg === '--mode=monthly') $mode = 'monthly';
    if ($arg === '--mode=all')     $mode = 'all';
    if ($arg === '--status')       $statusOnly = true;
    if ($arg === '--dry-run')      $dryRun = true;
    if (preg_match('/^--tenant=(\d+)$/', $arg, $m)) $specificTenantId = (int)$m[1];
}

if ($mode === 'auto') {
    $mode = ((int) date('j') === 1) ? 'monthly' : 'daily';
}

$startTime = microtime(true);
$log       = [];
$errors    = [];

// Immediate master-cron logging: the end-of-run summary alone loses
// everything when the runner dies mid-run (e.g. Task Scheduler 255).
// These appends are log-only; task modes/behaviour are unchanged.
$masterCronCompleted = false;
$writeMasterCronLog = function (array $entry) use ($root, $mode): void {
    $logFile = $root . '/storage/logs/master_cron.log';
    $logDir  = dirname($logFile);
    if (!is_dir($logDir)) { @mkdir($logDir, 0775, true); }
    $entry['timestamp'] = $entry['timestamp'] ?? date('Y-m-d H:i:s');
    @file_put_contents($logFile, date('Y-m-d H:i:s') . " | " . strtoupper((string) $mode) . " | " . json_encode($entry) . PHP_EOL, FILE_APPEND | LOCK_EX);
};

echo str_repeat("=", 62) . PHP_EOL;
echo "    APS DREAM HOME - Master Cron Runner" . PHP_EOL;
echo str_repeat("-", 62) . PHP_EOL;
echo "  Mode: " . strtoupper($mode) . PHP_EOL;
echo "  Date: " . date("Y-m-d H:i:s") . PHP_EOL;
if ($dryRun) {
    echo "  -- DRY RUN (no tasks will execute)" . PHP_EOL;
}
echo str_repeat("=", 62) . PHP_EOL;

if ($statusOnly || $dryRun) {
    // Show what would run
    echo "Tasks that would execute:" . PHP_EOL;
    if (in_array($mode, ['daily', 'all'])) {
        echo "  DAILY:" . PHP_EOL;
        echo "    1. EMI Penalty Accrual" . PHP_EOL;
        echo "    2. Commission Clawback" . PHP_EOL;
        echo "    3. Rank Auto-Promotion" . PHP_EOL;
        echo "    4. Investment Maturity" . PHP_EOL;
        echo "    5. Agent Auto-Deactivate" . PHP_EOL;
        echo "    6. Milestone Bonus Auto-Credit" . PHP_EOL;
        echo "    7. Follow-up Reminders" . PHP_EOL;
        echo "    8. EMI Auto-Payment" . PHP_EOL;
        echo "    9. NACH Auto-Debit" . PHP_EOL;
        echo "   10. Log Retention Purge" . PHP_EOL;
        echo "   11. Leave Accrual" . PHP_EOL;
        echo "   12. Payroll Auto-Lock/Close" . PHP_EOL;
        echo "   13. API Token Prune (expired > 30d)" . PHP_EOL;
        echo "   14. Fast-Start 30-Day Bonus Evaluation" . PHP_EOL;
        echo "   15. AI Health Check" . PHP_EOL;
        echo "   16. Churn Prediction Refresh (up to 300 open leads)" . PHP_EOL;
        echo "   17. AI Employee Worker (dry-run unless --live)" . PHP_EOL;
        echo "   18. PHP Error Probe (nightly php_error.log signature summary)" . PHP_EOL;
        echo "   19. Daily Metrics Refresh (Analytics v2 fact table)" . PHP_EOL;
        echo "   20. ERP Daily Digest (yesterday summary; dry-run unless --live)" . PHP_EOL;
        echo "   21. Backup Verify (read-only)" . PHP_EOL;
        echo "   22. Lead Score Recalc (cache)" . PHP_EOL;
        echo "   23. Lead Scoring unscored (dry-run unless --live)" . PHP_EOL;
        echo "   24. Queue Worker email/sms drain (dry-run unless --live)" . PHP_EOL;
        echo "   25. Process Notifications Queue (live-only)" . PHP_EOL;
        echo "   26. Push Notification Queue (live-only)" . PHP_EOL;
        echo "   27. Registration Followup (live-only)" . PHP_EOL;
        echo "   28. Site Visit Drip (dry-run unless --live)" . PHP_EOL;
        echo "   29. AI Autodialer (dry-run inside script)" . PHP_EOL;
        echo "   30. Payment Reconciliation (dry-run unless --live)" . PHP_EOL;
        echo "   31. Weight Refit Report (read-only)" . PHP_EOL;
        echo "   32. EMI Dunning (dry-run unless --live)" . PHP_EOL;
        echo "   33. AMC Contracts (dry-run unless --live)" . PHP_EOL;
        echo "   34. Scheduled Reports (live-only)" . PHP_EOL;
        echo "   35. Maintenance Dues (live-only)" . PHP_EOL;
        echo "   36. Low Stock Alert (live-only)" . PHP_EOL;
        echo "   37. Overdue Demand Reminders (live-only)" . PHP_EOL;
        echo "   38. Daily Compliance holds/token (live-only)" . PHP_EOL;
        echo "   39. Chat Cleanup (live-only)" . PHP_EOL;
        echo "   40. Duplicate Lead Detect (dry-run unless --live)" . PHP_EOL;
        echo "   41. Office Autopilot (dry-run unless --live)" . PHP_EOL;
        echo "   42. Abandoned Registration Cron (live-only)" . PHP_EOL;
        echo "   43. Monitoring Cron (live-only)" . PHP_EOL;
        echo "   44. Full Backup BackupRestoreService (live-only)" . PHP_EOL;
        echo "   45. SLA Breach Check (overdue pending SLA timers -> breached)" . PHP_EOL;
        echo "   46. Daily Search Alerts (dry-run unless --live)" . PHP_EOL;
        echo "   47. Outbound Autopilot (dry-run unless --live)" . PHP_EOL;
        echo "   48. [RETIRED] Firebase Block-C RTDB Sync removed pre-launch (2026-12-17)" . PHP_EOL;
        echo "   49. Workflow Automations (emi.due_soon / customer.birthday; dry-run unless --live)" . PHP_EOL;
        echo "   50. SLA Escalation Check (read-only reporter)" . PHP_EOL;
        echo "   51. Executive Brief (report file, no send)" . PHP_EOL;
        echo "   52. Nurture Enrollment Sweep (dry-run in script)" . PHP_EOL;
        echo "   53. Stale Lead Reassign Check (dry-run in script)" . PHP_EOL;
        echo "   54. Nightly Code Review (report file only)" . PHP_EOL;
        echo "   55. AI Social Content Drafts (drafts only, approval-gated)" . PHP_EOL;
        echo "   56. Sentiment Alerts (dry-run unless --live)" . PHP_EOL;
        echo "   59. AI Insight Digest (dry-run unless --live)" . PHP_EOL;
        echo "   60. Document Expiry Alerts (dry-run unless --live)" . PHP_EOL;
        echo "   62. Account Deletion Executor (dry-run unless --live)" . PHP_EOL;
        echo "   63. Lead Auto-Assignment Sweep (dry-run unless --live)" . PHP_EOL;
        echo "   61. SMS Queue Processor (dry unless --live; drains sms_queue, bounded 50/run)" . PHP_EOL;
        echo "   64. Site Visit SLA Escalation (unassigned >30 min -> admin bell; dry-run unless --live)" . PHP_EOL;
        echo "   65. Inquiry SLA Follow-up (open inquiries past SLA -> admin bell; dry-run unless --live)" . PHP_EOL;
        echo "   66. Rent Due Reminder (approved listings with no rent this month -> owner bell; dry-run unless --live)" . PHP_EOL;
        echo "   67. Legal Pending Reminder (missing RERA/overdue deadlines/expiring docs/pending NOC -> admin bell; dry-run unless --live)" . PHP_EOL;
    }
    if (in_array($mode, ['monthly', 'all'])) {
        echo "  MONTHLY:" . PHP_EOL;
        echo "   10. Royalty Pool Distribution" . PHP_EOL;
        echo "   11. Generation Bonus" . PHP_EOL;
        echo "   12. Infinity Override" . PHP_EOL;
        echo "   13. Matching Bonus" . PHP_EOL;
        echo "   14. Salary Incentive Grants" . PHP_EOL;
        echo "   15. Leadership Salary Payouts" . PHP_EOL;
        echo "   16. Peer-Rank Mentorship Royalties" . PHP_EOL;
    }
    if ($statusOnly) {
        // Also show DB status
        try {
            $pdo = new PDO(
                "mysql:host={$config['host']};port={$config['port']};dbname={$config['database']};charset=utf8mb4",
                $config['username'], $config['password'],
                [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
            );
            echo PHP_EOL . "=== Current Status ===" . PHP_EOL;

            // Last cron run
            $logFile = $root . '/storage/logs/commission_cron.log';
            if (file_exists($logFile)) {
                $lines = file($logFile, FILE_IGNORE_NEW_LINES);
                $last  = end($lines);
                echo "Last commission cron: " . ($last ? explode(' | ', $last)[0] : 'never') . PHP_EOL;
            }

            // Pending penalties
            try {
                $r = $pdo->query("SELECT COUNT(*) FROM booking_payment_schedules WHERE status = 'overdue' AND accrued_penalty > 0")->fetchColumn();
                echo "Overdue installments with penalty: $r" . PHP_EOL;
            } catch (\Throwable $e) { error_log('run_all_crons:status' . ': ' . $e->getMessage()); }

            // Active investments nearing maturity
            try {
                $r = $pdo->query("SELECT COUNT(*) FROM investments WHERE maturity_status = 'active' AND maturity_date <= DATE_ADD(NOW(), INTERVAL 7 DAY)")->fetchColumn();
                echo "Investments maturing in 7 days: $r" . PHP_EOL;
            } catch (\Throwable $e) { error_log('run_all_crons:status' . ': ' . $e->getMessage()); }

            // Inactive agents (90+ days)
            try {
                $r = $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'agent' AND status = 'active' AND last_login_at < DATE_SUB(NOW(), INTERVAL 90 DAY)")->fetchColumn();
                echo "Agents inactive 90+ days: $r" . PHP_EOL;
            } catch (\Throwable $e) { error_log('run_all_crons:status' . ': ' . $e->getMessage()); }

            // Royalty pool
            try {
                $thisMonth = date('Y-m');
                $r = $pdo->prepare("SELECT total_pool_amount, distributed_status FROM mlm_royalty_pool WHERE month_year = ?");
                $r->execute([$thisMonth]);
                $pool = $r->fetch(PDO::FETCH_ASSOC);
                echo "This month royalty pool: ₹" . number_format($pool['total_pool_amount'] ?? 0) . " (" . ($pool['distributed_status'] ?? 'none') . ")" . PHP_EOL;
            } catch (\Throwable $e) { error_log('run_all_crons:status' . ': ' . $e->getMessage()); }
        } catch (\Throwable $e) { error_log('run_all_crons:status' . ': ' . $e->getMessage()); }
    }
    exit(0);
}

try {
    register_shutdown_function(function () use (&$masterCronCompleted, $writeMasterCronLog, $mode): void {
        if ($masterCronCompleted) { return; }
        $lastError = error_get_last();
        $writeMasterCronLog([
            'event'      => 'run_incomplete',
            'mode'       => $mode,
            'last_error' => is_array($lastError) ? [
                'type'    => (int) $lastError['type'],
                'message' => (string) $lastError['message'],
                'file'    => (string) $lastError['file'],
                'line'    => (int) $lastError['line'],
            ] : null,
        ]);
        $masterCronCompleted = true;
    });
    $writeMasterCronLog(['event' => 'run_start', 'mode' => $mode]);

    $pdo = new PDO(
        "mysql:host={$config['host']};port={$config['port']};dbname={$config['database']};charset=utf8mb4",
        $config['username'], $config['password'],
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
    );
    echo "[✓] Database connected" . PHP_EOL . PHP_EOL;

    define('APP_ROOT', $root);
    require_once $root . '/app/Core/Autoloader.php';
    $autoloader = \App\Core\Autoloader::getInstance();
    $autoloader->register();

    // Set tenant context for all tasks
    $tenantId = $specificTenantId ?? 1;
    \App\Core\Middleware\TenantContext::setById($tenantId, $pdo);
    echo "[✓] Tenant context: ID {$tenantId}" . PHP_EOL . PHP_EOL;

    // Tenant SQL helper: returns scoped WHERE clause for tenant-specific tables
    $tenantSql = $tenantId > 1 ? " AND tenant_id = " . (int)$tenantId : "";
    $tenantCol = $tenantId > 1 ? ", tenant_id" : "";
    $tenantVal = $tenantId > 1 ? ", " . (int)$tenantId : "";

    $taskNum = 0;

    // •�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�
    // DAILY TASKS
    // •�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�
    if (in_array($mode, ['daily', 'all'])) {

        // 1. EMI PENALTY ACCRUAL
        $taskNum++;
        echo "—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�" . PHP_EOL;
        echo "{$taskNum}/10  EMI Penalty Accrual" . PHP_EOL;
        echo "—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�" . PHP_EOL;
        try {
            $penaltyService = new \App\Services\Accounting\MoneyWorkflowService();
            $penaltyResult  = $penaltyService->applyDailyPenalties();
            if ($penaltyResult['success']) {
                echo "  âœ… " . (int)($penaltyResult['processed'] ?? 0) . " installments, ₹" . number_format((float)($penaltyResult['total_penalty'] ?? 0), 2) . PHP_EOL;
                $log['penalties'] = $penaltyResult;
            } else {
                echo "  ⚖ï¸�  " . ($penaltyResult['error'] ?? 'no overdue installments') . PHP_EOL;
            }
        } catch (\Throwable $e) {
            echo "  â�Œ " . $e->getMessage() . PHP_EOL;
            $errors[] = 'penalties: ' . $e->getMessage();
        }
        echo PHP_EOL;

        // 2. COMMISSION CLAWBACK
        $taskNum++;
        echo "—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�" . PHP_EOL;
        echo "{$taskNum}/10  Commission Clawback" . PHP_EOL;
        echo "—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�" . PHP_EOL;
        try {
            $clawbackEngine = new \App\Services\MLM\MLMCommissionEngine($pdo);
            $clawbackResult = $clawbackEngine->processClawbacks();
            echo "  âœ… {$clawbackResult['processed']} entries, ₹" . number_format($clawbackResult['amount'], 2) . PHP_EOL;
            $log['clawback'] = $clawbackResult;
        } catch (\Throwable $e) {
            echo "  â�Œ " . $e->getMessage() . PHP_EOL;
            $errors[] = 'clawback: ' . $e->getMessage();
        }
        echo PHP_EOL;

        // 3. RANK AUTO-PROMOTION
        $taskNum++;
        echo "—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�" . PHP_EOL;
        echo "{$taskNum}/10  Rank Auto-Promotion" . PHP_EOL;
        echo "—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�" . PHP_EOL;
        try {
            $rankEngine = new \App\Services\MLM\MLMCommissionEngine($pdo);
            $rankResult = $rankEngine->runRankPromotions();
            echo "  âœ… {$rankResult['promoted']} promoted, {$rankResult['unchanged']} unchanged" . PHP_EOL;
            $log['rank_promotions'] = $rankResult;
        } catch (\Throwable $e) {
            echo "  â�Œ " . $e->getMessage() . PHP_EOL;
            $errors[] = 'rank_promotion: ' . $e->getMessage();
        }
        echo PHP_EOL;

        // 4. INVESTMENT MATURITY
        $taskNum++;
        echo "—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�" . PHP_EOL;
        echo "{$taskNum}/10  Investment Maturity" . PHP_EOL;
        echo "—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�" . PHP_EOL;
        try {
            $stmt = $pdo->prepare("
                SELECT i.*, u.name as investor_name
                FROM investments i
                JOIN users u ON i.user_id = u.id
                WHERE i.maturity_status = 'active'
                  AND i.maturity_date <= NOW()
                  {$tenantSql}
                ORDER BY i.maturity_date ASC
                LIMIT 50
            ");
            $stmt->execute();
            $matured = $stmt->fetchAll(PDO::FETCH_ASSOC);

            if (!empty($matured)) {
                $count = 0;
                foreach ($matured as $inv) {
                    $pdo->prepare("UPDATE investments SET maturity_status = 'matured', updated_at = NOW() WHERE id = ?{$tenantSql}")->execute([$inv['id']]);
                    $count++;
                }
                echo "  âœ… {$count} investments marked as matured" . PHP_EOL;
                $log['investment_maturity'] = ['matured' => $count];
            } else {
                echo "  ⚖ï¸�  No investments reaching maturity today" . PHP_EOL;
            }
        } catch (\Throwable $e) {
            echo "  â�Œ " . $e->getMessage() . PHP_EOL;
            $errors[] = 'investment_maturity: ' . $e->getMessage();
        }
        echo PHP_EOL;

        // 5. AGENT AUTO-DEACTIVATE
        $taskNum++;
        echo "—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�" . PHP_EOL;
        echo "{$taskNum}/10  Agent Auto-Deactivate (90+ days)" . PHP_EOL;
        echo "—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�" . PHP_EOL;
        try {
            $stmt = $pdo->prepare("
                SELECT id, name, email, last_login_at
                FROM users
                WHERE role = 'agent'
                  AND status = 'active'
                  AND last_login_at < DATE_SUB(NOW(), INTERVAL 90 DAY)
            ");
            $stmt->execute();
            $inactive = $stmt->fetchAll(PDO::FETCH_ASSOC);

            if (!empty($inactive)) {
                $count = 0;
                foreach ($inactive as $agent) {
                    $pdo->prepare("UPDATE users SET status = 'inactive', updated_at = NOW() WHERE id = ?")->execute([$agent['id']]);
                    $count++;
                }
                echo "  âœ… {$count} agents deactivated" . PHP_EOL;
                $log['agent_deactivate'] = ['deactivated' => $count];
            } else {
                echo "  ⚖ï¸�  No agents inactive for 90+ days" . PHP_EOL;
            }
        } catch (\Throwable $e) {
            echo "  â�Œ " . $e->getMessage() . PHP_EOL;
            $errors[] = 'agent_deactivate: ' . $e->getMessage();
        }
        echo PHP_EOL;

        // 6. MILESTONE BONUS
        $taskNum++;
        echo "—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�" . PHP_EOL;
        echo "{$taskNum}/11  Milestone Bonus Auto-Credit" . PHP_EOL;
        echo "—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�" . PHP_EOL;
        try {
            $milestones = [
                25 => 1000,
                50 => 2500,
                75 => 5000,
                100 => 10000,
            ];

            // Real schema (checked 2026-12-08): booking_payments has no
            // `amount`/`status` columns — payments live in `payment_amount`
            // and every row is a recorded payment. mlm_commission_ledger
            // has no `user_id`/`description`/`metadata` — beneficiary and
            // source are separate NOT NULL columns, text goes in `notes`,
            // and the milestone payload rides in `plan_snapshot`.
            $stmt = $pdo->prepare("
                SELECT pb.id, pb.customer_id, pb.associate_id, pb.total_plot_value,
                       COALESCE(SUM(bp.payment_amount), 0) AS total_paid
                FROM plot_bookings pb
                LEFT JOIN booking_payments bp ON bp.booking_id = pb.id
                WHERE pb.status NOT IN ('cancelled')
                GROUP BY pb.id
                HAVING total_paid > 0
            ");
            $stmt->execute();
            $bookings = $stmt->fetchAll(PDO::FETCH_ASSOC);

            $credited = 0;
            foreach ($bookings as $booking) {
                $pctPaid = ($booking['total_plot_value'] > 0)
                    ? ($booking['total_paid'] / $booking['total_plot_value']) * 100
                    : 0;

                foreach ($milestones as $threshold => $bonusAmount) {
                    if ($pctPaid >= $threshold) {
                        $noteText = "Milestone bonus: {$threshold}% payment reached";
                        $existing = $pdo->prepare("SELECT id FROM mlm_commission_ledger WHERE booking_id = ? AND commission_type = 'milestone_bonus' AND notes = ?{$tenantSql}");
                        $existing->execute([$booking['id'], $noteText]);
                        if (!$existing->fetch()) {
                            $beneficiary = (int)($booking['associate_id'] ?? $booking['customer_id'] ?? 0);
                            if ($beneficiary <= 0) {
                                continue;
                            }
                            $pdo->prepare("
                                INSERT INTO mlm_commission_ledger
                                (beneficiary_user_id, source_user_id, booking_id, commission_type, amount, status, notes, plan_snapshot{$tenantCol}, created_at)
                                VALUES (?, ?, ?, 'milestone_bonus', ?, 'pending', ?, ?{$tenantVal}, NOW())
                            ")->execute([
                                $beneficiary,
                                $beneficiary,
                                $booking['id'],
                                $bonusAmount,
                                $noteText,
                                json_encode(['milestone_pct' => $threshold, 'bonus_amount' => $bonusAmount])
                            ]);
                            $credited++;
                        }
                    }
                }
            }
            echo "  âœ… {$credited} milestone bonuses credited" . PHP_EOL;
            $log['milestone_bonus'] = ['credited' => $credited];
        } catch (\Throwable $e) {
            echo "  â�Œ " . $e->getMessage() . PHP_EOL;
            $errors[] = 'milestone_bonus: ' . $e->getMessage();
        }
        echo PHP_EOL;

        // 7. FOLLOW-UP REMINDERS
        $taskNum++;
        echo "—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�" . PHP_EOL;
        echo "{$taskNum}/11  Follow-up Reminders" . PHP_EOL;
        echo "—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�" . PHP_EOL;
        try {
            $reminderStmt = $pdo->prepare("
                SELECT COUNT(*) FROM crm_tasks 
                WHERE status = 'pending' AND reminder_at IS NOT NULL AND reminder_at <= NOW() AND reminder_sent = 0{$tenantSql}
            ");
            $reminderStmt->execute();
            $pendingReminders = (int)$reminderStmt->fetchColumn();

            if ($pendingReminders > 0) {
                // Process reminders inline
                $tasks = $pdo->prepare("
                    SELECT t.id, t.lead_id, t.title, t.due_date, t.assigned_to, t.created_by
                    FROM crm_tasks t
                    WHERE t.status = 'pending' AND t.reminder_at IS NOT NULL AND t.reminder_at <= NOW() AND t.reminder_sent = 0{$tenantSql}
                    LIMIT 50
                ");
                $tasks->execute();
                $taskRows = $tasks->fetchAll(PDO::FETCH_ASSOC);
                $sent = 0;
                foreach ($taskRows as $task) {
                    $pdo->prepare("INSERT INTO lead_activities (lead_id, activity_type, description, created_by{$tenantCol}, created_at) VALUES (?, 'reminder', ?, ?{$tenantVal}, NOW())")
                        ->execute([$task['lead_id'], "Follow-up reminder: {$task['title']} (due: {$task['due_date']})", $task['assigned_to'] ?: $task['created_by']]);
                    $pdo->prepare("UPDATE crm_tasks SET reminder_sent = 1, updated_at = NOW() WHERE id = ?{$tenantSql}")->execute([$task['id']]);
                    $sent++;
                }
                echo "  âœ… {$sent} reminders processed" . PHP_EOL;
                $log['followup_reminders'] = ['sent' => $sent];
            } else {
                echo "  ⚖ï¸�  No pending reminders" . PHP_EOL;
            }
        } catch (\Throwable $e) {
            echo "  â�Œ " . $e->getMessage() . PHP_EOL;
            $errors[] = 'followup_reminders: ' . $e->getMessage();
        }
        echo PHP_EOL;

        // 8. EMI AUTO-PAYMENT
        $taskNum++;
        echo "===============================================================" . PHP_EOL;
        echo "{$taskNum}/15  EMI Auto-Payment" . PHP_EOL;
        echo "===============================================================" . PHP_EOL;
        try {
            $emiService = new \App\Services\Payment\EMIAutoPaymentService($pdo);
            $emiResult = $emiService->processDueEmiPayments();
            if ($emiResult['success']) {
                echo "  [OK] {$emiResult['processed']} paid, {$emiResult['failed']} failed, {$emiResult['skipped']} skipped" . PHP_EOL;
                $log['emi_auto_payment'] = $emiResult;
            } else {
                echo "  [FAIL] " . ($emiResult['error'] ?? 'unknown') . PHP_EOL;
            }
        } catch (\Throwable $e) {
            echo "  [FAIL] " . $e->getMessage() . PHP_EOL;
            $errors[] = 'emi_auto_payment: ' . $e->getMessage();
        }
        echo PHP_EOL;

        // 9. NACH AUTO-DEBIT
        $taskNum++;
        echo "===============================================================" . PHP_EOL;
        echo "{$taskNum}/15  NACH Auto-Debit" . PHP_EOL;
        echo "===============================================================" . PHP_EOL;
        try {
            $bhService = new \App\Services\Sales\BookingLifecycleService($pdo);
            $nachResult = $bhService->processNachAutoDebits();
            echo "  [OK] {$nachResult['processed']} debits, {$nachResult['failed']} failed" . PHP_EOL;
            $log['nach_auto_debit'] = $nachResult;
        } catch (\Throwable $e) {
            echo "  [FAIL] " . $e->getMessage() . PHP_EOL;
            $errors[] = 'nach_auto_debit: ' . $e->getMessage();
        }
        echo PHP_EOL;

        // 10. LOG RETENTION PURGE (ab_events 90d, visitor_page_views 60d, csp_violations 30d)
        $taskNum++;
        echo "===============================================================" . PHP_EOL;
        echo "{$taskNum}/15  Log Retention Purge" . PHP_EOL;
        echo "===============================================================" . PHP_EOL;
        try {
            require_once $root . '/scripts/cron_cleanup_logs.php';
            $purgeResult = cron_cleanup_logs($pdo);
            $totalPurged = array_sum(array_map(fn($n) => max(0, (int)$n), $purgeResult['deleted']));
            echo "  [OK] {$totalPurged} rows purged (" . json_encode($purgeResult['deleted']) . ")" . PHP_EOL;
            $log['log_retention'] = $purgeResult;
        } catch (\Throwable $e) {
            echo "  [FAIL] " . $e->getMessage() . PHP_EOL;
            $errors[] = 'log_retention: ' . $e->getMessage();
        }
        echo PHP_EOL;

        // 11. LEAVE ACCRUAL (monthly/quarterly/half-yearly/yearly per leave type)
        $taskNum++;
        echo "===============================================================" . PHP_EOL;
        echo "{$taskNum}/15  Leave Accrual" . PHP_EOL;
        echo "===============================================================" . PHP_EOL;
        try {
            require_once $root . '/scripts/cron_leave_accrual.php';
            $leaveResult = cron_leave_accrual($pdo, $tenantId);
            echo "  [OK] {$leaveResult['accrued']} balances updated, {$leaveResult['errors']} errors" . PHP_EOL;
            $log['leave_accrual'] = $leaveResult;
        } catch (\Throwable $e) {
            echo "  [FAIL] " . $e->getMessage() . PHP_EOL;
            $errors[] = 'leave_accrual: ' . $e->getMessage();
        }
        echo PHP_EOL;

        // 12. PAYROLL AUTO-LOCK/CLOSE (lock 2+ month old open periods, close 6+ month old locked)
        $taskNum++;
        echo "===============================================================" . PHP_EOL;
        echo "{$taskNum}/15  Payroll Auto-Lock/Close" . PHP_EOL;
        echo "===============================================================" . PHP_EOL;
        try {
            $periodService = new \App\Services\PayrollPeriodService($pdo);
            $locked = $periodService->autoLockOldPeriods(2);
            $closed = $periodService->autoCloseOldPeriods(6);
            echo "  [OK] {$locked} period(s) locked, {$closed} closed" . PHP_EOL;
            $log['payroll_periods'] = ['locked' => $locked, 'closed' => $closed];
        } catch (\Throwable $e) {
            echo "  [FAIL] " . $e->getMessage() . PHP_EOL;
            $errors[] = 'payroll_periods: ' . $e->getMessage();
        }
        echo PHP_EOL;

        // 13. API TOKEN PRUNE (expired mobile/api tokens older than 30 days)
        $taskNum++;
        echo "===============================================================" . PHP_EOL;
        echo "{$taskNum}/13  API Token Prune (expired > 30d)" . PHP_EOL;
        echo "===============================================================" . PHP_EOL;
        try {
            // The mobile app mints 30-day tokens, so every login - and every
            // test sweep - leaves a dead token behind and api_tokens only
            // ever grows.  A 30-day grace window keeps a recently expired
            // token around for audit; anything older is dead weight.
            // (scripts/prune_expired_tokens.php does the same thing on demand
            // with --dry-run.)
            $cutoff = date('Y-m-d H:i:s', time() - (30 * 86400));
            $cntStmt = $pdo->prepare(
                'SELECT COUNT(*) FROM api_tokens WHERE expires_at IS NOT NULL AND expires_at < ?'
            );
            $cntStmt->execute([$cutoff]);
            $expired = (int) $cntStmt->fetchColumn();

            if ($expired > 0) {
                $delStmt = $pdo->prepare(
                    'DELETE FROM api_tokens WHERE expires_at IS NOT NULL AND expires_at < ?'
                );
                $delStmt->execute([$cutoff]);
                $deleted = $delStmt->rowCount();
                $remaining = (int) $pdo->query('SELECT COUNT(*) FROM api_tokens')->fetchColumn();
                echo "  [OK] {$deleted} expired API token(s) deleted, {$remaining} left" . PHP_EOL;
                $log['api_token_prune'] = ['deleted' => $deleted, 'remaining' => $remaining];
            } else {
                $remaining = (int) $pdo->query('SELECT COUNT(*) FROM api_tokens')->fetchColumn();
                echo "  [OK] no expired API tokens (table holds {$remaining})" . PHP_EOL;
                $log['api_token_prune'] = ['deleted' => 0, 'remaining' => $remaining];
            }
        } catch (\Throwable $e) {
            echo "  [FAIL] " . $e->getMessage() . PHP_EOL;
            $errors[] = 'api_token_prune: ' . $e->getMessage();
        }
        echo PHP_EOL;

        // 14. FAST-START 30-DAY KICKSTART BONUS EVALUATION
        $taskNum++;
        echo "===============================================================" . PHP_EOL;
        echo "{$taskNum}  Fast-Start 30-Day Kickstart Bonus Evaluation" . PHP_EOL;
        echo "===============================================================" . PHP_EOL;
        try {
            $mlmEngine = new \App\Services\MLM\MLMCommissionEngine();
            $fastResult = $mlmEngine->processAllFastStartBonuses();
            if ($fastResult['success']) {
                echo "  [OK] {$fastResult['total_evaluated']} evaluated, {$fastResult['awarded']} awarded (Rs" . number_format($fastResult['total_amount'], 2) . "), {$fastResult['expired']} expired" . PHP_EOL;
                $log['fast_start_bonuses'] = $fastResult;
            } else {
                echo "  [FAIL] " . json_encode($fastResult['errors'] ?? []) . PHP_EOL;
            }
        } catch (\Throwable $e) {
            echo "  [FAIL] " . $e->getMessage() . PHP_EOL;
            $errors[] = 'fast_start_bonuses: ' . $e->getMessage();
        }
        echo PHP_EOL;

        // 15. AI HEALTH CHECK (writes service_configs.ai_health.degraded so the
        //     public buyer chatbot knows when to skip LLMs and answer from the
        //     offline corpus instead of erroring. Read-only probes.)
        $taskNum++;
        echo "===============================================================" . PHP_EOL;
        echo "{$taskNum}  AI Health Check" . PHP_EOL;
        echo "===============================================================" . PHP_EOL;
        try {
            require_once $root . '/scripts/cron_ai_health.php';
            $log['ai_health'] = ['status' => 'completed'];
            echo "  [OK] AI health flag refreshed" . PHP_EOL;
        } catch (\Throwable $e) {
            echo "  [FAIL] " . $e->getMessage() . PHP_EOL;
            $errors[] = 'ai_health: ' . $e->getMessage();
        }
        echo PHP_EOL;

        // 16. CHURN PREDICTION REFRESH (scores up to 300 open leads into the
        //     recomputable lead_churn_predictions cache - keeps the admin
        //     Morning Brief AI Insight Panel + the lead-desk AI Council
        //     panels fresh daily. Bounded upserts, no business events.)
        $taskNum++;
        echo "===============================================================" . PHP_EOL;
        echo "{$taskNum}  Churn Prediction Refresh" . PHP_EOL;
        echo "===============================================================" . PHP_EOL;
        try {
            $churnSvc = new \App\Services\AI\LeadChurnPredictionService();
            $churnResult = $churnSvc->predictAll(300);
            $log['churn_refresh'] = ['status' => 'completed', 'predicted' => (int)($churnResult['predicted'] ?? 0), 'skipped' => (int)($churnResult['skipped'] ?? 0)];
            echo "  [OK] churn refreshed: {$churnResult['predicted']} predicted, {$churnResult['skipped']} skipped" . PHP_EOL;
        } catch (\Throwable $e) {
            echo "  [FAIL] " . $e->getMessage() . PHP_EOL;
            $errors[] = 'churn_refresh: ' . $e->getMessage();
        }
        echo PHP_EOL;

        // 17. AI EMPLOYEE WORKER (names AI staff: Aira->Vivaan->Sahil chain).
        //     Drains pending tasks in bounded batches (3/employee, max 3
        //     employees). Tasks write notes/drafts/notifications only - no
        //     money, no assignments, no customer contact outside the CRM.
        //     Dry-run by default in DEVELOPMENT; set --live to execute.
        $taskNum++;
        echo "===============================================================" . PHP_EOL;
        echo "{$taskNum}  AI Employee Worker (dry-run unless --live)" . PHP_EOL;
        echo "===============================================================" . PHP_EOL;
        try {
            $live = in_array('--live', $argv, true);
            $empCmd = 'php ' . escapeshellarg($root . '/scripts/cron_ai_employee.php') . ' --tasks=3'
                      . ($live ? '' : ' --dry-run')
                      . ' 2>&1';
            $empOut = [];
            $empRc = 0;
            exec($empCmd, $empOut, $empRc);
            $log['ai_employee'] = ['status' => $live ? 'live' : 'dry-run', 'return_code' => $empRc];
            echo ($live ? "  [OK] AI employee worker executed (live)" : "  [INFO] AI employee worker ran as dry-run (pass --live to enable)") . PHP_EOL;
            foreach (array_slice($empOut, 0, 12) as $line) {
                echo '  | ' . $line . PHP_EOL;
            }
        } catch (\Throwable $e) {
            echo "  [FAIL] " . $e->getMessage() . PHP_EOL;
            $errors[] = 'ai_employee: ' . $e->getMessage();
        }
        echo PHP_EOL;

        // 18. PHP ERROR PROBE (nightly php_error.log signature summary;
        //     scans last 24h, buckets SQL/HY093/Fatal/SMTP/View classes,
        //     writes admin notification (user_id=1) when any SQL/fatal
        //     class is seen. Read-only otherwise.)
        $taskNum++;
        echo "===============================================================" . PHP_EOL;
        echo "{$taskNum}  PHP Error Probe (24h signature summary)" . PHP_EOL;
        echo "===============================================================" . PHP_EOL;
        try {
            $probeCmd = 'php ' . escapeshellarg($root . '/scripts/php_error_probe.php') . ' --notify 2>&1';
            $probeOut = [];
            $probeRc = 0;
            exec($probeCmd, $probeOut, $probeRc);
            $log['php_error_probe'] = ['status' => 'completed', 'return_code' => $probeRc, 'output_tail' => implode("\n", array_slice($probeOut, -4))];
            echo "  [OK] php_error_probe done (rc={$probeRc})" . PHP_EOL;
            foreach (array_slice($probeOut, -6) as $line) {
                echo '  | ' . $line . PHP_EOL;
            }
        } catch (\Throwable $e) {
            echo '  [FAIL] ' . $e->getMessage() . PHP_EOL;
            $errors[] = 'php_error_probe: ' . $e->getMessage();
        }
        echo PHP_EOL;

        // 19. DAILY METRICS REFRESH (Analytics v2 fact table - honest counts
        //     from live tables; keeps /admin/features/analytics + the
        //     /api/v2/analytics/forecast path supplied with history instead of
        //     empty charts. Idempotent: re-run rewrites the same day in place.)
        $taskNum++;
        echo "===============================================================" . PHP_EOL;
        echo "{$taskNum}  Daily Metrics Refresh" . PHP_EOL;
        echo "===============================================================" . PHP_EOL;
        try {
            $metricsCmd = 'php ' . escapeshellarg($root . '/scripts/daily_metrics_refresh.php') . ' 2>&1';
            $metricsOut = [];
            $metricsRc = 0;
            exec($metricsCmd, $metricsOut, $metricsRc);
            $log['daily_metrics'] = ['status' => 'completed', 'return_code' => $metricsRc];
            echo ($metricsRc === 0 ? '  [OK] daily metrics refresh done' : '  [WARN] daily metrics refresh finished with errors') . " (rc={$metricsRc})" . PHP_EOL;
            foreach (array_slice($metricsOut, -8) as $line) {
                echo '  | ' . $line . PHP_EOL;
            }
        } catch (\Throwable $e) {
            echo '  [FAIL] ' . $e->getMessage() . PHP_EOL;
            $errors[] = 'daily_metrics: ' . $e->getMessage();
        }
        echo PHP_EOL;

        // ERP DAILY DIGEST (yesterday summary per tenant; dry-run unless
        // --live, and even --live is a no-op until erp.digest_email is set).
        $taskNum++;
        echo "===============================================================" . PHP_EOL;
        echo "{$taskNum}  ERP Daily Digest (dry-run unless --live)" . PHP_EOL;
        echo "===============================================================" . PHP_EOL;
        try {
            $digestLive = in_array('--live', $argv, true);
            $digestCmd = 'php ' . escapeshellarg($root . '/scripts/cron_erp_digest.php')
                       . ($digestLive ? '' : ' --dry-run')
                       . ' 2>&1';
            $digestOut = [];
            $digestRc = 0;
            exec($digestCmd, $digestOut, $digestRc);
            $log['erp_digest'] = ['status' => $digestLive ? 'live' : 'dry-run', 'return_code' => $digestRc];
            echo ($digestLive ? "  [OK] ERP digest executed (live)" : "  [INFO] ERP digest ran as dry-run (pass --live to enable)") . PHP_EOL;
            foreach (array_slice($digestOut, 0, 14) as $line) {
                echo '  | ' . $line . PHP_EOL;
            }
        } catch (\Throwable $e) {
            echo '  [FAIL] ' . $e->getMessage() . PHP_EOL;
            $errors[] = 'erp_digest: ' . $e->getMessage();
        }
        echo PHP_EOL;

        // WIRED ORPHAN SCRIPTS (D-047, tasks 21+): scripts that existed but
        // were never invoked by this runner. Modes: 'always' = exec plain
        // (read-only / recomputable cache / dry-by-default in script);
        // 'dry-unless-live' = pass the script's own --dry-run unless the
        // runner received --live; 'live-only' = do not exec at all without
        // --live (external sends / money / destructive scripts).
        $runScriptTask = function (string $title, string $file, string $mode) use ($root, $argv, &$log, &$errors, &$taskNum, $writeMasterCronLog) {
            $taskNum++;
            echo "===============================================================" . PHP_EOL;
            echo "{$taskNum}  {$title}" . PHP_EOL;
            echo "===============================================================" . PHP_EOL;
            $key = pathinfo($file, PATHINFO_FILENAME);
            try {
                $live = in_array('--live', $argv, true);
                if ($mode === 'live-only' && !$live) {
                    $log[$key] = ['status' => 'skipped-live-required'];
                    $writeMasterCronLog(['event' => 'task_skipped_live', 'task' => $title, 'file' => $file, 'return_code' => null]);
                    echo "  [INFO] {$title} skipped (pass --live to enable)" . PHP_EOL . PHP_EOL;
                    return;
                }
                $cmd = 'php ' . escapeshellarg($root . '/scripts/' . $file);
                if ($mode === 'dry-unless-live' && !$live) {
                    $cmd .= ' --dry-run';
                } elseif ($mode === 'dry-unless-live' && $live) {
                    // Scripts that gate on an explicit --live flag (not merely
                    // the absence of --dry-run) need it forwarded, otherwise
                    // runner --live silently stays dry. Scripts keying off
                    // --dry-run ignore the extra flag.
                    $cmd .= ' --live';
                }
                $cmd .= ' 2>&1';
                $scriptOut = [];
                $scriptRc = 0;
                exec($cmd, $scriptOut, $scriptRc);
                $effective = $mode === 'always' ? 'run' : ($live ? 'live' : 'dry-run');
                $log[$key] = ['status' => $effective, 'return_code' => $scriptRc];
                $writeMasterCronLog(['event' => 'task_executed', 'task' => $title, 'file' => $file, 'status' => $effective, 'return_code' => $scriptRc, 'output_tail' => array_slice($scriptOut, -3)]);
                echo "  [OK] {$title} executed ({$effective}, rc={$scriptRc})" . PHP_EOL;
                foreach (array_slice($scriptOut, 0, 14) as $line) {
                    echo '  | ' . $line . PHP_EOL;
                }
            } catch (\Throwable $e) {
                echo '  [FAIL] ' . $e->getMessage() . PHP_EOL;
                $errors[] = $key . ': ' . $e->getMessage();
            }
            echo PHP_EOL;
        };

        $runScriptTask('Backup Verify (read-only)', 'cron_backup_verify.php', 'always');
        $runScriptTask('Lead Score Recalc (cache, top 200)', 'cron_lead_score_recalc.php', 'always');
        $runScriptTask('Lead Scoring (unscored leads)', 'cron_lead_scoring.php', 'dry-unless-live');
        $runScriptTask('Queue Worker (email/sms drain)', 'cron_queue_worker.php', 'dry-unless-live');
        $runScriptTask('Process Notifications Queue', 'cron_process_notifications.php', 'live-only');
        $runScriptTask('Push Notification Queue', 'cron_push_notification_queue.php', 'live-only');
        $runScriptTask('Registration Followup Reminders', 'cron_smart_registration_followup.php', 'live-only');
        $runScriptTask('Site Visit Drip (WhatsApp)', 'cron_site_visit_drip.php', 'dry-unless-live');
        $runScriptTask('AI Autodialer (dry-run in script)', 'cron_ai_autodialer.php', 'always');
        $runScriptTask('Payment Reconciliation', 'payment_reconciliation_cron.php', 'dry-unless-live');
        $runScriptTask('Weight Refit Report (read-only)', 'cron_weight_refit.php', 'always');
        $runScriptTask('EMI Dunning (penalties + reminders)', 'cron_emi_dunning.php', 'dry-unless-live');
$runScriptTask('EMI Offer Revocation (dry-run unless --live)', 'cron_emi_offer_revocation.php', 'dry-unless-live');
        $runScriptTask('AMC Contracts', 'cron_contracts_amc.php', 'dry-unless-live');
        $runScriptTask('Scheduled Reports (email)', 'cron_scheduled_reports.php', 'live-only');
        $runScriptTask('Maintenance Dues Generation', 'cron_maintenance_dues.php', 'live-only');
        $runScriptTask('Low Stock Alert', 'cron_low_stock_alert.php', 'live-only');
        $runScriptTask('Overdue Demand Reminders', 'cron_overdue_demand_reminders.php', 'live-only');
        $runScriptTask('Daily Compliance (holds/token rule)', 'cron_daily_compliance.php', 'live-only');
        $runScriptTask('Chat Cleanup', 'cron_chat_cleanup.php', 'live-only');
        $runScriptTask('Duplicate Lead Detect', 'cron_dup_lead_detect.php', 'dry-unless-live');
        $runScriptTask('Office Autopilot', 'cron_office_autopilot.php', 'dry-unless-live');
        $runScriptTask('Abandoned Registration Cron', 'abandoned_registration_cron.php', 'live-only');
        $runScriptTask('Monitoring Cron (health alerts)', 'monitoring_cron.php', 'live-only');
        $runScriptTask('Full Backup (BackupRestoreService)', 'backup_cron.php', 'live-only');

        // 45. SLA BREACH CHECK (marks overdue pending SLA timers breached in
        //     crm_sla_logs for the runner tenant context - the SLA dashboard
        //     only stays honest if something runs this daily; service was
        //     built but had zero callers. Operational tracking only: no
        //     money, no assignments, no customer contact.)
        $taskNum++;
        echo "===============================================================" . PHP_EOL;
        echo "{$taskNum}  SLA Breach Check" . PHP_EOL;
        echo "===============================================================" . PHP_EOL;
        try {
            $slaTrigger = new \App\Services\SLATriggerService();
            $breached = $slaTrigger->checkBreaches();
            $log['sla_breach_check'] = ['status' => 'completed', 'breached' => $breached];
            echo "  [OK] SLA breach check done: {$breached} newly breached" . PHP_EOL;
        } catch (\Throwable $e) {
            echo "  [FAIL] " . $e->getMessage() . PHP_EOL;
            $errors[] = 'sla_breach_check: ' . $e->getMessage();
        }
        echo PHP_EOL;

        $runScriptTask('Daily Search Alerts (dry-run unless --live)', 'daily_alerts_cron.php', 'dry-unless-live');
        $runScriptTask('Outbound Autopilot (dry-run unless --live)', 'cron_autopilot.php', 'dry-unless-live');
        // Firebase Block-C RTDB sync retired 2026-12-17 (script archived
        // to _archive/legacy_scripts/; app uses zero RTDB, FCM untouched).
        $runScriptTask('Workflow Automations (dry-run unless --live)', 'cron_workflow_automations.php', 'dry-unless-live');
        // Tasks 50-54: previously orphaned report/dry-run scripts wired so
        // their nightly signal lands in master_cron.log. 52/53 keep their
        // own --execute gate: the runner never passes it, so they report
        // only; live enrolment/reassignment remains an operator command.
        $runScriptTask('SLA Escalation Check (read-only)', 'check_sla_escalations.php', 'always');
        $runScriptTask('Executive Brief (report file, no send)', 'generate_executive_brief.php', 'always');
        $runScriptTask('Nurture Enrollment Sweep (dry-run in script)', 'enroll_nurture_leads.php', 'always');
        $runScriptTask('Stale Lead Reassign Check (dry-run in script)', 'reassign_stale_leads.php', 'always');
        $runScriptTask('Nightly Code Review (report file only)', 'nightly_code_review.php', 'always');
        $runScriptTask('AI Social Content Drafts (dry-run unless --live)', 'cron_social_content.php', 'dry-unless-live');
        $runScriptTask('Sentiment Alerts (dry-run unless --live)', 'cron_sentiment_alerts.php', 'dry-unless-live');
        $runScriptTask('AI Insight Digest (dry-run unless --live)', 
'cron_ai_insight_digest.php', 'dry-unless-live');
        $runScriptTask('Document Expiry Alerts (dry-run unless --live)', 
'cron_document_expiry_alerts.php', 'dry-unless-live');
        $runScriptTask('Account Deletion Executor (dry-run unless --live)', 'cron_account_deletion.php', 'dry-unless-live');
        $runScriptTask('Lead Auto-Assignment Sweep (dry-run unless --live)', 'cron_lead_assignment.php', 'dry-unless-live');

        // OVERDUE STATUS MARKER (status flip only). Root gap found
        // 2026-12-13: PenaltyService (task 1) accrues penalties after the
        // 90-day deed grace but never sets status='overdue', and
        // EMIAutomationService::updateInstallmentStatus() was only
        // reachable via cron_emi_dunning's live runAll(), which this
        // runner wires dry-unless-live — so pending rows past their due
        // date stayed 'pending' forever (live: 22 rows / Rs35.3L).
        // This task calls ONLY the status-flip method: no penalties, no
        // reminder/dunning emails, no auto-payments. Rows with a receipt
        // still pending verification are excluded inside the service
        // (customer already paid; accounts has not cleared it yet).
        // Owner-approved 2026-12-13 ("do next all").
        $taskNum++;
        echo "===============================================================" . PHP_EOL;
        echo "{$taskNum}  Overdue Status Marker (status flip only)" . PHP_EOL;
        echo "===============================================================" . PHP_EOL;
        try {
            $markerPdo = \App\Core\Database\Database::getInstance()->getConnection();
            $candidates = (int) $markerPdo->query(
                "SELECT COUNT(*) FROM booking_payment_schedules
                  WHERE status = 'pending' AND due_date < CURDATE()
                    AND NOT EXISTS (
                        SELECT 1 FROM booking_payment_receipts r
                         WHERE r.installment_id = booking_payment_schedules.id
                           AND r.status = 'pending'
                    )"
            )->fetchColumn();
            $emiSvc = new \App\Services\EMIAutomationService();
            $ok = $emiSvc->updateInstallmentStatus();
            $log['overdue_status_marker'] = ['status' => $ok ? 'completed' : 'failed', 'candidates_before' => $candidates];
            echo ($ok ? "  [OK] overdue status marker done: {$candidates} candidate(s) before flip" : "  [FAIL] overdue status flip failed (see php_error.log)") . PHP_EOL;
            if (!$ok) {
                $errors[] = 'overdue_status_marker: updateInstallmentStatus returned false';
            }
        } catch (\Throwable $e) {
            echo "  [FAIL] " . $e->getMessage() . PHP_EOL;
            $errors[] = 'overdue_status_marker: ' . $e->getMessage();
        }
        echo PHP_EOL;

        // 58. STALE VISIT EXPIRY (operational only). Scheduled visits
        //     never auto-expired: 31 rows sat 'scheduled' with visit_date
        //     2026-01-11..2026-10-16 (audit 2026-12-13), inflating the
        //     Morning Brief past-date card forever and letting reminder
        //     jobs chase months-dead visits. Rule mirrors the one-off
        //     cleanup migration: still 'scheduled' 30+ days past its
        //     visit_date -> 'cancelled'. No money, no customer contact.
        $taskNum++;
        echo "===============================================================" . PHP_EOL;
        echo "{$taskNum}  Stale Visit Expiry (>30d past scheduled date)" . PHP_EOL;
        echo "===============================================================" . PHP_EOL;
        try {
            $stmt = $pdo->prepare(
                "UPDATE site_visits SET status = 'cancelled'
                  WHERE status = 'scheduled'
                    AND visit_date < DATE_SUB(CURDATE(), INTERVAL 30 DAY) {$tenantSql}"
            );
            $stmt->execute();
            $expiredCount = $stmt->rowCount();
            $log['stale_visit_expiry'] = ['status' => 'completed', 'expired' => $expiredCount];
            echo "  [OK] stale visit expiry done: {$expiredCount} visit(s) expired" . PHP_EOL;
        } catch (\Throwable $e) {
            echo "  [FAIL] " . $e->getMessage() . PHP_EOL;
            $errors[] = 'stale_visit_expiry: ' . $e->getMessage();
        }
        echo PHP_EOL;

        // 59. STALE VOICE SESSION EXPIRY (operational only). Voice-chat
        //     sessions that never booked stayed 'in_progress' forever
        //     (24 dev-era rows, Jul-Nov 2026, no call_sid/end), distorting
        //     session/outcome stats. Rule mirrors the one-off cleanup
        //     migration: in_progress + no ended_at + started >7d ago ->
        //     failed. Transcripts untouched; no customer contact.
        $taskNum++;
        echo "===============================================================" . PHP_EOL;
        echo "{$taskNum}  Stale Voice Session Expiry (>7d in-progress)" . PHP_EOL;
        echo "===============================================================" . PHP_EOL;
        try {
            $stmt = $pdo->prepare(
                "UPDATE ai_call_sessions
                    SET status = 'failed', ended_at = NOW(), updated_at = NOW()
                  WHERE status = 'in_progress' AND ended_at IS NULL
                    AND COALESCE(started_at, created_at) < DATE_SUB(NOW(), INTERVAL 7 DAY) {$tenantSql}"
            );
            $stmt->execute();
            $expiredSessions = $stmt->rowCount();
            $log['stale_voice_sessions'] = ['status' => 'completed', 'expired' => $expiredSessions];
            echo "  [OK] stale voice session expiry done: {$expiredSessions} session(s) expired" . PHP_EOL;
        } catch (\Throwable $e) {
            echo "  [FAIL] " . $e->getMessage() . PHP_EOL;
            $errors[] = 'stale_voice_sessions: ' . $e->getMessage();
        }
        echo PHP_EOL;

        // 60. SMS QUEUE PROCESSOR (drains pending sms_queue via
        //     SmsService::processQueue; Twilio/MSG91/log fallback, retry <3).
        //     External effect => dry unless --live (SECURITY rule 8): without
        //     --live we only report the pending count.
        $taskNum++;
        echo "===============================================================" . PHP_EOL;
        echo "{$taskNum}  SMS Queue Processor (dry unless --live)" . PHP_EOL;
        echo "===============================================================" . PHP_EOL;
        try {
            if (!in_array('--live', $argv, true)) {
                $pendingSms = (int) $pdo->query("SELECT COUNT(*) FROM sms_queue WHERE status = 'pending'")->fetchColumn();
                $log['sms_queue_processor'] = ['status' => 'skipped-live-required', 'pending' => $pendingSms];
                echo "  [INFO] SMS queue: {$pendingSms} pending (pass --live to drain)" . PHP_EOL;
            } else {
                $smsService = new \App\Services\Communication\SmsService();
                $smsResult = $smsService->processQueue(50);
                $log['sms_queue_processor'] = ['status' => 'completed', 'processed' => $smsResult['processed'], 'sent' => $smsResult['sent'], 'failed' => $smsResult['failed']];
                echo "  [OK] SMS queue processed: {$smsResult['processed']} items, {$smsResult['sent']} sent, {$smsResult['failed']} failed" . PHP_EOL;
            }
        } catch (\Throwable $e) {
            echo "  [FAIL] " . $e->getMessage() . PHP_EOL;
            $errors[] = 'sms_queue_processor: ' . $e->getMessage();
        }
        echo PHP_EOL;

        // 64. SITE VISIT SLA ESCALATION (operational only). Unassigned open
        //     visits waiting past the SLA window get lost in the desk list:
        //     one in-app admin bell per visit per 12h + a sla_escalated event
        //     row (the event table is the suppression ledger, no schema
        //     change). In-app only - no WhatsApp/SMS/call, no money.
        //     Dry-run unless --live, like every notifying task here.
        $taskNum++;
        echo "===============================================================" . PHP_EOL;
        echo "{$taskNum}  Site Visit SLA Escalation (unassigned >30 min)" . PHP_EOL;
        echo "===============================================================" . PHP_EOL;
        try {
            $slaLive = in_array('--live', $argv, true);
            $slaSvc = new \App\Services\CRM\SiteVisitDispatchService($pdo);
            $sla = $slaSvc->escalateStaleUnassigned($tenantId, \App\Services\CRM\SiteVisitDispatchService::SLA_MINUTES, !$slaLive);
            $log['site_visit_sla'] = $sla;
            echo ($slaLive ? "  [OK] " : "  [INFO] ")
                . "site-visit SLA: found {$sla['found']}, escalated {$sla['escalated']}, "
                . "already-recent {$sla['already_recent']}, admins notified {$sla['admins_notified']}"
                . ($slaLive ? '' : ' (dry-run - pass --live to notify)') . PHP_EOL;
        } catch (\Throwable $e) {
            echo "  [FAIL] " . $e->getMessage() . PHP_EOL;
            $errors[] = 'site_visit_sla: ' . $e->getMessage();
        }
        echo PHP_EOL;

        // 65. INQUIRY SLA FOLLOW-UP (operational only). Open inquiries older
        //     than crm_sla_response_hours get one in-app admin bell per
        //     inquiry per 24h (suppression via existing notifications rows -
        //     no schema change). In-app only: no email/SMS/WhatsApp, no money.
        //     Dry-run unless --live, like every notifying task here.
        $taskNum++;
        echo "===============================================================" . PHP_EOL;
        echo "{$taskNum}  Inquiry SLA Follow-up (open inquiries past SLA)" . PHP_EOL;
        echo "===============================================================" . PHP_EOL;
        try {
            $inqLive = in_array('--live', $argv, true);
            $inqSvc = new \App\Services\CRM\InquiryFollowupService($pdo);
            $inq = $inqSvc->escalateStale($tenantId, null, !$inqLive);
            $log['inquiry_sla'] = $inq;
            echo ($inqLive ? "  [OK] " : "  [INFO] ")
                . "inquiry SLA: found {$inq['found']}, escalated {$inq['escalated']}, "
                . "already-recent {$inq['already_recent']}"
                . ($inqLive ? '' : ' (dry-run - pass --live to notify)') . PHP_EOL;
        } catch (\Throwable $e) {
            echo "  [FAIL] " . $e->getMessage() . PHP_EOL;
            $errors[] = 'inquiry_sla: ' . $e->getMessage();
        }
        echo PHP_EOL;

        // 66. RENT DUE REMINDER (operational only). Approved rental listings
        //     with no rent recorded this month notify their OWNER once per
        //     listing per month (suppression via existing notifications rows -
        //     no schema change). In-app only: no email/SMS/WhatsApp, no money.
        //     Dry-run unless --live, like every notifying task here.
        $taskNum++;
        echo "===============================================================" . PHP_EOL;
        echo "{$taskNum}  Rent Due Reminder (approved listings with no rent this month)" . PHP_EOL;
        echo "===============================================================" . PHP_EOL;
        try {
            $rentLive = in_array('--live', $argv, true);
            $rentSvc = new \App\Services\CRM\RentDueReminderService($pdo);
            $rent = $rentSvc->remind($tenantId, null, !$rentLive);
            $log['rent_due_reminder'] = $rent;
            echo ($rentLive ? "  [OK] " : "  [INFO] ")
                . "rent due {$rent['month']}: found {$rent['found']}, notified {$rent['notified']}, "
                . "already-recent {$rent['already_recent']}, no-owner {$rent['skipped_no_owner']}"
                . ($rentLive ? '' : ' (dry-run - pass --live to notify)') . PHP_EOL;
        } catch (\Throwable $e) {
            echo "  [FAIL] " . $e->getMessage() . PHP_EOL;
            $errors[] = 'rent_due_reminder: ' . $e->getMessage();
        }
        echo PHP_EOL;

        // 67. LEGAL PENDING REMINDER (operational only). Missing RERA numbers,
        //     overdue/due-soon legal deadlines, expiring legal docs, and pending
        //     NOCs notify admins once per item per 24h (suppression via
        //     notifications message key - no schema change). In-app only: no
        //     email/SMS/WhatsApp, no money, no legal-text publish. Dry-run
        //     unless --live, like every notifying task here.
        $taskNum++;
        echo "===============================================================" . PHP_EOL;
        echo "{$taskNum}  Legal Pending Reminder (RERA/NOC/deadlines/docs)" . PHP_EOL;
        echo "===============================================================" . PHP_EOL;
        try {
            $legalLive = in_array('--live', $argv, true);
            $legalSvc = new \App\Services\CRM\LegalPendingReminderService($pdo, $db ?? null);
            $legal = $legalSvc->remind($tenantId, 200, !$legalLive);
            $log['legal_pending_reminder'] = $legal;
            echo ($legalLive ? "  [OK] " : "  [INFO] ")
                . "legal pending: found {$legal['found']}, notified {$legal['notified']}, "
                . "already-recent {$legal['already_recent']}"
                . ($legalLive ? '' : ' (dry-run - pass --live to notify)') . PHP_EOL;
            if (!empty($legal['by_type'])) {
                echo "  [INFO] by_type: " . json_encode($legal['by_type']) . PHP_EOL;
            }
        } catch (\Throwable $e) {
            echo "  [FAIL] " . $e->getMessage() . PHP_EOL;
            $errors[] = 'legal_pending_reminder: ' . $e->getMessage();
        }
        echo PHP_EOL;
    }
    // •�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�
    // MONTHLY TASKS
    // •�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�
    if (in_array($mode, ['monthly', 'all'])) {

        $periodStart = date('Y-m-01', strtotime('-1 month'));
        $periodEnd   = date('Y-m-t', strtotime('-1 month'));

        // 8. ROYALTY POOL
        $taskNum++;
        echo "—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�" . PHP_EOL;
        echo "{$taskNum}/12  Royalty Pool Distribution" . PHP_EOL;
        echo "—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�" . PHP_EOL;
        try {
            $lastMonth = date('Y-m', strtotime('-1 month'));
            $thisMonth = date('Y-m');
            $royaltyPool = $pdo->prepare("SELECT total_pool_amount, distributed_status FROM mlm_royalty_pool WHERE month_year = ?");
            $royaltyPool->execute([$lastMonth]);
            $poolRow  = $royaltyPool->fetch(PDO::FETCH_ASSOC);
            $poolAmt  = (float)($poolRow['total_pool_amount'] ?? 0);
            $poolMonth = $lastMonth;

            if ($poolAmt <= 0) {
                $royaltyPool->execute([$thisMonth]);
                $poolRow  = $royaltyPool->fetch(PDO::FETCH_ASSOC);
                $poolAmt  = (float)($poolRow['total_pool_amount'] ?? 0);
                $poolMonth = $thisMonth;
                if ($poolAmt > 0) {
                    $periodStart = date('Y-m-01');
                    $periodEnd   = date('Y-m-t');
                }
            }

            if ($poolAmt > 0) {
                $engine = new \App\Services\HybridCommissionEngine($pdo);
                $result = $engine->distributeRoyaltyPool($poolMonth);
                echo "  âœ… Pool ₹" . number_format($poolAmt) . " distributed to " . ($result['qualified_managers'] ?? 0) . " managers" . PHP_EOL;
                $log['royalty_pool'] = $result;
            } else {
                echo "  ⚖ï¸�  No pool accumulated for {$poolMonth}" . PHP_EOL;
            }
        } catch (\Throwable $e) {
            echo "  â�Œ " . $e->getMessage() . PHP_EOL;
            $errors[] = 'royalty_pool: ' . $e->getMessage();
        }
        echo PHP_EOL;

        // 9. GENERATION BONUS
        $taskNum++;
        echo "—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�" . PHP_EOL;
        echo "{$taskNum}/12  Generation Bonus" . PHP_EOL;
        echo "—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�" . PHP_EOL;
        try {
            $genEngine = new \App\Services\MLM\GenerationBonusEngine($pdo);
            $genResult = $genEngine->calculateMonthlyGenerations($periodStart, $periodEnd);
            if (!empty($genResult['entries'])) {
                $persisted = $genEngine->persistGenerationBonuses($genResult['entries']);
                $newCount  = count($persisted['created_ids'] ?? []);
                echo "  âœ… " . count($genResult['entries']) . " entries, ₹" . number_format($genResult['total'], 2) . ", {$newCount} persisted" . PHP_EOL;
                $log['generation_bonus'] = ['entries' => count($genResult['entries']), 'total' => $genResult['total']];
            } else {
                echo "  ⚖ï¸�  No qualifying leaders" . PHP_EOL;
            }
        } catch (\Throwable $e) {
            echo "  â�Œ " . $e->getMessage() . PHP_EOL;
            $errors[] = 'generation_bonus: ' . $e->getMessage();
        }
        echo PHP_EOL;

        // 10. INFINITY OVERRIDE
        $taskNum++;
        echo "—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�" . PHP_EOL;
        echo "{$taskNum}/12  Infinity Override" . PHP_EOL;
        echo "—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�" . PHP_EOL;
        try {
            $infService = new \App\Services\MLM\InfinityOverrideService($pdo);
            $infResult  = $infService->calculateMonthlyOverrides($periodStart, $periodEnd);
            if (!empty($infResult['entries'])) {
                $persisted = $infService->persistOverrides($infResult['entries']);
                $newCount  = count($persisted['created_ids'] ?? []);
                echo "  âœ… " . count($infResult['entries']) . " entries, ₹" . number_format($infResult['total'], 2) . ", {$newCount} persisted" . PHP_EOL;
                $log['infinity_override'] = ['entries' => count($infResult['entries']), 'total' => $infResult['total']];
            } else {
                echo "  ⚖ï¸�  No VP+ leaders with qualifying volume" . PHP_EOL;
            }
        } catch (\Throwable $e) {
            echo "  â�Œ " . $e->getMessage() . PHP_EOL;
            $errors[] = 'infinity_override: ' . $e->getMessage();
        }
        echo PHP_EOL;

        // 11. MATCHING BONUS
        $taskNum++;
        echo "—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�" . PHP_EOL;
        echo "{$taskNum}/12  Matching Bonus" . PHP_EOL;
        echo "—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�—�" . PHP_EOL;
        try {
            $matchService = new \App\Services\MLM\MatchingBonusService($pdo);
            $matchResult  = $matchService->calculateMonthlyMatching($periodStart, $periodEnd);
            if (!empty($matchResult['entries'])) {
                $persisted = $matchService->persistMatchingBonuses($matchResult['entries']);
                $newCount  = count($persisted['created_ids'] ?? []);
                echo "  âœ… " . count($matchResult['entries']) . " entries, ₹" . number_format($matchResult['total'], 2) . ", {$newCount} persisted" . PHP_EOL;
                $log['matching_bonus'] = ['entries' => count($matchResult['entries']), 'total' => $matchResult['total']];
            } else {
                echo "  ⚖ï¸�  No leaders with earnings to match" . PHP_EOL;
            }
        } catch (\Throwable $e) {
            echo "  â�Œ " . $e->getMessage() . PHP_EOL;
            $errors[] = 'matching_bonus: ' . $e->getMessage();
        }
echo PHP_EOL;

        // 12. SALARY INCENTIVE GRANTS (Tiered: 15L->5K, 30L->5K, 50L->8K, 75L->12K, 1Cr->20K)
        $taskNum++;
        echo "==========================================================================================================" . PHP_EOL;
        echo "{$taskNum}/14  Salary Incentive Grants" . PHP_EOL;
        echo "==========================================================================================================" . PHP_EOL;
        try {
            $salaryService = new \App\Services\MLM\SalaryIncentiveService($pdo);
            $monthYear   = date('Y-m');
            $grantResult = $salaryService->processMonthlyGrants($monthYear);
            if ($grantResult['success']) {
                echo "  [OK] {$grantResult['processed']} grants, Rs" . number_format($grantResult['amount'], 2) . PHP_EOL;
                if (!empty($grantResult['errors'])) {
                    foreach ($grantResult['errors'] as $err) {
                    echo "  [WARN] " . $err . PHP_EOL;
                    }
                }
                $log['salary_grants'] = $grantResult;
            } else {
            echo "  [FAIL] " . ($grantResult['error'] ?? 'unknown') . PHP_EOL;
            }
        } catch (\Throwable $e) {
            echo "  [FAIL] " . $e->getMessage() . PHP_EOL;
            $errors[] = 'salary_grants: ' . $e->getMessage();
        }
        echo PHP_EOL;

        // 13. LEADERSHIP SALARY PAYOUTS (15L/60d->5K, 30L/100d->5K, overlap combined)
        $taskNum++;
        echo "==========================================================================================================" . PHP_EOL;
        echo "{$taskNum}/14  Leadership Salary Payouts" . PHP_EOL;
        echo "==========================================================================================================" . PHP_EOL;
        try {
            $leadershipSalary = new \App\Services\MLM\LeadershipSalaryService();
            $salaryResult     = $leadershipSalary->processMonthlyPayouts();
            if ($salaryResult['processed'] > 0) {
                echo "  [OK] {$salaryResult['processed']} users paid, Rs" . number_format($salaryResult['total_amount'], 2) . PHP_EOL;
                $log['leadership_salary'] = $salaryResult;
            } else {
                echo "  [INFO] No active salary targets this month" . PHP_EOL;
            }
} catch (\Throwable $e) {
            echo "  [FAIL] " . $e->getMessage() . PHP_EOL;
            $errors[] = 'leadership_salary: ' . $e->getMessage();
        }
        echo PHP_EOL;

        // 16. PEER-RANK MENTORSHIP ROYALTIES (1% on junior's team volume)
        $taskNum++;
        echo "==========================================================================================================" . PHP_EOL;
        echo "{$taskNum}/16  Peer-Rank Mentorship Royalties" . PHP_EOL;
        echo "==========================================================================================================" . PHP_EOL;
        try {
            $salaryService = new \App\Services\MLM\SalaryIncentiveService($pdo);
            $monthYear   = date('Y-m');
            $royaltyResult = $salaryService->processPeerRankRoyalties($monthYear);
            if ($royaltyResult['success']) {
                echo "  [OK] {$royaltyResult['royalties_paid']} royalties paid, Rs" . number_format($royaltyResult['total_amount'], 2) . PHP_EOL;
                $log['peer_rank_royalties'] = $royaltyResult;
            } else {
                echo "  [FAIL] " . json_encode($royaltyResult['errors'] ?? []) . PHP_EOL;
            }
        } catch (\Throwable $e) {
            echo "  [FAIL] " . $e->getMessage() . PHP_EOL;
            $errors[] = 'peer_rank_royalties: ' . $e->getMessage();
        }
        echo PHP_EOL;
    }

    // 14. SIP AUTO-DEBIT (Daily in daily mode, monthly in monthly mode for reconciliation)
    if (in_array($mode, ['daily', 'monthly', 'all'])) {
        $taskNum++;
        echo "==========================================================================================================" . PHP_EOL;
        echo "{$taskNum}/15  SIP Auto-Debit Processing" . PHP_EOL;
        echo "==========================================================================================================" . PHP_EOL;
        try {
            require_once $root . '/scripts/cron_investment_sip.php';
            // The script runs and outputs its own logging
            $log['sip_autodebit'] = ['status' => 'completed'];
            echo "  [OK] SIP auto-debit processing completed" . PHP_EOL;
        } catch (\Throwable $e) {
            echo "  [FAIL] " . $e->getMessage() . PHP_EOL;
            $errors[] = 'sip_autodebit: ' . $e->getMessage();
        }
        echo PHP_EOL;
    }

    // 15. AUTOMATED NOTIFICATION ARCHIVING (Older than 90 days)
    if (in_array($mode, ['daily', 'monthly', 'all'])) {
        $taskNum++;
        echo "==========================================================================================================" . PHP_EOL;
        echo "{$taskNum}  Automated Notification Archiving (90+ Days)" . PHP_EOL;
        echo "==========================================================================================================" . PHP_EOL;
        try {
            require_once $root . '/app/Services/NotificationArchiveService.php';
            $archiveService = new \App\Services\NotificationArchiveService($pdo);
            $res = $archiveService->archiveOldNotifications(90, 500);
            $log['notification_archive'] = $res;
            echo "  [OK] " . $res['message'] . PHP_EOL;
        } catch (\Throwable $e) {
            echo "  [FAIL] " . $e->getMessage() . PHP_EOL;
            $errors[] = 'notification_archive: ' . $e->getMessage();
        }
        echo PHP_EOL;
    }

    // 16. DEAD LETTER QUEUE MONITORING & CLEANUP
    if (in_array($mode, ['daily', 'monthly', 'all'])) {
        $taskNum++;
        echo "==========================================================================================================" . PHP_EOL;
        echo "{$taskNum}  Dead Letter Queue Monitor & Cleanup" . PHP_EOL;
        echo "==========================================================================================================" . PHP_EOL;
        try {
            require_once $root . '/app/Services/Messenger/DeadLetterMonitorService.php';
            $monitor = new \App\Services\Messenger\DeadLetterMonitorService(
                \App\Core\Database\Database::getInstance(),
                new class implements \Psr\Log\LoggerInterface {
                    public function log($level, $message, array $context = []): void {
                        echo date('[Y-m-d H:i:s]') . ' ' . strtoupper($level) . ": $message" . PHP_EOL;
                    }
                    public function emergency(\Stringable|string $message, array $context = []): void { $this->log('emergency', $message, $context); }
                    public function alert(\Stringable|string $message, array $context = []): void { $this->log('alert', $message, $context); }
                    public function critical(\Stringable|string $message, array $context = []): void { $this->log('critical', $message, $context); }
                    public function error(\Stringable|string $message, array $context = []): void { $this->log('error', $message, $context); }
                    public function warning(\Stringable|string $message, array $context = []): void { $this->log('warning', $message, $context); }
                    public function notice(\Stringable|string $message, array $context = []): void { $this->log('notice', $message, $context); }
                    public function info(\Stringable|string $message, array $context = []): void { $this->log('info', $message, $context); }
                    public function debug(\Stringable|string $message, array $context = []): void { $this->log('debug', $message, $context); }
                },
                $_ENV['DEAD_LETTER_ALERT_EMAIL'] ?? '',
                (int)($_ENV['DEAD_LETTER_THRESHOLD'] ?? 10),
                (int)($_ENV['DEAD_LETTER_RETENTION_DAYS'] ?? 30)
            );
            
            // Show stats
            $stats = $monitor->getStats();
            echo "  Failed messages: {$stats['total_failed']} (threshold: {$monitor->getThresholdCount()})" . PHP_EOL;
            
            // Send alert if threshold exceeded
            if ($stats['total_failed'] >= $monitor->getThresholdCount() && $monitor->getAlertEmail()) {
                $monitor->sendAlertIfNeeded();
                echo "  [ALERT] Threshold exceeded - alert sent to {$monitor->getAlertEmail()}" . PHP_EOL;
            }
            
            // Cleanup old messages
            $deleted = $monitor->cleanupOldMessages();
            echo "  [OK] Cleaned up $deleted old failed messages (older than {$monitor->getRetentionDays()} days)" . PHP_EOL;
            
            $log['dead_letter_monitor'] = [
                'total_failed' => $stats['total_failed'],
                'threshold' => $monitor->getThresholdCount(),
                'alert_sent' => $stats['total_failed'] >= $monitor->getThresholdCount(),
                'cleaned_up' => $deleted,
            ];
        } catch (\Throwable $e) {
            echo "  [FAIL] " . $e->getMessage() . PHP_EOL;
            $errors[] = 'dead_letter_monitor: ' . $e->getMessage();
        }
        echo PHP_EOL;
    }

    // SUMMARY
    // •�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�•�
    $elapsed = round(microtime(true) - $startTime, 2);
    $totalTasks = $taskNum;

    echo str_repeat("=", 62) . PHP_EOL;
    echo "  SUMMARY" . PHP_EOL;
    echo str_repeat("-", 62) . PHP_EOL;
    echo "  Tasks run:     {$totalTasks} (includes SIP Auto-Debit)" . PHP_EOL;
    echo "  Errors:        " . count($errors) . PHP_EOL;
    echo "  Elapsed:       {$elapsed}s" . PHP_EOL;
    echo str_repeat("=", 62) . PHP_EOL;

    // Write log
    $logFile = $root . '/storage/logs/master_cron.log';
    $logDir  = dirname($logFile);
    if (!is_dir($logDir)) { @mkdir($logDir, 0775, true); }
    $logEntry = [
        'timestamp' => date('Y-m-d H:i:s'),
        'mode'      => $mode,
        'tasks'     => $totalTasks,
        'errors'    => count($errors),
        'elapsed'   => $elapsed,
        'results'   => $log,
    ];
    @file_put_contents($logFile, date('Y-m-d H:i:s') . " | " . strtoupper($mode) . " | " . json_encode($logEntry) . PHP_EOL, FILE_APPEND | LOCK_EX);
    $masterCronCompleted = true;

    echo PHP_EOL . "[✓] Log written to storage/logs/master_cron.log" . PHP_EOL;

    if (!empty($errors)) {
        echo PHP_EOL . "ERRORS:" . PHP_EOL;
        foreach ($errors as $e) {
            echo "  â�Œ $e" . PHP_EOL;
        }
    }

} catch (\Throwable $e) {
    echo PHP_EOL . "â�Œ FATAL: " . $e->getMessage() . PHP_EOL;
    echo "   File: " . $e->getFile() . ":" . $e->getLine() . PHP_EOL;
    $writeMasterCronLog(['event' => 'run_fatal', 'mode' => $mode, 'message' => $e->getMessage(), 'file' => $e->getFile(), 'line' => $e->getLine()]);
    $masterCronCompleted = true;
    exit(1);
}?>
