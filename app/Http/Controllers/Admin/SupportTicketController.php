<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Admin\AdminController;
use App\Services\CoreFunctionsServiceCustom;
use App\Services\LoggingService;
use App\Core\Database;
use Exception;

/**
 * Support Ticket Controller - Custom MVC Implementation
 * Handles support ticket management operations in Admin panel
 */
class SupportTicketController extends AdminController
{
    private $loggingService;

    public function __construct()
    {
        parent::__construct();
        $this->loggingService = new LoggingService();

        // Register middlewares
        $this->middleware('csrf', ['only' => ['store', 'update', 'destroy']]);
    }

    /**
     * Display support tickets list
     */
    public function index()
    {
        try {
            $search = $_GET['search'] ?? '';
            $status = $_GET['status'] ?? '';
            $priority = $_GET['priority'] ?? '';
            $page = (int)($_GET['page'] ?? 1);
            $perPage = (int)($_GET['per_page'] ?? 20);

            $offset = ($page - 1) * $perPage;

            // Build query
            $sql = "SELECT st.*, 
                           u.name as customer_name,
                           u.email as customer_email,
                           a.name as assigned_agent_name,
                           a.email as assigned_agent_email
                    FROM support_tickets st
                    LEFT JOIN users u ON st.user_id = u.id
                    LEFT JOIN users a ON st.assigned_to = a.id
                    WHERE 1=1";
            $params = [];

            // Tenant scope (tenant >1 bound; tenant 1 unscoped per convention)
            $tid = (int) $this->tenantId();
            if ($tid > 1) {
                $sql .= " AND st.tenant_id = ?";
                $params[] = $tid;
            }

            // Apply filters (support_tickets has `message`, not `description` — the old
            // st.description silently 1054'd every search-filtered list render)
            if (!empty($search)) {
                $sql .= " AND (st.subject LIKE ? OR st.message LIKE ? OR u.name LIKE ? OR u.email LIKE ?)";
                $searchParam = '%' . $search . '%';
                $params[] = $searchParam;
                $params[] = $searchParam;
                $params[] = $searchParam;
                $params[] = $searchParam;
            }

            if (!empty($status)) {
                $sql .= " AND st.status = ?";
                $params[] = $status;
            }

            if (!empty($priority)) {
                $sql .= " AND st.priority = ?";
                $params[] = $priority;
            }

            $sql .= " ORDER BY st.created_at DESC";

            // Count total (same tenant scope as the list above)
            $countSql = "SELECT COUNT(*) as total FROM support_tickets";
            $countParams = [];
            if ($tid > 1) {
                $countSql .= " WHERE tenant_id = ?";
                $countParams[] = $tid;
            }
            $countStmt = $this->db->prepare($countSql);
            $countStmt->execute($countParams);
            $total = (int)($countStmt->fetch()['total'] ?? 0);

            // Apply pagination
            $sql .= " LIMIT ?, ?";
            $params[] = $offset;
            $params[] = $perPage;

            $stmt = $this->db->prepare($sql);
            $stmt->execute($params);
            $tickets = $stmt->fetchAll(\PDO::FETCH_ASSOC);

            $data = [
                'page_title' => 'Support Tickets - APS Dream Home',
                'active_page' => 'support_tickets',
                'tickets' => $tickets,
                'total' => $total,
                'page' => $page,
                'per_page' => $perPage,
                'total_pages' => ceil($total / $perPage),
                'filters' => [
                    'search' => $search,
                    'status' => $status,
                    'priority' => $priority
                ]
            ];

            return $this->render('admin/support_tickets/index', $data);
        } catch (\Throwable $e) {
            $this->loggingService->error("Support Tickets Index error: " . $e->getMessage());
            $this->setFlash('error', 'Failed to load support tickets');
            return $this->redirect('admin/dashboard');
        }
    }

    /**
     * Show the form for creating a new support ticket
     */
    public function create()
    {
        try {
            // Customers and staff are DIFFERENT pools - never overwrite one
            // with the other (the old code re-assigned $users, so the Customer
            // dropdown listed agents only).
            $customers = \App\Models\User::getCustomers('all', ['id', 'name', 'email']);
            $staff = \App\Models\User::getAgents('active', ['admin', 'support', 'associate'], ['id', 'name', 'email']);

            $data = [
                'page_title' => 'Create Support Ticket - APS Dream Home',
                'active_page' => 'support_tickets',
                'customers' => $customers,
                'staff' => $staff,
            ];

            return $this->render('admin/support_tickets/create', $data);
        } catch (\Throwable $e) {
            $this->loggingService->error("Support Ticket Create error: " . $e->getMessage());
            $this->setFlash('error', 'Failed to load ticket form');
            return $this->redirect('admin/support_tickets');
        }
    }

    /**
     * Store a newly created support ticket
     */
    public function store()
    {
        $this->requireAdmin();
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            return $this->jsonError('Invalid request method', 400);
        }

        try {
            $data = $_POST;

            // Validate required fields
            $required = ['customer_id', 'subject', 'description', 'priority'];
            foreach ($required as $field) {
                if (empty($data[$field])) {
                    return $this->jsonError(ucfirst(str_replace('_', ' ', $field)) . ' is required', 400);
                }
            }

            // Validate against the LIVE column enums (support_tickets.priority
            // is low/medium/high; category has no 'billing' member).
            $validPriorities = ['low', 'medium', 'high'];
            if (!in_array($data['priority'], $validPriorities, true)) {
                return $this->jsonError('Invalid priority level', 400);
            }
            $validCategories = ['general', 'payment', 'booking', 'legal', 'technical', 'complaint', 'other'];
            $category = (string) ($data['category'] ?? 'general');
            if (!in_array($category, $validCategories, true)) {
                return $this->jsonError('Invalid category', 400);
            }

            // Tenant + referential checks (M3): customer and assignee must
            // exist in this tenant; tenant_id is written explicitly instead
            // of falling back to the DB default.
            $tid = (int) $this->tenantId();
            $tenantSql = $tid > 1 ? ' AND tenant_id = ?' : '';
            $customerParams = [(int) $data['customer_id']];
            if ($tid > 1) {
                $customerParams[] = $tid;
            }
            $customer = $this->db->fetchOne("SELECT id FROM users WHERE id = ?{$tenantSql} LIMIT 1", $customerParams);
            if (!$customer) {
                return $this->jsonError('Customer not found.', 400);
            }
            $assigneeId = !empty($data['assigned_agent_id']) ? (int) $data['assigned_agent_id'] : null;
            if ($assigneeId !== null) {
                $assigneeParams = [$assigneeId];
                if ($tid > 1) {
                    $assigneeParams[] = $tid;
                }
                $assignee = $this->db->fetchOne("SELECT id FROM users WHERE id = ?{$tenantSql} LIMIT 1", $assigneeParams);
                if (!$assignee) {
                    return $this->jsonError('Assigned agent not found.', 400);
                }
            }

            // Generate ticket number - support_tickets.ticket_number is
            // varchar(20): 'APS' + YmdHis (14) + 3-digit suffix = exactly 20.
            $ticketNumber = 'APS' . date('YmdHis') . mt_rand(100, 999);

            // Insert ticket
            $sql = "INSERT INTO support_tickets 
                    (ticket_number, user_id, subject, message, priority, 
                     category, status, assigned_to, sla_deadline, tenant_id, created_at)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())";

            $stmt = $this->db->prepare($sql);
            $result = $stmt->execute([
                $ticketNumber,
                (int)$data['customer_id'],
                CoreFunctionsServiceCustom::validateInput($data['subject'], 'string'),
                CoreFunctionsServiceCustom::validateInput($data['description'], 'string'),
                $data['priority'],
                $category,
                'open',
                $assigneeId,
                \App\Services\SupportTicketService::slaDeadlineFor((string) $data['priority']),
                $tid
            ]);

            if ($result) {
                $ticketId = $this->db->lastInsertId();

                // Log activity
                $this->loggingService->logUserActivity($_SESSION['user_id'] ?? 0, 'support_ticket_created', [
                    'ticket_id' => $ticketId,
                    'ticket_number' => $ticketNumber,
                    'customer_id' => $data['customer_id']
                ]);

                // Send creation email to customer
                try {
                    if (!empty($data['customer_id'])) {
                        $emailSvc = new \App\Services\Communication\EmailService();
                        $emailSvc->sendSupportTicketCreated((int)$data['customer_id'], [
                            'ticket_number' => $ticketNumber,
                            'subject' => $data['subject'],
                            'description' => $data['description'],
                            'priority' => $data['priority'],
                        ]);
                    }
                } catch (\Throwable $e) {
                    error_log("[SupportTicketController] store email failed: " . $e->getMessage());
                }

                return $this->jsonResponse([
                    'success' => true,
                    'message' => 'Support ticket created successfully',
                    'ticket_id' => $ticketId,
                    'ticket_number' => $ticketNumber
                ]);
            }

            return $this->jsonError('Failed to create support ticket', 500);
        } catch (\Throwable $e) {
            $this->loggingService->error("Support Ticket Store error: " . $e->getMessage());
            return $this->jsonError('Failed to create support ticket', 500);
        }
    }

    /**
     * Display the specified support ticket
     */
    public function show($id)
    {
        try {
            $ticketId = intval($id);
            if ($ticketId <= 0) {
                $this->setFlash('error', 'Invalid ticket ID');
                return $this->redirect('admin/support_tickets');
            }

            $service = new \App\Services\SupportTicketService();
            $ticket = $service->getTicket($ticketId);

            if (!$ticket) {
                $this->setFlash('error', 'Ticket not found');
                return $this->redirect('admin/support_tickets');
            }

            // Get staff members for assignment dropdown
            [$tidSql, $tidParams] = $this->tenantWhere();
            // Assignable pool includes associates/agents (Round-4 verify B:
            // they could never be assigned customer tickets before) and
            // super_admin (previously excluded by omission).
            $staffStmt = $this->db->prepare("SELECT id, name, email, role FROM users WHERE role IN ('super_admin','admin','employee','associate','agent'){$tidSql} ORDER BY name");
            $staffStmt->execute($tidParams);
            $staffMembers = $staffStmt->fetchAll(\PDO::FETCH_ASSOC);

            $data = [
                'page_title' => 'Ticket ' . ($ticket['ticket_number'] ?? '#' . $ticketId) . ' - APS Dream Home',
                'active_page' => 'support_tickets',
                'ticket' => $ticket,
                'replies' => $ticket['replies'] ?? [],
                'staffMembers' => $staffMembers,
            ];

            return $this->render('admin/support_tickets/show', $data);
        } catch (\Throwable $e) {
            $this->loggingService->error("Support Ticket Show error: " . $e->getMessage());
            $this->setFlash('error', 'Failed to load ticket details');
            return $this->redirect('admin/support_tickets');
        }
    }

    /**
     * Show the form for editing the specified support ticket
     */
    public function edit($id)
    {
        try {
            $ticketId = intval($id);
            if ($ticketId <= 0) {
                $this->setFlash('error', 'Invalid ticket ID');
                return $this->redirect('admin/support_tickets');
            }

            // Get ticket details (tenant-scoped like the rest of the desk)
            $tid = (int) $this->tenantId();
            $sql = "SELECT * FROM support_tickets WHERE id = ?";
            $ticketParams = [$ticketId];
            if ($tid > 1) { $sql .= " AND tenant_id = ?"; $ticketParams[] = $tid; }
            $stmt = $this->db->prepare($sql);
            $stmt->execute($ticketParams);
            $ticket = $stmt->fetch(\PDO::FETCH_ASSOC);

            if (!$ticket) {
                $this->setFlash('error', 'Ticket not found');
                return $this->redirect('admin/support_tickets');
            }

            $customers = \App\Models\User::getCustomers('all', ['id', 'name', 'email']);
            $staff = \App\Models\User::getAgents('active', ['admin', 'support', 'associate'], ['id', 'name', 'email']);

            $data = [
                'page_title' => 'Edit Support Ticket - APS Dream Home',
                'active_page' => 'support_tickets',
                'ticket' => $ticket,
                'customers' => $customers,
                'staff' => $staff,
            ];

            return $this->render('admin/support_tickets/edit', $data);
        } catch (\Throwable $e) {
            $this->loggingService->error("Support Ticket Edit error: " . $e->getMessage());
            $this->setFlash('error', 'Failed to load ticket form');
            return $this->redirect('admin/support_tickets');
        }
    }

    /**
     * Update the specified support ticket
     */
    public function update($id)
    {
        $this->requireAdmin();
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            return $this->jsonError('Invalid request method', 400);
        }

        try {
            $ticketId = intval($id);
            if ($ticketId <= 0) {
                return $this->jsonError('Invalid ticket ID', 400);
            }

            $data = $_POST;

            // Check if ticket exists (tenant-scoped like the rest of the desk)
            $tid = (int) $this->tenantId();
            $sql = "SELECT * FROM support_tickets WHERE id = ?";
            $ticketParams = [$ticketId];
            if ($tid > 1) { $sql .= " AND tenant_id = ?"; $ticketParams[] = $tid; }
            $stmt = $this->db->prepare($sql);
            $stmt->execute($ticketParams);
            $ticket = $stmt->fetch(\PDO::FETCH_ASSOC);

            if (!$ticket) {
                return $this->jsonError('Ticket not found', 404);
            }

            // Build update query against the REAL columns (user_id / message /
            // assigned_to - the old names customer_id/description/
            // assigned_agent_id silently 1054'd every edit).
            $updateFields = [];
            $updateValues = [];

            if (isset($data['customer_id']) && $data['customer_id'] !== '') {
                $customerParams = [(int) $data['customer_id']];
                $customerSql = "SELECT id FROM users WHERE id = ?";
                if ($tid > 1) { $customerSql .= " AND tenant_id = ?"; $customerParams[] = $tid; }
                if (!$this->db->fetchOne($customerSql . " LIMIT 1", $customerParams)) {
                    return $this->jsonError('Customer not found.', 400);
                }
                $updateFields[] = "user_id = ?";
                $updateValues[] = (int) $data['customer_id'];
            }

            if (isset($data['subject'])) {
                $updateFields[] = "subject = ?";
                $updateValues[] = CoreFunctionsServiceCustom::validateInput($data['subject'], 'string');
            }

            if (isset($data['description'])) {
                $updateFields[] = "message = ?";
                $updateValues[] = CoreFunctionsServiceCustom::validateInput($data['description'], 'string');
            }

            if (isset($data['priority'])) {
                $validPriorities = ['low', 'medium', 'high'];
                if (in_array($data['priority'], $validPriorities, true)) {
                    $updateFields[] = "priority = ?";
                    $updateValues[] = $data['priority'];
                }
            }

            if (isset($data['category'])) {
                $validCategories = ['general', 'payment', 'booking', 'legal', 'technical', 'complaint', 'other'];
                if (in_array($data['category'], $validCategories, true)) {
                    $updateFields[] = "category = ?";
                    $updateValues[] = $data['category'];
                }
            }

            if (isset($data['status'])) {
                $validStatuses = ['open', 'in_progress', 'waiting_customer', 'resolved', 'closed'];
                if (in_array($data['status'], $validStatuses, true)) {
                    $updateFields[] = "status = ?";
                    $updateValues[] = $data['status'];
                }
            }

            if (array_key_exists('assigned_agent_id', $data)) {
                $assigneeId = !empty($data['assigned_agent_id']) ? (int) $data['assigned_agent_id'] : null;
                if ($assigneeId !== null) {
                    $assigneeParams = [$assigneeId];
                    $assigneeSql = "SELECT id FROM users WHERE id = ?";
                    if ($tid > 1) { $assigneeSql .= " AND tenant_id = ?"; $assigneeParams[] = $tid; }
                    if (!$this->db->fetchOne($assigneeSql . " LIMIT 1", $assigneeParams)) {
                        return $this->jsonError('Assigned agent not found.', 400);
                    }
                }
                $updateFields[] = "assigned_to = ?";
                $updateValues[] = $assigneeId;
            }

            if (empty($updateFields)) {
                return $this->jsonError('No fields to update', 400);
            }

            $updateFields[] = "updated_at = NOW()";
            $updateValues[] = $ticketId;

            $sql = "UPDATE support_tickets SET " . implode(', ', $updateFields) . " WHERE id = ?";
            if ($tid > 1) { $sql .= " AND tenant_id = ?"; $updateValues[] = $tid; }
            $stmt = $this->db->prepare($sql);
            $result = $stmt->execute($updateValues);

            if ($result) {
                // Log activity
                $this->loggingService->logUserActivity($_SESSION['user_id'] ?? 0, 'support_ticket_updated', [
                    'ticket_id' => $ticketId,
                    'changes' => $data
                ]);

                return $this->jsonResponse([
                    'success' => true,
                    'message' => 'Support ticket updated successfully'
                ]);
            }

            return $this->jsonError('Failed to update support ticket', 500);
        } catch (\Throwable $e) {
            $this->loggingService->error("Support Ticket Update error: " . $e->getMessage());
            return $this->jsonError('Failed to update support ticket', 500);
        }
    }

    /**
     * Remove the specified support ticket
     */
    public function destroy($id)
    {
        $this->requireAdmin();
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            return $this->jsonError('Invalid request method', 400);
        }

        try {
            $ticketId = intval($id);
            if ($ticketId <= 0) {
                return $this->jsonError('Invalid ticket ID', 400);
            }

            // Check if ticket exists (tenant-scoped)
            $tid = (int) $this->tenantId();
            $sql = "SELECT * FROM support_tickets WHERE id = ?";
            $ticketParams = [$ticketId];
            if ($tid > 1) { $sql .= " AND tenant_id = ?"; $ticketParams[] = $tid; }
            $stmt = $this->db->prepare($sql);
            $stmt->execute($ticketParams);
            $ticket = $stmt->fetch(\PDO::FETCH_ASSOC);

            if (!$ticket) {
                return $this->jsonError('Ticket not found', 404);
            }

            // Delete ticket and replies
            $this->db->beginTransaction();

            try {
                // Replies live in support_ticket_replies (support_ticket_responses
                // is a legacy shell with no ticket_id column)
                $sql = "DELETE FROM support_ticket_replies WHERE ticket_id = ?";
                $stmt = $this->db->prepare($sql);
                $stmt->execute([$ticketId]);

                // Delete ticket
                $sql = "DELETE FROM support_tickets WHERE id = ?";
                $delParams = [$ticketId];
                if ($tid > 1) { $sql .= " AND tenant_id = ?"; $delParams[] = $tid; }
                $stmt = $this->db->prepare($sql);
                $stmt->execute($delParams);

                $this->db->commit();

                // Log activity
                $this->loggingService->logUserActivity($_SESSION['user_id'] ?? 0, 'support_ticket_deleted', [
                    'ticket_id' => $ticketId,
                    'ticket_number' => $ticket['ticket_number']
                ]);

                return $this->jsonResponse([
                    'success' => true,
                    'message' => 'Support ticket deleted successfully'
                ]);
            } catch (\Throwable $e) {
                $this->db->rollBack();
                throw $e;
            }
        } catch (\Throwable $e) {
            $this->loggingService->error("Support Ticket Destroy error: " . $e->getMessage());
            return $this->jsonError('Failed to delete support ticket', 500);
        }
    }

    /**
     * Get support ticket statistics
     */
    public function getStats()
    {
        $this->requireAdmin();
        try {
            $stats = [];

            // Tenant scope (tenant >1 bound; tenant 1 unscoped per convention)
            $tid = (int) $this->tenantId();
            $where = $tid > 1 ? " WHERE tenant_id = ?" : "";
            $params = $tid > 1 ? [$tid] : [];

            // Total tickets
            $sql = "SELECT COUNT(*) as total FROM support_tickets" . $where;
            $result = $this->db->fetchOne($sql, $params);
            $stats['total_tickets'] = (int)($result['total'] ?? 0);

            // Tickets by status
            $sql = "SELECT status, COUNT(*) as count FROM support_tickets" . $where . " GROUP BY status";
            $result = $this->db->fetchAll($sql, $params);
            $stats['by_status'] = $result ?: [];

            // Tickets by priority
            $sql = "SELECT priority, COUNT(*) as count FROM support_tickets" . $where . " GROUP BY priority";
            $result = $this->db->fetchAll($sql, $params);
            $stats['by_priority'] = $result ?: [];

            // Recent tickets
            $sql = "SELECT * FROM support_tickets" . $where . " ORDER BY created_at DESC LIMIT 10";
            $result = $this->db->fetchAll($sql, $params);
            $stats['recent_tickets'] = $result ?: [];

            return $this->jsonResponse([
                'success' => true,
                'data' => $stats
            ]);
        } catch (\Throwable $e) {
            $this->loggingService->error("Get Support Ticket Stats error: " . $e->getMessage());
            return $this->jsonResponse([
                'success' => false,
                'message' => 'Failed to fetch stats'
            ], 500);
        }
    }

    /**
     * Staff reply to a ticket
     */
    public function reply($id)
    {
        $this->requireAdmin();
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            return $this->jsonError('Invalid request method', 400);
        }
        $this->validateCsrfOrFail();

        try {
            $ticketId = intval($id);
            $message = trim($_POST['message'] ?? '');

            if ($ticketId <= 0) {
                return $this->jsonError('Invalid ticket ID', 400);
            }
            if (empty($message)) {
                return $this->jsonError('Reply message is required', 400);
            }

            $tid = (int) $this->tenantId();
            $sql = "SELECT id FROM support_tickets WHERE id = ?";
            $ticketParams = [$ticketId];
            if ($tid > 1) {
                $sql .= " AND tenant_id = ?";
                $ticketParams[] = $tid;
            }
            $stmt = $this->db->prepare($sql);
            $stmt->execute($ticketParams);
            if (!$stmt->fetch()) {
                return $this->jsonError('Ticket not found', 404);
            }

            $userId = $_SESSION['admin_id'] ?? $_SESSION['user_id'] ?? 0;

            $service = new \App\Services\SupportTicketService();
            $service->addReply($ticketId, $userId, $message, true);

            $this->loggingService->logUserActivity($userId, 'support_ticket_reply', [
                'ticket_id' => $ticketId,
            ]);

            // Send reply email to customer
            try {
                $emailSql = "SELECT st.user_id, st.ticket_number, st.subject FROM support_tickets st WHERE st.id = ?";
                $emailParams = [$ticketId];
                if ($tid > 1) {
                    $emailSql .= " AND st.tenant_id = ?";
                    $emailParams[] = $tid;
                }
                $ticket = $this->db->fetchOne($emailSql, $emailParams);
                if (!empty($ticket['user_id'])) {
                    $emailSvc = new \App\Services\Communication\EmailService();
                    $emailSvc->sendSupportTicketReply($ticket['user_id'], [
                        'ticket_number' => $ticket['ticket_number'],
                        'subject' => $ticket['subject'],
                        'reply_message' => $message,
                        'replied_by' => 'Support Team',
                    ]);
                }
            } catch (\Throwable $e) {
                error_log("[SupportTicketController] reply email failed: " . $e->getMessage());
            }

            $_SESSION['flash_success'] = 'Reply sent successfully!';
            header('Location: ' . (defined('BASE_URL') ? BASE_URL : '') . '/admin/support-tickets/' . $ticketId);
            exit;
        } catch (\Throwable $e) {
            $this->loggingService->error("Support Ticket Reply error: " . $e->getMessage());
            $_SESSION['flash_error'] = 'Failed to send reply.';
            header('Location: ' . (defined('BASE_URL') ? BASE_URL : '') . '/admin/support-tickets/' . $id);
            exit;
        }
    }

    /**
     * Assign ticket to staff member
     */
    public function assign($id)
    {
        $this->requireAdmin();
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            return $this->jsonError('Invalid request method', 400);
        }
        $this->validateCsrfOrFail();

        try {
            $ticketId = intval($id);
            $staffId = !empty($_POST['assigned_to']) ? (int)$_POST['assigned_to'] : null;

            if ($ticketId <= 0) {
                return $this->jsonError('Invalid ticket ID', 400);
            }

            $service = new \App\Services\SupportTicketService();
            $service->assignTicket($ticketId, $staffId);

            $this->loggingService->logUserActivity($_SESSION['user_id'] ?? 0, 'support_ticket_assigned', [
                'ticket_id' => $ticketId,
                'assigned_to' => $staffId,
            ]);

            $_SESSION['flash_success'] = 'Ticket assigned successfully!';
            header('Location: ' . (defined('BASE_URL') ? BASE_URL : '') . '/admin/support-tickets/' . $ticketId);
            exit;
        } catch (\Throwable $e) {
            $this->loggingService->error("Support Ticket Assign error: " . $e->getMessage());
            $_SESSION['flash_error'] = 'Failed to assign ticket.';
            header('Location: ' . (defined('BASE_URL') ? BASE_URL : '') . '/admin/support-tickets/' . $id);
            exit;
        }
    }

    /**
     * Update ticket status
     */
    public function updateStatus($id)
    {
        $this->requireAdmin();
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            return $this->jsonError('Invalid request method', 400);
        }
        $this->validateCsrfOrFail();

        try {
            $ticketId = intval($id);
            $status = trim($_POST['status'] ?? '');

            if ($ticketId <= 0) {
                return $this->jsonError('Invalid ticket ID', 400);
            }

            $validStatuses = ['open', 'in_progress', 'waiting_customer', 'resolved', 'closed'];
            if (!in_array($status, $validStatuses)) {
                return $this->jsonError('Invalid status', 400);
            }

            $service = new \App\Services\SupportTicketService();
            $service->updateStatus($ticketId, $status);

            // Notify the customer of the status change (best-effort:
            // email failure must never block the desk's status update).
            try {
                $ticket = $service->getTicket($ticketId);
                if (!empty($ticket['user_id'])) {
                    $emailSvc = new \App\Services\Communication\EmailService();
                    $emailSvc->sendSupportTicketStatus((int) $ticket['user_id'], [
                        'ticket_id' => $ticket['ticket_number'] ?? $ticketId,
                        'subject' => $ticket['subject'] ?? 'Support Request',
                        'status_label' => ucwords(str_replace('_', ' ', $status)),
                    ]);
                }
            } catch (\Throwable $e) {
                $this->loggingService->error("Support Ticket Status email failed: " . $e->getMessage());
            }

            $this->loggingService->logUserActivity($_SESSION['user_id'] ?? 0, 'support_ticket_status_changed', [
                'ticket_id' => $ticketId,
                'new_status' => $status,
            ]);

            $_SESSION['flash_success'] = 'Ticket status updated to ' . str_replace('_', ' ', $status) . '!';
            header('Location: ' . (defined('BASE_URL') ? BASE_URL : '') . '/admin/support-tickets/' . $ticketId);
            exit;
        } catch (\Throwable $e) {
            $this->loggingService->error("Support Ticket UpdateStatus error: " . $e->getMessage());
            $_SESSION['flash_error'] = 'Failed to update status.';
            header('Location: ' . (defined('BASE_URL') ? BASE_URL : '') . '/admin/support-tickets/' . $id);
            exit;
        }
    }
}
