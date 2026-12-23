<?php

namespace App\Services\Communication;

use App\Core\Database;
use App\Core\Security;
use App\Traits\ServiceTenantTrait;

/**
 * WhatsApp Business API Integration
 * Official WhatsApp Business Platform
 */
class WhatsAppService
{
    use ServiceTenantTrait;
    private $accessToken;
    private $phoneNumberId;
    private $webhookVerifyToken;
    private $catalogId;
    private $appSecret;
    private $apiVersion = 'v21.0';
    private $baseUrl = 'https://graph.facebook.com';

    public function __construct(array $config = [])
    {
        $this->accessToken = $config['access_token'] ?? $_ENV['WHATSAPP_ACCESS_TOKEN'] ?? (getenv('WHATSAPP_ACCESS_TOKEN') ?: '');
        $this->phoneNumberId = $config['phone_number_id'] ?? $_ENV['WHATSAPP_PHONE_NUMBER_ID'] ?? (getenv('WHATSAPP_PHONE_NUMBER_ID') ?: '');
        $this->webhookVerifyToken = $config['verify_token']
            ?? $_ENV['WHATSAPP_WEBHOOK_VERIFY_TOKEN']
            ?? (getenv('WHATSAPP_WEBHOOK_VERIFY_TOKEN') ?: ($_ENV['WHATSAPP_VERIFY_TOKEN'] ?? (getenv('WHATSAPP_VERIFY_TOKEN') ?: '')));
        $this->catalogId = $config['catalog_id'] ?? $_ENV['WHATSAPP_CATALOG_ID'] ?? (getenv('WHATSAPP_CATALOG_ID') ?: '');
        $this->appSecret = $config['app_secret'] ?? $_ENV['WHATSAPP_APP_SECRET'] ?? (getenv('WHATSAPP_APP_SECRET') ?: '');
        $requestedVersion = $config['api_version'] ?? $_ENV['WHATSAPP_API_VERSION'] ?? (getenv('WHATSAPP_API_VERSION') ?: 'v21.0');
        $this->apiVersion = preg_match('/^v\d+\.\d+$/', (string)$requestedVersion) ? (string)$requestedVersion : 'v21.0';

        // DB-settings fallback (aligned with WhatsAppSenderService):
        // credentials pasted in WhatsApp Settings live in site_settings.
        // Precedence: explicit $config > DB settings > env. (SenderService
        // resolves DB > env the same way, so a token rotated via the
        // Settings page is picked up by every path.) Rows are cached
        // per-process so repeated instantiation does not re-query.
        $cfgToken = !empty($config['access_token'] ?? null);
        $cfgPhone = !empty($config['phone_number_id'] ?? null);
        $cfgVerify = !empty($config['verify_token'] ?? null);
        $cfgCatalog = !empty($config['catalog_id'] ?? null);
        $cfgVersion = !empty($config['api_version'] ?? null);
        $cfgSecret = !empty($config['app_secret'] ?? null);
        if (!$cfgToken || !$cfgPhone || !$cfgVerify || !$cfgCatalog || !$cfgVersion || !$cfgSecret) {
            static $cachedRows = null;
            if ($cachedRows === null) {
                try {
                    $cachedRows = Database::getInstance()->fetchAll(
                        "SELECT setting_key, setting_value FROM site_settings WHERE setting_key IN ('whatsapp_access_token', 'whatsapp_phone_number_id', 'whatsapp_webhook_verify_token', 'whatsapp_catalog_id', 'whatsapp_api_version', 'whatsapp_app_secret')"
                    ) ?: [];
                } catch (\Throwable $e) {
                    $cachedRows = [];
                }
            }
            foreach ($cachedRows as $row) {
                $val = trim((string) ($row['setting_value'] ?? ''));
                if ($val === '') {
                    continue;
                }
                if ($row['setting_key'] === 'whatsapp_access_token' && !$cfgToken) {
                    $this->accessToken = $val;
                } elseif ($row['setting_key'] === 'whatsapp_phone_number_id' && !$cfgPhone) {
                    $this->phoneNumberId = $val;
                } elseif ($row['setting_key'] === 'whatsapp_webhook_verify_token' && !$cfgVerify) {
                    $this->webhookVerifyToken = $val;
                } elseif ($row['setting_key'] === 'whatsapp_catalog_id' && !$cfgCatalog) {
                    $this->catalogId = $val;
                } elseif ($row['setting_key'] === 'whatsapp_api_version' && !$cfgVersion && preg_match('/^v\d+\.\d+$/', $val)) {
                    $this->apiVersion = $val;
                } elseif ($row['setting_key'] === 'whatsapp_app_secret' && !$cfgSecret) {
                    $this->appSecret = $val;
                }
            }
        }
    }

    public function getApiVersion(): string
    {
        return $this->apiVersion;
    }

    public function getCatalogId(): string
    {
        return $this->catalogId;
    }

    public function hasWebhookSecret(): bool
    {
        return trim($this->appSecret) !== '';
    }

    /**
     * Verify Meta's X-Hub-Signature-256 header (HMAC-SHA256 of raw body).
     * When no app secret is configured yet, allow through for legacy/test
     * deployments so existing webhook wiring keeps working.
     */
    public function verifyWebhookSignature(string $rawBody, ?string $signatureHeader): bool
    {
        $secret = trim($this->appSecret);
        if ($secret === '') {
            return true;
        }
        $expected = 'sha256=' . hash_hmac('sha256', $rawBody, $secret);
        return hash_equals($expected, trim((string)$signatureHeader));
    }

    /**
     * Check if service is configured
     */
    public function isConfigured(): bool
    {
        return !empty($this->accessToken) && !empty($this->phoneNumberId);
    }

    /**
     * Send text message
     */
    public function sendTextMessage(string $to, string $message): array
    {
        if (!$this->isConfigured()) {
            return ['success' => false, 'error' => 'WhatsApp not configured'];
        }

        $to = $this->formatPhoneNumber($to);

        $data = [
            'messaging_product' => 'whatsapp',
            'recipient_type' => 'individual',
            'to' => $to,
            'type' => 'text',
            'text' => [
                'preview_url' => false,
                'body' => $message
            ]
        ];

        return $this->sendRequest($data);
    }

    /**
     * Send template message
     */
    public function sendTemplateMessage(string $to, string $templateName, array $components = [], string $language = 'en'): array
    {
        if (!$this->isConfigured()) {
            return ['success' => false, 'error' => 'WhatsApp not configured'];
        }

        $to = $this->formatPhoneNumber($to);

        $data = [
            'messaging_product' => 'whatsapp',
            'recipient_type' => 'individual',
            'to' => $to,
            'type' => 'template',
            'template' => [
                'name' => $templateName,
                'language' => [
                    'code' => $language
                ],
                'components' => $components
            ]
        ];

        return $this->sendRequest($data);
    }

    /**
     * Send interactive message with buttons
     */
    public function sendInteractiveMessage(string $to, string $bodyText, array $buttons): array
    {
        if (!$this->isConfigured()) {
            return ['success' => false, 'error' => 'WhatsApp not configured'];
        }

        $to = $this->formatPhoneNumber($to);

        $data = [
            'messaging_product' => 'whatsapp',
            'recipient_type' => 'individual',
            'to' => $to,
            'type' => 'interactive',
            'interactive' => [
                'type' => 'button',
                'body' => [
                    'text' => $bodyText
                ],
                'action' => [
                    'buttons' => array_map(function ($btn, $index) {
                        return [
                            'type' => 'reply',
                            'reply' => [
                                'id' => $btn['id'] ?? 'btn_' . $index,
                                'title' => $btn['title']
                            ]
                        ];
                    }, $buttons, array_keys($buttons))
                ]
            ]
        ];

        return $this->sendRequest($data);
    }

    /**
     * Send list message
     */
    public function sendListMessage(string $to, string $bodyText, string $buttonText, array $sections): array
    {
        if (!$this->isConfigured()) {
            return ['success' => false, 'error' => 'WhatsApp not configured'];
        }

        $to = $this->formatPhoneNumber($to);

        $data = [
            'messaging_product' => 'whatsapp',
            'recipient_type' => 'individual',
            'to' => $to,
            'type' => 'interactive',
            'interactive' => [
                'type' => 'list',
                'body' => [
                    'text' => $bodyText
                ],
                'action' => [
                    'button' => $buttonText,
                    'sections' => $sections
                ]
            ]
        ];

        return $this->sendRequest($data);
    }

    /**
     * Send image message
     */
    public function sendImageMessage(string $to, string $imageUrl, string $caption = null): array
    {
        if (!$this->isConfigured()) {
            return ['success' => false, 'error' => 'WhatsApp not configured'];
        }

        $to = $this->formatPhoneNumber($to);

        $data = [
            'messaging_product' => 'whatsapp',
            'recipient_type' => 'individual',
            'to' => $to,
            'type' => 'image',
            'image' => [
                'link' => $imageUrl
            ]
        ];

        if ($caption) {
            $data['image']['caption'] = $caption;
        }

        return $this->sendRequest($data);
    }

    /**
     * Send document message
     */
    public function sendDocumentMessage(string $to, string $documentUrl, string $filename, string $caption = null): array
    {
        if (!$this->isConfigured()) {
            return ['success' => false, 'error' => 'WhatsApp not configured'];
        }

        $to = $this->formatPhoneNumber($to);

        $data = [
            'messaging_product' => 'whatsapp',
            'recipient_type' => 'individual',
            'to' => $to,
            'type' => 'document',
            'document' => [
                'link' => $documentUrl,
                'filename' => $filename
            ]
        ];

        if ($caption) {
            $data['document']['caption'] = $caption;
        }

        return $this->sendRequest($data);
    }

    /**
     * Send property listing message
     */
    public function sendPropertyListing(string $to, array $property): array
    {
        $message = "🏠 *{$property['title']}*\n\n";
        $message .= "📍 Location: {$property['location']}\n";
        $message .= "💰 Price: ₹" . number_format($property['price']) . "\n";
        $message .= "📐 Area: {$property['area']} sq.ft\n";
        $message .= "🛏️ Bedrooms: {$property['bedrooms']}\n";
        $message .= "🚿 Bathrooms: {$property['bathrooms']}\n\n";
        $message .= "📝 {$property['description']}\n\n";
        $message .= "📞 Contact us for more details!";

        if (!empty($property['images'][0])) {
            return $this->sendImageMessage($to, $property['images'][0], $message);
        }

        return $this->sendTextMessage($to, $message);
    }

    /**
     * Send booking confirmation
     */
    public function sendBookingConfirmation(string $to, array $booking): array
    {
        return $this->sendTemplateMessage($to, 'booking_confirmation', [
            [
                'type' => 'body',
                'parameters' => [
                    ['type' => 'text', 'text' => $booking['customer_name']],
                    ['type' => 'text', 'text' => $booking['property_title']],
                    ['type' => 'text', 'text' => $booking['booking_date']],
                    ['type' => 'text', 'text' => $booking['booking_time']]
                ]
            ]
        ]);
    }

    /**
     * Send payment reminder
     */
    public function sendPaymentReminder(string $to, array $payment): array
    {
        return $this->sendTemplateMessage($to, 'payment_reminder', [
            [
                'type' => 'body',
                'parameters' => [
                    ['type' => 'text', 'text' => $payment['customer_name']],
                    ['type' => 'text', 'text' => '₹' . number_format($payment['amount'])],
                    ['type' => 'text', 'text' => $payment['due_date']]
                ]
            ]
        ]);
    }

    /**
     * Send lead follow-up
     */
    public function sendLeadFollowUp(string $to, string $customerName, string $agentName): array
    {
        return $this->sendTemplateMessage($to, 'lead_followup', [
            [
                'type' => 'body',
                'parameters' => [
                    ['type' => 'text', 'text' => $customerName],
                    ['type' => 'text', 'text' => $agentName]
                ]
            ]
        ]);
    }

    /**
     * Build a Meta single-product interactive payload (dry-run safe).
     */
    public function buildSingleProductPayload(string $to, string $catalogId, string $productRetailerId, string $bodyText = ''): array
    {
        return [
            'messaging_product' => 'whatsapp',
            'recipient_type' => 'individual',
            'to' => $this->formatPhoneNumber($to),
            'type' => 'interactive',
            'interactive' => [
                'type' => 'product',
                'body' => ['text' => $bodyText !== '' ? $bodyText : 'View plot details'],
                'action' => [
                    'catalog_id' => $catalogId,
                    'product_retailer_id' => $productRetailerId,
                ],
            ],
        ];
    }

    /**
     * Send a single catalog product message.
     */
    public function sendProductMessage(string $to, string $catalogId, string $productRetailerId, string $bodyText = ''): array
    {
        if (!$this->isConfigured()) {
            return ['success' => false, 'error' => 'WhatsApp not configured'];
        }
        return $this->sendRequest($this->buildSingleProductPayload($to, $catalogId, $productRetailerId, $bodyText));
    }

    /**
     * Build a Meta Multi-Product Message (product_list) payload (dry-run safe).
     * Meta limits: 10 sections, 30 product items total.
     */
    public function buildProductListPayload(
        string $to,
        string $headerText,
        string $bodyText,
        string $buttonText,
        array $sections,
        ?string $catalogId = null
    ): array {
        $catalog = trim((string)($catalogId ?: $this->catalogId));
        $cleanSections = [];
        $totalItems = 0;
        foreach (array_slice($sections, 0, 10) as $section) {
            $items = [];
            foreach (($section['product_items'] ?? []) as $item) {
                if ($totalItems >= 30) {
                    break 2;
                }
                $retailerId = trim((string)($item['product_retailer_id'] ?? ''));
                if ($retailerId === '') {
                    continue;
                }
                $items[] = ['product_retailer_id' => $retailerId];
                $totalItems++;
            }
            if ($items) {
                $cleanSections[] = [
                    'title' => mb_substr(trim((string)($section['title'] ?? 'Plots')), 0, 24),
                    'product_items' => $items,
                ];
            }
        }
        return [
            'messaging_product' => 'whatsapp',
            'recipient_type' => 'individual',
            'to' => $this->formatPhoneNumber($to),
            'type' => 'interactive',
            'interactive' => [
                'type' => 'product_list',
                'header' => ['type' => 'text', 'text' => mb_substr($headerText, 0, 60)],
                'body' => ['text' => mb_substr($bodyText, 0, 1024)],
                'action' => [
                    'catalog_id' => $catalog,
                    'button' => mb_substr($buttonText, 0, 20),
                    'sections' => $cleanSections,
                ],
            ],
        ];
    }

    /**
     * Send a Multi-Product Message (product_list).
     */
    public function sendMultiProductMessage(
        string $to,
        string $headerText,
        string $bodyText,
        string $buttonText,
        array $sections,
        ?string $catalogId = null
    ): array {
        if (!$this->isConfigured()) {
            return ['success' => false, 'error' => 'WhatsApp not configured'];
        }
        $catalog = trim((string)($catalogId ?: $this->catalogId));
        if ($catalog === '') {
            return ['success' => false, 'error' => 'WHATSAPP_CATALOG_ID is not configured'];
        }
        return $this->sendRequest($this->buildProductListPayload($to, $headerText, $bodyText, $buttonText, $sections, $catalog));
    }

    /**
     * Build an Interactive Carousel Template payload (dry-run safe).
     * Requires an approved carousel template in Meta Business Manager.
     * Each card: image_url, body (title/price/location), url_suffix or button_payload.
     */
    public function buildCarouselTemplatePayload(
        string $to,
        string $bodyText,
        array $cards,
        string $templateName = 'carousel',
        string $languageCode = 'en'
    ): array {
        $cardComponents = [];
        foreach (array_slice($cards, 0, 10) as $card) {
            $components = [];
            if (!empty($card['image_url'])) {
                $components[] = [
                    'type' => 'header',
                    'parameters' => [['type' => 'image', 'image' => ['link' => (string)$card['image_url']]]],
                ];
            }
            $components[] = [
                'type' => 'body',
                'parameters' => [['type' => 'text', 'text' => mb_substr((string)($card['body'] ?? ''), 0, 1024)]],
            ];
            $ctaType = $card['cta_type'] ?? 'url';
            if ($ctaType === 'url' && !empty($card['url_suffix'])) {
                $components[] = [
                    'type' => 'button',
                    'sub_type' => 'url',
                    'index' => '0',
                    'parameters' => [['type' => 'payload', 'payload' => (string)$card['url_suffix']]],
                ];
            } elseif ($ctaType === 'quick_reply' && !empty($card['button_payload'])) {
                $components[] = [
                    'type' => 'button',
                    'sub_type' => 'quick_reply',
                    'index' => '0',
                    'parameters' => [['type' => 'payload', 'payload' => (string)$card['button_payload']]],
                ];
            }
            $cardComponents[] = ['components' => $components];
        }
        return [
            'messaging_product' => 'whatsapp',
            'recipient_type' => 'individual',
            'to' => $this->formatPhoneNumber($to),
            'type' => 'template',
            'template' => [
                'name' => $templateName !== '' ? $templateName : 'carousel',
                'language' => ['code' => $languageCode !== '' ? $languageCode : 'en'],
                'components' => [
                    ['type' => 'body', 'parameters' => [['type' => 'text', 'text' => mb_substr($bodyText, 0, 1024)]]],
                    ['type' => 'carousel', 'cards' => $cardComponents],
                ],
            ],
        ];
    }

    /**
     * Send an Interactive Carousel Template message.
     */
    public function sendCarouselMessage(
        string $to,
        string $bodyText,
        array $cards,
        string $templateName = 'carousel',
        string $languageCode = 'en'
    ): array {
        if (!$this->isConfigured()) {
            return ['success' => false, 'error' => 'WhatsApp not configured'];
        }
        return $this->sendRequest($this->buildCarouselTemplatePayload($to, $bodyText, $cards, $templateName, $languageCode));
    }

    /**
     * Load active plots (joined with colonies) as catalog items.
     * Pure read; tenant-scoped; no hardcoded tenant_id.
     */
    public function buildCatalogItemsFromPlots(array $plotIds): array
    {
        $ids = array_values(array_filter(array_map('intval', $plotIds), static function (int $id): bool {
            return $id > 0;
        }));
        if (!$ids) {
            return [];
        }
        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $sql = "SELECT p.id, p.plot_code, p.plot_number, p.area_sqft, p.total_price, p.image_path, p.description,
                       c.name AS colony_name, c.location AS colony_location
                FROM plots p LEFT JOIN colonies c ON c.id = p.colony_id
                WHERE p.id IN ({$placeholders}) AND p.status = 'available' AND p.is_active = 1
                  AND p.deleted_at IS NULL{$this->tenantWhereForAlias('p')}
                ORDER BY p.id ASC LIMIT 30";
        try {
            $rows = Database::getInstance()->fetchAll($sql, $this->tenantParams($ids)) ?: [];
        } catch (\Throwable $e) {
            error_log('[WhatsAppService] catalog plots query failed: ' . $e->getMessage());
            return [];
        }
        $items = [];
        foreach ($rows as $r) {
            $id = (int)$r['id'];
            $title = trim((string)($r['colony_name'] ?? 'APS Plot')) . ' — Plot ' . trim((string)($r['plot_number'] ?? $r['plot_code'] ?? $id));
            $img = trim((string)($r['image_path'] ?? ''));
            if ($img !== '' && strpos($img, 'http') !== 0) {
                $img = rtrim((string) BASE_URL, '/') . '/' . ltrim($img, '/');
            }
            $items[] = [
                'product_retailer_id' => 'plot_' . $id,
                'id' => 'plot_' . $id,
                'title' => mb_substr($title, 0, 150),
                'description' => mb_substr(trim((string)($r['description'] ?? '')), 0, 500),
                'colony' => (string)($r['colony_name'] ?? ''),
                'location' => (string)($r['colony_location'] ?? ''),
                'area_sqft' => (float)($r['area_sqft'] ?? 0),
                'price' => (float)($r['total_price'] ?? 0),
                'image_url' => $img,
                'link' => rtrim((string) BASE_URL, '/') . '/plots/' . $id,
                'availability' => 'in stock',
                'condition' => 'new',
            ];
        }
        return $items;
    }

    /**
     * Map catalog items into product_list sections (max 10 items/section).
     */
    public function catalogItemsToProductSections(array $items): array
    {
        $chunks = array_chunk($items, 10);
        $sections = [];
        foreach ($chunks as $i => $chunk) {
            $productItems = [];
            foreach ($chunk as $item) {
                if (!empty($item['product_retailer_id'])) {
                    $productItems[] = ['product_retailer_id' => (string)$item['product_retailer_id']];
                }
            }
            if ($productItems) {
                $sections[] = ['title' => 'Available Plots ' . ($i + 1), 'product_items' => $productItems];
            }
        }
        return $sections;
    }

    /**
     * Map catalog items into carousel cards with CTA links.
     */
    public function catalogItemsToCarouselCards(array $items): array
    {
        $cards = [];
        foreach (array_slice($items, 0, 10) as $item) {
            $price = (float)($item['price'] ?? 0);
            $body = ($item['title'] ?? 'APS Plot')
                . ($price > 0 ? "\nPrice: Rs." . number_format($price) : '')
                . (!empty($item['area_sqft']) ? ' | ' . number_format((float)$item['area_sqft'], 0) . ' sqft' : '')
                . (!empty($item['location']) ? "\n" . $item['location'] : '');
            $cards[] = [
                'image_url' => (string)($item['image_url'] ?? ''),
                'body' => mb_substr($body, 0, 1024),
                'cta_type' => 'url',
                'url_suffix' => 'plot=' . (int)preg_replace('/\D+/', '', (string)($item['product_retailer_id'] ?? '')) . '&src=wa_carousel',
            ];
        }
        return $cards;
    }

    /**
     * Update whatsapp_messages status from Meta `statuses` webhook events.
     * Returns number of rows updated; no rows are created for status events.
     */
    public function handleStatuses(array $value): int
    {
        $statuses = $value['statuses'] ?? [];
        if (!is_array($statuses) || !$statuses) {
            return 0;
        }
        $allowed = ['sent', 'delivered', 'read', 'failed', 'pending'];
        $updated = 0;
        $db = Database::getInstance();
        $tid = $this->tenantId();
        foreach ($statuses as $s) {
            $id = (string)($s['id'] ?? '');
            $status = (string)($s['status'] ?? '');
            if ($id === '' || !in_array($status, $allowed, true)) {
                continue;
            }
            try {
                if ($tid > 1) {
                    $db->query(
                        "UPDATE whatsapp_messages SET status = ?, updated_at = NOW() WHERE whatsapp_message_id = ? AND tenant_id = ?",
                        [$status, $id, $tid]
                    );
                } else {
                    $db->query(
                        "UPDATE whatsapp_messages SET status = ?, updated_at = NOW() WHERE whatsapp_message_id = ?",
                        [$status, $id]
                    );
                }
                $updated++;
            } catch (\Throwable $e) {
                error_log('[WhatsAppService] status update failed: ' . $e->getMessage());
            }
        }
        return $updated;
    }

    /**
     * Handle incoming webhook
     */
    public function handleWebhook(array $payload): array
    {
        $entry = $payload['entry'][0] ?? null;
        if (!$entry) {
            return ['success' => false, 'error' => 'Invalid payload'];
        }

        $changes = $entry['changes'][0] ?? null;
        if (!$changes) {
            return ['success' => false, 'error' => 'No changes'];
        }

        $value = $changes['value'] ?? [];
        $messages = $value['messages'] ?? [];
        $statusesUpdated = $this->handleStatuses($value);

        $processed = [];

        foreach ($messages as $message) {
            $processed[] = $this->processIncomingMessage($message);
        }

        return [
            'success' => true,
            'processed' => count($processed),
            'statuses_updated' => $statusesUpdated,
            'messages' => $processed,
        ];
    }

    /**
     * Process incoming message
     */
    private function processIncomingMessage(array $message): array
    {
        $from = $message['from'] ?? '';
        $type = $message['type'] ?? '';
        $timestamp = $message['timestamp'] ?? time();

        $processed = [
            'from' => $from,
            'type' => $type,
            'timestamp' => date('Y-m-d H:i:s', $timestamp)
        ];

        switch ($type) {
            case 'text':
                $processed['text'] = $message['text']['body'] ?? '';
                break;
            case 'image':
                $processed['image_id'] = $message['image']['id'] ?? '';
                $processed['caption'] = $message['image']['caption'] ?? '';
                break;
            case 'document':
                $processed['document_id'] = $message['document']['id'] ?? '';
                $processed['filename'] = $message['document']['filename'] ?? '';
                break;
            case 'interactive':
                $processed['interactive_type'] = $message['interactive']['type'] ?? '';
                $processed['button_id'] = $message['interactive']['button_reply']['id'] ?? '';
                break;
        }

        // Store message in database
        $this->storeMessage($processed);

        // 2-way smart menu bot (best-effort; never breaks inbound logging)
        try {
            if (in_array($type, ['text', 'interactive'], true)) {
                $inbound = $type === 'interactive'
                    ? ($message['interactive']['button_reply']['id'] ?? $message['interactive']['button_reply']['title'] ?? '')
                    : ($message['text']['body'] ?? '');
                if (trim((string)$inbound) !== '') {
                    $reply = $this->autoReply($from, (string)$inbound);
                    $processed['auto_reply'] = $reply;
                }
            }
        } catch (\Throwable $e) {
            error_log('[WhatsAppService] autoReply failed: ' . $e->getMessage());
        }

        return $processed;
    }

    /**
     * 2-way inbound smart menu bot.
     *
     * Stateless keyword menu (no session state to corrupt):
     *  1/plot  → townships + rates + live map link
     *  2/visit → Sunday cab visit info + creates a CRM lead
     *  3/emi   → passbook/booking self-service link
     *  4/join  → associate onboarding link + earning pitch
     *  hi/menu → main menu. Anything else → menu + hint.
     *
     * Returns ['replied'=>bool, 'intent'=>string]. Sends nothing when the
     * provider is unconfigured (dev/staging safe).
     */
    public function autoReply(string $from, string $text): array
    {
        $digits = preg_replace('/[^0-9]/', '', $from);
        $t = mb_strtolower(trim($text));
        $intent = 'menu';
        $reply = '';

        $flowService = new \App\Services\Communication\WhatsAppFlowService();
        $flowService->logMessage($from, 'inbound', $text, null, 'received');

        $matchedFlow = $flowService->matchFlow($text);
        if ($matchedFlow) {
            $intent = $matchedFlow['title'];
            $reply = $flowService->formatReply($matchedFlow, $from, $text);
            if (($matchedFlow['action_hook'] ?? '') === 'book_visit') {
                $this->createInboundLead($digits, $t, 'site_visit');
            } elseif (($matchedFlow['action_hook'] ?? '') === 'create_lead') {
                $this->createInboundLead($digits, $t, 'associate_join');
            }
        } else {
            // Try keyword matching first
            if (preg_match('/\b(2|visit|cab|site|sunday|tour|dekhna|pickup)\b/u', $t)) {
                $intent = 'site_visit';
            } elseif (preg_match('/\b(3|emi|book|payment|passbook|receipt|due|kist)\b/u', $t)) {
                $intent = 'passbook';
            } elseif (preg_match('/\b(4|join|associate|agent|earn|job|kamana|commission)\b/u', $t)) {
                $intent = 'join';
            } elseif (preg_match('/\b(1|plot|township|colony|rate|price|flat|villa|land|jameen)\b/u', $t)) {
                $intent = 'plots';
            } elseif (preg_match('/\b(hi|hii+|hello|hey|namaste|namaskar|ram ram|start|menu|help)\b/u', $t)) {
                $intent = 'menu';
            } else {
                // No keyword match - try AI bot for intelligent response
                try {
                    $aiBot = new \App\Services\WhatsAppAIBot();
                    $aiResult = $aiBot->processMessage($from, $text, []);
                    if (!empty($aiResult['response'])) {
                        $reply = $aiResult['response'];
                        $intent = $aiResult['action'] ?? 'ai_response';
                        $aiHandled = true;
                    }
                } catch (\Throwable $e) {
                    error_log("WhatsApp AI bot failed: " . $e->getMessage());
                }
            }

            $base = defined('BASE_URL') ? BASE_URL : '';
            if (empty($aiHandled)) {
            switch ($intent) {
                case 'plots':
                    $reply = "*APS Dream Home — New Townships*\n" . $this->townshipLines()
                        . "\nTap a live layout to see vacant plots in green:\n{$base}/properties\n"
                        . "Reply 2 for a FREE Sunday cab site visit.";
                    break;
                case 'site_visit':
                    $this->createInboundLead($digits, $t, 'site_visit');
                    $reply = "*FREE Sunday Site Visit booked (request noted)!*\n"
                        . "Pickup points: Railway Station, Golghar, Medical Road.\n"
                        . "Our team will call you to confirm cab + time.\n"
                        . "Meanwhile see live layouts: {$base}/properties";
                    break;
                case 'passbook':
                    $reply = "*Booking & EMI Passbook*\nCheck dues, receipts & pay online here:\n"
                        . "{$base}/login\n"
                        . "For help call our support. Reply 1 for new townships.";
                    break;
                case 'join':
                    $this->createInboundLead($digits, $t, 'associate_join');
                    $reply = "*Become an Associate & earn up to Rs.50,000/month!*\n"
                        . "Zero joining fee. Free training + Sunday site-visit leads.\n"
                        . "Register free: {$base}/register\n"
                        . "Our team will call you with details.";
                    break;
                case 'menu':
                default:
                    $reply = "*Namaste! APS Dream Home* at your service. Reply a number:\n"
                        . "1 - New Townships & Rates\n"
                        . "2 - FREE Sunday Cab Site Visit\n"
                        . "3 - My Booking & EMI Passbook\n"
                        . "4 - Become Associate (earn Rs.50,000/mo)";
                    break;
            }
            }
        }

        $sent = false;
        try {
            $res = $this->sendTextMessage($from, $reply);
            $sent = (bool)($res['success'] ?? false);
        } catch (\Throwable $e) {
            error_log('[WhatsAppService] autoReply send failed: ' . $e->getMessage());
        }

        $flowService->logMessage($from, 'outbound', $reply, $intent, $sent ? 'delivered' : 'pending');

        return ['replied' => $sent, 'intent' => $intent];
    }

    /**
     * Top 3 active colonies as menu lines (name + rate + live map link).
     */
    private function townshipLines(): string
    {
        try {
            $db = Database::getInstance()->getConnection();
            $rows = $db->query(
                "SELECT name, min_price_per_sqft, starting_price, available_plots
                 FROM colonies WHERE is_active = 1 ORDER BY available_plots DESC LIMIT 3"
            )->fetchAll(\PDO::FETCH_ASSOC) ?: [];
            if (!$rows) return "Premium townships in Gorakhpur — ask us for today's rates.\n";
            $out = '';
            $n = 0;
            foreach ($rows as $r) {
                $n++;
                $rate = 0.0;
                foreach ([(float)($r['min_price_per_sqft'] ?? 0), (float)($r['starting_price'] ?? 0)] as $cand) {
                    if ($cand >= 100 && $cand < 100000) { $rate = $cand; break; }
                }
                $out .= "{$n}. " . ($r['name'] ?? 'Township')
                    . ($rate > 0 ? ' — Rs.' . number_format($rate) . '/sqft' : '')
                    . ' (' . (int)($r['available_plots'] ?? 0) . " plots)\n";
            }
            return $out;
        } catch (\Throwable $e) {
            return "Premium townships in Gorakhpur — ask us for today's rates.\n";
        }
    }

    /**
     * CRM lead for a new inbound sender (idempotent 30d per number).
     */
    private function createInboundLead(string $digits, string $text, string $interest): void
    {
        try {
            if (strlen($digits) < 10) return;
            $db = Database::getInstance()->getConnection();
            $chk = $db->prepare(
                "SELECT id FROM leads WHERE (phone LIKE ? OR whatsapp_number LIKE ?) AND created_at > DATE_SUB(NOW(), INTERVAL 30 DAY) LIMIT 1"
            );
            $like = '%' . substr($digits, -10);
            $chk->execute([$like, $like]);
            if ($chk->fetchColumn()) return;
            $detected = \App\Services\Lead\LeadService::detectColonyInText($text);
            $ins = $db->prepare(
                "INSERT INTO leads (name, phone, whatsapp_number, source, property_interest, colony_id, location_preference, status, notes, created_at)
                 VALUES ('WhatsApp User', ?, ?, 'whatsapp', ?, ?, ?, 'new', ?, NOW())"
            );
            $ins->execute([$digits, $digits, $interest, $detected['id'] ?? null, $detected['name'] ?? null, mb_substr($text, 0, 500)]);
        } catch (\Throwable $e) {
            error_log('[WhatsAppService] inbound lead failed: ' . $e->getMessage());
        }
    }

    /**
     * Store message in database
     */
    private function storeMessage(array $message): void
    {
        $db = Database::getInstance();
        $tid = $this->tenantId();

        // S771: live column is `message`, not `message_data`. Whitelist the
        // message_type enum so an unexpected webhook type cannot 1265.
        $mType = (string)($message['type'] ?? 'text');
        if (!in_array($mType, ['text', 'image', 'document', 'location', 'contact'], true)) {
            $mType = 'text';
        }
        $columns = "phone_number, message_type, message, direction, created_at";
        $values = "?, ?, ?, 'inbound', NOW()";
        $params = [
            $message['from'],
            $mType,
            json_encode($message)
        ];
        if ($tid > 1) {
            $columns .= ", tenant_id";
            $values .= ", ?";
            $params[] = $tid;
        }

        $db->query(
            "INSERT INTO whatsapp_messages ($columns) VALUES ($values)",
            $params
        );
    }

    /**
     * Verify webhook token
     */
    public function verifyWebhook(string $mode, string $token, ?string $challenge = null): ?string
    {
        if ($mode === 'subscribe' && $this->webhookVerifyToken !== '' && hash_equals($this->webhookVerifyToken, $token)) {
            return $challenge ?? (isset($_GET['challenge']) ? Security::sanitize($_GET['challenge']) : 'verified');
        }
        return null;
    }

    /**
     * Mark message as read
     */
    public function markAsRead(string $messageId): array
    {
        if (!$this->isConfigured()) {
            return ['success' => false, 'error' => 'WhatsApp not configured'];
        }

        $data = [
            'messaging_product' => 'whatsapp',
            'status' => 'read',
            'message_id' => $messageId
        ];

        return $this->sendRequest($data);
    }

    /**
     * Format phone number to international format
     */
    private function formatPhoneNumber(string $phone): string
    {
        // Remove all non-numeric characters
        $phone = preg_replace('/[^0-9]/', '', $phone);

        // Add India country code if not present
        if (strlen($phone) === 10) {
            $phone = '91' . $phone;
        }

        return $phone;
    }

    /**
     * Send API request
     */
    private function sendRequest(array $data): array
    {
        $url = "{$this->baseUrl}/{$this->apiVersion}/{$this->phoneNumberId}/messages";

        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST => true,
            CURLOPT_HTTPHEADER => [
                'Authorization: Bearer ' . $this->accessToken,
                'Content-Type: application/json'
            ],
            CURLOPT_POSTFIELDS => json_encode($data)
        ]);

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error = curl_error($ch);
        curl_close($ch);

        if ($error) {
            return ['success' => false, 'error' => $error];
        }

        $result = json_decode($response, true);

        if ($httpCode !== 200) {
            return [
                'success' => false,
                'error' => $result['error']['message'] ?? 'API request failed',
                'details' => $result
            ];
        }

        return [
            'success' => true,
            'message_id' => $result['messages'][0]['id'] ?? null,
            'details' => $result
        ];
    }
}
