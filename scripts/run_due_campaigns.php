<?php
/**
 * Run due marketing campaigns (auto-launch).
 * Safe by default: DRY-RUN (no sends). Use --execute to actually send.
 *
 * Usage:
 *   php scripts/run_due_campaigns.php          # dry-run
 *   php scripts/run_due_campaigns.php --execute
 */

declare(strict_types=1);

require_once __DIR__ . '/../app/bootstrap.php';

$execute = in_array('--execute', $argv ?? [], true);
$pdo = \App\Core\App::database()->getPdo();
$service = new \App\Services\Campaign\CampaignService($pdo);

$stmt = $pdo->query("SELECT id, name, type, status, scheduled_at, target_filters FROM marketing_campaigns WHERE status = 'scheduled' AND scheduled_at IS NOT NULL AND scheduled_at <= NOW() ORDER BY scheduled_at ASC LIMIT 100");
$rows = $stmt ? $stmt->fetchAll(PDO::FETCH_ASSOC) : [];

$due = [];
foreach ($rows as $row) {
    $filters = json_decode((string)($row['target_filters'] ?? '{}'), true);
    $settings = is_array($filters['settings'] ?? null) ? $filters['settings'] : [];
    $auto = !empty($settings['auto_launch']);
    if ($auto) {
        $due[] = $row;
    }
}

echo "due_campaigns=" . count($due) . " execute=" . ($execute ? 'yes' : 'no') . PHP_EOL;
foreach ($due as $c) {
    echo "- #{$c['id']} [{$c['type']}] {$c['name']} scheduled_at={$c['scheduled_at']}" . PHP_EOL;
}

if (!$execute) {
    echo "DRY RUN: no campaigns sent. Re-run with --execute to send due auto-launch campaigns." . PHP_EOL;
    exit(0);
}

foreach ($due as $c) {
    $id = (int)$c['id'];
    echo "SENDING #{$id}..." . PHP_EOL;
    $result = $service->sendCampaign($id);
    $stats = $result['stats'] ?? [];
    echo "RESULT #{$id} ok=" . (!empty($result['ok']) ? '1' : '0')
        . " delivered=" . (int)($stats['delivered'] ?? 0)
        . " failed=" . (int)($stats['failed'] ?? 0)
        . " unsubscribed=" . (int)($stats['unsubscribed'] ?? 0)
        . PHP_EOL;
}
