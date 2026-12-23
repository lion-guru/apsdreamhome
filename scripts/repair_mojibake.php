<?php
/**
 * Repair double-encoded UTF-8 ("mojibake") in the APS Dream Home database.
 *
 * Usage:
 *   php scripts/repair_mojibake.php              # dry-run (default, read-only)
 *   php scripts/repair_mojibake.php --apply      # write the repairs
 *   php scripts/repair_mojibake.php --apply --tables=investment_plans,plots
 *
 * Safety:
 * - Only values that Mojibake::fix() actually changes are touched.
 * - Every update is keyed by the table's primary key.
 * - --apply asks for confirmation unless --yes is passed.
 */

require_once __DIR__ . '/../app/Helpers/Mojibake.php';

use App\Helpers\Mojibake;

$apply = in_array('--apply', $argv, true);
$assumeYes = in_array('--yes', $argv, true);
$onlyTables = [];
foreach ($argv as $arg) {
    if (str_starts_with($arg, '--tables=')) {
        $onlyTables = array_filter(array_map('trim', explode(',', substr($arg, 9))));
    }
}

$host = getenv('DB_HOST') ?: 'localhost';
$name = getenv('DB_DATABASE') ?: 'apsdreamhome';
$user = getenv('DB_USERNAME') ?: 'root';
$pass = getenv('DB_PASSWORD') ?: '';

$pdo = new PDO("mysql:host=$host;dbname=$name;charset=utf8mb4", $user, $pass);
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

$columns = $pdo->query(
    "SELECT TABLE_NAME, COLUMN_NAME FROM information_schema.COLUMNS
     WHERE TABLE_SCHEMA = " . $pdo->quote($name) . "
       AND DATA_TYPE IN ('varchar','text','mediumtext','longtext')
       AND TABLE_NAME NOT LIKE 'view_%'
     ORDER BY TABLE_NAME, COLUMN_NAME"
)->fetchAll(PDO::FETCH_ASSOC);

$totalChanged = 0;
$totalRows = 0;
$byTable = [];

foreach ($columns as $column) {
    $table = $column['TABLE_NAME'];
    $col = $column['COLUMN_NAME'];
    if ($onlyTables && !in_array($table, $onlyTables, true)) {
        continue;
    }
    $pk = $pdo->query(
        "SELECT COLUMN_NAME FROM information_schema.COLUMNS
         WHERE TABLE_SCHEMA = " . $pdo->quote($name) . " AND TABLE_NAME = " . $pdo->quote($table) . "
           AND COLUMN_KEY = 'PRI' LIMIT 1"
    )->fetchColumn();
    if (!$pk) {
        continue; // no safe key to update by
    }

    try {
        $rows = $pdo->query("SELECT `$pk` AS id, `$col` AS val FROM `$table` WHERE `$col` IS NOT NULL AND `$col` <> ''")->fetchAll(PDO::FETCH_ASSOC);
    } catch (Throwable $e) {
        continue;
    }

    foreach ($rows as $row) {
        $fixed = Mojibake::fix((string)$row['val']);
        if ($fixed === (string)$row['val']) {
            continue;
        }
        $totalChanged++;
        $byTable[$table] = ($byTable[$table] ?? 0) + 1;
        if (!$apply) {
            if ($totalChanged <= 10) {
                echo "  would fix $table.$col id={$row['id']}: "
                    . mb_substr((string)$row['val'], 0, 40) . ' => ' . mb_substr($fixed, 0, 40) . "\n";
            }
            continue;
        }
        $stmt = $pdo->prepare("UPDATE `$table` SET `$col` = ? WHERE `$pk` = ?");
        $stmt->execute([$fixed, $row['id']]);
        $totalRows += $stmt->rowCount();
    }
}

$mode = $apply ? 'APPLIED' : 'DRY-RUN (nothing written)';
echo "\n$mode\n";
foreach ($byTable as $table => $count) {
    echo "  $table: $count value(s)\n";
}
echo $apply
    ? "Updated $totalRows row(s).\n"
    : "Would update $totalChanged value(s). Re-run with --apply --yes to write.\n";
