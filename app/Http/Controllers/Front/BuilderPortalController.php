<?php

namespace App\Http\Controllers\Front;

use App\Core\Middleware\TenantContext;
use App\Http\Controllers\BaseController;

/**
 * BuilderPortalController — Builder Portal Phase-2 v1 (builder login +
 * project listing applications).
 *
 * Auth model mirrors ChannelPartnerController: a SEPARATE session key
 * (builder_account_id + role 'builder_portal', NEVER user_id), password_hash
 * phone+password login, status re-validated on every request, and a
 * sha256(phone|ip) attempt throttle (builder_login_attempts, 10 per 15 min).
 *
 * Account creation is gated on the developers register: registration only
 * succeeds when an ACTIVE developers row exists with the same (normalized)
 * phone, i.e. the firm was already approved at /admin/builder-onboarding
 * or entered by an admin. Builders without such a row are sent to
 * /builder-apply first, so the portal cannot be used to squat a firm name
 * ahead of the onboarding desk.
 */
class BuilderPortalController extends BaseController
{
    use \App\Traits\TenantAwareTrait;

    /** Digits-only phone normalization (matches BuilderApplyController). */
    private function normalizePhone(string $raw): string
    {
        return preg_replace('/\D+/', '', trim($raw)) ?? '';
    }

    private function tenantIdOrDefault(): int
    {
        $tid = (int) TenantContext::getId();
        return $tid > 0 ? $tid : 1;
    }

    /**
     * Active builder_account row for the current session, or false after
     * redirecting to the portal login. Status is re-checked every request
     * so suspending an account cuts access immediately, not at next login.
     *
     * @return array<string, mixed>|false
     */
    private function requireBuilder()
    {
        @session_start();
        if (empty($_SESSION['builder_account_id']) || ($_SESSION['role'] ?? '') !== 'builder_portal') {
            $_SESSION['error'] = 'Please login as a builder to access this page.';
            $this->redirect('/builder-portal/login');
            return false;
        }
        $tid = $this->tenantIdOrDefault();
        $tidSql = $tid > 1 ? ' AND tenant_id = ?' : '';
        $account = \App\Core\Database\Database::getInstance()->fetchOne(
            "SELECT id, tenant_id, developer_id, firm_name, phone, status FROM builder_accounts WHERE id = ? AND status = 'active'{$tidSql} LIMIT 1",
            $tid > 1 ? [(int) $_SESSION['builder_account_id'], $tid] : [(int) $_SESSION['builder_account_id']]
        );
        if (!$account) {
            unset($_SESSION['builder_account_id'], $_SESSION['role'], $_SESSION['builder_firm_name'], $_SESSION['builder_developer_id']);
            $_SESSION['error'] = 'Your builder access is not active. Please login again or contact the desk.';
            $this->redirect('/builder-portal/login');
            return false;
        }
        return $account;
    }

    public function register()
    {
        @session_start();
        if (!empty($_SESSION['builder_account_id']) && ($_SESSION['role'] ?? '') === 'builder_portal') {
            $this->redirect('/builder-portal/dashboard');
            return;
        }
        return $this->render('builder_portal/register', [
            'page_title' => 'Builder Registration',
        ], 'layouts/partner');
    }

    public function doRegister()
    {
        $this->validateCsrfOrFail();

        $firmName = mb_substr(trim((string) ($_POST['firm_name'] ?? '')), 0, 150);
        $phone = $this->normalizePhone((string) ($_POST['phone'] ?? ''));
        $password = (string) ($_POST['password'] ?? '');

        if ($firmName === '') {
            $this->setFlash('error', 'Firm / company name is required.');
            $this->redirect('/builder-portal/register');
            return;
        }
        if (strlen($phone) < 10 || strlen($phone) > 15) {
            $this->setFlash('error', 'Please enter a valid phone number (10–15 digits).');
            $this->redirect('/builder-portal/register');
            return;
        }
        if (strlen($password) < 8) {
            $this->setFlash('error', 'Password must be at least 8 characters.');
            $this->redirect('/builder-portal/register');
            return;
        }

        $tid = $this->tenantIdOrDefault();
        $db = \App\Core\Database\Database::getInstance();
        $tidSql = $tid > 1 ? ' AND tenant_id = ?' : '';
        $tidParams = $tid > 1 ? [$tid] : [];

        // Gate: an approved (active) register row must already exist for
        // this phone. Matching is on the normalized digits exactly — the
        // register stores the digits submitted at /builder-apply or by an
        // admin, so the builder should register with the same number.
        $developer = $db->fetchOne(
            "SELECT id, name, tenant_id FROM developers WHERE phone = ? AND status = 'active'{$tidSql} LIMIT 1",
            array_merge([$phone], $tidParams)
        );
        if (!$developer) {
            $this->setFlash('error', 'No approved builder record for this phone — apply first at /builder-apply');
            $this->redirect('/builder-portal/register');
            return;
        }

        $existing = $db->fetchOne(
            "SELECT id FROM builder_accounts WHERE phone = ?{$tidSql} LIMIT 1",
            array_merge([$phone], $tidParams)
        );
        if ($existing) {
            $this->setFlash('error', 'An account already exists for this phone. Please login instead.');
            $this->redirect('/builder-portal/register');
            return;
        }

        try {
            $db->insert('builder_accounts', [
                'tenant_id' => (int) ($developer['tenant_id'] ?? $tid),
                'developer_id' => (int) $developer['id'],
                'firm_name' => $firmName,
                'phone' => $phone,
                'password_hash' => password_hash($password, PASSWORD_DEFAULT),
                'status' => 'active',
            ]);
            $this->setFlash('success', 'Account created. You can now login with your phone and password.');
        } catch (\Throwable $e) {
            error_log('BuilderPortalController::doRegister: ' . $e->getMessage());
            $this->setFlash('error', 'Registration failed. Please try again.');
            $this->redirect('/builder-portal/register');
            return;
        }
        $this->redirect('/builder-portal/login');
    }

    public function login()
    {
        @session_start();
        if (!empty($_SESSION['builder_account_id']) && ($_SESSION['role'] ?? '') === 'builder_portal') {
            $this->redirect('/builder-portal/dashboard');
            return;
        }
        return $this->render('builder_portal/login', [
            'page_title' => 'Builder Login',
        ], 'layouts/partner');
    }

    public function doLogin()
    {
        $this->validateCsrfOrFail();

        $phone = $this->normalizePhone((string) ($_POST['phone'] ?? ''));
        $password = (string) ($_POST['password'] ?? '');
        if ($phone === '' || $password === '') {
            $this->setFlash('error', 'Phone and password are required.');
            $this->redirect('/builder-portal/login');
            return;
        }

        $db = \App\Core\Database\Database::getInstance();

        // Throttle: max 10 failed attempts per phone+IP per 15 minutes.
        // Stored as sha256(phone|ip) hashes only — no raw phone/IP at rest.
        // Guarded so a missing throttle table can never fatal the login.
        $attemptKey = hash('sha256', $phone . '|' . (string) ($_SERVER['REMOTE_ADDR'] ?? ''));
        try {
            $recentAttempts = (int) ($db->fetchOne(
                "SELECT COUNT(*) AS c FROM builder_login_attempts WHERE attempt_key = ? AND created_at >= DATE_SUB(NOW(), INTERVAL 15 MINUTE)",
                [$attemptKey]
            )['c'] ?? 0);
            if ($recentAttempts >= 10) {
                $this->setFlash('error', 'Too many login attempts. Please wait 15 minutes and try again.');
                $this->redirect('/builder-portal/login');
                return;
            }
        } catch (\Throwable $e) {
            error_log('BuilderPortalController::doLogin throttle check: ' . $e->getMessage());
        }

        $tid = $this->tenantIdOrDefault();
        $tidSql = $tid > 1 ? ' AND tenant_id = ?' : '';
        $account = $db->fetchOne(
            "SELECT * FROM builder_accounts WHERE phone = ? AND status = 'active'{$tidSql} LIMIT 1",
            $tid > 1 ? [$phone, $tid] : [$phone]
        );

        if (!$account || !password_verify($password, (string) ($account['password_hash'] ?? ''))) {
            try {
                $db->insert('builder_login_attempts', ['attempt_key' => $attemptKey]);
            } catch (\Throwable $e) {
                error_log('BuilderPortalController::doLogin attempt log: ' . $e->getMessage());
            }
            $this->setFlash('error', 'Invalid phone or password, or account not yet active.');
            $this->redirect('/builder-portal/login');
            return;
        }

        try {
            $db->execute('DELETE FROM builder_login_attempts WHERE attempt_key = ?', [$attemptKey]);
            $db->execute('UPDATE builder_accounts SET last_login_at = NOW() WHERE id = ?', [(int) $account['id']]);
            // Opportunistic prune of stale attempt rows (older than a day).
            $db->execute("DELETE FROM builder_login_attempts WHERE created_at < DATE_SUB(NOW(), INTERVAL 1 DAY) LIMIT 500");
        } catch (\Throwable $e) {
            error_log('BuilderPortalController::doLogin cleanup: ' . $e->getMessage());
        }

        @session_start();
        session_regenerate_id(true);
        $_SESSION['builder_account_id'] = (int) $account['id'];
        $_SESSION['builder_developer_id'] = (int) $account['developer_id'];
        $_SESSION['builder_firm_name'] = (string) ($account['firm_name'] ?? '');
        $_SESSION['role'] = 'builder_portal';
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        $this->redirect('/builder-portal/dashboard');
    }

    public function logout()
    {
        @session_start();
        $this->validateCsrfOrFail();
        unset($_SESSION['builder_account_id'], $_SESSION['builder_developer_id'], $_SESSION['builder_firm_name'], $_SESSION['role']);
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_destroy();
        }
        $this->redirect('/builder-portal/login');
    }

    public function dashboard()
    {
        $account = $this->requireBuilder();
        if ($account === false) {
            return;
        }

        $tid = $this->tenantIdOrDefault();
        $tidSql = $tid > 1 ? ' AND tenant_id = ?' : '';
        $db = \App\Core\Database\Database::getInstance();

        $firm = $db->fetchOne(
            "SELECT * FROM developers WHERE id = ?{$tidSql} LIMIT 1",
            $tid > 1 ? [(int) $account['developer_id'], $tid] : [(int) $account['developer_id']]
        ) ?: [];

        $listings = $db->fetchAll(
            "SELECT * FROM builder_project_listings WHERE account_id = ?{$tidSql} ORDER BY created_at DESC LIMIT 50",
            $tid > 1 ? [(int) $account['id'], $tid] : [(int) $account['id']]
        ) ?: [];

        $counts = ['total' => count($listings), 'pending' => 0, 'approved' => 0, 'rejected' => 0];
        foreach ($listings as $listing) {
            $status = (string) ($listing['status'] ?? '');
            if (isset($counts[$status])) {
                $counts[$status]++;
            }
        }

        return $this->render('builder_portal/dashboard', [
            'page_title' => 'Builder Dashboard',
            'account' => $account,
            'firm' => $firm,
            'listings' => $listings,
            'counts' => $counts,
        ], 'layouts/partner');
    }

    public function submitListing()
    {
        $account = $this->requireBuilder();
        if ($account === false) {
            return;
        }
        $this->validateCsrfOrFail();

        $projectName = mb_substr(trim((string) ($_POST['project_name'] ?? '')), 0, 200);
        $city = mb_substr(trim((string) ($_POST['city'] ?? '')), 0, 100);
        $projectType = mb_substr(trim((string) ($_POST['project_type'] ?? '')), 0, 50);
        $description = mb_substr(trim((string) ($_POST['description'] ?? '')), 0, 10000);
        $reraNumber = mb_substr(trim((string) ($_POST['rera_number'] ?? '')), 0, 50);
        $totalPlotsRaw = trim((string) ($_POST['total_plots'] ?? ''));

        if ($projectName === '') {
            $this->setFlash('error', 'Project name is required.');
            $this->redirect('/builder-portal/dashboard');
            return;
        }
        $totalPlots = null;
        if ($totalPlotsRaw !== '') {
            if (!ctype_digit($totalPlotsRaw) || (int) $totalPlotsRaw > 1000000) {
                $this->setFlash('error', 'Total plots must be a whole number between 0 and 1,000,000.');
                $this->redirect('/builder-portal/dashboard');
                return;
            }
            $totalPlots = (int) $totalPlotsRaw;
        }

        try {
            \App\Core\Database\Database::getInstance()->insert('builder_project_listings', [
                'tenant_id' => (int) ($account['tenant_id'] ?? $this->tenantIdOrDefault()),
                'developer_id' => (int) $account['developer_id'],
                'account_id' => (int) $account['id'],
                'project_name' => $projectName,
                'city' => $city !== '' ? $city : null,
                'project_type' => $projectType !== '' ? $projectType : null,
                'total_plots' => $totalPlots,
                'description' => $description !== '' ? $description : null,
                'rera_number' => $reraNumber !== '' ? $reraNumber : null,
                'status' => 'pending',
            ]);
            $this->setFlash('success', 'Project submitted for review. Our desk will approve or respond here.');
        } catch (\Throwable $e) {
            error_log('BuilderPortalController::submitListing: ' . $e->getMessage());
            $this->setFlash('error', 'Could not submit the project. Please try again.');
        }
        $this->redirect('/builder-portal/dashboard');
    }
}
