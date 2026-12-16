<?php

namespace App\Http\Controllers\Employee;

use App\Http\Controllers\BaseController;
use App\Core\Database\Database;
use Exception;

/**
 * Legal Advisor Controller
 * Handles legal compliance, document management, and dispute resolution
 */
class LegalAdvisorController extends BaseController
{
    protected $db;
    protected $employeeId;

    public function __construct()
    {
        parent::__construct();
        $this->layout = 'layouts/employee';
        $this->db = Database::getInstance();
        $this->initializeEmployeeSession();
    }

    /**
     * Initialize employee session
     */
    private function initializeEmployeeSession()
    {
        if (session_status() === PHP_SESSION_NONE) {
            @session_start();
        }

        $role = strtolower(trim((string)($_SESSION['role'] ?? $_SESSION['admin_role'] ?? '')));
        $isAdminRole = in_array($role, ['super_admin', 'admin'], true);

        // Only real employee sessions (employee_id = employees.id) may use
        // this desk. The user_id fallback is kept ONLY for admin roles so
        // panel admins keep access; portal sessions carry user_id but never
        // employee_id, and must not fall through into an employees.id
        // collision (independent id spaces).
        $this->employeeId = $_SESSION['employee_id'] ?? ($isAdminRole ? ($_SESSION['user_id'] ?? null) : null);

        if (!$this->employeeId) {
            header('Location: ' . BASE_URL . '/employee/login');
            exit;
        }

        // Designation guard: restricted to Legal-department staff; other
        // employees bounce to their own dashboard instead of seeing legal
        // counters and cases. Canonical resolution by users.id first
        // (tenant-scoped): the raw session employee_id is door-dependent
        // (employee_profiles.id via the admin test door) and can collide
        // with a different employee's employees.id — fail-open into the
        // legal desk. Legacy employees.id leg only when no user id; never
        // the dual-space `user_id = ? OR id = ?` lookup.
        if (!$isAdminRole) {
            $tid = \App\Core\Middleware\TenantContext::getId();
            $uid = (int)($_SESSION['user_id'] ?? $_SESSION['employee_user_id'] ?? 0);
            $emp = null;
            if ($uid > 0) {
                $emp = $this->db->fetchOne(
                    "SELECT designation, department FROM employees WHERE user_id = ? AND tenant_id = ? ORDER BY id LIMIT 1",
                    [$uid, $tid]
                );
                if (!$emp) {
                    // Profile-only-linked fallback (employees.user_id NULL
                    // rows): bind via own profile legacy_id, tenant-scoped.
                    $prof = $this->db->fetchOne("SELECT legacy_id FROM employee_profiles WHERE user_id = ? AND tenant_id = ? ORDER BY id LIMIT 1", [$uid, $tid]);
                    if (!empty($prof['legacy_id'])) {
                        $emp = $this->db->fetchOne("SELECT designation, department FROM employees WHERE id = ? AND tenant_id = ? AND (user_id IS NULL OR user_id = ?) LIMIT 1", [(int)$prof['legacy_id'], $tid, $uid]);
                    }
                }
            } else {
                $emp = $this->db->fetchOne(
                    "SELECT designation, department FROM employees WHERE id = ? AND tenant_id = ? LIMIT 1",
                    [(int)$this->employeeId, $tid]
                );
            }
            $deptNorm = strtolower(trim((string)preg_replace('/\s+/', ' ', (string)($emp['department'] ?? ''))));
            $desigNorm = strtolower(trim((string)preg_replace('/\s+/', ' ', (string)($emp['designation'] ?? ''))));
            $isLegal = $emp && (
                $deptNorm === 'legal'
                || in_array($desigNorm, ['legal advisor', 'legal head', 'legal manager', 'legal executive', 'senior legal executive', 'compliance officer'], true)
            );
            if (!$isLegal) {
                header('Location: ' . BASE_URL . '/employee/dashboard');
                exit;
            }
        }
    }

    /**
     * Legal Advisor dashboard
     */
    public function dashboard()
    {
        try {
            // Get pending document reviews
            $pendingDocuments = $this->getPendingDocuments();

            // Get upcoming compliance deadlines
            $upcomingCompliance = $this->getUpcomingCompliance();

            // Get active disputes
            $activeDisputes = $this->getActiveDisputes();

            // Get legal metrics
            $legalMetrics = $this->getLegalMetrics();

            // Get recent legal activities
            $recentActivities = $this->getRecentActivities();

            // Get contract status
            $contractStatus = $this->getContractStatus();

            $quickActionCounts = $this->getQuickActionHubCounts();

            $this->render('employee/legal_dashboard', [
                'page_title' => 'Legal Dashboard - APS Dream Home',
                'pending_documents' => $pendingDocuments,
                'upcoming_compliance' => $upcomingCompliance,
                'active_disputes' => $activeDisputes,
                'legal_metrics' => $legalMetrics,
                'recent_activities' => $recentActivities,
                'contract_status' => $contractStatus,
                'quickActionCounts' => $quickActionCounts
            ]);
        } catch (\Throwable $e) {
            error_log("Legal Advisor Controller Error: " . $e->getMessage());
            $this->render('employee/department', [
                'page_title' => 'Legal Dashboard',
                'dept_title' => 'Legal Dashboard',
                'dept_icon'  => 'fas fa-gavel',
                'dept_desc'  => 'Legal operations: document management, compliance tracking, and case management.',
                'dept_color' => '#8b5cf6',
                'dept_slug'  => 'legal-dashboard',
                'employee_id' => $this->employeeId,
                'employee_name' => $_SESSION['employee_name'] ?? $_SESSION['user_name'] ?? 'Employee',
            ]);
        }
    }

    /**
     * Get pending document reviews
     */
    private function getPendingDocuments()
    {
        $query = "SELECT ld.*, 
                        e.name as submitted_by_name,
                        p.title as related_property,
                        c.name as related_client
                 FROM legal_documents ld
                 LEFT JOIN users e ON ld.created_by = e.id
                 LEFT JOIN properties p ON ld.entity_type = 'property' AND ld.entity_id = p.id
                 LEFT JOIN users c ON ld.customer_id = c.id
                 WHERE COALESCE(NULLIF(ld.status, ''), 'draft') <> 'active'
                 ORDER BY ld.created_at ASC
                 LIMIT 15";

        return $this->db->fetchAll($query);
    }

    /**
     * Get upcoming compliance deadlines
     */
    private function getUpcomingCompliance()
    {
        $query = "SELECT ct.*, 
                        d.name as department_name,
                        e.name as responsible_person_name
                 FROM compliance_tasks ct
                 LEFT JOIN departments d ON ct.department_id = d.id
                 LEFT JOIN users e ON ct.responsible_person = e.id
                 WHERE ct.due_date <= DATE_ADD(CURDATE(), INTERVAL 30 DAY)
                 AND ct.status != 'completed'
                 AND (ct.assigned_to = ? OR ct.assigned_to IS NULL)
                 ORDER BY ct.due_date ASC, ct.priority DESC
                 LIMIT 20";

        return $this->db->fetchAll($query, [$this->employeeId]);
    }

    /**
     * Get active disputes
     */
    private function getActiveDisputes()
    {
        $query = "SELECT ld.*, 
                        c.name as client_name,
                        p.title as property_title,
                        e.name as assigned_lawyer_name
                 FROM legal_disputes ld
                 LEFT JOIN users c ON ld.client_id = c.id
                 LEFT JOIN properties p ON ld.property_id = p.id
                 LEFT JOIN users e ON ld.assigned_lawyer = e.id
                 WHERE ld.status IN ('open', 'active', 'investigation', 'negotiation')
                 AND (ld.assigned_lawyer = ? OR ld.assigned_lawyer IS NULL)
                 ORDER BY ld.created_at DESC
                 LIMIT 10";

        return $this->db->fetchAll($query, [$this->employeeId]);
    }

    /**
     * Get legal metrics
     */
    private function getLegalMetrics()
    {
        // Document processing metrics
        $docMetricsQuery = "SELECT 
                               COUNT(*) as total_documents,
                               SUM(CASE WHEN status = 'active' THEN 1 ELSE 0 END) as completed,
                               SUM(CASE WHEN COALESCE(NULLIF(status, ''), 'draft') <> 'active' THEN 1 ELSE 0 END) as pending,
                               AVG(TIMESTAMPDIFF(HOUR, created_at, COALESCE(kyc_verified_at, published_at, created_at))) as avg_review_time
                            FROM legal_documents 
                            WHERE created_by = ?
                            AND MONTH(created_at) = MONTH(CURDATE())";

        $docMetrics = $this->db->fetchOne($docMetricsQuery, [$this->employeeId]);

        // Compliance metrics
        $complianceMetricsQuery = "SELECT 
                                     COUNT(*) as total_tasks,
                                     SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) as completed,
                                     SUM(CASE WHEN status = 'overdue' THEN 1 ELSE 0 END) as overdue
                                  FROM compliance_tasks 
                                  WHERE assigned_to = ?
                                  AND MONTH(due_date) = MONTH(CURDATE())";

        $complianceMetrics = $this->db->fetchOne($complianceMetricsQuery, [$this->employeeId]);

        // Dispute resolution metrics
        $disputeMetricsQuery = "SELECT 
                                  COUNT(*) as total_disputes,
                                  SUM(CASE WHEN status = 'resolved' THEN 1 ELSE 0 END) as resolved,
                                  SUM(CASE WHEN status IN ('open', 'active', 'investigation', 'negotiation') THEN 1 ELSE 0 END) as active,
                                  AVG(TIMESTAMPDIFF(DAY, created_at, resolved_at)) as avg_resolution_time
                               FROM legal_disputes 
                               WHERE assigned_lawyer = ?
                               AND YEAR(created_at) = YEAR(CURDATE())";

        $disputeMetrics = $this->db->fetchOne($disputeMetricsQuery, [$this->employeeId]);

        return [
            'document_metrics' => $docMetrics,
            'compliance_metrics' => $complianceMetrics,
            'dispute_metrics' => $disputeMetrics
        ];
    }

    /**
     * Get recent legal activities
     */
    private function getRecentActivities()
    {
        $query = "SELECT * FROM employee_activities 
                  WHERE employee_id = ?
                  AND created_at >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)
                  ORDER BY created_at DESC
                  LIMIT 10";

        return $this->db->fetchAll($query, [$this->employeeId]);
    }

    /**
     * Get contract status
     */
    private function getContractStatus()
    {
        $query = "SELECT 
                    COUNT(*) as total_contracts,
                    SUM(CASE WHEN status = 'active' THEN 1 ELSE 0 END) as active,
                    SUM(CASE WHEN status = 'expiring_soon' THEN 1 ELSE 0 END) as expiring_soon,
                    SUM(CASE WHEN status = 'expired' THEN 1 ELSE 0 END) as expired
                 FROM contracts 
                 WHERE assigned_to = ? OR assigned_to IS NULL";

        return $this->db->fetchOne($query, [$this->employeeId]);
    }

    /**
     * Review legal document
     */
    public function reviewDocument()
    {
        try {
            $documentId = (int)($_POST['document_id'] ?? 0);
            $reviewData = [
                'status' => $_POST['status'] ?? '',
                'review_notes' => $_POST['review_notes'] ?? '',
            ];

            if ($documentId <= 0 || $reviewData['status'] === '') {
                return ['success' => false, 'message' => 'Document ID and status are required'];
            }

            // Get document details
            $docQuery = "SELECT * FROM legal_documents WHERE id = ? AND created_by = ?";
            $document = $this->db->fetchOne($docQuery, [$documentId, $this->employeeId]);

            if (!$document) {
                throw new Exception("Document not found or not assigned to you");
            }

            // Update document status
            $query = "UPDATE legal_documents 
                      SET status = ?, 
                          notes = CONCAT_WS('\n', NULLIF(notes, ''), ?),
                          updated_by = ?
                      WHERE id = ?";

            $this->db->execute($query, [
                $reviewData['status'],
                trim('Review: ' . ($reviewData['review_notes'] ?? '')),
                $this->employeeId,
                $documentId
            ]);

            // Log activity
            $this->logLegalActivity(
                'document_reviewed',
                "Document '{$document['title']}' reviewed with status: {$reviewData['status']}",
                $documentId
            );

            // Notify submitter
            $this->notifyDocumentReviewed($document['created_by'], $document, $reviewData);

            return [
                'success' => true,
                'message' => "Document reviewed successfully"
            ];
        } catch (\Throwable $e) {
            return [
                'success' => false,
                'message' => $e->getMessage()
            ];
        }
    }

    /**
     * Update compliance task
     */
    public function updateComplianceTask()
    {
        try {
            $taskId = (int)($_POST['task_id'] ?? 0);
            $taskData = [
                'status' => $_POST['status'] ?? '',
                'completion_notes' => $_POST['completion_notes'] ?? '',
            ];

            if ($taskId <= 0 || $taskData['status'] === '') {
                return ['success' => false, 'message' => 'Task ID and status are required'];
            }

            // Get task details
            $taskQuery = "SELECT * FROM compliance_tasks WHERE id = ?";
            $task = $this->db->fetchOne($taskQuery, [$taskId]);

            if (!$task) {
                throw new Exception("Compliance task not found");
            }

            // Update task
            $query = "UPDATE compliance_tasks 
                      SET status = ?, completion_notes = ?, completed_at = NOW(),
                          completed_by = ?
                      WHERE id = ?";

            $this->db->execute($query, [
                $taskData['status'],
                $taskData['completion_notes'] ?? '',
                $this->employeeId,
                $taskId
            ]);

            // Log activity
            $this->logLegalActivity(
                'compliance_updated',
                "Compliance task '{$task['title']}' updated to status: {$taskData['status']}",
                $taskId
            );

            // Notify responsible person
            if ($task['responsible_person']) {
                $this->notifyComplianceUpdated($task['responsible_person'], $task, $taskData);
            }

            return [
                'success' => true,
                'message' => "Compliance task updated successfully"
            ];
        } catch (\Throwable $e) {
            return [
                'success' => false,
                'message' => $e->getMessage()
            ];
        }
    }

    /**
     * Handle legal dispute
     */
    public function handleDispute()
    {
        try {
            $disputeId = (int)($_POST['dispute_id'] ?? 0);
            $actionData = [
                'status' => $_POST['status'] ?? '',
                'action_taken' => $_POST['action_taken'] ?? '',
                'next_action_date' => ($_POST['next_action_date'] ?? '') !== '' ? $_POST['next_action_date'] : null,
            ];

            if ($disputeId <= 0 || $actionData['status'] === '') {
                return ['success' => false, 'message' => 'Dispute ID and status are required'];
            }

            // Get dispute details
            $disputeQuery = "SELECT * FROM legal_disputes WHERE id = ?";
            $dispute = $this->db->fetchOne($disputeQuery, [$disputeId]);

            if (!$dispute) {
                throw new Exception("Dispute not found");
            }

            // Update dispute
            $query = "UPDATE legal_disputes 
                      SET status = ?, action_taken = ?, next_action_date = ?,
                          updated_by = ?, updated_at = NOW()
                      WHERE id = ?";

            $this->db->execute($query, [
                $actionData['status'],
                $actionData['action_taken'] ?? '',
                $actionData['next_action_date'] ?? null,
                $this->employeeId,
                $disputeId
            ]);

            // Add to dispute timeline
            $this->addToDisputeTimeline($disputeId, $actionData);

            // Log activity
            $this->logLegalActivity(
                'dispute_handled',
                "Dispute '{$dispute['title']}' action taken: {$actionData['status']}",
                $disputeId
            );

            // Notify client
            $this->notifyDisputeUpdate($dispute['client_id'], $dispute, $actionData);

            return [
                'success' => true,
                'message' => "Dispute updated successfully"
            ];
        } catch (\Throwable $e) {
            return [
                'success' => false,
                'message' => $e->getMessage()
            ];
        }
    }

    /**
     * Create legal document template
     */
    public function createDocumentTemplate()
    {
        try {
            $templateData = [
                'title' => trim($_POST['title'] ?? ''),
                'category' => $_POST['category'] ?? 'general',
                'content' => $_POST['content'] ?? '',
                'variables' => [],
            ];
            if (!empty($_POST['variables'])) {
                $decoded = json_decode($_POST['variables'], true);
                if (is_array($decoded)) {
                    $templateData['variables'] = $decoded;
                }
            }

            if ($templateData['title'] === '' || $templateData['content'] === '') {
                return ['success' => false, 'message' => 'Title and content are required'];
            }

            // Resolve category name/slug to legal_document_categories.id (nullable FK)
            $categoryId = null;
            if ($templateData['category'] !== '') {
                $catStmt = $this->db->prepare(
                    "SELECT id FROM legal_document_categories
                     WHERE slug = ? OR name = ? LIMIT 1"
                );
                $catStmt->execute([$templateData['category'], $templateData['category']]);
                $categoryId = $catStmt->fetchColumn();
                $categoryId = $categoryId !== false ? (int)$categoryId : null;
            }

            $query = "INSERT INTO legal_document_templates (
                        name, category_id, content, merge_fields,
                        created_by, created_at, status
                    ) VALUES (?, ?, ?, ?, ?, NOW(), 'active')";

            $this->db->execute($query, [
                $templateData['title'],
                $categoryId,
                $templateData['content'],
                json_encode($templateData['variables']),
                $this->employeeId
            ]);

            $templateId = $this->db->lastInsertId();

            // Log activity
            $this->logLegalActivity(
                'template_created',
                "Legal document template '{$templateData['title']}' created",
                $templateId
            );

            return [
                'success' => true,
                'template_id' => $templateId,
                'message' => "Document template created successfully"
            ];
        } catch (\Throwable $e) {
            return [
                'success' => false,
                'message' => $e->getMessage()
            ];
        }
    }

    /**
     * Generate legal report
     */
    public function generateLegalReport()
    {
        try {
            $reportType = $_POST['report_type'] ?? $_GET['type'] ?? '';
            $filters = array_merge($_GET, $_POST);
            unset($filters['csrf_token'], $filters['report_type']);

            switch ($reportType) {
                case 'compliance_status':
                    return $this->generateComplianceReport($filters);
                case 'dispute_summary':
                    return $this->generateDisputeReport($filters);
                case 'document_review':
                    return $this->generateDocumentReport($filters);
                case 'contract_expiration':
                    return $this->generateContractReport($filters);
                default:
                    throw new Exception("Invalid report type");
            }
        } catch (\Throwable $e) {
            return [
                'success' => false,
                'message' => $e->getMessage()
            ];
        }
    }

    /**
     * Generate compliance report
     */
    private function generateComplianceReport($filters)
    {
        $whereClause = "1=1";
        $params = [];

        if (!empty($filters['department'])) {
            $whereClause .= " AND ct.department_id = ?";
            $params[] = $filters['department'];
        }

        if (!empty($filters['date_from'])) {
            $whereClause .= " AND ct.due_date >= ?";
            $params[] = $filters['date_from'];
        }

        if (!empty($filters['date_to'])) {
            $whereClause .= " AND ct.due_date <= ?";
            $params[] = $filters['date_to'];
        }

        $query = "SELECT 
                    ct.title,
                    ct.due_date,
                    ct.status,
                    d.name as department_name,
                    e.name as responsible_person,
                    TIMESTAMPDIFF(DAY, CURDATE(), ct.due_date) as days_until_due
                 FROM compliance_tasks ct
                 LEFT JOIN departments d ON ct.department_id = d.id
                 LEFT JOIN users e ON ct.responsible_person = e.id
                 WHERE {$whereClause}
                 ORDER BY ct.due_date ASC";

        $reportData = $this->db->fetchAll($query, $params);

        // Calculate summary statistics
        $summary = [
            'total_tasks' => count($reportData),
            'completed' => count(array_filter($reportData, fn($r) => $r['status'] === 'completed')),
            'pending' => count(array_filter($reportData, fn($r) => $r['status'] === 'pending')),
            'overdue' => count(array_filter($reportData, fn($r) => $r['status'] === 'overdue')),
            'due_this_week' => count(array_filter($reportData, fn($r) => $r['days_until_due'] <= 7 && $r['days_until_due'] >= 0))
        ];

        return [
            'success' => true,
            'report_type' => 'compliance_status',
            'summary' => $summary,
            'data' => $reportData,
            'generated_at' => date('Y-m-d H:i:s')
        ];
    }

    /**
     * Generate dispute report
     */
    private function generateDisputeReport($filters)
    {
        $whereClause = "1=1";
        $params = [];

        if (!empty($filters['status'])) {
            $whereClause .= " AND d.status = ?";
            $params[] = $filters['status'];
        }

        if (!empty($filters['priority'])) {
            $whereClause .= " AND d.priority = ?";
            $params[] = $filters['priority'];
        }

        if (!empty($filters['date_from'])) {
            $whereClause .= " AND d.created_at >= ?";
            $params[] = $filters['date_from'];
        }

        if (!empty($filters['date_to'])) {
            $whereClause .= " AND d.created_at <= ?";
            $params[] = $filters['date_to'];
        }

        $query = "SELECT d.*, c.name as client_name, c.phone as client_phone,
                        e.name as assigned_lawyer,
                        TIMESTAMPDIFF(DAY, d.created_at, CURDATE()) as days_open
                 FROM legal_disputes d
                 LEFT JOIN users c ON d.client_id = c.id
                 LEFT JOIN users e ON d.assigned_to = e.id
                 WHERE {$whereClause}
                 ORDER BY d.created_at DESC";

        $reportData = $this->db->fetchAll($query, $params);

        return [
            'success' => true,
            'report_type' => 'dispute_summary',
            'data' => $reportData,
            'summary' => [
                'total_disputes' => count($reportData),
                'open_disputes' => count(array_filter($reportData, fn($d) => $d['status'] === 'open')),
                'resolved_disputes' => count(array_filter($reportData, fn($d) => $d['status'] === 'resolved')),
                'high_priority' => count(array_filter($reportData, fn($d) => $d['priority'] === 'high')),
                'avg_resolution_time' => count(array_filter($reportData, fn($d) => $d['status'] === 'resolved')) > 0 ?
                    array_sum(array_column(array_filter($reportData, fn($d) => $d['status'] === 'resolved'), 'days_open')) /
                    count(array_filter($reportData, fn($d) => $d['status'] === 'resolved')) : 0
            ],
            'generated_at' => date('Y-m-d H:i:s')
        ];
    }

    /**
     * Generate document report
     */
    private function generateDocumentReport($filters)
    {
        $whereClause = "1=1";
        $params = [];

        if (!empty($filters['status'])) {
            $whereClause .= " AND ld.status = ?";
            $params[] = $filters['status'];
        }

        if (!empty($filters['type'])) {
            $whereClause .= " AND ld.document_type = ?";
            $params[] = $filters['type'];
        }

        $query = "SELECT ld.*, e.name as submitted_by_name,
                        TIMESTAMPDIFF(DAY, ld.created_at, CURDATE()) as days_pending
                 FROM legal_documents ld
                 LEFT JOIN users e ON ld.created_by = e.id
                 WHERE {$whereClause}
                 ORDER BY ld.created_at DESC";

        $reportData = $this->db->fetchAll($query, $params);

        return [
            'success' => true,
            'report_type' => 'document_review',
            'data' => $reportData,
            'summary' => [
                'total_documents' => count($reportData),
                'pending_review' => count(array_filter($reportData, fn($d) => $d['status'] === 'pending')),
                'approved' => count(array_filter($reportData, fn($d) => $d['status'] === 'approved')),
                'rejected' => count(array_filter($reportData, fn($d) => $d['status'] === 'rejected')),
                'avg_review_time' => count(array_filter($reportData, fn($d) => in_array($d['status'], ['approved', 'rejected']))) > 0 ?
                    array_sum(array_column(array_filter($reportData, fn($d) => in_array($d['status'], ['approved', 'rejected'])), 'days_pending')) /
                    count(array_filter($reportData, fn($d) => in_array($d['status'], ['approved', 'rejected']))) : 0
            ],
            'generated_at' => date('Y-m-d H:i:s')
        ];
    }

    /**
     * Generate contract report
     */
    private function generateContractReport($filters)
    {
        $whereClause = "1=1";
        $params = [];

        if (!empty($filters['status'])) {
            $whereClause .= " AND c.status = ?";
            $params[] = $filters['status'];
        }

        if (!empty($filters['type'])) {
            $whereClause .= " AND c.contract_type = ?";
            $params[] = $filters['type'];
        }

        $query = "SELECT c.*, p.title as property_title, cl.name as client_name,
                        CASE WHEN c.expiry_date < CURDATE() THEN 'expired'
                             WHEN c.expiry_date <= DATE_ADD(CURDATE(), INTERVAL 30 DAY) THEN 'expiring_soon'
                             ELSE 'active' END as expiry_status,
                        TIMESTAMPDIFF(DAY, CURDATE(), c.expiry_date) as days_until_expiry
                 FROM contracts c
                 LEFT JOIN properties p ON c.property_id = p.id
                 LEFT JOIN clients cl ON c.client_id = cl.id
                 WHERE {$whereClause}
                 ORDER BY c.expiry_date ASC";

        $reportData = $this->db->fetchAll($query, $params);

        return [
            'success' => true,
            'report_type' => 'contract_expiration',
            'data' => $reportData,
            'summary' => [
                'total_contracts' => count($reportData),
                'active_contracts' => count(array_filter($reportData, fn($c) => $c['expiry_status'] === 'active')),
                'expired_contracts' => count(array_filter($reportData, fn($c) => $c['expiry_status'] === 'expired')),
                'expiring_soon' => count(array_filter($reportData, fn($c) => $c['expiry_status'] === 'expiring_soon')),
                'total_value' => array_sum(array_column($reportData, 'contract_value'))
            ],
            'generated_at' => date('Y-m-d H:i:s')
        ];
    }

    /**
     * Add to dispute timeline
     */
    private function addToDisputeTimeline($disputeId, $actionData)
    {
        // Guarded insert: dispute_timeline.dispute_id FKs legal_disputes, and
        // a stale/forged id used to surface as a raw 1452 500. The EXISTS
        // predicate makes the insert a no-op (logged) instead of an error.
        try {
            $parent = $this->db->fetchOne("SELECT id FROM legal_disputes WHERE id = ? LIMIT 1", [$disputeId]);
            if (!$parent) {
                error_log('[LegalAdvisorController::addToDisputeTimeline] skipped: dispute ' . $disputeId . ' not found');
                return;
            }
            $query = "INSERT INTO dispute_timeline (
                        dispute_id, action, description, performed_by, created_at
                    )
                    SELECT ?, ?, ?, ?, NOW()
                    WHERE EXISTS (SELECT 1 FROM legal_disputes WHERE id = ?)";

            $this->db->execute($query, [
                $disputeId,
                $actionData['status'],
                $actionData['action_taken'] ?? '',
                $this->employeeId,
                $disputeId
            ]);
        } catch (\Throwable $e) {
            error_log('[LegalAdvisorController::addToDisputeTimeline] ' . $e->getMessage());
        }
    }

    /**
     * Notify document reviewed
     */
    private function notifyDocumentReviewed($submittedBy, $document, $reviewData)
    {
        $message = "Document '{$document['title']}' has been reviewed. Status: {$reviewData['status']}";
        $this->createNotification($submittedBy, 'document_reviewed', $message, $document['id']);
    }

    /**
     * Notify compliance updated
     */
    private function notifyComplianceUpdated($responsiblePerson, $task, $taskData)
    {
        $message = "Compliance task '{$task['title']}' updated. Status: {$taskData['status']}";
        $this->createNotification($responsiblePerson, 'compliance_updated', $message, $task['id']);
    }

    /**
     * Notify dispute update
     */
    private function notifyDisputeUpdate($clientId, $dispute, $actionData)
    {
        $message = "Dispute '{$dispute['title']}' update. Status: {$actionData['status']}";
        $this->createNotification($clientId, 'dispute_update', $message, $dispute['id']);
    }

    /**
     * Create notification
     */
    private function createNotification($recipientId, $type, $message, $relatedId = null)
    {
        $query = "INSERT INTO notifications (
                    user_id, type, title, message, related_id, is_read, created_at
                ) VALUES (?, ?, ?, ?, ?, 0, NOW())";

        $this->db->execute($query, [$recipientId, $type, ucfirst(str_replace('_', ' ', $type)), $message, $relatedId]);
    }

    /**
     * Log legal activity
     */
    private function logLegalActivity($activityType, $description, $relatedId = null)
    {
        $query = "INSERT INTO employee_activities (
                    employee_id, activity_type, description, metadata, created_at
                ) VALUES (?, ?, ?, ?, NOW())";

        $this->db->execute($query, [
            $this->employeeId,
            $activityType,
            $description,
            json_encode(['related_id' => $relatedId])
        ]);
    }

    /**
     * Get pending deed executions for quick action hub
     */
    private function getPendingDeedExecutions()
    {
        try {
            // Pending registry milestones that need document upload
            $query = "
                SELECT 
                    brm.id as milestone_id,
                    brm.booking_id,
                    brm.stage_name,
                    brm.stage_key,
                    brm.status as milestone_status,
                    brm.completed_date,
                    brm.document_path as milestone_document,
                    b.booking_number,
                    b.customer_id,
                    c.name as customer_name,
                    c.phone as customer_phone,
                    c.email as customer_email,
                    p.plot_number,
                    p.block,
                    col.name as colony_name,
                    rd.id as registry_doc_id,
                    rd.document_type as registry_doc_type,
                    rd.document_number as registry_doc_number,
                    rd.status as registry_doc_status
                FROM booking_registry_milestones brm
                INNER JOIN bookings b ON brm.booking_id = b.id
                INNER JOIN users c ON b.customer_id = c.id
                INNER JOIN plots p ON b.plot_id = p.id
                INNER JOIN colonies col ON p.colony_id = col.id
                LEFT JOIN registry_documents rd ON rd.booking_id = b.id
                WHERE brm.status IN ('pending', 'in_progress')
                AND brm.stage_key IN ('registry', 'deed_execution', 'possession')
                AND (rd.id IS NULL OR rd.status NOT IN ('verified', 'approved'))
                ORDER BY brm.created_at ASC
                LIMIT 20";

            return $this->db->fetchAll($query);
        } catch (\Throwable $e) {
            error_log("getPendingDeedExecutions Error: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Get stamp paper verification tasks
     */
    private function getStampPaperVerification()
    {
        try {
            // Check stamp duty payments that need verification
            $query = "
                SELECT 
                    sdc.id as calc_id,
                    sdc.booking_id,
                    b.booking_number,
                    b.customer_id,
                    c.name as customer_name,
                    c.phone as customer_phone,
                    sdc.stamp_duty_amount,
                    sdc.registration_fee_amount,
                    sdc.total_amount,
                    sdc.status as calc_status,
                    sdc.created_at as calc_created
                FROM stamp_duty_calculations sdc
                INNER JOIN bookings b ON sdc.booking_id = b.id
                INNER JOIN users c ON b.customer_id = c.id
                WHERE sdc.status = 'pending_verification'
                ORDER BY sdc.created_at ASC
                LIMIT 20";

            return $this->db->fetchAll($query);
        } catch (\Throwable $e) {
            error_log("getStampPaperVerification Error: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Get customer cancellation settlements
     */
    private function getCancellationSettlements()
    {
        try {
            // Get pending refunds/cancellations that need legal review
            $query = "
                SELECT 
                    br.id as refund_id,
                    br.booking_id,
                    b.booking_number,
                    b.customer_id,
                    c.name as customer_name,
                    c.phone as customer_phone,
                    c.email as customer_email,
                    br.refund_amount,
                    br.cancellation_charge,
                    br.deduction_reason,
                    br.refund_mode,
                    br.status as refund_status,
                    br.created_at as refund_created,
                    br.approved_by,
                    br.processed_by
                FROM booking_refunds br
                INNER JOIN bookings b ON br.booking_id = b.id
                INNER JOIN users c ON b.customer_id = c.id
                WHERE br.status IN ('pending', 'approved')
                AND (br.processed_by IS NULL OR br.processed_by = 0)
                ORDER BY br.created_at ASC
                LIMIT 20";

            return $this->db->fetchAll($query);
        } catch (\Throwable $e) {
            error_log("getCancellationSettlements Error: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Get quick action hub summary counts
     */
    private function getQuickActionHubCounts()
    {
        $pendingDeeds = count($this->getPendingDeedExecutions());
        $pendingStamps = count($this->getStampPaperVerification());
        $pendingCancellations = count($this->getCancellationSettlements());

        return [
            'pending_deeds' => $pendingDeeds,
            'pending_stamps' => $pendingStamps,
            'pending_cancellations' => $pendingCancellations,
            'total_pending' => $pendingDeeds + $pendingStamps + $pendingCancellations
        ];
    }

    /**
     * Get quick action hub data for dashboard
     */
    public function getQuickActionHub()
    {
        try {
            $pendingDeeds = $this->getPendingDeedExecutions();
            $pendingStamps = $this->getStampPaperVerification();
            $pendingCancellations = $this->getCancellationSettlements();
            $counts = $this->getQuickActionHubCounts();

            return $this->jsonResponse([
                'success' => true,
                'counts' => $counts,
                'pending_deeds' => $pendingDeeds,
                'pending_stamps' => $pendingStamps,
                'pending_cancellations' => $pendingCancellations
            ]);
        } catch (\Throwable $e) {
            return $this->jsonError($e->getMessage());
        }
    }

    /**
     * Quick action: verify stamp paper
     */
    public function verifyStampPaper()
    {
        try {
            $calcId = (int)($_POST['calc_id'] ?? 0);
            $verificationData = [
                'status' => $_POST['status'] ?? '',
                'verification_notes' => $_POST['verification_notes'] ?? '',
            ];

            if ($calcId <= 0 || $verificationData['status'] === '') {
                return ['success' => false, 'message' => 'Calculation ID and status are required'];
            }

            $query = "UPDATE stamp_duty_calculations 
                      SET status = ?
                      WHERE id = ?";
            $this->db->execute($query, [
                $verificationData['status'],
                $calcId
            ]);

            // Log activity
            $this->logLegalActivity(
                'stamp_paper_verified',
                "Stamp paper calculation #{$calcId} verified with status: {$verificationData['status']}",
                $calcId
            );

            return [
                'success' => true,
                'message' => "Stamp paper verification updated successfully"
            ];
        } catch (\Throwable $e) {
            return [
                'success' => false,
                'message' => $e->getMessage()
            ];
        }
    }

    /**
     * Quick action: process cancellation settlement
     */
    public function processCancellationSettlement()
    {
        try {
            $refundId = (int)($_POST['refund_id'] ?? 0);
            $settlementData = [
                'status' => $_POST['status'] ?? '',
                'settlement_notes' => $_POST['settlement_notes'] ?? '',
            ];

            if ($refundId <= 0 || $settlementData['status'] === '') {
                return ['success' => false, 'message' => 'Refund ID and status are required'];
            }

            // Get refund details
            $query = "SELECT * FROM booking_refunds WHERE id = ?";
            $refund = $this->db->fetchOne($query, [$refundId]);

            if (!$refund) {
                throw new Exception("Refund/cancellation not found");
            }

            // Update refund status
            $query = "UPDATE booking_refunds 
                      SET status = ?, processed_by = ?, refund_date = NOW()
                      WHERE id = ?";
            $this->db->execute($query, [
                $settlementData['status'],
                $this->employeeId,
                $refundId
            ]);

            // Log activity
            $this->logLegalActivity(
                'cancellation_settled',
                "Cancellation settlement #{$refundId} processed with status: {$settlementData['status']}",
                $refundId
            );

            // Notify customer
            $this->notifyCancellationUpdate($refund['booking_id'], $settlementData);

            return [
                'success' => true,
                'message' => "Cancellation settlement processed successfully"
            ];
        } catch (\Throwable $e) {
            return [
                'success' => false,
                'message' => $e->getMessage()
            ];
        }
    }

    /**
     * Notify cancellation update to customer
     */
    private function notifyCancellationUpdate($bookingId, $settlementData)
    {
        try {
            // Get booking customer
            $query = "SELECT b.customer_id, c.name, c.email, c.phone
                      FROM bookings b
                      INNER JOIN users c ON b.customer_id = c.id
                      WHERE b.id = ?";
            $booking = $this->db->fetchOne($query, [$bookingId]);

            if ($booking) {
                $message = "Your cancellation request has been {$settlementData['status']}. ";
                if (!empty($settlementData['settlement_notes'])) {
                    $message .= "Notes: " . $settlementData['settlement_notes'];
                }
                $this->createNotification($booking['customer_id'], 'cancellation_update', $message, $bookingId);
            }
        } catch (\Throwable $e) {
            error_log("notifyCancellationUpdate Error: " . $e->getMessage());
        }
    }

    /**
     * Get quick action hub summary counts for AJAX
     */
    public function getQuickActionHubCountsAjax()
    {
        $counts = $this->getQuickActionHubCounts();
        return $this->jsonResponse([
            'success' => true,
            'counts' => $counts
        ]);
    }

    /**
     * Handle errors
     */
    private function handleError($message)
    {
        error_log("Legal Advisor Controller Error: " . $message);

        $_SESSION['error'] = "Unable to load legal dashboard. Please try again.";
        header('Location: ' . BASE_URL . '/employee/dashboard');
        exit;
    }
}
