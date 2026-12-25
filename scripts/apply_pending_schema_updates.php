<?php
/**
 * Apply pending schema updates that were wired code-first on the dev DB
 * but never captured as migrations (see commits 8a881e4ad, 8f1bd7e3b,
 * bba2cabbe, 901d796e1, d40a1c4bc). Without these, production throws
 * 1054/1146 on: payout_entries.admin_fee inserts, payroll_settings KV,
 * layout_settings saves, RecruitmentService ATS queries, lead tag
 * mapping writes, commission comparison logging, and the shell-table
 * services restored in the schema-wiring batches.
 *
 * Usage:
 *   Dry run (default, prints pending changes only):
 *     php scripts/apply_pending_schema_updates.php
 *   Apply:
 *     php scripts/apply_pending_schema_updates.php --execute
 *
 * Additive and idempotent only: ADD COLUMN / ADD UNIQUE KEY /
 * CREATE TABLE IF NOT EXISTS, each guarded by an information_schema
 * existence check, so re-runs and partially-applied databases are safe.
 * No data reads or writes beyond DDL. Column definitions below were
 * taken verbatim from the live dev schema (the types the code was
 * verified against).
 */

require __DIR__ . '/../config/bootstrap.php';

$execute = in_array('--execute', $argv ?? [], true);

$pdo = \App\Core\Database\Database::getInstance()->getConnection();
$dbName = (string)$pdo->query('SELECT DATABASE()')->fetchColumn();
echo "Database: {$dbName}\n";
echo $execute ? "Mode: EXECUTE\n\n" : "Mode: DRY RUN (pass --execute to apply)\n\n";

// table => [column => definition] (definitions are dev-verified SHOW COLUMNS output)
$columnAdds = [
    // Batch 1 — shell services restored to their original queries (8a881e4ad)
    'middleware_rules' => [
        'name' => "`name` varchar(191) NULL",
        'type' => "`type` varchar(50) NULL",
        'conditions' => "`conditions` text NULL",
        'actions' => "`actions` text NULL",
        'priority' => "`priority` int(11) NULL",
        'status' => "`status` varchar(20) NULL",
    ],
    'ai_agent_logs' => [
        'agent_id' => "`agent_id` varchar(64) NULL",
        'log_type' => "`log_type` varchar(50) NULL",
        'message' => "`message` text NULL",
        'details' => "`details` text NULL",
    ],
    'sales_targets' => [
        'target_amount' => "`target_amount` decimal(14,2) NULL",
        'target_date' => "`target_date` date NULL",
    ],
    'invoice_payments' => [
        'invoice_id' => "`invoice_id` int(11) NULL",
        'amount' => "`amount` decimal(14,2) NULL",
        'payment_date' => "`payment_date` datetime NULL",
        'payment_mode' => "`payment_mode` varchar(30) NULL",
    ],
    'hybrid_commission_plans' => [
        'agent_id' => "`agent_id` int(11) NULL",
        'fixed_amount' => "`fixed_amount` decimal(14,2) NULL",
        'variable_rate' => "`variable_rate` decimal(10,4) NULL",
        'sales_threshold' => "`sales_threshold` decimal(14,2) NULL",
        'valid_from' => "`valid_from` date NULL",
        'valid_to' => "`valid_to` date NULL",
        'status' => "`status` varchar(20) NULL",
    ],
    'hybrid_commission_records' => [
        'agent_id' => "`agent_id` int(11) NULL",
        'booking_id' => "`booking_id` int(11) NULL",
        'sale_amount' => "`sale_amount` decimal(14,2) NULL",
        'commission_rate' => "`commission_rate` decimal(10,4) NULL",
        'commission_amount' => "`commission_amount` decimal(14,2) NULL",
        'tier' => "`tier` varchar(50) NULL",
        'status' => "`status` varchar(20) NULL",
        'approved_by' => "`approved_by` int(11) NULL",
        'approved_at' => "`approved_at` datetime NULL",
    ],
    'collection_reconciliation_sessions' => [
        'collector_id' => "`collector_id` int(11) NULL",
        'reconciliation_date' => "`reconciliation_date` date NULL",
        'total_amount' => "`total_amount` decimal(14,2) NULL",
        'collection_count' => "`collection_count` int(11) NULL",
        'status' => "`status` varchar(20) NULL",
        'started_by' => "`started_by` int(11) NULL",
        'closed_by' => "`closed_by` int(11) NULL",
        'closed_at' => "`closed_at` datetime NULL",
    ],
    'approvals' => [
        'type' => "`type` varchar(50) NULL",
        'requested_by' => "`requested_by` int(11) NULL",
        'entity_id' => "`entity_id` int(11) NULL",
        'entity_type' => "`entity_type` varchar(50) NULL",
    ],
    'approval_requests' => [
        'approval_type' => "`approval_type` varchar(50) NULL",
        'requester_id' => "`requester_id` int(11) NULL",
        'entity_id' => "`entity_id` int(11) NULL",
        'entity_type' => "`entity_type` varchar(50) NULL",
    ],
    'trust_ledger' => [
        'account_id' => "`account_id` int(11) NULL",
        'entry_date' => "`entry_date` date NULL",
        'amount' => "`amount` decimal(14,2) NULL",
    ],
    'offices' => [
        'name' => "`name` varchar(191) NULL",
        'email' => "`email` varchar(191) NULL",
        'phone' => "`phone` varchar(30) NULL",
        'status' => "`status` varchar(20) NULL",
        'city' => "`city` varchar(100) NULL",
        'service_cities' => "`service_cities` varchar(255) NULL",
        'priority_score' => "`priority_score` decimal(10,4) NULL",
        'max_customers' => "`max_customers` int(11) NULL",
        'current_customers' => "`current_customers` int(11) NULL",
    ],
    'marketing_analytics' => [
        'lead_id' => "`lead_id` int(11) NULL",
    ],
    'scoring_thresholds' => [
        'grade' => "`grade` varchar(10) NULL",
        'min_score' => "`min_score` int(11) NULL",
        'max_score' => "`max_score` int(11) NULL",
        'is_active' => "`is_active` tinyint(4) NULL",
    ],
    'employee_content_progress' => [
        'employee_id' => "`employee_id` int(11) NULL",
        'content_id' => "`content_id` int(11) NULL",
        'completed_at' => "`completed_at` datetime NULL",
    ],
    'training_course_content' => [
        'course_id' => "`course_id` int(11) NULL",
        'module_order' => "`module_order` int(11) NULL",
        'content_order' => "`content_order` int(11) NULL",
        'title' => "`title` varchar(255) NULL",
        'content_type' => "`content_type` varchar(50) NULL",
        'content_url' => "`content_url` varchar(500) NULL",
    ],
    // Batch 2 — farmer/MLM wiring (8f1bd7e3b)
    'land_allocations' => [
        'survey_number' => "`survey_number` varchar(100) NULL",
        'size_acres' => "`size_acres` decimal(12,4) NULL",
        'land_type' => "`land_type` varchar(50) NULL",
        'location' => "`location` varchar(255) NULL",
        'coordinates' => "`coordinates` varchar(255) NULL",
        'expiry_date' => "`expiry_date` date NULL",
        'allocation_amount' => "`allocation_amount` decimal(14,2) NULL",
        'commission_rate' => "`commission_rate` decimal(10,4) NULL",
    ],
    'mlm_associate_registrations' => [
        'user_id' => "`user_id` int(11) NULL",
        'package_id' => "`package_id` int(11) NULL",
        'registered_at' => "`registered_at` datetime NULL",
    ],
    // Shell KV/layout columns (bba2cabbe) + runtime self-heal UTR columns
    'payout_entries' => [
        'admin_fee' => "`admin_fee` decimal(12,2) NOT NULL DEFAULT 0.00",
        'utr_number' => "`utr_number` varchar(100) NULL",
        'paid_at' => "`paid_at` datetime NULL",
    ],
    'layout_settings' => [
        'settings' => "`settings` longtext NULL",
    ],
    'payroll_settings' => [
        'setting_key' => "`setting_key` varchar(100) NULL",
        'setting_value' => "`setting_value` text NULL",
        'description' => "`description` varchar(255) NULL",
        'is_active' => "`is_active` tinyint(1) NOT NULL DEFAULT 1",
    ],
    // AIAggregatorService runtime self-heal columns (explicit here so
    // production does not depend on first-use ALTERs)
    'properties' => [
        'source' => "`source` enum('internal','ai_fetched','user_submitted') NULL DEFAULT 'internal'",
        'original_url' => "`original_url` varchar(500) NULL",
        'owner_contact' => "`owner_contact` varchar(50) NULL",
    ],
    // Recruitment ATS wiring (901d796e1)
    'job_applications' => [
        'application_number' => "`application_number` varchar(50) NULL",
        'job_id' => "`job_id` int(10) unsigned NULL",
        'candidate_name' => "`candidate_name` varchar(255) NULL",
        'alternate_phone' => "`alternate_phone` varchar(20) NULL",
        'current_location' => "`current_location` varchar(255) NULL",
        'preferred_location' => "`preferred_location` varchar(255) NULL",
        'current_ctc' => "`current_ctc` decimal(15,2) NULL",
        'expected_ctc' => "`expected_ctc` decimal(15,2) NULL",
        'notice_period_days' => "`notice_period_days` int(11) NULL",
        'resume_path' => "`resume_path` varchar(500) NULL",
        'cover_letter' => "`cover_letter` text NULL",
        'linkedin_url' => "`linkedin_url` varchar(500) NULL",
        'portfolio_url' => "`portfolio_url` varchar(500) NULL",
        'current_employer' => "`current_employer` varchar(255) NULL",
        'current_designation' => "`current_designation` varchar(255) NULL",
        'total_experience_years' => "`total_experience_years` decimal(5,2) NULL",
        'relevant_experience_years' => "`relevant_experience_years` decimal(5,2) NULL",
        'highest_qualification' => "`highest_qualification` varchar(255) NULL",
        'skills' => "`skills` text NULL",
        'certifications' => "`certifications` text NULL",
        'source' => "`source` varchar(100) NULL",
        'referral_employee_id' => "`referral_employee_id` int(10) unsigned NULL",
        'status' => "`status` varchar(50) NULL",
        'current_stage' => "`current_stage` varchar(50) NULL",
        'screened_by' => "`screened_by` int(10) unsigned NULL",
        'screened_at' => "`screened_at` datetime NULL",
        'last_stage_change_at' => "`last_stage_change_at` datetime NULL",
        'applied_at' => "`applied_at` datetime NULL DEFAULT CURRENT_TIMESTAMP",
        'created_at' => "`created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP",
        'updated_at' => "`updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP",
    ],
];

// unique key name => [table, columns]
$uniqueKeys = [
    'uq_payroll_settings_tenant_key' => ['payroll_settings', 'tenant_id, setting_key'],
    'uq_job_applications_tenant_number' => ['job_applications', 'tenant_id, application_number'],
];

$creates = [
    'lead_tag_mapping' => "CREATE TABLE IF NOT EXISTS lead_tag_mapping (
        id INT UNSIGNED NOT NULL AUTO_INCREMENT,
        tenant_id INT UNSIGNED NOT NULL DEFAULT 1,
        lead_id INT UNSIGNED NOT NULL,
        tag_id INT UNSIGNED NOT NULL,
        created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (id),
        UNIQUE KEY uq_lead_tag_mapping (tenant_id, lead_id, tag_id),
        KEY idx_lead_tag_mapping_lead (lead_id),
        KEY idx_lead_tag_mapping_tag (tag_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
    'commission_comparison_log' => "CREATE TABLE IF NOT EXISTS commission_comparison_log (
        id INT UNSIGNED NOT NULL AUTO_INCREMENT,
        booking_id INT UNSIGNED NOT NULL DEFAULT 0,
        track VARCHAR(100) NULL,
        new_amount DECIMAL(15,2) NOT NULL DEFAULT 0,
        old_amount DECIMAL(15,2) NOT NULL DEFAULT 0,
        difference DECIMAL(15,2) NOT NULL DEFAULT 0,
        difference_percent DECIMAL(8,2) NOT NULL DEFAULT 0,
        created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (id),
        KEY idx_booking (booking_id),
        KEY idx_created (created_at)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
];

$applied = 0;
$skipped = 0;
$pending = 0;
$failures = [];

$tableExists = static function (PDO $pdo, string $table): bool {
    $stmt = $pdo->prepare("SELECT 1 FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = ?");
    $stmt->execute([$table]);
    return (bool)$stmt->fetchColumn();
};

$columnExists = static function (PDO $pdo, string $table, string $column): bool {
    $stmt = $pdo->prepare("SELECT 1 FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = ? AND column_name = ?");
    $stmt->execute([$table, $column]);
    return (bool)$stmt->fetchColumn();
};

foreach ($columnAdds as $table => $columns) {
    if (!$tableExists($pdo, $table)) {
        $failures[] = "table missing: {$table} (column adds skipped)";
        echo "MISSING TABLE {$table}\n";
        continue;
    }
    foreach ($columns as $column => $definition) {
        if ($columnExists($pdo, $table, $column)) {
            $skipped++;
            continue;
        }
        if (!$execute) {
            $pending++;
            echo "PENDING  {$table}.{$column}\n";
            continue;
        }
        try {
            $pdo->exec("ALTER TABLE `{$table}` ADD COLUMN {$definition}");
            $applied++;
            echo "APPLIED  {$table}.{$column}\n";
        } catch (Throwable $e) {
            $failures[] = "{$table}.{$column}: " . $e->getMessage();
            echo "FAIL     {$table}.{$column}: " . $e->getMessage() . "\n";
        }
    }
}

// Enum extensions (column exists, value set grows). Guarded by checking
// the current COLUMN_TYPE for the new value, so re-runs are no-ops.
// support_tickets: mobile offers Urgent priority + Property/Feedback
// categories that the live enums rejected/coerced.
$columnModifies = [
    'support_tickets.priority' => ['support_tickets', 'priority', "`priority` enum('low','medium','high','urgent') NULL DEFAULT 'medium'", "'urgent'"],
    'support_tickets.category' => ['support_tickets', 'category', "`category` enum('general','payment','booking','legal','technical','complaint','other','property','feedback') NULL DEFAULT 'general'", "'property'"],
];

foreach ($columnModifies as [$table, $column, $definition, $guard]) {
    if (!$tableExists($pdo, $table)) {
        continue;
    }
    $stmt = $pdo->prepare("SELECT COLUMN_TYPE FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = ? AND column_name = ?");
    $stmt->execute([$table, $column]);
    $type = (string)$stmt->fetchColumn();
    if ($type === '' || str_contains($type, $guard)) {
        $skipped++;
        continue;
    }
    if (!$execute) {
        $pending++;
        echo "PENDING  {$table}.{$column} MODIFY ({$guard} missing)\n";
        continue;
    }
    try {
        $pdo->exec("ALTER TABLE `{$table}` MODIFY COLUMN {$definition}");
        $applied++;
        echo "APPLIED  {$table}.{$column} MODIFY\n";
    } catch (Throwable $e) {
        $failures[] = "{$table}.{$column} modify: " . $e->getMessage();
        echo "FAIL     {$table}.{$column} MODIFY: " . $e->getMessage() . "\n";
    }
}

foreach ($uniqueKeys as $keyName => [$table, $keyColumns]) {
    if (!$tableExists($pdo, $table)) {
        continue;
    }
    $stmt = $pdo->prepare("SELECT 1 FROM information_schema.statistics WHERE table_schema = DATABASE() AND table_name = ? AND index_name = ?");
    $stmt->execute([$table, $keyName]);
    if ($stmt->fetchColumn()) {
        $skipped++;
        continue;
    }
    if (!$execute) {
        $pending++;
        echo "PENDING  {$table} UNIQUE {$keyName} ({$keyColumns})\n";
        continue;
    }
    try {
        $pdo->exec("ALTER TABLE `{$table}` ADD UNIQUE KEY `{$keyName}` ({$keyColumns})");
        $applied++;
        echo "APPLIED  {$table} UNIQUE {$keyName}\n";
    } catch (Throwable $e) {
        $failures[] = "{$table} unique {$keyName}: " . $e->getMessage();
        echo "FAIL     {$table} UNIQUE {$keyName}: " . $e->getMessage() . "\n";
    }
}

foreach ($creates as $table => $ddl) {
    if ($tableExists($pdo, $table)) {
        $skipped++;
        continue;
    }
    if (!$execute) {
        $pending++;
        echo "PENDING  CREATE TABLE {$table}\n";
        continue;
    }
    try {
        $pdo->exec($ddl);
        $applied++;
        echo "APPLIED  CREATE TABLE {$table}\n";
    } catch (Throwable $e) {
        $failures[] = "create {$table}: " . $e->getMessage();
        echo "FAIL     CREATE TABLE {$table}: " . $e->getMessage() . "\n";
    }
}

echo "\nSummary: applied={$applied} skipped={$skipped} pending={$pending} failures=" . count($failures) . "\n";
exit($failures ? 1 : 0);
