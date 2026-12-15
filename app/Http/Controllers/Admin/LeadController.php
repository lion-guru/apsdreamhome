<?php
/**
 * Lead Management Controller
 * CRM: Leads, Enquiries, Follow-ups
 * Phase 1: Wired to CRMService for audit trail
 * Phase 2: Role-based lead visibility
 */

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Admin\AdminController;

class LeadController extends AdminController
{
    use \App\Traits\TenantAwareTrait;

    private $crm;

    public function __construct() {
        parent::__construct();
        $this->crm = new \App\Services\CRMService();
    }

    private function getCurrentUserId() {
        return (int)($_SESSION['admin_id'] ?? $_SESSION['user_id'] ?? 0);
    }

    private function getCurrentUserRole() {
        return $_SESSION['role'] ?? $_SESSION['admin_role'] ?? 'admin';
    }

    /**
     * All leads list — Phase 2: role-based visibility
     */
    public function index()
    {
        $this->requireAdmin();
        $userId = $this->getCurrentUserId();
        $role = $this->getCurrentUserRole();

        $filters = [
            'search' => $_GET['search'] ?? null,
            'status' => $_GET['status'] ?? null,
            'source' => $_GET['source'] ?? null,
            'assigned_to' => $_GET['assigned_to'] ?? null,
            'priority' => $_GET['priority'] ?? null,
            'date_from' => $_GET['date_from'] ?? null,
            'date_to' => $_GET['date_to'] ?? null,
            'page' => (int)($_GET['page'] ?? 1),
            'per_page' => (int)($_GET['per_page'] ?? 25),
        ];

        $result = $this->crm->getLeads($filters, $userId, $role);

        $stats = $this->crm->getDashboardStats($userId, $role);

        return $this->render('admin/leads/index', [
            'leads' => $result['leads'],
            'total' => $result['total'],
            'page' => $result['page'],
            'per_page' => $result['per_page'],
            'total_pages' => $result['total_pages'],
            'filters' => $filters,
            'stats' => $stats,
        ]);
    }
    
    /**
     * Create new lead
     */
    public function create()
    {
        $this->requireAdmin();
        try {
            $db = \App\Core\Database\Database::getInstance();
            $sources = $db->query("SELECT id, name FROM lead_sources ORDER BY name")->fetchAll(\PDO::FETCH_ASSOC) ?: [];
            $statuses = $db->query("SELECT status_name FROM lead_statuses ORDER BY id")->fetchAll(\PDO::FETCH_ASSOC) ?: [];
            $tid = (int)$this->tenantId();
            $assignees = $db->query(
                "SELECT id, name FROM users WHERE role IN ('employee','admin','manager','associate','agent') AND deleted_at IS NULL" . ($tid > 1 ? " AND tenant_id = ?" : "") . " ORDER BY name",
                $tid > 1 ? [$tid] : []
            )->fetchAll(\PDO::FETCH_ASSOC) ?: [];
            $colonies = $db->query(
                "SELECT id, name FROM colonies WHERE 1=1" . ($tid > 1 ? " AND tenant_id = ?" : "") . " ORDER BY name",
                $tid > 1 ? [$tid] : []
            )->fetchAll(\PDO::FETCH_ASSOC) ?: [];
        } catch (\Throwable $e) {
            $sources = []; $statuses = []; $assignees = []; $colonies = [];
        }
        return $this->render('admin/leads/create', ['sources' => $sources, 'statuses' => $statuses, 'assignees' => $assignees, 'colonies' => $colonies]);
    }
    
    /**
     * Store lead — Phase 1: uses CRMService for audit trail
     */
    public function store()
    {
        $this->requireAdmin();
        $adminId = $this->getCurrentUserId();
        $role = $this->getCurrentUserRole();

        $name = trim($_POST['name'] ?? '');
        if (empty($name)) {
            $this->setFlash('error', 'Lead name is required');
            return $this->redirect('/admin/leads/create');
        }

        $result = $this->crm->createLead([
            'name' => $name,
            'phone' => trim($_POST['phone'] ?? ''),
            'email' => trim($_POST['email'] ?? ''),
            'company' => trim($_POST['company'] ?? ''),
            'source' => trim($_POST['source'] ?? 'manual'),
            'source_id' => !empty($_POST['source_id']) ? (int)$_POST['source_id'] : null,
            'property_interest' => trim($_POST['property_interest'] ?? ''),
            'budget' => !empty($_POST['budget']) ? floatval($_POST['budget']) : 0,
            'budget_range' => trim($_POST['budget_range'] ?? ''),
            'location_preference' => trim($_POST['location_preference'] ?? ''),
            'colony_id' => !empty($_POST['colony_id']) ? (int)$_POST['colony_id'] : null,
            'city' => trim($_POST['lead_city'] ?? $_POST['city'] ?? ''),
            'state' => trim($_POST['lead_state'] ?? $_POST['state'] ?? ((!empty($_POST['lead_state_id'])) ? ((new \App\Services\LocationService())->stateName((int)$_POST['lead_state_id']) ?? '') : '')),
            'pincode' => preg_replace('/\D/', '', $_POST['lead_pincode'] ?? $_POST['pincode'] ?? ''),
            'address' => trim($_POST['lead_address_line'] ?? $_POST['address'] ?? ''),
            'state_id' => !empty($_POST['lead_state_id']) ? (int)$_POST['lead_state_id'] : null,
            'district_id' => !empty($_POST['lead_district_id']) ? (int)$_POST['lead_district_id'] : null,
            'latitude' => (isset($_POST['lead_latitude']) && is_numeric($_POST['lead_latitude'])) ? $_POST['lead_latitude'] : null,
            'longitude' => (isset($_POST['lead_longitude']) && is_numeric($_POST['lead_longitude'])) ? $_POST['lead_longitude'] : null,
            'notes' => trim($_POST['notes'] ?? $_POST['message'] ?? ''),
            'tags' => trim($_POST['tags'] ?? ''),
            'assigned_to' => !empty($_POST['assigned_to']) ? (int)$_POST['assigned_to'] : null,
            'created_by' => $adminId,
            'priority' => trim($_POST['priority'] ?? 'medium'),
            'lead_score' => 0,
            'lead_category' => 'cold',
            'source_type' => trim($_POST['source'] ?? 'manual'),
        ]);

        if ($result['success']) {
            try {
                $automation = new \App\Services\AutomationTriggerService();
                $automation->onLeadCreated($result['lead_id']);
            } catch (\Throwable $e) {
                error_log('LeadController::store automation error: ' . $e->getMessage());
            }

            // Phase 4: Trigger SLA on lead creation
            try {
                $slaTrigger = new \App\Services\SLATriggerService();
                $slaTrigger->onLeadCreated($result['lead_id'], [
                    'lead_score' => 0,
                    'priority' => trim($_POST['priority'] ?? 'medium'),
                    'lead_category' => 'cold',
                ]);
            } catch (\Throwable $e) {
                error_log('LeadController::store SLA trigger error: ' . $e->getMessage());
            }

            // High-budget leads trigger finance/marketing department requests
            try {
                $budget = !empty($_POST['budget']) ? (float)$_POST['budget'] : 0;
                if ($budget >= 1000000) {
                    $reqSvc = new \App\Services\DepartmentRequestService();
                    $leadName = trim($_POST['name'] ?? 'Unknown');
                    $reqSvc->submitRequest([
                        'request_type'      => 'approval',
                        'department_code'   => 'FIN',
                        'title'             => 'High-Budget Lead — Finance Review',
                        'description'       => "High-budget lead (₹" . number_format($budget) . ") created for {$leadName}. Budget exceeds ₹10L. Please review financing options and payment plan.",
                        'priority'          => 'high',
                        'requester_id'      => $adminId,
                        'requester_role'    => $role,
                        'requester_name'    => $_SESSION['admin_name'] ?? 'Admin',
                        'related_entity_type' => 'lead',
                        'related_entity_id'   => $result['lead_id'],
                    ]);
                    $reqSvc->submitRequest([
                        'request_type'      => 'inquiry',
                        'department_code'   => 'MKTG',
                        'title'             => 'High-Budget Lead — Marketing Follow-up',
                        'description'       => "High-budget lead (₹" . number_format($budget) . ") for {$leadName}. Priority follow-up and personalized campaign recommended.",
                        'priority'          => 'high',
                        'requester_id'      => $adminId,
                        'requester_role'    => $role,
                        'requester_name'    => $_SESSION['admin_name'] ?? 'Admin',
                        'related_entity_type' => 'lead',
                        'related_entity_id'   => $result['lead_id'],
                    ]);
                }
            } catch (\Throwable $e) { error_log('LeadController::store department request error: ' . $e->getMessage()); }

            // Auto-assign if no assigned_to was provided — smart skill-based routing first,
            // fall back to legacy round-robin/least-burdened if skill data is insufficient.
            if (empty($_POST['assigned_to']) && !empty($result['lead_id'])) {
                try {
                    $smartSvc = new \App\Services\AI\SmartLeadAssignmentService(\App\Core\Database\Database::getInstance());
                    $smartResult = $smartSvc->assignLead((int)$result['lead_id'], 'smart');
                    if ($smartResult['success'] ?? false) {
                        error_log("LeadController::store smart-assign lead #{$result['lead_id']} to user #{$smartResult['assigned_to']} score={$smartResult['score']}");
                    } else {
                        // Fall back to legacy assignment when skill data is insufficient
                        $legacySvc = new \App\Services\AI\SmartLeadAssignmentService(\App\Core\Database\Database::getInstance());
                        $legacySvc->assignLead((int)$result['lead_id']);
                        error_log("LeadController::store smart-assign skipped (no skill data), used legacy round-robin for lead #{$result['lead_id']}");
                    }
                } catch (\Throwable $e) {
                    error_log('LeadController::store auto-assign error: ' . $e->getMessage());
                }
            }

            // Enroll in drip campaign if email provided
            if (!empty($result['lead_id']) && !empty($_POST['email'])) {
                try {
                    $dripSvc = new \App\Services\Campaign\CampaignService(\App\Core\Database\Database::getInstance());
                    $leadName = trim(($_POST['first_name'] ?? '') . ' ' . ($_POST['last_name'] ?? ''));
                    $dripSvc->autoEnrollNewLeads((int)$result['lead_id'], $_POST['email'], $leadName ?: null);
                } catch (\Throwable $e) {
                    error_log('LeadController::store drip enrollment error: ' . $e->getMessage());
                }
            }

            $this->setFlash('success', 'Lead created successfully (' . ($result['lead_number'] ?? '') . ')');
        } else {
            $this->setFlash('error', 'Failed to create lead: ' . ($result['error'] ?? 'Unknown error'));
        }
        return $this->redirect('/admin/leads');
    }

    /**
     * AJAX: Auto-assign a single lead — POST /admin/leads/{id}/auto-assign
     */
    public function autoAssignSingle($id)
    {
        $this->requireAdmin();
        $id = (int)$id;
        if ($id <= 0) {
            return $this->jsonResponse(['success' => false, 'error' => 'Invalid lead ID'], 400);
        }

        try {
            $assignSvc = new \App\Services\AI\SmartLeadAssignmentService(\App\Core\Database\Database::getInstance());
            $result = $assignSvc->assignLead($id);
            return $this->jsonResponse($result, $result['success'] ? 200 : 404);
        } catch (\Throwable $e) {
            error_log('LeadController::autoAssignSingle error: ' . $e->getMessage());
            return $this->jsonResponse(['success' => false, 'error' => 'Assignment failed'], 500);
        }
    }

    /**
     * AJAX: Auto-assign all unassigned leads — POST /admin/leads/auto-assign
     */
    public function autoAssign()
    {
        $this->requireAdmin();
        $limit = min((int)($_POST['limit'] ?? 50), 200);

        try {
            $assignSvc = new \App\Services\AI\SmartLeadAssignmentService(\App\Core\Database\Database::getInstance());
            $result = $assignSvc->autoAssignBatch($limit);
            return $this->jsonResponse([
                'success' => true,
                'assigned' => $result['assigned'],
                'failed' => $result['failed'],
                'total' => $result['total'],
                'message' => "{$result['assigned']} leads assigned, {$result['failed']} failed out of {$result['total']} unassigned",
            ]);
        } catch (\Throwable $e) {
            error_log('LeadController::autoAssign error: ' . $e->getMessage());
            return $this->jsonResponse(['success' => false, 'error' => 'Batch assignment failed'], 500);
        }
    }
    
    /**
     * View lead — Phase 1: uses CRMService, Phase 2: visibility check, Phase 5: timeline
     */
    public function show($id)
    {
        $this->requireAdmin();
        $adminId = $this->getCurrentUserId();
        $role = $this->getCurrentUserRole();

        $lead = $this->crm->getLeadById((int)$id);
        if (!$lead) {
            $this->setFlash('error', 'Lead not found');
            return $this->redirect('/admin/leads');
        }

        // Phase 2: Visibility check — non-admins can only see own leads
        if (!in_array($role, ['admin', 'super_admin', 'manager'])) {
            if ((int)($lead['assigned_to'] ?? 0) !== $adminId) {
                $this->setFlash('error', 'You do not have permission to view this lead');
                return $this->redirect('/admin/leads');
            }
        }

        $timeline = $this->crm->getLeadTimeline((int)$id, 100);
        $interactions = $this->crm->getLeadInteractions((int)$id, 50);
        $tasks = $this->crm->getLeadTasks((int)$id);
        $deals = $this->crm->getDeals(['lead_id' => (int)$id]);
        $scoreBreakdown = $this->crm->getScoreBreakdown((int)$id);
        $commission = $this->crm->estimateCommission((int)$id);
        $sourceDetails = $this->crm->getLeadSourceDetails((int)$id);
        $assignments = $this->crm->getLeadAssignments((int)$id);

        // Notes
        $notes = [];
        try {
            $db = \App\Core\Database\Database::getInstance()->getConnection();
            list($nsql, $nparams) = $this->tenantWhere();
            $stmt = $db->prepare("SELECT n.*, u.name as created_by_name FROM lead_notes n LEFT JOIN users u ON n.created_by = u.id WHERE n.lead_id = ?" . $nsql . " ORDER BY n.created_at DESC LIMIT 50");
            $stmt->execute([(int)$id, ...$nparams]);
            $notes = $stmt->fetchAll(\PDO::FETCH_ASSOC) ?: [];
        } catch (\Throwable $e) { error_log("LeadController::show notes query failed: " . $e->getMessage()); }

        // AI advisory (pure compute / cache-read — NEVER writes on GET).
        // Churn risk renders from the recomputable cache (lead_churn_predictions);
        // visitor can POST /admin/leads/{id}/score-churn to refresh just this lead.
        $churnPrediction = null;
        try {
            $churnPrediction = $this->db->fetchOne(
                "SELECT risk_level, risk_score, churn_probability, next_action, predicted_at
                 FROM lead_churn_predictions WHERE lead_id = ? LIMIT 1",
                [(int)$id]
            ) ?: null;
        } catch (\Throwable $e) { error_log("LeadController::show churn cache read failed: " . $e->getMessage()); }

        // Best-fit associate recommendation (pure compute — never assigns)
        $assignRecommendations = [];
        try {
            $recSvc = new \App\Services\AI\SmartLeadAssignmentService(\App\Core\Database\Database::getInstance());
            $rec = $recSvc->recommendForLead((int)$id, 3);
            if (($rec['success'] ?? false) && !empty($rec['recommendations'])) {
                $assignRecommendations = $rec['recommendations'];
            }
        } catch (\Throwable $e) { error_log("LeadController::show assign recommendations failed: " . $e->getMessage()); }

        // Department handoff stage (read-only trail read; POST advances it).
        $handoffStage = null;
        $handoffNext = null;
        try {
            $handoffSvc = new \App\Services\DepartmentHandoffService(\App\Core\Database\Database::getInstance());
            $handoffStage = $handoffSvc->currentStage((int)$id, (int)$this->tenantId());
            $handoffNext = $handoffSvc->nextStage($handoffStage);
        } catch (\Throwable $e) { error_log("LeadController::show handoff state failed: " . $e->getMessage()); }

        // Available agents for reassignment
        $agents = [];
        try {
            $db = \App\Core\Database\Database::getInstance()->getConnection();
            $tid = (int)$this->tenantId();
            $tidParam = $tid > 1 ? [$tid] : [];
            $agents = $db->query("SELECT id, name FROM users WHERE role IN ('associate','employee','agent') AND deleted_at IS NULL" . ($tid > 1 ? " AND tenant_id = ?" : "") . " ORDER BY name", $tidParam)->fetchAll(\PDO::FETCH_ASSOC) ?: [];
        } catch (\Throwable $e) { error_log("LeadController::show agents query failed: " . $e->getMessage()); }

        return $this->render('admin/leads/show', [
            'lead' => $lead,
            'timeline' => $timeline,
            'interactions' => $interactions,
            'tasks' => $tasks,
            'deals' => $deals,
            'score_breakdown' => $scoreBreakdown,
            'commission' => $commission,
            'source_details' => $sourceDetails,
            'assignments' => $assignments,
            'notes' => $notes,
            'agents' => $agents,
            'churn_prediction' => $churnPrediction,
            'assign_recommendations' => $assignRecommendations,
            'handoff_stage' => $handoffStage,
            'handoff_next' => $handoffNext,
            'handoff_stages' => \App\Services\DepartmentHandoffService::STAGES,
            'page_title' => 'Lead: ' . ($lead['name'] ?? ''),
        ]);
    }

    /**
     * POST /admin/leads/{id}/score-churn - re-score a single lead's churn risk.
     * Writes ONE upsert into the recomputable cache (lead_churn_predictions);
     * never assigns, never changes lead data. requireAdmin + CSRF.
     */
    public function scoreChurn($id)
    {
        $this->requireAdmin();
        $this->validateCsrfOrFail();

        try {
            $svc = new \App\Services\AI\LeadChurnPredictionService();
            $result = $svc->predict((int)$id);
            if (($result['success'] ?? false)) {
                $this->setFlash('success', 'Churn risk scored: ' . ($result['risk_level'] ?? '?') . ' (' . (int)($result['risk_score'] ?? 0) . '/100)');
            } else {
                $this->setFlash('error', 'Churn scoring failed: ' . ($result['error'] ?? 'unknown'));
            }
        } catch (\Throwable $e) {
            error_log("LeadController::scoreChurn: " . $e->getMessage());
            $this->setFlash('error', 'Churn scoring failed - see error log.');
        }
        $this->redirect('/admin/leads/' . (int)$id);
    }

    /**
     * POST /admin/leads/{id}/handoff - advance one department stage.
     * Writes ONE department_handoffs trail row + lead_activities note.
     * Notifications are dry-run (recorded in the note, never sent).
     */
    public function handoffLead($id)
    {
        $this->requireAdmin();
        $this->validateCsrfOrFail();

        try {
            $svc = new \App\Services\DepartmentHandoffService(\App\Core\Database\Database::getInstance());
            $adminId = (int) ($_SESSION['admin_id'] ?? $_SESSION['user_id'] ?? 0);
            $result = $svc->advance((int)$id, $adminId, (int)$this->tenantId(), trim((string)($_POST['note'] ?? '')));
            if (($result['success'] ?? false)) {
                $this->setFlash('success', 'Handoff advanced: ' . ($result['from'] ?? '?') . ' -> ' . ($result['to'] ?? '?') . ' (dry-run notification)');
            } else {
                $this->setFlash('error', 'Handoff failed: ' . ($result['error'] ?? 'unknown'));
            }
        } catch (\Throwable $e) {
            error_log("LeadController::handoffLead: " . $e->getMessage());
            $this->setFlash('error', 'Handoff failed - see error log.');
        }
        $this->redirect('/admin/leads/' . (int)$id);
    }

    /**
     * Lead sources
     */
    public function sources()
    {
        $this->requireAdmin();
        try {
            $db = \App\Core\Database\Database::getInstance()->getConnection();
            $tid = (int)$this->tenantId();
            $tidSql = $tid > 1 ? " AND tenant_id = ?" : "";
            $tidParam = $tid > 1 ? [$tid] : [];
            
            // Source distribution
            $stmt = $db->query("SELECT source, COUNT(*) as count FROM leads WHERE 1=1$tidSql GROUP BY source ORDER BY count DESC", $tidParam);
            $sourceRows = $stmt->fetchAll(\PDO::FETCH_ASSOC);
            
            // For each source, get monthly and conversion
            $sourceData = [];
            foreach ($sourceRows as $row) {
                $src = $row['source'];
                $mStmt = $db->prepare("SELECT COUNT(*) as cnt FROM leads WHERE source = ? AND MONTH(created_at) = MONTH(CURDATE()) AND YEAR(created_at) = YEAR(CURDATE())$tidSql");
                $mStmt->execute(array_merge([$src], $tidParam));
                $monthly = (int)$mStmt->fetch(\PDO::FETCH_ASSOC)['cnt'];
                
                $cStmt = $db->prepare("SELECT COUNT(*) as total, SUM(CASE WHEN status IN ('converted','closed') THEN 1 ELSE 0 END) as converted FROM leads WHERE source = ?$tidSql");
                $cStmt->execute(array_merge([$src], $tidParam));
                $cData = $cStmt->fetch(\PDO::FETCH_ASSOC);
                $convPct = $cData['total'] > 0 ? round(($cData['converted'] / $cData['total']) * 100, 1) : 0;
                
                $sourceData[] = [
                    'source' => $src,
                    'count' => (int)$row['count'],
                    'monthly' => $monthly,
                    'conversion_pct' => $convPct,
                ];
            }
            
            // Monthly trend (last 6 months)
            $trendStmt = $db->query("SELECT DATE_FORMAT(created_at, '%Y-%m') as month, COUNT(*) as count FROM leads WHERE created_at >= DATE_SUB(CURDATE(), INTERVAL 6 MONTH)$tidSql GROUP BY month ORDER BY month ASC");
            $monthlyTrend = $trendStmt->fetchAll(\PDO::FETCH_ASSOC);
            
            $totalStmt = $db->query("SELECT COUNT(*) as total FROM leads WHERE 1=1$tidSql");
            $totalLeads = (int)$totalStmt->fetch(\PDO::FETCH_ASSOC)['total'];
            
            $monthTotalStmt = $db->query("SELECT COUNT(*) as cnt FROM leads WHERE MONTH(created_at) = MONTH(CURDATE()) AND YEAR(created_at) = YEAR(CURDATE())$tidSql");
            $monthlyLeads = (int)$monthTotalStmt->fetch(\PDO::FETCH_ASSOC)['cnt'];
            
        } catch (\Throwable $e) {
            $sourceData = [];
            $monthlyTrend = [];
            $totalLeads = 0;
            $monthlyLeads = 0;
        }
        
        $this->render('admin/leads/sources', [
            'page_title' => 'Lead Source Analytics',
            'sourceData' => $sourceData,
            'monthlyTrend' => $monthlyTrend,
            'totalLeads' => $totalLeads,
            'monthlyLeads' => $monthlyLeads,
        ]);
    }
    
    public function status()
    {
        $this->requireAdmin();
        try {
            $db = \App\Core\Database\Database::getInstance()->getConnection();
            $tid = (int)$this->tenantId();
            $tidSql = $tid > 1 ? " AND tenant_id = ?" : "";
            $tidParam = $tid > 1 ? [$tid] : [];
            $statuses = $db->query("SELECT status, COUNT(*) as cnt FROM leads WHERE deleted_at IS NULL$tidSql GROUP BY status ORDER BY cnt DESC", $tidParam)->fetchAll(\PDO::FETCH_ASSOC) ?: [];
            $total = (int)$db->query("SELECT COUNT(*) FROM leads WHERE deleted_at IS NULL$tidSql", $tidParam)->fetchColumn();
            $by_source = $db->query("SELECT source, status, COUNT(*) as cnt FROM leads WHERE deleted_at IS NULL$tidSql GROUP BY source, status ORDER BY source, cnt DESC", $tidParam)->fetchAll(\PDO::FETCH_ASSOC) ?: [];
        } catch (\Throwable $e) {
            $statuses = []; $total = 0; $by_source = [];
        }
        return $this->render('admin/leads/status', ['statuses' => $statuses, 'total' => $total, 'by_source' => $by_source]);
    }

    public function followups()
    {
        $this->requireAdmin();
        try {
            $db = \App\Core\Database\Database::getInstance()->getConnection();
            $tid = (int)$this->tenantId();
            $tidSql = $tid > 1 ? " AND l.tenant_id = ?" : "";
            $tidParam = $tid > 1 ? [$tid] : [];
            $pending = $db->query("SELECT l.*, u.name as assignee_name FROM leads l LEFT JOIN users u ON l.assigned_to=u.id WHERE l.next_activity_date IS NOT NULL AND l.next_activity_date <= DATE_ADD(CURDATE(), INTERVAL 7 DAY) AND l.status NOT IN ('converted','closed','dead') AND l.deleted_at IS NULL$tidSql ORDER BY l.next_activity_date ASC", $tidParam)->fetchAll(\PDO::FETCH_ASSOC) ?: [];
            $recent = $db->query("SELECT la.*, l.name as lead_name FROM lead_activities la LEFT JOIN leads l ON la.lead_id=l.id WHERE l.id IS NULL OR l.deleted_at IS NULL" . ($tid > 1 ? " AND l.tenant_id = ?" : "") . " ORDER BY la.activity_date DESC LIMIT 30", $tidParam)->fetchAll(\PDO::FETCH_ASSOC) ?: [];
        } catch (\Throwable $e) {
            $pending = []; $recent = [];
        }
        return $this->render('admin/leads/followups', ['pending' => $pending, 'recent' => $recent]);
    }

    public function scoring()
    {
        $this->requireAdmin();
        try {
            $db = \App\Core\Database\Database::getInstance()->getConnection();
            $tid = (int)$this->tenantId();
            $tidSql = $tid > 1 ? " AND l.tenant_id = ?" : "";
            $tidParam = $tid > 1 ? [$tid] : [];
            $scored = $db->query("SELECT l.*, u.name as assignee_name FROM leads l LEFT JOIN users u ON l.assigned_to=u.id WHERE l.deleted_at IS NULL$tidSql ORDER BY l.lead_score DESC LIMIT 50", $tidParam)->fetchAll(\PDO::FETCH_ASSOC) ?: [];
        } catch (\Throwable $e) {
            $scored = [];
        }
        return $this->render('admin/leads/scoring', ['scored' => $scored]);
    }

    public function bulk()
    {
        $this->requireAdmin();
        try {
            $db = \App\Core\Database\Database::getInstance()->getConnection();
            $tid = (int)$this->tenantId();
            $tidSql = $tid > 1 ? " AND l.tenant_id = ?" : "";
            $tidParam = $tid > 1 ? [$tid] : [];
            $leads = $db->query("SELECT l.*, u.name as assignee_name FROM leads l LEFT JOIN users u ON l.assigned_to=u.id WHERE l.deleted_at IS NULL$tidSql ORDER BY l.created_at DESC LIMIT 100", $tidParam)->fetchAll(\PDO::FETCH_ASSOC) ?: [];
        } catch (\Throwable $e) {
            $leads = [];
        }
        return $this->render('admin/leads/bulk', ['leads' => $leads]);
    }

    public function import()
    {
        $this->requireAdmin();
        return $this->render('admin/leads/import', []);
    }

    public function analysis()
    {
        $this->requireAdmin();
        try {
            $db = \App\Core\Database\Database::getInstance()->getConnection();
            $tid = (int)$this->tenantId();
            $tidSql = $tid > 1 ? " AND tenant_id = ?" : "";
            $tidParam = $tid > 1 ? [$tid] : [];
            $total = (int)$db->query("SELECT COUNT(*) FROM leads WHERE deleted_at IS NULL$tidSql", $tidParam)->fetchColumn();
            $converted = (int)$db->query("SELECT COUNT(*) FROM leads WHERE status='converted' AND deleted_at IS NULL$tidSql", $tidParam)->fetchColumn();
            $conv_rate = $total > 0 ? round(($converted / $total) * 100, 1) : 0;
            $by_source = $db->query("SELECT source, COUNT(*) as total, SUM(CASE WHEN status='converted' THEN 1 ELSE 0 END) as converted FROM leads WHERE deleted_at IS NULL$tidSql GROUP BY source ORDER BY total DESC", $tidParam)->fetchAll(\PDO::FETCH_ASSOC) ?: [];
            $monthly = $db->query("SELECT DATE_FORMAT(created_at, '%Y-%m') as month, COUNT(*) as total, SUM(CASE WHEN status='converted' THEN 1 ELSE 0 END) as converted FROM leads WHERE created_at >= DATE_SUB(CURDATE(), INTERVAL 6 MONTH) AND deleted_at IS NULL$tidSql GROUP BY month ORDER BY month ASC", $tidParam)->fetchAll(\PDO::FETCH_ASSOC) ?: [];
            $by_city = $db->query("SELECT city, COUNT(*) as cnt FROM leads WHERE city IS NOT NULL AND city != '' AND deleted_at IS NULL$tidSql GROUP BY city ORDER BY cnt DESC LIMIT 10", $tidParam)->fetchAll(\PDO::FETCH_ASSOC) ?: [];
        } catch (\Throwable $e) {
            $total = 0; $converted = 0; $conv_rate = 0; $by_source = []; $monthly = []; $by_city = [];
        }
        return $this->render('admin/leads/analysis', [
            'total' => $total, 'converted' => $converted, 'conv_rate' => $conv_rate,
            'by_source' => $by_source, 'monthly' => $monthly, 'by_city' => $by_city,
        ]);
    }

    public function getDocuments($id)
    {
        $this->requireAdmin();
        try {
            $db = \App\Core\Database\Database::getInstance()->getConnection();
            $tid = (int)$this->tenantId();
            $tidSql = $tid > 1 ? ' AND tenant_id = ?' : '';
            $lead = $db->prepare("SELECT * FROM leads WHERE id = ?$tidSql");
            $lead->execute(array_merge([$id], $tid > 1 ? [$tid] : []));
            $lead = $lead->fetch(\PDO::FETCH_ASSOC);
            list($nsql, $nparams) = $this->tenantWhere();
            $notesStmt = $db->prepare("SELECT * FROM lead_notes WHERE lead_id = ?" . $nsql . " ORDER BY created_at DESC");
            $notesStmt->execute([$id, ...$nparams]);
            $notes = $notesStmt->fetchAll(\PDO::FETCH_ASSOC) ?: [];
            list($asql, $aparams) = $this->tenantWhere();
            $activities = $db->prepare("SELECT * FROM lead_activities WHERE lead_id=?" . $asql . " ORDER BY activity_date DESC LIMIT 20");
            $activities->execute([$id, ...$aparams]);
            $activities = $activities->fetchAll(\PDO::FETCH_ASSOC) ?: [];
        } catch (\Throwable $e) {
            $lead = null; $notes = []; $activities = [];
        }
        return $this->render('admin/leads/documents', ['lead_id' => $id, 'lead' => $lead, 'notes' => $notes, 'activities' => $activities]);
    }

    public function edit($id)
    {
        $this->requireAdmin();
        $lead = $this->crm->getLeadById((int)$id);
        if (!$lead) {
            $this->setFlash('error', 'Lead not found');
            return $this->redirect('/admin/leads');
        }
        $assignees = [];
        $colonies = [];
        $sources = [];
        try {
            $db = \App\Core\Database\Database::getInstance()->getConnection();
            $tid = (int)$this->tenantId();
            $tidParam = $tid > 1 ? [$tid] : [];
            $assignees = $db->query("SELECT id, name FROM users WHERE role IN ('employee','admin','manager','associate','agent') AND deleted_at IS NULL" . ($tid > 1 ? " AND tenant_id = ?" : "") . " ORDER BY name", $tidParam)->fetchAll(\PDO::FETCH_ASSOC) ?: [];
            $colonies = $db->query("SELECT id, name FROM colonies WHERE 1=1" . ($tid > 1 ? " AND tenant_id = ?" : "") . " ORDER BY name", $tidParam)->fetchAll(\PDO::FETCH_ASSOC) ?: [];
            $sources = $db->query("SELECT id, name FROM lead_sources ORDER BY name")->fetchAll(\PDO::FETCH_ASSOC) ?: [];
        } catch (\Throwable $e) { error_log("LeadController::edit assignees query failed: " . $e->getMessage()); }
        // Legacy leads carry only the string `source` (source_id NULL) — the
        // edit select keys off source_id, so preselect by normalized name
        // match instead of silently showing the placeholder.
        if (empty($lead['source_id']) && !empty($lead['source']) && !empty($sources)) {
            $slug = static fn($v) => strtolower(str_replace(' ', '_', trim(preg_replace('/[^a-zA-Z0-9 ]+/', '', (string)$v))));
            $want = $slug($lead['source']);
            foreach ($sources as $s) {
                if ($slug($s['name'] ?? '') === $want) {
                    $lead['source_id'] = $s['id'];
                    break;
                }
            }
        }
        return $this->render('admin/leads/edit', ['lead' => $lead, 'assignees' => $assignees, 'colonies' => $colonies, 'sources' => $sources]);
    }

    /**
     * Update lead — Phase 1: uses CRMService for audit trail
     */
    public function update($id)
    {
        $this->requireAdmin();
        $adminId = $this->getCurrentUserId();
        $role = $this->getCurrentUserRole();

        $lead = $this->crm->getLeadById((int)$id);
        if (!$lead) {
            $this->setFlash('error', 'Lead not found');
            return $this->redirect('/admin/leads');
        }

        // Phase 2: Visibility check
        if (!in_array($role, ['admin', 'super_admin', 'manager'])) {
            if ((int)($lead['assigned_to'] ?? 0) !== $adminId) {
                $this->setFlash('error', 'You do not have permission to edit this lead');
                return $this->redirect('/admin/leads');
            }
        }

        $result = $this->crm->updateLead((int)$id, [
            'name' => trim($_POST['name'] ?? $lead['name']),
            'phone' => trim($_POST['phone'] ?? $lead['phone']),
            'email' => trim($_POST['email'] ?? $lead['email']),
            'company' => trim($_POST['company'] ?? $lead['company']),
            'source' => trim($_POST['source'] ?? $lead['source']),
            'property_interest' => trim($_POST['property_interest'] ?? $lead['property_interest']),
            'budget' => isset($_POST['budget']) ? floatval($_POST['budget']) : $lead['budget'],
            'location_preference' => trim($_POST['location_preference'] ?? $lead['location_preference']),
            'source_id' => array_key_exists('source_id', $_POST) ? (!empty($_POST['source_id']) ? (int)$_POST['source_id'] : null) : ($lead['source_id'] ?? null),
            'colony_id' => array_key_exists('colony_id', $_POST) ? (!empty($_POST['colony_id']) ? (int)$_POST['colony_id'] : null) : $lead['colony_id'],
            'city' => trim($_POST['lead_city'] ?? $_POST['city'] ?? $lead['city']),
            'state' => trim($_POST['lead_state'] ?? $_POST['state'] ?? ((array_key_exists('lead_state_id', $_POST) && !empty($_POST['lead_state_id'])) ? ((new \App\Services\LocationService())->stateName((int)$_POST['lead_state_id']) ?? $lead['state']) : $lead['state'])),
            'pincode' => preg_replace('/\D/', '', $_POST['lead_pincode'] ?? $_POST['pincode'] ?? $lead['pincode']),
            'address' => trim($_POST['lead_address_line'] ?? $_POST['address'] ?? $lead['address']),
            'state_id' => array_key_exists('lead_state_id', $_POST) ? (!empty($_POST['lead_state_id']) ? (int)$_POST['lead_state_id'] : null) : $lead['state_id'],
            'district_id' => array_key_exists('lead_district_id', $_POST) ? (!empty($_POST['lead_district_id']) ? (int)$_POST['lead_district_id'] : null) : $lead['district_id'],
            'latitude' => array_key_exists('lead_latitude', $_POST) ? ((is_numeric($_POST['lead_latitude'])) ? $_POST['lead_latitude'] : null) : $lead['latitude'],
            'longitude' => array_key_exists('lead_longitude', $_POST) ? ((is_numeric($_POST['lead_longitude'])) ? $_POST['lead_longitude'] : null) : $lead['longitude'],
            'notes' => trim($_POST['notes'] ?? $lead['notes']),
            'tags' => trim($_POST['tags'] ?? $lead['tags']),
            'priority' => trim($_POST['priority'] ?? $lead['priority']),
            'assigned_to' => isset($_POST['assigned_to']) ? ($_POST['assigned_to'] !== '' ? (int)$_POST['assigned_to'] : null) : $lead['assigned_to'],
        ]);

        if ($result['success']) {
            $this->crm->logActivity((int)$id, $adminId, 'update', 'Lead updated', 'Lead details modified by admin');
            $this->setFlash('success', 'Lead updated successfully');
        } else {
            $this->setFlash('error', 'Failed to update: ' . ($result['error'] ?? 'Unknown'));
        }
        return $this->redirect("/admin/leads/$id");
    }

    public function destroy($id)
    {
        $this->requireAdmin();
        $adminId = $this->getCurrentUserId();

        $result = $this->crm->deleteLead((int)$id);
        if ($result['success']) {
            $this->crm->logActivity((int)$id, $adminId, 'delete', 'Lead deleted', 'Lead soft-deleted by admin');
            $this->setFlash('success', 'Lead moved to trash (recoverable)');
        } else {
            $this->setFlash('error', 'Failed to delete: ' . ($result['error'] ?? 'Unknown'));
        }
        return $this->redirect('/admin/leads');
    }

    public function trash()
    {
        $this->requireAdmin();

        $filters = [
            'search' => $_GET['search'] ?? null,
            'page' => (int)($_GET['page'] ?? 1),
            'per_page' => (int)($_GET['per_page'] ?? 25),
        ];

        $result = $this->crm->getDeletedLeads($filters);

        return $this->render('admin/leads/trash', [
            'leads' => $result['leads'],
            'total' => $result['total'],
            'page' => $result['page'],
            'per_page' => $result['per_page'],
            'total_pages' => $result['total_pages'],
            'filters' => $filters,
        ]);
    }

    public function restore($id)
    {
        $this->requireAdmin();
        $adminId = $this->getCurrentUserId();

        $result = $this->crm->restoreLead((int)$id);
        if ($result['success']) {
            $this->crm->logActivity((int)$id, $adminId, 'restore', 'Lead restored', 'Lead restored from trash by admin');
            $this->setFlash('success', 'Lead restored successfully');
        } else {
            $this->setFlash('error', 'Failed to restore: ' . ($result['error'] ?? 'Unknown'));
        }
        return $this->redirect('/admin/leads/trash');
    }

    public function permanentDelete($id)
    {
        $this->requireAdmin();

        $result = $this->crm->permanentDeleteLead((int)$id);
        if ($result['success']) {
            $this->setFlash('success', 'Lead permanently deleted');
        } else {
            $this->setFlash('error', 'Failed to permanently delete');
        }
        return $this->redirect('/admin/leads/trash');
    }

    public function export()
    {
        $this->requireAdmin();

        $guard = \App\Services\CRMGuard::getInstance();
        if (!$guard->isExportEnabled()) {
            $_SESSION['error'] = 'Lead export is disabled by administrator';
            $this->redirect('/admin/leads');
            return;
        }

        $filters = [
            'search' => $_GET['search'] ?? null,
            'status' => $_GET['status'] ?? null,
            'source' => $_GET['source'] ?? null,
            'assigned_to' => $_GET['assigned_to'] ?? null,
        ];

        $userId = $this->getCurrentUserId();
        $role = $this->getCurrentUserRole();
        $result = $this->crm->getLeads(array_merge($filters, ['per_page' => 9999]), $userId, $role);

        header('Content-Type: text/csv');
        header('Content-Disposition: attachment; filename="leads_export_' . date('Y-m-d') . '.csv"');

        $output = fopen('php://output', 'w');
        fputcsv($output, ['ID', 'Name', 'Email', 'Phone', 'Source', 'Status', 'Priority', 'Score', 'Budget', 'City', 'Assigned To', 'Created At']);

        foreach ($result['leads'] as $lead) {
            fputcsv($output, [
                $lead['id'] ?? '',
                $lead['name'] ?? '',
                $lead['email'] ?? '',
                $lead['phone'] ?? '',
                $lead['source'] ?? '',
                $lead['status'] ?? '',
                $lead['priority'] ?? '',
                $lead['lead_score'] ?? 0,
                $lead['budget'] ?? '',
                $lead['city'] ?? '',
                $lead['assigned_to_name'] ?? $lead['assigned_by_name'] ?? '',
                $lead['created_at'] ?? '',
            ]);
        }

        fclose($output);
        exit;
    }

    /**
     * Add note — Phase 1: uses CRMService for activity logging
     */
    public function addNote($id)
    {
        $this->requireAdmin();
        $adminId = $this->getCurrentUserId();
        $noteText = trim($_POST['note'] ?? '');

        if (empty($noteText)) {
            $this->setFlash('error', 'Note text is required');
            return $this->redirect("/admin/leads/$id");
        }

        try {
            $db = \App\Core\Database\Database::getInstance()->getConnection();
            $tid = (int)$this->tenantId();
            $stmt = $db->prepare("INSERT INTO lead_notes (lead_id, note, content, created_by, created_at, tenant_id) VALUES (?, ?, ?, ?, NOW(), ?)");
            $stmt->execute([(int)$id, $noteText, $noteText, $adminId, $tid]);
        } catch (\Throwable $e) {
            error_log('LeadController::addNote error: ' . $e->getMessage());
        }

        $this->crm->logActivity((int)$id, $adminId, 'note', 'Note added', $noteText);

        // Phase 4: SLA trigger on interaction
        try {
            $slaTrigger = new \App\Services\SLATriggerService();
            $slaTrigger->onInteractionLogged((int)$id, 'note');
        } catch (\Throwable $e) {
            error_log('LeadController::addNote SLA trigger error: ' . $e->getMessage());
        }

        return $this->redirect("/admin/leads/$id");
    }

    /**
     * Update status — Phase 1: uses CRMService for pipeline tracking
     */
    public function updateStatus($id)
    {
        $this->requireAdmin();
        $adminId = $this->getCurrentUserId();
        $newStatus = $_POST['status'] ?? 'new';

        $result = $this->crm->moveLeadToStage((int)$id, $newStatus, $adminId);

        if ($result['success']) {
            try {
                $automation = new \App\Services\AutomationTriggerService();
                $automation->onLeadStatusChange($id, $result['old_status'], $newStatus);
            } catch (\Throwable $e) {
                error_log('LeadController::updateStatus automation error: ' . $e->getMessage());
            }

            try {
                \App\Services\Cache\HotPathCacheService::invalidateAdminDashboard();
            } catch (\Throwable $e) { error_log("LeadController::updateStatus cache invalidation failed: " . $e->getMessage()); }

            // Phase 4: SLA trigger on status change
            try {
                $slaTrigger = new \App\Services\SLATriggerService();
                $lead = $this->crm->getLeadById((int)$id);
                $slaTrigger->onStatusChanged((int)$id, $result['old_status'], $newStatus, $lead ?? []);
            } catch (\Throwable $e) {
                error_log('LeadController::updateStatus SLA trigger error: ' . $e->getMessage());
            }

            $this->setFlash('success', "Status changed: {$result['old_status']} → $newStatus");
        } else {
            $this->setFlash('error', 'Failed to update status');
        }
        return $this->redirect("/admin/leads/$id");
    }

    /**
     * Assign lead — Phase 1: uses CRMService for assignment audit trail
     */
    public function assign($id)
    {
        $this->requireAdmin();
        $adminId = $this->getCurrentUserId();
        $assignedTo = !empty($_POST['assigned_to']) ? (int)$_POST['assigned_to'] : null;
        $reason = trim($_POST['reason'] ?? 'Admin assignment');

        if (!$assignedTo) {
            $this->setFlash('error', 'Please select an assignee');
            return $this->redirect("/admin/leads/$id");
        }

        $result = $this->crm->assignLead((int)$id, $assignedTo, $adminId, $reason);
        if ($result['success']) {
            $this->setFlash('success', 'Lead assigned successfully');
        } else {
            $this->setFlash('error', 'Failed to assign: ' . ($result['error'] ?? 'Unknown'));
        }
        return $this->redirect("/admin/leads/$id");
    }
    /**
     * AJAX: Log activity (call/email/meeting/whatsapp/note) — returns JSON
     */
    public function logInteraction($id)
    {
        $this->requireAdmin();
        header('Content-Type: application/json');
        $adminId = $this->getCurrentUserId();

        $type = trim($_POST['type'] ?? 'note');
        $subject = trim($_POST['subject'] ?? '');
        $body = trim($_POST['body'] ?? '');
        $outcome = trim($_POST['outcome'] ?? '');
        $duration = !empty($_POST['duration_seconds']) ? (int)$_POST['duration_seconds'] : null;
        $nextAction = trim($_POST['next_action'] ?? '');
        $nextActionDate = trim($_POST['next_action_date'] ?? '');

        if (empty($subject) && empty($body)) {
            echo json_encode(['success' => false, 'error' => 'Subject or body required']);
            return;
        }

        $data = [
            'direction' => $_POST['direction'] ?? 'outbound',
            'subject' => $subject ?: ucfirst($type) . ' with lead',
            'body' => $body,
            'outcome' => $outcome ?: null,
            'duration_seconds' => $duration,
            'next_action' => $nextAction ?: null,
            'next_action_date' => $nextActionDate ?: null,
        ];

        $result = $this->crm->addInteraction((int)$id, $adminId, $type, $data);

        if ($result['success']) {
            $this->crm->logActivity((int)$id, $adminId, $type, ucfirst($type) . ' logged', $subject ?: $body);

            if (!empty($nextAction) && !empty($nextActionDate)) {
                $this->crm->createTask([
                    'lead_id' => (int)$id,
                    'assigned_to' => $adminId,
                    'created_by' => $adminId,
                    'task_type' => 'follow_up',
                    'title' => $nextAction,
                    'priority' => 'medium',
                    'due_date' => $nextActionDate,
                ]);
            }

            try {
                $slaTrigger = new \App\Services\SLATriggerService();
                $slaTrigger->onInteractionLogged((int)$id, $type);
            } catch (\Throwable $e) { error_log("LeadController::addInteraction SLA trigger failed: " . $e->getMessage()); }

            echo json_encode(['success' => true, 'interaction_id' => $result['interaction_id'] ?? 0]);
        } else {
            echo json_encode(['success' => false, 'error' => $result['error'] ?? 'Failed']);
        }
    }

    /**
     * AJAX: Create task for lead — returns JSON
     */
    public function createTask($id)
    {
        $this->requireAdmin();
        header('Content-Type: application/json');
        $adminId = $this->getCurrentUserId();

        $title = trim($_POST['title'] ?? '');
        if (empty($title)) {
            echo json_encode(['success' => false, 'error' => 'Task title required']);
            return;
        }

        $dueTimeRaw = trim((string)($_POST['due_time'] ?? ''));
        if ($dueTimeRaw !== '' && !preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d(?::[0-5]\d)?$/', $dueTimeRaw)) {
            echo json_encode(['success' => false, 'error' => 'Invalid due_time format (use HH:MM)']);
            return;
        }

        $dueDateRaw = trim((string)($_POST['due_date'] ?? date('Y-m-d')));
        if (!preg_match('/^(\d{4})-(\d{2})-(\d{2})/', $dueDateRaw, $dm) || !checkdate((int)$dm[2], (int)$dm[3], (int)$dm[1])) {
            echo json_encode(['success' => false, 'error' => 'Invalid due_date format (use YYYY-MM-DD)']);
            return;
        }

        $result = $this->crm->createTask([
            'lead_id' => (int)$id,
            'assigned_to' => (int)($_POST['assigned_to'] ?? $adminId),
            'created_by' => $adminId,
            'task_type' => trim($_POST['task_type'] ?? 'follow_up'),
            'title' => $title,
            'description' => trim($_POST['description'] ?? ''),
            'priority' => trim($_POST['priority'] ?? 'medium'),
            'due_date' => substr($dueDateRaw, 0, 10),
            'due_time' => $dueTimeRaw !== '' ? $dueTimeRaw : null,
        ]);

        if ($result['success']) {
            $this->crm->logActivity((int)$id, $adminId, 'task', 'Task created', $title);
            echo json_encode(['success' => true, 'task_id' => $result['task_id'] ?? 0]);
        } else {
            error_log('LeadController::createTask failed: ' . ($result['error'] ?? 'unknown'));
            echo json_encode(['success' => false, 'error' => 'Failed to create task']);
        }
    }

    /**
     * AJAX: Complete a task — returns JSON
     */
    public function completeTask($id)
    {
        $this->requireAdmin();
        header('Content-Type: application/json');
        $adminId = $this->getCurrentUserId();
        $taskId = (int)($_POST['task_id'] ?? 0);

        if ($taskId <= 0) {
            echo json_encode(['success' => false, 'error' => 'Invalid task ID']);
            return;
        }

        $result = $this->crm->completeTask($taskId, $adminId, trim($_POST['notes'] ?? null));
        echo json_encode($result);
    }

    public function uploadDocument($id) { $this->requireAdmin(); $this->setFlash('info', 'Document upload feature available'); return $this->redirect("/admin/leads/$id"); }
    public function deleteDocument($id) {
        $this->requireAdmin();
        try {
            $docId = (int)($_POST['doc_id'] ?? ($_POST['document_id'] ?? 0));
            if ($docId <= 0) {
                $this->setFlash('error', 'Document ID is required');
                return $this->redirect("/admin/leads/$id");
            }
            $db = \App\Core\Database\Database::getInstance()->getConnection();
            $db->query("DELETE FROM lead_documents WHERE id = ? AND lead_id = ? AND tenant_id = ?", [$docId, $id, $this->tenantId()]);
            $this->crm->logActivity((int)$id, $this->getCurrentUserId(), 'document_delete', 'Document deleted', "Document #$docId deleted");
            $this->setFlash('success', 'Document deleted');
        } catch (\Throwable $e) { $this->setFlash('error', $e->getMessage()); }
        return $this->redirect("/admin/leads/$id");
    }

    /**
     * Lead Assignment Page — Phase 1: uses CRMService
     */
    public function assignPage()
    {
        $this->requireAdmin();
        $db = \App\Core\Database\Database::getInstance()->getConnection();
        $tid = (int)$this->tenantId();
        $tidSql = $tid > 1 ? " AND l.tenant_id = ?" : "";
        $tidSqlUsers = $tid > 1 ? " AND u.tenant_id = ?" : "";
        $tidParam = $tid > 1 ? [$tid] : [];

        $unassigned = $db->query("SELECT l.id, l.name, l.phone, l.email, l.source, l.status, l.lead_score, l.created_at,
            u.name as created_by_name
            FROM leads l
            LEFT JOIN users u ON u.id = l.created_by
            WHERE l.assigned_to IS NULL AND l.deleted_at IS NULL$tidSql
            ORDER BY l.created_at DESC LIMIT 100", $tidParam)->fetchAll(\PDO::FETCH_ASSOC) ?: [];

        $assignees = $db->query("SELECT id, name, email, role FROM users WHERE role IN ('associate','agent','employee','telecaller') AND deleted_at IS NULL$tidSqlUsers ORDER BY name", $tidParam)->fetchAll(\PDO::FETCH_ASSOC) ?: [];

        $recentAssignments = $db->query("SELECT ca.*, l.name as lead_name, u1.name as from_name, u2.name as to_name, u3.name as by_name
            FROM crm_assignments ca
            LEFT JOIN leads l ON l.id = ca.lead_id
            LEFT JOIN users u1 ON u1.id = ca.assigned_from
            LEFT JOIN users u2 ON u2.id = ca.assigned_to
            LEFT JOIN users u3 ON u3.id = ca.assigned_by
            WHERE 1=1" . ($tid > 1 ? " AND ca.tenant_id = ?" : "") . "
            ORDER BY ca.created_at DESC LIMIT 20", $tidParam)->fetchAll(\PDO::FETCH_ASSOC) ?: [];

        return $this->render('admin/leads/assign', [
            'unassigned' => $unassigned,
            'assignees' => $assignees,
            'recent_assignments' => $recentAssignments,
        ]);
    }

    /**
     * Process single or bulk lead assignment — Phase 1: uses CRMService
     */
    public function processAssignment()
    {
        $this->requireAdmin();

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            return $this->redirect('/admin/leads/assign');
        }

        $leadIds = $_POST['lead_ids'] ?? [];
        $assignedTo = !empty($_POST['assigned_to']) ? (int)$_POST['assigned_to'] : null;
        $reason = trim($_POST['reason'] ?? '');

        if (empty($leadIds) || !$assignedTo) {
            $this->setFlash('error', 'Please select leads and an assignee.');
            return $this->redirect('/admin/leads/assign');
        }

        if (!is_array($leadIds)) $leadIds = [$leadIds];

        $adminId = $this->getCurrentUserId();
        $assigned = 0;

        foreach ($leadIds as $leadId) {
            $result = $this->crm->assignLead((int)$leadId, $assignedTo, $adminId, $reason ?: 'Admin assignment');
            if ($result['success']) $assigned++;
        }

        $this->setFlash('success', "{$assigned} lead(s) assigned successfully.");
        return $this->redirect('/admin/leads/assign');
    }

    /**
     * AJAX bulk action handler — status change, assign, delete
     */
    public function bulkAction()
    {
        $this->requireAdmin();
        header('Content-Type: application/json');

        $action = $_POST['action'] ?? '';
        $value = $_POST['value'] ?? '';
        $idsRaw = $_POST['ids'] ?? '';

        if (empty($idsRaw)) {
            echo json_encode(['success' => false, 'error' => 'No leads selected']);
            return;
        }

        $ids = array_map('intval', explode(',', $idsRaw));
        $ids = array_filter($ids, fn($id) => $id > 0);

        if (empty($ids)) {
            echo json_encode(['success' => false, 'error' => 'Invalid lead IDs']);
            return;
        }

        $guard = \App\Services\CRMGuard::getInstance();
        if (!$guard->isCrmEnabled()) {
            echo json_encode(['success' => false, 'error' => 'CRM is disabled']);
            return;
        }

        $db = \App\Core\Database\Database::getInstance()->getConnection();
        $adminId = $this->getCurrentUserId();
        $affected = 0;
        $tid = (int)$this->tenantId();
        $tidSql = $tid > 1 ? ' AND tenant_id = ?' : '';
        $tidParam = $tid > 1 ? [$tid] : [];

        try {
            $placeholders = implode(',', array_fill(0, count($ids), '?'));

            switch ($action) {
                case 'status':
                    $validStatuses = ['new','contacted','qualified','proposal','negotiation','converted','closed','lost','dead'];
                    if (!in_array($value, $validStatuses)) {
                        echo json_encode(['success' => false, 'error' => 'Invalid status']);
                        return;
                    }
                    $stmt = $db->prepare("UPDATE leads SET status = ?, updated_at = NOW() WHERE id IN ($placeholders) AND deleted_at IS NULL$tidSql");
                    $params = array_merge([$value], $ids, $tidParam);
                    $stmt->execute($params);
                    $affected = $stmt->rowCount();
                    break;

                case 'assign':
                    $assignee = (int)$value;
                    if ($assignee <= 0) {
                        echo json_encode(['success' => false, 'error' => 'Invalid assignee']);
                        return;
                    }
                    $stmt = $db->prepare("UPDATE leads SET assigned_to = ?, updated_at = NOW() WHERE id IN ($placeholders) AND deleted_at IS NULL$tidSql");
                    $params = array_merge([$assignee], $ids, $tidParam);
                    $stmt->execute($params);
                    $affected = $stmt->rowCount();
                    break;

                case 'delete':
                    if (!$guard->canDeleteLead('admin')) {
                        echo json_encode(['success' => false, 'error' => 'Delete permission denied']);
                        return;
                    }
                    $stmt = $db->prepare("UPDATE leads SET deleted_at = NOW() WHERE id IN ($placeholders) AND deleted_at IS NULL$tidSql");
                    $params = array_merge($ids, $tidParam);
                    $stmt->execute($params);
                    $affected = $stmt->rowCount();
                    break;

                default:
                    echo json_encode(['success' => false, 'error' => 'Unknown action: ' . $action]);
                    return;
            }

            echo json_encode(['success' => true, 'affected' => $affected]);
        } catch (\Throwable $e) {
            error_log('BulkAction error: ' . $e->getMessage());
            echo json_encode(['success' => false, 'error' => 'Server error']);
        }
    }

    public function commissionHeatmap()
    {
        $this->requireAdmin();

        $db = \App\Core\Database\Database::getInstance()->getConnection();
        $tid = (int)$this->tenantId();

        $tenantSql = $tid > 1 ? 'AND tenant_id = ?' : '';
        $tidParam = $tid > 1 ? [$tid] : [];

        $topEarners = $db->query("
            SELECT beneficiary_user_id as user_id, u.name, SUM(amount) as total_earned, COUNT(*) as transactions
            FROM mlm_commission_ledger l
            JOIN users u ON u.id = l.beneficiary_user_id
            WHERE l.status = 'approved' $tenantSql
            GROUP BY l.beneficiary_user_id
            ORDER BY total_earned DESC
            LIMIT 20
        ", $tidParam)->fetchAll(\PDO::FETCH_ASSOC);

        $byCommissionType = $db->query("
            SELECT commission_type, SUM(amount) as total, COUNT(*) as count
            FROM mlm_commission_ledger
            WHERE status = 'approved' $tenantSql
            GROUP BY commission_type
            ORDER BY total DESC
        ", $tidParam)->fetchAll(\PDO::FETCH_ASSOC);

        $byMonth = $db->query("
            SELECT DATE_FORMAT(created_at, '%Y-%m') as month, SUM(amount) as total, COUNT(*) as count
            FROM mlm_commission_ledger
            WHERE status = 'approved' $tenantSql
            GROUP BY month
            ORDER BY month DESC
            LIMIT 12
        ", $tidParam)->fetchAll(\PDO::FETCH_ASSOC);

        return $this->render('admin/leads/commission_heatmap', [
            'topEarners' => $topEarners,
            'byCommissionType' => $byCommissionType,
            'byMonth' => $byMonth,
        ]);
    }

    public function propertyComparison()
    {
        $this->requireAdmin();

        $db = \App\Core\Database\Database::getInstance()->getConnection();
        $tid = (int)$this->tenantId();

        $tenantFilter = $tid > 1 ? 'AND tenant_id = ?' : '';
        $tidParam = $tid > 1 ? [$tid] : [];

        $properties = $db->query("
            SELECT id, title, price, location, city, type, bedrooms, bathrooms, area_sqft, status, created_at
            FROM properties
            WHERE status = 'active' $tenantFilter
            ORDER BY created_at DESC
            LIMIT 50
        ", $tidParam)->fetchAll(\PDO::FETCH_ASSOC);

        return $this->render('admin/leads/property_comparison', [
            'properties' => $properties,
        ]);
    }

    public function telecallerPerformance()
    {
        $this->requireAdmin();

        $db = \App\Core\Database\Database::getInstance()->getConnection();
        $tid = (int)$this->tenantId();

        $tenantSql = $tid > 1 ? 'AND u.tenant_id = ?' : '';
        $tidParam = $tid > 1 ? [$tid] : [];

        $telecallers = $db->query("
            SELECT u.id, u.name, u.role,
                COUNT(l.id) as leads_assigned,
                SUM(CASE WHEN l.status = 'closed_won' THEN 1 ELSE 0 END) as conversions,
                ROUND(AVG(l.lead_score), 1) as avg_score,
                MAX(l.created_at) as last_activity
            FROM users u
            LEFT JOIN leads l ON l.assigned_to = u.id
            WHERE u.role IN ('telecaller', 'agent', 'associate') $tenantSql
            GROUP BY u.id
            ORDER BY conversions DESC, leads_assigned DESC
            LIMIT 30
        ", $tidParam)->fetchAll(\PDO::FETCH_ASSOC);

        return $this->render('admin/leads/telecaller_performance', [
            'telecallers' => $telecallers,
        ]);
    }
}