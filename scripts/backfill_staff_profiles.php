<?php

/**
 * backfill_staff_profiles.php — Create missing employee/associate/agent profiles.
 *
 * Reads users table and creates missing profile rows from the legacy
 * `employees` table (the only trusted source for designation/department),
 * so RBAC menu resolution can return a real sub_role.
 *
 * SAFETY (fixed 2026-12-07 after schema verification):
 *  - ACTIVE USERS ONLY by default (`u.status = 'active'`). Pass
 *    --include-inactive to also cover inactive accounts. (All currently
 *    missing associate profiles belong to inactive test accounts —
 *    backfilling them would resurrect test MLM chains.)
 *  - NO invented facts: employees without a legacy row are SKIPPED with a
 *    warning (generic 'Employee'/'Operations' defaults map to no sub_role
 *    anyway). Money columns are never invented — associate inserts rely on
 *    DB defaults (commission_value/brokerage_rate = 0.00). NOTE: the
 *    associate_profiles table has NO `commission_rate` column and `level`
 *    is an ENUM — an earlier draft inserted both and would have failed.
 *  - employee_code is copied from the legacy row when present.
 *
 * READ-ONLY MODE: Run with --dry-run to see what would be created without writing.
 * Run without --dry-run to actually insert rows (requires owner order).
 *
 * Usage:
 *   php scripts/backfill_staff_profiles.php --dry-run
 *   php scripts/backfill_staff_profiles.php --include-inactive --dry-run
 *   php scripts/backfill_staff_profiles.php          # actually writes (owner order only)
 */

require __DIR__ . '/../config/bootstrap.php';

$db = App\Core\Database\Database::getInstance();
$dryRun = in_array('--dry-run', $argv, true);
$includeInactive = in_array('--include-inactive', $argv, true);
$statusFilter = $includeInactive ? '' : "AND u.status = 'active'";

$created = 0;
$skipped = 0;
$checked = 0;
$errors = [];

// ---------------------------------------------------------------------------
// 1. EMPLOYEE PROFILES (legacy employees row required — no invented data)
// ---------------------------------------------------------------------------
echo "=== Checking employee_profiles ===\n";

$employees = $db->fetchAll("
    SELECT u.id, u.name, u.email, u.phone
    FROM users u
    LEFT JOIN employee_profiles ep ON ep.user_id = u.id
    WHERE u.role = 'employee' AND ep.user_id IS NULL {$statusFilter}
");

foreach ($employees as $emp) {
    $checked++;
    $userId = (int)$emp['id'];

    $legacy = null;
    try {
        $legacy = $db->fetch(
            "SELECT designation, department, employee_code, salary, incentive_model, commission_rate, commission_type
             FROM employees WHERE user_id = ? LIMIT 1",
            [$userId]
        );
    } catch (\Throwable $e) {
        $errors[] = "legacy lookup user_id=$userId: " . $e->getMessage();
    }

    if (!$legacy || empty($legacy['designation'])) {
        $skipped++;
        echo "  [SKIP] user_id=$userId name={$emp['name']}: no legacy employees row — not inventing designation/department\n";
        continue;
    }

    $designation = $legacy['designation'];
    $department  = $legacy['department'] ?? 'Operations';
    $employeeCode = !empty($legacy['employee_code'])
        ? $legacy['employee_code']
        : 'EMP' . str_pad((string)$userId, 5, '0', STR_PAD_LEFT);

    // Display-only: does this designation resolve to a real sub_role?
    $subRole = 'employee_general';
    try {
        $mapping = $db->fetchOne(
            "SELECT sub_role FROM employee_designation_roles
             WHERE designation = ? AND (department = ? OR department IS NULL)
             LIMIT 1",
            [$designation, $department]
        );
        if ($mapping) {
            $subRole = $mapping['sub_role'];
        }
    } catch (\Throwable $e) {
        // Table may not exist yet — display only, insert still valid.
    }

    if ($dryRun) {
        echo "  [DRY] Would create employee_profile: user_id=$userId name={$emp['name']} desig=$designation dept=$department code=$employeeCode sub_role=$subRole\n";
        $skipped++;
    } else {
        try {
            $db->query(
                "INSERT INTO employee_profiles
                    (user_id, designation, department, employee_code, joining_date, status, salary, incentive_model, commission_rate, commission_type)
                 VALUES (?, ?, ?, ?, NOW(), 'active', ?, ?, ?, ?)",
                [
                    $userId, $designation, $department, $employeeCode,
                    $legacy['salary'] ?? 0,
                    $legacy['incentive_model'] ?? 'salary_only',
                    $legacy['commission_rate'] ?? 0,
                    $legacy['commission_type'] ?? 'percentage',
                ]
            );
            echo "  [OK] Created employee_profile: user_id=$userId name={$emp['name']} sub_role=$subRole\n";
            $created++;
        } catch (\Throwable $e) {
            $errors[] = "employee_profile user_id=$userId: " . $e->getMessage();
            echo "  [ERR] " . $e->getMessage() . "\n";
        }
    }
}

// ---------------------------------------------------------------------------
// 2. ASSOCIATE PROFILES (level is ENUM; money columns default to 0 — never invented)
// ---------------------------------------------------------------------------
echo "\n=== Checking associate_profiles ===\n";

$associates = $db->fetchAll("
    SELECT u.id, u.name, u.email, u.phone
    FROM users u
    LEFT JOIN associate_profiles ap ON ap.user_id = u.id
    WHERE u.role = 'associate' AND ap.user_id IS NULL {$statusFilter}
");

foreach ($associates as $assoc) {
    $checked++;
    $userId = (int)$assoc['id'];

    if ($dryRun) {
        echo "  [DRY] Would create associate_profile: user_id=$userId name={$assoc['name']} level=associate (money cols DB-default 0)\n";
        $skipped++;
    } else {
        try {
            $db->query(
                "INSERT INTO associate_profiles (user_id, level, joining_date, status)
                 VALUES (?, 'associate', NOW(), 'active')",
                [$userId]
            );
            echo "  [OK] Created associate_profile: user_id=$userId name={$assoc['name']}\n";
            $created++;
        } catch (\Throwable $e) {
            $errors[] = "associate_profile user_id=$userId: " . $e->getMessage();
            echo "  [ERR] " . $e->getMessage() . "\n";
        }
    }
}

// ---------------------------------------------------------------------------
// 3. AGENT PROFILES (no experience/bank facts invented — NULL defaults)
// ---------------------------------------------------------------------------
echo "\n=== Checking agent_profiles ===\n";

$agents = $db->fetchAll("
    SELECT u.id, u.name, u.email, u.phone
    FROM users u
    LEFT JOIN agent_profiles ap ON ap.user_id = u.id
    WHERE u.role = 'agent' AND ap.user_id IS NULL {$statusFilter}
");

foreach ($agents as $agent) {
    $checked++;
    $userId = (int)$agent['id'];

    if ($dryRun) {
        echo "  [DRY] Would create agent_profile: user_id=$userId name={$agent['name']}\n";
        $skipped++;
    } else {
        try {
            $db->query(
                "INSERT INTO agent_profiles (user_id) VALUES (?)",
                [$userId]
            );
            echo "  [OK] Created agent_profile: user_id=$userId name={$agent['name']}\n";
            $created++;
        } catch (\Throwable $e) {
            $errors[] = "agent_profile user_id=$userId: " . $e->getMessage();
            echo "  [ERR] " . $e->getMessage() . "\n";
        }
    }
}

// ---------------------------------------------------------------------------
// SUMMARY
// ---------------------------------------------------------------------------
echo "\n=== SUMMARY ===\n";
echo "  Dry run: " . ($dryRun ? 'YES (no writes)' : 'NO (writes enabled)') . "\n";
echo "  Include inactive: " . ($includeInactive ? 'YES' : 'no (active only)') . "\n";
echo "  Checked: $checked\n";
echo "  Created: $created\n";
echo "  Would create / skipped (no legacy source): $skipped\n";
if (!empty($errors)) {
    echo "  Errors:\n";
    foreach ($errors as $e) {
        echo "    - $e\n";
    }
}
echo "\n";
