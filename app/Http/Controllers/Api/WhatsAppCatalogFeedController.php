<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\BaseController;

/**
 * Meta Commerce Manager product feed for active APS plots/properties.
 *
 * GET /api/whatsapp/catalog-feed[?format=xml|json|csv]
 * Public read-only (Meta Commerce Manager fetches it without a session).
 * Every field is escaped; no RERA/legal claims or invented statistics.
 */
class WhatsAppCatalogFeedController extends BaseController
{
    public function feed()
    {
        $format = strtolower(trim((string)($_GET['format'] ?? 'xml')));
        if (!in_array($format, ['xml', 'json', 'csv'], true)) {
            $format = 'xml';
        }

        $tid = method_exists($this, 'tenantId') ? (int)$this->tenantId() : 0;
        $refresh = ($_GET['refresh'] ?? '') === '1';
        $cacheFile = sys_get_temp_dir() . '/aps_wa_feed_' . md5($tid . '|' . BASE_URL) . '.json';
        $cached = null;
        if (!$refresh && is_file($cacheFile) && (time() - (int)filemtime($cacheFile)) < 120) {
            $cached = json_decode((string)@file_get_contents($cacheFile), true);
        }
        if (is_array($cached) && isset($cached['items']) && is_array($cached['items'])) {
            $items = $cached['items'];
        } else {
            $items = $this->activeItems();
            @file_put_contents($cacheFile, json_encode(['items' => $items]), LOCK_EX);
            @chmod($cacheFile, 0600);
        }
        $etag = '"' . hash('sha256', (string)json_encode($items)) . '"';
        if (trim((string)($_SERVER['HTTP_IF_NONE_MATCH'] ?? '')) === $etag) {
            http_response_code(304);
            exit;
        }
        header('ETag: ' . $etag);
        header('Cache-Control: public, max-age=300');

        if ($format === 'json') {
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(['products' => $items], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            exit;
        }
        if ($format === 'csv') {
            header('Content-Type: text/csv; charset=utf-8');
            header('Content-Disposition: attachment; filename="aps-whatsapp-catalog.csv"');
            $out = fopen('php://output', 'w');
            $cols = ['id', 'title', 'description', 'availability', 'condition', 'price', 'link', 'image_link', 'brand', 'product_retailer_id', 'colony', 'area_sqft'];
            fputcsv($out, $cols);
            foreach ($items as $item) {
                fputcsv($out, array_map(static function ($v) { return (string)$v; }, array_values(array_intersect_key($item, array_flip($cols)))));
            }
            fclose($out);
            exit;
        }

        header('Content-Type: application/xml; charset=utf-8');
        echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
        echo '<feed xmlns="http://www.w3.org/2005/Atom">' . "\n";
        foreach ($items as $item) {
            echo "  <entry>\n";
            foreach ($item as $key => $value) {
                echo '    <' . htmlspecialchars((string)$key, ENT_XML1 | ENT_QUOTES, 'UTF-8') . '>'
                    . htmlspecialchars((string)$value, ENT_XML1 | ENT_QUOTES, 'UTF-8')
                    . '</' . htmlspecialchars((string)$key, ENT_XML1 | ENT_QUOTES, 'UTF-8') . ">\n";
            }
            echo "  </entry>\n";
        }
        echo "</feed>\n";
        exit;
    }

    /**
     * @return list<array<string,string|float>>
     */
    private function activeItems(): array
    {
        $base = rtrim((string) BASE_URL, '/');
        $tid = method_exists($this, 'tenantId') ? (int)$this->tenantId() : 0;
        $tenantClause = $tid > 1 ? ' AND p.tenant_id = ?' : '';
        $params = $tid > 1 ? [$tid] : [];

        $items = [];
        try {
            $plots = $this->db->fetchAll(
                "SELECT p.id, p.plot_code, p.plot_number, p.area_sqft, p.total_price, p.image_path, p.description,
                        c.name AS colony_name, c.location
                 FROM plots p LEFT JOIN colonies c ON c.id = p.colony_id
                 WHERE p.status = 'available' AND p.is_active = 1 AND p.deleted_at IS NULL{$tenantClause}
                 ORDER BY p.id ASC LIMIT 500",
                $params
            ) ?: [];
            foreach ($plots as $p) {
                $id = (int)$p['id'];
                $retailerId = 'plot_' . $id;
                $img = trim((string)($p['image_path'] ?? ''));
                if ($img !== '' && strpos($img, 'http') !== 0) {
                    $img = $base . '/' . ltrim($img, '/');
                }
                $colony = trim((string)($p['colony_name'] ?? ''));
                $title = ($colony !== '' ? $colony . ' — ' : '') . 'Plot ' . trim((string)($p['plot_number'] ?? $p['plot_code'] ?? $id));
                $items[] = [
                    'id' => $retailerId,
                    'product_retailer_id' => $retailerId,
                    'title' => mb_substr($title, 0, 150),
                    'description' => mb_substr(trim((string)($p['description'] ?? '')), 0, 500),
                    'availability' => 'in stock',
                    'condition' => 'new',
                    'price' => number_format((float)($p['total_price'] ?? 0), 2, '.', '') . ' INR',
                    'link' => $base . '/plots/' . $id,
                    'image_link' => $img !== '' ? $img : $base . '/assets/images/placeholder-plot.jpg',
                    'brand' => 'APS Dream Home',
                    'colony' => $colony,
                    'area_sqft' => (float)($p['area_sqft'] ?? 0),
                ];
            }
        } catch (\Throwable $e) {
            error_log('[WhatsAppCatalogFeed] plots query failed: ' . $e->getMessage());
        }

        $propTenant = $tid > 1 ? ' AND tenant_id = ?' : '';
        try {
            $props = $this->db->fetchAll(
                "SELECT id, title, description, price, location, area_sqft
                 FROM properties WHERE status = 'active' AND deleted_at IS NULL{$propTenant}
                 ORDER BY id ASC LIMIT 200",
                $params
            ) ?: [];
            foreach ($props as $pr) {
                $id = (int)$pr['id'];
                $retailerId = 'property_' . $id;
                $items[] = [
                    'id' => $retailerId,
                    'product_retailer_id' => $retailerId,
                    'title' => mb_substr(trim((string)($pr['title'] ?? 'Property')), 0, 150),
                    'description' => mb_substr(trim((string)($pr['description'] ?? '')), 0, 500),
                    'availability' => 'in stock',
                    'condition' => 'new',
                    'price' => number_format((float)($pr['price'] ?? 0), 2, '.', '') . ' INR',
                    'link' => $base . '/properties/' . $id,
                    'image_link' => $base . '/assets/images/placeholder-plot.jpg',
                    'brand' => 'APS Dream Home',
                    'colony' => trim((string)($pr['location'] ?? '')),
                    'area_sqft' => (float)($pr['area_sqft'] ?? 0),
                ];
            }
        } catch (\Throwable $e) {
            error_log('[WhatsAppCatalogFeed] properties query failed: ' . $e->getMessage());
        }

        return $items;
    }
}
