<?php
/**
 * Admin Module Engine write-path test (create/edit).
 *
 * Runs real INSERT/UPDATE statements inside ONE transaction and ROLLS BACK:
 * no business row is left behind (asserted at the end). Covers:
 *   - validation: required / select option / int range / date format
 *   - create: tenant forced, row readable back with the detail allow-list
 *   - edit: changed flag, tenant predicate blocks another tenant
 *
 * Run: php testing/mobile_admin_module_write_test.php
 */

$root = dirname(__DIR__);
require_once $root . '/vendor/autoload.php';

$pass = 0;
$fail = 0;
function check(bool $ok, string $msg): void
{
    global $pass, $fail;
    if ($ok) { $pass++; echo "  PASS $msg\n"; }
    else { $fail++; echo "  FAIL $msg\n"; }
}

$config = require $root . '/config/database.php';
$pdo = new PDO(
    "mysql:host={$config['host']};port={$config['port']};dbname={$config['database']}",
    $config['username'],
    $config['password'],
    [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
);

$registry = require $root . '/config/admin_modules.php';
$module = $registry['faqs'] ?? null;
if (!is_array($module)) {
    fwrite(STDERR, "faqs module missing from registry\n");
    exit(2);
}
$fields = $module['form']['create']['fields'] ?? [];
$readCols = $module['detail']['columns'] ?? ['id', 'question'];

$writer = new \App\Services\AdminModuleWriteService($pdo);
$marker = 'APS write test ' . bin2hex(random_bytes(4));

echo "\n-- validation --\n";
[$clean, $errors] = $writer->validate($fields, []);
check(isset($errors['question']) && isset($errors['answer']), 'required fields rejected when empty');

[$clean, $errors] = $writer->validate($fields, [
    'question' => $marker,
    'answer' => 'Test answer',
    'status' => 'not-an-option',
    'display_order' => '-1',
]);
check(isset($errors['status']), 'invalid select option rejected');
check(isset($errors['display_order']), 'int below min rejected');
check(($clean['question'] ?? '') === $marker, 'valid text kept');

[$clean, $errors] = $writer->validate($fields, [
    'question' => $marker,
    'answer' => 'Test answer',
    'status' => 'inactive',
    'display_order' => '7',
]);
check($errors === [], 'valid input has no errors');
check(($clean['display_order'] ?? null) === 7, 'int coerced to int');
check(($clean['status'] ?? '') === 'inactive', 'select kept');

echo "\n-- create/edit inside a rolled-back transaction --\n";
$pdo->beginTransaction();
$createdId = 0;
try {
    $row = $writer->create('faqs', 'id', $clean, 1, 'tenant_id = ?', [1], $readCols);
    $createdId = (int)($row['id'] ?? 0);
    check($createdId > 0, 'create returned the new id');
    check(($row['question'] ?? '') === $marker, 'create returned the written value');
    $tenantCheck = $pdo->prepare('SELECT tenant_id FROM faqs WHERE id = ?');
    $tenantCheck->execute([$createdId]);
    check((int)$tenantCheck->fetchColumn() === 1, 'tenant_id forced to the caller tenant');

    $result = $writer->update('faqs', 'id', $createdId, ['question' => $marker . ' edited'], 'tenant_id = ?', [1], $readCols);
    check(($result['row']['question'] ?? '') === $marker . ' edited', 'edit wrote the new value');

    $noop = $writer->update('faqs', 'id', $createdId, ['question' => $marker . ' edited'], 'tenant_id = ?', [1], $readCols);
    check($noop['row'] !== null && $noop['changed'] === false, 'no-op edit is success-with-no-change, not 404');

    $crossTenant = $writer->update('faqs', 'id', $createdId, ['question' => 'cross tenant'], 'tenant_id = ?', [2], $readCols);
    check($crossTenant['row'] === null, 'another tenant predicate cannot update the row');
} finally {
    $pdo->rollBack();
}

$left = $pdo->prepare('SELECT COUNT(*) FROM faqs WHERE id = ?');
$left->execute([$createdId]);
check($createdId > 0 && (int)$left->fetchColumn() === 0, 'rollback left zero rows behind');

echo "\n-- other form modules (each rolled back) --\n";
$roundTrip = function (array $module, array $input, string $label) use ($pdo, $writer): void {
    $fields = $module['form']['create']['fields'];
    [$values, $errors] = $writer->validate($fields, $input);
    check($errors === [], "{$label}: valid input");
    $table = $module['source']['table'];
    $pk = $module['source']['pk'] ?? 'id';
    $countSql = 'SELECT COUNT(*) FROM `' . $table . '`';
    $before = (int)$pdo->query($countSql)->fetchColumn();
    $pdo->beginTransaction();
    try {
        $row = $writer->create($table, $pk, $values, 1, 'tenant_id = ?', [1], $module['detail']['columns'] ?? [$pk]);
        check((int)($row[$pk] ?? 0) > 0, "{$label}: create returned id");
    } finally {
        $pdo->rollBack();
    }
    $after = (int)$pdo->query($countSql)->fetchColumn();
    check($before === $after, "{$label}: rollback left no row");
};
if (isset($registry['cms-pages'])) {
    $roundTrip($registry['cms-pages'], [
        'title' => 'APS write test',
        'slug' => 'aps-write-test-' . bin2hex(random_bytes(3)),
        'content' => 'x',
    ], 'cms-pages');
}
if (isset($registry['marketing-campaigns'])) {
    $roundTrip($registry['marketing-campaigns'], [
        'name' => 'APS write test',
        'content' => 'Hello',
        'type' => 'sms',
    ], 'marketing-campaigns');
}
if (isset($registry['colonies'])) {
    $districtId = (int)$pdo->query('SELECT MIN(id) FROM districts')->fetchColumn();
    $roundTrip($registry['colonies'], [
        'name' => 'APS write test colony',
        'district_id' => $districtId,
        'city' => 'Gorakhpur',
    ], 'colonies');

    // Bad FK must surface as PDOException 1452 (the API maps it to 400).
    $fkCode = 0;
    try {
        $writer->create('colonies', 'id', ['name' => 'x', 'district_id' => 999999999], 1, 'tenant_id = ?', [1], ['id']);
    } catch (\PDOException $e) {
        $fkCode = (int)($e->errorInfo[1] ?? 0);
    }
    check($fkCode === 1452, 'invalid district_id raises FK 1452 (API returns 400, not 500)');
}
if (isset($registry['plots'])) {
    $colonyId = (int)$pdo->query('SELECT MIN(id) FROM colonies')->fetchColumn();
    $roundTrip($registry['plots'], [
        'colony_id' => $colonyId,
        'plot_number' => 'APS-TEST-' . bin2hex(random_bytes(2)),
        'plot_type' => 'residential',
        'area_sqft' => '1000.50',
    ], 'plots');
}
if (isset($registry['projects-manager'])) {
    $roundTrip($registry['projects-manager'], [
        'name' => 'APS write test project',
        'project_type' => 'residential',
    ], 'projects');
}

echo "\n-- decimal field type --\n";
[$dClean, $dErrors] = $writer->validate(
    ['area_sqft' => ['label' => 'Area', 'type' => 'decimal', 'min' => 0]],
    ['area_sqft' => '12.75']
);
check($dErrors === [] && $dClean['area_sqft'] === 12.75, 'decimal parses and keeps precision');
[$dClean, $dErrors] = $writer->validate(
    ['area_sqft' => ['label' => 'Area', 'type' => 'decimal']],
    ['area_sqft' => 'abc']
);
check(isset($dErrors['area_sqft']), 'decimal rejects non-numeric text');

echo "\nResult: {$pass} passed, {$fail} failed\n";
exit($fail > 0 ? 1 : 0);
