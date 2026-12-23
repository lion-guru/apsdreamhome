<?php

namespace App\Services;

use App\Core\Database\Database;

/**
 * CustomerOwnershipService - "whose customer is this?"
 *
 * Single source of truth for the associate credited with a customer's
 * booking. The customer's sponsor (users.referred_by, mlm_profiles as a
 * fallback for older accounts) always wins; a requested associate only
 * applies when the customer has no sponsor at all. This is what stops an
 * operator from silently moving someone else's customer (and the team's
 * commission) to another associate.
 */
class CustomerOwnershipService
{
    private $db;

    public function __construct()
    {
        $this->db = Database::getInstance();
    }

    /**
     * Sponsor (referrer) of a customer, or null when unattributed.
     */
    public function sponsorOf(int $customerId): ?int
    {
        if ($customerId <= 0) {
            return null;
        }
        try {
            $row = $this->db->fetchOne(
                'SELECT referred_by FROM users WHERE id = ? LIMIT 1',
                [$customerId]
            );
            $sponsor = (int) ($row['referred_by'] ?? 0);
            if ($sponsor > 0) {
                return $sponsor;
            }
            $profile = $this->db->fetchOne(
                'SELECT sponsor_user_id FROM mlm_profiles WHERE user_id = ? LIMIT 1',
                [$customerId]
            );
            $sponsor = (int) ($profile['sponsor_user_id'] ?? 0);
            return $sponsor > 0 ? $sponsor : null;
        } catch (\Throwable $e) {
            error_log('CustomerOwnershipService::sponsorOf: ' . $e->getMessage());
            return null;
        }
    }

    /**
     * Associate id a booking for this customer MUST carry.
     *
     * A requested associate is only honoured for customers with no sponsor
     * (walk-ins). When the operator picked someone else for an owned
     * customer, the sponsor wins and the mismatch is logged for audit.
     */
    public function associateForBooking(int $customerId, ?int $requested = null): ?int
    {
        $sponsor = $this->sponsorOf($customerId);
        if ($sponsor !== null) {
            if ($requested !== null && $requested > 0 && $requested !== $sponsor) {
                error_log(
                    "CustomerOwnership: customer $customerId is owned by associate $sponsor; "
                    . "requested $requested ignored (use a reasoned sponsor transfer instead)"
                );
            }
            return $sponsor;
        }
        return ($requested !== null && $requested > 0) ? $requested : null;
    }

    /**
     * Pure decision used by associateForBooking - unit-testable without a DB.
     */
    public static function choose(?int $sponsor, ?int $requested): ?int
    {
        if ($sponsor !== null && $sponsor > 0) {
            return $sponsor;
        }
        return ($requested !== null && $requested > 0) ? $requested : null;
    }
}
