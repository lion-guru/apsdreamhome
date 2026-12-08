<?php
/**
 * cron_social_content.php — daily AI social-content draft generator.
 *
 * Builds drafts from REAL signals (colony availability, latest site photo)
 * via the free AI engines and stores them as social_media_posts rows in
 * 'draft' status for admin approval at /admin/social-media/content.
 * Nothing is published from here. Dry-run is the default (runner task 55
 * passes --dry-run unless the runner gets --live, which forwards --live).
 *
 * Usage: php scripts/cron_social_content.php [--dry-run|--live] [--limit=3]
 */
require_once dirname(__DIR__) . '/config/bootstrap_cli.php';

$live = in_array('--live', $argv ?? [], true);
$dryRun = !$live;
$limit = 3;
foreach ($argv ?? [] as $arg) {
    if (str_starts_with($arg, '--limit=')) {
        $limit = max(1, min(6, (int) substr($arg, 8)));
    }
}

$svc = new \App\Services\SocialMediaService();
$result = $svc->generateDrafts($limit, $dryRun);

echo 'social content (' . ($dryRun ? 'dry-run' : 'live') . '): engine=' . ($result['engine'] ?? 'none')
    . ' created=' . (int) ($result['created'] ?? 0) . PHP_EOL;
if (!empty($result['reason'])) {
    echo 'reason: ' . $result['reason'] . PHP_EOL;
}
if ($dryRun && !empty($result['preview'])) {
    foreach ($result['preview'] as $post) {
        echo '- [' . $post['platform'] . '] ' . mb_strimwidth($post['body'], 0, 120, '...') . PHP_EOL;
    }
    echo "dry-run: no rows written (pass --live to create drafts)\n";
}
exit(0);
