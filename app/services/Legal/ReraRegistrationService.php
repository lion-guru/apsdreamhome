<?php

namespace App\Services\Legal;

use PDO;

/**
 * RERA Registration Desk service.
 *
 * Tracks the full registration journey per colony: application, document
 * checklist, authority queries/objections, fees, CA/CS assignment,
 * registration (syncs colonies.rera_number + creates rera_projects row)
 * and compliance filings (quarterly / annual / renewal).
 *
 * This complements the existing post-registration registry
 * (rera_projects / rera_milestones) — nothing here duplicates it.
 */
class ReraRegistrationService
{
    use \App\Traits\ServiceTenantTrait;

    private PDO $pdo;

    public const STAGES = [
        'preparation'  => 'Taiyari (Preparation)',
        'docs_collecting' => 'Documents jama ho rahe hain',
        'filed'        => 'Authority me filed',
        'scrutiny'     => 'Scrutiny / Parmparik janch',
        'query_raised' => 'Query / Aapatti aayi hai',
        'registered'   => 'Registered',
        'rejected'     => 'Rejected / Wapas',
        'on_hold'      => 'On hold',
    ];

    public const DOC_STATUSES = ['pending', 'received', 'verified', 'not_required'];

    public const FILING_TYPES = [
        'renewal'  => 'Renewal',
        'quarterly' => 'Quarterly update (QPR)',
        'annual'   => 'Annual filing / audit',
        'other'    => 'Other',
    ];

    /**
     * Standard application document template seeded per application.
     * Titles are a working template — the legal desk must match them
     * against the current UP-RERA checklist and adjust (add/remove rows
     * in the UI; nothing here certifies a statutory list).
     */
    public const DOC_TEMPLATE = [
        ['key' => 'application_form', 'title' => 'Application form (signed)'],
        ['key' => 'promoter_pan_gst', 'title' => 'Promoter PAN + GST registration'],
        ['key' => 'title_deeds', 'title' => 'Land title / ownership documents'],
        ['key' => 'layout_approval', 'title' => 'Approved layout plan (planning authority)'],
        ['key' => 'commencement', 'title' => 'Commencement certificate'],
        ['key' => 'building_plans', 'title' => 'Approved building plans (if applicable)'],
        ['key' => 'nocs', 'title' => 'NOCs (landowner / fire / environment, as applicable)'],
        ['key' => 'ca_certificate', 'title' => 'CA certificate — estimated project cost'],
        ['key' => 'architect_engineer_cert', 'title' => 'Architect / Engineer certificates'],
        ['key' => 'affidavit', 'title' => 'Promoter affidavit / self-declaration'],
        ['key' => 'project_details', 'title' => 'Project details, timelines & disclosures'],
        ['key' => 'govt_fee', 'title' => 'Government fee challan / receipt'],
    ];

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    private function tenantClause(string $alias = ''): array
    {
        $tid = (int)$this->tenantId();
        $col = ($alias !== '' ? $alias . '.' : '') . 'tenant_id';
        return $tid > 1 ? [" AND {$col} = ?", [$tid]] : ['', []];
    }

    /* ── Colonies picker ─────────────────────────────────────────────── */

    /** Active colonies that have no live RERA application yet. */
    public function coloniesWithoutApplication(): array
    {
        [$tSql, $tParams] = $this->tenantClause('c');
        $stmt = $this->pdo->prepare(
            "SELECT c.id, c.name FROM colonies c
             WHERE c.is_active = 1 AND c.deleted_at IS NULL
               AND NOT EXISTS (SELECT 1 FROM rera_applications ra
                               WHERE ra.colony_id = c.id AND ra.deleted_at IS NULL
                                 AND (c.tenant_id <= 1 OR ra.tenant_id = c.tenant_id))
               {$tSql}
             ORDER BY c.name ASC"
        );
        $stmt->execute($tParams);
        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    /* ── Applications ────────────────────────────────────────────────── */

    public function createApplication(int $colonyId, array $data, int $userId): array
    {
        [$tSql, $tParams] = $this->tenantClause('c');
        $stmt = $this->pdo->prepare("SELECT c.id, c.name FROM colonies c WHERE c.id = ? AND c.deleted_at IS NULL {$tSql} LIMIT 1");
        $stmt->execute(array_merge([$colonyId], $tParams));
        $colony = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$colony) {
            return ['success' => false, 'error' => 'Colony nahi mili.'];
        }

        [$taSql, $taParams] = $this->tenantClause('');
        $stmt = $this->pdo->prepare("SELECT id FROM rera_applications WHERE colony_id = ? AND deleted_at IS NULL {$taSql} LIMIT 1");
        $stmt->execute(array_merge([$colonyId], $taParams));
        if ($stmt->fetchColumn()) {
            return ['success' => false, 'error' => 'Is colony ki RERA application pehle se chal rahi hai.'];
        }

        $tid = (int)$this->tenantId();
        $this->pdo->beginTransaction();
        try {
            $ins = $this->pdo->prepare(
                "INSERT INTO rera_applications
                    (tenant_id, colony_id, stage, authority, application_no, applied_date,
                     govt_fee_amount, professional_fee_amount, ca_cs_name, ca_cs_phone, ca_cs_email,
                     assigned_to, notes, created_by)
                 VALUES (?, ?, 'preparation', ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)"
            );
            $ins->execute([
                $tid, $colonyId,
                trim((string)($data['authority'] ?? 'UP-RERA')) ?: 'UP-RERA',
                $this->nullIfBlank($data['application_no'] ?? null),
                $this->nullIfBlank($data['applied_date'] ?? null),
                $this->nullIfBlank($data['govt_fee_amount'] ?? null),
                $this->nullIfBlank($data['professional_fee_amount'] ?? null),
                $this->nullIfBlank($data['ca_cs_name'] ?? null),
                $this->nullIfBlank($data['ca_cs_phone'] ?? null),
                $this->nullIfBlank($data['ca_cs_email'] ?? null),
                !empty($data['assigned_to']) ? (int)$data['assigned_to'] : null,
                $this->nullIfBlank($data['notes'] ?? null),
                $userId,
            ]);
            $appId = (int)$this->pdo->lastInsertId();

            $docIns = $this->pdo->prepare(
                "INSERT INTO rera_application_documents (tenant_id, application_id, doc_key, doc_title, created_by)
                 VALUES (?, ?, ?, ?, ?)"
            );
            foreach (self::DOC_TEMPLATE as $tpl) {
                $docIns->execute([$tid, $appId, $tpl['key'], $tpl['title'], $userId]);
            }

            $this->pdo->commit();
            return ['success' => true, 'id' => $appId];
        } catch (\Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            error_log('[ReraRegistrationService] createApplication: ' . $e->getMessage());
            return ['success' => false, 'error' => 'Application banate samay error ho gaya.'];
        }
    }

    public function listApplications(): array
    {
        [$tSql, $tParams] = $this->tenantClause('a');
        $stmt = $this->pdo->prepare(
            "SELECT a.*, c.name AS colony_name, u.name AS assigned_name,
                    (SELECT COUNT(*) FROM rera_application_documents d WHERE d.application_id = a.id AND d.deleted_at IS NULL) AS doc_total,
                    (SELECT COUNT(*) FROM rera_application_documents d WHERE d.application_id = a.id AND d.deleted_at IS NULL AND d.status IN ('received','verified')) AS doc_done,
                    (SELECT COUNT(*) FROM rera_queries q WHERE q.application_id = a.id AND q.deleted_at IS NULL AND q.status = 'open') AS open_queries
             FROM rera_applications a
             JOIN colonies c ON c.id = a.colony_id
             LEFT JOIN users u ON u.id = a.assigned_to
             WHERE a.deleted_at IS NULL {$tSql}
             ORDER BY a.stage = 'registered' ASC, a.updated_at DESC"
        );
        $stmt->execute($tParams);
        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    public function getApplication(int $id): ?array
    {
        [$tSql, $tParams] = $this->tenantClause('a');
        $stmt = $this->pdo->prepare(
            "SELECT a.*, c.name AS colony_name, u.name AS assigned_name
             FROM rera_applications a
             JOIN colonies c ON c.id = a.colony_id
             LEFT JOIN users u ON u.id = a.assigned_to
             WHERE a.id = ? AND a.deleted_at IS NULL {$tSql} LIMIT 1"
        );
        $stmt->execute(array_merge([$id], $tParams));
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    /** Whitelisted field update (stage 'registered' goes via markRegistered). */
    public function updateApplication(int $id, array $fields): bool
    {
        $allowed = ['stage', 'authority', 'application_no', 'applied_date', 'govt_fee_amount', 'govt_fee_paid',
                    'professional_fee_amount', 'professional_fee_paid', 'ca_cs_name', 'ca_cs_phone', 'ca_cs_email',
                    'assigned_to', 'notes'];
        $sets = [];
        $params = [];
        foreach ($allowed as $f) {
            if (!array_key_exists($f, $fields)) {
                continue;
            }
            if ($f === 'stage' && ($fields[$f] ?? '') === 'registered') {
                continue; // handled by markRegistered()
            }
            $sets[] = "{$f} = ?";
            $params[] = $fields[$f];
        }
        if (!$sets) {
            return false;
        }
        [$tSql, $tParams] = $this->tenantClause('');
        $stmt = $this->pdo->prepare("UPDATE rera_applications SET " . implode(', ', $sets) . " WHERE id = ? AND deleted_at IS NULL {$tSql}");
        $stmt->execute(array_merge($params, [$id], $tParams));
        return $stmt->rowCount() >= 0;
    }

    public function deleteApplication(int $id): bool
    {
        [$tSql, $tParams] = $this->tenantClause('');
        $stmt = $this->pdo->prepare("UPDATE rera_applications SET deleted_at = NOW() WHERE id = ? AND deleted_at IS NULL {$tSql}");
        $stmt->execute(array_merge([$id], $tParams));
        return $stmt->rowCount() > 0;
    }

    /**
     * Mark registered: creates the rera_projects registry row, syncs
     * colonies.rera_number with the real entered number, links the
     * application and schedules a renewal reminder filing.
     */
    public function markRegistered(int $appId, array $data, int $userId): array
    {
        $app = $this->getApplication($appId);
        if (!$app) {
            return ['success' => false, 'error' => 'Application nahi mili.'];
        }
        $number = trim((string)($data['registered_number'] ?? ''));
        if ($number === '') {
            return ['success' => false, 'error' => 'Registered number zaroori hai.'];
        }
        $tid = (int)$this->tenantId();
        $regDate = $this->nullIfBlank($data['registered_date'] ?? null) ?? date('Y-m-d');
        $validity = $this->nullIfBlank($data['validity_date'] ?? null);

        $this->pdo->beginTransaction();
        try {
            $ins = $this->pdo->prepare(
                "INSERT INTO rera_projects
                    (tenant_id, rera_number, state_code, project_name, builder_name, builder_license,
                     project_type, status, registration_date, validity_date, city, district, is_active)
                 VALUES (?, ?, ?, ?, ?, ?, ?, 'Registered', ?, ?, ?, ?, 1)"
            );
            $ins->execute([
                $tid, $number,
                trim((string)($data['state_code'] ?? 'UP')) ?: 'UP',
                $app['colony_name'],
                trim((string)($data['builder_name'] ?? '')),
                $this->nullIfBlank($data['builder_license'] ?? null),
                trim((string)($data['project_type'] ?? 'Residential Plotted')) ?: 'Residential Plotted',
                $regDate, $validity,
                trim((string)($data['city'] ?? 'Gorakhpur')) ?: 'Gorakhpur',
                trim((string)($data['district'] ?? 'Gorakhpur')) ?: 'Gorakhpur',
            ]);
            $projectId = (int)$this->pdo->lastInsertId();

            [$tSql, $tParams] = $this->tenantClause('');
            $upd = $this->pdo->prepare(
                "UPDATE rera_applications
                 SET stage = 'registered', registered_number = ?, registered_date = ?,
                     validity_date = ?, rera_project_id = ?
                 WHERE id = ? AND deleted_at IS NULL {$tSql}"
            );
            $upd->execute(array_merge([$number, $regDate, $validity, $projectId, $appId], $tParams));

            $colUpd = $this->pdo->prepare(
                "UPDATE colonies SET rera_number = ? WHERE id = ? AND deleted_at IS NULL {$tSql}"
            );
            $colUpd->execute(array_merge([$number, (int)$app['colony_id']], $tParams));

            if ($validity) {
                $renewalDue = date('Y-m-d', strtotime($validity . ' -90 days'));
                $fil = $this->pdo->prepare(
                    "INSERT INTO rera_filings (tenant_id, colony_id, application_id, rera_project_id, filing_type, title, due_date, assigned_to, created_by)
                     VALUES (?, ?, ?, ?, 'renewal', 'RERA renewal — validity se 90 din pehle (reminder; current rule legal desk se confirm karein)', ?, ?, ?)"
                );
                $fil->execute([$tid, (int)$app['colony_id'], $appId, $projectId, $renewalDue, $app['assigned_to'] ? (int)$app['assigned_to'] : null, $userId]);
            }

            $this->pdo->commit();
            return ['success' => true, 'rera_project_id' => $projectId];
        } catch (\Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            error_log('[ReraRegistrationService] markRegistered: ' . $e->getMessage());
            return ['success' => false, 'error' => 'Register karne me error ho gaya.'];
        }
    }

    /* ── Documents ───────────────────────────────────────────────────── */

    public function listDocuments(int $appId): array
    {
        [$tSql, $tParams] = $this->tenantClause('d');
        $stmt = $this->pdo->prepare(
            "SELECT d.* FROM rera_application_documents d WHERE d.application_id = ? AND d.deleted_at IS NULL {$tSql} ORDER BY d.id ASC"
        );
        $stmt->execute(array_merge([$appId], $tParams));
        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    public function getDocument(int $docId): ?array
    {
        [$tSql, $tParams] = $this->tenantClause('d');
        $stmt = $this->pdo->prepare("SELECT d.* FROM rera_application_documents d WHERE d.id = ? AND d.deleted_at IS NULL {$tSql} LIMIT 1");
        $stmt->execute(array_merge([$docId], $tParams));
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    public function addDocument(int $appId, array $data, int $userId): array
    {
        if (!$this->getApplication($appId)) {
            return ['success' => false, 'error' => 'Application nahi mili.'];
        }
        $title = trim((string)($data['doc_title'] ?? ''));
        if ($title === '') {
            return ['success' => false, 'error' => 'Document ka naam zaroori hai.'];
        }
        $tid = (int)$this->tenantId();
        $stmt = $this->pdo->prepare(
            "INSERT INTO rera_application_documents (tenant_id, application_id, doc_key, doc_title, status, file_path, file_name, responsible, due_date, remarks, created_by)
             VALUES (?, ?, 'custom', ?, ?, ?, ?, ?, ?, ?, ?)"
        );
        $stmt->execute([
            $tid, $appId, $title,
            in_array($data['status'] ?? '', self::DOC_STATUSES, true) ? $data['status'] : 'pending',
            $this->nullIfBlank($data['file_path'] ?? null),
            $this->nullIfBlank($data['file_name'] ?? null),
            $this->nullIfBlank($data['responsible'] ?? null),
            $this->nullIfBlank($data['due_date'] ?? null),
            $this->nullIfBlank($data['remarks'] ?? null),
            $userId,
        ]);
        return ['success' => true, 'id' => (int)$this->pdo->lastInsertId()];
    }

    public function updateDocument(int $docId, array $fields): bool
    {
        $allowed = ['doc_title', 'status', 'responsible', 'due_date', 'remarks', 'file_path', 'file_name'];
        $sets = [];
        $params = [];
        foreach ($allowed as $f) {
            if (!array_key_exists($f, $fields)) {
                continue;
            }
            if ($f === 'status' && !in_array($fields[$f], self::DOC_STATUSES, true)) {
                continue;
            }
            $sets[] = "{$f} = ?";
            $params[] = $fields[$f];
        }
        if (!$sets) {
            return false;
        }
        [$tSql, $tParams] = $this->tenantClause('');
        $stmt = $this->pdo->prepare("UPDATE rera_application_documents SET " . implode(', ', $sets) . " WHERE id = ? AND deleted_at IS NULL {$tSql}");
        $stmt->execute(array_merge($params, [$docId], $tParams));
        return true;
    }

    public function deleteDocument(int $docId): bool
    {
        [$tSql, $tParams] = $this->tenantClause('');
        $stmt = $this->pdo->prepare("UPDATE rera_application_documents SET deleted_at = NOW() WHERE id = ? AND deleted_at IS NULL {$tSql}");
        $stmt->execute(array_merge([$docId], $tParams));
        return $stmt->rowCount() > 0;
    }

    /* ── Authority queries ───────────────────────────────────────────── */

    public function listQueries(int $appId): array
    {
        [$tSql, $tParams] = $this->tenantClause('q');
        $stmt = $this->pdo->prepare(
            "SELECT q.* FROM rera_queries q WHERE q.application_id = ? AND q.deleted_at IS NULL {$tSql}
             ORDER BY (q.status = 'open') DESC, q.reply_due_date ASC, q.id DESC"
        );
        $stmt->execute(array_merge([$appId], $tParams));
        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    public function addQuery(int $appId, array $data, int $userId): array
    {
        if (!$this->getApplication($appId)) {
            return ['success' => false, 'error' => 'Application nahi mili.'];
        }
        $text = trim((string)($data['query_text'] ?? ''));
        if ($text === '') {
            return ['success' => false, 'error' => 'Query ka text zaroori hai.'];
        }
        $tid = (int)$this->tenantId();
        $stmt = $this->pdo->prepare(
            "INSERT INTO rera_queries (tenant_id, application_id, query_text, raised_by, received_date, reply_due_date, created_by)
             VALUES (?, ?, ?, ?, ?, ?, ?)"
        );
        $stmt->execute([
            $tid, $appId, $text,
            $this->nullIfBlank($data['raised_by'] ?? null) ?? 'UP-RERA',
            $this->nullIfBlank($data['received_date'] ?? null) ?? date('Y-m-d'),
            $this->nullIfBlank($data['reply_due_date'] ?? null),
            $userId,
        ]);
        // Query raised => application stage reflects it (unless already registered).
        $this->pdo->prepare(
            "UPDATE rera_applications SET stage = 'query_raised' WHERE id = ? AND stage NOT IN ('registered','rejected') AND deleted_at IS NULL"
              . $this->tenantClause('')[0]
        )->execute(array_merge([$appId], $this->tenantClause('')[1]));

        return ['success' => true, 'id' => (int)$this->pdo->lastInsertId()];
    }

    public function updateQuery(int $queryId, array $fields): bool
    {
        $allowed = ['query_text', 'raised_by', 'received_date', 'reply_due_date', 'replied_date', 'status', 'reply_notes'];
        $sets = [];
        $params = [];
        foreach ($allowed as $f) {
            if (!array_key_exists($f, $fields)) {
                continue;
            }
            if ($f === 'status' && !in_array($fields[$f], ['open', 'replied', 'closed'], true)) {
                continue;
            }
            $sets[] = "{$f} = ?";
            $params[] = $fields[$f];
        }
        if (!$sets) {
            return false;
        }
        [$tSql, $tParams] = $this->tenantClause('');
        $stmt = $this->pdo->prepare("UPDATE rera_queries SET " . implode(', ', $sets) . " WHERE id = ? AND deleted_at IS NULL {$tSql}");
        $stmt->execute(array_merge($params, [$queryId], $tParams));
        return true;
    }

    public function deleteQuery(int $queryId): bool
    {
        [$tSql, $tParams] = $this->tenantClause('');
        $stmt = $this->pdo->prepare("UPDATE rera_queries SET deleted_at = NOW() WHERE id = ? AND deleted_at IS NULL {$tSql}");
        $stmt->execute(array_merge([$queryId], $tParams));
        return $stmt->rowCount() > 0;
    }

    /* ── Filings (renewal / quarterly / annual) ──────────────────────── */

    public function listFilings(?int $colonyId = null): array
    {
        [$tSql, $tParams] = $this->tenantClause('f');
        $sql = "SELECT f.*, c.name AS colony_name, u.name AS assigned_name
                FROM rera_filings f
                JOIN colonies c ON c.id = f.colony_id
                LEFT JOIN users u ON u.id = f.assigned_to
                WHERE f.deleted_at IS NULL {$tSql}";
        $params = $tParams;
        if ($colonyId) {
            $sql .= " AND f.colony_id = ?";
            $params[] = $colonyId;
        }
        $sql .= " ORDER BY (f.status = 'pending') DESC, f.due_date ASC";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    public function addFiling(array $data, int $userId): array
    {
        $colonyId = (int)($data['colony_id'] ?? 0);
        if ($colonyId <= 0) {
            return ['success' => false, 'error' => 'Colony chunein.'];
        }
        $type = in_array($data['filing_type'] ?? '', array_keys(self::FILING_TYPES), true) ? $data['filing_type'] : 'other';
        $tid = (int)$this->tenantId();
        $stmt = $this->pdo->prepare(
            "INSERT INTO rera_filings (tenant_id, colony_id, application_id, filing_type, title, due_date, reference_no, notes, assigned_to, created_by)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)"
        );
        $stmt->execute([
            $tid, $colonyId,
            !empty($data['application_id']) ? (int)$data['application_id'] : null,
            $type,
            trim((string)($data['title'] ?? '')) ?: (self::FILING_TYPES[$type] ?? 'Filing'),
            $this->nullIfBlank($data['due_date'] ?? null),
            $this->nullIfBlank($data['reference_no'] ?? null),
            $this->nullIfBlank($data['notes'] ?? null),
            !empty($data['assigned_to']) ? (int)$data['assigned_to'] : null,
            $userId,
        ]);
        return ['success' => true, 'id' => (int)$this->pdo->lastInsertId()];
    }

    public function markFilingFiled(int $id, ?string $filedDate, ?string $refNo): bool
    {
        [$tSql, $tParams] = $this->tenantClause('');
        $stmt = $this->pdo->prepare(
            "UPDATE rera_filings SET status = 'filed', filed_date = ?, reference_no = COALESCE(?, reference_no)
             WHERE id = ? AND deleted_at IS NULL {$tSql}"
        );
        $stmt->execute(array_merge([$filedDate ?: date('Y-m-d'), $refNo, $id], $tParams));
        return $stmt->rowCount() >= 0;
    }

    public function deleteFiling(int $id): bool
    {
        [$tSql, $tParams] = $this->tenantClause('');
        $stmt = $this->pdo->prepare("UPDATE rera_filings SET deleted_at = NOW() WHERE id = ? AND deleted_at IS NULL {$tSql}");
        $stmt->execute(array_merge([$id], $tParams));
        return $stmt->rowCount() > 0;
    }

    /* ── Dashboard / export ──────────────────────────────────────────── */

    public function dashboard(): array
    {
        [$tSql, $tParams] = $this->tenantClause('a');
        $byStage = [];
        $stmt = $this->pdo->prepare("SELECT a.stage, COUNT(*) c FROM rera_applications a WHERE a.deleted_at IS NULL {$tSql} GROUP BY a.stage");
        $stmt->execute($tParams);
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) ?: [] as $r) {
            $byStage[$r['stage']] = (int)$r['c'];
        }

        $stmt = $this->pdo->prepare(
            "SELECT COUNT(*) FROM rera_queries q WHERE q.deleted_at IS NULL AND q.status = 'open'
             AND q.reply_due_date IS NOT NULL AND q.reply_due_date <= DATE_ADD(CURDATE(), INTERVAL 7 DAY) {$this->tenantClause('q')[0]}"
        );
        $stmt->execute($this->tenantClause('q')[1]);
        $queriesDueSoon = (int)$stmt->fetchColumn();

        $stmt = $this->pdo->prepare(
            "SELECT COUNT(*) FROM rera_filings f WHERE f.deleted_at IS NULL AND f.status = 'pending'
             AND f.due_date IS NOT NULL AND f.due_date <= DATE_ADD(CURDATE(), INTERVAL 30 DAY) {$this->tenantClause('f')[0]}"
        );
        $stmt->execute($this->tenantClause('f')[1]);
        $filingsDueSoon = (int)$stmt->fetchColumn();

        $stmt = $this->pdo->prepare(
            "SELECT COALESCE(SUM(govt_fee_amount),0) gov, COALESCE(SUM(professional_fee_amount),0) prof
             FROM rera_applications a WHERE a.deleted_at IS NULL {$tSql}"
        );
        $stmt->execute($tParams);
        $fees = $stmt->fetch(PDO::FETCH_ASSOC) ?: ['gov' => 0, 'prof' => 0];

        return [
            'by_stage' => $byStage,
            'in_process' => (int)array_sum(array_diff_key($byStage, ['registered' => 1, 'rejected' => 1])),
            'queries_due_soon' => $queriesDueSoon,
            'filings_due_soon' => $filingsDueSoon,
            'govt_fees_total' => (float)$fees['gov'],
            'professional_fees_total' => (float)$fees['prof'],
            'colonies_without' => count($this->coloniesWithoutApplication()),
            'legacy_projects' => $this->legacyProjects(),
        ];
    }

    /**
     * Pre-existing rera_projects rows. NOTE: the 4 seeded rows carry
     * fake-pattern numbers (UPRERAPRJ12345 etc., all inserted in one
     * batch on 2026-07-19) — surface them as UNVERIFIED legacy data,
     * never as proof of registration.
     */
    public function legacyProjects(): array
    {
        [$tSql, $tParams] = $this->tenantClause('');
        $stmt = $this->pdo->prepare("SELECT id, rera_number, project_name, status, validity_date, created_at FROM rera_projects WHERE 1=1 {$tSql} ORDER BY id ASC");
        $stmt->execute($tParams);
        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    public function exportRows(): array
    {
        [$tSql, $tParams] = $this->tenantClause('a');
        $stmt = $this->pdo->prepare(
            "SELECT a.id, c.name AS colony, a.stage, a.authority, a.application_no, a.applied_date,
                    a.registered_number, a.registered_date, a.validity_date,
                    a.govt_fee_amount, a.govt_fee_paid, a.professional_fee_amount, a.professional_fee_paid,
                    a.ca_cs_name, u.name AS assigned_to
             FROM rera_applications a
             JOIN colonies c ON c.id = a.colony_id
             LEFT JOIN users u ON u.id = a.assigned_to
             WHERE a.deleted_at IS NULL {$tSql}
             ORDER BY c.name ASC"
        );
        $stmt->execute($tParams);
        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    private function nullIfBlank($v)
    {
        if ($v === null) {
            return null;
        }
        $v = trim((string)$v);
        return $v === '' ? null : $v;
    }
}
