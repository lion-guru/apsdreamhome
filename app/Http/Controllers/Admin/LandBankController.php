<?php

namespace App\Http\Controllers\Admin;

/**
 * LandBankController — raw land parcel inventory + approval tracking.
 *
 * Parcels from land_parcels with mutation state, plus purchase totals
 * from land_purchases. NOC/CLU approval status is desk-updated here
 * (R2-29 remainder); purchase/mutation records stay read-only.
 */
class LandBankController extends AdminController
{
    public function index()
    {
        $this->requireAdmin();
        $tid = (int) $this->tenantId();
        $tidSql = $tid > 1 ? " AND p.tenant_id = ?" : "";
        $params = $tid > 1 ? [$tid] : [];

        $parcels = $this->db->fetchAll(
            "SELECT p.id, p.khasra_no, p.khata_no, p.village, p.tehsil, p.district,
                    p.area_acres, p.acquired_area_acres, p.area_sqft, p.acquired_area_sqft,
                    p.share_pct, p.mutation_status, p.mutation_date, p.land_use,
                    p.noc_status, p.noc_date, p.clu_status, p.clu_date, c.name AS colony_name
             FROM land_parcels p
             LEFT JOIN colonies c ON c.id = p.colony_id
             WHERE 1=1{$tidSql}
             ORDER BY p.created_at DESC LIMIT 200",
            $params
        ) ?: [];

        $parcelAgg = $this->db->fetchOne(
            "SELECT COUNT(*) AS parcels,
                    COALESCE(SUM(area_acres), 0) AS total_acres,
                    COALESCE(SUM(acquired_area_acres), 0) AS acquired_acres,
                    SUM(CASE WHEN mutation_status = 'completed' THEN 1 ELSE 0 END) AS mutation_done
             FROM land_parcels WHERE 1=1" . ($tid > 1 ? " AND tenant_id = ?" : ""),
            $params
        ) ?: [];

        $purchases = $this->db->fetchAll(
            "SELECT id, purchase_date, amount, registry_no, farmer_id
             FROM land_purchases WHERE tenant_id = ?
             ORDER BY purchase_date DESC LIMIT 20",
            [$tid]
        ) ?: [];
        $purchaseTotal = (float) ($this->db->fetchOne(
            "SELECT COALESCE(SUM(amount), 0) AS s FROM land_purchases WHERE tenant_id = ?",
            [$tid]
        )['s'] ?? 0);

        return $this->render('admin/land_bank/index', [
            'page_title' => 'Land Bank Inventory',
            'parcels' => $parcels,
            'parcel_agg' => $parcelAgg,
            'purchases' => $purchases,
            'purchase_total' => $purchaseTotal,
        ]);
    }

    /** Update NOC/CLU approval status (+date when approved) for a parcel. */
    public function updateApprovals($id)
    {
        $this->requireAdmin();
        $this->validateCsrfOrFail();

        $allowed = ['pending', 'approved', 'rejected', 'not_required'];
        $nocStatus = (string) ($_POST['noc_status'] ?? '');
        $cluStatus = (string) ($_POST['clu_status'] ?? '');
        if (!in_array($nocStatus, $allowed, true) || !in_array($cluStatus, $allowed, true)) {
            $this->setFlash('error', 'Invalid approval status.');
            $this->redirect('/admin/land-bank');
            return;
        }
        $resolveDate = static function (string $raw, string $status): ?string {
            if ($status !== 'approved') {
                return null;
            }
            return (preg_match('/^\d{4}-\d{2}-\d{2}$/', $raw) === 1 && strtotime($raw) !== false) ? $raw : date('Y-m-d');
        };
        $nocDate = $resolveDate(trim((string) ($_POST['noc_date'] ?? '')), $nocStatus);
        $cluDate = $resolveDate(trim((string) ($_POST['clu_date'] ?? '')), $cluStatus);

        $tid = (int) $this->tenantId();
        $tidSql = $tid > 1 ? ' AND tenant_id = ?' : '';
        $params = [$nocStatus, $nocDate, $cluStatus, $cluDate, (int) $id];
        if ($tid > 1) {
            $params[] = $tid;
        }
        $stmt = $this->db->execute(
            "UPDATE land_parcels SET noc_status = ?, noc_date = ?, clu_status = ?, clu_date = ? WHERE id = ?{$tidSql}",
            $params
        );
        $updated = $stmt && method_exists($stmt, 'rowCount') ? $stmt->rowCount() : 0;
        $this->setFlash($updated > 0 ? 'success' : 'error', $updated > 0
            ? 'Parcel approvals updated.'
            : 'Parcel not found for this tenant.');
        $this->redirect('/admin/land-bank');
    }
}
