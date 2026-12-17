<?php
namespace App\Services;

use PDO;

use \App\Traits\ServiceTenantTrait;

/**
 * AgentOrchestrator - background agent execution + workflow automation
 */
class AgentOrchestrator
{
    use \App\Traits\ServiceTenantTrait;

    private $db;
    private $pdo;
    public function __construct($db) { $this->db = $db; if (is_object($db) && method_exists($db, "getPdo")) { $this->pdo = $db->getPdo(); } elseif ($db instanceof PDO) { $this->pdo = $db; } else { $this->pdo = $db; } }

    public function listTasks(int $agentId = 0, string $status = ''): array
    {
        try {
            [$frag, $params] = $this->tenantNamedSql();
            $sql = "SELECT t.* FROM agent_tasks t WHERE 1=1" . $frag;
            if ($status) { $sql .= " AND t.status = :s"; $params[':s'] = $status; }
            $sql .= " ORDER BY t.id DESC LIMIT 200";
            $st = $this->db->prepare($sql);
            $st->execute($params);
            return $st->fetchAll(PDO::FETCH_ASSOC);
        } catch (\Throwable $e) {
            error_log("AgentOrchestrator::listTasks error: " . $e->getMessage());
            return [];
        }
    }

    public function createTask(int $agentId, string $type, array $payload, int $priority = 5): array
    {
        // Canonical queue state is 'pending' (live ENUM default); the old
        // 'queued' insert violated the ENUM and the gate rejected every row.
        // Priority is an ENUM(low/medium/high) column — map the int API onto it.
        $priorityEnum = $priority >= 8 ? 'high' : ($priority >= 4 ? 'medium' : 'low');
        $scoped = $this->tenantId() > 1;
        $st = $this->db->prepare("INSERT INTO agent_tasks (agent_id, task_type, task_payload, priority, status" . ($scoped ? ', tenant_id' : '') . ") VALUES (:a, :t, :p, :pr, 'pending'" . ($scoped ? ', :tid' : '') . ")");
        $params = [':a' => $agentId, ':t' => $type, ':p' => json_encode($payload, JSON_UNESCAPED_UNICODE), ':pr' => $priorityEnum];
        if ($scoped) $params[':tid'] = $this->tenantId();
        $st->execute($params);
        return ['ok' => true, 'id' => (int)$this->db->lastInsertId()];
    }

    public function executeTask(int $taskId): array
    {
        $task = $this->getTask($taskId);
        if (!$task) return ['error' => 'Task not found'];
        // Accept canonical 'pending' plus legacy 'queued' rows so a mixed
        // queue drains instead of sticking forever.
        if (!in_array($task['status'], ['pending', 'queued'], true)) return ['error' => 'Task not pending'];

        $this->updateTaskStatus($taskId, 'running');
        $startTime = microtime(true);

        try {
            $result = $this->runTaskLogic($task);
            $duration = (int)((microtime(true) - $startTime) * 1000);

            $scoped = $this->tenantId() > 1;
            $st = $this->db->prepare("INSERT INTO agent_executions (task_id, agent_id, status, result, duration_ms, completed_at" . ($scoped ? ', tenant_id' : '') . ") VALUES (:t, :a, 'success', :r, :d, NOW()" . ($scoped ? ', :tid' : '') . ")");
            $eparams = [':t' => $taskId, ':a' => $task['agent_id'], ':r' => json_encode($result, JSON_UNESCAPED_UNICODE), ':d' => $duration];
            if ($scoped) $eparams[':tid'] = $this->tenantId();
            $st->execute($eparams);
            $execId = (int)$this->db->lastInsertId();

            $this->updateTaskStatus($taskId, 'completed', $execId);
            $this->updateState($task['agent_id'], $task['task_type'], $result);

            return ['ok' => true, 'execution_id' => $execId, 'result' => $result, 'duration_ms' => $duration];
        } catch (\Throwable $e) {
            $scoped = $this->tenantId() > 1;
            $st = $this->db->prepare("INSERT INTO agent_executions (task_id, agent_id, status, error_message, duration_ms, completed_at" . ($scoped ? ', tenant_id' : '') . ") VALUES (:t, :a, 'failed', :e, :d, NOW()" . ($scoped ? ', :tid' : '') . ")");
            $eparams = [':t' => $taskId, ':a' => $task['agent_id'], ':e' => $e->getMessage(), ':d' => (int)((microtime(true) - $startTime) * 1000)];
            if ($scoped) $eparams[':tid'] = $this->tenantId();
            $st->execute($eparams);
            $this->updateTaskStatus($taskId, 'failed');
            return ['ok' => false, 'error' => $e->getMessage()];
        }
    }

    private function runTaskLogic(array $task): array
    {
        $payload = json_decode((string) ($task['task_payload'] ?? $task['payload'] ?? '{}'), true) ?: [];
        switch ($task['task_type']) {
            case 'lead_score':
                require_once __DIR__ . '/AI/AIManager.php';
                $ai = new \App\Services\AI\AIManager($this->db);
                $score = $ai->scoreLead((int)($payload['lead_id'] ?? 0));
                return $score;
            case 'send_notification':
                require_once __DIR__ . '/NotificationService.php';
                $ns = new NotificationService($this->db);
                return $ns->send((int)$payload['user_id'], $payload['channel'] ?? 'email', $payload['subject'] ?? '', $payload['message'] ?? '', $payload);
            case 'price_predict':
                require_once __DIR__ . '/AI/AIManager.php';
                $ai = new \App\Services\AI\AIManager($this->db);
                return $ai->predictPrice((float)$payload['area_sqft'], $payload['location'] ?? '', $payload['property_type'] ?? '');
            case 'generate_forecast':
                require_once __DIR__ . '/AnalyticsService.php';
                $an = new AnalyticsService($this->db);
                return $an->generateForecast($payload['metric'] ?? 'revenue', (int)($payload['periods'] ?? 6));
            default:
                // Honest failure: previously returned a noop array that the
                // caller recorded as a successful execution + completed task.
                throw new \RuntimeException('Unknown task type: ' . $task['task_type']);
        }
    }

    public function updateTaskStatus(int $id, string $status, ?int $executionId = null): array
    {
        // agent_tasks has no completed_at/execution_id columns — status is the record.
        [$frag, $tparams] = $this->tenantNamedSql();
        $sql = "UPDATE agent_tasks SET status = :s WHERE id = :id" . $frag;
        $params = array_merge([':s' => $status, ':id' => $id], $tparams);
        $st = $this->db->prepare($sql);
        $st->execute($params);
        return ['ok' => true];
    }

    public function getTask(int $id): ?array
    {
        [$frag, $tparams] = $this->tenantNamedSql();
        $st = $this->db->prepare("SELECT * FROM agent_tasks WHERE id = :id" . $frag);
        $sparams = array_merge([':id' => $id], $tparams);
        $st->execute($sparams);
        $r = $st->fetch(PDO::FETCH_ASSOC);
        return $r ?: null;
    }

    public function listExecutions(int $taskId = 0, int $limit = 100): array
    {
        try {
            [$frag, $params] = $this->tenantNamedSql();
            $sql = "SELECT e.* FROM agent_executions e WHERE 1=1" . $frag;
            $sql .= " ORDER BY e.id DESC LIMIT :lim";
            $st = $this->db->prepare($sql);
            foreach ($params as $k => $v) $st->bindValue($k, $v);
            $st->bindValue(':lim', $limit, PDO::PARAM_INT);
            $st->execute();
            return $st->fetchAll(PDO::FETCH_ASSOC);
        } catch (\Throwable $e) {
            error_log("AgentOrchestrator::listExecutions error: " . $e->getMessage());
            return [];
        }
    }

    public function updateState(int $agentId, string $context, array $data, int $ttl = 3600): array
    {
        $expires = date('Y-m-d H:i:s', time() + $ttl);
$scoped = $this->tenantId() > 1;
$st = $this->db->prepare("INSERT INTO agent_state (agent_id, context, state_data, expires_at, updated_at" . ($scoped ? ', tenant_id' : '') . ") VALUES (:a, :c, :d, :e, NOW()" . ($scoped ? ', :tid' : '') . ")
                                   ON DUPLICATE KEY UPDATE state_data = VALUES(state_data), expires_at = VALUES(expires_at), updated_at = NOW()");
        $sparams = [':a' => $agentId, ':c' => $context, ':d' => json_encode($data, JSON_UNESCAPED_UNICODE), ':e' => $expires];
        if ($scoped) $sparams[':tid'] = $this->tenantId();
        $st->execute($sparams);
        return ['ok' => true];
    }

    public function getState(int $agentId, string $context): ?array
    {
        [$frag, $tparams] = $this->tenantNamedSql();
        $st = $this->db->prepare("SELECT * FROM agent_state WHERE agent_id = :a AND context = :c AND (expires_at IS NULL OR expires_at > NOW())" . $frag . " ORDER BY updated_at DESC LIMIT 1");
        $sparams = array_merge([':a' => $agentId, ':c' => $context], $tparams);
        $st->execute($sparams);
        $r = $st->fetch(PDO::FETCH_ASSOC);
        if (!$r) return null;
        $r['state_data'] = json_decode($r['state_data'] ?? '{}', true) ?: [];
        return $r;
    }

    public function clearExpiredState(): int
    {
        $st = $this->db->query("DELETE FROM agent_state WHERE updated_at < DATE_SUB(NOW(), INTERVAL 30 DAY)" . $this->tenantSql());
        return (int)($st->rowCount() ?? 0);
    }

    public function listWorkflows(int $limit = 50): array
    {
        try {
            [$frag, $tparams] = $this->tenantNamedSql();
            $st = $this->db->prepare("SELECT * FROM workflow_automations WHERE 1=1" . $frag . " ORDER BY id DESC LIMIT :lim");
            foreach ($tparams as $k => $v) $st->bindValue($k, $v);
            $st->bindValue(':lim', $limit, PDO::PARAM_INT);
            $st->execute();
            return $st->fetchAll(PDO::FETCH_ASSOC);
        } catch (\Throwable $e) {
            error_log("AgentOrchestrator::listWorkflows error: " . $e->getMessage());
            return [];
        }
    }

    public function createWorkflow(string $name, string $trigger, array $steps, ?int $createdBy = null): array
    {
        $scoped = $this->tenantId() > 1;
        $st = $this->db->prepare("INSERT INTO workflow_automations (automation_name, trigger_event, actions, is_active" . ($scoped ? ', tenant_id' : '') . ") VALUES (:n, :t, :s, 1" . ($scoped ? ', :tid' : '') . ")");
        $wparams = [':n' => $name, ':t' => $trigger, ':s' => json_encode($steps, JSON_UNESCAPED_UNICODE)];
        if ($scoped) $wparams[':tid'] = $this->tenantId();
        $st->execute($wparams);
        return ['ok' => true, 'id' => (int)$this->db->lastInsertId()];
    }

    public function triggerWorkflow(string $trigger, array $context): array
    {
        [$frag, $tparams] = $this->tenantNamedSql();
        $st = $this->db->prepare("SELECT * FROM workflow_automations WHERE trigger_event = :t AND is_active = 1" . $frag);
        $wparams = array_merge([':t' => $trigger], $tparams);
        $st->execute($wparams);
        $workflows = $st->fetchAll(PDO::FETCH_ASSOC);

        $results = [];
        foreach ($workflows as $wf) {
            $steps = json_decode($wf['actions'] ?? '[]', true) ?: [];
            $execResults = [];
            foreach ($steps as $step) {
                $execResults[] = $this->executeStep($step, $context);
            }
            // Bookkeeping (previously dead columns): stamp last_run_at and
            // increment run_count for this firing, tenant-scoped to the row.
            try {
                $upd = $this->db->prepare("UPDATE workflow_automations SET last_run_at = NOW(), run_count = run_count + 1 WHERE id = :id AND tenant_id = :tid");
                $upd->execute([':id' => (int) $wf['id'], ':tid' => (int) ($wf['tenant_id'] ?? 1)]);
            } catch (\Throwable $e) {
                error_log('AgentOrchestrator::triggerWorkflow bookkeeping failed: ' . $e->getMessage());
            }
            // Conditions are decoded for transparency but NOT evaluated by
            // this engine — callers must not imply filtering happened.
            $results[] = [
                'workflow' => $wf['automation_name'],
                'id' => $wf['id'],
                'results' => $execResults,
                'conditions' => json_decode($wf['conditions'] ?? '{}', true) ?: [],
                'conditions_evaluated' => false,
            ];
        }
        return ['ok' => true, 'workflows_triggered' => count($workflows), 'results' => $results];
    }

    private function executeStep(array $step, array $context): array
    {
        $type = $step['type'] ?? 'noop';
        try {
            switch ($type) {
                case 'send_email':
                case 'send_sms':
                case 'send_whatsapp':
                case 'send_push':
                    require_once __DIR__ . '/NotificationService.php';
                    $ns = new NotificationService($this->db);
                    $channel = str_replace('send_', '', $type);
                    $userId = (int)($context['user_id'] ?? $step['user_id'] ?? 0);
                    return $ns->send($userId, $channel, $step['subject'] ?? '', $step['message'] ?? '', $step);
                case 'agent_task':
                    $payload = array_merge($step['payload'] ?? [], $context);
                    return $this->createTask((int)($step['agent_id'] ?? 1), $step['task_type'] ?? 'lead_score', $payload, (int)($step['priority'] ?? 5));
                case 'create_lead':
                    $leadParams = [':n' => $context['name'] ?? '', ':e' => $context['email'] ?? '', ':p' => $context['phone'] ?? '', ':s' => $context['source'] ?? 'workflow', ':num' => 'WF-' . date('Ymd') . '-' . substr(uniqid(), -4)];
                    $scoped = $this->tenantId() > 1;
                    $leadSql = "INSERT INTO leads (name, email, phone, source, lead_number" . ($scoped ? ', tenant_id' : '') . ") VALUES (:n, :e, :p, :s, :num" . ($scoped ? ', :tid' : '') . ")";
                    if ($scoped) $leadParams[':tid'] = $this->tenantId();
                    $st = $this->db->prepare($leadSql);
                    $st->execute($leadParams);
                    $newLeadId = (int)$this->db->lastInsertId();
                    // Creation-time smart assignment (fairness-capped, no-op when already assigned).
                    \App\Services\AI\SmartLeadAssignmentService::tryAssignNew($newLeadId);
                    return ['ok' => true, 'lead_id' => $newLeadId];
                default:
                    return ['ok' => true, 'noop' => $type];
            }
        } catch (\Throwable $e) {
            return ['ok' => false, 'error' => $e->getMessage()];
        }
    }

    public function processPendingTasks(int $maxTasks = 50): array
    {
        [$frag, $tparams] = $this->tenantNamedSql();
        $sql = "SELECT id FROM agent_tasks WHERE status IN ('pending', 'queued')" . $frag . " ORDER BY priority DESC, id ASC LIMIT :lim";
        $st = $this->db->prepare($sql);
        foreach ($tparams as $k => $v) $st->bindValue($k, $v);
        $st->bindValue(':lim', $maxTasks, PDO::PARAM_INT);
        $st->execute();
        $ids = $st->fetchAll(PDO::FETCH_COLUMN);

        $results = [];
        foreach ($ids as $id) {
            $results[] = ['task_id' => $id, 'result' => $this->executeTask((int)$id)];
        }
        return ['ok' => true, 'processed' => count($results), 'results' => $results];
    }
}
