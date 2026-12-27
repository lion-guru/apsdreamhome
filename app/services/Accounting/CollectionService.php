<?php

namespace App\Services\Accounting;

use App\Traits\ServiceTenantTrait;
use App\Core\Middleware\TenantContext;
use Exception;

/**
 * Collection Service
 * Handles cash collections, collector reconciliation, and collection stats
 */
class CollectionService
{
    use ServiceTenantTrait;

    private $db;

    public function __construct()
    {
        $this->db = \App\Core\Database\Database::getInstance();
    }

    public function recordCollection(array $data): array
    {
        $tid = TenantContext::getId();
        $collectionNumber = $data['collection_number'] ?? ('COL-' . date('YmdHis') . '-' . strtoupper(substr(bin2hex(random_bytes(3)), 0, 6)));
        $bookingId = $data['booking_id'] ?? $data['plot_booking_id'] ?? null;
        $paymentMethod = $data['payment_method'] ?? $data['payment_mode'] ?? 'cash';
        $allowedMethods = ['cash', 'cheque', 'upi', 'bank_transfer'];
        if (!in_array($paymentMethod, $allowedMethods, true)) {
            $paymentMethod = 'cash';
        }
        $status = $data['status'] ?? 'submitted';
        $allowedStatus = ['submitted', 'verified', 'rejected', 'reconciled'];
        if (!in_array($status, $allowedStatus, true)) {
            $status = 'submitted';
        }

        $payload = [
            'tenant_id'         => $tid,
            'collection_number' => $collectionNumber,
            'booking_id'        => $bookingId !== null && $bookingId !== '' ? (int)$bookingId : null,
            'installment_id'    => isset($data['installment_id']) && $data['installment_id'] !== '' ? (int)$data['installment_id'] : null,
            'collector_id'      => (int)($data['collector_id'] ?? 0),
            'customer_name'     => trim((string)($data['customer_name'] ?? ($data['name'] ?? 'Walk-in Customer'))),
            'amount'            => (float)($data['amount'] ?? 0),
            'collection_date'   => $data['collection_date'] ?? date('Y-m-d'),
            'payment_method'    => $paymentMethod,
            'reference_number'  => $data['reference_number'] ?? $data['cheque_number'] ?? null,
            'receipt_photo'     => $data['receipt_photo'] ?? null,
            'notes'             => $data['notes'] ?? $data['remarks'] ?? null,
            'status'            => $status,
        ];
        $this->db->insert('cash_collections', $payload);
        $id = (int)$this->db->lastInsertId();

        return ['success' => true, 'collection_id' => $id, 'collection_number' => $collectionNumber];
    }

    public function getCollections(array $filters = []): array
    {
        $tid = TenantContext::getId();
        $where = "WHERE 1=1" . ($tid > 1 ? " AND tenant_id = ?" : "");
        $params = $tid > 1 ? [$tid] : [];

        if (!empty($filters['collector_id'])) {
            $where .= " AND collector_id = ?";
            $params[] = $filters['collector_id'];
        }
        if (!empty($filters['status'])) {
            $where .= " AND status = ?";
            $params[] = $filters['status'];
        }
        if (!empty($filters['from_date'])) {
            $where .= " AND collection_date >= ?";
            $params[] = $filters['from_date'];
        }
        if (!empty($filters['to_date'])) {
            $where .= " AND collection_date <= ?";
            $params[] = $filters['to_date'];
        }
        $bookingId = $filters['booking_id'] ?? $filters['plot_booking_id'] ?? null;
        if (!empty($bookingId)) {
            $where .= " AND booking_id = ?";
            $params[] = $bookingId;
        }

        $where .= " ORDER BY collection_date DESC, id DESC";
        return $this->db->fetchAll("SELECT * FROM cash_collections $where", $params) ?: [];
    }

    public function getCollection(int $id): ?array
    {
        $tid = TenantContext::getId();
        $sql = "SELECT * FROM cash_collections WHERE id = ?" . ($tid > 1 ? " AND tenant_id = ?" : "");
        return $this->db->fetchOne($sql, $tid > 1 ? [$id, $tid] : [$id]) ?: null;
    }

    public function getCollectionById(int $id): ?array
    {
        return $this->getCollection($id);
    }

    public function verifyCollection(int $id, int $verifiedBy): bool
    {
        $tid = TenantContext::getId();
        $sql = "UPDATE cash_collections SET status = 'verified', verified_by = ?, verified_at = NOW() WHERE id = ?" . ($tid > 1 ? " AND tenant_id = ?" : "");
        $this->db->execute($sql, array_merge([$verifiedBy, $id], $tid > 1 ? [$tid] : []));
        return true;
    }

    public function rejectCollection(int $id, int $rejectedBy, string $reason): bool
    {
        $tid = TenantContext::getId();
        $sql = "UPDATE cash_collections SET status = 'rejected', rejection_reason = ?, verified_by = ?, verified_at = NOW() WHERE id = ?" . ($tid > 1 ? " AND tenant_id = ?" : "");
        $this->db->execute($sql, array_merge([$reason, $rejectedBy, $id], $tid > 1 ? [$tid] : []));
        return true;
    }

    public function startReconciliation(int $collectorId, string $date): array
    {
        $tid = TenantContext::getId();

        $collections = $this->db->fetchAll("
            SELECT * FROM cash_collections
            WHERE collector_id = ? AND collection_date = ? AND status = 'verified'
            " . ($tid > 1 ? " AND tenant_id = ?" : ""),
            $tid > 1 ? [$collectorId, $date, $tid] : [$collectorId, $date]
        );

        $total = array_sum(array_column($collections, 'amount'));

        $session = [
            'collector_id'    => $collectorId,
            'reconciliation_date' => $date,
            'total_amount'    => array_sum(array_column($collections, 'amount')),
            'collection_count'=> count($collections),
            'status'          => 'open',
            'started_by'      => TenantContext::getId(),
            'tenant_id'       => $tid,
        ];
        $this->db->insert('collection_reconciliation_sessions', $session);
        $sessionId = (int)$this->db->lastInsertId();

        return [
            'session_id'       => $sessionId,
            'collector_id'     => $collectorId,
            'date'             => $date,
            'collections'      => $collections,
            'total_amount'     => array_sum(array_column($collections, 'amount')),
            'collection_count' => count($collections),
        ];
    }

    public function closeReconciliation(int $sessionId, int $closedBy): bool
    {
        $tid = TenantContext::getId();
        $sql = "UPDATE collection_reconciliation_sessions SET status = 'closed', closed_by = ?, closed_at = NOW() WHERE id = ?" . ($tid > 1 ? " AND tenant_id = ?" : "");
        $this->db->execute($sql, array_merge([$closedBy, $sessionId], $tid > 1 ? [$tid] : []));
        return true;
    }

    public function getReconciliationSessions(array $filters = []): array
    {
        $tid = TenantContext::getId();
        $where = "WHERE 1=1" . ($tid > 1 ? " AND tenant_id = ?" : "");
        $params = $tid > 1 ? [$tid] : [];

        if (!empty($filters['collector_id'])) {
            $where .= " AND collector_id = ?";
            $params[] = $filters['collector_id'];
        }
        if (!empty($filters['status'])) {
            $where .= " AND status = ?";
            $params[] = $filters['status'];
        }
        if (!empty($filters['from_date'])) {
            $where .= " AND reconciliation_date >= ?";
            $params[] = $filters['from_date'];
        }
        if (!empty($filters['to_date'])) {
            $where .= " AND reconciliation_date <= ?";
            $params[] = $filters['to_date'];
        }

        $where .= " ORDER BY reconciliation_date DESC";
        return $this->db->fetchAll("SELECT * FROM collection_reconciliation_sessions $where", $params) ?: [];
    }

    public function getCollectionStats(): array
    {
        $tid = TenantContext::getId();
        $where = $tid > 1 ? " WHERE tenant_id = ?" : "";
        $params = $tid > 1 ? [$tid] : [];

        $pending = $this->db->fetchOne("SELECT COALESCE(SUM(amount), 0) AS total, COUNT(*) AS count FROM cash_collections WHERE status = 'submitted'" . ($tid > 1 ? " AND tenant_id = ?" : ""), $params);
        $verified = $this->db->fetchOne("SELECT COALESCE(SUM(amount), 0) AS total, COUNT(*) as count FROM cash_collections WHERE status = 'verified'" . ($tid > 1 ? " AND tenant_id = ?" : ""), $params);
        $rejected = $this->db->fetchOne("SELECT COALESCE(SUM(amount), 0) AS total FROM cash_collections WHERE status = 'rejected'" . ($tid > 1 ? " AND tenant_id = ?" : ""), $params);

        return [
            'pending'  => (float)($pending['total'] ?? 0),
            'pending_count' => (int)($pending['count'] ?? 0),
            'verified' => (float)($verified['total'] ?? 0),
            'verified_count' => (int)($verified['count'] ?? 0),
            'rejected' => (float)($rejected['total'] ?? 0),
            'total'    => (float)(($pending['total'] ?? 0) + ($verified['total'] ?? 0) + ($rejected['total'] ?? 0)),
        ];
    }

    public function listCollectors(): array
    {
        $tid = TenantContext::getId();
        $sql = "SELECT id, name, email, phone FROM users WHERE role IN ('employee', 'telecaller', 'associate') AND status = 'active'" . ($tid > 1 ? " AND tenant_id = ?" : "");
        return $this->db->fetchAll($sql, $tid > 1 ? [$tid] : []) ?: [];
    }
}
