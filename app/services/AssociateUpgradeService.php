<?php

namespace App\Services;

use App\Core\Database\Database;

/**
 * Customer -> Associate Partner upgrade.
 *
 * Extracted verbatim from the web ReferralController so the web desk and the
 * mobile app share ONE mutation: role change, associate profile, and the
 * Rs.500 welcome bonus (credited after the commit, because WalletService
 * opens its own transaction).
 */
class AssociateUpgradeService
{
    private $db;

    public function __construct($db = null)
    {
        $this->db = $db ?: Database::getInstance();
    }

    /**
     * @param bool $creditBonus false only for tests that must not touch the wallet
     * @return array{success: bool, already_associate?: bool, bonus_credited?: bool, message: string}
     */
    public function upgrade(int $userId, bool $creditBonus = true): array
    {
        if ($userId <= 0) {
            return ['success' => false, 'message' => 'User not found'];
        }
        $user = $this->db->fetchOne('SELECT id, role FROM users WHERE id = ? LIMIT 1', [$userId]);
        if (!$user) {
            return ['success' => false, 'message' => 'User not found'];
        }
        if (($user['role'] ?? '') === 'associate') {
            return [
                'success' => true,
                'already_associate' => true,
                'message' => 'You are already an Associate Partner!',
            ];
        }

        $ownsTransaction = !$this->db->inTransaction();
        if ($ownsTransaction) {
            $this->db->beginTransaction();
        }
        try {
            $this->db->prepare(
                "UPDATE users SET role = 'associate', mlm_rank = 'associate', updated_at = NOW() WHERE id = ?"
            )->execute([$userId]);

            $stmt = $this->db->prepare('SELECT id FROM associate_profiles WHERE user_id = ? LIMIT 1');
            $stmt->execute([$userId]);
            $existing = $stmt->fetch();

            $referral = new ReferralService();
            $refCode = $referral->getReferralCode($userId)
                ?: ('AP-' . str_pad((string)$userId, 5, '0', STR_PAD_LEFT));

            if (!$existing) {
                $this->db->prepare("
                    INSERT INTO associate_profiles
                    (tenant_id, user_id, referral_code, level, status, created_at, updated_at)
                    VALUES (1, ?, ?, 'associate', 'active', NOW(), NOW())
                ")->execute([$userId, $refCode]);
            } else {
                $this->db->prepare(
                    "UPDATE associate_profiles SET status = 'active', updated_at = NOW() WHERE user_id = ?"
                )->execute([$userId]);
            }

            if ($ownsTransaction) {
                $this->db->commit();
            }
        } catch (\Throwable $e) {
            if ($ownsTransaction && $this->db->inTransaction()) {
                $this->db->rollBack();
            }
            error_log('AssociateUpgradeService::upgrade failed: ' . $e->getMessage());
            return ['success' => false, 'message' => 'Upgrade failed: ' . $e->getMessage()];
        }

        $bonusCredited = false;
        if ($creditBonus) {
            try {
                (new WalletService())->credit(
                    $userId,
                    500.0,
                    'bonus',
                    'Welcome bonus on upgrading to Official Associate Partner',
                    $userId,
                    'user'
                );
                $bonusCredited = true;
            } catch (\Throwable $wEx) {
                error_log('AssociateUpgradeService: Wallet bonus credit FAILED: ' . $wEx->getMessage());
            }
        }

        return [
            'success' => true,
            'bonus_credited' => $bonusCredited,
            'message' => $bonusCredited
                ? 'बधाई हो! आप APS Dream Homes के आधिकारिक एसोसिएट पार्टनर बन चुके हैं। ₹500 वेलकम बोनस आपके वॉलेट में जमा कर दिया गया है।'
                : 'बधाई हो! आप APS Dream Homes के आधिकारिक एसोसिएट पार्टनर बन चुके हैं। वेलकम बोनस जमा नहीं हो सका - कृपया सहायता से संपर्क करें।',
        ];
    }
}
