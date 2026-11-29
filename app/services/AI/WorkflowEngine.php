<?php

namespace App\Services\AI;

use App\Core\Database\Database;
use Exception;

/**
 * Workflow Engine Service
 * Visual workflow automation with 12 node types
 */
class WorkflowEngine
{
    use \App\Traits\ServiceTenantTrait;

    private $db;
    private $nodes = [];
    private $connections = [];
    private $context = [];
    private $executionId = null;
    
    // Node type constants
    const NODE_TRIGGER = 'trigger';
    const NODE_HTTP = 'http_request';
    const NODE_DB = 'database';
    const NODE_AI = 'ai_model';
    const NODE_NOTIFICATION = 'notification';
    const NODE_TELECALLING = 'telecalling';
    const NODE_LOGIC = 'logic_gate';
    const NODE_EMAIL = 'email';
    const NODE_SOCIAL = 'social_media';
    const NODE_SMS = 'sms';
    const NODE_CALENDAR = 'calendar';
    const NODE_PAYMENT = 'payment';
    
    public function __construct()
    {
        $this->db = Database::getInstance();
    }
    
    /**
     * Execute a workflow
     */
    public function execute(int $workflowId, array $triggerData = []): array
    {
        try {
            // Get workflow definition
            $workflow = $this->getWorkflow($workflowId);
            if (!$workflow) {
                return ['success' => false, 'message' => 'Workflow not found'];
            }
            
            $this->nodes = json_decode($workflow['nodes_json'], true) ?? [];
            $this->connections = json_decode($workflow['connections_json'], true) ?? [];
            $this->context = $triggerData;
            
            // Create execution record
            $this->executionId = $this->createExecution($workflowId, $triggerData);
            
            // Find trigger nodes
            $triggerNodes = array_filter($this->nodes, fn($n) => $n['type'] === self::NODE_TRIGGER);
            
            $results = [];
            $visited = [];
            foreach ($triggerNodes as $node) {
                $result = $this->processNode($node, $visited, $results);
                $results[] = $result;
            }
            
            $this->updateExecution($this->executionId, 'completed', 'Workflow executed successfully', $this->context);
            
            return ['success' => true, 'execution_id' => $this->executionId, 'results' => $results];
            
        } catch (\Throwable $e) {
            if ($this->executionId) {
                $this->updateExecution($this->executionId, 'failed', $e->getMessage(), $this->context);
            }
            return ['success' => false, 'message' => $e->getMessage()];
        }
    }
    
    /**
     * Process a single node
     */
    private function processNode(array $node, array &$visitedNodes, array &$results): array
    {
        $nodeId = $node['id'];
        
        if (isset($visitedNodes[$nodeId])) {
            return ['success' => true, 'skipped' => true];
        }
        
        $visitedNodes[$nodeId] = true;
        
        $result = $this->runNodeLogic($node);
        
        $this->updateExecution($this->executionId, 'running', "Node {$node['name']} completed", $this->context);
        
        // Process connected nodes
        $outgoing = array_filter($this->connections, fn($c) => $c['source'] === $nodeId);
        foreach ($outgoing as $conn) {
            $targetNode = null;
            foreach ($this->nodes as $n) {
                if ($n['id'] === $conn['target']) {
                    $targetNode = $n;
                    break;
                }
            }
            if ($targetNode) {
                $this->processNode($targetNode, $visitedNodes, $results);
            }
        }
        
        return $result;
    }
    
    /**
     * Run node logic based on type
     */
    private function runNodeLogic(array $node): array
    {
        $type = $node['type'];
        $config = $node['config'] ?? [];
        
        switch ($type) {
            case self::NODE_HTTP:
                return $this->executeHttpNode($config);
            case self::NODE_DB:
                return $this->executeDbNode($config);
            case self::NODE_AI:
                return $this->executeAiNode($config);
            case self::NODE_NOTIFICATION:
                return $this->executeNotificationNode($config);
            case self::NODE_TELECALLING:
                return $this->executeTelecallingNode($config);
            case self::NODE_LOGIC:
                return $this->executeLogicNode($config);
            case self::NODE_EMAIL:
                return $this->executeEmailNode($config);
            case self::NODE_SOCIAL:
                return $this->executeSocialNode($config);
            case self::NODE_SMS:
                return $this->executeSmsNode($config);
            case self::NODE_CALENDAR:
                return $this->executeCalendarNode($config);
            case self::NODE_PAYMENT:
                return $this->executePaymentNode($config);
            default:
                return ['success' => false, 'message' => "Unknown node type: $type"];
        }
    }
    
    private function executeHttpNode(array $config): array
    {
        $url = $config['url'] ?? '';
        $method = $config['method'] ?? 'GET';
        $headers = $config['headers'] ?? [];
        $body = $config['body'] ?? null;
        
        // Replace variables in URL/body
        $url = $this->replaceVariables($url);
        if ($body) $body = $this->replaceVariables($body);
        
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CUSTOMREQUEST => $method,
            CURLOPT_HTTPHEADER => $headers,
            CURLOPT_POSTFIELDS => $body,
            CURLOPT_TIMEOUT => 30
        ]);
        
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        
        $outputVar = $config['output_variable'] ?? 'http_response';
        $this->context[$outputVar] = $response;
        
        return ['success' => $httpCode >= 200 && $httpCode < 300, 'status_code' => $httpCode, 'response' => $response];
    }
    
    private function executeDbNode(array $config): array
    {
        $query = $this->replaceVariables($config['query'] ?? '');
        $params = $config['params'] ?? [];
        
        // Replace variables in params
        foreach ($params as $key => $value) {
            $params[$key] = $this->replaceVariables($value);
        }
        
        try {
            if (stripos($query, 'SELECT') === 0) {
                $result = $this->db->fetchAll($query, $params);
            } else {
                $stmt = $this->db->query($query, $params);
                $result = ['affected_rows' => $stmt->rowCount(), 'insert_id' => $this->db->lastInsertId()];
            }
            
            $outputVar = $config['output_variable'] ?? 'db_result';
            $this->context[$outputVar] = $result;
            
            return ['success' => true, 'result' => $result];
        } catch (\Throwable $e) {
            return ['success' => false, 'message' => $e->getMessage()];
        }
    }
    
private function executeAiNode(array $config): array
    {
        // Integration with existing AI services
        $prompt = $this->replaceVariables($config['prompt'] ?? '');
        $task = $config['task'] ?? 'analyze';
        
        try {
            // Use existing AIGateway for AI processing
            $aiGateway = \App\Services\AI\AIGateway::getInstance();
            $result = $aiGateway->process($prompt, $task, ['type' => 'analysis']);
            
            $outputVar = $config['output_variable'] ?? 'ai_result';
            $this->context[$outputVar] = $result;
            
            return ['success' => true, 'result' => $result];
        } catch (\Throwable $e) {
            return ['success' => false, 'message' => $e->getMessage()];
        }
    }
    
    private function executeNotificationNode(array $config): array
    {
        $type = $config['type'] ?? 'push';
        $title = $this->replaceVariables($config['title'] ?? '');
        $message = $this->replaceVariables($config['message'] ?? '');
        $recipients = $config['recipients'] ?? [];
        
        // Use existing notification services
        try {
            if ($type === 'push') {
                $pushService = new \App\Services\Communication\PushSender();
                foreach ($recipients as $recipient) {
                    $pushService->sendToUser((int)$recipient, $title, $message);
                }
            }
            
            return ['success' => true, 'sent' => count($recipients)];
        } catch (\Throwable $e) {
            return ['success' => false, 'message' => $e->getMessage()];
        }
    }
    
    private function executeTelecallingNode(array $config): array
    {
        $scriptId = $config['script_id'] ?? 0;
        $leadId = $this->replaceVariables($config['lead_id'] ?? '');
        $phone = $this->replaceVariables($config['phone'] ?? '');
        
try {
            $tenantIns = $this->tenantInsertData();
            $insCols = array_merge(['lead_id', 'script_id', 'phone', 'scheduled_date', 'scheduled_time', 'priority', 'status'], array_keys($tenantIns));
            $insVals = array_merge([$leadId, $scriptId, $phone, 'CURDATE()', 'CURTIME()', 'high', 'pending'], array_values($tenantIns));
            $colStr = implode(', ', $insCols);
            $placeholders = implode(', ', array_fill(0, count($insVals), '?'));
            $this->db->query("INSERT INTO ai_calling_schedule ($colStr) VALUES ($placeholders)", $insVals);

            return ['success' => true, 'call_id' => $this->db->lastInsertId()];
        } catch (\Throwable $e) {
            return ['success' => false, 'message' => $e->getMessage()];
        }
    }
    
    private function executeLogicNode(array $config): array
    {
        $condition = (string) ($config['condition'] ?? '');
        $trueNode = $config['true_node'] ?? null;
        $falseNode = $config['false_node'] ?? null;
        
        // Condition is evaluated by a strict whitelisted expression parser —
        // never by eval().  Trigger data is substituted as json_encode-quoted
        // atoms (injection-proof) and the resulting text is tokenised against
        // a grammar of numbers, strings, booleans and comparison operators.
        $result = false;
        try {
            $result = $this->evaluateCondition($condition);
        } catch (\Throwable $e) {
            return ['success' => false, 'message' => 'Logic evaluation failed'];
        }
        
        $this->context['logic_result'] = $result;
        
        // Return which branch to follow
        return [
            'success' => true,
            'branch' => $result ? 'true' : 'false',
            'next_node' => $result ? $trueNode : $falseNode
        ];
    }
    
    /**
     * Strict whitelisted expression evaluator (no eval(), ever).
     *
     * Substitutes {{key}} / {{context.key}} placeholders (and legacy raw
     * key occurrences) with json_encode-quoted atoms, then tokenises the
     * result against a grammar of numbers, strings, booleans, null,
     * parenthesised groups and comparison/logical operators only.
     * Anything else fails closed (throws) instead of executing.
     */
    private function evaluateCondition(string $expr): bool
    {
        // Substitute context atoms.  json_encode() always yields a valid
        // PHP atom: 72 -> "72", "O'Connor" -> "\"O'Connor\"", true -> "true".
        foreach ($this->context as $key => $value) {
            if ($key === '') {
                continue;
            }
            $atom = json_encode($value);
            if ($atom === false) {
                $atom = 'null';
            }
            // Only atoms that json_encode produces are safe; arrays/objects
            // produce [...] / {...} which the tokenizer will reject on.
            $expr = str_replace('{{' . $key . '}}', $atom, $expr);
            $expr = str_replace('{{context.' . $key . '}}', $atom, $expr);
            $expr = str_replace($key, $atom, $expr); // legacy raw-key substitution
        }

        $expr = trim($expr);
        if ($expr === '') {
            return false;
        }
        if (strlen($expr) > 500) {
            throw new \RuntimeException('Condition too long');
        }

        $tokens = $this->tokenizeCondition($expr);
        $this->condPos = 0;
        $value = $this->parseCondOr($tokens);
        if ($this->condPos < count($tokens)) {
            throw new \RuntimeException('Unexpected token in condition');
        }
        return (bool) $value;
    }

    /** Tokenise condition text; anything illegal throws. */
    private function tokenizeCondition(string $expr): array
    {
        $tokens = [];
        $len = strlen($expr);
        $i = 0;

        while ($i < $len) {
            $ch = $expr[$i];

            if (ctype_space($ch)) {
                $i++;
                continue;
            }

            // Numbers (including optional leading minus and decimals)
            if (preg_match('/\A-?(?:\d+(?:\.\d+)?|\.\d+)/', substr($expr, $i), $m)) {
                $tokens[] = ['t' => 'num', 'v' => (float) $m[0]];
                $i += strlen($m[0]);
                continue;
            }

            // Strings (double-quoted, JSON-compatible escapes)
            if ($ch === '"') {
                $j = $i + 1;
                while ($j < $len) {
                    if ($expr[$j] === '\\') {
                        $j += 2;
                        continue;
                    }
                    if ($expr[$j] === '"') {
                        break;
                    }
                    $j++;
                }
                if ($j >= $len) {
                    throw new \RuntimeException('Unterminated string in condition');
                }
                $decoded = json_decode(substr($expr, $i, $j - $i + 1));
                if (!is_string($decoded)) {
                    throw new \RuntimeException('Invalid string in condition');
                }
                $tokens[] = ['t' => 'str', 'v' => $decoded];
                $i = $j + 1;
                continue;
            }

            // Operators / parens (longest first)
            $matched = false;
            foreach (['>=', '<=', '==', '!=', '&&', '||', '>', '<', '!', '(', ')'] as $op) {
                if (isset($expr[$i]) && substr_compare($expr, $op, $i, strlen($op)) === 0) {
                    $tokens[] = ['t' => 'op', 'v' => $op];
                    $i += strlen($op);
                    $matched = true;
                    break;
                }
            }
            if ($matched) {
                continue;
            }

            // Constants
            if (preg_match('/\A(true|false|null)\b/i', substr($expr, $i), $m)) {
                $cv = strtolower($m[1]);
                $tokens[] = ['t' => 'const', 'v' => $cv === 'true' ? true : ($cv === 'false' ? false : null)];
                $i += strlen($m[0]);
                continue;
            }

            throw new \RuntimeException('Illegal character in condition at offset ' . $i);
        }

        return $tokens;
    }

    /** Recursive-descent parser (or -> and -> comparison -> not -> primary). */
    private $condPos = 0;

    private function parseCondOr(array $tokens)
    {
        $v = $this->parseCondAnd($tokens);
        while (($tokens[$this->condPos]['v'] ?? null) === '||') {
            $this->condPos++;
            $r = $this->parseCondAnd($tokens);
            $v = (bool) $v || (bool) $r;
        }
        return $v;
    }

    private function parseCondAnd(array $tokens)
    {
        $v = $this->parseCondCmp($tokens);
        while (($tokens[$this->condPos]['v'] ?? null) === '&&') {
            $this->condPos++;
            $r = $this->parseCondCmp($tokens);
            $v = (bool) $v && (bool) $r;
        }
        return $v;
    }

    private function parseCondCmp(array $tokens)
    {
        $v = $this->parseCondNot($tokens);
        $op = $tokens[$this->condPos]['v'] ?? null;
        if (in_array($op, ['>=', '<=', '==', '!=', '>', '<'], true)) {
            $this->condPos++;
            $r = $this->parseCondNot($tokens);
            switch ($op) {
                case '>=': return $this->condCompare($v, $r) >= 0;
                case '<=': return $this->condCompare($v, $r) <= 0;
                case '>':  return $this->condCompare($v, $r) > 0;
                case '<':  return $this->condCompare($v, $r) < 0;
                case '==': return $v == $r;
                case '!=': return $v != $r;
            }
        }
        return $v;
    }

    private function condCompare($a, $b): int
    {
        if (is_numeric($a) && is_numeric($b)) {
            return ((float) $a <=> (float) $b);
        }
        return strcmp((string) $a, (string) $b);
    }

    private function parseCondNot(array $tokens)
    {
        if (($tokens[$this->condPos]['v'] ?? null) === '!') {
            $this->condPos++;
            return !$this->parseCondNot($tokens);
        }
        return $this->parseCondPrimary($tokens);
    }

    private function parseCondPrimary(array $tokens)
    {
        $t = $tokens[$this->condPos] ?? null;
        if (!$t) {
            throw new \RuntimeException('Unexpected end of condition');
        }
        if ($t['t'] === 'op' && $t['v'] === '(') {
            $this->condPos++;
            $v = $this->parseCondOr($tokens);
            if (($tokens[$this->condPos]['v'] ?? null) !== ')') {
                throw new \RuntimeException('Missing closing parenthesis in condition');
            }
            $this->condPos++;
            return $v;
        }
        if (in_array($t['t'], ['num', 'str', 'const'], true)) {
            $this->condPos++;
            return $t['v'];
        }
        throw new \RuntimeException('Unexpected token in condition');
    }
    
    private function executeEmailNode(array $config): array
    {
        $to = $this->replaceVariables($config['to'] ?? '');
        $subject = $this->replaceVariables($config['subject'] ?? '');
        $template = $config['template'] ?? 'default';
        $data = $config['data'] ?? [];
        
        // Replace variables in data
        foreach ($data as $key => $value) {
            $data[$key] = $this->replaceVariables($value);
        }
        
        try {
            $emailService = new \App\Services\Communication\EmailService();
            $emailService->send($to, $subject, $template, $data);
            
            return ['success' => true];
        } catch (\Throwable $e) {
            return ['success' => false, 'message' => $e->getMessage()];
        }
    }
    
    private function executeSocialNode(array $config): array
    {
        $platform = $config['platform'] ?? 'facebook';
        $content = $this->replaceVariables($config['content'] ?? '');
        $imageUrl = $config['image_url'] ?? null;
        $accountId = $config['account_id'] ?? 1;
        
        try {
            $socialService = new \App\Services\SocialMediaService();
            $result = $socialService->createPost(['id' => $accountId], [
                'platform' => $platform,
                'post_content' => $content,
                'image_url' => $imageUrl,
                'status' => 'published'
            ]);
            
            return ['success' => true, 'post_id' => $result];
        } catch (\Throwable $e) {
            return ['success' => false, 'message' => $e->getMessage()];
        }
    }
    
    private function executeSmsNode(array $config): array
    {
        $to = $this->replaceVariables($config['to'] ?? '');
        $message = $this->replaceVariables($config['message'] ?? '');
        $template = $config['template'] ?? null;
        
        try {
            $smsService = new \App\Services\Communication\SMSService();
            $smsService->sendSMS($to, $message, $template);
            
            return ['success' => true];
        } catch (\Throwable $e) {
            return ['success' => false, 'message' => $e->getMessage()];
        }
    }
    
    private function executeCalendarNode(array $config): array
    {
        $action = $config['action'] ?? 'create'; // create, update, delete
        $title = $this->replaceVariables($config['title'] ?? '');
        $start = $this->replaceVariables($config['start_time'] ?? '');
        $end = $this->replaceVariables($config['end_time'] ?? '');
        $attendees = $config['attendees'] ?? [];
        
        try {
            $meetingService = new \App\Services\MeetingService();
            
            if ($action === 'create') {
                $result = $meetingService->createMeeting([
                    'title' => $title,
                    'start_time' => $start,
                    'end_time' => $end,
                    'attendees' => $attendees
                ]);
            }
            
            return ['success' => true, 'meeting_id' => $result['id'] ?? null];
        } catch (\Throwable $e) {
            return ['success' => false, 'message' => $e->getMessage()];
        }
    }
    
    private function executePaymentNode(array $config): array
    {
        $amount = $this->replaceVariables($config['amount'] ?? '0');
        $currency = $config['currency'] ?? 'INR';
        $method = $config['method'] ?? 'razorpay';
        $description = $this->replaceVariables($config['description'] ?? '');
        
        try {
            $paymentService = new \App\Services\Payment\PaymentGatewayService();
            $order = $paymentService->createOrder((float)$amount, $currency, $description);
            
            $outputVar = $config['output_variable'] ?? 'payment_order';
            $this->context[$outputVar] = $order;
            
            return ['success' => true, 'order' => $order];
        } catch (\Throwable $e) {
            return ['success' => false, 'message' => $e->getMessage()];
        }
    }
    
    private function replaceVariables(string $text): string
    {
        foreach ($this->context as $key => $value) {
            $text = str_replace("{{$key}}", is_array($value) ? json_encode($value) : (string)$value, $text);
            $text = str_replace("{{context.$key}}", is_array($value) ? json_encode($value) : (string)$value, $text);
        }
        return $text;
    }
    
private function createExecution(int $workflowId, array $triggerData): int
    {
        $tenantIns = $this->tenantInsertData();
        $insCols = array_merge(['workflow_id', 'trigger_data', 'status', 'context', 'started_at'], array_keys($tenantIns));
        $insVals = array_merge([$workflowId, json_encode($triggerData), 'running', json_encode($triggerData)], array_values($tenantIns));
        $colStr = implode(', ', $insCols);
        $placeholders = implode(', ', array_fill(0, count($insVals), '?'));
        $this->db->query("INSERT INTO workflow_executions ($colStr) VALUES ($placeholders)", $insVals);

        return $this->db->lastInsertId();
    }

    private function updateExecution(int $executionId, string $status, string $log, array $context): void
    {
        $tenantSql = $this->tenantSql();
        $tenantParam = $this->tenantId() > 1 ? [$this->tenantId()] : [];
        $this->db->query("
            UPDATE workflow_executions
            SET status = ?, log = CONCAT(IFNULL(log, ''), ?, '\\n'), context = ?, updated_at = NOW()
            WHERE id = ?{$tenantSql}
        ", array_merge([$status, $log, json_encode($context), $executionId], $tenantParam));
    }

    private function getWorkflow(int $id): ?array
    {
        $tenantSql = $this->tenantSql();
        $tenantParam = $this->tenantId() > 1 ? [$this->tenantId()] : [];
        return $this->db->fetch("SELECT * FROM workflows WHERE id = ? AND is_active = 1{$tenantSql}" . ($tenantParam ? ' LIMIT 1' : ' LIMIT 1'), array_merge([$id], $tenantParam));
    }
    
    // CRUD methods for workflow definitions
public function createWorkflow(array $data): array
    {
        try {
            $tenantIns = $this->tenantInsertData();
            $insCols = array_merge(['name', 'description', 'nodes_json', 'connections_json', 'is_active', 'created_by'], array_keys($tenantIns));
            $insVals = array_merge([$data['name'], $data['description'] ?? '', json_encode($data['nodes'] ?? []), json_encode($data['connections'] ?? []), 1, $data['created_by'] ?? 0], array_values($tenantIns));
            $colStr = implode(', ', $insCols);
            $placeholders = implode(', ', array_fill(0, count($insVals), '?'));
            $this->db->query("INSERT INTO workflows ($colStr) VALUES ($placeholders)", $insVals);

            return ['success' => true, 'id' => $this->db->lastInsertId()];
        } catch (\Throwable $e) {
            return ['success' => false, 'message' => $e->getMessage()];
        }
    }

    public function getAllWorkflows(): array
    {
        try {
            $tenantSql = $this->tenantSql();
            $tenantParam = $this->tenantId() > 1 ? [$this->tenantId()] : [];
            return $this->db->fetchAll("SELECT * FROM workflows WHERE is_active = 1{$tenantSql} ORDER BY created_at DESC", $tenantParam) ?? [];
        } catch (\Throwable $e) {
            return [];
        }
    }
}