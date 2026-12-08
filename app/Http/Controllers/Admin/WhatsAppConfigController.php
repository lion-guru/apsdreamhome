<?php
namespace App\Http\Controllers\Admin;

use App\Services\Communication\WhatsAppSenderService;

class WhatsAppConfigController extends AdminController
{
    private $whatsapp;

    public function __construct()
    {
        parent::__construct();
        $this->whatsapp = new WhatsAppSenderService();
    }

    public function settings()
    {
        $this->requireAdmin();

        $settings = [];
        $msgCount = 0;
        $sentThisMonth = 0;
        $lastSentAt = null;
        $error = null;

        try {
            $rows = $this->db->fetchAll(
                "SELECT setting_key, setting_value FROM site_settings WHERE setting_key LIKE 'whatsapp_%'"
            );
            foreach ($rows as $r) {
                $settings[$r['setting_key']] = $r['setting_value'];
            }

            [$twSql, $twParams] = $this->tenantWhere();
            $row = $this->db->fetch("SELECT COUNT(*) as cnt, SUM(created_at >= DATE_FORMAT(NOW(), '%Y-%m-01')) as month_cnt, MAX(created_at) as last_at FROM whatsapp_messages WHERE 1=1{$twSql}", $twParams);
            $msgCount = (int)($row['cnt'] ?? 0);
            $sentThisMonth = (int)($row['month_cnt'] ?? 0);
            $lastSentAt = $row['last_at'] ?? null;
        } catch (\Throwable $e) {
            $error = $e->getMessage();
        }

        // "Saved" is not "working": an expired/rejected token still counts
        // as configured. Live-check against Meta (read-only GET) so the
        // banner can distinguish Connected from Saved-but-rejected.
        $liveStatus = null;
        try {
            $liveStatus = $this->whatsapp->checkConnection();
        } catch (\Throwable $e) {
            $liveStatus = [
                'success' => false,
                'configured' => $this->whatsapp->isConfigured(),
                'http_code' => 0,
                'message' => $e->getMessage(),
                'verified_name' => null,
                'status' => null,
            ];
        }

        return $this->render('admin/whatsapp/settings', [
            'page_title' => 'WhatsApp Settings',
            'settings' => $settings,
            'message_count' => $msgCount,
            'sent_this_month' => $sentThisMonth,
            'last_sent_at' => $lastSentAt,
            'is_configured' => $this->whatsapp->isConfigured(),
            'whatsapp_live_status' => $liveStatus,
            'error' => $error,
        ]);
    }

    public function saveSettings()
    {
        $this->requireAdmin();
        $this->validateCsrfOrFail();

        $keys = [
            'whatsapp_phone_number_id',
            'whatsapp_access_token',
            'whatsapp_business_account_id',
            'whatsapp_webhook_verify_token',
        ];

        foreach ($keys as $key) {
            $value = $_POST[$key] ?? '';
            if ($value === '') continue;

            try {
                $existing = $this->db->fetch(
                    "SELECT id FROM site_settings WHERE setting_key = ?",
                    [$key]
                );
                if ($existing) {
                    // site_settings has BOTH setting_value (nullable) and value
                    // (NOT NULL, no default) - keep them in sync or inserts fail.
                    $this->db->execute(
                        "UPDATE site_settings SET setting_value = ?, value = ?, updated_at = NOW() WHERE setting_key = ?",
                        [$value, $value, $key]
                    );
                } else {
                    $this->db->execute(
                        "INSERT INTO site_settings (setting_key, setting_value, value, category, created_at, updated_at) VALUES (?, ?, ?, 'whatsapp', NOW(), NOW())",
                        [$key, $value, $value]
                    );
                }
            } catch (\Throwable $e) {
                $this->setFlash('error', 'Failed to save ' . $key . ': ' . $e->getMessage());
                $this->redirect('/admin/whatsapp/settings');
                return;
            }
        }

        $this->setFlash('success', 'WhatsApp settings saved successfully');
        $this->redirect('/admin/whatsapp/settings');
    }

    public function testMessage()
    {
        $this->requireAdmin();
        $this->validateCsrfOrFail();

        $phone = $_POST['test_phone'] ?? '';
        $message = $_POST['test_message'] ?? '';

        if (empty($phone)) {
            $this->setFlash('error', 'Test phone number is required');
            $this->redirect('/admin/whatsapp/settings');
            return;
        }

        $body = !empty($message) ? $message : 'This is a test message from APS Dream Home WhatsApp system. If you receive this, your WhatsApp integration is working!';

        $result = $this->whatsapp->sendMessage($phone, $body);

        if ($result['success']) {
            $statusMsg = $result['status'] === 'logged'
                ? 'Test message logged in database. Real sending requires Meta API credentials.'
                : 'Test message sent successfully.';
            $this->setFlash('success', $statusMsg . ' (Message ID: ' . $result['message_id'] . ')');
        } else {
            $this->setFlash('error', 'Test message failed: ' . ($result['error'] ?? 'Unknown error'));
        }

        $this->redirect('/admin/whatsapp/settings');
    }

    public function templates()
    {
        $this->requireAdmin();

        $templates = [];
        $error = null;

        try {
            [$twSql, $twParams] = $this->tenantWhere();
            $templates = $this->db->fetchAll(
                "SELECT * FROM whatsapp_templates WHERE 1=1{$twSql} ORDER BY template_name ASC",
                $twParams
            );
        } catch (\Throwable $e) {
            $error = $e->getMessage();
        }

        return $this->render('admin/whatsapp/templates', [
            'page_title' => 'WhatsApp Templates',
            'templates' => $templates,
            'error' => $error,
        ]);
    }

    public function syncTemplates()
    {
        $this->requireAdmin();
        $this->validateCsrfOrFail();

        if (!$this->whatsapp->isConfigured()) {
            $this->setFlash('error', 'Configure WhatsApp API credentials first');
            $this->redirect('/admin/whatsapp/settings');
            return;
        }

        // Credentials live in site_settings (pasted via Settings page);
        // env vars are only a fallback. The service already merges both
        // sources (DB settings win), so read effective values from it.
        $businessAccountId = $this->whatsapp->getBusinessAccountId();
        $accessToken = $this->whatsapp->getAccessToken();
        if ($businessAccountId === '' || $accessToken === '') {
            $this->setFlash('error', 'WhatsApp Business Account ID / Access Token saved nahi hai — pehle WhatsApp Settings me save karo');
            $this->redirect('/admin/whatsapp/settings');
            return;
        }
        $url = rtrim($this->whatsapp->getApiUrl(), '/') . '/' . urlencode($businessAccountId) . '/message_templates';

        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_HTTPHEADER, ['Authorization: Bearer ' . $accessToken]);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, 15);
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($httpCode !== 200) {
            $errorBody = json_decode($response, true);
            $errorMsg = $errorBody['error']['message'] ?? ($errorBody['error']['error_user_msg'] ?? 'HTTP ' . $httpCode);
            $this->setFlash('error', 'Failed to sync templates from Meta: ' . $errorMsg);
            $this->redirect('/admin/whatsapp/templates');
            return;
        }

        $data = json_decode($response, true);
        $synced = 0;
        [$twSql, $twParams] = $this->tenantWhere();

        try {
            foreach ($data['data'] ?? [] as $tmpl) {
                $name = $tmpl['name'] ?? '';
                if (empty($name)) continue;

                $existing = $this->db->fetch(
                    "SELECT id FROM whatsapp_templates WHERE template_name = ?{$twSql}",
                    [$name, ...$twParams]
                );

                $content = $tmpl['components'][0]['text'] ?? '';
                $category = $tmpl['category'] ?? 'MARKETING';
                $language = $tmpl['language'] ?? 'en';
                $metaStatus = $tmpl['status'] ?? 'PENDING';
                $localStatus = match (strtoupper((string) $metaStatus)) {
                    'APPROVED' => 'active',
                    'PENDING' => 'pending_approval',
                    'REJECTED' => 'rejected',
                    default => 'inactive',
                };
                $metaTemplateId = isset($tmpl['id']) ? (string) $tmpl['id'] : null;

                if ($existing) {
                    $this->db->execute(
                        "UPDATE whatsapp_templates SET template_content = ?, category = ?, language = ?, status = ?, whatsapp_template_id = COALESCE(?, whatsapp_template_id) WHERE id = ?{$twSql}",
                        [$content, $category, $language, $localStatus, $metaTemplateId, $existing['id'], ...$twParams]
                    );
                } else {
                    // template_code is NOT NULL without a default — omitting
                    // it here made every sync insert fail with error 1364.
                    $this->db->execute(
                        "INSERT INTO whatsapp_templates (template_name, template_code, template_content, category, language, status, whatsapp_template_id, tenant_id, created_at, updated_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, NOW(), NOW())",
                        [$name, $name, $content, $category, $language, $localStatus, $metaTemplateId, $this->tenantId()]
                    );
                }
                $synced++;
            }
        } catch (\Throwable $e) {
            $this->setFlash('error', 'Error saving synced templates: ' . $e->getMessage());
            $this->redirect('/admin/whatsapp/templates');
            return;
        }

        $this->setFlash('success', "Synced $synced templates from Meta Cloud API");
        $this->redirect('/admin/whatsapp/templates');
    }
}
