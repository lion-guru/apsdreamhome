<?php

namespace App\Http\Controllers\Admin;

/**
 * ChannelPartnerController — admin management of external channel partners.
 *
 * Partners (property dealers, lawyers, brokers) refer leads and earn commission
 * on converted bookings. They are NOT system users — they have their own
 * partner portal at /channel-partner/* with a separate login.
 */
class ChannelPartnerController extends AdminController
{
    use \App\Traits\TenantAwareTrait;

    public function index()
    {
        $this->requireAdmin();
        $tid = (int) $this->tenantId();
        $tidSql = $tid > 1 ? " AND tenant_id = ?" : "";
        $tidParam = $tid > 1 ? [$tid] : [];

        $status = trim((string) ($_GET['status'] ?? ''));
        $where = "cp.tenant_id = ?";
        $params = [$tid];
        if (in_array($status, ['pending', 'active', 'suspended', 'rejected'], true)) {
            $where .= " AND cp.status = ?";
            $params[] = $status;
        }

        $db = \App\Core\Database\Database::getInstance();
        $partners = $db->fetchAll(
            "SELECT cp.*, COUNT(r.id) AS submitted_leads
             FROM channel_partners cp
             LEFT JOIN referrals r ON r.partner_id = cp.id
             WHERE {$where}
             GROUP BY cp.id
             ORDER BY cp.created_at DESC LIMIT 100",
            $params
        ) ?: [];

        $stats = [
            'total' => count($partners),
            'pending' => array_reduce($partners, fn($c, $p) => $c + (($p['status'] ?? '') === 'pending' ? 1 : 0), 0),
            'active' => array_reduce($partners, fn($c, $p) => $c + (($p['status'] ?? '') === 'active' ? 1 : 0), 0),
            'rejected' => array_reduce($partners, fn($c, $p) => $c + (($p['status'] ?? '') === 'rejected' ? 1 : 0), 0),
        ];

        return $this->render('admin/channel_partners/index', [
            'page_title' => 'Channel Partners',
            'partners' => $partners,
            'stats' => $stats,
            'status_filter' => $status,
        ]);
    }

    public function create()
    {
        $this->requireAdmin();
        $code = strtoupper(substr(md5(uniqid()), 0, 8));
        return $this->render('admin/channel_partners/create', [
            'page_title' => 'Register Channel Partner',
            'default_code' => $code,
        ]);
    }

    public function store()
    {
        $this->requireAdmin();
        $this->validateCsrfOrFail();

        $name = trim((string) ($_POST['name'] ?? ''));
        $phone = trim((string) ($_POST['phone'] ?? ''));
        $email = trim((string) ($_POST['email'] ?? ''));
        $commissionRate = max(0.0, min(50.0, (float) ($_POST['commission_rate'] ?? 1.0)));
        $referralCode = trim((string) ($_POST['referral_code'] ?? ''));
        if ($referralCode === '') {
            $referralCode = strtoupper(substr(md5(uniqid()), 0, 8));
        }

        if ($name === '' || $phone === '') {
            $this->setFlash('error', 'Name and phone are required.');
            $this->redirect('/admin/channel-partners/create');
            return;
        }

        $tid = (int) $this->tenantId();
        $db = \App\Core\Database\Database::getInstance()->getConnection();

        try {
            $db->beginTransaction();
            $db->prepare(
                "INSERT INTO channel_partners (tenant_id, name, phone, email, commission_rate, referral_code, status)
                 VALUES (?, ?, ?, ?, ?, ?, 'pending')"
            )->execute([$tid, $name, $phone, $email ?: null, $commissionRate, $referralCode]);
            $partnerId = (int) $db->lastInsertId();
            $db->commit();

            $this->setFlash('success', "Channel partner '{$name}' registered (pending approval).");
        } catch (\Throwable $e) {
            $db->rollBack();
            error_log('Admin ChannelPartnerController::store failed: ' . $e->getMessage());
            $this->setFlash('error', 'Registration failed. Please try again.');
        }
        $this->redirect('/admin/channel-partners');
    }

    public function show($id)
    {
        $this->requireAdmin();
        $tid = (int) $this->tenantId();
        $db = \App\Core\Database\Database::getInstance();

        $partner = $db->fetchOne(
            "SELECT * FROM channel_partners WHERE id = ? AND tenant_id = ? LIMIT 1",
            [(int) $id, $tid]
        );
        if (!$partner) {
            $this->setFlash('error', 'Partner not found.');
            $this->redirect('/admin/channel-partners');
            return;
        }

        $leads = $db->fetchAll(
            "SELECT r.*, u.name as referrer_name
             FROM referrals r
             LEFT JOIN users u ON r.referrer_id = u.id
             WHERE r.partner_id = ? AND r.tenant_id = ?
             ORDER BY r.created_at DESC LIMIT 50",
            [(int) $id, (int) ($partner['tenant_id'] ?? $tid)]
        ) ?: [];

        return $this->render('admin/channel_partners/show', [
            'page_title' => 'Partner: ' . htmlspecialchars($partner['name']),
            'partner' => $partner,
            'leads' => $leads,
        ]);
    }

    public function approve($id)
    {
        $this->requireAdmin();
        $this->validateCsrfOrFail();
        $tid = (int) $this->tenantId();
        $db = \App\Core\Database\Database::getInstance()->getConnection();

        $db->prepare(
            "UPDATE channel_partners SET status = 'active' WHERE id = ? AND tenant_id = ? AND status = 'pending'"
        )->execute([(int) $id, $tid]);

        $this->setFlash('success', 'Partner approved.');
        $this->redirect('/admin/channel-partners/' . $id);
    }

    public function reject($id)
    {
        $this->requireAdmin();
        $this->validateCsrfOrFail();
        $tid = (int) $this->tenantId();
        $db = \App\Core\Database\Database::getInstance()->getConnection();

        $db->prepare(
            "UPDATE channel_partners SET status = 'rejected' WHERE id = ? AND tenant_id = ? AND status = 'pending'"
        )->execute([(int) $id, $tid]);

        $this->setFlash('success', 'Partner rejected.');
        $this->redirect('/admin/channel-partners/' . $id);
    }
}
