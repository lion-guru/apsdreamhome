<?php

namespace App\Services\Legal;

use App\Core\Database;
use App\Traits\ServiceTenantTrait;

/**
 * RegistrationExceptionService
 *
 * Registration must not complete while a booking is unpaid. In special cases
 * the owner (admin / C-suite / director) can approve it - this service records
 * who asked, who approved, their role, the reason and when the exception was
 * used, so responsibility stays traceable.
 *
 * An exception only covers PAYMENT blockers (booking status / payment
 * complete). Other failures (documents, KYC, dues, plot clearance) still block.
 */
class RegistrationExceptionService
{
    use ServiceTenantTrait;

    /** Roles that may approve a pre-payment registration. */
    public const APPROVER_ROLES = ['super_admin', 'admin', 'director', 'ceo', 'cfo', 'coo'];

    /** Eligibility checks an exception may override. */
    private const PAYMENT_CHECKS = ['booking_status', 'payment_complete'];

    private \PDO $db;

    public function __construct(?\PDO $pdo = null)
    {
        $this->db = $pdo ?: Database::getInstance()->getConnection();
    }

    /**
     * Can registration proceed for this booking?
     * @return array{allowed: bool, via: string, payment_ok: bool, reasons: array<int, string>, exception: ?array}
     */
    public function clearance(int $bookingId): array
    {
        $elig = ['eligible' => false, 'checks' => [], 'failed_checks' => []];
        try {
            $elig = (new \App\Services\Accounting\RegistryNocService())->checkRegistryEligibility($bookingId);
        } catch (\Throwable $e) {
            error_log('RegistrationExceptionService::clearance eligibility ' . $e->getMessage());
        }

        $failed = array_values((array)($elig['failed_checks'] ?? []));
        $nonPayment = array_values(array_diff($failed, self::PAYMENT_CHECKS));
        $paymentOk = !in_array('payment_complete', $failed, true) && !in_array('booking_status', $failed, true);
        $exception = $this->activeApproved($bookingId);

        if (!empty($elig['eligible'])) {
            return ['allowed' => true, 'via' => 'eligible', 'payment_ok' => true, 'reasons' => [], 'exception' => null];
        }
        if ($exception && $nonPayment === []) {
            return ['allowed' => true, 'via' => 'exception', 'payment_ok' => $paymentOk, 'reasons' => $failed, 'exception' => $exception];
        }

        return [
            'allowed' => false,
            'via' => 'blocked',
            'payment_ok' => $paymentOk,
            'reasons' => $failed !== [] ? $failed : ['eligibility_unavailable'],
            'exception' => $exception,
        ];
    }

    /** @return array<int, array<string, mixed>> */
    public function history(int $bookingId): array
    {
        try {
            $stmt = $this->db->prepare(
                "SELECT re.*, u.name AS requester_name, a.name AS approver_name
                   FROM registration_exceptions re
              LEFT JOIN users u ON u.id = re.requested_by
              LEFT JOIN users a ON a.id = re.approved_by
                  WHERE re.booking_id = ?
               ORDER BY re.id DESC"
            );
            $stmt->execute([$bookingId]);
            return $stmt->fetchAll(\PDO::FETCH_ASSOC) ?: [];
        } catch (\Throwable $e) {
            error_log('RegistrationExceptionService::history ' . $e->getMessage());
            return [];
        }
    }

    public function latest(int $bookingId): ?array
    {
        $all = $this->history($bookingId);
        return $all[0] ?? null;
    }

    public function activeApproved(int $bookingId): ?array
    {
        try {
            $stmt = $this->db->prepare(
                "SELECT * FROM registration_exceptions
                  WHERE booking_id = ? AND status = 'approved'
               ORDER BY id DESC LIMIT 1"
            );
            $stmt->execute([$bookingId]);
            $row = $stmt->fetch(\PDO::FETCH_ASSOC);
            return $row ?: null;
        } catch (\Throwable $e) {
            error_log('RegistrationExceptionService::activeApproved ' . $e->getMessage());
            return null;
        }
    }

    /**
     * @return array{success: bool, error?: string, id?: int}
     */
    public function request(int $bookingId, int $userId, string $role, string $reason, float $amountDue): array
    {
        $reason = trim($reason);
        if ($bookingId <= 0 || $userId <= 0) {
            return ['success' => false, 'error' => 'Invalid request'];
        }
        if (mb_strlen($reason) < 10) {
            return ['success' => false, 'error' => 'Reason must be at least 10 characters'];
        }
        $latest = $this->latest($bookingId);
        if ($latest && in_array($latest['status'], ['pending', 'approved'], true)) {
            return ['success' => false, 'error' => 'An exception is already pending or approved for this booking'];
        }
        try {
            $stmt = $this->db->prepare(
                "INSERT INTO registration_exceptions
                    (tenant_id, booking_id, requested_by, requested_role, reason, amount_due, status, created_at)
                 VALUES (?, ?, ?, ?, ?, ?, 'pending', NOW())"
            );
            $stmt->execute([$this->tenantId(), $bookingId, $userId, $role, $reason, round($amountDue, 2)]);
            return ['success' => true, 'id' => (int)$this->db->lastInsertId()];
        } catch (\Throwable $e) {
            error_log('RegistrationExceptionService::request ' . $e->getMessage());
            return ['success' => false, 'error' => 'Could not save the request'];
        }
    }

    /**
     * @return array{success: bool, error?: string}
     */
    public function approve(int $id, int $userId, string $role): array
    {
        if (!in_array($role, self::APPROVER_ROLES, true)) {
            return ['success' => false, 'error' => 'Your role cannot approve a registration exception'];
        }
        $row = $this->find($id);
        if (!$row) {
            return ['success' => false, 'error' => 'Request not found'];
        }
        if (($row['status'] ?? '') !== 'pending') {
            return ['success' => false, 'error' => 'Only a pending request can be approved'];
        }
        if ((int)($row['requested_by'] ?? 0) === $userId && $role !== 'super_admin') {
            return ['success' => false, 'error' => 'You cannot approve your own request'];
        }
        try {
            $stmt = $this->db->prepare(
                "UPDATE registration_exceptions
                    SET status = 'approved', approved_by = ?, approver_role = ?, approved_at = NOW()
                  WHERE id = ? AND status = 'pending'"
            );
            $stmt->execute([$userId, $role, $id]);
            return $stmt->rowCount() === 1
                ? ['success' => true]
                : ['success' => false, 'error' => 'Request changed meanwhile - reload and retry'];
        } catch (\Throwable $e) {
            error_log('RegistrationExceptionService::approve ' . $e->getMessage());
            return ['success' => false, 'error' => 'Could not approve'];
        }
    }

    /**
     * @return array{success: bool, error?: string}
     */
    public function reject(int $id, int $userId, string $role, string $reason): array
    {
        if (!in_array($role, self::APPROVER_ROLES, true)) {
            return ['success' => false, 'error' => 'Your role cannot reject a registration exception'];
        }
        $row = $this->find($id);
        if (!$row || ($row['status'] ?? '') !== 'pending') {
            return ['success' => false, 'error' => 'Only a pending request can be rejected'];
        }
        try {
            $stmt = $this->db->prepare(
                "UPDATE registration_exceptions
                    SET status = 'rejected', rejected_by = ?, rejected_at = NOW(), rejection_reason = ?
                  WHERE id = ? AND status = 'pending'"
            );
            $stmt->execute([$userId, trim($reason), $id]);
            return ['success' => true];
        } catch (\Throwable $e) {
            error_log('RegistrationExceptionService::reject ' . $e->getMessage());
            return ['success' => false, 'error' => 'Could not reject'];
        }
    }

    /** Mark the approved exception as used once registration is written. */
    public function consume(int $bookingId, int $userId): void
    {
        try {
            $stmt = $this->db->prepare(
                "UPDATE registration_exceptions
                    SET status = 'used', used_at = NOW(), used_by = ?
                  WHERE booking_id = ? AND status = 'approved'
               ORDER BY id DESC LIMIT 1"
            );
            $stmt->execute([$userId, $bookingId]);
        } catch (\Throwable $e) {
            error_log('RegistrationExceptionService::consume ' . $e->getMessage());
        }
    }

    /** @return array<string, mixed>|null */
    private function find(int $id): ?array
    {
        try {
            $stmt = $this->db->prepare("SELECT * FROM registration_exceptions WHERE id = ? LIMIT 1");
            $stmt->execute([$id]);
            $row = $stmt->fetch(\PDO::FETCH_ASSOC);
            return $row ?: null;
        } catch (\Throwable $e) {
            error_log('RegistrationExceptionService::find ' . $e->getMessage());
            return null;
        }
    }
}
