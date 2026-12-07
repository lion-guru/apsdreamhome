<?php

namespace App\Http\Controllers\Admin;

/**
 * FraudFlagsController — rule-based fraud review queues (read-only).
 *
 * Rules (transparent v1): duplicate phones across leads, repeat booking
 * cancellations per customer, large cash payments. Flags are review
 * prompts for admins, not automated verdicts. Phone numbers masked.
 */
class FraudFlagsController extends AdminController
{
    public function index()
    {
        $this->requireAdmin();
        $tid = (int) $this->tenantId();
        $tidSql = $tid > 1 ? " AND tenant_id = ?" : "";
        $tidParams = $tid > 1 ? [$tid] : [];

        $mask = static function ($phone): string {
            $p = (string) $phone;
            return strlen($p) > 4 ? substr($p, 0, 2) . '****' . substr($p, -2) : $p;
        };

        $dupPhones = $this->db->fetchAll(
            "SELECT phone, COUNT(*) as c, GROUP_CONCAT(id ORDER BY id) as lead_ids
             FROM leads
             WHERE phone IS NOT NULL AND phone <> '' AND deleted_at IS NULL{$tidSql}
             GROUP BY phone HAVING c >= 3 ORDER BY c DESC LIMIT 50",
            $tidParams
        ) ?: [];
        foreach ($dupPhones as &$d) {
            $d['phone_masked'] = $mask($d['phone'] ?? '');
        }
        unset($d);

        $repeatCancels = $this->db->fetchAll(
            "SELECT pb.customer_id, u.name AS customer_name, COUNT(*) as c
             FROM plot_bookings pb
             LEFT JOIN users u ON u.id = pb.customer_id
             WHERE pb.customer_id IS NOT NULL AND pb.status = 'cancelled' AND pb.deleted_at IS NULL
               AND (pb.tenant_id = ? OR ? = 1)
             GROUP BY pb.customer_id, u.name HAVING c >= 3 ORDER BY c DESC LIMIT 50",
            [$tid, $tid]
        ) ?: [];

        $cashLarge = $this->db->fetchAll(
            "SELECT bp.payment_amount, bp.payment_date, pb.booking_number, pb.customer_id, u.name AS customer_name
             FROM booking_payments bp
             JOIN plot_bookings pb ON pb.id = bp.booking_id
             LEFT JOIN users u ON u.id = pb.customer_id
             WHERE bp.payment_method = 'cash' AND bp.payment_amount >= 500000
             ORDER BY bp.payment_amount DESC LIMIT 50"
        ) ?: [];

        return $this->render('admin/security/fraud_flags', [
            'page_title' => 'Fraud Review Flags',
            'dup_phones' => $dupPhones,
            'repeat_cancels' => $repeatCancels,
            'cash_large' => $cashLarge,
        ]);
    }
}
