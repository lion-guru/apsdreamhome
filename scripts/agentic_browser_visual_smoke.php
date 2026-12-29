<?php
/**
 * Read-only visual smoke: captures PNG screenshots of key pages using headless Chrome.
 * No DB writes, no POST, no auth mutation.
 */
$root = dirname(__DIR__);
$tmp = $root . '/storage/app/tmp';
$base = rtrim(getenv('APS_BASE_URL') ?: 'http://localhost/apsdreamhome', '/');
$date = date('Ymd_His');
$outDir = $tmp . '/agentic_browser_shots/' . $date;
@mkdir($outDir, 0777, true);

$chromeCandidates = [
    getenv('CHROME_EXE') ?: '',
    'C:\\Program Files\\Google\\Chrome\\Application\\chrome.exe',
    'C:\\Program Files (x86)\\Google\\Chrome\\Application\\chrome.exe',
    'C:\\Program Files\\Microsoft\\Edge\\Application\\msedge.exe',
];
$chrome = '';
foreach ($chromeCandidates as $c) { if ($c && is_file($c)) { $chrome = $c; break; } }

$pages = [
    'home' => '/',
    'login' => '/login',
    'admin_login' => '/admin/login',
    'customer_dashboard' => '/customer/dashboard',
];

$results = [];
foreach ($pages as $name => $path) {
    $url = $base . $path;
    $file = $outDir . '/' . $name . '.png';
    $ok = false; $err = '';
    if ($chrome === '') {
        $err = 'no_chrome_found';
    } else {
        // --full-page matches baseline format (full page, not viewport only).
        $cmd = '"' . $chrome . '" --headless=new --disable-gpu --hide-scrollbars --window-size=1280,900 --full-page --screenshot=' . escapeshellarg($file) . ' ' . escapeshellarg($url) . ' 2>&1';
        $out = [];
        exec($cmd, $out, $rc);
        $ok = ($rc === 0 && is_file($file) && filesize($file) > 1000);
        if (!$ok) $err = 'chrome_exit_' . $rc . ' ' . substr(implode(' | ', $out), 0, 200);
    }
    $results[] = ['name'=>$name,'url'=>$url,'file'=>$file,'ok'=>$ok,'bytes'=>is_file($file)?filesize($file):0,'error'=>$err];
}

$report = ['at'=>date('c'),'base'=>$base,'chrome'=>$chrome,'out_dir'=>$outDir,'results'=>$results];
@file_put_contents($tmp . '/agentic_browser_visual_smoke.json', json_encode($report, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
$lines = ['# APS Visual Smoke ' . date('Y-m-d H:i:s'), 'base=' . $base, 'chrome=' . ($chrome ?: 'missing')];
foreach ($results as $r) $lines[] = '- [' . ($r['ok']?'OK':'BAD') . '] ' . $r['name'] . ' bytes=' . $r['bytes'] . ($r['error']?' err='.$r['error']:'') . ' file=' . $r['file'];
$txt = implode(PHP_EOL, $lines) . PHP_EOL;
@file_put_contents($tmp . '/agentic_browser_visual_smoke.txt', $txt);
echo $txt;
