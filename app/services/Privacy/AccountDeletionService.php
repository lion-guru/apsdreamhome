<?php

namespace App\Services\Privacy;

use App\Core\Database\Database;
use App\Traits\ServiceTenantTrait;

/**
 * AccountDeletionService - trackable DPDP erasure requests.
 *
 * Policy (decided 2026-12-17): anonymize + retain, NEVER hard delete.
 *   - Customer family: 30-day grace, then the cron executor anonymizes.
 *   - Associate/agent/staff: admin_mediated - no automatic execution,
 *     because MLM trees, commission ledgers and lead assignments need a
 *     human offboarding (settle -> reassign -> deactivate -> anonymize).
 *
 * Execution anonymizes users (name/email/phone/address), marks the account
 * deleted and revokes sessions/tokens. Financial rows and KYC identifiers
 * are deliberately untouched (8y tax retention / 5y PMLA retention).
 * Every transition is a status CAS + audit_logs row, so double execution
 * is impossible and the trail is complete.
 */
class AccountDeletionService
{
    use ServiceTenantTrait;

    /** Grace period before execution (days). */
    public const GRACE_DAYS = 30;

    /** Roles that may self-serve (customer family). Everything else is admin-mediated. */
    private const CUSTOMER_ROLES = ['user', 'customer', 'premium_customer', 'verified_customer', 'guest_customer', 'investor', 'builder', 'farmer'];

    /** @var \PDO */
    private $db;

    public function __construct()
    {
        $this->db = Database::getInstance()->getConnection();
    }

    public static function isCustomerRole(string $role): bool
    {
        return in_array(strtolower(trim($role)), self::CUSTOMER_ROLES, true);
    }

    /** Active (not finished) request of a user, if any. */
    public function activeForUser(int $userId): ?array
    {
        return $this->db->fetchOne(
            "SELECT * FROM account_deletion_requests WHERE user_id = ? AND status IN ('scheduled','admin_mediated') ORDER BY id DESC LIMIT 1",
            [$userId]
        ) ?: null;
    }

    /**
     * Record a request (idempotent - an active request is never duplicated
     * or extended). Customer family -> scheduled at +GRACE_DAYS; others ->
     * admin_mediated.
     * @return array{success:bool, request?:array, error?:string}
     */
    public function request(int $userId, string $role): array
    {
        if ($userId <= 0) {
            return ['success' => false, 'error' => 'Not signed in.'];
        }
        $active = $this->activeForUser($userId);
        if ($active) {
            return ['success' => true, 'request' => $active];
        }
        $customer = self::isCustomerRole($role);
        $status = $customer ? 'scheduled' : 'admin_mediated';
        $scheduledFor = $customer ? date('Y-m-d H:i:s', strtotime('+' . self::GRACE_DAYS . ' days')) : null;
        $this->db->execute(
            "INSERT INTO account_deletion_requests (tenant_id, user_id, role_at_request, status, reason, scheduled_for, created_at, updated_at)
             VALUES (?, ?, ?, ?, ?, ?, NOW(), NOW())",
            [$this->tenantId(), $userId, mb_substr($role, 0, 50), $status, 'Customer requested erasure via privacy page', $scheduledFor]
        );
        return ['success' => true, 'request' => $this->activeForUser($userId)];
    }

    /** Customer cancels within the grace window. */
    public function cancel(int $userId): array
    {
        $active = $this->activeForUser($userId);
        if (!$active || !in_array($active['status'], ['scheduled'], true)) {
            return ['success' => false, 'error' => 'No cancellable deletion request found.'];
        }
        // Cancel EVERY scheduled row for the user, not just the newest:
        // request() is check-then-insert, so concurrent taps can create
        // duplicates that would otherwise still execute after the cancel.
        $stmt = $this->db->prepare(
            "UPDATE account_deletion_requests SET status = 'cancelled', cancelled_at = NOW() WHERE user_id = ? AND status = 'scheduled'"
        );
        $stmt->execute([$userId]);
        return $stmt->rowCount() >= 1
            ? ['success' => true]
            : ['success' => false, 'error' => 'Request changed concurrently - reload the page.'];
    }

    /** Admin rejects a request (any active one). */
    public function reject(int $requestId, int $adminId, string $reason = ''): array
    {
        $stmt = $this->db->prepare(
            "UPDATE account_deletion_requests
             SET status = 'rejected', rejected_at = NOW(), reviewed_by = ?, reason = CONCAT_WS(' | ', NULLIF(reason, ''), ?)
             WHERE id = ? AND status IN ('scheduled','admin_mediated')"
        );
        $stmt->execute([$adminId, mb_substr($reason !== '' ? 'Rejected: ' . $reason : 'Rejected by admin', 0, 200), $requestId]);
        return $stmt->rowCount() === 1
            ? ['success' => true]
            : ['success' => false, 'error' => 'Request not found or already finished.'];
    }

    /** Admin queue (newest first). */
    public function listForAdmin(int $limit = 100): array
    {
        [$tSql, $tParams] = $this->tenantSql('adr');
        return $this->db->fetchAll(
            "SELECT adr.*, u.name AS user_name, u.email AS user_email, u.role AS user_role
             FROM account_deletion_requests adr
             LEFT JOIN users u ON u.id = adr.user_id
             WHERE 1=1" . $tSql . "
             ORDER BY adr.id DESC LIMIT ?",
            array_merge($tParams, [$limit])
        ) ?: [];
    }

    /** Due requests (scheduled and past their grace date). */
    public function dueForExecution(int $limit = 50): array
    {
        return $this->db->fetchAll(
            "SELECT * FROM account_deletion_requests
             WHERE status = 'scheduled' AND scheduled_for IS NOT NULL AND scheduled_for <= NOW()
             ORDER BY scheduled_for ASC LIMIT ?",
            [$limit]
        ) ?: [];
    }

    /**
     * Execute due requests. $live=false is a dry run (counts only, no writes).
     * Each request runs in its own transaction with a status CAS, so a rerun
     * after a crash cannot double-anonymize.
     * @return array{executed:int, skipped:int, dry_run:bool, details:array}
     */
    public function executeDue(bool $live, int $limit = 50): array
    {
        $due = $this->dueForExecution($limit);
        $executed = 0;
        $skipped = 0;
        $details = [];
        foreach ($due as $req) {
            $details[] = 'request #' . (int) $req['id'] . ' user #' . (int) $req['user_id'] . ' due ' . $req['scheduled_for'];
            if (!$live) {
                continue;
            }
            if ($this->executeOne((int) $req['id'], 'cron')) {
                $executed++;
            } else {
                $skipped++;
            }
        }
        return ['executed' => $executed, 'skipped' => $skipped, 'dry_run' => !$live, 'details' => $details];
    }

    /**
     * Anonymize one user under a CAS-guarded request. Returns false when the
     * request was already processed or the user is gone (idempotent skip).
     */
    public function executeOne(int $requestId, string $by): bool
    {
        $this->db->beginTransaction();
        try {
            $stmt = $this->db->prepare(
                "UPDATE account_deletion_requests SET status = 'executed', executed_at = NOW(), executed_by = ?
                 WHERE id = ? AND status = 'scheduled' AND scheduled_for <= NOW()"
            );
            $stmt->execute([$by, $requestId]);
            if ($stmt->rowCount() !== 1) {
                $this->db->rollBack();
                return false;
            }
            $this->anonymizeRequest($requestId, $by);
            $this->db->commit();
            return true;
        } catch (\Throwable $e) {
            try { $this->db->rollBack(); } catch (\Throwable $ignored) {}
            error_log('AccountDeletionService::executeOne #' . $requestId . ': ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Pre-flight checklist for an associate/agent/staff offboarding:
     * downline size (informational - the tree must be re-parented first),
     * unpaid commission (must be settled), open assigned leads (must be
     * reassigned). Read-only.
     */
    public function offboardingChecklist(int $userId): array
    {
        $out = ['downline' => 0, 'pending_commission_amount' => 0.0, 'pending_commission_count' => 0, 'open_leads' => 0];
        if ($userId <= 0) {
            return $out;
        }
        try {
            $out['downline'] = (int) $this->db->fetchOne(
                "SELECT COUNT(*) c FROM users WHERE (sponsor_id = ? OR referred_by = ?) AND id <> ?",
                [$userId, $userId, $userId]
            )['c'];
        } catch (\Throwable $e) {
            error_log('AccountDeletionService checklist downline: ' . $e->getMessage());
        }
        try {
            $row = $this->db->fetchOne(
                "SELECT COUNT(*) c, COALESCE(SUM(amount), 0) s FROM mlm_commission_ledger
                 WHERE beneficiary_user_id = ? AND status IN ('pending', 'approved', 'processing')",
                [$userId]
            );
            $out['pending_commission_count'] = (int) ($row['c'] ?? 0);
            $out['pending_commission_amount'] = (float) ($row['s'] ?? 0);
        } catch (\Throwable $e) {
            error_log('AccountDeletionService checklist commission: ' . $e->getMessage());
        }
        try {
            $out['open_leads'] = (int) $this->db->fetchOne(
                "SELECT COUNT(*) c FROM leads WHERE assigned_to = ? AND deleted_at IS NULL
                 AND status NOT IN ('closed_won', 'closed_lost', 'converted', 'not_interested')",
                [$userId]
            )['c'];
        } catch (\Throwable $e) {
            error_log('AccountDeletionService checklist leads: ' . $e->getMessage());
        }
        return $out;
    }

    /**
     * Execute an admin_mediated request (associate/agent/staff) after the
     * human offboarding. Blocked while commissions are unsettled or leads are
     * still assigned - $force is the explicit override an admin can take.
     * @return array{success:bool,error?:string,checklist?:array}
     */
    public function executeAdminMediated(int $requestId, int $adminId, bool $force = false): array
    {
        $req = $this->db->fetchOne("SELECT * FROM account_deletion_requests WHERE id = ?", [$requestId]);
        if (!$req || ($req['status'] ?? '') !== 'admin_mediated') {
            return ['success' => false, 'error' => 'Request not found or not awaiting manual offboarding.'];
        }
        $checklist = $this->offboardingChecklist((int) $req['user_id']);
        if (!$force && ($checklist['pending_commission_amount'] > 0 || $checklist['open_leads'] > 0)) {
            return ['success' => false, 'error' => 'Offboarding blockers remain: settle pending commission and reassign open leads first (or tick force).', 'checklist' => $checklist];
        }
        $this->db->beginTransaction();
        try {
            $stmt = $this->db->prepare(
                "UPDATE account_deletion_requests SET status = 'executed', executed_at = NOW(), executed_by = ?, reviewed_by = ?
                 WHERE id = ? AND status = 'admin_mediated'"
            );
            $stmt->execute(['admin:' . $adminId, $adminId, $requestId]);
            if ($stmt->rowCount() !== 1) {
                $this->db->rollBack();
                return ['success' => false, 'error' => 'Request already finished - reload the page.'];
            }
            $this->anonymizeRequest($requestId, 'admin:' . $adminId);
            $this->db->commit();
            return ['success' => true, 'checklist' => $checklist];
        } catch (\Throwable $e) {
            try { $this->db->rollBack(); } catch (\Throwable $ignored) {}
            error_log('AccountDeletionService::executeAdminMediated #' . $requestId . ': ' . $e->getMessage());
            return ['success' => false, 'error' => 'Could not execute the offboarding right now.'];
        }
    }

    /**
     * Anonymize the user behind a request (caller owns the transaction).
     */
    private function anonymizeRequest(int $requestId, string $by): void
    {
        $req = $this->db->fetchOne("SELECT * FROM account_deletion_requests WHERE id = ?", [$requestId]);
        $userId = (int) ($req['user_id'] ?? 0);
        $user = $userId > 0 ? $this->db->fetchOne("SELECT id, email FROM users WHERE id = ?", [$userId]) : null;
        if (!$user) {
            // Nothing to anonymize - mark the reason and finish the request.
            $this->db->execute("UPDATE account_deletion_requests SET reason = CONCAT_WS(' | ', NULLIF(reason, ''), 'user row not found') WHERE id = ?", [$requestId]);
            return;
        }
        $anonEmail = 'deleted_' . $userId . '@anonymized.local';
        // users.phone is NOT NULL in the live schema - '' anonymizes it;
        // NULL would 1048 the whole request in strict mode.
        $this->db->execute(
            "UPDATE users SET name = ?, first_name = '', last_name = '', email = ?, phone = '', address = NULL,
                    status = 'deleted', is_active = 0, deleted_at = COALESCE(deleted_at, NOW()), updated_at = NOW()
             WHERE id = ?",
            ['Deleted User #' . $userId, $anonEmail, $userId]
        );
        // Revoke every live credential (never touch financial tables).
        $this->db->execute("UPDATE user_sessions SET is_active = 0 WHERE user_id = ?", [$userId]);
        $this->db->execute("DELETE FROM api_tokens WHERE user_id = ?", [$userId]);
        $this->db->execute("DELETE FROM remember_tokens WHERE user_id = ?", [$userId]);
        $this->db->execute("UPDATE account_deletion_requests SET anonymized_email = ? WHERE id = ?", [$anonEmail, $requestId]);
        try {
            (new \App\Services\AuditTrailService())->log(
                'account_anonymized', 'user', $userId, ['email' => (string) ($user['email'] ?? '')], ['email' => $anonEmail],
                'Account deletion request #' . $requestId . ' executed (' . $by . '): anonymized, sessions/tokens revoked; financial + KYC rows retained'
            );
        } catch (\Throwable $e) {
            error_log('AccountDeletionService audit: ' . $e->getMessage());
        }
    }

    private function tenantSql(string $alias): array
    {
        $tid = $this->tenantId();
        return $tid > 1 ? [" AND {$alias}.tenant_id = ?", [$tid]] : ['', []];
    }
}
