<?php
/**
 * APS Agentic Visual Regression Comparator (read-only, local).
 * Compares fresh screenshots against stored baselines using PHP GD.
 * Usage:
 *   php scripts/agentic_visual_regression.php
 *   php scripts/agentic_visual_regression.php --shots-dir=storage/app/tmp/agentic_browser_shots/20261229_131620 --threshold=2
 *
 * Writes: storage/app/tmp/agentic_visual_regression.json + .txt
 * Does NOT modify baselines or app code. Baseline refresh is owner-gated.
 */
$root = dirname(__DIR__);
$tmp = $root . '/storage/app/tmp';
if (!is_dir($tmp)) @mkdir($tmp, 0777, true);

// ---- Args ----
$shotsDir = null;
$threshold = 2.0;
foreach (array_slice($argv ?? [], 1) as $arg) {
    if (preg_match('/^--shots-dir=(.+)$/', $arg, $m)) $shotsDir = rtrim($m[1], '/\\');
    if (preg_match('/^--threshold=([\d.]+)$/', $arg, $m)) $threshold = (float)$m[1];
}
if (!$shotsDir) {
    // auto-pick newest shots dir
    $shotsRoot = $tmp . '/agentic_browser_shots';
    if (is_dir($shotsRoot)) {
        $dirs = [];
        foreach (glob($shotsRoot . '/*', GLOB_ONLYDIR) ?: [] as $d) {
            $dirs[] = ['path' => $d, 'mtime' => @filemtime($d) ?: 0];
        }
        usort($dirs, fn($a, $b) => $b['mtime'] <=> $a['mtime']);
        $shotsDir = $dirs[0]['path'] ?? null;
    }
}

$baselineRoot = $root . '/testing/visual_tests/baselines/desktop';
$report = [
    'at' => date('c'),
    'shots_dir' => $shotsDir,
    'baseline_root' => $baselineRoot,
    'threshold_percent' => $threshold,
    'pages' => [],
    'summary' => ['total' => 0, 'compared' => 0, 'no_baseline' => 0, 'failed' => 0, 'review' => 0],
];
$txt = [];
$txt[] = '# APS Agentic Visual Regression ' . date('Y-m-d H:i:s');
$txt[] = 'shots_dir=' . ($shotsDir ?: '(none)');
$txt[] = 'threshold_percent=' . $threshold;
$txt[] = '';

if (!$shotsDir || !is_dir($shotsDir)) {
    $txt[] = 'No screenshots directory found. Run agentic_browser_visual_smoke.php first.';
    $report['summary']['total'] = 0;
    $out = implode(PHP_EOL, $txt) . PHP_EOL;
    file_put_contents($tmp . '/agentic_visual_regression.txt', $out);
    file_put_contents($tmp . '/agentic_visual_regression.json', json_encode($report, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
    echo $out;
    exit(0);
}

$pngs = [];
foreach (glob($shotsDir . '/*.png') ?: [] as $f) {
    $pngs[] = $f;
}
usort($pngs, fn($a, $b) => strcmp(basename($a), basename($b)));

// Map screenshot file name -> baseline page key
function screenshotToBaselineKey(string $name): ?string {
    $n = strtolower(pathinfo($name, PATHINFO_FILENAME));
    $map = [
        'home' => 'home',
        'login' => 'login',
        'admin_login' => null, // no direct baseline; login page
        'admin-dashboard' => 'admin-dashboard',
        'customer_dashboard' => 'customer-dashboard',
        'customer-dashboard' => 'customer-dashboard',
        'agent-dashboard' => 'agent-dashboard',
        'associate-dashboard' => 'associate-dashboard',
        'bookings' => 'bookings',
        'colonies' => 'colonies',
        'properties' => 'properties',
        'payment' => 'payment',
        'property-detail' => 'property-detail',
        'erp-dashboard' => null,
    ];
    return $map[$n] ?? null;
}

foreach ($pngs as $pngFile) {
    $name = basename($pngFile);
    $key = screenshotToBaselineKey($name);
    $entry = [
        'name' => $name,
        'baseline_key' => $key,
        'baseline_exists' => false,
        'diff_pixels' => null,
        'diff_percent' => null,
        'status' => 'no_baseline',
        'note' => '',
    ];
    $report['summary']['total']++;

    if (!$key) {
        $entry['note'] = 'no baseline mapping for this screenshot name';
        $report['summary']['no_baseline']++;
    } elseif (!is_file($baselineRoot . '/' . $key . '.png')) {
        $entry['note'] = 'baseline missing: ' . $key . '.png';
        $report['summary']['no_baseline']++;
    } else {
        $cmp = compareImages($pngFile, $baselineRoot . '/' . $key . '.png', $threshold);
        $entry = array_merge($entry, $cmp);
        $report['summary']['compared']++;
        if ($entry['status'] === 'failed') $report['summary']['failed']++;
        if ($entry['status'] === 'review') $report['summary']['review']++;
    }
    $report['pages'][] = $entry;
    $txt[] = sprintf(
        '- [%s] %s baseline=%s diff=%s%% status=%s%s',
        $entry['status'], $name, $entry['baseline_key'] ?: '-',
        $entry['diff_percent'] !== null ? number_format($entry['diff_percent'], 2) : '-',
        $entry['status'],
        $entry['note'] ? ' | ' . $entry['note'] : ''
    );
}

$txt[] = '';
$txt[] = 'SUMMARY: total=' . $report['summary']['total']
    . ' compared=' . $report['summary']['compared']
    . ' no_baseline=' . $report['summary']['no_baseline']
    . ' ok=' . ($report['summary']['compared'] - $report['summary']['failed'] - $report['summary']['review'])
    . ' review=' . $report['summary']['review']
    . ' failed=' . $report['summary']['failed'];

$out = implode(PHP_EOL, $txt) . PHP_EOL;
file_put_contents($tmp . '/agentic_visual_regression.txt', $out);
file_put_contents($tmp . '/agentic_visual_regression.json', json_encode($report, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
echo $out;

/**
 * Compare two PNG images using PHP GD.
 * Returns diff info array.
 */
function compareImages(string $aPath, string $bPath, float $threshold): array {
    $result = ['baseline_exists' => true, 'diff_pixels' => null, 'diff_percent' => null, 'status' => 'ok', 'note' => ''];
    $imgA = @imagecreatefrompng($aPath);
    $imgB = @imagecreatefrompng($bPath);
    if (!$imgA || !$imgB) {
        $result['status'] = 'error';
        $result['note'] = 'could not load image(s)';
        return $result;
    }
    $wA = imagesx($imgA); $hA = imagesy($imgA);
    $wB = imagesx($imgB); $hB = imagesy($imgB);
    // Normalize dimensions: resize baseline to shot size if needed.
    $imgBNorm = $imgB;
    $wN = $wA; $hN = $hA;
    if ($wA !== $wB || $hA !== $hB) {
        $imgBNorm = imagecreatetruecolor($wA, $hA);
        imagecopyresampled($imgBNorm, $imgB, 0, 0, 0, 0, $wA, $hA, $wB, $hB);
        imagealphablending($imgBNorm, true);
        imagesavealpha($imgBNorm, true);
        $wN = $wA; $hN = $hA;
    }
    $diffPixels = 0;
    $total = $wN * $hN;
    for ($y = 0; $y < $hN; $y++) {
        for ($x = 0; $x < $wN; $x++) {
            $ca = imagecolorat($imgA, $x, $y);
            $cb = imagecolorat($imgBNorm, $x, $y);
            $ra = ($ca >> 16) & 0xFF; $ga = ($ca >> 8) & 0xFF; $ba = $ca & 0xFF;
            $rb = ($cb >> 16) & 0xFF; $gb = ($cb >> 8) & 0xFF; $bb = $cb & 0xFF;
            $d = abs($ra - $rb) + abs($ga - $gb) + abs($ba - $bb);
            if ($d > 60) $diffPixels++; // per-channel RGB delta threshold
        }
    }
    imagedestroy($imgA); imagedestroy($imgB);
    if ($imgBNorm !== $imgB) imagedestroy($imgBNorm);
    $result['diff_pixels'] = $diffPixels;
    $result['diff_percent'] = round(($diffPixels / $total) * 100, 2);
    $result['status'] = ($result['diff_percent'] > $threshold) ? 'failed' : 'ok';
    if ($result['status'] === 'failed') {
        $result['note'] = 'exceeds threshold ' . $threshold . '%';
    } elseif ($wA !== $wB || $hA !== $hB) {
        $result['note'] = 'size-normalized (shot ' . $wA . 'x' . $hA . ' vs baseline ' . $wB . 'x' . $hB . ')';
    }
    return $result;
}