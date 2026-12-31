<?php
namespace App\Services;

use App\Core\Database\Database;

use \App\Traits\ServiceTenantTrait;

class WalletService
{
    use \App\Traits\ServiceTenantTrait;

    private Database $db;

    public function __construct()
    {
        $this->db = Database::getInstance();
    }

    public function ensureWallet(int $userId): bool
    {
        try {
            $existing = $this->db->fetchOne("SELECT id FROM wallet_points WHERE user_id = ?" . $this->tenantSql() . " LIMIT 1", [$userId]);
            if ($existing) return true;
            $insertData = $this->tenantInsertData();
            $this->db->insert('wallet_points', array_merge([
                'user_id' => $userId,
                'points_balance' => 0.00,
                'total_earned' => 0.00,
                'total_used' => 0.00,
                'total_transferred_to_emi' => 0.00,
                'referral_earnings' => 0.00,
                'commission_earnings' => 0.00,
                'bonus_earnings' => 0.00,
                'status' => 'active',
                'created_at' => date('Y-m-d H:i:s'),
                'updated_at' => date('Y-m-d H:i:s')
            ], $insertData));
            return true;
        } catch (\Throwable $e) {
            error_log("WalletService::ensureWallet error: " . $e->getMessage());
            return false;
        }
    }

    public function getBalance(int $userId): float
    {
        try {
            $w = $this->db->fetchOne("SELECT points_balance FROM wallet_points WHERE user_id = ?" . $this->tenantSql(), [$userId]);
            return $w ? (float)$w['points_balance'] : 0.0;
        } catch (\Throwable $e) {
            return 0.0;
        }
    }

    private const VALID_CATEGORIES = ['referral', 'commission', 'bonus', 'emi_transfer', 'withdrawal', 'adjustment'];

    public function credit(int $userId, float $amount, string $category, string $description, ?int $referenceId = null, string $referenceType = 'user', ?string $idemKey = null, ?int $relatedUserId = null): bool
    {
        // Fail closed BEFORE any DB write: non-positive amounts and unknown
        // categories must never move money (ledger ENUM would throw after the
        // balance UPDATE, leaving money without a ledger row).
        if ($amount <= 0) {
            error_log("WalletService::credit rejected: non-positive amount {$amount} for user {$userId}");
            return false;
        }
        if (!in_array($category, self::VALID_CATEGORIES, true)) {
            error_log("WalletService::credit rejected: invalid category '{$category}' for user {$userId}");
            return false;
        }
        try {
            $this->ensureWallet($userId);
            $this->db->beginTransaction();
            try {
                if ($idemKey !== null && $idemKey !== '') {
                    $dup = $this->db->fetchOne("SELECT id FROM wallet_transactions WHERE idem_key = ? AND user_id = ? LIMIT 1", [$idemKey, $userId]);
                    if ($dup) {
                        $this->db->rollBack();
                        return true; // idempotent replay
                    }
                }
                // S455: Lock row with FOR UPDATE inside transaction to prevent race conditions & double-credit overwrite
                $wallet = $this->db->fetchOne("SELECT * FROM wallet_points WHERE user_id = ?" . $this->tenantSql() . " LIMIT 1 FOR UPDATE", [$userId]);
                if (!$wallet) {
                    $this->db->rollBack();
                    return false;
                }
                $balanceBefore = (float)$wallet['points_balance'];
                $newBalance = $balanceBefore + $amount;
                $newTotalEarned = (float)$wallet['total_earned'] + $amount;
                $field = $category === 'referral' ? 'referral_earnings' : ($category === 'commission' ? 'commission_earnings' : 'bonus_earnings');

                $this->db->query(
                    "UPDATE wallet_points SET points_balance = ?, total_earned = ?, {$field} = {$field} + ?, updated_at = NOW() WHERE user_id = ?" . $this->tenantSql(),
                    [$newBalance, $newTotalEarned, $amount, $userId]
                );
                $txn = array_merge([
                    'user_id' => $userId,
                    'transaction_type' => 'credit',
                    'transaction_category' => $category,
                    'amount' => $amount,
                    'balance_before' => $balanceBefore,
                    'balance_after' => $newBalance,
                    'description' => $description,
                    'status' => 'completed',
                    'created_at' => date('Y-m-d H:i:s')
                ], $this->tenantInsertData());
                if ($referenceId) {
                    $txn['reference_id'] = $referenceId;
                    $txn['reference_type'] = $referenceType;
                }
                $rel = $relatedUserId ?? (($referenceType === 'user' && $referenceId) ? $referenceId : null);
                if ($rel) {
                    $txn['related_user_id'] = $rel;
                }
                if ($idemKey !== null && $idemKey !== '') {
                    $txn['idem_key'] = $idemKey;
                }
                $this->db->insert('wallet_transactions', $txn);
                $this->db->commit();
                return true;
            } catch (\Throwable $e) {
                if ($this->db->inTransaction()) {
                    $this->db->rollBack();
                }
                throw $e;
            }
        } catch (\Throwable $e) {
            error_log("WalletService::credit error: " . $e->getMessage());
            return false;
        }
    }

    public function debit(int $userId, float $amount, string $description, string $category = 'withdrawal', ?int $referenceId = null, string $referenceType = 'user', ?string $idemKey = null, ?int $relatedUserId = null): bool
    {
        // Fail closed: negative/zero amounts would ADD money (balance check
        // passes since balance < negative is false); unknown categories would
        // throw on the ledger ENUM after the balance UPDATE.
        if ($amount <= 0) {
            error_log("WalletService::debit rejected: non-positive amount {$amount} for user {$userId}");
            return false;
        }
        if (!in_array($category, self::VALID_CATEGORIES, true)) {
            error_log("WalletService::debit rejected: invalid category '{$category}' for user {$userId}");
            return false;
        }
        try {
            $this->db->beginTransaction();
            try {
                if ($idemKey !== null && $idemKey !== '') {
                    $dup = $this->db->fetchOne("SELECT id FROM wallet_transactions WHERE idem_key = ? AND user_id = ? LIMIT 1", [$idemKey, $userId]);
                    if ($dup) {
                        $this->db->rollBack();
                        return true; // idempotent replay
                    }
                }
                // S455: Lock row with FOR UPDATE inside transaction to prevent concurrent overdraft / race conditions
                $wallet = $this->db->fetchOne("SELECT * FROM wallet_points WHERE user_id = ?" . $this->tenantSql() . " LIMIT 1 FOR UPDATE", [$userId]);
                if (!$wallet || (float)$wallet['points_balance'] < $amount) {
                    $this->db->rollBack();
                    return false;
                }
                $balanceBefore = (float)$wallet['points_balance'];
                $newBalance = $balanceBefore - $amount;
                $newTotalUsed = (float)$wallet['total_used'] + $amount;

                // Atomic conditional debit prevents negative balance under all circumstances
                $this->db->query(
                    "UPDATE wallet_points SET points_balance = ?, total_used = ?, updated_at = NOW() WHERE user_id = ? AND points_balance >= ?" . $this->tenantSql(),
                    [$newBalance, $newTotalUsed, $userId, $amount]
                );
                $txn = array_merge([
                    'user_id' => $userId,
                    'transaction_type' => 'debit',
                    'transaction_category' => $category,
                    'amount' => $amount,
                    'balance_before' => $balanceBefore,
                    'balance_after' => $newBalance,
                    'description' => $description,
                    'status' => 'completed',
                    'created_at' => date('Y-m-d H:i:s')
                ], $this->tenantInsertData());
                if ($referenceId) {
                    $txn['reference_id'] = $referenceId;
                    $txn['reference_type'] = $referenceType;
                }
                $rel = $relatedUserId ?? (($referenceType === 'user' && $referenceId) ? $referenceId : null);
                if ($rel) {
                    $txn['related_user_id'] = $rel;
                }
                if ($idemKey !== null && $idemKey !== '') {
                    $txn['idem_key'] = $idemKey;
                }
                $this->db->insert('wallet_transactions', $txn);
                $this->db->commit();
                return true;
            } catch (\Throwable $e) {
                if ($this->db->inTransaction()) {
                    $this->db->rollBack();
                }
                throw $e;
            }
        } catch (\Throwable $e) {
            error_log("WalletService::debit error: " . $e->getMessage());
            return false;
        }
    }

    public function getTransactions(int $userId, int $limit = 20): array
    {
        try {
            return $this->db->fetchAll(
                "SELECT * FROM wallet_transactions WHERE user_id = ?" . $this->tenantSql() . " ORDER BY created_at DESC LIMIT ?",
                [$userId, $limit]
            );
        } catch (\Throwable $e) {
            return [];
        }
    }

    public function transferToEmi(int $userId, float $amount, int $bookingId, string $description = ''): bool
    {
        // Fail closed: reject non-positive amounts to prevent balance inflation
        if ($amount <= 0) {
            error_log("WalletService::transferToEmi rejected: non-positive amount {$amount} for user {$userId}");
            return false;
        }
        try {
            // S264 + S455: atomic + FOR UPDATE + conditional balance check
            $this->db->beginTransaction();
            try {
                $wallet = $this->db->fetchOne("SELECT * FROM wallet_points WHERE user_id = ?" . $this->tenantSql() . " LIMIT 1 FOR UPDATE", [$userId]);
                if (!$wallet || (float)$wallet['points_balance'] < $amount) {
                    $this->db->rollBack();
                    return false;
                }
                $newBalance = (float)$wallet['points_balance'] - $amount;
                $newEmiTransfer = (float)$wallet['total_transferred_to_emi'] + $amount;
                $this->db->query(
                    "UPDATE wallet_points SET points_balance = ?, total_transferred_to_emi = ?, updated_at = NOW() WHERE user_id = ? AND points_balance >= ?" . $this->tenantSql(),
                    [$newBalance, $newEmiTransfer, $userId, $amount]
                );
                $this->db->insert('wallet_transactions', array_merge([
                    'user_id' => $userId,
                    'transaction_type' => 'debit',
                    'transaction_category' => 'emi_transfer',
                    'amount' => $amount,
                    'balance_before' => $wallet['points_balance'],
                    'balance_after' => $newBalance,
                    'description' => $description ?: "Transferred to EMI for booking #{$bookingId}",
                    'reference_id' => $bookingId,
                    'reference_type' => 'booking',
                    'status' => 'completed',
                    'created_at' => date('Y-m-d H:i:s')
                ], $this->tenantInsertData()));
                $this->db->commit();
                return true;
            } catch (\Throwable $e) {
                try { $this->db->rollBack(); } catch (\Throwable $ignored) {}
                throw $e;
            }
        } catch (\Throwable $e) {
            error_log("WalletService::transferToEmi error: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Pay one canonical EMI installment from the user's wallet.
     *
     * Debits wallet_points, updates booking_payment_schedules and writes a
     * cleared booking payment receipt in one transaction. This replaces the
     * old wallet->emi_schedule path, which debited the wallet but credited a
     * duplicate legacy ledger the passbook/dunning never read.
     *
     * @return array{success: bool, message: string, is_fully_paid?: bool, receipt?: string, status?: string}
     */
    public function payEmiFromWallet(int $userId, int $scheduleId, float $amount): array
    {
        $amount = round($amount, 2);
        if ($amount <= 0) {
            return ['success' => false, 'message' => 'Invalid transfer amount'];
        }

        $tid = $this->tenantId();
        $tSql = $tid > 1 ? " AND s.tenant_id = ?" : "";
        $tParams = $tid > 1 ? [$tid] : [];

        $this->db->beginTransaction();
        try {
            // Lock the installment first: two concurrent payments must not
            // both pass the status check and then lose one update.
            $inst = $this->db->fetchOne(
                "SELECT s.*, pb.customer_id, pb.user_id AS booking_user_id, pb.booking_number
                   FROM booking_payment_schedules s
                   JOIN plot_bookings pb ON pb.id = s.booking_id
                  WHERE s.id = ? AND s.status IN ('pending','overdue','partial') AND s.deleted_at IS NULL
                    AND pb.status NOT IN ('cancelled', 'transferred')
                    AND NOT EXISTS (SELECT 1 FROM emi_plans ep WHERE ep.booking_id = pb.id AND ep.status = 'cancelled')" . $tSql . "
                  FOR UPDATE",
                array_merge([$scheduleId], $tParams)
            );
            if (!$inst) {
                $this->db->rollBack();
                return ['success' => false, 'message' => 'EMI record not found or already settled'];
            }

            $due = round(
                (float)$inst['amount'] + (float)($inst['late_fee'] ?? 0)
                + (float)($inst['accrued_penalty'] ?? 0) - (float)($inst['paid_amount'] ?? 0),
                2
            );
            if ($due <= 0) {
                $this->db->rollBack();
                return ['success' => false, 'message' => 'Nothing is due on this installment'];
            }
            if ($amount > $due + 0.05) {
                $this->db->rollBack();
                return ['success' => false, 'message' => 'Transfer amount cannot exceed remaining due: ₹' . number_format($due, 2)];
            }

            $wallet = $this->db->fetchOne("SELECT * FROM wallet_points WHERE user_id = ? LIMIT 1 FOR UPDATE", [$userId]);
            if (!$wallet || (float)$wallet['points_balance'] < $amount) {
                $this->db->rollBack();
                return ['success' => false, 'message' => 'Insufficient wallet balance'];
            }

            $newBalance = round((float)$wallet['points_balance'] - $amount, 2);
            $walletStmt = $this->db->query(
                "UPDATE wallet_points
                    SET points_balance = ?, total_used = COALESCE(total_used,0) + ?,
                        total_transferred_to_emi = COALESCE(total_transferred_to_emi,0) + ?, updated_at = NOW()
                  WHERE user_id = ? AND points_balance >= ?",
                [$newBalance, $amount, $amount, $userId, $amount]
            );
            if ($walletStmt->rowCount() !== 1) {
                $this->db->rollBack();
                return ['success' => false, 'message' => 'Wallet balance changed - please retry'];
            }

            $walletTxnId = $this->db->insert('wallet_transactions', array_merge([
                'user_id' => $userId,
                'transaction_type' => 'debit',
                'transaction_category' => 'emi_transfer',
                'amount' => $amount,
                'balance_before' => $wallet['points_balance'],
                'balance_after' => $newBalance,
                'description' => "EMI payment via wallet - schedule #{$scheduleId}",
                'reference_id' => $scheduleId,
                'reference_type' => 'emi',
                'status' => 'completed',
                'created_at' => date('Y-m-d H:i:s'),
            ], $this->tenantInsertData()));

            $newPaid = round((float)($inst['paid_amount'] ?? 0) + $amount, 2);
            $fullyPaid = $newPaid >= (float)$inst['amount'];
            $this->db->execute(
                "UPDATE booking_payment_schedules
                    SET paid_amount = ?, status = ?, paid_date = COALESCE(?, paid_date), updated_at = NOW()
                  WHERE id = ?",
                [$newPaid, $fullyPaid ? 'paid' : 'partial', $fullyPaid ? date('Y-m-d') : null, $scheduleId]
            );

            $receiptNo = 'APS-WLT-' . date('Ymd') . '-' . str_pad((string)$scheduleId, 6, '0', STR_PAD_LEFT) . '-' . str_pad((string)mt_rand(1, 9999), 4, '0', STR_PAD_LEFT);
            $this->db->execute(
                "INSERT INTO booking_payment_receipts
                    (tenant_id, booking_id, installment_id, receipt_number, receipt_date, amount,
                     payment_mode, transaction_ref, collected_by, status, notes, created_at)
                 VALUES (?, ?, ?, ?, CURDATE(), ?, 'wallet', ?, ?, 'cleared', 'Paid via Wallet - EMI transfer', NOW())",
                [
                    $tid > 0 ? $tid : (int)($inst['tenant_id'] ?? 1),
                    (int)$inst['booking_id'], $scheduleId, $receiptNo, $amount,
                    'WLT-' . $walletTxnId, $userId,
                ]
            );

            $this->db->insert('wallet_emi_transfers', [
                'user_id' => $userId,
                'emi_id' => $scheduleId,
                'emi_amount' => (float)$inst['amount'],
                'wallet_amount_used' => $amount,
                'transaction_id' => $walletTxnId,
                'transfer_status' => 'completed',
                'transferred_at' => date('Y-m-d H:i:s'),
                'created_at' => date('Y-m-d H:i:s'),
            ]);

            $this->db->commit();

            return [
                'success' => true,
                'message' => 'Wallet amount applied to EMI installment',
                'is_fully_paid' => $fullyPaid,
                'receipt' => $receiptNo,
                'status' => $fullyPaid ? 'paid' : 'partial',
            ];
        } catch (\Throwable $e) {
            try {
                $this->db->rollBack();
            } catch (\Throwable $ignored) {
            }
            error_log('WalletService::payEmiFromWallet error: ' . $e->getMessage());
            return ['success' => false, 'message' => 'Transfer failed: ' . $e->getMessage()];
        }
    }
}
