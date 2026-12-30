<?php

namespace App\Http\Controllers\Admin;

use App\Services\Campaign\CampaignService;
use App\Services\AuditService;

/**
 * Marketing Campaign Manager
 * Create, schedule, and track multi-channel marketing campaigns
 */
class MarketingCampaignController extends AdminController
{
    use \App\Traits\TenantAwareTrait;
    private $service;
    private $audit;

    public function __construct($db = null, $auth = null, array $config = [])
    {
        parent::__construct($db, $auth, $config);
        try {
            $this->service = new MarketingCampaignService($this->db);
        } catch (\Throwable $e) {
            $this->service = null;
        }
        try {
            $this->audit = new AuditService($this->db);
        } catch (\Throwable $e) {
            $this->audit = null;
        }
    }

    private function getPdo(): \PDO
    {
        $pdo = $this->db->getPdo();
        if ($pdo instanceof \PDO) return $pdo;
        throw new \RuntimeException('No PDO connection available');
    }

    public function index()
    {
    $this->requireAdmin();
        $stats = $this->service ? $this->service->getStats() : [];
        $campaigns = $this->service ? $this->service->getAll(50) : [];
        $templates = $this->service ? $this->service->getTemplates() : [];
        return $this->render('admin.marketing_campaigns.index', [
            'page_title' => 'Marketing Campaigns',
            'page_heading' => 'Marketing Campaigns',
            'stats' => $stats,
            'campaigns' => $campaigns,
            'templates' => $templates
        ]);
    }

    public function create()
    {
        $this->requireAdmin();
        $templates = $this->service ? $this->service->getTemplates() : [];
        $audience = $this->service ? $this->service->getAudienceList([]) : [];
        return $this->render('admin.marketing_campaigns.create', [
            'page_title' => 'Create Campaign',
            'page_heading' => 'Create Marketing Campaign',
            'templates' => $templates,
            'audience' => $audience,
            'audience_count' => count($audience)
        ]);
    }

    public function store()
    {
    $this->requireAdmin();
        if (!$this->service) {
            $this->setFlash('error', 'Service unavailable');
            return $this->redirect(BASE_URL . '/admin/marketing-campaigns');
        }
        $name = trim($_POST['name'] ?? '');
        $type = $_POST['type'] ?? 'email';
        $status = $_POST['status'] ?? 'draft';
        $subject = trim($_POST['subject'] ?? '');
        $content = trim($_POST['content'] ?? '');
        $audience = $_POST['audience'] ?? 'all';
        $scheduled = $_POST['scheduled_at'] ?? null;
        $templateId = !empty($_POST['template_id']) ? (int)$_POST['template_id'] : null;

        if (!$name || !$content) {
            $this->setFlash('error', 'Name and content are required');
            return $this->redirect(BASE_URL . '/admin/marketing-campaigns/create');
        }

        if ($templateId) {
            $tpl = $this->service->getTemplateById($templateId);
            if ($tpl) {
                if (!$subject) $subject = $tpl['subject'];
                $content = $tpl['body'];
                $this->service->incrementTemplateUsage($templateId);
            }
        }

        $metaConfigured = false;
        try {
            $sm = new \App\Services\SocialMediaService();
            $metaConfigured = $sm->isMetaConfigured();
        } catch (\Throwable $e) {
            $metaConfigured = false;
        }

        $campaignId = $this->service->create([
            'name' => $name,
            'description' => $_POST['description'] ?? null,
            'type' => $type,
            'status' => $status,
            'target_audience' => $audience,
            'target_filters' => [
                'role' => $_POST['audience_role'] ?? null,
                'city' => $_POST['audience_city'] ?? null,
                'settings' => [
                    'budget_amount' => is_numeric($_POST['budget_amount'] ?? null) ? (float)$_POST['budget_amount'] : 0.0,
                    'budget_currency' => 'INR',
                    'auto_launch' => !empty($_POST['auto_launch']),
                    'track_conversions' => !empty($_POST['track_conversions']),
                    'notify_on_complete' => !empty($_POST['notify_on_complete']),
                    'facebook_instagram' => [
                        'enabled' => $metaConfigured && in_array($type, ['facebook', 'instagram'], true),
                        'status' => $metaConfigured ? 'configured' : 'not_connected',
                        'note' => $metaConfigured
                            ? 'Meta credentials detected. Facebook/Instagram publish can be attempted for supported campaign sends.'
                            : 'Meta/Facebook Graph/Ads API integration required (app, tokens, permissions, account linking).',
                    ],
                ],
            ],
            'subject' => $subject,
            'content' => $content,
            'template_id' => $templateId,
            'scheduled_at' => $scheduled ?: null,
            'created_by' => $this->getUserId()
        ]);

        if ($this->audit) {
            $this->audit->log('marketing_campaign.create', $this->getUserId(), $this->getUserRole(), 'campaign', $campaignId, "Created campaign: $name");
        }

        $this->setFlash('success', "Campaign #$campaignId created successfully");
        return $this->redirect(BASE_URL . '/admin/marketing-campaigns/show/' . $campaignId);
    }

    public function show($id = 0)
    {
        $this->requireAdmin();
        $id = $id ?: (int)($_GET['id'] ?? 0);
        if (!$this->service || !$id) {
            return $this->redirect(BASE_URL . '/admin/marketing-campaigns');
        }
        $campaign = $this->service->getById($id);
        if (!$campaign) {
            $this->setFlash('error', 'Campaign not found');
            return $this->redirect(BASE_URL . '/admin/marketing-campaigns');
        }
        $recipients = $this->service->getRecipients($id, '', 100);
        $statusBreakdown = [];
        foreach ($recipients as $r) {
            $s = $r['status'];
            $statusBreakdown[$s] = ($statusBreakdown[$s] ?? 0) + 1;
        }
        $trackingReport = method_exists($this->service, 'getCampaignTrackingReport')
            ? $this->service->getCampaignTrackingReport((int)$id, 100)
            : ['events' => [], 'totals' => ['open' => 0, 'click' => 0, 'conversion' => 0], 'available' => false];
        return $this->render('admin.marketing_campaigns.show', [
            'page_title' => $campaign['name'],
            'page_heading' => $campaign['name'],
            'campaign' => $campaign,
            'recipients' => $recipients,
            'status_breakdown' => $statusBreakdown,
            'tracking_report' => $trackingReport,
        ]);
    }

    public function send($id = 0)
    {
        $this->requireAdmin();
        $id = $id ?: (int)($_POST['id'] ?? $_GET['id'] ?? 0);
        if (!$this->service || !$id) {
            return $this->redirect(BASE_URL . '/admin/marketing-campaigns');
        }
        $campaign = $this->service->getById($id);
        if (!$campaign) {
            $this->setFlash('error', 'Campaign not found');
            return $this->redirect(BASE_URL . '/admin/marketing-campaigns');
        }

        $channel = strtolower((string)($campaign['type'] ?? 'email'));
        $supported = ['email', 'sms', 'whatsapp', 'facebook', 'instagram'];
        if (!in_array($channel, $supported, true)) {
            $this->setFlash('error', 'Direct send is currently supported for Email/SMS/WhatsApp/Facebook/Instagram only. "' . $channel . '" is not connected yet.');
            return $this->redirect(BASE_URL . '/admin/marketing-campaigns/show/' . $id);
        }
        if (in_array($channel, ['facebook', 'instagram'], true)) {
            $sm = new \App\Services\SocialMediaService();
            if (!$sm->isMetaConfigured()) {
                $this->setFlash('error', 'Facebook/Instagram not connected. Configure Meta (FB_PAGE_ID, FB_PAGE_ACCESS_TOKEN/GRAPH API token) in Social Media/Config, then retry. A draft can be created from Social Media module.');
                return $this->redirect(BASE_URL . '/admin/marketing-campaigns/show/' . $id);
            }
        }

        $result = $this->service->sendCampaign($id);
        if ($this->audit) {
            $stats = $result['stats'] ?? [];
            $this->audit->log('marketing_campaign.send', $this->getUserId(), $this->getUserRole(), 'campaign', $id, 'Campaign #' . $id . ' processed: ' . json_encode($stats));
        }

        $stats = $result['stats'] ?? [];
        $delivered = (int)($stats['delivered'] ?? 0);
        $failed = (int)($stats['failed'] ?? 0);
        $unsub = (int)($stats['unsubscribed'] ?? 0);
        $suppressed = (int)($stats['suppressed'] ?? 0);
        $total = (int)($result['recipients'] ?? 0);
        $tracked = (int)($stats['tracked'] ?? 0);
        $warning = trim((string)($result['warning'] ?? ''));

        $filters = json_decode((string)($campaign['target_filters'] ?? '{}'), true);
        $settings = is_array($filters['settings'] ?? null) ? $filters['settings'] : [];
        $notify = array_key_exists('notify_on_complete', $settings) ? !empty($settings['notify_on_complete']) : true;
        if ($notify) {
            try {
                $title = (!empty($result['ok']) && $delivered > 0) ? 'Campaign completed' : 'Campaign failed';
                $msg = "Campaign #{$id} ({$campaign['name']}): delivered={$delivered}, failed={$failed}, unsubscribed={$unsub}, suppressed={$suppressed}, tracked={$tracked}, total={$total}.";
                if ($warning !== '') { $msg .= ' Warning: ' . $warning; }
                $adminId = (int)$this->getUserId();
                if ($adminId > 0 && method_exists($this->service, 'createNotification')) {
                    $this->service->createNotification($adminId, $title, $msg, 'campaign', $id);
                }
            } catch (\Throwable $e) {
                error_log('Campaign notify failed: ' . $e->getMessage());
            }
        }

        $suffix = $tracked > 0 ? " Tracking links attached: {$tracked}." : '';
        if ($warning !== '') { $suffix .= ' Warning: ' . $warning; }
        if (!empty($result['ok']) && $delivered > 0 && $failed === 0) {
            $this->setFlash('success', "Campaign sent: {$delivered}/{$total} delivered.{$suffix}");
        } elseif ($delivered > 0) {
            $this->setFlash('success', "Campaign partially sent: {$delivered} delivered, {$failed} failed, {$unsub} unsubscribed, {$suppressed} suppressed.{$suffix}");
        } else {
            $this->setFlash('error', "Campaign not delivered. Failed: {$failed}, Unsubscribed: {$unsub}, Suppressed: {$suppressed}. Check provider configuration/logs.{$suffix}");
        }

        return $this->redirect(BASE_URL . '/admin/marketing-campaigns/show/' . $id);
    }

    public function delete()
    {
    $this->requireAdmin();
        $id = (int)($_GET['id'] ?? $_POST['id'] ?? 0);
        if ($id > 0 && $this->service) {
            try {
                $tid = $this->tenantId();
                $this->getPdo()->prepare("DELETE FROM marketing_campaign_recipients WHERE campaign_id = ? AND tenant_id = ?")->execute([$id, $tid]);
                $this->getPdo()->prepare("DELETE FROM marketing_campaigns WHERE id = ? AND tenant_id = ?")->execute([$id, $tid]);
                if ($this->audit) {
                    $this->audit->log('marketing_campaign.delete', $this->getUserId(), $this->getUserRole(), 'campaign', $id, "Deleted campaign #$id");
                }
                $this->setFlash('success', 'Campaign deleted');
            } catch (\Throwable $e) {
                $this->setFlash('error', 'Delete failed: ' . $e->getMessage());
            }
        }
        return $this->redirect(BASE_URL . '/admin/marketing-campaigns');
    }

    public function templates()
    {
    $this->requireAdmin();
        $templates = $this->service ? $this->service->getTemplates() : [];
        return $this->render('admin.marketing_campaigns.templates', [
            'page_title' => 'Campaign Templates',
            'page_heading' => 'Email / SMS / WhatsApp Templates',
            'templates' => $templates
        ]);
    }

    // ----------------------------------------------------------------------
    // Cluster 4 additions: edit, update, pause, resume, cancel, clone,
    // test-send, stats, export, schedule
    // ----------------------------------------------------------------------

    public function edit($id = 0)
    {
    $this->requireAdmin();
        $id = (int) $id ?: (int) ($_GET['id'] ?? 0);
        if (!$id) {
            return $this->redirect(BASE_URL . '/admin/marketing-campaigns');
        }
        $campaign = $this->service ? $this->service->getById($id) : null;
        if (!$campaign) {
            $this->setFlash('error', 'Campaign not found');
            return $this->redirect(BASE_URL . '/admin/marketing-campaigns');
        }
        $templates = $this->service ? $this->service->getTemplates() : [];
        $audience = $this->service ? $this->service->getAudienceList([]) : [];
        return $this->render('admin.marketing_campaigns.edit', [
            'page_title'  => 'Edit Campaign #' . $id,
            'page_heading' => 'Edit Campaign',
            'campaign'    => $campaign,
            'templates'   => $templates,
            'audience'    => $audience,
        ]);
    }

    public function update($id = 0)
    {
    $this->requireAdmin();
        $id = (int) $id ?: (int) ($_POST['id'] ?? 0);
        if (!$id || !$this->service) {
            return $this->redirect(BASE_URL . '/admin/marketing-campaigns');
        }
        $name = trim($_POST['name'] ?? '');
        if (!$name) {
            $this->setFlash('error', 'Name is required');
            return $this->redirect(BASE_URL . '/admin/marketing-campaigns/' . $id . '/edit');
        }
        $this->service->updateCampaign($id, [
            'name'        => $name,
            'description' => $_POST['description'] ?? null,
            'type'        => $_POST['type'] ?? 'email',
            'subject'     => $_POST['subject'] ?? null,
            'content'     => $_POST['content'] ?? '',
            'scheduled_at'=> $_POST['scheduled_at'] ?? null,
        ]);
        $this->setFlash('success', 'Campaign updated');
        return $this->redirect(BASE_URL . '/admin/marketing-campaigns/show/' . $id);
    }

    public function pause($id = 0)
    {
    $this->requireAdmin();
        $id = (int) $id ?: (int) ($_POST['id'] ?? 0);
        if ($id && $this->service) {
            $this->service->pauseCampaign($id);
            $this->setFlash('success', 'Campaign paused');
        }
        return $this->redirect(BASE_URL . '/admin/marketing-campaigns/show/' . $id);
    }

    public function resume($id = 0)
    {
        $this->requireAdmin();
        $id = (int) $id ?: (int) ($_POST['id'] ?? 0);
        if ($id && $this->service) {
            $this->service->resumeCampaign($id);
            $this->setFlash('success', 'Campaign resumed');
        }
        return $this->redirect(BASE_URL . '/admin/marketing-campaigns/show/' . $id);
    }

    public function cancel($id = 0)
    {
    $this->requireAdmin();
        $id = (int) $id ?: (int) ($_POST['id'] ?? 0);
        if ($id && $this->service) {
            $this->service->cancelCampaign($id);
            $this->setFlash('success', 'Campaign cancelled');
        }
        return $this->redirect(BASE_URL . '/admin/marketing-campaigns');
    }

    public function clone($id = 0)
    {
        $this->requireAdmin();
        $id = (int) $id ?: (int) ($_POST['id'] ?? 0);
        if ($id && $this->service) {
            $newId = $this->service->cloneCampaign($id);
            if ($newId) {
                $this->setFlash('success', "Campaign cloned as #$newId");
                return $this->redirect(BASE_URL . '/admin/marketing-campaigns/show/' . $newId);
            }
        }
        return $this->redirect(BASE_URL . '/admin/marketing-campaigns');
    }

    public function testSend($id = 0)
    {
    $this->requireAdmin();
        $id = (int) $id ?: (int) ($_POST['id'] ?? 0);
        if (!$id || !$this->service) {
            return $this->redirect(BASE_URL . '/admin/marketing-campaigns');
        }
        $result = $this->service->testSend($id, 5);
        if ($result['ok']) {
            $this->setFlash('success', 'Test send dispatched to ' . count($result['samples']) . ' recipients');
        } else {
            $this->setFlash('error', $result['error'] ?? 'Test send failed');
        }
        return $this->redirect(BASE_URL . '/admin/marketing-campaigns/show/' . $id);
    }

    public function schedule($id = 0)
    {
        $this->requireAdmin();
        $id = (int) $id ?: (int) ($_POST['id'] ?? 0);
        $sendAt = $_POST['scheduled_at'] ?? '';
        if ($id && $sendAt && $this->service) {
            $this->service->scheduleCampaign($id, $sendAt);
            $this->setFlash('success', "Campaign scheduled for $sendAt");
        }
        return $this->redirect(BASE_URL . '/admin/marketing-campaigns/show/' . $id);
    }

    public function stats($id = 0)
    {
        $this->requireAdmin();
        $id = (int) $id ?: (int) ($_GET['id'] ?? 0);
        if (!$id || !$this->service) {
            return $this->redirect(BASE_URL . '/admin/marketing-campaigns');
        }
        $stats = $this->service->getStats($id);
        if (empty($stats)) {
            $this->setFlash('error', 'Campaign not found');
            return $this->redirect(BASE_URL . '/admin/marketing-campaigns');
        }
        $recipients = $this->service->getRecipients($id, '', 200);
        $campaign = $this->service->getById((int)$id);
        $trackingReport = method_exists($this->service, 'getCampaignTrackingReport')
            ? $this->service->getCampaignTrackingReport((int)$id, 100)
            : ['events' => [], 'totals' => ['open' => 0, 'click' => 0, 'conversion' => 0], 'available' => false];
        if (is_array($campaign)) {
            $stats['converted'] = (int)($campaign['converted_count'] ?? 0);
            $delivered = (int)($stats['delivered'] ?? 0);
            $stats['conversion_rate'] = $delivered > 0 ? round(((int)$stats['converted'] / $delivered) * 100, 1) : 0.0;
        }
        return $this->render('admin.marketing_campaigns.stats', [
            'page_title'  => 'Campaign Stats #' . $id,
            'page_heading' => $stats['campaign']['name'] ?? 'Stats',
            'stats'       => $stats,
            'recipients'  => $recipients,
            'campaign_id' => $id,
            'tracking_report' => $trackingReport,
        ]);
    }

    public function exportRecipients($id = 0)
    {
    $this->requireAdmin();
        $id = (int) $id ?: (int) ($_GET['id'] ?? 0);
        if (!$id || !$this->service) {
            return $this->redirect(BASE_URL . '/admin/marketing-campaigns');
        }
        $csv = $this->service->exportRecipientsCsv($id);
        $filename = 'campaign_' . $id . '_recipients_' . date('Ymd_His') . '.csv';
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        echo $csv;
        exit;
    }

    public function createTrackingLink($id = 0)
    {
        $this->requireAdmin();
        $this->validateCsrfOrFail();
        $id = (int)$id ?: (int)($_POST['id'] ?? 0);
        if (!$id || !$this->service) {
            return $this->redirect(BASE_URL . '/admin/marketing-campaigns');
        }
        $res = $this->service->createManualTrackingRecipient($id, [
            'name' => trim((string)($_POST['recipient_name'] ?? 'Manual Recipient')),
            'contact' => trim((string)($_POST['recipient_contact'] ?? '')),
            'channel' => trim((string)($_POST['recipient_channel'] ?? 'manual')),
        ]);
        if (!empty($res['ok'])) {
            $_SESSION['last_tracking_link'] = [
                'click_url' => (string)($res['click_url'] ?? ''),
                'convert_url' => (string)($res['convert_url'] ?? ''),
                'open_url' => (string)($res['open_url'] ?? ''),
                'recipient_id' => (int)($res['recipient_id'] ?? 0),
            ];
            $this->setFlash('success', 'Tracking link created (recipient #' . (int)($res['recipient_id'] ?? 0) . '). Copy links below.');
        } else {
            $this->setFlash('error', $res['error'] ?? 'Failed to create tracking link.');
        }
        return $this->redirect(BASE_URL . '/admin/marketing-campaigns/show/' . $id);
    }

    public function markConverted($id = 0)
    {
        $this->requireAdmin();
        $this->validateCsrfOrFail();
        $id = (int)$id ?: (int)($_POST['id'] ?? 0);
        $recipientId = (int)($_POST['recipient_id'] ?? 0);
        if (!$id || !$recipientId || !$this->service) {
            $this->setFlash('error', 'Invalid request.');
            return $this->redirect(BASE_URL . '/admin/marketing-campaigns' . ($id ? '/show/' . $id : ''));
        }
        $ok = $this->service->markRecipientConvertedManually($id, $recipientId, 'manual_admin');
        $this->setFlash($ok ? 'success' : 'error', $ok ? 'Recipient marked as converted.' : 'Could not mark converted (missing recipient/migration).');
        return $this->redirect(BASE_URL . '/admin/marketing-campaigns/show/' . $id);
    }
}
