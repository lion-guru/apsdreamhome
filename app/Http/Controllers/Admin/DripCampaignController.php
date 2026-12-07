<?php

namespace App\Http\Controllers\Admin;

use App\Services\Campaign\CampaignService;
use App\Services\AuditService;

class DripCampaignController extends AdminController
{
    use \App\Traits\TenantAwareTrait;
    private $service;
    private $audit;

    public function __construct($db = null, $auth = null, array $config = [])
    {
        parent::__construct($db, $auth, $config);
        try { $this->service = new \App\Services\Campaign\CampaignService($this->db); } catch (\Throwable $e) { $this->service = null; }
        try { $this->audit = new AuditService($this->db); } catch (\Throwable $e) { $this->audit = null; }
    }

    protected function getUserId(): int
    {
        return (int)($_SESSION['admin_id'] ?? $_SESSION['user_id'] ?? 0);
    }

    protected function getUserRole(): string
    {
        return $_SESSION['admin_role'] ?? $_SESSION['role'] ?? '';
    }

    public function index()
    {
        $this->requireAdmin();
        // S284: no queue processing on GET — page views must never mutate
        // enrollments or log sends. Explicit runs go through process().
        $stats = $this->service ? $this->service->getDripStats() : [];
        $campaigns = $this->service ? $this->service->getAllDripCampaigns(20) : [];
        return $this->render('admin.drip_campaigns.index', [
            'page_title' => 'Drip Campaigns',
            'page_heading' => 'Lead Nurturing Drip Campaigns',
            'stats' => $stats,
            'campaigns' => $campaigns,
            'last_process' => []
        ]);
    }

    public function show($id = 0)
    {
        $this->requireAdmin();
        $id = $id ?: (int)($_GET['id'] ?? 0);
        if (!$this->service || !$id) {
            return $this->redirect(BASE_URL . '/admin/drip-campaigns');
        }
        $campaign = $this->service->getDripCampaignById($id);
        if (!$campaign) {
            $this->setFlash('error', 'Campaign not found');
            return $this->redirect(BASE_URL . '/admin/drip-campaigns');
        }
        $emails = $this->service->getDripEmails($id);
        $enrollments = $this->service->getDripEnrollments($id, 30);
        return $this->render('admin.drip_campaigns.show', [
            'page_title' => $campaign['name'],
            'page_heading' => $campaign['name'],
            'campaign' => $campaign,
            'emails' => $emails,
            'enrollments' => $enrollments,
            'variantStats' => $this->service->getVariantStats((int)$id)
        ]);
    }

    public function create()
    {
        $this->requireAdmin();
        return $this->render('admin.drip_campaigns.create', [
            'page_title' => 'Create Drip Campaign',
            'page_heading' => 'Create Drip Campaign'
        ]);
    }

    public function store()
    {
        $this->requireAdmin();
        if (!$this->service) {
            $this->setFlash('error', 'Service unavailable');
            return $this->redirect(BASE_URL . '/admin/drip-campaigns');
        }
        $name = trim($_POST['name'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $trigger = $_POST['trigger_event'] ?? 'new_lead';
        $status = $_POST['status'] ?? 'draft';
        if (!$name) {
            $this->setFlash('error', 'Name is required');
            return $this->redirect(BASE_URL . '/admin/drip-campaigns/create');
        }
        $campaignId = $this->service->createDripCampaign([
            'name' => $name,
            'description' => $description,
            'trigger_event' => $trigger,
            'status' => $status,
            'is_ab_test' => !empty($_POST['is_ab_test']) ? 1 : 0,
            'created_by' => $this->getUserId()
        ]);

        $emails = $_POST['emails'] ?? [];
        $order = 1;
        foreach ($emails as $e) {
            if (!empty($e['subject']) && !empty($e['body'])) {
                $this->service->addEmail($campaignId, [
                    'sequence_order' => $order++,
                    'delay_days' => (int)($e['delay_days'] ?? 0),
                    'delay_hours' => (int)($e['delay_hours'] ?? 0),
                    'subject' => $e['subject'],
                    'variant_subject' => $e['variant_subject'] ?? null,
                    'body' => $e['body'],
                    'channel' => $e['channel'] ?? 'email'
                ]);
            }
        }
        if ($this->audit) {
            $this->audit->log('drip_campaign.create', $this->getUserId(), $this->getUserRole(), 'drip_campaign', $campaignId, "Created drip campaign: $name");
        }
        $this->setFlash('success', "Campaign #$campaignId created with $order emails");
        return $this->redirect(BASE_URL . '/admin/drip-campaigns/show/' . $campaignId);
    }

    public function process()
    {
        $this->requireAdmin();
        if ($this->service) {
            $result = $this->service->processDripQueue(200);
            $this->setFlash('success', "Processed {$result['processed']} enrollments, sent {$result['sent']} emails, completed {$result['completed']}");
        }
        return $this->redirect(BASE_URL . '/admin/drip-campaigns');
    }

    public function toggle()
    {
        $this->requireAdmin();
        $id = (int)($_POST['id'] ?? $_GET['id'] ?? 0);
        if ($this->service && $id) {
            $campaign = $this->service->getDripCampaignById($id);
            if ($campaign) {
                $newStatus = $campaign['status'] === 'active' ? 'paused' : 'active';
                $this->pdo()->prepare("UPDATE drip_campaigns SET status = ? WHERE id = ? AND tenant_id = ?")->execute([$newStatus, $id, $this->tenantId()]);
                $this->setFlash('success', "Campaign $newStatus");
            }
        }
        return $this->redirect(BASE_URL . '/admin/drip-campaigns');
    }

    public function delete()
    {
        $this->requireAdmin();
        $id = (int)($_POST['id'] ?? $_GET['id'] ?? 0);
        if ($this->service && $id) {
            try {
                $tid = $this->tenantId();
                $this->pdo()->prepare("DELETE FROM drip_email_log WHERE campaign_id = ? AND tenant_id = ?")->execute([$id, $tid]);
                $this->pdo()->prepare("DELETE FROM drip_enrollments WHERE campaign_id = ? AND tenant_id = ?")->execute([$id, $tid]);
                $this->pdo()->prepare("DELETE FROM drip_emails WHERE campaign_id = ? AND tenant_id = ?")->execute([$id, $tid]);
                $this->pdo()->prepare("DELETE FROM drip_campaigns WHERE id = ? AND tenant_id = ?")->execute([$id, $tid]);
                $this->setFlash('success', 'Campaign deleted');
            } catch (\Throwable $e) {
                $this->setFlash('error', 'Delete failed: ' . $e->getMessage());
            }
        }
        return $this->redirect(BASE_URL . '/admin/drip-campaigns');
    }

    private function pdo(): \PDO
    {
        $pdo = $this->db->getPdo();
        if ($pdo instanceof \PDO) return $pdo;
        throw new \RuntimeException('No PDO connection available');
    }
}
