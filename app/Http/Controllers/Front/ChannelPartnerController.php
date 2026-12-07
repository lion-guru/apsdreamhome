<?php

namespace App\Http\Controllers\Front;

use App\Core\Middleware\TenantContext;
use App\Http\Controllers\BaseController;

/**
 * ChannelPartnerController — partner portal for external channel partners.
 *
 * Partners (property dealers, lawyers, brokers) log in here to:
 *   - View dashboard stats
   - Submit new leads
   - View submitted leads status
   - View commission earnings
 */
class ChannelPartnerController extends BaseController
{
    use \App\Traits\TenantAwareTrait;

    private function requirePartner()
    {
        @session_start();
        // Dedicated partner_id session key — NEVER user_id (that key belongs
        // to users-table accounts; overloading it let partner sessions reach
        // user-only endpoints whose numeric ids collide). Status is
        // re-validated every request so suspension/rejection cuts access
        // immediately, not only at next login.
        if (empty($_SESSION['partner_id']) || ($_SESSION['role'] ?? '') !== 'channel_partner') {
            $_SESSION['error'] = 'Please login as a channel partner to access this page.';
            $this->redirect('/channel-partner/login');
            return false;
        }
        $tid = (int) TenantContext::getId();
        $tidSql = $tid > 1 ? " AND tenant_id = ?" : "";
        $partner = \App\Core\Database\Database::getInstance()->fetchOne(
            "SELECT id, status FROM channel_partners WHERE id = ? AND status = 'active'{$tidSql} LIMIT 1",
            $tid > 1 ? [(int) $_SESSION['partner_id'], $tid] : [(int) $_SESSION['partner_id']]
        );
        if (!$partner) {
            unset($_SESSION['partner_id'], $_SESSION['role'], $_SESSION['partner_name']);
            $_SESSION['error'] = 'Your partner access is not active. Please login again or contact the desk.';
            $this->redirect('/channel-partner/login');
            return false;
        }
        return true;
    }

    /**
     * Partner identity model (v1 completion): partners are NOT users-table
     * accounts (admin register in Admin\ChannelPartnerController). Login is
     * phone + referral_code against an ACTIVE channel_partners row; the
     * session then carries partner_id = channel_partners.id + role
     * 'channel_partner', which is exactly what dashboard()/leads() query by.
     */
    public function login()
    {
        @session_start();
        if (!empty($_SESSION['partner_id']) && ($_SESSION['role'] ?? '') === 'channel_partner') {
            $this->redirect('/channel-partner/dashboard');
            return;
        }
        return $this->render('channel_partner/login', [
            'page_title' => 'Partner Login',
        ], 'layouts/partner');
    }

    public function doLogin()
    {
        $this->validateCsrfOrFail();
        $phone = trim((string) ($_POST['phone'] ?? ''));
        $code = strtoupper(trim((string) ($_POST['referral_code'] ?? '')));
        if ($phone === '' || $code === '') {
            $this->setFlash('error', 'Phone and referral code are required.');
            $this->redirect('/channel-partner/login');
            return;
        }
        // Throttle: max 10 failed attempts per phone+IP per 15 minutes.
        // Stored as sha256(phone|ip) hashes only — no raw phone/IP at rest.
        $attemptKey = hash('sha256', $phone . '|' . (string) ($_SERVER['REMOTE_ADDR'] ?? ''));
        $db = \App\Core\Database\Database::getInstance();
        $recentAttempts = (int) ($db->fetchOne(
            "SELECT COUNT(*) AS c FROM partner_login_attempts WHERE attempt_key = ? AND created_at >= DATE_SUB(NOW(), INTERVAL 15 MINUTE)",
            [$attemptKey]
        )['c'] ?? 0);
        if ($recentAttempts >= 10) {
            $this->setFlash('error', 'Too many login attempts. Please wait 15 minutes and try again.');
            $this->redirect('/channel-partner/login');
            return;
        }

        $tid = (int) TenantContext::getId();
        $tidSql = $tid > 1 ? " AND tenant_id = ?" : "";
        $partner = $db->fetchOne(
            "SELECT * FROM channel_partners WHERE phone = ? AND referral_code = ? AND status = 'active'{$tidSql} LIMIT 1",
            $tid > 1 ? [$phone, $code, $tid] : [$phone, $code]
        );
        if (!$partner) {
            $db->insert('partner_login_attempts', ['attempt_key' => $attemptKey]);
            $this->setFlash('error', 'Invalid phone or referral code, or partner not yet approved.');
            $this->redirect('/channel-partner/login');
            return;
        }
        $db->execute("DELETE FROM partner_login_attempts WHERE attempt_key = ?", [$attemptKey]);
        // Opportunistic prune of stale attempt rows (older than a day).
        try {
            $db->execute("DELETE FROM partner_login_attempts WHERE created_at < DATE_SUB(NOW(), INTERVAL 1 DAY) LIMIT 500");
        } catch (\Throwable $e) {
            // prune is best-effort only
        }
        @session_start();
        session_regenerate_id(true);
        $_SESSION['partner_id'] = (int) $partner['id'];
        $_SESSION['role'] = 'channel_partner';
        $_SESSION['partner_name'] = $partner['name'] ?? '';
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        $this->redirect('/channel-partner/dashboard');
    }

    public function register()
    {
        @session_start();
        if (!empty($_SESSION['partner_id']) && ($_SESSION['role'] ?? '') === 'channel_partner') {
            $this->redirect('/channel-partner/dashboard');
            return;
        }
        return $this->render('channel_partner/register', [
            'page_title' => 'Partner Registration',
        ], 'layouts/partner');
    }

    public function doRegister()
    {
        $this->validateCsrfOrFail();
        $name = mb_substr(trim((string) ($_POST['name'] ?? '')), 0, 200);
        $phone = mb_substr(trim((string) ($_POST['phone'] ?? '')), 0, 20);
        $email = mb_substr(trim((string) ($_POST['email'] ?? '')), 0, 200);
        if ($name === '' || $phone === '') {
            $this->setFlash('error', 'Name and phone are required.');
            $this->redirect('/channel-partner/register');
            return;
        }
        $tid = (int) TenantContext::getId();
        if ($tid <= 0) {
            $tid = 1;
        }
        // Duplicate active/pending registration for the same phone is rejected
        // (approval queue stays clean; referral_code is unique by schema).
        $dupSql = $tid > 1 ? " AND tenant_id = ?" : "";
        $dupParams = [$phone];
        if ($tid > 1) {
            $dupParams[] = $tid;
        }
        $duplicate = \App\Core\Database\Database::getInstance()->fetchOne(
            "SELECT id FROM channel_partners WHERE phone = ? AND status IN ('pending','active'){$dupSql} LIMIT 1",
            $dupParams
        );
        if ($duplicate) {
            $this->setFlash('error', 'This phone number is already registered as a channel partner. Please login or contact the desk.');
            $this->redirect('/channel-partner/register');
            return;
        }
        // 64-bit CSPRNG code (16 hex chars; column is varchar(20)).
        $code = strtoupper(bin2hex(random_bytes(8)));
        try {
            \App\Core\Database\Database::getInstance()->insert('channel_partners', [
                'tenant_id' => $tid,
                'name' => $name,
                'phone' => $phone,
                'email' => $email !== '' ? $email : null,
                'commission_rate' => 1.00,
                'status' => 'pending',
                'referral_code' => $code,
            ]);
            $this->setFlash('success', 'Registration received (pending approval). Your referral code is ' . $code . ' — save it; you will need it with your phone number to log in once approved.');
        } catch (\Throwable $e) {
            error_log('ChannelPartnerController::doRegister: ' . $e->getMessage());
            $this->setFlash('error', 'Registration failed. Please try again.');
            $this->redirect('/channel-partner/register');
            return;
        }
        $this->redirect('/channel-partner/login');
    }

    public function logout()
    {
        @session_start();
        $this->validateCsrfOrFail();
        unset($_SESSION['partner_id'], $_SESSION['role'], $_SESSION['partner_name']);
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_destroy();
        }
        $this->redirect('/channel-partner/login');
    }

    public function dashboard()
    {
        if (!$this->requirePartner()) {
            return;
        }
        $userId = (int) $_SESSION['partner_id'];
        $tid = (int) TenantContext::getId();
        $tidSql = $tid > 1 ? " AND tenant_id = ?" : "";
        $params = [$userId];
        if ($tid > 1) {
            $params[] = $tid;
        }

        $db = \App\Core\Database\Database::getInstance();

        $partner = $db->fetchOne(
            "SELECT * FROM channel_partners WHERE id = ?{$tidSql} LIMIT 1",
            $params
        );
        if (!$partner) {
            $this->setFlash('error', 'Partner profile not found.');
            $this->redirect('/channel-partner/login');
            return;
        }

        $totalLeadsRow = $db->fetchOne(
            "SELECT COUNT(*) AS c FROM referrals WHERE partner_id = ?{$tidSql}",
            array_merge([$partner['id']], $tid > 1 ? [$tid] : [])
        );
        $totalLeads = (int) ($totalLeadsRow['c'] ?? 0);

        $convertedLeadsRow = $db->fetchOne(
            "SELECT COUNT(*) AS c FROM referrals WHERE partner_id = ? AND status = 'converted'{$tidSql}",
            array_merge([$partner['id']], $tid > 1 ? [$tid] : [])
        );
        $convertedLeads = (int) ($convertedLeadsRow['c'] ?? 0);

        // Commission shown is the partner register's own counter — the MLM
        // ledger keys beneficiaries by users.id, which partners are not, so
        // summing it by partner id would show a coincidental user's total.
        $totalCommission = (float) ($partner['total_commission'] ?? 0);

        $recentLeads = $db->fetchAll(
            "SELECT * FROM referrals WHERE partner_id = ?{$tidSql} ORDER BY created_at DESC LIMIT 10",
            array_merge([$partner['id']], $tid > 1 ? [$tid] : [])
        ) ?: [];

        $referralLink = (defined('BASE_URL') ? BASE_URL : '') . '/channel-partner/register?ref=' . urlencode($partner['referral_code'] ?? '');

        return $this->render('channel_partner/dashboard', [
            'page_title' => 'Partner Dashboard',
            'partner' => $partner,
            'total_leads' => $totalLeads,
            'converted_leads' => $convertedLeads,
            'total_commission' => $totalCommission,
            'recent_leads' => $recentLeads,
            'referral_link' => $referralLink,
        ], 'layouts/partner');
    }

    public function submitLead()
    {
        if (!$this->requirePartner()) {
            return;
        }
        $this->validateCsrfOrFail();

        $leadName = mb_substr(trim((string) ($_POST['lead_name'] ?? '')), 0, 255);
        $leadPhone = mb_substr(trim((string) ($_POST['lead_phone'] ?? '')), 0, 50);
        $leadEmail = mb_substr(trim((string) ($_POST['lead_email'] ?? '')), 0, 255);
        $leadInterest = mb_substr(trim((string) ($_POST['lead_interest'] ?? '')), 0, 255);
        $leadBudget = (float) ($_POST['lead_budget'] ?? 0);

        if ($leadName === '' || $leadPhone === '') {
            $this->setFlash('error', 'Lead name and phone are required.');
            $this->redirect('/channel-partner/dashboard');
            return;
        }
        if (!is_finite($leadBudget) || $leadBudget < 0 || $leadBudget > 100000000) {
            $this->setFlash('error', 'Lead budget must be between 0 and ₹10 crore.');
            $this->redirect('/channel-partner/dashboard');
            return;
        }

        $tid = (int) $this->tenantId();
        $tidSql = $tid > 1 ? " AND tenant_id = ?" : "";
        $partner = \App\Core\Database\Database::getInstance()->fetchOne(
            "SELECT * FROM channel_partners WHERE id = ?{$tidSql} LIMIT 1",
            array_merge([(int) $_SESSION['partner_id']], $tid > 1 ? [$tid] : [])
        );

        if (!$partner) {
            $this->setFlash('error', 'Partner profile not found.');
            $this->redirect('/channel-partner/dashboard');
            return;
        }

        // Integrity guards: same lead phone from same partner within 24h is
        // a duplicate; max 20 lead submissions per partner per hour.
        $dupCheck = \App\Core\Database\Database::getInstance()->fetchOne(
            "SELECT id FROM referrals
             WHERE partner_id = ? AND referred_phone = ? AND created_at >= DATE_SUB(NOW(), INTERVAL 24 HOUR) LIMIT 1",
            [(int) $partner['id'], $leadPhone]
        );
        if ($dupCheck) {
            $this->setFlash('error', 'This lead phone was already submitted in the last 24 hours.');
            $this->redirect('/channel-partner/dashboard');
            return;
        }
        $hourCount = (int) (\App\Core\Database\Database::getInstance()->fetchOne(
            "SELECT COUNT(*) AS c FROM referrals WHERE partner_id = ? AND created_at >= DATE_SUB(NOW(), INTERVAL 1 HOUR)",
            [(int) $partner['id']]
        )['c'] ?? 0);
        if ($hourCount >= 20) {
            $this->setFlash('error', 'Lead submission limit reached for this hour. Please try again later.');
            $this->redirect('/channel-partner/dashboard');
            return;
        }

        $db = \App\Core\Database\Database::getInstance()->getConnection();
        try {
            $db->beginTransaction();
            $db->prepare(
                "INSERT INTO referrals (tenant_id, partner_id, referrer_id, referred_email, referred_name, referred_phone, lead_interest, lead_budget, referral_code, status, created_at)
                 VALUES (?, ?, 0, ?, ?, ?, ?, ?, ?, 'pending', NOW())"
            )->execute([
                (int) ($partner['tenant_id'] ?? $tid),
                $partner['id'],
                $leadEmail ?: null,
                $leadName,
                $leadPhone,
                $leadInterest !== '' ? $leadInterest : null,
                $leadBudget > 0 ? $leadBudget : null,
                $partner['referral_code'],
            ]);
            $db->commit();
            $this->setFlash('success', "Lead '{$leadName}' submitted successfully.");
        } catch (\Throwable $e) {
            $db->rollBack();
            error_log('ChannelPartnerController::submitLead: ' . $e->getMessage());
            $this->setFlash('error', 'Failed to submit the lead. Please try again.');
        }
        $this->redirect('/channel-partner/dashboard');
    }

    public function leads()
    {
        if (!$this->requirePartner()) {
            return;
        }
        $userId = (int) $_SESSION['partner_id'];
        $tid = (int) TenantContext::getId();
        $tidSql = $tid > 1 ? " AND tenant_id = ?" : "";
        $params = [$userId];
        if ($tid > 1) {
            $params[] = $tid;
        }

        $db = \App\Core\Database\Database::getInstance();

        $leads = $db->fetchAll(
            "SELECT * FROM referrals WHERE partner_id = ?{$tidSql} ORDER BY created_at DESC LIMIT 50",
            array_merge([$userId], $tid > 1 ? [$tid] : [])
        ) ?: [];

        return $this->render('channel_partner/leads', [
            'page_title' => 'My Leads',
            'leads' => $leads,
        ], 'layouts/partner');
    }
}
