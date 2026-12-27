<?php
// Assertion harness for property_title() - run: php scripts/check_property_title.php
require __DIR__ . '/../config/bootstrap.php';

$cases = [
    // [row, expected, label]
    [['metadata' => json_encode(['title' => '3BHK in Civil Lines']), 'name' => 'Ramesh Gupta', 'property_type' => 'house', 'location' => 'Gorakhpur'], '3BHK in Civil Lines', 'typed metadata title wins'],
    [['metadata' => null, 'posted_by_type' => 'owner', 'name' => 'Luxury 3 BHK Flat - Medical Road', 'property_type' => 'flat', 'location' => 'Medical Road, Gorakhpur'], 'Luxury 3 BHK Flat - Medical Road', 'mobile owner row keeps name-as-title'],
    [['metadata' => null, 'posted_by_type' => null, 'name' => 'Ramesh Gupta', 'property_type' => 'residential_plot', 'location' => 'Gorakhpur'], 'Residential plot in Gorakhpur', 'legacy associate row synthesizes, never owner name'],
    [['metadata' => null, 'posted_by_type' => null, 'name' => 'Ramesh Gupta', 'property_type' => '', 'location' => ''], 'Ramesh Gupta', 'no type/location falls back to name'],
    [['metadata' => null, 'posted_by_type' => null, 'name' => '', 'property_type' => '', 'location' => ''], 'Untitled', 'nothing known -> Untitled'],
    [['metadata' => json_encode(['subtype' => 'agricultural_land', 'images' => ['/x.jpg']]), 'name' => 'Owner', 'property_type' => 'land', 'location' => 'Mathura'], 'Agricultural Land in Mathura', 'agri subtype label'],
    [['title' => 'Real column title', 'metadata' => json_encode(['title' => 'Ignored']), 'name' => 'X'], 'Real column title', 'real title column wins'],
    [['metadata' => 'garbage-not-json', 'posted_by_type' => 'owner', 'name' => 'Mobile Title', 'property_type' => 'flat', 'location' => 'Gorakhpur'], 'Mobile Title', 'invalid metadata JSON does not crash'],
    [['metadata' => json_encode(['images' => ['/a.jpg']]), 'posted_by_type' => 'customer', 'name' => 'Poster Name', 'property_type' => 'house', 'location' => 'Delhi'], 'House in Delhi', 'wizard row (title now persisted) without title key synthesizes'],
    ['not-an-array', 'Untitled', 'non-array input safe'],
];

$fail = 0;
foreach ($cases as [$row, $expected, $label]) {
    $got = property_title($row);
    if ($got !== $expected) {
        $fail++;
        echo "FAIL: {$label}\n  expected: {$expected}\n  got:      {$got}\n";
    } else {
        echo "PASS: {$label}\n";
    }
}
echo $fail === 0 ? "ALL " . count($cases) . " ASSERTIONS PASS\n" : "{$fail} FAILURES\n";
exit($fail === 0 ? 0 : 1);
