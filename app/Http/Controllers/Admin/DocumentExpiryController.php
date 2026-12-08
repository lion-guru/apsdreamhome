<?php

namespace App\Http\Controllers\Admin;

/**
 * DocumentExpiryController — read-only admin desk for expiry watch (v1).
 *
 * Legal documents (effective expiry = COALESCE(expires_at, expiry_date))
 * and insurance policies (end_date) grouped into expired / next 7 days /
 * next 8-30 days buckets, plus a count-only "later" bucket for legal
 * documents. Read-only: this controller performs zero writes.
 */
class DocumentExpiryController extends AdminController
{
    public function index()
    {
        $this->requireAdmin();
        $tid = (int) $this->tenantId();
        $ldTidSql = $tid > 1 ? ' AND ld.tenant_id = ?' : '';
        $ldTidParams = $tid > 1 ? [$tid] : [];
        $pTidSql = $tid > 1 ? ' AND p.tenant_id = ?' : '';
        $pTidParams = $tid > 1 ? [$tid] : [];

        $buckets = [
            'legal_expired' => [],
            'legal_next7' => [],
            'legal_next30' => [],
            'legal_later_count' => 0,
            'insurance_expired' => [],
            'insurance_next7' => [],
            'insurance_next30' => [],
        ];

        // Effective expiry: expires_at (timestamp) wins over expiry_date (date).
        $legalBase = "FROM legal_documents ld
                      WHERE ld.status = 'active'
                        AND ld.deleted_at IS NULL
                        AND COALESCE(ld.expires_at, ld.expiry_date) IS NOT NULL{$ldTidSql}";
        $legalCols = "ld.id, ld.title, ld.category, ld.document_type, ld.status,
                      DATE(COALESCE(ld.expires_at, ld.expiry_date)) AS effective_expiry,
                      DATEDIFF(DATE(COALESCE(ld.expires_at, ld.expiry_date)), CURDATE()) AS days_left";

        try {
            $buckets['legal_expired'] = $this->db->fetchAll(
                "SELECT {$legalCols} {$legalBase}
                 AND DATE(COALESCE(ld.expires_at, ld.expiry_date)) < CURDATE()
                 ORDER BY effective_expiry ASC
                 LIMIT 100",
                $ldTidParams
            ) ?: [];
        } catch (\Throwable $e) {
            error_log('DocumentExpiryController::index legal_expired: ' . $e->getMessage());
        }

        try {
            $buckets['legal_next7'] = $this->db->fetchAll(
                "SELECT {$legalCols} {$legalBase}
                 AND DATE(COALESCE(ld.expires_at, ld.expiry_date)) >= CURDATE()
                 AND DATE(COALESCE(ld.expires_at, ld.expiry_date)) <= DATE_ADD(CURDATE(), INTERVAL 7 DAY)
                 ORDER BY effective_expiry ASC
                 LIMIT 100",
                $ldTidParams
            ) ?: [];
        } catch (\Throwable $e) {
            error_log('DocumentExpiryController::index legal_next7: ' . $e->getMessage());
        }

        try {
            $buckets['legal_next30'] = $this->db->fetchAll(
                "SELECT {$legalCols} {$legalBase}
                 AND DATE(COALESCE(ld.expires_at, ld.expiry_date)) > DATE_ADD(CURDATE(), INTERVAL 7 DAY)
                 AND DATE(COALESCE(ld.expires_at, ld.expiry_date)) <= DATE_ADD(CURDATE(), INTERVAL 30 DAY)
                 ORDER BY effective_expiry ASC
                 LIMIT 100",
                $ldTidParams
            ) ?: [];
        } catch (\Throwable $e) {
            error_log('DocumentExpiryController::index legal_next30: ' . $e->getMessage());
        }

        try {
            $later = $this->db->fetchOne(
                "SELECT COUNT(*) AS c {$legalBase}
                 AND DATE(COALESCE(ld.expires_at, ld.expiry_date)) > DATE_ADD(CURDATE(), INTERVAL 30 DAY)",
                $ldTidParams
            );
            $buckets['legal_later_count'] = (int) ($later['c'] ?? 0);
        } catch (\Throwable $e) {
            error_log('DocumentExpiryController::index legal_later_count: ' . $e->getMessage());
        }

        $insuranceBase = "FROM insurance_policies p
                          JOIN insurance_plans pl ON pl.id = p.plan_id
                          LEFT JOIN users u ON u.id = p.user_id
                          WHERE p.end_date IS NOT NULL{$pTidSql}";
        $insuranceCols = "p.id, p.policy_number, p.status, p.end_date AS effective_expiry,
                         DATEDIFF(p.end_date, CURDATE()) AS days_left,
                         pl.plan_name, u.name AS customer_name";

        try {
            $buckets['insurance_expired'] = $this->db->fetchAll(
                "SELECT {$insuranceCols} {$insuranceBase}
                 AND p.end_date < CURDATE()
                 ORDER BY p.end_date ASC
                 LIMIT 100",
                $pTidParams
            ) ?: [];
        } catch (\Throwable $e) {
            error_log('DocumentExpiryController::index insurance_expired: ' . $e->getMessage());
        }

        try {
            $buckets['insurance_next7'] = $this->db->fetchAll(
                "SELECT {$insuranceCols} {$insuranceBase}
                 AND p.end_date >= CURDATE()
                 AND p.end_date <= DATE_ADD(CURDATE(), INTERVAL 7 DAY)
                 ORDER BY p.end_date ASC
                 LIMIT 100",
                $pTidParams
            ) ?: [];
        } catch (\Throwable $e) {
            error_log('DocumentExpiryController::index insurance_next7: ' . $e->getMessage());
        }

        try {
            $buckets['insurance_next30'] = $this->db->fetchAll(
                "SELECT {$insuranceCols} {$insuranceBase}
                 AND p.end_date > DATE_ADD(CURDATE(), INTERVAL 7 DAY)
                 AND p.end_date <= DATE_ADD(CURDATE(), INTERVAL 30 DAY)
                 ORDER BY p.end_date ASC
                 LIMIT 100",
                $pTidParams
            ) ?: [];
        } catch (\Throwable $e) {
            error_log('DocumentExpiryController::index insurance_next30: ' . $e->getMessage());
        }

        return $this->render('admin/document_expiry/index', [
            'page_title' => 'Document Expiry Watch',
            'buckets' => $buckets,
        ]);
    }
}
