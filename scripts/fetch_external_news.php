<?php
/**
 * External real-estate news ingestion (RSS -> news table).
 *
 * Usage:
 *   php scripts/fetch_external_news.php            # dry-run (default): list what would be added
 *   php scripts/fetch_external_news.php --execute  # write new items
 *
 * Honesty rules:
 *   - Only title + short summary + source attribution + link are stored;
 *     the full third-party article is NEVER copied into our DB.
 *   - Items are deduplicated by source_url (unique index in practice).
 *   - Every item keeps its source name/URL so readers can verify it.
 *
 * Sources:
 *   service_configs (group 'news', service 'external_sources',
 *   config_key 'feeds') may hold a JSON array of feed URLs. When it is
 *   absent the DEFAULT_FEEDS below are used.
 */
require_once __DIR__ . '/../config/bootstrap.php';

use App\Core\Database\Database;

const DEFAULT_FEEDS = [
    // Aggregated Indian real-estate headlines (works reliably, many outlets).
    'https://news.google.com/rss/search?q=%22real+estate%22+India&hl=en-IN&gl=IN&ceid=IN:en',
    // Times of India real-estate section feed.
    'https://timesofindia.indiatimes.com/rssfeeds/1898055.cms',
];

const RELEVANCE_PATTERN = '/\b(real estate|property|properties|housing|homes?|plots?|flats?|apartment|builders?|construction|rent(al|ing)?|registr(y|ation)|RERA|mortgage|home loan|land|residential|commercial|office space|warehous)/i';

function fetchFeed(string $url): ?string
{
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_TIMEOUT => 20,
        CURLOPT_USERAGENT => 'APS-DreamHome-NewsFetcher/1.0',
    ]);
    $body = curl_exec($ch);
    $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    if ($body === false || $code !== 200) {
        return null;
    }
    return (string) $body;
}

function stripTagsTrim(?string $html, int $max = 900): string
{
    $text = trim(preg_replace('/\s+/', ' ', strip_tags((string) $html)));
    return mb_substr($text, 0, $max);
}

$execute = in_array('--execute', $argv ?? [], true);
$db = Database::getInstance();

$feeds = DEFAULT_FEEDS;
try {
    $row = $db->fetchOne(
        "SELECT config_value FROM service_configs WHERE group_name = 'news' AND service_name = 'external_sources' AND config_key = 'feeds' LIMIT 1"
    );
    $decoded = isset($row['config_value']) ? json_decode((string) $row['config_value'], true) : null;
    if (is_array($decoded) && $decoded !== []) {
        $feeds = array_values(array_filter(array_map('strval', $decoded)));
    }
} catch (\Throwable $e) {
    error_log('fetch_external_news: feeds config unavailable: ' . $e->getMessage());
}

echo "External news ingestion " . ($execute ? "(EXECUTE)" : "(DRY-RUN)") . " - " . count($feeds) . " feed(s)\n";

$inserted = 0;
$skipped = 0;
$failedFeeds = 0;
foreach ($feeds as $feedUrl) {
    $xmlBody = fetchFeed($feedUrl);
    if ($xmlBody === null) {
        $failedFeeds++;
        echo "  FEED FAILED (network): $feedUrl\n";
        continue;
    }
    $xml = @simplexml_load_string($xmlBody);
    if ($xml === false || !isset($xml->channel->item)) {
        $failedFeeds++;
        echo "  FEED FAILED (not RSS): $feedUrl\n";
        continue;
    }
    $sourceName = trim((string) ($xml->channel->title ?? parse_url($feedUrl, PHP_URL_HOST)));
    foreach ($xml->channel->item as $item) {
        $title = stripTagsTrim((string) $item->title, 255);
        $link = trim((string) $item->link);
        $summary = stripTagsTrim((string) $item->description);
        $pubDate = trim((string) $item->pubDate);
        if ($title === '' || $link === '') {
            continue;
        }
        if (!preg_match(RELEVANCE_PATTERN, $title . ' ' . $summary)) {
            $skipped++;
            continue;
        }
        try {
            $exists = $db->fetchOne("SELECT id FROM news WHERE source_url = ? LIMIT 1", [$link]);
        } catch (\Throwable $e) {
            $exists = null;
        }
        if ($exists) {
            $skipped++;
            continue;
        }
        $date = $pubDate !== '' ? date('Y-m-d', strtotime($pubDate) ?: time()) : date('Y-m-d');
        if (!$execute) {
            echo "  WOULD ADD: [$sourceName] $title\n";
            $inserted++;
            continue;
        }
        try {
            $db->query(
                "INSERT INTO news (tenant_id, title, category, date, summary, content, status, featured, source_name, source_url, published_at, created_at, updated_at)
                 VALUES (1, ?, 'Market Trends', ?, ?, ?, 'published', 0, ?, ?, NOW(), NOW(), NOW())",
                [$title, $date, $summary, $summary, mb_substr($sourceName, 0, 150), mb_substr($link, 0, 500)]
            );
            $inserted++;
            echo "  ADDED: $title\n";
        } catch (\Throwable $e) {
            // Unique source_url race or any insert failure: skip honestly.
            $skipped++;
            echo "  SKIP (insert failed): $title - " . $e->getMessage() . "\n";
        }
    }
}

echo "\nSummary: " . ($execute ? "inserted=$inserted" : "would_insert=$inserted") . " skipped=$skipped failed_feeds=$failedFeeds\n";
if (!$execute) {
    echo "Dry-run only. Re-run with --execute to write.\n";
}
