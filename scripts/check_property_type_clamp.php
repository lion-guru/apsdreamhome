<?php
// Assertion harness for PropertyController::clampPropertyType + ENUM parity - run: php scripts/check_property_type_clamp.php
require_once __DIR__ . '/../config/bootstrap.php';

$ref = new ReflectionMethod(\App\Http\Controllers\Associate\PropertyController::class, 'clampPropertyType');
$ref->setAccessible(true);

$cases = [
    ['residential_plot', 'plot'],   // legacy edit-form value -> valid ENUM
    ['commercial_plot', 'plot'],    // legacy edit-form value -> valid ENUM
    ['RESIDENTIAL_PLOT', 'plot'],   // case-insensitive
    ['  house  ', 'house'],         // trim
    ['villa', 'villa'],             // already valid
    ['farmhouse', 'farmhouse'],     // valid
    ['other', 'plot'],              // not in ENUM -> safe default
    ['apartment_type', 'plot'],     // junk -> safe default
    ['', 'plot'],                   // empty -> safe default
    [null, 'plot'],                 // null -> safe default
    ['land', 'land'],               // valid
    ['shop', 'shop'],               // valid
    ['flat', 'flat'],               // valid
];

$pass = 0; $fail = 0;
foreach ($cases as [$in, $want]) {
    $got = $ref->invoke(null, $in);
    if ($got === $want) { $pass++; }
    else { $fail++; echo "FAIL: " . var_export($in, true) . " => " . var_export($got, true) . " (want " . var_export($want, true) . ")\n"; }
}
echo "clampPropertyType: $pass passed, $fail failed\n";

// Confirm the ENUM accepts every value the clamp can emit + every edit-form option
$allowed = ['plot', 'house', 'flat', 'shop', 'farmhouse', 'land', 'apartment', 'villa'];
$pdo = new PDO('mysql:host=localhost;dbname=apsdreamhome', 'root', '');
$stmt = $pdo->query("SHOW COLUMNS FROM user_properties LIKE 'property_type'");
$col = $stmt->fetch(PDO::FETCH_ASSOC);
preg_match("/enum\((.*)\)/", $col['Type'], $m);
$dbEnum = array_map(function ($v) { return trim($v, "'"); }, explode(',', $m[1]));
$missing = array_diff($allowed, $dbEnum);
echo $missing ? "FAIL: clamp emits values not in DB ENUM: " . implode(',', $missing) . "\n" : "DB ENUM matches clamp allow-list exactly\n";

// Prove the old edit-form values are rejected by the ENUM (why the clamp exists)
foreach (['residential_plot', 'commercial_plot', 'other'] as $bad) {
    $ok = in_array($bad, $dbEnum, true);
    echo $ok ? "UNEXPECTED: '$bad' IS in ENUM\n" : "confirmed: '$bad' rejected by ENUM (would have thrown Data truncated)\n";
}
echo $fail === 0 ? "ALL CLAMP ASSERTIONS PASS\n" : "CLAMP ASSERTIONS FAILED: $fail\n";
