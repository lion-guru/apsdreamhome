<?php
/**
 * CRM API Controller — REST endpoints for Flutter CRM
 * Handles: pipeline, leads CRUD, interactions, tasks, assignments, analytics
 */

namespace App\Http\Controllers\Api;

use App\Traits\TenantAwareTrait;
use App\Http\Controllers\BaseController;
use App\Services\CRMService;
use App\Models\User;
// NOTE (S447): without these imports `Lead::query()` / `Colony::query()`
// resolved to App\Http\Controllers\Api\Lead / ::Colony (the controller's own
// namespace) -> "Class not found" -> the admin overview 500'd.
use App\Models\Lead;
use App\Models\Colony;
use App\Middleware\RateLimiter;

class CRMController extends BaseController
{
    use TenantAwareTrait;

    private $crm;

    public function __construct() {
        parent::__construct();
        $this->crm = new CRMService();
    }

    protected function skipCsrfProtection(): bool
    {
        // Mobile API uses Bearer token auth (ApiAuthMiddleware), not CSRF tokens
        return true;
    }

    private function getUser() {
        // Check session first (web admin panel)
        $userId = $_SESSION['user_id'] ?? null;
        $role = $_SESSION['role'] ?? null;

        // Session-authenticated MUTATING calls require a CSRF token —
        // cookie alone must not authorize lead writes cross-site. Bearer
        // (mobile) branch below is token-authenticated and exempt.
        if ($userId) {
            $method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
            if (!in_array($method, ['GET', 'HEAD', 'OPTIONS'], true)) {
                $tok = $_POST['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
                if (!isset($_SESSION['csrf_token']) || !is_string($tok) || !hash_equals($_SESSION['csrf_token'], $tok)) {
                    return ['id' => null, 'role' => null];
                }
            }
        }

        // Fallback: check Bearer token (Flutter mobile app)
        if (!$userId) {
            $authHeader = $_SERVER['HTTP_AUTHORIZATION'] ?? '';
            if (preg_match('/^Bearer\s+(.+)$/i', $authHeader, $m)) {
                $token = $m[1];
                try {
                    $db = \App\Core\Database::getInstance()->getPdo();
                    $stmt = $db->prepare("SELECT user_id FROM api_tokens WHERE token = ? AND expires_at > NOW() LIMIT 1");
                    $stmt->execute([hash('sha256', $token)]);
                    $row = $stmt->fetch(\PDO::FETCH_ASSOC);
                    if ($row) {
                        $userId = (int)$row['user_id'];
                        // Fetch user role
                        $stmt2 = $db->prepare("SELECT role FROM users WHERE id = ?");
                        $stmt2->execute([$userId]);
                        $u = $stmt2->fetch(\PDO::FETCH_ASSOC);
                        $role = $u['role'] ?? 'associate';
                    }
                } catch (\Throwable $e) {
                // ignore
                error_log($e->getMessage());
                }
            }
        }

        // Also check $GLOBALS set by ApiAuthMiddleware
        if (!$userId) {
            $userId = $GLOBALS['api_user_id'] ?? null;
            $role = $GLOBALS['api_user_role'] ?? null;
        }

        return [
            'id' => $userId,
            'role' => $role,
        ];
    }

    public function json($data, int $status = 200): void
    {
        http_response_code($status);
        header('Content-Type: application/json');
        echo json_encode($data);
        exit;
    }

    // ─── Dashboard Stats ─────────────────────────────────────────────

    public function dashboard() {
        $user = $this->getUser();
        $stats = $this->crm->getDashboardStats($user['id'], $user['role'] ?? 'admin');
        $tasks = $this->crm->getMyTasks($user['id'], 'pending');
        $overdue = $this->crm->getOverdueTasks($user['id']);
        $recent = $this->crm->getMyInteractions($user['id'], 10);

        $this->json([
            'success' => true,
            'stats' => $stats,
            'pending_tasks' => $tasks,
            'overdue_tasks' => $overdue,
            'recent_interactions' => $recent,
        ]);
    }

    // ─── Pipeline (Kanban) ───────────────────────────────────────────

    public function pipeline() {
        $user = $this->getUser();
        $filters = [
            'role' => $user['role'] ?? 'admin',
            'assigned_to' => $_GET['assigned_to'] ?? null,
            'source' => $_GET['source'] ?? null,
        ];
        $board = $this->crm->getPipelineBoard($filters);
        $stages = $this->crm->getPipelineStages($filters['role']);
        $this->json(['success' => true, 'board' => $board, 'stages' => $stages]);
    }

    public function moveStage() {
        $input = json_decode(file_get_contents('php://input'), true) ?: $_POST;
        $leadId = $input['lead_id'] ?? null;
        $stage = $input['stage'] ?? null;
        if (!$leadId || !$stage) {
            $this->json(['success' => false, 'error' => 'lead_id and stage required'], 400);
            return;
        }
        $user = $this->getUser();
        $result = $this->crm->moveLeadToStage($leadId, $stage, $user['id']);
        $this->json($result);
    }

    // ─── Leads CRUD ──────────────────────────────────────────────────

    public function leads() {
        $user = $this->getUser();
        $filters = [
            'search' => $_GET['search'] ?? null,
            'status' => $_GET['status'] ?? null,
            'source' => $_GET['source'] ?? null,
            'priority' => $_GET['priority'] ?? null,
            'lead_category' => $_GET['category'] ?? null,
            'min_score' => $_GET['min_score'] ?? null,
            'date_from' => $_GET['date_from'] ?? null,
            'date_to' => $_GET['date_to'] ?? null,
            'page' => (int)($_GET['page'] ?? 1),
            'per_page' => (int)($_GET['per_page'] ?? 25),
            'sort' => $_GET['sort'] ?? 'created_at',
            'direction' => $_GET['direction'] ?? 'DESC',
        ];

        // Non-admins see only their leads
        if (!in_array($user['role'], ['admin', 'manager'])) {
            $filters['assigned_to'] = $user['id'];
        }

        $result = $this->crm->getLeads($filters);
        // `data` alias: mobile lead_repository reads response['data'] as
        // the list; without it the associate leads screen was always
        // empty. Existing keys (leads/total/...) are unchanged.
        $result['data'] = $result['leads'] ?? [];
        $this->json(['success' => true] + $result);
    }

    public function leadDetail($id) {
        $lead = $this->crm->getLeadById($id);
        if (!$lead) {
            $this->json(['success' => false, 'error' => 'Lead not found'], 404);
            return;
        }
        $this->json(['success' => true, 'lead' => $lead]);
    }

    public function createLead() {
        $input = json_decode(file_get_contents('php://input'), true) ?: $_POST;
        $user = $this->getUser();
        $input['created_by'] = $user['id'];

        if (empty($input['name'])) {
            $this->json(['success' => false, 'error' => 'Name is required'], 400);
            return;
        }

        $result = $this->crm->createLead($input);
        if ($result['success'] && !empty($result['lead_id'])) {
            // Fetch the full lead object so Flutter can parse it
            $lead = $this->crm->getLeadById($result['lead_id']);
            $result['data'] = $lead ?? $result;
        }
        $this->json($result, $result['success'] ? 201 : 400);
    }

    public function updateLead($id) {
        $input = json_decode(file_get_contents('php://input'), true) ?: $_POST;
        $result = $this->crm->updateLead($id, $input);
        $this->json($result);
    }

    public function deleteLead($id) {
        $result = $this->crm->deleteLead($id);
        $this->json($result);
    }

    // ─── Interactions ────────────────────────────────────────────────

    public function addInteraction($leadId) {
        $input = json_decode(file_get_contents('php://input'), true) ?: $_POST;
        $user = $this->getUser();

        $result = $this->crm->addInteraction($leadId, $user['id'], $input['type'] ?? 'note', [
            'direction' => $input['direction'] ?? 'outbound',
            'subject' => $input['subject'] ?? null,
            'body' => $input['body'] ?? null,
            'duration_seconds' => $input['duration_seconds'] ?? null,
            'outcome' => $input['outcome'] ?? null,
            'next_action' => $input['next_action'] ?? null,
            'next_action_date' => $input['next_action_date'] ?? null,
        ]);

        // Create follow-up task if next_action_date is set
        if (!empty($input['next_action']) && !empty($input['next_action_date'])) {
            $this->crm->createTask([
                'lead_id' => $leadId,
                'assigned_to' => $user['id'],
                'created_by' => $user['id'],
                'task_type' => $input['type'] ?? 'follow_up',
                'title' => $input['next_action'],
                'priority' => 'medium',
                'due_date' => $input['next_action_date'],
                'due_time' => $input['next_action_time'] ?? null,
            ]);
        }

        $this->json($result, $result['success'] ? 201 : 400);
    }

    public function getInteractions($leadId) {
        $limit = (int)($_GET['limit'] ?? 50);
        $interactions = $this->crm->getLeadInteractions($leadId, $limit);
        $this->json(['success' => true, 'interactions' => $interactions]);
    }

    // ─── Tasks ───────────────────────────────────────────────────────

    public function myTasks() {
        $user = $this->getUser();
        $status = $_GET['status'] ?? 'pending';
        $date = $_GET['date'] ?? null;
        $tasks = $this->crm->getMyTasks($user['id'], $status, $date);
        $overdue = $this->crm->getOverdueTasks($user['id']);
        $this->json(['success' => true, 'tasks' => $tasks, 'overdue' => $overdue]);
    }

    public function createTask() {
        $input = json_decode(file_get_contents('php://input'), true) ?: $_POST;
        $user = $this->getUser();
        $input['assigned_to'] = $input['assigned_to'] ?? $user['id'];
        $input['created_by'] = $user['id'];

        if (empty($input['title']) || empty($input['due_date'])) {
            $this->json(['success' => false, 'error' => 'title and due_date required'], 400);
            return;
        }

        $result = $this->crm->createTask($input);
        $this->json($result, $result['success'] ? 201 : 400);
    }

    public function completeTask($taskId) {
        $input = json_decode(file_get_contents('php://input'), true) ?: $_POST;
        $user = $this->getUser();
        $result = $this->crm->completeTask($taskId, $user['id'], $input['notes'] ?? null);
        $this->json($result);
    }

    // ─── Assignment ──────────────────────────────────────────────────

    public function assignLead($leadId) {
        $input = json_decode(file_get_contents('php://input'), true) ?: $_POST;
        $user = $this->getUser();

        if (empty($input['assigned_to'])) {
            $this->json(['success' => false, 'error' => 'assigned_to required'], 400);
            return;
        }

        $result = $this->crm->assignLead($leadId, $input['assigned_to'], $user['id'], $input['reason'] ?? null, $input['notes'] ?? null);
        $this->json($result);
    }

    /**
     * POST /crm/leads/{id}/transfer — telecaller hands a lead back for
     * manager review (releases it to the pool; a manager reassigns from
     * there). Only the current assignee (or a manager/admin) may transfer.
     * Mirrors the web telecaller release semantics + audit row.
     */
    public function transferLead($leadId) {
        $input = json_decode(file_get_contents('php://input'), true) ?: $_POST;
        $user = $this->getUser();
        $leadId = (int) $leadId;
        $tid = (int) $this->tenantId();

        $lead = $this->db->fetchOne(
            "SELECT id, assigned_to FROM leads WHERE id = ? AND tenant_id = ? AND deleted_at IS NULL LIMIT 1",
            [$leadId, $tid]
        );
        if (!$lead) {
            $this->json(['success' => false, 'error' => 'Lead not found'], 404);
            return;
        }
        $isManager = in_array(($user['role'] ?? ''), ['admin', 'super_admin', 'manager'], true);
        if (!$isManager && (int) ($lead['assigned_to'] ?? 0) !== (int) $user['id']) {
            $this->json(['success' => false, 'error' => 'Lead is not assigned to you'], 403);
            return;
        }

        $this->db->execute(
            "UPDATE leads SET assigned_to = NULL, updated_at = NOW() WHERE id = ? AND tenant_id = ?",
            [$leadId, $tid]
        );
        $this->db->execute(
            "UPDATE crm_assignments SET is_active = 0 WHERE lead_id = ? AND assigned_to = ? AND is_active = 1",
            [$leadId, (int) $user['id']]
        );
        $reason = trim((string) ($input['reason'] ?? ''));
        $this->db->insert('lead_activities', [
            'lead_id' => $leadId,
            'activity_type' => 'assignment',
            'description' => '[telecaller] Lead transferred for manager review' . ($reason !== '' ? ' (' . $reason . ')' : ''),
            'created_by' => (int) $user['id'],
            'tenant_id' => $tid,
        ]);

        $this->json(['success' => true, 'message' => 'Lead transfer request sent to manager']);
    }

    public function autoAssign() {
        $result = $this->crm->autoAssignLeads();
        $this->json($result);
    }

    // ─── Scoring ─────────────────────────────────────────────────────

    public function rescoreAll() {
        $result = $this->crm->rescoreAllLeads();
        $this->json($result);
    }

    public function rescoreLead($leadId) {
        $score = $this->crm->recalculateScore($leadId);
        $this->json(['success' => true, 'score' => $score]);
    }

    // ─── Forms (Public — no auth needed) ─────────────────────────────

    public function captureForm() {
        // Rate limiting for public form submissions (30 requests per minute per IP)
        \App\Middleware\RateLimiter::check('capture_form', 30, 60);
        
        $input = json_decode(file_get_contents('php://input'), true) ?: $_POST;
        $formCode = $input['form_code'] ?? 'WEB_ENQ';
        $data = $input['data'] ?? $input;
        $meta = [
            'ip' => $_SERVER['REMOTE_ADDR'] ?? null,
            'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? null,
            'utm_source' => $input['utm_source'] ?? $_GET['utm_source'] ?? null,
            'utm_medium' => $input['utm_medium'] ?? $_GET['utm_medium'] ?? null,
            'utm_campaign' => $input['utm_campaign'] ?? $_GET['utm_campaign'] ?? null,
            'page_url' => $input['page_url'] ?? $_SERVER['HTTP_REFERER'] ?? null,
            'device_type' => $input['device_type'] ?? null,
        ];

        $result = $this->crm->submitForm($formCode, $data, $meta);
        $this->json($result, $result['success'] ? 201 : 400);
    }

    // ─── Campaigns ───────────────────────────────────────────────────

    public function campaigns() {
        $campaigns = $this->crm->getCampaigns();
        $this->json(['success' => true, 'campaigns' => $campaigns]);
    }

    public function createCampaign() {
        $input = json_decode(file_get_contents('php://input'), true) ?: $_POST;
        $user = $this->getUser();
        $input['created_by'] = $user['id'];
        $result = $this->crm->createCampaign($input);
        $this->json($result, $result['success'] ? 201 : 400);
    }

    // ─── Forms List ──────────────────────────────────────────────────

    public function forms() {
        $forms = $this->crm->getForms();
        $this->json(['success' => true, 'forms' => $forms]);
    }

    // ─── Search (Global) ─────────────────────────────────────────────

    // ─── Admin Overview (for admin dashboard) ──────────────────────────

    public function adminOverview() {
        $tid = (int)$this->tenantId();
        $db = $this->db;

        // FIXED (S447): this method referenced THREE model classes that do not
        // exist in app/Models (PlotBooking, MlmCommissionLedger, CrmInteraction)
        // and missed the Lead/Colony imports -> the class lookup fataled
        // ("Class App\Http\Controllers\Api\PlotBooking not found") and the
        // whole admin overview 500'd. It also built $stats twice (the second
        // assignment overwrote the first). Everything is queried directly now.
        $tenantWhere = $tid > 1 ? " AND tenant_id = ?" : "";
        $tenantParams = $tid > 1 ? [$tid] : [];

        $count = function (string $sql, array $params = []) use ($db): int {
            try {
                $row = $db->fetchOne($sql, $params);
                return (int)($row['c'] ?? 0);
            } catch (\Throwable $e) {
                error_log('[CRMController::adminOverview] ' . $e->getMessage());
                return 0;
            }
        };

        $stats = [];

        $stats['total_users'] = $count(
            "SELECT COUNT(*) AS c FROM users WHERE deleted_at IS NULL" . $tenantWhere,
            $tenantParams
        );

        $stats['active_associates'] = $count(
            "SELECT COUNT(*) AS c FROM users
             WHERE deleted_at IS NULL AND role = 'associate'" . $tenantWhere,
            $tenantParams
        );

        $stats['bookings_today'] = $count(
            "SELECT COUNT(*) AS c FROM plot_bookings
             WHERE DATE(created_at) = ?" . $tenantWhere,
            array_merge([date('Y-m-d')], $tenantParams)
        );

        try {
            $rev = $db->fetchOne(
                "SELECT COALESCE(SUM(total_plot_value), 0) AS total FROM plot_bookings
                 WHERE status != 'cancelled'" . $tenantWhere,
                $tenantParams
            );
            $stats['total_revenue'] = (float)($rev['total'] ?? 0);
        } catch (\Throwable $e) {
            error_log('[CRMController::adminOverview] revenue: ' . $e->getMessage());
            $stats['total_revenue'] = 0.0;
        }

        $stats['total_leads'] = $count(
            "SELECT COUNT(*) AS c FROM leads WHERE deleted_at IS NULL" . $tenantWhere,
            $tenantParams
        );

        $stats['hot_leads'] = $count(
            "SELECT COUNT(*) AS c FROM leads
             WHERE lead_category = 'hot' AND deleted_at IS NULL" . $tenantWhere,
            $tenantParams
        );

        // Labelled "active colonies" in the app — count must match the
        // colonies list (is_active = 1), not every non-deleted row.
        $stats['total_colonies'] = $count(
            "SELECT COUNT(*) AS c FROM colonies WHERE is_active = 1 AND deleted_at IS NULL" . $tenantWhere,
            $tenantParams
        );

        $stats['total_plots'] = $count(
            "SELECT COUNT(*) AS c FROM plots WHERE deleted_at IS NULL" . $tenantWhere,
            $tenantParams
        );

        $stats['pending_commissions'] = $count(
            "SELECT COUNT(*) AS c FROM mlm_commission_ledger WHERE status = 'pending'" . $tenantWhere,
            $tenantParams
        );

        $stats['pending_sponsor_changes'] = $count(
            "SELECT COUNT(*) AS c FROM sponsor_change_requests WHERE status = 'pending'" . $tenantWhere,
            $tenantParams
        );

        $stats['pending_payout_requests'] = $count(
            "SELECT COUNT(*) AS c FROM mlm_payout_requests WHERE status = 'pending'" . $tenantWhere,
            $tenantParams
        );

        $stats['new_inquiries'] = $count(
            "SELECT COUNT(*) AS c FROM inquiries WHERE status = 'new'" . $tenantWhere,
            $tenantParams
        );

        $stats['pending_kyc'] = $count(
            "SELECT COUNT(*) AS c FROM kyc_requests WHERE status = 'pending'" . $tenantWhere,
            $tenantParams
        );

        $stats['pending_assignment_requests'] = $count(
            "SELECT COUNT(*) AS c FROM lead_assignment_approvals WHERE status = 'pending'" . $tenantWhere,
            $tenantParams
        );

        // Legal Approval queue lives as JSON in service_configs, not a table:
        // count pending items from the tenant-namespaced workflow blob.
        $stats['pending_legal_approvals'] = 0;
        try {
            $legalCfg = $db->fetchOne(
                "SELECT config_value FROM service_configs WHERE tenant_id = ? AND group_name = 'legal_approval' AND service_name = 'legal_content' AND config_key = ? LIMIT 1",
                [$tid, 'workflow_t' . $tid]
            );
            $legalDecoded = isset($legalCfg['config_value']) ? json_decode((string)$legalCfg['config_value'], true) : null;
            if (is_array($legalDecoded) && is_array($legalDecoded['items'] ?? null)) {
                foreach ($legalDecoded['items'] as $legalItem) {
                    if (is_array($legalItem) && ($legalItem['status'] ?? '') === 'pending') {
                        $stats['pending_legal_approvals']++;
                    }
                }
            }
        } catch (\Throwable $e) {
            error_log('[CRMController::adminOverview] legal approvals count: ' . $e->getMessage());
        }

        $stats['pending_department_requests'] = $count(
            "SELECT COUNT(*) AS c FROM department_requests WHERE status IN ('open', 'in_progress')" . $tenantWhere,
            $tenantParams
        );

        $stats['new_job_applications'] = $count(
            "SELECT COUNT(*) AS c FROM job_applications WHERE (status IS NULL OR status = 'applied' OR status = '')" . $tenantWhere,
            $tenantParams
        );

        $stats['pending_disbursements'] = $count(
            "SELECT COUNT(*) AS c FROM disbursement_requests WHERE status IN ('submitted', 'pending_checker1', 'pending_checker2', 'approved_for_payment')" . $tenantWhere,
            $tenantParams
        );

        // Recent activity from CRM interactions
        try {
            $recent_activity = $db->fetchAll(
                "SELECT ci.interaction_type, ci.subject, ci.body, ci.created_at, l.name AS lead_name
                 FROM crm_interactions ci
                 LEFT JOIN leads l ON l.id = ci.lead_id"
                . ($tid > 1 ? " WHERE ci.tenant_id = ? OR l.tenant_id = ?" : "")
                . " ORDER BY ci.created_at DESC LIMIT 10",
                $tid > 1 ? [$tid, $tid] : []
            ) ?: [];
        } catch (\Throwable $e) {
            error_log('[CRMController::adminOverview] interactions: ' . $e->getMessage());
            $recent_activity = [];
        }

        $this->json([
            'success' => true,
            'data' => [
                'stats' => $stats,
                'recent_activity' => $recent_activity,
            ],
        ]);
    }

    // ─── Admin Employees List ──────────────────────────────────────

    public function adminEmployees() {
        $pdo = $this->db->getConnection();
        $tid2 = (int)$this->tenantId();
        $uFilter2 = $tid2 > 1 ? ' AND tenant_id = ?' : '';
        $uParam2 = $tid2 > 1 ? [$tid2] : [];
        $stats = ['total' => 0, 'active' => 0, 'on_leave' => 0, 'inactive' => 0, 'by_role' => []];
        $employees = [];

        try {
            $r = $pdo->query("SELECT COUNT(*) as c FROM users WHERE deleted_at IS NULL AND role IN ('employee','agent','associate'){$uFilter2}", $uParam2)->fetch();
            $stats['total'] = (int)($r['c'] ?? 0);
        } catch (\Throwable $e) { error_log("CRMController::" . __FUNCTION__ . " query failed: " . $e->getMessage()); }
        try {
            $r = $pdo->query("SELECT COUNT(*) as c FROM users WHERE deleted_at IS NULL AND role IN ('employee','agent','associate') AND status='active'{$uFilter2}", $uParam2)->fetch();
            $stats['active'] = (int)($r['c'] ?? 0);
        } catch (\Throwable $e) { error_log("CRMController::" . __FUNCTION__ . " query failed: " . $e->getMessage()); }
        try {
            $r = $pdo->query("SELECT COUNT(*) as c FROM users WHERE deleted_at IS NULL AND role IN ('employee','agent','associate') AND status='inactive'{$uFilter2}")->fetch();
            $stats['inactive'] = (int)($r['c'] ?? 0);
        } catch (\Throwable $e) { error_log("CRMController::" . __FUNCTION__ . " query failed: " . $e->getMessage()); }
        try {
            $r = $pdo->query("SELECT role, COUNT(*) as c FROM users WHERE deleted_at IS NULL AND role IN ('employee','agent','associate'){$uFilter2} GROUP BY role")->fetchAll(\PDO::FETCH_ASSOC);
            foreach ($r as $row) { $stats['by_role'][$row['role']] = (int)$row['c']; }
        } catch (\Throwable $e) { error_log("CRMController::" . __FUNCTION__ . " query failed: " . $e->getMessage()); }

        try {
            $search = $_GET['search'] ?? '';
            $roleFilter = $_GET['role'] ?? '';
            $statusFilter = $_GET['status'] ?? '';
            $offset = max(0, (int)($_GET['offset'] ?? 0));
            $limit = min(100, max(1, (int)($_GET['limit'] ?? 50)));

            $where = "u.deleted_at IS NULL AND u.role IN ('employee','agent','associate')";
            $params = [];

            if ($search) {
                $s = "%$search%";
                $where .= " AND (u.name LIKE ? OR u.email LIKE ? OR u.phone LIKE ?)";
                $params = array_merge($params, [$s, $s, $s]);
            }
            if ($roleFilter) { $where .= " AND u.role = ?"; $params[] = $roleFilter; }
            if ($statusFilter) { $where .= " AND u.status = ?"; $params[] = $statusFilter; }

            $stmt = $pdo->prepare("
                SELECT u.id, u.name, u.email, u.phone, u.role, u.status, u.created_at,
                       e.department, e.designation, e.employee_code as emp_code,
                       a.level as associate_level
                FROM users u
                LEFT JOIN employees e ON e.user_id = u.id
                LEFT JOIN associates a ON a.user_id = u.id
                WHERE $where
                ORDER BY u.name ASC
                LIMIT $limit OFFSET $offset
            ");
            $stmt->execute($params);
            $employees = $stmt->fetchAll(\PDO::FETCH_ASSOC) ?: [];
        } catch (\Throwable $e) { error_log("CRMController::" . __FUNCTION__ . " query failed: " . $e->getMessage()); }

        $this->json(['success' => true, 'stats' => $stats, 'employees' => $employees]);
    }

    // ������ Admin Finance Overview ����������������������������������������������������

    public function financeOverview() {
        // Raw SQL implementation (framework has no Eloquent; legacy Laravel calls removed)
        try {
            $today = $this->db->fetch(
                "SELECT COALESCE(SUM(paid_amount),0) AS v FROM booking_payment_schedules WHERE paid_date = CURDATE() AND paid_amount > 0"
            )['v'] ?? 0;

            $month = $this->db->fetch(
                "SELECT COALESCE(SUM(paid_amount),0) AS v FROM booking_payment_schedules WHERE YEAR(paid_date) = YEAR(CURDATE()) AND MONTH(paid_date) = MONTH(CURDATE()) AND paid_amount > 0"
            )['v'] ?? 0;

            $pending = $this->db->fetch(
                "SELECT COUNT(*) AS c, COALESCE(SUM(amount - paid_amount),0) AS v FROM booking_payment_schedules WHERE status = 'pending' AND due_date < CURDATE()"
            );

            $outstanding = $this->db->fetch(
                "SELECT COALESCE(SUM(amount - paid_amount),0) AS v FROM booking_payment_schedules WHERE status IN ('pending','overdue')"
            )['v'] ?? 0;

            $activeEmi = $this->db->fetch(
                "SELECT COUNT(*) AS c FROM booking_payment_schedules WHERE status IN ('pending','overdue')"
            )['c'] ?? 0;

            $bookingsValue = $this->db->fetch(
                "SELECT COALESCE(SUM(total_plot_value),0) AS v FROM plot_bookings WHERE status != 'cancelled'"
            )['v'] ?? 0;

            $vendors = $this->db->fetch("SELECT COUNT(*) AS c FROM vendors")['c'] ?? 0;

            $collections = $this->db->fetchAll(
                "SELECT bps.id, bps.installment_no AS installment_number, bps.amount AS emi_amount, bps.paid_amount,
                        bps.due_date, bps.paid_date AS payment_date, bps.status,
                        pb.booking_number, pb.total_plot_value, u.name AS customer_name
                 FROM booking_payment_schedules bps
                 JOIN plot_bookings pb ON pb.id = bps.booking_id
                 JOIN users u ON u.id = pb.customer_id
                 WHERE bps.paid_amount > 0
                 ORDER BY bps.paid_date DESC LIMIT 15"
            ) ?: [];

            $emi_schedule = $this->db->fetchAll(
                "SELECT bps.id, bps.installment_no AS installment_number, bps.amount AS emi_amount, bps.paid_amount,
                        bps.due_date, bps.status, pb.booking_number, u.name AS customer_name,
                        DATEDIFF(bps.due_date, CURDATE()) AS days_until_due
                 FROM booking_payment_schedules bps
                 JOIN plot_bookings pb ON pb.id = bps.booking_id
                 JOIN users u ON u.id = pb.customer_id
                 WHERE bps.status IN ('pending','overdue')
                 ORDER BY bps.due_date ASC LIMIT 20"
            ) ?: [];

            $this->json([
                'success' => true,
                'stats' => [
                    'todays_collection' => (float)$today,
                    'pending_emi' => (float)($pending['v'] ?? 0),
                    'total_outstanding' => (float)$outstanding,
                    'monthly_target_pct' => 0,
                    'monthly_target_amount' => 0,
                    'collected_this_month' => (float)$month,
                    'total_bookings_value' => (float)$bookingsValue,
                    'active_emi_count' => (int)$activeEmi,
                    'overdue_emi_count' => (int)($pending['c'] ?? 0),
                    'total_vendors' => (int)$vendors,
                ],
                'collections' => $collections,
                'emi_schedule' => $emi_schedule,
            ]);
        } catch (\Throwable $e) {
            error_log('CRMController::financeOverview - ' . $e->getMessage());
            $this->json(['success' => false, 'error' => 'Failed to load finance overview'], 500);
        }
    }

    public function search() {
        $q = $_GET['q'] ?? '';
        if (strlen($q) < 2) {
            $this->json(['success' => true, 'results' => []]);
            return;
        }
        $user = $this->getUser();
        $s = "%$q%";
        $where = "deleted_at IS NULL AND (name LIKE ? OR phone LIKE ? OR email LIKE ? OR lead_number LIKE ?)";
        $params = [$s, $s, $s, $s];

        $tid = (int)$this->tenantId();
        if ($tid > 1) {
            $where .= " AND tenant_id = ?";
            $params[] = $tid;
        }

        if (!in_array($user['role'], ['admin', 'manager'])) {
            $where .= " AND assigned_to = ?";
            $params[] = $user['id'];
        }

        $stmt = $this->db->query("SELECT id, lead_number, name, phone, email, status, lead_score, assigned_to FROM leads WHERE $where ORDER BY lead_score DESC LIMIT 20", $params);
        $this->json(['success' => true, 'results' => $stmt->fetchAll() ?: []]);
    }

    // ─── CSV Import ────────────────────────────────────────────────────

    public function importCsv() {
        $user = $this->getUser();
        if (!in_array($user['role'] ?? '', ['admin', 'manager'])) {
            $this->json(['success' => false, 'error' => 'Admin only'], 403);
            return;
        }

        if (empty($_FILES['csv_file'])) {
            $this->json(['success' => false, 'error' => 'No CSV file uploaded'], 400);
            return;
        }

        $file = $_FILES['csv_file'];
        if ($file['error'] !== UPLOAD_ERR_OK) {
            $this->json(['success' => false, 'error' => 'Upload error: ' . $file['error']], 400);
            return;
        }

        // Enforce max file size (10 MB)
        $maxSize = 10 * 1024 * 1024;
        if ($file['size'] > $maxSize) {
            $this->json(['success' => false, 'error' => 'File too large. Maximum 10MB allowed.'], 400);
            return;
        }

        // Validate file extension
        $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        if (!in_array($ext, ['csv', 'txt'], true)) {
            $this->json(['success' => false, 'error' => 'Only CSV and TXT files are allowed'], 400);
            return;
        }

        // Validate MIME type
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mimeType = finfo_file($finfo, $file['tmp_name']);
        finfo_close($finfo);
        if (!in_array($mimeType, ['text/csv', 'text/plain', 'text/x-csv', 'application/vnd.ms-excel', 'text/comma-separated-values'], true)) {
            $this->json(['success' => false, 'error' => 'Invalid file type. Only CSV files are accepted.'], 400);
            return;
        }

        $handle = fopen($file['tmp_name'], 'r');
        if (!$handle) {
            $this->json(['success' => false, 'error' => 'Cannot read CSV file'], 400);
            return;
        }

        $headers = fgetcsv($handle);
        $rows = [];
        $maxRows = 10000; // Prevent DoS via extremely large files
        while (($row = fgetcsv($handle)) !== false) {
            if (count($row) === count($headers)) {
                $rows[] = array_combine($headers, $row);
            }
            if (count($rows) >= $maxRows) {
                fclose($handle);
                $this->json(['success' => false, 'error' => "File exceeds maximum of {$maxRows} rows"], 400);
                return;
            }
        }
        fclose($handle);

        $result = $this->crm->importLeadsFromCsv($rows, $user['id']);
        $this->json($result, $result['success'] ? 201 : 400);
    }

    // ─── Deals Pipeline ──────────────────────────────────────────────

    public function deals() {
        $filters = [
            'stage' => $_GET['stage'] ?? null,
            'assigned_to' => $_GET['assigned_to'] ?? null,
            'date_from' => $_GET['date_from'] ?? null,
            'date_to' => $_GET['date_to'] ?? null,
            'page' => (int)($_GET['page'] ?? 1),
            'per_page' => (int)($_GET['per_page'] ?? 25),
        ];
        $result = $this->crm->getDeals($filters);
        $this->json(['success' => true] + $result);
    }

    public function dealDetail($id) {
        $deal = $this->crm->getDealById($id);
        if (!$deal) {
            $this->json(['success' => false, 'error' => 'Deal not found'], 404);
            return;
        }
        $this->json(['success' => true, 'deal' => $deal]);
    }

    public function createDeal() {
        $input = json_decode(file_get_contents('php://input'), true) ?: $_POST;
        $user = $this->getUser();
        $input['created_by'] = $user['id'];
        if (empty($input['lead_id'])) {
            $this->json(['success' => false, 'error' => 'lead_id required'], 400);
            return;
        }
        $result = $this->crm->createDeal($input);
        $this->json($result, $result['success'] ? 201 : 400);
    }

    public function updateDeal($id) {
        $input = json_decode(file_get_contents('php://input'), true) ?: $_POST;
        $result = $this->crm->updateDeal($id, $input);
        $this->json($result);
    }

    public function moveDealStage($id) {
        $input = json_decode(file_get_contents('php://input'), true) ?: $_POST;
        if (empty($input['stage'])) {
            $this->json(['success' => false, 'error' => 'stage required'], 400);
            return;
        }
        $result = $this->crm->moveDealStage($id, $input['stage']);
        $this->json($result);
    }

    public function deleteDeal($id) {
        $result = $this->crm->deleteDeal($id);
        $this->json($result);
    }

    public function dealPipeline() {
        $summary = $this->crm->getDealPipelineSummary();
        $this->json(['success' => true] + $summary);
    }

    // ─── Score Breakdown ─────────────────────────────────────────────

    public function scoreBreakdown($leadId) {
        $breakdown = $this->crm->getScoreBreakdown($leadId);
        $this->json(['success' => true] + $breakdown);
    }

    // ─── Follow-up Reminders ─────────────────────────────────────────

    public function followUpReminders() {
        $user = $this->getUser();
        $reminders = $this->crm->getFollowUpReminders($user['id'], $user['role'] ?? 'associate');
        $overdueCount = $this->crm->getOverdueRemindersCount($user['id'], $user['role'] ?? 'associate');
        $this->json(['success' => true, 'reminders' => $reminders, 'overdue_count' => $overdueCount]);
    }

    // ─── Bulk Operations ─────────────────────────────────────────────

    public function bulkUpdate() {
        $user = $this->getUser();
        if (!in_array($user['role'] ?? '', ['admin', 'manager'])) {
            $this->json(['success' => false, 'error' => 'Admin only'], 403);
            return;
        }

        $input = json_decode(file_get_contents('php://input'), true) ?: $_POST;
        $leadIds = $input['lead_ids'] ?? [];
        $updates = $input['updates'] ?? [];

        if (empty($leadIds) || empty($updates)) {
            $this->json(['success' => false, 'error' => 'lead_ids and updates required'], 400);
            return;
        }

        $result = $this->crm->bulkUpdateLeads($leadIds, $updates, $user['id']);
        $this->json($result);
    }

    // ─── Timeline ────────────────────────────────────────────────────

    public function leadTimeline($leadId) {
        $limit = (int)($_GET['limit'] ?? 50);
        $timeline = $this->crm->getLeadTimeline($leadId, $limit);
        $this->json(['success' => true, 'timeline' => $timeline]);
    }

    // ─── Commission Calculator ───────────────────────────────────────

    public function commissionEstimate($leadId) {
        $estimate = $this->crm->estimateCommission($leadId);
        $this->json(['success' => true] + $estimate);
    }

    // ─── Analytics ───────────────────────────────────────────────────

    public function sourceAnalytics() {
        $period = $_GET['period'] ?? '30d';
        $result = $this->crm->getSourceAnalytics($period);
        $this->json(['success' => true] + $result);
    }

    public function conversionFunnel() {
        $result = $this->crm->getConversionFunnel();
        $this->json(['success' => true] + $result);
    }

    public function agentPerformance() {
        $result = $this->crm->getAgentPerformance();
        $this->json(['success' => true, 'performance' => $result]);
    }
}
