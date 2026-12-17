<?php

namespace App\Http\Controllers\Front;

use App\Core\Database\Database;
use App\Core\Middleware\TenantContext;
use App\Http\Controllers\BaseController;

/**
 * DpdpController — customer privacy rights (DPDP Act v1).
 *
 * Customer can: see/update marketing consent, download their own data
 * (JSON export), and raise/cancel a deletion request. Customer-family
 * requests are anonymized by the nightly executor after a 30-day grace
 * (AccountDeletionService); staff/associate/agent requests stay
 * admin-mediated for a human offboarding. Nothing is hard-deleted.
 * Every consent change is audit-logged in consent_logs.
 */
class DpdpController extends BaseController
{
    use \App\Traits\TenantAwareTrait;

    protected $db;

    public function __construct()
    {
        parent::__construct();
        $this->db = Database::getInstance();
        $this->layout = 'layouts/customer';
    }

    private function requireCustomerLogin(): void
    {
        @session_start();
        if (!isset($_SESSION['user_id'])) {
            header('Location: ' . (defined('BASE_URL') ? BASE_URL : '') . '/login');
            exit;
        }
        $userType = $_SESSION['role'] ?? '';
        if ($userType !== '' && $userType !== 'customer') {
            header('Location: ' . (defined('BASE_URL') ? BASE_URL : '') . '/login');
            exit;
        }
    }

    private function userId(): int
    {
        return (int) ($_SESSION['user_id'] ?? 0);
    }

    private function logConsent(string $type, string $status, string $source, ?string $note = null): void
    {
        $this->db->insert('consent_logs', [
            'tenant_id' => (int) TenantContext::getId(),
            'user_id' => $this->userId(),
            'consent_type' => $type,
            'status' => $status,
            'source' => $source,
            'ip_address' => $_SERVER['REMOTE_ADDR'] ?? null,
            'note' => $note,
        ]);
    }

    public function page()
    {
        $this->requireCustomerLogin();
        $tid = (int) TenantContext::getId();
        $tidSql = $tid > 1 ? " AND tenant_id = ?" : "";
        $params = [$this->userId()];
        if ($tid > 1) {
            $params[] = $tid;
        }

        $profile = $this->db->fetchOne(
            "SELECT marketing_consent, preferred_contact_method, kyc_status FROM customer_profiles WHERE user_id = ?{$tidSql} LIMIT 1",
            $params
        );
        $history = $this->db->fetchAll(
            "SELECT consent_type, status, source, created_at FROM consent_logs WHERE user_id = ?{$tidSql} ORDER BY id DESC LIMIT 20",
            $params
        ) ?: [];

        $deletionRequest = null;
        try {
            $deletionRequest = (new \App\Services\Privacy\AccountDeletionService())->activeForUser($this->userId());
        } catch (\Throwable $e) {
            error_log('DpdpController::page deletion request: ' . $e->getMessage());
        }

        $this->render('user/privacy', [
            'page_title' => 'Privacy & Consent',
            'marketing_consent' => $profile['marketing_consent'] ?? null,
            'history' => $history,
            'deletion_request' => $deletionRequest,
        ]);
    }

    public function setMarketing()
    {
        $this->requireCustomerLogin();
        $this->validateCsrfOrFail();
        $grant = (($_POST['consent'] ?? '0') === '1') ? 1 : 0;
        $tid = (int) TenantContext::getId();

        $existing = $this->db->fetchOne("SELECT id FROM customer_profiles WHERE user_id = ? LIMIT 1", [$this->userId()]);
        if ($existing) {
            $this->db->execute("UPDATE customer_profiles SET marketing_consent = ? WHERE user_id = ?", [$grant, $this->userId()]);
        } else {
            $this->db->insert('customer_profiles', [
                'user_id' => $this->userId(),
                'tenant_id' => $tid,
                'marketing_consent' => $grant,
            ]);
        }
        $this->logConsent('marketing', $grant ? 'granted' : 'withdrawn', 'customer_portal');
        $this->setFlash('success', $grant ? 'Marketing consent granted' : 'Marketing consent withdrawn');
        $this->redirect('/user/privacy');
    }

    /**
     * Download everything we hold about the logged-in customer (JSON).
     * Password hashes and credential material are never included.
     */
    public function exportData()
    {
        $this->requireCustomerLogin();
        $tid = (int) TenantContext::getId();
        $uid = $this->userId();

        $user = $this->db->fetchOne(
            "SELECT id, name, email, phone, role, created_at FROM users WHERE id = ? LIMIT 1",
            [$uid]
        );
        $profile = $this->db->fetchOne(
            "SELECT preferred_location, budget_min, budget_max, property_type, occupation, kyc_status, preferred_contact_method, marketing_consent FROM customer_profiles WHERE user_id = ? LIMIT 1",
            [$uid]
        );
        $bookings = $this->db->fetchAll(
            "SELECT id, booking_number, status, created_at FROM plot_bookings WHERE customer_id = ?" . ($tid > 1 ? " AND tenant_id = ?" : "") . " ORDER BY created_at DESC",
            $tid > 1 ? [$uid, $tid] : [$uid]
        ) ?: [];
        $consents = $this->db->fetchAll(
            "SELECT consent_type, status, source, created_at FROM consent_logs WHERE user_id = ? ORDER BY id DESC",
            [$uid]
        ) ?: [];

        header('Content-Type: application/json; charset=utf-8');
        header('Content-Disposition: attachment; filename="my-data.json"');
        echo json_encode([
            'exported_at' => date('c'),
            'user' => $user,
            'profile' => $profile,
            'bookings' => $bookings,
            'consent_history' => $consents,
        ], JSON_PRETTY_PRINT);
        exit;
    }

    /**
     * Record a trackable deletion request (account_deletion_requests).
     * Customer family gets a 30-day grace window before the cron executor
     * anonymizes; staff/associate/agent requests are admin-mediated and are
     * never auto-executed. Nothing is deleted at request time.
     */
    public function requestDeletion()
    {
        $this->requireCustomerLogin();
        $this->validateCsrfOrFail();
        $this->logConsent('data_deletion', 'pending', 'customer_portal', 'Customer requested erasure via portal');
        try {
            $res = (new \App\Services\Privacy\AccountDeletionService())->request($this->userId(), (string) ($_SESSION['role'] ?? 'customer'));
            if (!empty($res['success'])) {
                $req = $res['request'] ?? [];
                $when = !empty($req['scheduled_for']) ? date('d M Y', strtotime((string) $req['scheduled_for'])) : null;
                $this->setFlash('success', $when !== null
                    ? 'Deletion request recorded. Your data will be anonymized on ' . $when . ' (30-day grace) unless you cancel before then.'
                    : 'Deletion request recorded for manual review by our team.');
            } else {
                $this->setFlash('error', (string) ($res['error'] ?? 'Could not record the request.'));
            }
        } catch (\Throwable $e) {
            error_log('DpdpController::requestDeletion: ' . $e->getMessage());
            $this->setFlash('error', 'Could not record the request right now.');
        }
        $this->redirect('/user/privacy');
    }

    /** Cancel a scheduled deletion request within the grace window. */
    public function cancelDeletion()
    {
        $this->requireCustomerLogin();
        $this->validateCsrfOrFail();
        try {
            $res = (new \App\Services\Privacy\AccountDeletionService())->cancel($this->userId());
            $this->setFlash(!empty($res['success']) ? 'success' : 'error',
                !empty($res['success']) ? 'Deletion request cancelled.' : (string) ($res['error'] ?? 'Nothing to cancel.'));
        } catch (\Throwable $e) {
            error_log('DpdpController::cancelDeletion: ' . $e->getMessage());
            $this->setFlash('error', 'Could not cancel the request right now.');
        }
        $this->redirect('/user/privacy');
    }
}
