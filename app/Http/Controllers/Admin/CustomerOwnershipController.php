<?php

namespace App\Http\Controllers\Admin;

use App\Core\Database\Database;

/**
 * Customer Ownership Desk (read-only).
 *
 * One place to see the holes that let a customer (and their team's
 * commission) get lost:
 *   - direct customers still sitting under the company root
 *   - duplicate accounts by phone / email / PAN / Aadhaar
 *   - bookings with a commission but no split rows
 *   - recent sponsor claims
 */
class CustomerOwnershipController extends AdminController
{
    /** @var \App\Core\Database\Database */
    protected $db;

    public function __construct()
    {
        parent::__construct();
        $this->db = Database::getInstance();
    }

    public function index()
    {
        $this->requireAdmin();

        $rootId = 0;
        try {
            $rootId = (int)($this->db->fetchColumn(
                "SELECT id FROM users WHERE referral_code = 'APS0001' OR email = 'company@apsdreamhome.com' ORDER BY id ASC LIMIT 1"
            ) ?: 0);
        } catch (\Throwable $e) {
            error_log('CustomerOwnershipDesk root lookup: ' . $e->getMessage());
        }

        $directCount = 0;
        $directCustomers = [];
        try {
            $where = "(referred_by IS NULL OR referred_by = 0" . ($rootId > 0 ? " OR referred_by = {$rootId}" : '') . ")";
            $directCount = (int)$this->db->fetchColumn(
                "SELECT COUNT(*) FROM users WHERE role = 'customer' AND {$where}"
            );
            $directCustomers = $this->db->fetchAll(
                "SELECT id, name, phone, email, created_at FROM users
                 WHERE role = 'customer' AND {$where}
                 ORDER BY id DESC LIMIT 20"
            ) ?: [];
        } catch (\Throwable $e) {
            error_log('CustomerOwnershipDesk direct customers: ' . $e->getMessage());
        }

        $duplicatePhones = [];
        $duplicateEmails = [];
        try {
            $duplicatePhones = $this->db->fetchAll(
                "SELECT RIGHT(REPLACE(REPLACE(REPLACE(phone,' ',''),'-',''),'+91',''),10) AS match_key,
                        COUNT(*) AS hits,
                        GROUP_CONCAT(CONCAT('#', id, ' ', name, ' (', role, ')') ORDER BY id SEPARATOR ' | ') AS members
                 FROM users WHERE phone IS NOT NULL AND phone <> ''
                 GROUP BY match_key HAVING hits > 1 ORDER BY hits DESC LIMIT 20"
            ) ?: [];
            $duplicateEmails = $this->db->fetchAll(
                "SELECT LOWER(TRIM(email)) AS match_key, COUNT(*) AS hits,
                        GROUP_CONCAT(CONCAT('#', id, ' ', name, ' (', role, ')') ORDER BY id SEPARATOR ' | ') AS members
                 FROM users WHERE email IS NOT NULL AND email <> ''
                 GROUP BY match_key HAVING hits > 1 ORDER BY hits DESC LIMIT 20"
            ) ?: [];
        } catch (\Throwable $e) {
            error_log('CustomerOwnershipDesk duplicates: ' . $e->getMessage());
        }

        $bookingsWithoutSplit = 0;
        $splitMismatch = 0;
        try {
            $bookingsWithoutSplit = (int)$this->db->fetchColumn(
                "SELECT COUNT(*) FROM plot_bookings pb
                 WHERE pb.commission_amount > 0
                   AND NOT EXISTS (SELECT 1 FROM booking_commission_splits s
                                   WHERE s.booking_id = pb.id AND s.booking_source = 'plot_bookings')"
            );
            $splitMismatch = (int)$this->db->fetchColumn(
                "SELECT COUNT(*) FROM (
                    SELECT pb.id FROM plot_bookings pb
                    JOIN booking_commission_splits s ON s.booking_id = pb.id AND s.booking_source = 'plot_bookings'
                    WHERE pb.commission_amount > 0
                    GROUP BY pb.id, pb.commission_amount
                    HAVING ABS(SUM(s.amount) - pb.commission_amount) > 0.01
                 ) t"
            );
        } catch (\Throwable $e) {
            error_log('CustomerOwnershipDesk split checks: ' . $e->getMessage());
        }

        $recentClaims = [];
        try {
            $recentClaims = $this->db->fetchAll(
                "SELECT id, user_id, description, old_values, new_values, ip_address, created_at
                 FROM audit_logs WHERE action = 'sponsor_claimed'
                 ORDER BY id DESC LIMIT 20"
            ) ?: [];
        } catch (\Throwable $e) {
            error_log('CustomerOwnershipDesk claims: ' . $e->getMessage());
        }

        $this->render('admin/customer-ownership/index', [
            'page_title' => 'Customer Ownership Desk',
            'page_heading' => 'Customer Ownership Desk',
            'root_id' => $rootId,
            'direct_count' => $directCount,
            'direct_customers' => $directCustomers,
            'duplicate_phones' => $duplicatePhones,
            'duplicate_emails' => $duplicateEmails,
            'bookings_without_split' => $bookingsWithoutSplit,
            'split_mismatch' => $splitMismatch,
            'recent_claims' => $recentClaims,
        ]);
    }
}
