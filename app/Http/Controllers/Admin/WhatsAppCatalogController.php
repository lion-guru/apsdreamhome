<?php

namespace App\Http\Controllers\Admin;

use App\Services\Communication\WhatsAppService;

/**
 * Admin UI to compose Meta WhatsApp Multi-Product (product_list) and
 * Interactive Carousel messages from real active plots.
 *
 * Security: dry-run by default (SECURITY.md rule 8); live dispatch requires
 * an explicit live_send=1 post AND configured Meta credentials.
 */
class WhatsAppCatalogController extends AdminController
{
    private $whatsapp;

    public function __construct()
    {
        parent::__construct();
        $this->whatsapp = new WhatsAppService();
    }

    public function index()
    {
        $this->requireAdmin();
        [$twSql, $twParams] = $this->tenantWhere();

        $plots = [];
        $leads = [];
        try {
            $plots = $this->db->fetchAll(
                "SELECT p.id, p.plot_number, p.plot_code, p.area_sqft, p.total_price, c.name AS colony_name
                 FROM plots p LEFT JOIN colonies c ON c.id = p.colony_id
                 WHERE p.status = 'available' AND p.is_active = 1 AND p.deleted_at IS NULL AND 1=1{$twSql}
                 ORDER BY c.name ASC, p.plot_number ASC LIMIT 100",
                $twParams
            ) ?: [];
        } catch (\Throwable $e) {
            error_log('[WhatsAppCatalog] plots load failed: ' . $e->getMessage());
        }
        try {
            $leads = $this->db->fetchAll(
                "SELECT id, name, phone, whatsapp_number FROM leads WHERE 1=1{$twSql} ORDER BY id DESC LIMIT 100",
                $twParams
            ) ?: [];
        } catch (\Throwable $e) {
            error_log('[WhatsAppCatalog] leads load failed: ' . $e->getMessage());
        }

        return $this->render('admin/whatsapp/catalog_send', [
            'page_title' => 'WhatsApp Catalog & Carousel Sender',
            'plots' => $plots,
            'leads' => $leads,
            'catalog_id' => $this->whatsapp->getCatalogId(),
            'api_version' => $this->whatsapp->getApiVersion(),
            'configured' => $this->whatsapp->isConfigured(),
            'csrf_token' => $this->getCsrfToken(),
        ]);
    }

    public function send()
    {
        $this->requireAdmin();
        $this->validateCsrfOrFail();
        header('Content-Type: application/json');

        $phone = preg_replace('/[^0-9]/', '', (string)($_POST['phone'] ?? ''));
        if (strlen($phone) === 10) {
            $phone = '91' . $phone;
        }
        if (strlen($phone) < 11 || strlen($phone) > 15) {
            echo json_encode(['success' => false, 'error' => 'Valid 10-digit phone number required']);
            exit;
        }

        $mode = (string)($_POST['mode'] ?? 'product_list');
        if (!in_array($mode, ['product', 'product_list', 'carousel'], true)) {
            echo json_encode(['success' => false, 'error' => 'Invalid message mode']);
            exit;
        }
        $rawIds = $_POST['plot_ids'] ?? [];
        $ids = is_array($rawIds) ? array_values(array_filter(array_map('intval', $rawIds), static function (int $v): bool {
            return $v > 0;
        })) : [];
        if (!$ids) {
            echo json_encode(['success' => false, 'error' => 'Select at least one active plot']);
            exit;
        }
        $items = $this->whatsapp->buildCatalogItemsFromPlots($ids);
        if (!$items) {
            echo json_encode(['success' => false, 'error' => 'No active available plots found for selection']);
            exit;
        }

        $catalogId = trim((string)($_POST['catalog_id'] ?? '')) ?: $this->whatsapp->getCatalogId();
        $header = trim((string)($_POST['header'] ?? 'APS Dream Home — Available Plots'));
        $body = trim((string)($_POST['body'] ?? 'Explore our available plots and current pricing.'));
        $button = trim((string)($_POST['button'] ?? 'View Plots')) ?: 'View Plots';
        $templateName = trim((string)($_POST['template_name'] ?? 'carousel')) ?: 'carousel';

        if ($mode === 'product') {
            $payload = $this->whatsapp->buildSingleProductPayload($phone, $catalogId, $items[0]['product_retailer_id'], $body);
        } elseif ($mode === 'product_list') {
            $sections = $this->whatsapp->catalogItemsToProductSections($items);
            $payload = $this->whatsapp->buildProductListPayload($phone, $header, $body, $button, $sections, $catalogId);
        } else {
            $payload = $this->whatsapp->buildCarouselTemplatePayload($phone, $body, $this->whatsapp->catalogItemsToCarouselCards($items), $templateName);
        }

        $live = ($_POST['live_send'] ?? '') === '1';
        if (!$live) {
            echo json_encode([
                'success' => true,
                'dry_run' => true,
                'mode' => $mode,
                'item_count' => count($items),
                'payload' => $payload,
            ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            exit;
        }

        if (!$this->whatsapp->isConfigured()) {
            echo json_encode(['success' => false, 'error' => 'WhatsApp Cloud API credentials are not configured']);
            exit;
        }
        if ($mode !== 'carousel' && $catalogId === '') {
            echo json_encode(['success' => false, 'error' => 'WHATSAPP_CATALOG_ID is required for catalog messages']);
            exit;
        }

        if ($mode === 'product') {
            $result = $this->whatsapp->sendProductMessage($phone, $catalogId, $items[0]['product_retailer_id'], $body);
        } elseif ($mode === 'product_list') {
            $result = $this->whatsapp->sendMultiProductMessage($phone, $header, $body, $button, $this->whatsapp->catalogItemsToProductSections($items), $catalogId);
        } else {
            $result = $this->whatsapp->sendCarouselMessage($phone, $body, $this->whatsapp->catalogItemsToCarouselCards($items), $templateName);
        }

        echo json_encode(array_merge(['success' => (bool)($result['success'] ?? false), 'dry_run' => false, 'mode' => $mode, 'item_count' => count($items)], $result));
        exit;
    }
}
