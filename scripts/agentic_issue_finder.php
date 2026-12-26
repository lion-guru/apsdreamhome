<?php
/**
 * APS Agentic Issue Finder - local, read-only, no model, no DB.
 * Scans selected source trees for actionable markers and writes a draft report.
 */
$root = dirname(__DIR__);
$tmp = $root . '/storage/app/tmp';
if (!is_dir($tmp)) @mkdir($tmp, 0777, true);

$patterns = [
    'TODO/FIXME' => '/\b(TODO|FIXME|HACK|XXX)\b/i',
    'placeholder_text' => '/\b(coming soon|lorem ipsum|sample data|dummy|tbd)\b/i',
    'fake_claim_risk' => '/\b(guaranteed|100% safe|rera approved|rera registered)\b/i',
    'debug_dump' => '/\b(var_dump|print_r)\s*\(|<pre>\s*<\?php\s*(var_dump|print_r)/i',
];

$scanDirs = ['app/views/pages', 'app/views/admin', 'app/Http/Controllers', 'routes'];
$exts = ['php','phtml','html'];
$findings = [];
$filesScanned = 0;

foreach ($scanDirs as $rel) {
    $dir = $root . '/' . $rel;
    if (!is_dir($dir)) continue;
    $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($dir, FilesystemIterator::SKIP_DOTS));
    foreach ($it as $f) {
        if (!$f->isFile()) continue;
        $ext = strtolower($f->getExtension());
        if (!in_array($ext, $exts, true)) continue;
        $filesScanned++;
        $path = str_replace('\\', '/', substr($f->getPathname(), strlen($root) + 1));
        $lines = @file($f->getPathname());
        if (!is_array($lines)) continue;
        foreach ($lines as $i => $line) {
            foreach ($patterns as $name => $rx) {
                if (preg_match($rx, $line, $m)) {
                    $findings[$name][] = ['file' => $path, 'line' => $i + 1, 'text' => trim(substr($line, 0, 180))];
                    if (count($findings[$name]) > 60) break;
                }
            }
        }
    }
}

$out = [];
$out[] = '# APS Agentic Issue Finder ' . date('Y-m-d H:i:s');
$out[] = 'Read-only scan. No DB/model. Review before action.';
$out[] = '';
$out[] = '- files_scanned=' . $filesScanned;
foreach ($patterns as $name => $_) {
    $items = $findings[$name] ?? [];
    $out[] = '';
    $out[] = '## ' . $name . ' (' . count($items) . ')';
    foreach (array_slice($items, 0, 20) as $it) {
        $out[] = '- ' . $it['file'] . ':' . $it['line'] . ' :: ' . $it['text'];
    }
}
$report = implode(PHP_EOL, $out) . PHP_EOL;
file_put_contents($tmp . '/agentic_issue_finder.md', $report);
echo $report;
