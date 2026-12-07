<?php

namespace App\Http\Controllers\Admin;

/**
 * SocietyBillingController — generate maintenance dues for a colony month.
 *
 * One maintenance_dues row per booking (idempotent per booking+month via
 * existence check). Amounts: base = rate_per_sqft x plot area, plus flat
 * water/security/other inputs. Due date = month-end + 14 days (shown in UI).
 */
class SocietyBillingController extends AdminController
{
    public function index()
    {
        $this->requireAdmin();
        $tid = (int) $this->tenantId();
        $tidSql = $tid > 1 ? " AND tenant_id = ?" : "";

        $colonies = $this->db->fetchAll(
            "SELECT id, name FROM colonies WHERE is_active = 1 AND deleted_at IS NULL{$tidSql} ORDER BY name",
            $tid > 1 ? [$tid] : []
        ) ?: [];

        $previewCount = null;
        $colonyId = (int) ($_GET['colony_id'] ?? 0);
        $month = trim((string) ($_GET['bill_month'] ?? ''));
        if ($colonyId > 0 && preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $month) === 1) {
            $row = $this->db->fetchOne(
                "SELECT COUNT(*) AS c FROM plot_bookings pb
                 WHERE pb.colony_id = ? AND pb.customer_id IS NOT NULL AND pb.deleted_at IS NULL
                   AND NOT EXISTS (SELECT 1 FROM maintenance_dues d WHERE d.booking_id = pb.id AND d.bill_month = ?)",
                [$colonyId, $month]
            );
            $previewCount = (int) ($row['c'] ?? 0);
        }

        return $this->render('admin/society/billing', [
            'page_title' => 'Society Billing',
            'colonies' => $colonies,
            'preview_count' => $previewCount,
        ]);
    }

    public function generate()
    {
        $this->requireAdmin();
        $this->validateCsrfOrFail();

        $tid = (int) $this->tenantId();
        $colonyId = (int) ($_POST['colony_id'] ?? 0);
        $month = trim((string) ($_POST['bill_month'] ?? ''));
        $rate = max(0.0, (float) ($_POST['rate_per_sqft'] ?? 0));
        $water = max(0.0, (float) ($_POST['water_charges'] ?? 0));
        $security = max(0.0, (float) ($_POST['security_charges'] ?? 0));
        $other = max(0.0, (float) ($_POST['other_charges'] ?? 0));

        if ($colonyId <= 0 || preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $month) !== 1 || $rate <= 0) {
            $this->setFlash('error', 'Select a colony, a valid month (YYYY-MM) and a rate above zero.');
            $this->redirect('/admin/society/billing');
            return;
        }

        [$year, $mon] = array_map('intval', explode('-', $month));
        $dueDate = date('Y-m-d', strtotime($month . '-01 next month -1 day +14 days'));

        $bookings = $this->db->fetchAll(
            "SELECT pb.id, pb.customer_id, pb.plot_id, pl.area_sqft
             FROM plot_bookings pb
             JOIN plots pl ON pl.id = pb.plot_id
             WHERE pb.colony_id = ? AND pb.customer_id IS NOT NULL AND pb.deleted_at IS NULL
               AND NOT EXISTS (SELECT 1 FROM maintenance_dues d WHERE d.booking_id = pb.id AND d.bill_month = ?)",
            [$colonyId, $month]
        ) ?: [];

        $generated = 0;
        foreach ($bookings as $b) {
            $area = (float) ($b['area_sqft'] ?? 0);
            $base = round($rate * $area, 2);
            $total = round($base + $water + $security + $other, 2);
            $this->db->insert('maintenance_dues', [
                'tenant_id' => $tid,
                'booking_id' => (int) $b['id'],
                'colony_id' => $colonyId,
                'customer_id' => (int) $b['customer_id'],
                'plot_id' => (int) ($b['plot_id'] ?? 0),
                'bill_month' => $month,
                'bill_year' => $year,
                'rate_per_sqft' => $rate,
                'area_sqft' => $area,
                'base_amount' => $base,
                'water_charges' => $water,
                'security_charges' => $security,
                'amount_due' => $total,
                'other_charges' => $other,
                'total_due' => $total,
                'paid_amount' => 0,
                'status' => 'pending',
                'due_date' => $dueDate,
            ]);
            $generated++;
        }

        $this->setFlash('success', "Generated {$generated} maintenance bill(s) for {$month} (due {$dueDate}). Already-billed bookings were skipped.");
        $this->redirect('/admin/society/billing');
    }
}
