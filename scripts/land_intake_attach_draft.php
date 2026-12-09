<?php
/**
 * Land intake draft attacher (Phase 1) — agent-assisted extraction path.
 *
 * Usage:
 *   php scripts/land_intake_attach_draft.php --job=12 --file=draft.json            Dry-run: validate + cross-check, NO writes
 *   php scripts/land_intake_attach_draft.php --job=12 --file=draft.json --live     Attach draft to the job (status=completed)
 *   php scripts/land_intake_attach_draft.php --job=12 --file=draft.json --tenant=1 Explicit tenant (CLI default 1)
 *
 * Draft JSON shape: see LandDocumentIntakeService::validateDraft()
 * (kind payment_register entries[] / khatauni fields). This script never
 * applies money rows — apply hota hai sirf admin desk se (Approve & Apply).
 */
require_once __DIR__ . '/../config/bootstrap.php';

use App\Core\Database\Database;
use App\Services\Land\LandDocumentIntakeService;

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

$jobId = (int)($opt('job') ?? 0);
$file = $opt('file');
if ($opt('job') === true || $opt('tenant') === true || $jobId <= 0 || $file === null || $file === true || !is_file((string)$file)) {
    fwrite(STDERR, "Usage: php scripts/land_intake_attach_draft.php --job=ID --file=draft.json [--live] [--tenant=1]\n");
    exit(1);
}
if ((int)filesize((string)$file) > 256 * 1024) {
    fwrite(STDERR, "Draft file 256 KB se badi hai.\n");
    exit(1);
}
$raw = (string)file_get_contents((string)$file);
$draft = json_decode($raw, true);
if (!is_array($draft)) {
    fwrite(STDERR, "Draft JSON padh nahi paya: " . json_last_error_msg() . "\n");
    exit(1);
}

$pdo = Database::getInstance()->getPdo();
if ($pdo === null) {
    fwrite(STDERR, "DB connection unavailable.\n");
    exit(1);
}
$svc = new LandDocumentIntakeService($pdo);
$tenantOpt = $opt('tenant');
if ($tenantOpt !== null && $tenantOpt !== true) {
    $svc->useTenant((int)$tenantOpt);
}

$job = $svc->getJob($jobId);
if ($job === null) {
    fwrite(STDERR, "Intake job #{$jobId} nahi mili (galat id ya tenant).\n");
    exit(1);
}

$errors = $svc->validateDraft($draft);
$issues = $svc->crossCheck($job, $draft);
echo "Job #{$jobId} status=" . (string)$job['status'] . " file=" . (string)$job['original_filename'] . "\n";
if ($errors !== []) {
    echo "VALIDATE ERRORS:\n";
    foreach ($errors as $e) {
        echo "  - {$e}\n";
    }
}
if ($issues !== []) {
    echo "CROSS-CHECK:\n";
    foreach ($issues as $it) {
        echo "  [" . (string)$it['level'] . "/" . (string)$it['code'] . "] " . (string)$it['message']
            . (!empty($it['entry_id']) ? " (entry: " . (string)$it['entry_id'] . ")" : "") . "\n";
    }
} else {
    echo "CROSS-CHECK: koi warning/sawal nahi.\n";
}
$blockers = array_filter($issues, static fn($i) => ($i['level'] ?? '') === 'E');

if (!$has('live')) {
    echo $errors === [] && $blockers === []
        ? "DRY-RUN OK (koi write nahi). Attach karne ke liye --live lagao.\n"
        : "DRY-RUN: upar errors/blockers hain — pehle draft theek karo.\n";
    exit($errors === [] && $blockers === [] ? 0 : 1);
}
if ($errors !== [] || $blockers !== []) {
    fwrite(STDERR, "Attach ruka: draft me errors/blockers hain (upar dekho).\n");
    exit(1);
}
try {
    $r = $svc->attachDraft($jobId, $draft, 'agent_cli');
    echo "ATTACHED job #{$jobId} (status=completed). Ab desk par review karke Approve & Apply dabao.\n";
    exit(0);
} catch (\Throwable $e) {
    fwrite(STDERR, "Attach fail: " . $e->getMessage() . "\n");
    exit(1);
}
