<?php

/**
 * Request Middleware Service
 * Custom MVC implementation without Laravel dependencies
 * Handles request middleware management and processing
 */

namespace App\Services;

use App\Core\Database\Database;
use App\Core\Security;
use App\Traits\ServiceTenantTrait;
use Exception;

class RequestMiddlewareService
{
    use ServiceTenantTrait;

    private $db;

    public function __construct()
    {
        $this->db = Database::getInstance();
    }

    /**
     * Get request metadata
     */
    public function getRequestMetadata($request)
    {
        try {
            $metadata = [
                'ip_address' => $request['ip_address'] ?? $_SERVER['REMOTE_ADDR'] ?? 'unknown',
                'user_agent' => $request['user_agent'] ?? $_SERVER['HTTP_USER_AGENT'] ?? 'unknown',
                'method' => $request['method'] ?? $_SERVER['REQUEST_METHOD'] ?? 'GET',
                'path' => $request['path'] ?? $_SERVER['REQUEST_URI'] ?? '/',
                'headers' => $request['headers'] ?? [],
                'body' => $request['body'] ?? [],
                'query_params' => $request['query_params'] ?? [],
                'timestamp' => date('Y-m-d H:i:s'),
                'session_id' => session_id() ?? null
            ];

            return $metadata;

        } catch (\Throwable $e) {
            error_log("Request Metadata Error: " . $e->getMessage());
            return [
                'error' => 'Failed to get request metadata',
                'ip_address' => 'unknown',
                'user_agent' => 'unknown',
                'method' => 'GET',
                'path' => '/',
                'headers' => [],
                'body' => [],
                'query_params' => [],
                'timestamp' => date('Y-m-d H:i:s'),
                'session_id' => null
            ];
        }
    }

    /**
     * Add middleware rule
     */
    public function addMiddlewareRule($rule)
    {
        // middleware_rules is a shell table (name/type/conditions/actions/priority/status columns don't exist).
        return [
            'error' => 'Middleware rules are not available (schema incomplete)',
            'rule' => []
        ];
    }

    /**
     * Get middleware rules
     */
    public function getMiddlewareRules()
    {
        // middleware_rules is a shell table — no rules can be listed.
        return [];
    }

    /**
     * Update middleware rule
     */
    public function updateMiddlewareRule($ruleId, $updateData)
    {
        // middleware_rules is a shell table — updates cannot persist.
        return [
            'error' => 'Failed to update middleware rule',
            'rule' => []
        ];
    }

    /**
     * Delete middleware rule
     */
    public function deleteMiddlewareRule($ruleId)
    {
        try {
            $this->db->execute(
                "DELETE FROM middleware_rules WHERE id = ?" . $this->tenantWhere(),
                array_merge([$ruleId], $this->tVal())
            );

            return [
                'success' => true,
                'deleted_id' => $ruleId,
                'message' => 'Middleware rule deleted successfully'
            ];

        } catch (\Throwable $e) {
            error_log("Delete Middleware Rule Error: " . $e->getMessage());
            return [
                'error' => 'Failed to delete middleware rule',
                'deleted_id' => null
            ];
        }
    }

    /**
     * Test middleware rule
     */
    public function testMiddlewareRule($ruleId, $testData)
    {
        try {
            // Get the rule to test
            $rule = $this->db->fetchOne(
                "SELECT * FROM middleware_rules WHERE id = ?" . $this->tenantWhere() . " LIMIT 1",
                array_merge([$ruleId], $this->tVal())
            );

            if (!$rule) {
                return [
                    'success' => false,
                    'message' => 'Middleware rule not found',
                    'test_result' => null
                ];
            }

            // Simulate middleware processing
            $result = $this->processMiddleware($rule, $testData);

            return [
                'success' => true,
                'message' => 'Middleware rule tested successfully',
                'rule' => $rule,
                'test_result' => $result
            ];

        } catch (\Throwable $e) {
            error_log("Test Middleware Rule Error: " . $e->getMessage());
            return [
                'error' => 'Failed to test middleware rule',
                'test_result' => null
            ];
        }
    }

    /**
     * Process middleware simulation
     */
    private function processMiddleware($rule, $testData)
    {
        $conditions = json_decode($rule['conditions'], true) ?: [];
        $actions = json_decode($rule['actions'], true) ?: [];

        // Check conditions
        foreach ($conditions as $condition) {
            if (!$this->checkCondition($condition, $testData)) {
                return [
                    'passed' => false,
                    'failed_condition' => $condition,
                    'message' => 'Condition failed: ' . $condition['field'] . ' ' . $condition['operator'] . ' ' . $condition['value']
                ];
            }
        }

        // Execute actions if all conditions pass
        $executedActions = [];
        foreach ($actions as $action) {
            $executedActions[] = $this->executeAction($action, $testData);
        }

        return [
            'passed' => true,
            'conditions_checked' => count($conditions),
            'actions_executed' => count($executedActions),
            'executed_actions' => $executedActions
        ];
    }

    /**
     * Check single condition
     */
    private function checkCondition($condition, $testData)
    {
        $field = $condition['field'] ?? '';
        $operator = $condition['operator'] ?? 'equals';
        $value = $condition['value'] ?? '';
        $testValue = $testData[$field] ?? '';

        switch ($operator) {
            case 'equals':
                return $testValue === $value;
            case 'not_equals':
                return $testValue !== $value;
            case 'contains':
                return strpos($testValue, $value) !== false;
            case 'not_contains':
                return strpos($testValue, $value) === false;
            case 'greater_than':
                return is_numeric($testValue) && is_numeric($value) && $testValue > $value;
            case 'less_than':
                return is_numeric($testValue) && is_numeric($value) && $testValue < $value;
            case 'regex':
                return preg_match('/' . $value . '/', $testValue);
            default:
                return false;
        }
    }

    /**
     * Execute action
     */
    private function executeAction($action, $testData)
    {
        $actionType = $action['type'] ?? 'log';
        $target = $action['target'] ?? '';

        switch ($actionType) {
            case 'log':
                $message = 'Action executed: ' . ($action['message'] ?? 'Middleware action');
                error_log($message);
                return ['executed' => true, 'message' => $message];
            case 'modify_request':
                return ['executed' => true, 'message' => 'Request modified'];
            case 'block_request':
                return ['executed' => true, 'message' => 'Request blocked'];
            default:
                return ['executed' => false, 'message' => 'Unknown action type'];
        }
    }
}