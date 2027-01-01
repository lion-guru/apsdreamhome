<?php

namespace App\Services;

use PDO;
use Exception;
use App\Core\Database\Database;
use App\Traits\ServiceTenantTrait;

/**
 * Payout Batch Service
 * ────────────────────
 * Manages commission payout batches with full lifecycle:
 *   draft → pending_approval → approved → processing → completed
 *
 * Features:
 *   - Auto-populate batch from pending ledger entries
 *   - TDS deduction calculation (194C/194J)
 *   - Bank transfer export (NEFT/RTGS format)
 *   - UPI batch payments
 *   - Approval workflow with multi-level approval
 *   - Payment status tracking per entry
 */
class PayoutBatchService
{
    use ServiceTenantTrait;

    /** @var PDO */
    private $pdo;

    public function __construct(PDO $pdo = null)
    {
        $this->pdo = $pdo ?: $this->getDb();
    }

    private function getDb(): PDO
    {
        return Database::getInstance()->getConnection();
    }

    // ── BATCH CRUD ──

    /**
     * Create a new payout batch (draft).
     */
    public function createBatch(array $data): array
    {
        try {
            $stmt = $this->pdo->prepare("
                INSERT INTO payout_batches
                    (batch_name, batch_type, period_from, period_to, notes, created_by, status, created_at, tenant_id)
                VALUES (?, ?, ?, ?, ?, ?, 'draft', NOW(), ?)
            ");
            $stmt->execute([
                $data['batch_name'],
                $data['batch_type'] ?? 'commission',
                $data['period_from'] ?? null,
                $data['period_to'] ?? null,
                $data['notes'] ?? null,
                $data['created_by'],
                $this->tenantId(),
            ]);

            $batchId = (int)$this->pdo->lastInsertId();
            return ['success' => true, 'batch_id' => $batchId];
        } catch (\Throwable $e) {
            error_log("[PayoutBatch] createBatch FAILED: " . $e->getMessage());
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    /**
     * Auto-populate a batch from pending ledger entries.
     * Filters by commission type, date range, and status.
     */
    /** Admin/processing fee % deducted on every payout (over TDS). */
    public const ADMIN_FEE_PCT = 5.0;

    /** Schema guard: admin_fee must exist (no runtime DDL without owner-approved migration). */
    private function ensureAdminFeeColumn(): void
    {
        try {
            $cols = $this->pdo->query("SHOW COLUMNS FROM payout_entries LIKE 'admin_fee'")->fetchAll(\PDO::FETCH_ASSOC);
            if (empty($cols)) {
                error_log('[PayoutBatch] ensureAdminFeeColumn: missing payout_entries.admin_fee; schema migration required (no runtime ALTER).');
            }
        } catch (\Throwable $e) { error_log('[PayoutBatch] ensureAdminFeeColumn: ' . $e->getMessage()); }
    }

    public function autoPopulateBatch(int $batchId, string $commissionType = '', string $fromDate = '', string $toDate = ''): array
    {
        $this->ensureAdminFeeColumn();
        try {
            $this->pdo->beginTransaction();
            $tid = $this->tenantId();

            $batch = $this->getBatch($batchId);
            if (!$batch) {
                $this->pdo->rollBack();
                return ['success' => false, 'error' => 'Batch not found'];
            }
            if ($batch['status'] !== 'draft') {
                $this->pdo->rollBack();
                return ['success' => false, 'error' => 'Batch must be in draft status to populate'];
            }

            // Build query for pending ledger entries
            $where = ["ml.status = 'pending'"];
            $params = [];

            if ($commissionType) {
                $where[] = "ml.commission_type = ?";
                $params[] = $commissionType;
            }
            if ($fromDate) {
                $where[] = "ml.created_at >= ?";
                $params[] = $fromDate . ' 00:00:00';
            }
            if ($toDate) {
                $where[] = "ml.created_at <= ?";
                $params[] = $toDate . ' 23:59:59';
            }

            // Use batch period if set
            if (!$fromDate && $batch['period_from']) {
                $where[] = "ml.created_at >= ?";
                $params[] = $batch['period_from'] . ' 00:00:00';
            }
            if (!$toDate && $batch['period_to']) {
                $where[] = "ml.created_at <= ?";
                $params[] = $batch['period_to'] . ' 23:59:59';
            }

            $whereStr = implode(' AND ', $where);

            // Fetch eligible entries
            $sql = "
                SELECT ml.id, ml.beneficiary_user_id, ml.commission_type, ml.amount,
                       ml.source_user_id, ml.booking_id, ml.plan_id, ml.plan_version,
                       u.name as beneficiary_name
                FROM mlm_commission_ledger ml
                LEFT JOIN users u ON u.id = ml.beneficiary_user_id
                WHERE $whereStr" . ($tid > 1 ? " AND ml.tenant_id = ?" : "") . "
                ORDER BY ml.beneficiary_user_id, ml.created_at
            ";
            $stmt = $this->pdo->prepare($sql);
            $execParams = $params;
            if ($tid > 1) $execParams[] = $tid;
            $stmt->execute($execParams);
            $entries = $stmt->fetchAll(PDO::FETCH_ASSOC);

            if (empty($entries)) {
                $this->pdo->rollBack();
                return ['success' => false, 'error' => 'No pending entries found for the specified criteria'];
            }

            // Check if entries already assigned to another batch
            $existingBatch = $this->pdo->prepare("
                SELECT pe.ledger_id FROM payout_entries pe
                WHERE pe.ledger_id IN (" . implode(',', array_fill(0, count($entries), '?')) . ")
                AND pe.status != 'cancelled'" . ($tid > 1 ? " AND pe.tenant_id = ?" : "") . "
            ");
            $existingParams = array_column($entries, 'id');
            if ($tid > 1) $existingParams[] = $tid;
            $existingBatch->execute($existingParams);
            $existingIds = array_flip($existingBatch->fetchAll(PDO::FETCH_COLUMN));

            // TDS: delegate to TdsConfigService (194H for brokerage/commission)
            $tdsConfig = new \App\Services\MLM\TdsConfigService($this->pdo);
            $tdsRate = 5.0; // fallback — 194H default with PAN

            $inserted = 0;
            $totalAmount = 0;

            $ins = $this->pdo->prepare("
                INSERT INTO payout_entries
                    (batch_id, ledger_id, beneficiary_user_id, beneficiary_name,
                     commission_type, amount, tds_amount, admin_fee, net_amount, status, created_at, tenant_id)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 'pending', NOW(), ?)
            ");

            foreach ($entries as $entry) {
                if (isset($existingIds[$entry['id']])) {
                    continue; // Already in a batch
                }

                $amount = (float)$entry['amount'];
                $tdsResult = $tdsConfig->calculateForCommission($amount);
                $tds = $tdsResult['tds_amount'];
                $adminFee = round($amount * self::ADMIN_FEE_PCT / 100, 2);
                $net = $amount - $tds - $adminFee;

                $ins->execute([
                    $batchId,
                    $entry['id'],
                    $entry['beneficiary_user_id'],
                    $entry['beneficiary_name'] ?? null,
                    $entry['commission_type'],
                    $amount,
                    $tds,
                    $adminFee,
                    round($net, 2),
                    $this->tenantId(),
                ]);

                $totalAmount += $amount;
                $inserted++;
            }

            // Update batch totals
            $this->pdo->prepare("
                UPDATE payout_batches
                SET total_entries = total_entries + ?, total_amount = total_amount + ?, updated_at = NOW()
                WHERE id = ? AND tenant_id = ?
            ")->execute([$inserted, $totalAmount, $batchId, $this->tenantId()]);

            $this->pdo->commit();

            return [
                'success'       => true,
                'batch_id'      => $batchId,
                'entries_added' => $inserted,
                'total_amount'  => round($totalAmount, 2),
                'skipped'       => count($entries) - $inserted,
            ];
        } catch (\Throwable $e) {
            $this->pdo->rollBack();
            error_log("[PayoutBatch] autoPopulateBatch FAILED: " . $e->getMessage());
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    /**
     * Submit batch for approval.
     */
    public function submitForApproval(int $batchId): array
    {
        $batch = $this->getBatch($batchId);
        if (!$batch) return ['success' => false, 'error' => 'Batch not found'];
        if ($batch['status'] !== 'draft') return ['success' => false, 'error' => 'Only draft batches can be submitted'];
        if ($batch['total_entries'] == 0) return ['success' => false, 'error' => 'Batch has no entries'];

        $stmt = $this->pdo->prepare("UPDATE payout_batches SET status = 'pending_approval', updated_at = NOW() WHERE id = ? AND tenant_id = ? AND status = 'draft'");
        $stmt->execute([$batchId, $this->tenantId()]);
        if ($stmt->rowCount() !== 1) {
            return ['success' => false, 'error' => 'Batch state changed, please refresh'];
        }
        return ['success' => true];
    }

    /**
     * Approve a batch.
     */
    public function approveBatch(int $batchId, int $approvedBy): array
    {
        $batch = $this->getBatch($batchId);
        if (!$batch) return ['success' => false, 'error' => 'Batch not found'];
        if ($batch['status'] !== 'pending_approval') return ['success' => false, 'error' => 'Batch not in pending approval status'];

        $stmt = $this->pdo->prepare("
            UPDATE payout_batches
            SET status = 'approved', approved_by = ?, approved_at = NOW(), updated_at = NOW()
            WHERE id = ? AND tenant_id = ? AND status = 'pending_approval'
        ");
        $stmt->execute([$approvedBy, $batchId, $this->tenantId()]);
        if ($stmt->rowCount() !== 1) {
            return ['success' => false, 'error' => 'Batch state changed, please refresh'];
        }
        return ['success' => true];
    }

    /**
     * Reject a batch.
     */
    public function rejectBatch(int $batchId, int $rejectedBy, string $reason = ''): array
    {
        $batch = $this->getBatch($batchId);
        if (!$batch) return ['success' => false, 'error' => 'Batch not found'];
        if ($batch['status'] !== 'pending_approval') return ['success' => false, 'error' => 'Batch not in pending approval'];

        $this->pdo->prepare("
            UPDATE payout_batches
            SET status = 'rejected', notes = CONCAT(COALESCE(notes, ''), '\nRejected: ', ?), updated_at = NOW()
            WHERE id = ? AND tenant_id = ?
        ")->execute([$reason, $batchId, $this->tenantId()]);

        // Cancel all pending entries
        $this->pdo->prepare("UPDATE payout_entries SET status = 'cancelled' WHERE batch_id = ? AND status = 'pending' AND tenant_id = ?")->execute([$batchId, $this->tenantId()]);

        // Return entries to pending in ledger
        $tid = $this->tenantId();
        $ledgerIds = $this->pdo->prepare("SELECT ledger_id FROM payout_entries WHERE batch_id = ? AND status = 'cancelled' AND ledger_id IS NOT NULL" . ($tid > 1 ? " AND tenant_id = ?" : ""));
        $ledgerIds->execute($tid > 1 ? [$batchId, $tid] : [$batchId]);
        foreach ($ledgerIds->fetchAll(PDO::FETCH_COLUMN) as $lid) {
            $this->pdo->prepare("UPDATE mlm_commission_ledger SET status = 'pending' WHERE id = ? AND status = 'processing' AND tenant_id = ?")->execute([$lid, $tid]);
        }

        return ['success' => true];
    }

    /**
     * Mark batch as processing (payments initiated).
     */
    public function startProcessing(int $batchId, int $processedBy): array
    {
        $batch = $this->getBatch($batchId);
        if (!$batch) return ['success' => false, 'error' => 'Batch not found'];
        if ($batch['status'] !== 'approved') return ['success' => false, 'error' => 'Batch must be approved first'];

        $this->pdo->beginTransaction();

        try {
            $stmt = $this->pdo->prepare("
                UPDATE payout_batches
                SET status = 'processing', processed_by = ?, processed_at = NOW(), updated_at = NOW()
                WHERE id = ? AND tenant_id = ? AND status = 'approved'
            ");
            $stmt->execute([$processedBy, $batchId, $this->tenantId()]);
            if ($stmt->rowCount() !== 1) {
                $this->pdo->rollBack();
                return ['success' => false, 'error' => 'Batch state changed, please refresh'];
            }

            $tid = $this->tenantId();
            $entriesStmt = $this->pdo->prepare("UPDATE payout_entries SET status = 'processing' WHERE batch_id = ? AND status = 'pending'" . ($tid > 1 ? " AND tenant_id = ?" : ""));
            $entriesStmt->execute($tid > 1 ? [$batchId, $tid] : [$batchId]);

            // Mark ledger entries as processing
            $ledgerIds = $this->pdo->prepare("SELECT ledger_id FROM payout_entries WHERE batch_id = ? AND ledger_id IS NOT NULL" . ($tid > 1 ? " AND tenant_id = ?" : ""));
            $ledgerIds->execute($tid > 1 ? [$batchId, $tid] : [$batchId]);
            foreach ($ledgerIds->fetchAll(PDO::FETCH_COLUMN) as $lid) {
                $this->pdo->prepare("UPDATE mlm_commission_ledger SET status = 'processing' WHERE id = ? AND status = 'pending' AND tenant_id = ?")->execute([$lid, $tid]);
            }

            $this->pdo->commit();
            return ['success' => true];
        } catch (\Throwable $e) {
            $this->pdo->rollBack();
            throw $e;
        }
    }

    /**
     * Mark a single entry as completed (payment done).
     */
    public function completeEntry(int $entryId, string $paymentRef = ''): array
    {
        $this->pdo->beginTransaction();
        try {
            $stmt = $this->pdo->prepare("
                UPDATE payout_entries
                SET status = 'completed', payment_reference = ?, processed_at = NOW()
                WHERE id = ? AND status IN ('pending', 'processing') AND tenant_id = ?
            ");
            $stmt->execute([$paymentRef, $entryId, $this->tenantId()]);

            if ($stmt->rowCount() === 0) {
                $this->pdo->rollBack();
                return ['success' => false, 'error' => 'Entry not found or not in processable status'];
            }

            // Get ledger_id and update ledger
            $tid = $this->tenantId();
            $entry = $this->pdo->prepare("SELECT ledger_id FROM payout_entries WHERE id = ?" . ($tid > 1 ? " AND tenant_id = ?" : ""));
            $entry->execute($tid > 1 ? [$entryId, $tid] : [$entryId]);
            $ledgerId = $entry->fetchColumn();

            if ($ledgerId) {
                // Accept pending/processing to avoid completed payout entry with pending ledger.
                $this->pdo->prepare("UPDATE mlm_commission_ledger SET status = 'paid', paid_at = NOW(), updated_at = NOW() WHERE id = ? AND status IN ('pending', 'processing') AND tenant_id = ?")->execute([$ledgerId, $this->tenantId()]);

                // Mirror the payout into the booking commission split (when the
                // booking has one) so a paid commission never leaves its split
                // rows stuck on "pending".
                try {
                    $led = $this->pdo->prepare("SELECT booking_id, beneficiary_user_id FROM mlm_commission_ledger WHERE id = ? LIMIT 1");
                    $led->execute([$ledgerId]);
                    $ledRow = $led->fetch(\PDO::FETCH_ASSOC) ?: [];
                    $bookingId = (int)($ledRow['booking_id'] ?? 0);
                    $beneficiary = (int)($ledRow['beneficiary_user_id'] ?? 0);
                    if ($bookingId > 0 && $beneficiary > 0) {
                        $this->pdo->prepare(
                            "UPDATE booking_commission_splits
                             SET status = 'paid', payment_reference = ?
                             WHERE booking_id = ? AND beneficiary_user_id = ? AND status = 'pending'"
                        )->execute([
                            $paymentRef !== '' ? $paymentRef : ('LEDGER-' . $ledgerId),
                            $bookingId,
                            $beneficiary,
                        ]);
                    }
                } catch (\Throwable $e) {
                    error_log('PayoutBatchService: commission split mirror failed: ' . $e->getMessage());
                }
            }

            // Check if batch is complete
            $batchStmt = $this->pdo->prepare("SELECT batch_id FROM payout_entries WHERE id = ?" . ($tid > 1 ? " AND tenant_id = ?" : ""));
            $batchStmt->execute($tid > 1 ? [$entryId, $tid] : [$entryId]);
            $batchId = $batchStmt->fetchColumn();
            $this->checkBatchCompletion((int) $batchId);

            $this->pdo->commit();
            return ['success' => true];
        } catch (\Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }
    }

    /**
     * Complete the entire batch.
     */
    public function completeBatch(int $batchId): array
    {
        $batch = $this->getBatch($batchId);
        if (!$batch) return ['success' => false, 'error' => 'Batch not found'];

        // Check all entries are completed
        $pendingStmt = $this->pdo->prepare("
            SELECT COUNT(*) FROM payout_entries
            WHERE batch_id = ? AND status NOT IN ('completed', 'cancelled')
        ");
        $pendingStmt->execute([$batchId]);
        $pending = $pendingStmt->fetchColumn();

        if ((int)$pending > 0) {
            return ['success' => false, 'error' => "$pending entries still pending"];
        }

        $stmt = $this->pdo->prepare("UPDATE payout_batches SET status = 'completed', updated_at = NOW() WHERE id = ? AND tenant_id = ? AND status IN ('processing','approved')");
        $stmt->execute([$batchId, $this->tenantId()]);
        if ($stmt->rowCount() !== 1) {
            $fresh = $this->getBatch($batchId);
            if (($fresh['status'] ?? '') === 'completed') {
                return ['success' => true];
            }
            return ['success' => false, 'error' => 'Batch state changed, please refresh'];
        }
        return ['success' => true];
    }

    // ── QUERIES ──

    /**
     * Get a single batch with stats.
     */
    public function getBatch(int $batchId): ?array
    {
        $tid = $this->tenantId();
        $sql = "
            SELECT b.*,
                   c.name as created_by_name,
                   a.name as approved_by_name
            FROM payout_batches b
            LEFT JOIN users c ON c.id = b.created_by
            LEFT JOIN users a ON a.id = b.approved_by
            WHERE b.id = ?" . ($tid > 1 ? " AND b.tenant_id = ?" : "") . "
        ";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($tid > 1 ? [$batchId, $tid] : [$batchId]);
        return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    /**
     * Get batch entries (paginated).
     */
    public function getBatchEntries(int $batchId, int $page = 1, int $perPage = 50): array
    {
        $tid = $this->tenantId();
        $tWhere = $tid > 1 ? " AND tenant_id = ?" : "";
        $countStmt = $this->pdo->prepare("SELECT COUNT(*) FROM payout_entries WHERE batch_id = ?" . $tWhere);
        $countStmt->execute($tid > 1 ? [$batchId, $tid] : [$batchId]);
        $total = $countStmt->fetchColumn();
        $totalPages = max(1, ceil($total / $perPage));
        $page = max(1, min($page, $totalPages));
        $offset = ($page - 1) * $perPage;

        $sql = "
            SELECT pe.*, ml.commission_type as orig_type, ml.booking_id, ml.sale_amount
            FROM payout_entries pe
            LEFT JOIN mlm_commission_ledger ml ON ml.id = pe.ledger_id
            WHERE pe.batch_id = ?" . $tWhere . "
            ORDER BY pe.beneficiary_name
            LIMIT ? OFFSET ?
        ";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($tid > 1 ? [$batchId, $tid, $perPage, $offset] : [$batchId, $perPage, $offset]);

        return [
            'items'       => $stmt->fetchAll(PDO::FETCH_ASSOC),
            'total'       => (int)$total,
            'page'        => $page,
            'total_pages' => $totalPages,
        ];
    }

    /**
     * Get all batches (paginated, filterable).
     */
    public function getBatches(string $status = '', string $type = '', int $page = 1, int $perPage = 20): array
    {
        $where = [];
        $params = [];
        $tid = $this->tenantId();
        if ($tid > 1) { $where[] = "b.tenant_id = ?"; $params[] = $tid; }
        if ($status) { $where[] = "b.status = ?"; $params[] = $status; }
        if ($type) { $where[] = "b.batch_type = ?"; $params[] = $type; }
        $whereStr = $where ? 'WHERE ' . implode(' AND ', $where) : '';

        $countSql = "SELECT COUNT(*) FROM payout_batches b $whereStr";
        $countStmt = $this->pdo->prepare($countSql);
        $countStmt->execute($params);
        $total = (int)$countStmt->fetchColumn();

        $totalPages = max(1, ceil($total / $perPage));
        $page = max(1, min($page, $totalPages));
        $offset = ($page - 1) * $perPage;

        $sql = "
            SELECT b.*, c.name as created_by_name, a.name as approved_by_name
            FROM payout_batches b
            LEFT JOIN users c ON c.id = b.created_by
            LEFT JOIN users a ON a.id = b.approved_by
            $whereStr
            ORDER BY b.created_at DESC
            LIMIT ? OFFSET ?
        ";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute(array_merge($params, [$perPage, $offset]));

        return [
            'items'       => $stmt->fetchAll(PDO::FETCH_ASSOC),
            'total'       => $total,
            'page'        => $page,
            'total_pages' => $totalPages,
        ];
    }

    /**
     * Get batch dashboard stats.
     */
    public function getStats(): array
    {
        $stats = [];
        $tid = $this->tenantId();
        $tWhere = $tid > 1 ? " WHERE tenant_id = ?" : "";
        $params = $tid > 1 ? [$tid] : [];
        $r = $this->pdo->prepare("
            SELECT status, COUNT(*) as cnt, COALESCE(SUM(total_amount), 0) as total
            FROM payout_batches
            $tWhere
            GROUP BY status
        ");
        $r->execute($params);
        foreach ($r->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $stats[$row['status']] = ['count' => (int)$row['cnt'], 'total' => (float)$row['total']];
        }
        return $stats;
    }

    /**
     * Generate bank export file (NEFT/RTGS format).
     */
    public function generateBankExport(int $batchId): array
    {
        $batch = $this->getBatch($batchId);
        if (!$batch) return ['success' => false, 'error' => 'Batch not found'];

        $tid = $this->tenantId();
        $tWhere = $tid > 1 ? " AND tenant_id = ?" : "";
        $entries = $this->pdo->prepare("
            SELECT pe.*, u.email, u.phone
            FROM payout_entries pe
            LEFT JOIN users u ON u.id = pe.beneficiary_user_id
            WHERE pe.batch_id = ? AND pe.status = 'pending'" . $tWhere . "
            ORDER BY pe.beneficiary_name
        ");
        $entries->execute($tid > 1 ? [$batchId, $tid] : [$batchId]);
        $rows = $entries->fetchAll(PDO::FETCH_ASSOC);

        // Generate CSV in NEFT format
        $csvRows = [];
        $csvRows[] = ['BENEFICIARY_NAME', 'ACCOUNT_NUMBER', 'IFSC_CODE', 'AMOUNT', 'REMARKS'];
        foreach ($rows as $row) {
            $csvRows[] = [
                $row['beneficiary_name'] ?? '',
                $row['beneficiary_account'] ?? '',
                $row['beneficiary_ifsc'] ?? '',
                number_format($row['net_amount'], 2, '.', ''),
                'Commission payout - ' . $batch['batch_name'],
            ];
        }

        $filename = "payout_batch_{$batchId}_" . date('Y-m-d_His') . ".csv";
        $filepath = dirname(__DIR__, 2) . '/storage/exports/' . $filename;

        $dir = dirname($filepath);
        if (!is_dir($dir)) mkdir($dir, 0755, true);

        $fp = fopen($filepath, 'w');
        foreach ($csvRows as $csvRow) {
            fputcsv($fp, $csvRow);
        }
        fclose($fp);

        $this->pdo->prepare("UPDATE payout_batches SET bank_export_file = ?, updated_at = NOW() WHERE id = ? AND tenant_id = ?")->execute([$filename, $batchId, $this->tenantId()]);

        return ['success' => true, 'file' => $filename, 'path' => $filepath, 'entries' => count($rows)];
    }

    // ── PRIVATE ──

    private function checkBatchCompletion(int $batchId): void
    {
        $tid = $this->tenantId();
        $tWhere = $tid > 1 ? " AND tenant_id = ?" : "";
        $pendingStmt = $this->pdo->prepare("
            SELECT COUNT(*) FROM payout_entries WHERE batch_id = ?" . $tWhere . " AND status NOT IN ('completed', 'cancelled')
        ");
        $pendingStmt->execute($tid > 1 ? [$batchId, $tid] : [$batchId]);
        $pending = $pendingStmt->fetchColumn();

        if ((int)$pending === 0) {
            $this->pdo->prepare("UPDATE payout_batches SET status = 'completed', updated_at = NOW() WHERE id = ? AND status = 'processing' AND tenant_id = ?")->execute([$batchId, $this->tenantId()]);
        }
    }
}
