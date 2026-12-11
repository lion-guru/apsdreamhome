<?php

namespace App\Services;

use PDO;

/**
 * Central company payment-account configuration.
 *
 * Single source of truth for where customers send money (UPI VPA, bank
 * transfer details). Stored in site_settings (category 'payments'):
 *
 *  - company_upi_id            primary UPI VPA (e.g. 7007444842.eazypay@icici)
 *  - company_upi_name          merchant display name shown in UPI apps
 *  - payment_accounts_json     JSON list of accounts; each entry:
 *      {type:'upi'|'bank_transfer', label, is_primary, is_active, ...}
 *      upi entries carry upi_id + merchant_name;
 *      bank_transfer entries carry bank_name, account_name,
 *      account_number, ifsc (may be empty until owner supplies it), branch.
 *
 * To change the payment destination, an admin updates these keys (owner
 * procedure) — every consumer (web passbook, wallet, EMI links, mobile
 * app via GET /api/v2/mobile/payment-accounts) reads them from here.
 *
 * Owner-confirmed fallbacks below keep payments working if the DB keys
 * are missing (e.g. fresh install): the ICICI eazypay UPI account for
 * APS DREAM HOMES PVT LTD and its collection bank account. The bank
 * account below has NO IFSC on record — never guess one; the key stays
 * empty until the owner supplies it.
 */
class PaymentAccountConfig
{
    /** @var array<int, array<string, mixed>>|null */
    private static ?array $cache = null;

    /**
     * Owner-confirmed default accounts (fallback when DB keys are absent).
     *
     * @return array<int, array<string, mixed>>
     */
    public static function defaults(): array
    {
        return [
            [
                'type'          => 'upi',
                'label'         => 'ICICI eazypay (UPI)',
                'upi_id'        => '7007444842.eazypay@icici',
                'merchant_name' => 'APS DREAM HOMES PVT LTD',
                'is_primary'    => true,
                'is_active'     => true,
            ],
            [
                'type'           => 'bank_transfer',
                'label'          => 'Bank Transfer (ICICI collection account)',
                'bank_name'      => 'ICICI Bank',
                'account_name'   => 'APS DREAM HOMES PRIVATE LIMITED',
                'account_number' => '740905000731',
                'ifsc'           => '',
                'branch'         => 'Kunraghat, Gorakhpur',
                'is_primary'     => false,
                'is_active'      => true,
            ],
        ];
    }

    /**
     * All configured accounts (DB overrides defaults when present).
     *
     * @return array<int, array<string, mixed>>
     */
    public static function accounts(): array
    {
        if (self::$cache !== null) {
            return self::$cache;
        }
        $accounts = self::defaults();
        try {
            $db = \App\Core\Database::getInstance()->getConnection();
            $stmt = $db->prepare(
                "SELECT setting_key, COALESCE(NULLIF(setting_value, ''), value) AS v
                 FROM site_settings
                 WHERE setting_key IN ('company_upi_id', 'company_upi_name', 'payment_accounts_json')
                   AND (category = 'payments' OR category IS NULL)"
            );
            $stmt->execute();
            $kv = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);
            if (!is_array($kv)) {
                $kv = [];
            }

            if (!empty($kv['payment_accounts_json']) && is_string($kv['payment_accounts_json'])) {
                $decoded = json_decode($kv['payment_accounts_json'], true);
                if (is_array($decoded) && $decoded !== []) {
                    $accounts = array_values($decoded);
                }
            }

            // Scalar UPI pair always wins for the primary UPI account.
            $upiId = isset($kv['company_upi_id']) && is_string($kv['company_upi_id']) ? trim($kv['company_upi_id']) : '';
            $upiName = isset($kv['company_upi_name']) && is_string($kv['company_upi_name']) ? trim($kv['company_upi_name']) : '';
            if ($upiId !== '' || $upiName !== '') {
                foreach ($accounts as $i => $acc) {
                    if (($acc['type'] ?? '') === 'upi' && !empty($acc['is_primary'])) {
                        if ($upiId !== '') {
                            $accounts[$i]['upi_id'] = $upiId;
                        }
                        if ($upiName !== '') {
                            $accounts[$i]['merchant_name'] = $upiName;
                        }
                        break;
                    }
                }
            }
        } catch (\Throwable $e) {
            error_log('PaymentAccountConfig: ' . $e->getMessage());
        }
        self::$cache = $accounts;
        return self::$cache;
    }

    /**
     * Primary active UPI account, or null if none configured.
     *
     * @return array<string, mixed>|null
     */
    public static function primaryUpi(): ?array
    {
        $fallback = null;
        foreach (self::accounts() as $acc) {
            if (($acc['type'] ?? '') !== 'upi' || ($acc['is_active'] ?? true) === false) {
                continue;
            }
            if ($fallback === null) {
                $fallback = $acc;
            }
            if (!empty($acc['is_primary'])) {
                return $acc;
            }
        }
        return $fallback;
    }

    public static function upiId(): string
    {
        $acc = self::primaryUpi();
        $id = $acc !== null && isset($acc['upi_id']) && is_string($acc['upi_id']) ? trim($acc['upi_id']) : '';
        return $id !== '' ? $id : '7007444842.eazypay@icici';
    }

    public static function upiDisplayName(): string
    {
        $acc = self::primaryUpi();
        $name = $acc !== null && isset($acc['merchant_name']) && is_string($acc['merchant_name']) ? trim($acc['merchant_name']) : '';
        return $name !== '' ? $name : 'APS DREAM HOMES PVT LTD';
    }

    /**
     * Primary active bank-transfer account, or null if none configured.
     *
     * @return array<string, mixed>|null
     */
    public static function bankTransferAccount(): ?array
    {
        $fallback = null;
        foreach (self::accounts() as $acc) {
            if (($acc['type'] ?? '') !== 'bank_transfer' || ($acc['is_active'] ?? true) === false) {
                continue;
            }
            if ($fallback === null) {
                $fallback = $acc;
            }
            if (!empty($acc['is_primary'])) {
                return $acc;
            }
        }
        return $fallback;
    }
}
