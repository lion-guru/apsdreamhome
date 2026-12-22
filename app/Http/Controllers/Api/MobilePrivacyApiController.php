<?php

namespace App\Http\Controllers\Api;

use App\Core\Database\Database;
use App\Http\Controllers\BaseController;
use App\Services\Privacy\AccountDeletionService;
use App\Traits\TenantAwareTrait;

/**
 * DPDP privacy rights over the mobile API (token identity).
 *
 * Mirrors Front\DpdpController for the app: view consent history,
 * grant/withdraw marketing consent, export your own data as JSON, and
 * request/cancel account deletion (30-day grace for customer-family roles;
 * staff requests are admin-mediated). Password hashes and credential
 * material are never included in the export.
 */
class MobilePrivacyApiController extends BaseController
{
    use TenantAwareTrait;

    // Bearer-token API: there is no browser session or CSRF token, exactly
    // like the sibling mobile controllers.
    protected function skipCsrfProtection(): bool
    {
        return true;
    }

    protected $db;

    public function __construct()
    {
        parent::__construct();
        $this->db = Database::getInstance();
    }

    private function userId(): int
    {
        return (int) ($GLOBALS['api_user_id'] ?? 0);
    }

    // NOTE: deliberately NOT named json()/input() - those names already exist
    // on the parent chain (Controller::json is public, HasInputHandling::input
    // is protected) and a private override with a different signature is a
    // compile-time fatal. Unique names keep this controller's exact behavior.
    private function respondJson(array $payload, int $code = 200): void
    {
        $encoded = json_encode($payload, JSON_INVALID_UTF8_SUBSTITUTE);
        http_response_code($encoded === false ? 500 : $code);
        header('Content-Type: application/json; charset=utf-8');
        echo $encoded === false
            ? '{"success":false,"error":"Encoding failed"}'
            : $encoded;
    }

    private function readJsonInput(): array
    {
        $raw = json_decode(file_get_contents('php://input'), true);
        return is_array($raw) ? $raw : ($_POST ?: []);
    }

    private function logConsent(
        int $uid,
        string $type,
        string $status,
        string $source,
        ?string $note = null
    ): void {
        try {
            $this->db->insert('consent_logs', [
                'tenant_id' => (int) $this->tenantId(),
                'user_id' => $uid,
                'consent_type' => $type,
                'status' => $status,
                'source' => $source,
                'ip_address' => $_SERVER['REMOTE_ADDR'] ?? null,
                'note' => $note,
            ]);
        } catch (\Throwable $e) {
            error_log('[MobilePrivacy] consent log failed: ' . $e->getMessage());
        }
    }

    /** GET /user/privacy - marketing consent, history, active deletion request. */
    public function status()
    {
        $uid = $this->userId();
        if (!$uid) {
            $this->respondJson(['success' => false, 'error' => 'Auth required'], 401);
            return;
        }
        try {
            $tid = (int) $this->tenantId();
            $profile = $this->db->fetchOne(
                'SELECT marketing_consent FROM customer_profiles WHERE user_id = ? AND tenant_id = ? LIMIT 1',
                [$uid, $tid]
            );
            $history = $this->db->fetchAll(
                'SELECT consent_type, status, source, created_at FROM consent_logs WHERE user_id = ? AND tenant_id = ? ORDER BY id DESC LIMIT 20',
                [$uid, $tid]
            ) ?: [];
            $deletion = null;
            try {
                $deletion = (new AccountDeletionService())->activeForUser($uid);
            } catch (\Throwable $e) {
                error_log('[MobilePrivacy] deletion status failed: ' . $e->getMessage());
            }
            $this->respondJson([
                'success' => true,
                'data' => [
                    'marketing_consent' => isset($profile['marketing_consent'])
                        ? (int) $profile['marketing_consent'] : null,
                    'consent_history' => $history,
                    'deletion_request' => $deletion,
                ],
            ]);
        } catch (\Throwable $e) {
            error_log('[MobilePrivacy] status failed: ' . $e->getMessage());
            $this->respondJson(['success' => false, 'error' => 'Could not load privacy settings'], 500);
        }
    }

    /** POST /user/privacy/marketing {consent: 0|1} */
    public function setMarketing()
    {
        $uid = $this->userId();
        if (!$uid) {
            $this->respondJson(['success' => false, 'error' => 'Auth required'], 401);
            return;
        }
        try {
            $input = $this->readJsonInput();
            $grant = !empty($input['consent']) ? 1 : 0;
            $tid = (int) $this->tenantId();
            $existing = $this->db->fetchOne(
                'SELECT id FROM customer_profiles WHERE user_id = ? AND tenant_id = ? LIMIT 1',
                [$uid, $tid]
            );
            if ($existing) {
                $this->db->execute(
                    'UPDATE customer_profiles SET marketing_consent = ? WHERE user_id = ? AND tenant_id = ?',
                    [$grant, $uid, $tid]
                );
            } else {
                $this->db->insert('customer_profiles', [
                    'user_id' => $uid,
                    'tenant_id' => $tid,
                    'marketing_consent' => $grant,
                ]);
            }
            $this->logConsent(
                $uid,
                'marketing',
                $grant ? 'granted' : 'withdrawn',
                'mobile_app'
            );
            $this->respondJson([
                'success' => true,
                'data' => ['marketing_consent' => $grant],
            ]);
        } catch (\Throwable $e) {
            error_log('[MobilePrivacy] setMarketing failed: ' . $e->getMessage());
            $this->respondJson(['success' => false, 'error' => 'Could not save consent'], 500);
        }
    }

    /** GET /user/privacy/export - everything held about the signed-in user. */
    public function exportData()
    {
        $uid = $this->userId();
        if (!$uid) {
            $this->respondJson(['success' => false, 'error' => 'Auth required'], 401);
            return;
        }
        try {
            $tid = (int) $this->tenantId();
            $user = $this->db->fetchOne(
                'SELECT id, name, email, phone, role, created_at FROM users WHERE id = ? LIMIT 1',
                [$uid]
            );
            $profile = $this->db->fetchOne(
                'SELECT preferred_location, budget_min, budget_max, property_type, occupation, kyc_status, preferred_contact_method, marketing_consent FROM customer_profiles WHERE user_id = ? AND tenant_id = ? LIMIT 1',
                [$uid, $tid]
            );
            $bookings = $this->db->fetchAll(
                'SELECT id, booking_number, status, created_at FROM plot_bookings WHERE customer_id = ?'
                    . ($tid > 1 ? ' AND tenant_id = ?' : '') . ' ORDER BY created_at DESC',
                $tid > 1 ? [$uid, $tid] : [$uid]
            ) ?: [];
            $consents = $this->db->fetchAll(
                'SELECT consent_type, status, source, created_at FROM consent_logs WHERE user_id = ? AND tenant_id = ? ORDER BY id DESC',
                [$uid, $tid]
            ) ?: [];

            $this->respondJson([
                'success' => true,
                'data' => [
                    'exported_at' => date('c'),
                    'user' => $user,
                    'profile' => $profile,
                    'bookings' => $bookings,
                    'consent_history' => $consents,
                ],
            ]);
        } catch (\Throwable $e) {
            error_log('[MobilePrivacy] export failed: ' . $e->getMessage());
            $this->respondJson(['success' => false, 'error' => 'Could not export data'], 500);
        }
    }

    /** POST /user/privacy/delete-request - records a grace-period request. */
    public function requestDeletion()
    {
        $uid = $this->userId();
        if (!$uid) {
            $this->respondJson(['success' => false, 'error' => 'Auth required'], 401);
            return;
        }
        try {
            $row = $this->db->fetchOne('SELECT role FROM users WHERE id = ? LIMIT 1', [$uid]);
            $role = (string) ($row['role'] ?? 'customer');
            $alreadyActive = (new AccountDeletionService())->activeForUser($uid) !== null;
            $res = (new AccountDeletionService())->request($uid, $role);
            if (!empty($res['success'])) {
                // Log only a real request (a failed or duplicate attempt
                // must not leave a misleading "pending" consent row).
                if (!$alreadyActive) {
                    $this->logConsent(
                        $uid,
                        'data_deletion',
                        'pending',
                        'mobile_app',
                        'Requested erasure from the mobile app'
                    );
                }
                $req = $res['request'] ?? [];
                $when = !empty($req['scheduled_for'])
                    ? date('d M Y', strtotime((string) $req['scheduled_for']))
                    : null;
                $this->respondJson([
                    'success' => true,
                    'data' => $req,
                    'message' => $when !== null
                        ? 'Deletion request recorded. Your data will be anonymized on '
                            . $when . ' (30-day grace) unless you cancel before then.'
                        : 'Deletion request recorded for manual review by our team.',
                ]);
            } else {
                $this->respondJson([
                    'success' => false,
                    'error' => (string) ($res['error'] ?? 'Could not record the request'),
                ], 400);
            }
        } catch (\Throwable $e) {
            error_log('[MobilePrivacy] requestDeletion failed: ' . $e->getMessage());
            $this->respondJson(['success' => false, 'error' => 'Could not record the request'], 500);
        }
    }

    /** POST /user/privacy/delete-cancel - cancel within the grace window. */
    public function cancelDeletion()
    {
        $uid = $this->userId();
        if (!$uid) {
            $this->respondJson(['success' => false, 'error' => 'Auth required'], 401);
            return;
        }
        try {
            $res = (new AccountDeletionService())->cancel($uid);
            if (!empty($res['success'])) {
                // Withdrawal of the erasure request is itself a consent
                // event and must be auditable.
                $this->logConsent(
                    $uid,
                    'data_deletion',
                    'withdrawn',
                    'mobile_app',
                    'Cancelled the deletion request from the mobile app'
                );
            }
            $this->respondJson([
                'success' => !empty($res['success']),
                'message' => !empty($res['success'])
                    ? 'Deletion request cancelled.'
                    : (string) ($res['error'] ?? 'Nothing to cancel.'),
            ]);
        } catch (\Throwable $e) {
            error_log('[MobilePrivacy] cancelDeletion failed: ' . $e->getMessage());
            $this->respondJson(['success' => false, 'error' => 'Could not cancel the request'], 500);
        }
    }
}
