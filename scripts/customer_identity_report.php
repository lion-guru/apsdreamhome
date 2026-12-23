<?php
/**
 * Customer identity report - finds duplicate accounts that can hide a
 * customer from their real team (same phone / email / PAN / Aadhaar).
 *
 * Read-only: it never merges or updates anything. Use:
 *   php scripts/customer_identity_report.php
 *   php scripts/customer_identity_report.php --limit=50
 */

$limit = 20;
foreach ($argv as $arg) {
    if (str_starts_with($arg, '--limit=')) {
        $limit = max(1, (int)substr($arg, 8));
    }
}

$host = getenv('DB_HOST') ?: 'localhost';
$name = getenv('DB_DATABASE') ?: 'apsdreamhome';
$user = getenv('DB_USERNAME') ?: 'root';
$pass = getenv('DB_PASSWORD') ?: '';

$pdo = new PDO("mysql:host=$host;dbname=$name;charset=utf8mb4", $user, $pass);
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

/**
 * Groups rows by a normalized key and prints the ones with more than one
 * distinct user. Empty/NULL values are ignored.
 */
function report(PDO $pdo, string $label, string $sql, int $limit): int
{
    $rows = $pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC);
    $groups = [];
    foreach ($rows as $row) {
        $key = trim((string)($row['match_key'] ?? ''));
        if ($key === '') {
            continue;
        }
        $groups[$key][] = $row;
    }
    $dupes = array_filter($groups, static fn($g) => count($g) > 1);
    echo "\n== $label: " . count($dupes) . " duplicate group(s) ==\n";
    $shown = 0;
    foreach ($dupes as $key => $group) {
        if ($shown++ >= $limit) {
            echo "  ... (" . (count($dupes) - $limit) . " more)\n";
            break;
        }
        $ids = array_map(
            static fn($r) => "#{$r['id']} {$r['name']} ({$r['role']}, {$r['status']})",
            $group
        );
        echo "  [$key] " . implode(' | ', $ids) . "\n";
    }
    return count($dupes);
}

$total = 0;
$total += report(
    $pdo,
    'Same phone',
    "SELECT id, name, role, status, RIGHT(REPLACE(REPLACE(REPLACE(phone,' ',''),'-',''),'+91',''),10) AS match_key
     FROM users WHERE phone IS NOT NULL AND phone <> '' ORDER BY id",
    $limit
);
$total += report(
    $pdo,
    'Same email',
    "SELECT id, name, role, status, LOWER(TRIM(email)) AS match_key
     FROM users WHERE email IS NOT NULL AND email <> '' ORDER BY id",
    $limit
);
$total += report(
    $pdo,
    'Same PAN',
    "SELECT id, name, role, status, UPPER(TRIM(pan_number)) AS match_key
     FROM users WHERE pan_number IS NOT NULL AND pan_number <> '' ORDER BY id",
    $limit
);
$total += report(
    $pdo,
    'Same Aadhaar',
    "SELECT id, name, role, status, REPLACE(REPLACE(aadhaar_number,' ',''),'-','') AS match_key
     FROM users WHERE aadhaar_number IS NOT NULL AND aadhaar_number <> '' ORDER BY id",
    $limit
);

echo "\nTotal duplicate groups: $total\n";
echo "Nothing was changed. Review each group, then merge/transfer through the admin desk.\n";
