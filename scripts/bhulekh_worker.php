<?php
/**
 * Bhulekh worker (owner order 2026-12-05) — dry-run by default.
 *
 * Usage:
 *   php scripts/bhulekh_worker.php --dry-run                 List queued jobs + plan (NO writes, NO browser)
 *   php scripts/bhulekh_worker.php --job=12 --live           Fetch one job via headed Playwright.
 *                                                            Captcha is operator-solved in the visible browser;
 *                                                            the agent NEVER types/solves a captcha itself.
 *   php scripts/bhulekh_worker.php --inspect                 Open portal headful, save screenshot+HTML+selects
 *                                                            to storage/app/bhulekh/inspect/ (zero DB writes).
 *                                                            Do this first live run so selectors can be tuned.
 *   php scripts/bhulekh_worker.php --seed [--colony=6]       Seed sequence-neighbour candidates (idempotent).
 *   php scripts/bhulekh_worker.php --queue [--colony=6]      Queue fetch jobs for parcel-linked
 *                                                            candidate/failed records of the colony
 *                                                            (records exist, jobs usually don't — the
 *                                                            desk queues one-by-one from the UI).
 *   php scripts/bhulekh_worker.php --ingest=path.json        Ingest a manually saved khatauni JSON result.
 *   php scripts/bhulekh_worker.php --watch [--max=10]        Agent mode: process queued jobs one by one
 *                                                            (stops when the operator captcha is needed).
 *
 * JSON ingest shape: {"record_id":12, "parsed":{"khata_number":"..","total_area_acres":0.5,
 *   "owners":[{"name":"..","father":"..","share":"1/2"}]}}  (or the fields at top level)
 */
require_once __DIR__ . '/../config/bootstrap.php';

use App\Core\Database\Database;
use App\Services\Land\BhulekhFetchService;

$args = $argv ?? [];
$opt = static function (string $name) use ($args) {
    foreach ($args as $a) {
        if (str_starts_with((string)$a, '--' . $name . '=')) {
            return substr((string)$a, strlen($name) + 3);
        }
        if ((string)$a === '--' . $name) {
            return true;
        }
    }
    return null;
};
$has = static function (string $name) use ($args): bool {
    foreach ($args as $a) {
        if ((string)$a === '--' . $name || str_starts_with((string)$a, '--' . $name . '=')) {
            return true;
        }
    }
    return false;
};

$pdo = Database::getInstance()->getPdo();
if ($pdo === null) {
    fwrite(STDERR, "DB connection unavailable.\n");
    exit(1);
}
$svc = new BhulekhFetchService($pdo);
$tenantOpt = $opt('tenant');
if ($tenantOpt !== null && $tenantOpt !== true) {
    $svc->useTenant((int)$tenantOpt);
}
$root = dirname(__DIR__);
$outDir = $root . '/storage/app/bhulekh/jobs';
if (!is_dir($outDir)) {
    mkdir($outDir, 0775, true);
}
if (!file_exists($outDir . '/.htaccess')) {
    file_put_contents($outDir . '/.htaccess', "Require all denied\n");
}
/** Mark the job's record failed (tenant-scoped) so the desk never lies. */
$failRecord = static function (array $job, string $msg) use ($pdo): void {
    $rid = (int)($job['record_id'] ?? 0);
    if ($rid <= 0) {
        return;
    }
    $st = $pdo->prepare("UPDATE bhulekh_records SET fetch_status = 'failed', last_error = ? WHERE id = ? AND tenant_id = ?");
    $st->execute([$msg, $rid, (int)($job['tenant_id'] ?? 1)]);
};

// ---------- Seed candidates ----------
if ($has('seed')) {
    $colonyOpt = $opt('colony');
    $colonies = $colonyOpt !== null && $colonyOpt !== true ? [(int)$colonyOpt] : [6, 2];
    foreach ($colonies as $cid) {
        $r = $svc->seedCandidates($cid, null);
        echo "colony {$cid}: created={$r['created']} existing={$r['existing']} centres="
            . implode(',', $r['centres']) . " radius={$r['radius']} village={$r['village']} "
            . "({$r['district']}/{$r['tehsil']}) — candidates UNVERIFIED\n";
    }
    exit(0);
}

// ---------- Queue fetch jobs (parcel-linked candidates) ----------
if ($has('queue')) {
    $colonyOpt = $opt('colony');
    $colonyId = $colonyOpt !== null && $colonyOpt !== true ? (int)$colonyOpt : 6;
    // Parcel-linked gatas matched in PHP (SQL JOIN hits a collation clash
    // between land_parcels.khasra_no and bhulekh_records.gata_number).
    $parcelGatas = [];
    $pst = $pdo->prepare("SELECT khasra_no FROM land_parcels WHERE colony_id = ?");
    $pst->execute([$colonyId]);
    foreach ($pst->fetchAll(PDO::FETCH_ASSOC) as $pr) {
        if (preg_match('/(\d+)/', (string)$pr['khasra_no'], $m)) {
            $parcelGatas[(int)$m[1]] = true;
        }
    }
    $st = $pdo->prepare("SELECT id, gata_number, district, tehsil, village, fasli_year FROM bhulekh_records WHERE colony_id = ? AND fetch_status IN ('candidate','failed') ORDER BY CAST(gata_number AS UNSIGNED)");
    $st->execute([$colonyId]);
    $queued = 0;
    foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $rec) {
        if (empty($parcelGatas[(int)$rec['gata_number']])) {
            continue;
        }
        $exists = $pdo->prepare("SELECT COUNT(*) FROM bhulekh_fetch_jobs WHERE record_id = ? AND status IN ('queued','running')");
        $exists->execute([(int)$rec['id']]);
        if ((int)$exists->fetchColumn() > 0) {
            echo "record {$rec['id']} Gata {$rec['gata_number']}: job pehle se queued\n";
            continue;
        }
        $jobId = $svc->createFetchJob($colonyId, (string)$rec['gata_number'], (string)$rec['district'], (string)$rec['tehsil'], (string)$rec['village'], (string)($rec['fasli_year'] ?? ''), null);
        echo "queued job #{$jobId} for record {$rec['id']} Gata {$rec['gata_number']}\n";
        $queued++;
    }
    echo "Total queued this run: {$queued}\n";
    exit(0);
}

// ---------- Manual JSON ingest ----------
$ingestPath = $opt('ingest');
if ($ingestPath !== null && $ingestPath !== true) {
    $decoded = json_decode((string)file_get_contents((string)$ingestPath), true);
    if (!is_array($decoded)) {
        fwrite(STDERR, "Ingest JSON padh nahi paya: {$ingestPath}\n");
        exit(1);
    }
    $recordId = (int)($decoded['record_id'] ?? 0);
    if ($recordId <= 0) {
        $colonyId = (int)($decoded['colony_id'] ?? 6);
        $def = $svc->defaultsForColony($colonyId);
        $rec = $svc->upsertCandidate([
            'district' => (string)($decoded['district'] ?? $def['district']),
            'tehsil' => (string)($decoded['tehsil'] ?? $def['tehsil']),
            'village' => (string)($decoded['village'] ?? $def['village']),
            'gata' => (string)($decoded['gata_number'] ?? ''),
            'fasli' => (string)($decoded['fasli_year'] ?? ''),
            'colony_id' => $colonyId,
            'relation_type' => 'seed_gata', 'related_gata' => null,
        ]);
        $recordId = (int)$rec['id'];
    }
    $parsed = isset($decoded['parsed']) && is_array($decoded['parsed']) ? $decoded['parsed'] : $decoded;
    $parsed['raw'] = $decoded;
    $svc->ingestParsed($recordId, $parsed, (string)$ingestPath, 'manual_upload');
    echo "INGESTED record {$recordId} (status=parsed, verify desk se karo)\n";
    exit(0);
}

// ---------- Inspect portal (no DB writes) ----------
if ($has('inspect')) {
    $cmd = 'node ' . escapeshellarg($root . '/scripts/bhulekh_fetch.mjs') . ' --inspect 2>&1';
    echo "Running: {$cmd}\n";
    exec($cmd, $outLines, $code);
    echo implode("\n", $outLines) . "\n";
    exit($code);
}

// ---------- Fetch one job ----------
$jobOpt = $opt('job');
if ($jobOpt !== null && $jobOpt !== true) {
    $jobId = (int)$jobOpt;
    $job = $svc->getJob($jobId);
    if ($job === null) {
        fwrite(STDERR, "Job {$jobId} not found.\n");
        exit(1);
    }
    $nodeScript = $root . '/scripts/bhulekh_fetch.mjs';
    if (!$has('live')) {
        echo "DRY-RUN job {$jobId}: Gata {$job['gata_number']} | {$job['district']}/{$job['tehsil']}/{$job['village']} | fasli="
            . ($job['fasli_year'] ?: '(portal default)') . "\n";
        echo "Steps: headed Playwright -> portal dropdowns (district/tehsil/village) -> gata -> operator captcha -> khatauni extract -> ingest as parsed (unverified).\n";
        echo "Command that would run: node {$nodeScript} <config.json>\n";
        echo "Run with --live when operator ready to give captcha.\n";
        exit(0);
    }

    if (in_array((string)$job['status'], ['succeeded', 'failed', 'cancelled', 'running'], true) && !$has('force')) {
        fwrite(STDERR, "Job {$jobId} pehle se '{$job['status']}' hai — dobara chalane ke liye --force lagao (nayi job queue karna zyada sahi hai).\n");
        exit(1);
    }

    $svc->updateJob($jobId, 'running');
    $config = [
        'job_id' => $jobId,
        'record_id' => (int)($job['record_id'] ?? 0),
        'colony_id' => (int)($job['colony_id'] ?? 0),
        'district' => (string)$job['district'],
        'tehsil' => (string)$job['tehsil'],
        'village' => (string)$job['village'],
        'gata_number' => (string)$job['gata_number'],
        'fasli_year' => (string)($job['fasli_year'] ?? ''),
        'output_dir' => str_replace('\\', '/', $outDir),
        'selectors_path' => str_replace('\\', '/', $root . '/scripts/bhulekh_selectors.json'),
        'portal_url' => getenv('BHULEKH_URL') ?: 'https://upbhulekh.gov.in/',
    ];
    $configPath = $outDir . '/job' . $jobId . '_config.json';
    file_put_contents($configPath, json_encode($config, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));

    $cmd = 'node ' . escapeshellarg($nodeScript) . ' ' . escapeshellarg($configPath) . ' 2>&1';
    exec($cmd, $outLines, $code);
    $resultLine = '';
    foreach ($outLines as $line) {
        $t = trim((string)$line);
        if (str_starts_with($t, '{')) {
            $resultLine = $t; // last JSON line wins
        }
    }
    $result = $resultLine !== '' ? json_decode($resultLine, true) : null;
    if (!is_array($result)) {
        $msg = 'Node worker output parse nahi hua (exit ' . $code . '). Pehle --inspect chalao / Playwright browser install check karo.';
        $svc->updateJob($jobId, 'failed', $msg);
        $failRecord($job, $msg);
        fwrite(STDERR, $msg . "\n");
        exit(1);
    }
    $evidence = isset($result['evidence_path']) ? (string)$result['evidence_path'] : null;
    $outputJson = isset($result['output_json_path']) ? (string)$result['output_json_path'] : null;
    if (!empty($result['ok'])) {
        $recordId = (int)($job['record_id'] ?? 0);
        if ($recordId <= 0) {
            $msg = 'Job par record_id missing hai — data discard nahi hoga, job failed mark hai. Desk se nayi job banao.';
            $svc->updateJob($jobId, 'failed', $msg, $evidence, $outputJson);
            fwrite(STDERR, $msg . "\n");
            exit(1);
        }
        $parsed = isset($result['parsed']) && is_array($result['parsed']) ? $result['parsed'] : [];
        $parsed['raw'] = $result;
        try {
            $svc->ingestParsed($recordId, $parsed, $evidence, 'bhulekh_auto');
        } catch (\Throwable $e) {
            $msg = 'Ingest fail: ' . $e->getMessage();
            $svc->updateJob($jobId, 'failed', $msg, $evidence, $outputJson);
            $failRecord($job, $msg);
            fwrite(STDERR, $msg . "\n");
            exit(1);
        }
        $svc->updateJob($jobId, 'succeeded', null, $evidence, $outputJson);
        echo "JOB {$jobId} SUCCEEDED — record {$recordId} status=parsed (desk me check karke Verify karo)\n";
        exit(0);
    }
    $errKind = (string)($result['error'] ?? 'portal_error');
    $msg = (string)($result['message'] ?? $errKind);
    if ($errKind === 'awaiting_captcha') {
        $svc->updateJob($jobId, 'awaiting_captcha', $msg, $evidence, $outputJson);
        $st = $pdo->prepare("UPDATE bhulekh_records SET fetch_status = 'awaiting_captcha', last_error = ? WHERE id = ? AND tenant_id = ?");
        $st->execute([$msg, (int)($job['record_id'] ?? 0), (int)($job['tenant_id'] ?? 1)]);
        echo "JOB {$jobId} AWAITING_CAPTCHA — {$msg}\n";
        exit(2);
    }
    $svc->updateJob($jobId, 'failed', $msg, $evidence, $outputJson);
    $failRecord($job, $msg);
    fwrite(STDERR, "JOB {$jobId} FAILED — {$msg}\n");
    exit(1);
}

// ---------- Watch: agent keeps working through the queue ----------
if ($has('watch')) {
    $maxOpt = $opt('max');
    $max = ($maxOpt !== null && $maxOpt !== true) ? max(1, (int)$maxOpt) : 10;
    $sleepOpt = $opt('sleep');
    $sleepSec = ($sleepOpt !== null && $sleepOpt !== true) ? max(0, (int)$sleepOpt) : 20;
    $tenantArg = ($tenantOpt !== null && $tenantOpt !== true) ? ' --tenant=' . (int)$tenantOpt : '';
    for ($i = 1; $i <= $max; $i++) {
        $next = null;
        foreach ($svc->listJobs(50) as $j) {
            if (($j['status'] ?? '') === 'queued') {
                $next = $j;
                break;
            }
        }
        if ($next === null) {
            echo "Watch: koi queued job nahi hai — ruk raha hoon. (Manual upload desk se kabhi bhi ho sakta hai.)\n";
            exit(0);
        }
        echo "Watch {$i}/{$max}: job #{$next['id']} Gata {$next['gata_number']} ({$next['village']}) fetch kar raha hoon...\n";
        $cmd = escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg(__FILE__)
            . ' --job=' . (int)$next['id'] . ' --live' . $tenantArg . ' 2>&1';
        $subLines = [];
        $subCode = 0;
        exec($cmd, $subLines, $subCode);
        echo implode("\n", $subLines) . "\n";
        if ($subCode === 2) {
            echo "Watch: captcha operator ka wait hai — yahan ruk raha hoon. Captcha dekar naya job queue karo ya --force se dobara chalao.\n";
            exit(2);
        }
        if ($i < $max) {
            sleep($sleepSec);
        }
    }
    echo "Watch: max {$max} jobs process ho gaye.\n";
    exit(0);
}

// ---------- Default: dry-run list ----------
$jobs = $svc->listJobs(25);
$queued = array_filter($jobs, static fn($j) => ($j['status'] ?? '') === 'queued');
echo "Bhulekh worker DRY-RUN (koi write/browser nahi). Queued jobs dikh rahe hain top-25 me se: " . count($queued) . "\n";
foreach ($jobs as $j) {
    echo " job #{$j['id']} status={$j['status']} Gata {$j['gata_number']} {$j['village']} ({$j['district']}/{$j['tehsil']})\n";
}
echo "Fetch chalane ke liye: php scripts/bhulekh_worker.php --job=<id> --live\n";
echo "Pehli baar portal dekhne ke liye: php scripts/bhulekh_worker.php --inspect\n";
