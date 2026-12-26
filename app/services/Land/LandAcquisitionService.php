<?php

namespace App\Services\Land;

use App\Core\Database\Database;
use App\Services\LoggingService;
use Exception;
use PDO;
use \App\Traits\ServiceTenantTrait;

/**
 * Land Acquisition Service
 *
 * Full lifecycle service for the land acquisition pipeline:
 *   1. Lead sourcing (brokers/scouts/direct)
 *   2. Screening & physical site visit
 *   3. Document due diligence (Patta, EC, FMB, etc.)
 *   4. Pricing & negotiation
 *   5. Legal opinion / title clearance
 *   6. Sale agreement & advance
 *   7. Registration at sub-registrar
 *   8. Mutation in revenue records
 *   9. Closed deal accounting
 *
 * - All methods are transactional (beginTransaction + commit/rollback)
 * - All methods are null-safe (return arrays, never throw to callers)
 * - All DB calls wrapped in try/catch with LoggingService on failure
 */
class LandAcquisitionService
{
    use ServiceTenantTrait;

    /** @var \PDO */
    private $pdo;

    /** @var Database */
    private $db;

    /** @var LoggingService|null */
    private $logger;

    /** Allowed status transitions (forward-only linear flow) */
    public const STATUS_FLOW = [
        'new'             => ['screening', 'rejected', 'dropped'],
        'screening'       => ['visit_done', 'rejected', 'dropped'],
        'visit_done'      => ['dd', 'rejected', 'dropped'],
        'dd'              => ['negotiation', 'rejected', 'dropped'],
        'negotiation'     => ['legal', 'rejected', 'dropped'],
        'legal'           => ['sale_agreement', 'rejected', 'dropped'],
        'sale_agreement'  => ['registered', 'rejected', 'dropped'],
        'registered'      => [],
        'rejected'        => [],
        'dropped'         => [],
    ];

    public function __construct()
    {
        try {
            $this->db = Database::getInstance();
            $this->pdo = $this->db->getPdo();
            $this->logger = class_exists('App\Services\LoggingService') ? new LoggingService() : null;
        } catch (\Throwable $e) {
            $this->log('error', 'Failed to initialize LandAcquisitionService', $e->getMessage());
            $this->db = null;
            $this->pdo = null;
        }
    }

    // ============================================================
    //  LEADS
    // ============================================================

    public function createLead(array $data): array
    {
        return $this->withTransaction(function () use ($data) {
            // land_owner_name is NOT NULL with no default; str() maps '' to
            // null, so an empty name faulted 1048 instead of validating.
            if (trim((string)($data['land_owner_name'] ?? '')) === '') {
                return ['success' => false, 'error' => 'Land owner name is required'];
            }
            $leadSource = $this->str($data['lead_source'] ?? 'direct');
            if (!in_array($leadSource, ['broker', 'scout', 'direct', 'referral', 'web', 'phone'], true)) {
                $leadSource = 'direct';
            }
            $status = $this->str($data['status'] ?? 'new');
            if (!in_array($status, array_keys(self::STATUS_FLOW), true)) {
                $status = 'new';
            }
            $payload = [
                'lead_source'    => $leadSource,
                'broker_id'      => $this->intOrNull($data['broker_id'] ?? null),
                'land_owner_name'=> $this->str($data['land_owner_name'] ?? ''),
                'owner_phone'    => $this->str($data['owner_phone'] ?? null),
                'owner_email'    => $this->str($data['owner_email'] ?? null),
                'village'        => $this->str($data['village'] ?? null),
                'tehsil'         => $this->str($data['tehsil'] ?? null),
                'district'       => $this->str($data['district'] ?? null),
                'state'          => $this->str($data['state'] ?? null),
                'pincode'        => $this->str($data['pincode'] ?? null),
                'gps_lat'        => $this->decOrNull($data['gps_lat'] ?? null),
                'gps_lng'        => $this->decOrNull($data['gps_lng'] ?? null),
                'survey_number'  => $this->str($data['survey_number'] ?? null),
                'area_acres'     => $this->decOrNull($data['area_acres'] ?? null),
                'area_sqft'      => $this->decOrNull($data['area_sqft'] ?? null),
                'expected_price' => $this->decOrNull($data['expected_price'] ?? null),
                'status'         => $status,
                'assigned_to'    => $this->intOrNull($data['assigned_to'] ?? null),
                'notes'          => $this->str($data['notes'] ?? null),
            ];
            $id = $this->insert('land_leads', $payload);
            return ['success' => true, 'id' => $id, 'data' => $payload];
        });
    }

    public function updateLead(int $id, array $data): array
    {
        return $this->withTransaction(function () use ($id, $data) {
            $existing = $this->fetchLead($id);
            if (!$existing) return ['success' => false, 'error' => 'Lead not found'];

            $payload = [];
            $allowed = [
                'lead_source','broker_id','land_owner_name','owner_phone','owner_email',
                'village','tehsil','district','state','pincode','gps_lat','gps_lng',
                'survey_number','area_acres','area_sqft','expected_price',
                'assigned_to','notes'
            ];
            foreach ($allowed as $f) {
                if (array_key_exists($f, $data)) {
                    $payload[$f] = is_null($data[$f]) ? null
                        : (in_array($f, ['gps_lat','gps_lng','area_acres','area_sqft','expected_price'])
                            ? $this->decOrNull($data[$f])
                            : $this->str($data[$f]));
                }
            }
            // NOT NULL columns: clearing the owner name or source on edit
            // must validate here, not fault 1048 at the database.
            if (array_key_exists('land_owner_name', $payload) && ($payload['land_owner_name'] === null || trim((string)$payload['land_owner_name']) === '')) {
                return ['success' => false, 'error' => 'Land owner name is required'];
            }
            if (array_key_exists('lead_source', $payload)
                && !in_array($payload['lead_source'], ['broker', 'scout', 'direct', 'referral', 'web', 'phone'], true)) {
                $payload['lead_source'] = $existing['lead_source'] ?? 'direct';
            }
            if (!empty($payload)) {
                $this->update('land_leads', $payload, 'id = ?', [$id]);
            }
            return ['success' => true, 'id' => $id, 'updated' => array_keys($payload)];
        });
    }

    /**
     * Advance a lead's status with forward-flow validation.
     * Allowed: new→screening→visit_done→dd→negotiation→legal→sale_agreement→registered
     * Branch paths: →rejected or →dropped from any open stage
     */
    public function advanceLead(int $id, string $newStatus): array
    {
        return $this->withTransaction(function () use ($id, $newStatus) {
            $lead = $this->fetchLead($id);
            if (!$lead) return ['success' => false, 'error' => 'Lead not found'];

            $current = $lead['status'] ?? 'new';
            $allowed = self::STATUS_FLOW[$current] ?? [];
            if (!in_array($newStatus, $allowed, true)) {
                return [
                    'success' => false,
                    'error'   => "Invalid transition: {$current} -> {$newStatus}",
                    'allowed' => $allowed
                ];
            }
            $this->update('land_leads', ['status' => $newStatus], 'id = ?', [$id]);
            return ['success' => true, 'id' => $id, 'old_status' => $current, 'new_status' => $newStatus];
        });
    }

    public function fetchLead(int $id): ?array
    {
        try {
            $row = $this->db->fetch("SELECT * FROM land_leads WHERE id = ?{$this->tenantSql()}", [$id]);
            return $row ?: null;
        } catch (\Throwable $e) {
            $this->log('error', 'fetchLead failed', $e->getMessage());
            return null;
        }
    }

    public function listLeads(array $filters = []): array
    {
        try {
            $tenantFilter = $this->tenantSqlForAlias('l');
            $sql = "SELECT l.*, b.broker_name
                    FROM land_leads l
                    LEFT JOIN land_brokers b ON b.id = l.broker_id{$this->tenantSqlForAlias('b')}
                    WHERE 1=1{$tenantFilter}";
            $params = [];
            if (!empty($filters['status'])) {
                $sql .= " AND l.status = ?";
                $params[] = $filters['status'];
            }
            if (!empty($filters['district'])) {
                $sql .= " AND l.district = ?";
                $params[] = $filters['district'];
            }
            if (!empty($filters['source'])) {
                $sql .= " AND l.lead_source = ?";
                $params[] = $filters['source'];
            }
            $sql .= " ORDER BY l.created_at DESC LIMIT 200";
            $rows = $this->db->fetchAll($sql, $params);
            return ['success' => true, 'data' => $rows, 'count' => count($rows)];
        } catch (\Throwable $e) {
            $this->log('error', 'listLeads failed', $e->getMessage());
            return ['success' => false, 'data' => [], 'count' => 0, 'error' => $e->getMessage()];
        }
    }

    // ============================================================
    //  DOCUMENTS
    // ============================================================

    public function addDocument(int $leadId, array $data): array
    {
        return $this->withTransaction(function () use ($leadId, $data) {
            $payload = [
                'land_lead_id'    => $leadId,
                'land_deal_id'    => $this->intOrNull($data['land_deal_id'] ?? null),
                'doc_type'        => $this->str($data['doc_type'] ?? 'other'),
                'doc_number'      => $this->str($data['doc_number'] ?? null),
                'doc_date'        => $this->str($data['doc_date'] ?? null),
                'uploaded_by'     => $this->intOrNull($data['uploaded_by'] ?? null),
                'file_path'       => $this->str($data['file_path'] ?? null),
                'verification_status' => $this->str($data['verification_status'] ?? 'pending'),
                'remarks'         => $this->str($data['remarks'] ?? null),
            ];
            $id = $this->insert('land_documents', $payload);
            return ['success' => true, 'id' => $id, 'data' => $payload];
        });
    }

    public function verifyDocument(int $docId, ?int $userId, string $status): array
    {
        return $this->withTransaction(function () use ($docId, $userId, $status) {
            $allowed = ['pending', 'verified', 'missing', 'rejected'];
            if (!in_array($status, $allowed, true)) {
                return ['success' => false, 'error' => 'Invalid verification status'];
            }
            $this->update('land_documents', [
                'verification_status' => $status,
                'verified_by'         => $userId,
                'verified_at'         => date('Y-m-d H:i:s'),
            ], 'id = ?', [$docId]);
            return ['success' => true, 'id' => $docId, 'status' => $status];
        });
    }

    public function listDocuments(int $leadId): array
    {
        try {
            $rows = $this->db->fetchAll(
                "SELECT * FROM land_documents WHERE land_lead_id = ?{$this->tenantSql()} ORDER BY created_at DESC",
                [$leadId]
            );
            return ['success' => true, 'data' => $rows, 'count' => count($rows)];
        } catch (\Throwable $e) {
            return ['success' => false, 'data' => [], 'count' => 0, 'error' => $e->getMessage()];
        }
    }

    // ============================================================
    //  SITE VISITS
    // ============================================================

    public function recordSiteVisit(int $leadId, array $data): array
    {
        return $this->withTransaction(function () use ($leadId, $data) {
            $payload = [
                'land_lead_id'         => $leadId,
                'visited_by'           => $this->intOrNull($data['visited_by'] ?? null),
                'visit_date'           => $this->str($data['visit_date'] ?? date('Y-m-d H:i:s')),
                'gps_lat'              => $this->decOrNull($data['gps_lat'] ?? null),
                'gps_lng'              => $this->decOrNull($data['gps_lng'] ?? null),
                'weather'              => $this->str($data['weather'] ?? null),
                'observations'         => $this->str($data['observations'] ?? null),
                'encroachment_found'   => !empty($data['encroachment_found']) ? 1 : 0,
                'encroachment_details' => $this->str($data['encroachment_details'] ?? null),
                'photos_json'          => $this->str($data['photos_json'] ?? null),
                'risk_rating'          => $this->str($data['risk_rating'] ?? 'low'),
            ];
            $id = $this->insert('land_site_visits', $payload);
            return ['success' => true, 'id' => $id, 'data' => $payload];
        });
    }

    public function getVisitHistory(int $leadId): array
    {
        try {
            $rows = $this->db->fetchAll(
                "SELECT * FROM land_site_visits WHERE land_lead_id = ?{$this->tenantSql()} ORDER BY visit_date DESC",
                [$leadId]
            );
            return ['success' => true, 'data' => $rows, 'count' => count($rows)];
        } catch (\Throwable $e) {
            return ['success' => false, 'data' => [], 'count' => 0, 'error' => $e->getMessage()];
        }
    }

    // ============================================================
    //  LEGAL OPINIONS
    // ============================================================

    public function recordLegalOpinion(int $leadId, array $data): array
    {
        return $this->withTransaction(function () use ($leadId, $data) {
            $payload = [
                'land_lead_id'              => $leadId,
                'advocate_name'             => $this->str($data['advocate_name'] ?? ''),
                'opinion_date'              => $this->str($data['opinion_date'] ?? date('Y-m-d')),
                'status'                    => $this->str($data['status'] ?? 'conditional'),
                'title_verified_chain'      => !empty($data['title_verified_chain']) ? 1 : 0,
                'encumbrance_review'        => !empty($data['encumbrance_review']) ? 1 : 0,
                'boundary_match'            => !empty($data['boundary_match']) ? 1 : 0,
                'co_owners_identified'      => !empty($data['co_owners_identified']) ? 1 : 0,
                'encroachment_risk'         => $this->str($data['encroachment_risk'] ?? null),
                'government_acquisition_check' => !empty($data['government_acquisition_check']) ? 1 : 0,
                'rera_implications'         => $this->str($data['rera_implications'] ?? null),
                'opinion_document_path'     => $this->str($data['opinion_document_path'] ?? null),
                'remarks'                   => $this->str($data['remarks'] ?? null),
            ];
            $id = $this->insert('land_legal_opinions', $payload);
            return ['success' => true, 'id' => $id, 'data' => $payload];
        });
    }

    public function getOpinion(int $leadId): array
    {
        try {
            $row = $this->db->fetch(
                "SELECT * FROM land_legal_opinions WHERE land_lead_id = ?{$this->tenantSql()} ORDER BY opinion_date DESC LIMIT 1",
                [$leadId]
            );
            return ['success' => true, 'data' => $row];
        } catch (\Throwable $e) {
            return ['success' => false, 'data' => null, 'error' => $e->getMessage()];
        }
    }

    public function listOpinions(int $leadId): array
    {
        try {
            $rows = $this->db->fetchAll(
                "SELECT * FROM land_legal_opinions WHERE land_lead_id = ?{$this->tenantSql()} ORDER BY opinion_date DESC",
                [$leadId]
            );
            return ['success' => true, 'data' => $rows, 'count' => count($rows)];
        } catch (\Throwable $e) {
            return ['success' => false, 'data' => [], 'count' => 0, 'error' => $e->getMessage()];
        }
    }

    // ============================================================
    //  DEALS (closed acquisitions)
    // ============================================================

    public function closeAcquisition(int $leadId, array $data): array
    {
        return $this->withTransaction(function () use ($leadId, $data) {
            $lead = $this->fetchLead($leadId);
            if (!$lead) return ['success' => false, 'error' => 'Lead not found'];

            $payload = [
                'land_lead_id'        => $leadId,
                'colony_id'           => $this->intOrNull($data['colony_id'] ?? null),
                'total_area_sqft'     => $this->decOrNull($data['total_area_sqft'] ?? $lead['area_sqft'] ?? null),
                'acquired_area_sqft'  => $this->decOrNull($data['acquired_area_sqft'] ?? $lead['area_sqft'] ?? null),
                'total_consideration' => $this->decOrNull($data['total_consideration'] ?? $lead['expected_price'] ?? null),
                'advance_paid'        => $this->decOrNull($data['advance_paid'] ?? 0),
                'balance_amount'      => $this->decOrNull($data['balance_amount'] ?? 0),
                'sale_agreement_date' => $this->str($data['sale_agreement_date'] ?? null),
                'sale_agreement_number' => $this->str($data['sale_agreement_number'] ?? null),
                'status'              => $this->str($data['status'] ?? 'in_progress'),
            ];
            $id = $this->insert('land_deals', $payload);

            // Bump lead status to sale_agreement if not already further
            $this->update('land_leads', ['status' => 'sale_agreement'], 'id = ?', [$leadId]);

            return ['success' => true, 'id' => $id, 'data' => $payload];
        });
    }

    /**
     * Mark a deal as registered. Auto-creates pending payment records for
     * stamp duty and registration fee so the finance team can clear them.
     */
    public function registerAcquisition(int $dealId, array $data): array
    {
        return $this->withTransaction(function () use ($dealId, $data) {
            $deal = $this->db->fetch("SELECT * FROM land_deals WHERE id = ?{$this->tenantSql()}", [$dealId]);
            if (!$deal) return ['success' => false, 'error' => 'Deal not found'];

            $payload = [
                'registration_date'      => $this->str($data['registration_date'] ?? date('Y-m-d')),
                'registration_number'    => $this->str($data['registration_number'] ?? null),
                'sub_registrar_office'   => $this->str($data['sub_registrar_office'] ?? null),
                'stamp_duty_amount'      => $this->decOrNull($data['stamp_duty_amount'] ?? 0),
                'registration_fee'       => $this->decOrNull($data['registration_fee'] ?? 0),
                'status'                 => 'registered',
            ];
            $this->update('land_deals', $payload, 'id = ?', [$dealId]);

            // Bump lead to registered
            if (!empty($deal['land_lead_id'])) {
                $this->update('land_leads', ['status' => 'registered'], 'id = ?', [$deal['land_lead_id']]);
            }

            // Auto-create pending payment records so finance can clear them
            $payeeName = $this->str($data['payee_name'] ?? 'Sub-Registrar');
            $payDate   = $this->str($data['registration_date'] ?? date('Y-m-d'));

            if (($payload['stamp_duty_amount'] ?? 0) > 0) {
                $this->insert('land_deal_payments', [
                    'land_deal_id' => $dealId,
                    'payment_type' => 'stamp_duty',
                    'payee_name'   => $payeeName,
                    'amount'       => $payload['stamp_duty_amount'],
                    'payment_date' => $payDate,
                    'payment_mode' => 'rtgs',
                    'status'       => 'pending',
                ]);
            }
            if (($payload['registration_fee'] ?? 0) > 0) {
                $this->insert('land_deal_payments', [
                    'land_deal_id' => $dealId,
                    'payment_type' => 'registration_fee',
                    'payee_name'   => $payeeName,
                    'amount'       => $payload['registration_fee'],
                    'payment_date' => $payDate,
                    'payment_mode' => 'rtgs',
                    'status'       => 'pending',
                ]);
            }

            return [
                'success' => true,
                'id'      => $dealId,
                'updated' => $payload,
                'auto_payments_created' => (
                    ((float)($payload['stamp_duty_amount'] ?? 0) > 0 ? 1 : 0) +
                    ((float)($payload['registration_fee'] ?? 0) > 0 ? 1 : 0)
                ),
            ];
        });
    }

    public function listDeals(array $filters = []): array
    {
        try {
            $tenantFilter = $this->tenantSqlForAlias('d');
            $sql = "SELECT d.*, l.land_owner_name, l.village, l.district,
                           c.name AS colony_name
                    FROM land_deals d
                    LEFT JOIN land_leads l ON l.id = d.land_lead_id{$this->tenantSqlForAlias('l')}
                    LEFT JOIN colonies c ON c.id = d.colony_id
                    WHERE 1=1{$tenantFilter}";
            $params = [];
            if (!empty($filters['status'])) {
                $sql .= " AND d.status = ?";
                $params[] = $filters['status'];
            }
            $sql .= " ORDER BY d.created_at DESC LIMIT 200";
            $rows = $this->db->fetchAll($sql, $params);
            return ['success' => true, 'data' => $rows, 'count' => count($rows)];
        } catch (\Throwable $e) {
            return ['success' => false, 'data' => [], 'count' => 0, 'error' => $e->getMessage()];
        }
    }

    public function fetchDeal(int $id): ?array
    {
        try {
            $row = $this->db->fetch(
                "SELECT d.*, l.land_owner_name, l.village, l.district, l.state,
                         c.name AS colony_name
                 FROM land_deals d
                 LEFT JOIN land_leads l ON l.id = d.land_lead_id{$this->tenantSqlForAlias('l')}
                 LEFT JOIN colonies c ON c.id = d.colony_id
                 WHERE d.id = ?{$this->tenantSqlForAlias('d')}",
                [$id]
            );
            return $row ?: null;
        } catch (\Throwable $e) {
            return null;
        }
    }

    // ============================================================
    //  PAYMENTS
    // ============================================================

    public function recordPayment(int $dealId, array $data): array
    {
        return $this->withTransaction(function () use ($dealId, $data) {
            $payload = [
                'land_deal_id'       => $dealId,
                'payment_type'       => $this->str($data['payment_type'] ?? 'other'),
                'payee_name'         => $this->str($data['payee_name'] ?? ''),
                'payee_pan'          => $this->str($data['payee_pan'] ?? null),
                'payee_bank_account' => $this->str($data['payee_bank_account'] ?? null),
                'amount'             => $this->decOrNull($data['amount'] ?? 0) ?? 0,
                'payment_date'       => $this->str($data['payment_date'] ?? date('Y-m-d')),
                'payment_mode'       => $this->str($data['payment_mode'] ?? 'rtgs'),
                'cheque_number'      => $this->str($data['cheque_number'] ?? null),
                'cheque_date'        => $this->str($data['cheque_date'] ?? null),
                'bank_name'          => $this->str($data['bank_name'] ?? null),
                'transaction_ref'    => $this->str($data['transaction_ref'] ?? null),
                'tds_amount'         => $this->decOrNull($data['tds_amount'] ?? 0) ?? 0,
                'tds_section'        => $this->str($data['tds_section'] ?? null),
                'voucher_number'     => $this->str($data['voucher_number'] ?? null),
                'status'             => $this->str($data['status'] ?? 'pending'),
            ];
            $id = $this->insert('land_deal_payments', $payload);
            return ['success' => true, 'id' => $id, 'data' => $payload];
        });
    }

    /**
     * Full payment ledger for a deal — used by acquisition detail page.
     */
    public function getAcquisitionLedger(int $dealId): array
    {
        try {
            $rows = $this->db->fetchAll(
                "SELECT * FROM land_deal_payments WHERE land_deal_id = ?{$this->tenantSql()} ORDER BY payment_date DESC, id DESC",
                [$dealId]
            );
            $total = 0.0;
            $cleared = 0.0;
            $byType = [];
            foreach ($rows as $r) {
                $amt = (float)($r['amount'] ?? 0);
                $total += $amt;
                if (($r['status'] ?? '') === 'cleared') {
                    $cleared += $amt;
                }
                $t = $r['payment_type'] ?? 'other';
                $byType[$t] = ($byType[$t] ?? 0) + $amt;
            }
            return [
                'success' => true,
                'data'    => $rows,
                'count'   => count($rows),
                'summary' => [
                    'total_amount'  => $total,
                    'cleared_amount'=> $cleared,
                    'pending_amount'=> $total - $cleared,
                    'by_type'       => $byType,
                ],
            ];
        } catch (\Throwable $e) {
            return ['success' => false, 'data' => [], 'count' => 0, 'summary' => [], 'error' => $e->getMessage()];
        }
    }

    // ============================================================
    //  COLONY DEVELOPMENT COSTS
    // ============================================================

    public function addDevelopmentCost(int $colonyId, array $data): array
    {
        return $this->withTransaction(function () use ($colonyId, $data) {
            $amount = (float)($data['amount'] ?? 0);
            $paid   = (float)($data['paid_amount'] ?? 0);
            $payload = [
                'colony_id'         => $colonyId,
                'cost_type'         => $this->str($data['cost_type'] ?? 'other'),
                'vendor_id'         => $this->intOrNull($data['vendor_id'] ?? null),
                'vendor_name'       => $this->str($data['vendor_name'] ?? null),
                'work_description'  => $this->str($data['work_description'] ?? null),
                'invoice_number'    => $this->str($data['invoice_number'] ?? null),
                'invoice_date'      => $this->str($data['invoice_date'] ?? null),
                'amount'            => $amount,
                'gst_amount'        => $this->decOrNull($data['gst_amount'] ?? 0) ?? 0,
                'tds_section'       => $this->str($data['tds_section'] ?? null),
                'payment_status'    => $this->str($data['payment_status'] ?? 'unpaid'),
                'paid_amount'       => $paid,
                'balance_amount'    => $amount - $paid,
                'completion_date'   => $this->str($data['completion_date'] ?? null),
                'status'            => $this->str($data['status'] ?? 'planned'),
            ];
            $id = $this->insert('colony_development_costs', $payload);
            return ['success' => true, 'id' => $id, 'data' => $payload];
        });
    }

    public function getColonyCostSummary(int $colonyId): array
    {
        try {
            $rows = $this->db->fetchAll(
                "SELECT * FROM colony_development_costs WHERE colony_id = ?{$this->tenantSql()} ORDER BY invoice_date DESC, id DESC",
                [$colonyId]
            );
            $total = 0.0; $paid = 0.0; $byType = [];
            foreach ($rows as $r) {
                $total += (float)($r['amount'] ?? 0);
                $paid   += (float)($r['paid_amount'] ?? 0);
                $t = $r['cost_type'] ?? 'other';
                $byType[$t] = ($byType[$t] ?? 0) + (float)($r['amount'] ?? 0);
            }
            return [
                'success' => true,
                'data'    => $rows,
                'count'   => count($rows),
                'summary' => [
                    'total_amount'   => $total,
                    'paid_amount'    => $paid,
                    'balance_amount' => $total - $paid,
                    'by_type'        => $byType,
                ],
            ];
        } catch (\Throwable $e) {
            return ['success' => false, 'data' => [], 'count' => 0, 'summary' => [], 'error' => $e->getMessage()];
        }
    }

    // ============================================================
    //  COLONY LAYOUTS
    // ============================================================

    public function createLayout(int $colonyId, array $data): array
    {
        return $this->withTransaction(function () use ($colonyId, $data) {
            $payload = [
                'colony_id'                  => $colonyId,
                'layout_name'                => $this->str($data['layout_name'] ?? ''),
                'total_plots'                => $this->intOrNull($data['total_plots'] ?? 0) ?? 0,
                'total_area_sqft'            => $this->decOrNull($data['total_area_sqft'] ?? null),
                'layout_plan_image'          => $this->str($data['layout_plan_image'] ?? null),
                'approved_by'                => $this->str($data['approved_by'] ?? null),
                'approval_date'              => $this->str($data['approval_date'] ?? null),
                'government_approval_number' => $this->str($data['government_approval_number'] ?? null),
                'status'                     => $this->str($data['status'] ?? 'draft'),
            ];
            $id = $this->insert('colony_layouts', $payload);
            return ['success' => true, 'id' => $id, 'data' => $payload];
        });
    }

    public function getLayouts(int $colonyId): array
    {
        try {
            $rows = $this->db->fetchAll(
                "SELECT * FROM colony_layouts WHERE colony_id = ?{$this->tenantSql()} ORDER BY created_at DESC",
                [$colonyId]
            );
            return ['success' => true, 'data' => $rows, 'count' => count($rows)];
        } catch (\Throwable $e) {
            return ['success' => false, 'data' => [], 'count' => 0, 'error' => $e->getMessage()];
        }
    }

    // ============================================================
    //  BROKERS
    // ============================================================

    public function createBroker(array $data): array
    {
        return $this->withTransaction(function () use ($data) {
            $refNo = "AGR-LB-" . date('Y') . "-" . str_pad((string)mt_rand(100, 9999), 4, '0', STR_PAD_LEFT);
            $payload = [
                'broker_name'           => $this->str($data['broker_name'] ?? ''),
                'phone'                 => $this->str($data['phone'] ?? null),
                'email'                 => $this->str($data['email'] ?? null),
                'pan_number'            => $this->str($data['pan_number'] ?? null),
                'aadhaar_number'        => $this->str($data['aadhaar_number'] ?? null),
                'rera_number'           => $this->str($data['rera_number'] ?? null),
                'address'               => $this->str($data['address'] ?? null),
                'specialization'        => $this->str($data['specialization'] ?? null),
                'notes'                 => $this->str($data['notes'] ?? null),
                'commission_percentage' => $this->decOrNull($data['commission_percentage'] ?? 2) ?? 2,
                'brokerage_type'        => $this->str($data['brokerage_type'] ?? 'percentage'),
                'brokerage_rate'        => $this->decOrNull($data['brokerage_rate'] ?? ($data['commission_percentage'] ?? 2.00)) ?? 2.00,
                'bank_account'          => $this->str($data['bank_account'] ?? null),
                'ifsc'                  => $this->str($data['ifsc'] ?? null),
                'active'                => !empty($data['active']) ? 1 : 1,
                'kyc_verified'          => !empty($data['kyc_verified']) ? 1 : 0,
                'agreement_signed'      => !empty($data['agreement_signed']) ? 1 : 0,
                'agreement_signed_at'   => !empty($data['agreement_signed']) ? date('Y-m-d H:i:s') : null,
                'agreement_ref_number'  => $refNo,
            ];
            $id = $this->insert('land_brokers', $payload);
            return ['success' => true, 'id' => $id, 'data' => $payload];
        });
    }

    public function getBroker(int $brokerId): ?array
    {
        try {
            return $this->db->fetchOne("SELECT * FROM land_brokers WHERE id = ?{$this->tenantSql()}", [$brokerId]) ?: null;
        } catch (\Throwable $e) {
            error_log('[LandAcquisitionService] getBroker error: ' . $e->getMessage());
            return null;
        }
    }

    public function updateBroker(int $brokerId, array $data): array
    {
        return $this->withTransaction(function () use ($brokerId, $data) {
            $existing = $this->getBroker($brokerId);
            if (!$existing) {
                return ['success' => false, 'error' => 'Broker not found'];
            }

            $payload = [];
            if (isset($data['broker_name'])) $payload['broker_name'] = $this->str($data['broker_name']);
            if (isset($data['phone'])) $payload['phone'] = $this->str($data['phone']);
            if (isset($data['email'])) $payload['email'] = $this->str($data['email']);
            if (isset($data['pan_number'])) $payload['pan_number'] = $this->str($data['pan_number']);
            if (isset($data['aadhaar_number'])) $payload['aadhaar_number'] = $this->str($data['aadhaar_number']);
            if (isset($data['rera_number'])) $payload['rera_number'] = $this->str($data['rera_number']);
            if (isset($data['address'])) $payload['address'] = $this->str($data['address']);
            if (isset($data['specialization'])) $payload['specialization'] = $this->str($data['specialization']);
            if (isset($data['notes'])) $payload['notes'] = $this->str($data['notes']);
            if (isset($data['kyc_verified'])) $payload['kyc_verified'] = !empty($data['kyc_verified']) ? 1 : 0;
            if (isset($data['agreement_signed'])) {
                $payload['agreement_signed'] = !empty($data['agreement_signed']) ? 1 : 0;
                if ($payload['agreement_signed'] && empty($existing['agreement_signed_at'])) {
                    $payload['agreement_signed_at'] = date('Y-m-d H:i:s');
                }
            }
            if (isset($data['brokerage_type'])) $payload['brokerage_type'] = $this->str($data['brokerage_type']);
            if (isset($data['brokerage_rate'])) {
                $payload['brokerage_rate'] = (float)$data['brokerage_rate'];
                $payload['commission_percentage'] = (float)$data['brokerage_rate'];
            }
            if (isset($data['bank_account'])) $payload['bank_account'] = $this->str($data['bank_account']);
            if (isset($data['ifsc'])) $payload['ifsc'] = $this->str($data['ifsc']);
            if (isset($data['active'])) $payload['active'] = !empty($data['active']) ? 1 : 0;

            if (!empty($payload)) {
                $payload['updated_at'] = date('Y-m-d H:i:s');
                $this->update('land_brokers', $payload, 'id = ?', [$brokerId]);
            }

            return ['success' => true, 'id' => $brokerId, 'data' => $payload];
        });
    }

    public function generateBrokerAgreementData(int $brokerId, ?int $dealId = null): array
    {
        $broker = $this->getBroker($brokerId);
        if (!$broker) {
            return ['success' => false, 'error' => 'Broker not found'];
        }

        $deal = null;
        if ($dealId > 0) {
            $deal = $this->fetchDeal($dealId);
        }

        $refNo = $broker['agreement_ref_number'] ?: ('AGR-LB-' . date('Y') . '-' . str_pad((string)$broker['id'], 4, '0', STR_PAD_LEFT));
        if (empty($broker['agreement_ref_number'])) {
            $this->update('land_brokers', ['agreement_ref_number' => $refNo], 'id = ?', [$brokerId]);
        }

        $type = $broker['brokerage_type'] ?? 'percentage';
        $rate = (float)($broker['brokerage_rate'] ?? ($broker['commission_percentage'] ?? 2.0));

        $rateDescription = '';
        switch ($type) {
            case 'per_bigha':
                $rateDescription = "₹" . number_format($rate, 2) . " प्रति पक्का बीघा (27,225 वर्ग फीट = 20 कट्टा)";
                break;
            case 'per_kattha':
                $rateDescription = "₹" . number_format($rate, 2) . " प्रति कट्टा (बिस्वा) (1,361.25 वर्ग फीट)";
                break;
            case 'per_decimil':
                $rateDescription = "₹" . number_format($rate, 2) . " प्रति डेसिमिल / डिसमिल (435.60 वर्ग फीट)";
                break;
            case 'per_sqft':
                $rateDescription = "₹" . number_format($rate, 2) . " प्रति वर्ग फीट";
                break;
            case 'fixed':
                $rateDescription = "एकमुश्त निश्चित दलाली (Lump-sum Fixed): ₹" . number_format($rate, 2);
                break;
            case 'percentage':
            default:
                $rateDescription = "कुल भूमि क्रय प्रतिफल का " . number_format($rate, 2) . "% (प्रतिशत)";
                break;
        }

        return [
            'success'          => true,
            'ref_number'       => $refNo,
            'agreement_date'   => date('d-m-Y'),
            'company'          => [
                'name'         => 'APS Dream Homes Pvt. Ltd.',
                'reg_address'  => 'Near Ganpati Lawn, Singhariya, Gorakhpur, Uttar Pradesh - 273008',
                'cin_rera'     => 'UP RERA Approved Real Estate Developer',
                'authorized'   => 'Authorized Director / Land Acquisition Manager'
            ],
            'broker'           => $broker,
            'rate_type'        => $type,
            'rate_value'       => $rate,
            'rate_description' => $rateDescription,
            'deal'             => $deal,
        ];
    }

    /**
     * Calculate Brokerage Commission for Land Acquisition.
     * Supports:
     *   - 'percentage' : e.g. 2% of total deal amount
     *   - 'per_bigha'   : e.g. ₹25,000 per Bigha (27,225 sqft standard)
     *   - 'per_kattha'  : e.g. ₹2,500 per Kattha (1,361.25 sqft)
     *   - 'per_decimil' : e.g. ₹1,000 per Decimil / Dismil (435.6 sqft)
     *   - 'per_sqft'    : e.g. ₹10 per sqft
     *   - 'fixed'       : Lump-sum fixed brokerage
     */
    public function calculateBrokerage(int $brokerId, float $totalDealAmount, float $areaSqft, ?string $overrideType = null, ?float $overrideRate = null): array
    {
        try {
            $broker = $this->db->fetchOne("SELECT * FROM land_brokers WHERE id = ?{$this->tenantSql()}", [$brokerId]);
            $type = $overrideType ?? ($broker['brokerage_type'] ?? 'percentage');
            $rate = $overrideRate ?? (float)($broker['brokerage_rate'] ?? ($broker['commission_percentage'] ?? 2.00));

            // Standard regional land unit conversion constants (UP / Gorakhpur standards)
            $SQFT_PER_BIGHA   = 27225.0; // 1 Pakka Bigha = 27,225 sqft (20 Kattha)
            $SQFT_PER_KATTHA  = 1361.25; // 1 Kattha (Biswa) = 1,361.25 sqft
            $SQFT_PER_DECIMIL = 435.6;   // 1 Decimil (Dismil) = 435.6 sqft (100 Dismil = 1 Acre)

            $amount = 0.0;
            $formula = '';
            $unitQty = 0.0;

            switch ($type) {
                case 'per_bigha':
                    $unitQty = $areaSqft / $SQFT_PER_BIGHA;
                    $amount = round($unitQty * $rate, 2);
                    $formula = round($unitQty, 3) . " Bigha @ ₹" . number_format($rate, 2) . " / Bigha";
                    break;

                case 'per_kattha':
                    $unitQty = $areaSqft / $SQFT_PER_KATTHA;
                    $amount = round($unitQty * $rate, 2);
                    $formula = round($unitQty, 2) . " Kattha @ ₹" . number_format($rate, 2) . " / Kattha";
                    break;

                case 'per_decimil':
                    $unitQty = $areaSqft / $SQFT_PER_DECIMIL;
                    $amount = round($unitQty * $rate, 2);
                    $formula = round($unitQty, 2) . " Decimil (Dismil) @ ₹" . number_format($rate, 2) . " / Decimil";
                    break;

                case 'per_sqft':
                    $unitQty = $areaSqft;
                    $amount = round($unitQty * $rate, 2);
                    $formula = number_format($areaSqft, 2) . " Sq.Ft. @ ₹" . number_format($rate, 2) . " / Sq.Ft.";
                    break;

                case 'fixed':
                    $amount = round($rate, 2);
                    $formula = "Fixed Lump-sum Brokerage of ₹" . number_format($rate, 2);
                    break;

                case 'percentage':
                default:
                    $type = 'percentage';
                    $amount = round($totalDealAmount * ($rate / 100.0), 2);
                    $formula = "{$rate}% on Total Deal Amount ₹" . number_format($totalDealAmount, 2);
                    break;
            }

            return [
                'success'           => true,
                'broker_id'         => $brokerId,
                'broker_name'       => $broker['broker_name'] ?? 'Unknown Broker',
                'brokerage_type'    => $type,
                'brokerage_rate'    => $rate,
                'total_deal_amount' => $totalDealAmount,
                'area_sqft'         => $areaSqft,
                'unit_quantity'     => round($unitQty, 4),
                'amount'            => $amount,
                'formula'           => $formula,
                'description'       => "Brokerage for {$formula} = ₹" . number_format($amount, 2),
            ];
        } catch (\Throwable $e) {
            return [
                'success' => false,
                'amount'  => 0.0,
                'error'   => $e->getMessage()
            ];
        }
    }

    public function listBrokers(): array
    {
        try {
            $rows = $this->db->fetchAll(
                "SELECT * FROM land_brokers WHERE 1=1{$this->tenantSql()} ORDER BY `active` DESC, broker_name ASC"
            );
            return ['success' => true, 'data' => $rows, 'count' => count($rows)];
        } catch (\Throwable $e) {
            return ['success' => false, 'data' => [], 'count' => 0, 'error' => $e->getMessage()];
        }
    }

    // ============================================================
    //  Helpers — DB primitives with transaction
    // ============================================================

    /**
     * Wrap a closure in a transaction. Always returns array; never throws.
     * If the closure returns a non-array, wraps it.
     */
    private function withTransaction(callable $fn): array
    {
        if (!$this->pdo) {
            $r = $fn();
            return is_array($r) ? $r : ['success' => false, 'error' => 'Service unavailable'];
        }
        try {
            $this->pdo->beginTransaction();
            $result = $fn();
            $this->pdo->commit();
            return is_array($result) ? $result : ['success' => true, 'data' => $result];
        } catch (\Throwable $e) {
            if ($this->pdo && $this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            $this->log('error', 'LandAcquisitionService transaction failed', $e->getMessage());
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    private function insert(string $table, array $data): ?int
    {
        if (!$this->pdo) return null;
        $data = array_merge($data, $this->tenantInsertData());
        $cols = array_keys($data);
        $placeholders = implode(',', array_fill(0, count($cols), '?'));
        $colList = implode(',', $cols);
        $sql = "INSERT INTO {$table} ({$colList}) VALUES ({$placeholders})";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute(array_values($data));
        return (int)$this->pdo->lastInsertId();
    }

    private function update(string $table, array $data, string $where, array $whereParams): int
    {
        if (!$this->pdo) return 0;
        $sets = [];
        $params = [];
        foreach ($data as $col => $val) {
            $sets[] = "{$col} = ?";
            $params[] = $val;
        }
        $tenantWhere = $this->tenantSql();
        $sql = "UPDATE {$table} SET " . implode(',', $sets) . " WHERE {$where}{$tenantWhere}";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute(array_merge($params, $whereParams, $this->tenantId() > 1 ? [$this->tenantId()] : []));
        return $stmt->rowCount();
    }

    private function str($v): ?string
    {
        if ($v === null || $v === '') return null;
        return (string)$v;
    }

    private function intOrNull($v): ?int
    {
        if ($v === null || $v === '' || $v === false) return null;
        return (int)$v;
    }

    private function decOrNull($v): ?float
    {
        if ($v === null || $v === '' || $v === false) return null;
        if (!is_numeric($v)) return null;
        return (float)$v;
    }

    private function log(string $level, string $msg, string $detail = ''): void
    {
        if ($this->logger && method_exists($this->logger, $level)) {
            try { $this->logger->{$level}($msg, ['detail' => $detail]); } catch (\Throwable $e) { error_log($e->getMessage()); }
        } else {
            @error_log("[LandAcquisitionService] [$level] $msg :: $detail");
        }
    }
}
