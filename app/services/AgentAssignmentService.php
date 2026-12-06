<?php

namespace App\Services;

use App\Core\Database\Database;
use App\Services\SecurityService;
use Exception;
use PDO;

use \App\Traits\ServiceTenantTrait;

/**
 * Agent Assignment Service
 * Handles automatic and manual assignment of users/offices to direct users
 */

class AgentAssignmentService
{
    use \App\Traits\ServiceTenantTrait;

    private $db;
    private SecurityService $securityService;

    public function __construct()
    {
        $this->db = Database::getInstance()->getConnection();
        $this->securityService = new SecurityService();
    }

    /**
     * Assign agent to customer based on various criteria
     */
    public function assignAgentToCustomer(int $customerId, array $preferences = []): array
    {
        try {
            // Check if customer already has an assigned agent
            if ($this->hasAssignedAgent($customerId)) {
                return ['success' => false, 'message' => 'Customer already has an assigned agent'];
            }

            // Get customer details
            $customer = $this->getCustomer($customerId);
            if (!$customer) {
                return ['success' => false, 'message' => 'Customer not found'];
            }

            // Find best agent based on criteria
            $agentId = $this->findBestAgent($customer, $preferences);
            
            if (!$agentId) {
                // If no agent found, assign to default office
                return $this->assignToOffice($customerId, $preferences);
            }

            // Perform assignment
            $result = $this->createAssignment($customerId, $agentId, 'agent');

            if ($result['success']) {
                // Send notifications
                $this->sendAssignmentNotifications($customerId, $agentId, 'agent');
                
                // Update agent workload
                $this->updateAgentWorkload($agentId);
            }

            return $result;

        } catch (\Throwable $e) {
            error_log("Agent assignment error: " . $e->getMessage());
            return ['success' => false, 'message' => 'Assignment failed'];
        }
    }

    /** S786: ghost helper called from assignAgentToCustomer() when no agent is
     *  found. The full office-assignment flow already exists below — delegate
     *  to it instead of maintaining a second implementation. */
    private function assignToOffice(int $customerId, array $preferences = []): array
    {
        return $this->assignOfficeToCustomer($customerId, $preferences);
    }

    /**
     * Assign office to customer
     */
    public function assignOfficeToCustomer(int $customerId, array $preferences = []): array
    {
        try {
            // Check if customer already has an assigned office
            if ($this->hasAssignedOffice($customerId)) {
                return ['success' => false, 'message' => 'Customer already has an assigned office'];
            }

            // Find best office based on criteria
            $officeId = $this->findBestOffice($customerId, $preferences);
            
            if (!$officeId) {
                return ['success' => false, 'message' => 'No suitable office found'];
            }

            // Perform assignment
            $result = $this->createAssignment($customerId, $officeId, 'office');

            if ($result['success']) {
                // Send notifications
                $this->sendAssignmentNotifications($customerId, $officeId, 'office');
                
                // Update office workload
                $this->updateOfficeWorkload($officeId);
            }

            return $result;

        } catch (\Throwable $e) {
            error_log("Office assignment error: " . $e->getMessage());
            return ['success' => false, 'message' => 'Office assignment failed'];
        }
    }

    /**
     * Automatic assignment for new customer registration
     */
    public function autoAssignNewCustomer(int $customerId): array
    {
        try {
            $customer = $this->getCustomer($customerId);
            if (!$customer) {
                return ['success' => false, 'message' => 'Customer not found'];
            }

            // Try agent assignment first
            $agentResult = $this->assignAgentToCustomer($customerId, [
                'location' => $customer['city'] ?? '',
                'property_type' => $customer['preferred_property_type'] ?? '',
                'budget_range' => $customer['budget_range'] ?? ''
            ]);

            if ($agentResult['success']) {
                return $agentResult;
            }

            // Fallback to office assignment
            return $this->assignOfficeToCustomer($customerId, [
                'location' => $customer['city'] ?? ''
            ]);

        } catch (\Throwable $e) {
            error_log("Auto assignment error: " . $e->getMessage());
            return ['success' => false, 'message' => 'Auto assignment failed'];
        }
    }

    /**
     * Check if customer has assigned agent
     */
    private function hasAssignedAgent(int $customerId): bool
    {
        $stmt = $this->db->prepare("SELECT id FROM customer_assignments 
                                   WHERE customer_id = :customer_id AND assignment_type = 'agent' 
                                   AND status = 'active'" . $this->tenantSql() . " LIMIT 1");
        $params = ['customer_id' => $customerId];
        if ($this->tenantId() > 1) $params[] = $this->tenantId();
        $stmt->execute($params);
        return (bool)$stmt->fetch();
    }

    /**
     * Check if customer has assigned office
     */
    private function hasAssignedOffice(int $customerId): bool
    {
        $stmt = $this->db->prepare("SELECT id FROM customer_assignments 
                                   WHERE customer_id = :customer_id AND assignment_type = 'office' 
                                   AND status = 'active'" . $this->tenantSql() . " LIMIT 1");
        $params = ['customer_id' => $customerId];
        if ($this->tenantId() > 1) $params[] = $this->tenantId();
        $stmt->execute($params);
        return (bool)$stmt->fetch();
    }

    /**
     * Get customer details
     */
    private function getCustomer(int $customerId): ?array
    {
        $stmt = $this->db->prepare("SELECT * FROM users WHERE id = :customer_id AND role = 'customer'" . $this->tenantSql() . " LIMIT 1");
        $params = ['customer_id' => $customerId];
        if ($this->tenantId() > 1) $params[':stid'] = $this->tenantId();
        $stmt->execute($params);
        return $stmt->fetch() ?: null;
    }

    /**
     * Find best agent for customer
     */
    private function findBestAgent(array $customer, array $preferences): ?int
    {
        $location = $preferences['location'] ?? $customer['city'] ?? '';
        $propertyType = $preferences['property_type'] ?? '';
        $budgetRange = $preferences['budget_range'] ?? '';

        // Build query to find suitable users
        $sql = "SELECT a.*, 
                        COUNT(ca.id) as current_assignments,
                        AVG(ar.rating) as avg_rating,
                        COUNT(p.id) as properties_handled
                 FROM users a
                 LEFT JOIN customer_assignments ca ON a.id = ca.agent_id AND ca.status = 'active'" . $this->tenantSqlForAlias('ca') . "
                 LEFT JOIN agent_reviews ar ON a.id = ar.agent_id" . $this->tenantSqlForAlias('ar') . "
                 LEFT JOIN properties p ON a.id = p.agent_id" . $this->tenantSqlForAlias('p') . "
                 WHERE a.status = 'active' AND a.workload < a.max_workload";

        $params = [];
        
        // Add location filter
        if (!empty($location)) {
            $sql .= " AND (a.service_areas LIKE :location OR a.city = :city)" . $this->tenantSqlForAlias('a');
            $params['location'] = '%' . $location . '%';
            $params['city'] = $location;
        }

        // Add property type filter
        if (!empty($propertyType)) {
            $sql .= " AND a.specializations LIKE :property_type";
            $params['property_type'] = '%' . $propertyType . '%';
        }

        $sql .= " GROUP BY a.user_id
                 ORDER BY (a.priority_score * 0.4 + 
                          (CASE WHEN a.current_assignments < a.max_workload * 0.7 THEN 1 ELSE 0.5 END) * 0.3 +
                          COALESCE(ar.avg_rating, 0) * 0.2 +
                          (CASE WHEN a.experience_years > 3 THEN 1 ELSE 0.5 END) * 0.1) DESC
                 LIMIT 1";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $result = $stmt->fetch();

        return $result ? (int)$result['user_id'] : null;
    }

    /**
     * Find best office for customer
     */
    private function findBestOffice(int $customerId, array $preferences): ?int
    {
        $location = $preferences['location'] ?? '';

        $sql = "SELECT o.*, 
                        COUNT(ca.id) as current_assignments,
                        AVG(orating.rating) as avg_rating
                 FROM offices o
                 LEFT JOIN customer_assignments ca ON o.id = ca.office_id AND ca.status = 'active'" . $this->tenantSqlForAlias('ca') . "
                 LEFT JOIN office_reviews orating ON o.id = orating.office_id" . $this->tenantSqlForAlias('orating') . "
                 WHERE o.status = 'active'" . $this->tenantSqlForAlias('o');

        $params = [];
        
        // Add location filter
        if (!empty($location)) {
            $sql .= " AND (o.service_cities LIKE :location OR o.city = :city)" . $this->tenantSqlForAlias('o');
            $params['location'] = '%' . $location . '%';
            $params['city'] = $location;
        }

        $sql .= " GROUP BY o.id
                 ORDER BY (o.priority_score * 0.5 + 
                          (CASE WHEN o.current_assignments < o.max_customers * 0.8 THEN 1 ELSE 0.5 END) * 0.3 +
                          COALESCE(orating.avg_rating, 0) * 0.2) DESC
                 LIMIT 1";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $result = $stmt->fetch();

        return $result ? (int)$result['id'] : null;
    }

    /**
     * Create assignment record
     */
    private function createAssignment(int $customerId, int $assigneeId, string $assignmentType): array
    {
        try {
            $sql = "INSERT INTO customer_assignments 
                    (customer_id, {$assignmentType}_id, assignment_type, status, assigned_by, assigned_at" . (count($this->tenantInsertData()) > 0 ? ', tenant_id' : '') . ")
                    VALUES (:customer_id, :assignee_id, :assignment_type, 'active', 'system', NOW()" . (count($this->tenantInsertData()) > 0 ? ', :tenant_id' : '') . ")";

            $params = [
                'customer_id' => $customerId,
                'assignee_id' => $assigneeId,
                'assignment_type' => $assignmentType
            ];
            if (!empty($insertData = $this->tenantInsertData())) $params = array_merge($params, $insertData);
            $stmt = $this->db->prepare($sql);
            $success = $stmt->execute($params);

            if ($success) {
                $assignmentId = (int)$this->db->lastInsertId();
                
                return [
                    'success' => true,
                    'assignment_id' => $assignmentId,
                    'message' => ucfirst($assignmentType) . ' assigned successfully'
                ];
            }

            return ['success' => false, 'message' => 'Failed to create assignment'];

        } catch (\Throwable $e) {
            error_log("Assignment creation error: " . $e->getMessage());
            return ['success' => false, 'message' => 'Assignment creation failed'];
        }
    }

    /**
     * Send assignment notifications
     */
    private function sendAssignmentNotifications(int $customerId, int $assigneeId, string $assignmentType): void
    {
        try {
            // Get customer details
            $customerStmt = $this->db->prepare("SELECT name, email FROM users WHERE id = :customer_id" . $this->tenantSql() . " LIMIT 1");
            $cparams = ['customer_id' => $customerId];
            if ($this->tenantId() > 1) $cparams[] = $this->tenantId();
            $customerStmt->execute($cparams);
            $customer = $customerStmt->fetch();

            // Get assignee details
if ($assignmentType === 'agent') {
                $assigneeStmt = $this->db->prepare("SELECT u.name, u.email, u.phone FROM users u 
                                                    WHERE u.id = :assignee_id" . $this->tenantSqlForAlias('u') . " LIMIT 1");
                $aparams = ['assignee_id' => $assigneeId];
                if ($this->tenantId() > 1) $aparams[] = $this->tenantId();
            } else {
                $assigneeStmt = $this->db->prepare("SELECT o.name, o.email, o.phone FROM offices o 
                                                    WHERE o.id = :assignee_id" . $this->tenantSqlForAlias('o') . " LIMIT 1");
                $aparams = ['assignee_id' => $assigneeId];
                if ($this->tenantId() > 1) $aparams[] = $this->tenantId();
            }
            
            $assigneeStmt->execute($aparams);
            $assignee = $assigneeStmt->fetch();

            if ($customer && $assignee) {
                // Notify customer
                $this->createNotification($customerId, 'assignment', 
                    ucfirst($assignmentType) . ' Assigned', 
                    "You have been assigned to {$assignee['name']}. They will contact you soon.");

                // Notify assignee
                $assigneeUserId = $assignmentType === 'agent' ? $assigneeId : null;
                if ($assigneeUserId) {
                    $this->createNotification($assigneeUserId, 'new_customer', 
                        'New Customer Assignment', 
                        "New customer {$customer['name']} has been assigned to you.");
                }
            }

        } catch (\Throwable $e) {
            error_log("Notification sending error: " . $e->getMessage());
        }
    }

    /**
     * Create notification
     */
    private function createNotification(int $userId, string $type, string $title, string $message): void
    {
        $sql = "INSERT INTO notifications (user_id, type, title, message, created_at" . (count($this->tenantInsertData()) > 0 ? ', tenant_id' : '') . ")
                VALUES (:user_id, :type, :title, :message, NOW()" . (count($this->tenantInsertData()) > 0 ? ', :tenant_id' : '') . ")";
        
        $params = [
            'user_id' => $userId,
            'type' => $type,
            'title' => $title,
            'message' => $message
        ];
        if (!empty($insertData = $this->tenantInsertData())) $params = array_merge($params, $insertData);
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
    }

    /**
     * Update agent workload
     */
    private function updateAgentWorkload(int $agentId): void
    {
        $sql = "UPDATE customer_assignments SET updated_at = NOW() WHERE agent_id = :agent_id AND status = 'active'" . $this->tenantSql();
        $stmt = $this->db->prepare($sql);
        $params = [':agent_id' => $agentId];
        if ($this->tenantId() > 1) $params[] = $this->tenantId();
        $stmt->execute($params);
    }

    /**
     * Update office workload
     */
    private function updateOfficeWorkload(int $officeId): void
    {
        $sql = "UPDATE offices SET current_customers = current_customers + 1 WHERE id = :office_id" . $this->tenantSql();
        $stmt = $this->db->prepare($sql);
        $params = [':office_id' => $officeId];
        if ($this->tenantId() > 1) $params[] = $this->tenantId();
        $stmt->execute($params);
    }

    /**
     * Reassign customer to different agent
     */
    public function reassignCustomer(int $customerId, int $newAgentId, string $reason = ''): array
    {
        try {
            // Get current assignment
            $stmt = $this->db->prepare("SELECT * FROM customer_assignments 
                                       WHERE customer_id = :customer_id AND assignment_type = 'agent' 
                                       AND status = 'active' LIMIT 1");
            $stmt->execute(['customer_id' => $customerId]);
            $currentAssignment = $stmt->fetch();

            if (!$currentAssignment) {
                return ['success' => false, 'message' => 'No current agent assignment found'];
            }

            // Deactivate current assignment
$updParams = ['reason' => $reason ?: 'Reassigned', 'assignment_id' => $currentAssignment['id']];
            if ($this->tenantId() > 1) $updParams[] = $this->tenantId();
            $this->db->prepare("UPDATE customer_assignments SET status = 'inactive', 
                               unassigned_at = NOW(), reason = :reason 
                               WHERE id = :assignment_id" . $this->tenantSql())->execute($updParams);

// Update old agent workload
            $wparams = ['agent_id' => $currentAssignment['agent_id']];
            if ($this->tenantId() > 1) $wparams[] = $this->tenantId();
            $this->db->prepare("UPDATE customer_assignments SET updated_at = NOW() WHERE agent_id = :agent_id AND status = 'active'" . $this->tenantSql())->execute($wparams);

            // Create new assignment
            $result = $this->createAssignment($customerId, $newAgentId, 'agent');

            if ($result['success']) {
                // Update new agent workload
                $this->updateAgentWorkload($newAgentId);
                
                // Send notifications
                $this->sendReassignmentNotifications($customerId, $currentAssignment['agent_id'], $newAgentId, $reason);
            }

            return $result;

        } catch (\Throwable $e) {
            error_log("Reassignment error: " . $e->getMessage());
            return ['success' => false, 'message' => 'Reassignment failed'];
        }
    }

    /**
     * Send reassignment notifications
     */
    private function sendReassignmentNotifications(int $customerId, int $oldAgentId, int $newAgentId, string $reason): void
    {
        try {
            // Get details
            $customerStmt = $this->db->prepare("SELECT name FROM users WHERE id = :customer_id" . $this->tenantSql() . " LIMIT 1");
            $cparams = ['customer_id' => $customerId];
            if ($this->tenantId() > 1) $cparams[] = $this->tenantId();
            $customerStmt->execute($cparams);
            $customer = $customerStmt->fetch();

            $oldAgentStmt = $this->db->prepare("SELECT name FROM users WHERE id = :agent_id" . $this->tenantSql() . " LIMIT 1");
            $oparams = ['agent_id' => $oldAgentId];
            if ($this->tenantId() > 1) $oparams[] = $this->tenantId();
            $oldAgentStmt->execute($oparams);
            $oldAgent = $oldAgentStmt->fetch();

            $newAgentStmt = $this->db->prepare("SELECT name FROM users WHERE id = :agent_id" . $this->tenantSql() . " LIMIT 1");
            $nparams = ['agent_id' => $newAgentId];
            if ($this->tenantId() > 1) $nparams[] = $this->tenantId();
            $newAgentStmt->execute($nparams);
            $newAgent = $newAgentStmt->fetch();

            if ($customer && $oldAgent && $newAgent) {
                // Notify customer
                $this->createNotification($customerId, 'reassignment', 
                    'Agent Reassigned', 
                    "You have been reassigned from {$oldAgent['name']} to {$newAgent['name']}.");

                // Notify old agent
                $this->createNotification($oldAgentId, 'reassignment', 
                    'Customer Reassigned', 
                    "Customer {$customer['name']} has been reassigned to another agent.");

                // Notify new agent
                $this->createNotification($newAgentId, 'new_customer', 
                    'Customer Reassigned', 
                    "Customer {$customer['name']} has been reassigned to you.");
            }

        } catch (\Throwable $e) {
            error_log("Reassignment notification error: " . $e->getMessage());
        }
    }

    /**
     * Get assignment history for customer
     */
    public function getAssignmentHistory(int $customerId): array
    {
        $sql = "SELECT ca.*, 
                        CASE 
                            WHEN ca.assignment_type = 'agent' THEN u.name
                            ELSE o.name
                        END as assignee_name,
                        ca.assignment_type
                 FROM customer_assignments ca
                 LEFT JOIN users u ON ca.agent_id = u.id AND ca.assignment_type = 'agent'
                 LEFT JOIN offices o ON ca.office_id = o.id AND ca.assignment_type = 'office'
                 WHERE ca.customer_id = :customer_id" . $this->tenantSqlForAlias('ca') . "
                 ORDER BY ca.created_at DESC";

        $stmt = $this->db->prepare($sql);
        $params = ['customer_id' => $customerId];
        if ($this->tenantId() > 1) $params[] = $this->tenantId();
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    /**
     * Get agent's current assignments
     */
    public function getAgentAssignments(int $agentId): array
    {
        $sql = "SELECT ca.*, u.name as customer_name, u.email as customer_email, u.phone as customer_phone
                FROM customer_assignments ca
                JOIN users u ON ca.customer_id = u.id
                WHERE ca.agent_id = :agent_id AND ca.status = 'active'" . $this->tenantSqlForAlias('ca') . "
                ORDER BY ca.created_at DESC";

        $stmt = $this->db->prepare($sql);
        $params = [':agent_id' => $agentId];
        if ($this->tenantId() > 1) $params[] = $this->tenantId();
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    /**
     * Get office's current assignments
     */
    public function getOfficeAssignments(int $officeId): array
    {
        $sql = "SELECT ca.*, u.name as customer_name, u.email as customer_email
                FROM customer_assignments ca
                JOIN users u ON ca.customer_id = u.id
                WHERE ca.office_id = :office_id AND ca.status = 'active'" . $this->tenantSqlForAlias('ca') . "
                ORDER BY ca.created_at DESC";

        $stmt = $this->db->prepare($sql);
        $params = [':office_id' => $officeId];
        if ($this->tenantId() > 1) $params[] = $this->tenantId();
        $stmt->execute($params);
        return $stmt->fetchAll();
    }
}
