<?php
/**
 * Migration: Seed missing employee_designation_roles mappings for five
 * designations that real/QA staff hold but the 75-row map missed
 * (Team Lead, Sales Team Lead, Support Lead, Data Entry Operator,
 * Backoffice Staff). Existing mappings for Accountant, Senior Accountant,
 * Developer, Content Writer, Graphic Designer and Telecalling Lead were
 * verified present 2026-12-09. Date: 2026-12-09. Idempotent by
 * (tenant_id, designation). Dashboard view is the generic employee
 * dashboard, matching the Accountant/Developer rows.
 */
require_once __DIR__ . '/../../config/bootstrap.php';

$pdo = \App\Core\Database\Database::getInstance()->getConnection();

$rows = [
    ['Team Lead', 'Sales', 'employee_team_lead'],
    ['Sales Team Lead', 'Sales', 'employee_sales_team_lead'],
    ['Support Lead', 'Customer Support', 'employee_support_lead'],
    ['Data Entry Operator', 'IT', 'employee_data_entry_operator'],
    ['Backoffice Staff', 'Operations', 'employee_backoffice_staff'],
];
$check = $pdo->prepare("SELECT id FROM employee_designation_roles WHERE tenant_id = 1 AND designation = ? LIMIT 1");
$insert = $pdo->prepare("INSERT INTO employee_designation_roles (tenant_id, designation, department, sub_role, dashboard_view) VALUES (1, ?, ?, ?, 'employee/dashboard')");
foreach ($rows as [$designation, $department, $subRole]) {
    $check->execute([$designation]);
    if ($check->fetch()) {
        echo "SKIP {$designation} (already mapped)\n";
        continue;
    }
    $insert->execute([$designation, $department, $subRole]);
    echo "INSERTED designation mapping: {$designation} -> {$subRole}\n";
}
echo "Seed missing designation roles completed.\n";
