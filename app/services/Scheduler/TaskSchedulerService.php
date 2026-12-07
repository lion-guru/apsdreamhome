<?php

namespace App\Services\Scheduler;

use App\Core\Database\Database;

/**
 * Task Scheduler Service
 * Cron job management and scheduled tasks
 */
class TaskSchedulerService
{
    private $database;
    private $tenantId;
    
public function __construct()
    {
        $this->database = Database::getInstance();
        $this->tenantId = (int)(\App\Core\Middleware\TenantContext::getId() ?? 0);
        $this->ensureTablesExist();
    }
    
private function getTenantId(): int
    {
        return $this->tenantId;
    }
    
    private function tenantFilter(): string
    {
        return $this->tenantId > 1 ? " AND tenant_id = " . $this->tenantId : "";
    }
    
    private function tenantFilterParams(): array
    {
        return $this->tenantId > 1 ? [$this->tenantId] : [];
    }
    
    /**
     * Ensure scheduler tables exist
     */
    private function ensureTablesExist(): void
    {
        $pdo = $this->database->getConnection();
        
        // Scheduled tasks
        $pdo->exec("CREATE TABLE IF NOT EXISTS scheduled_tasks (
            id INT AUTO_INCREMENT PRIMARY KEY,
            tenant_id INT UNSIGNED NOT NULL DEFAULT 1,
            name VARCHAR(100) NOT NULL,
            description TEXT NULL,
            command VARCHAR(255) NOT NULL,
            schedule VARCHAR(50) NOT NULL,
            timezone VARCHAR(50) DEFAULT 'Asia/Kolkata',
            is_active TINYINT(1) DEFAULT 1,
            last_run_at TIMESTAMP NULL,
            next_run_at TIMESTAMP NULL,
            last_status ENUM('success', 'failed', 'running') NULL,
            last_output TEXT NULL,
            last_error TEXT NULL,
            run_count INT DEFAULT 0,
            fail_count INT DEFAULT 0,
            timeout_seconds INT DEFAULT 300,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            UNIQUE KEY unique_name (name, tenant_id),
            INDEX idx_active (is_active),
            INDEX idx_next_run (next_run_at),
            INDEX idx_tenant (tenant_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        
        // Task execution logs
        $pdo->exec("CREATE TABLE IF NOT EXISTS task_execution_logs (
            id BIGINT AUTO_INCREMENT PRIMARY KEY,
            task_id INT NOT NULL,
            tenant_id INT UNSIGNED NOT NULL DEFAULT 1,
            started_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            finished_at TIMESTAMP NULL,
            status ENUM('success', 'failed', 'timeout', 'killed') NOT NULL,
            output TEXT NULL,
            error TEXT NULL,
            execution_time_seconds INT NULL,
            memory_usage_mb INT NULL,
            INDEX idx_task (task_id),
            INDEX idx_status (status),
            INDEX idx_started (started_at),
            INDEX idx_tenant (tenant_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        
        // Task dependencies
        $pdo->exec("CREATE TABLE IF NOT EXISTS task_dependencies (
            id INT AUTO_INCREMENT PRIMARY KEY,
            task_id INT NOT NULL,
            depends_on_task_id INT NOT NULL,
            tenant_id INT UNSIGNED NOT NULL DEFAULT 1,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            UNIQUE KEY unique_dep (task_id, depends_on_task_id, tenant_id),
            INDEX idx_task (task_id),
            INDEX idx_tenant (tenant_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        
        // Seed default tasks
        $this->seedDefaultTasks();
    }
    
    /**
     * Seed default scheduled tasks
     */
    private function seedDefaultTasks(): void
    {
        $tid = $this->getTenantId();
        $tasks = [
            [
                'backup_database',
                'Database Backup',
                'Daily database backup',
                'App\\Jobs\\BackupDatabaseJob',
                '0 2 * * *', // 2 AM daily
                3600
            ],
            [
                'cleanup_old_data',
                'Cleanup Old Data',
                'Remove old logs and temp files',
                'App\\Jobs\\CleanupJob',
                '0 3 * * 0', // 3 AM Sunday
                1800
            ],
            [
                'send_emi_reminders',
                'Send EMI Reminders',
                'Send EMI due reminders',
                'App\\Jobs\\SendEmiRemindersJob',
                '0 9 * * *', // 9 AM daily
                1800
            ],
            [
                'process_property_alerts',
                'Process Property Alerts',
                'Check and send property alerts',
                'App\\Jobs\\ProcessPropertyAlertsJob',
                '0 */6 * * *', // Every 6 hours
                3600
            ],
            [
                'generate_daily_report',
                'Generate Daily Report',
                'Generate and email daily reports',
                'App\\Jobs\\GenerateDailyReportJob',
                '0 8 * * *', // 8 AM daily
                1800
            ],
            [
                'cleanup_expired_tokens',
                'Cleanup Expired Tokens',
                'Remove expired API tokens',
                'App\\Jobs\\CleanupTokensJob',
                '0 4 * * *', // 4 AM daily
                600
            ],
            [
                'update_search_index',
                'Update Search Index',
                'Refresh property search indices',
                'App\\Jobs\\UpdateSearchIndexJob',
                '0 1 * * *', // 1 AM daily
                3600
            ],
            [
                'send_followup_emails',
                'Send Follow-up Emails',
                'Send lead follow-up emails',
                'App\\Jobs\\SendFollowupEmailsJob',
                '0 10,15 * * *', // 10 AM and 3 PM
                1800
            ]
        ];
        
        try {
            // Live scheduled_tasks.task_type is ENUM(...) NOT NULL with no
            // default — omitting it made every seed insert fail (1364,
            // silently caught). Map each seed to a valid enum value.
            $typeByName = [
                'backup_database' => 'backup',
                'cleanup_old_data' => 'cleanup',
                'send_emi_reminders' => 'notification',
                'process_property_alerts' => 'notification',
                'generate_daily_report' => 'report',
                'cleanup_expired_tokens' => 'cleanup',
                'update_search_index' => 'sync',
                'send_followup_emails' => 'notification',
            ];
            $sql = "INSERT IGNORE INTO scheduled_tasks
                (name, description, command, schedule, timeout_seconds, tenant_id, task_type)
                VALUES (?, ?, ?, ?, ?, ?, ?)";
            $stmt = $this->database->prepare($sql);
            foreach ($tasks as $task) {
                $stmt->execute([
                    $task[0],
                    $task[2],
                    $task[3],
                    $task[4],
                    $task[5],
                    $tid,
                    $typeByName[$task[0]]
                ]);
            }
        } catch (\Throwable $e) {
            // Table schema mismatch - skip seeding
                    error_log("TaskSchedulerService.php: " . $e->getMessage());
        }
    }
    
    /**
     * Get all tasks
     */
    public function getTasks(bool $activeOnly = true): array
    {
        try {
            $tid = $this->getTenantId();
            $sql = "SELECT * FROM scheduled_tasks";
            $params = [];
            $where = [];
            if ($activeOnly) {
                $where[] = "status = 'active'";
            }
            if ($tid > 1) {
                $where[] = "tenant_id = ?";
                $params[] = $tid;
            }
            if ($where) {
                $sql .= " WHERE " . implode(" AND ", $where);
            }
            $sql .= " ORDER BY name ASC";
            
            $stmt = $this->database->prepare($sql);
            $stmt->execute($params);
            return $stmt->fetchAll(\PDO::FETCH_ASSOC);
        } catch (\Throwable $e) {
            return [];
        }
    }
    
    /**
     * Get due tasks
     */
    public function getDueTasks(): array
    {
        try {
            $tid = $this->getTenantId();
            $sql = "SELECT * FROM scheduled_tasks 
                WHERE status = 'active' 
                AND (next_run_at IS NULL OR next_run_at <= NOW())
                AND (last_run_at IS NULL OR status != 'running')";
            $params = [];
            if ($tid > 1) {
                $sql .= " AND tenant_id = ?";
                $params[] = $tid;
            }
            $sql .= " ORDER BY next_run_at ASC";
            
            $stmt = $this->database->prepare($sql);
            $stmt->execute($params);
            return $stmt->fetchAll(\PDO::FETCH_ASSOC);
        } catch (\Throwable $e) {
            return [];
        }
    }
    
    /**
     * Execute task
     */
    public function executeTask(int $taskId): array
    {
        // Get task
        $task = $this->getTask($taskId);
        if (!$task) {
            return ['success' => false, 'error' => 'Task not found'];
        }
        
        // Check dependencies
        $deps = $this->getDependencies($taskId);
        foreach ($deps as $dep) {
            $depTask = $this->getTask($dep['depends_on_task_id']);
            if ($depTask && $depTask['last_status'] !== 'success') {
                return ['success' => false, 'error' => 'Dependency not met: ' . $depTask['name']];
            }
        }
        
        // Update status to running
        $this->updateTaskStatus($taskId, 'running');
        
        // Log execution start
        $logId = $this->logExecutionStart($taskId);
        
        $startTime = microtime(true);
        $startMemory = memory_get_usage(true);
        
        try {
            // Execute the command
            $result = $this->runCommand($task['command']);

            $executionTime = (int) round(microtime(true) - $startTime);
            $memoryUsage = (int) round((memory_get_usage(true) - $startMemory) / 1024 / 1024);

            if (empty($result['success'])) {
                // Executor refused (see runCommand) — record an honest failure
                // instead of the old always-success path.
                $this->updateTaskAfterRun($taskId, 'failed', null, $result['output']);
                $this->logExecutionComplete($logId, 'failed', null, $result['output'], $executionTime, $memoryUsage);
                return [
                    'success' => false,
                    'error' => $result['output'],
                    'execution_time' => $executionTime,
                ];
            }

            // Update task
            $this->updateTaskAfterRun($taskId, 'success', $result['output'], null);
            
            // Log completion
            $this->logExecutionComplete($logId, 'success', $result['output'], null, $executionTime, $memoryUsage);
            
            // Calculate next run
            $this->calculateNextRun($taskId);
            
            return [
                'success' => true,
                'output' => $result['output'],
                'execution_time' => $executionTime,
                'memory_usage' => $memoryUsage
            ];
            
        } catch (\Throwable $e) {
            $executionTime = (int) round(microtime(true) - $startTime);
            
            // Update task
            $this->updateTaskAfterRun($taskId, 'failed', null, $e->getMessage());
            
            // Log failure
            $this->logExecutionComplete($logId, 'failed', null, $e->getMessage(), $executionTime, 0);
            
            return [
                'success' => false,
                'error' => $e->getMessage()
            ];
        }
    }
    
    /**
     * Run due tasks (called by cron)
     */
    public function runScheduler(): array
    {
        $dueTasks = $this->getDueTasks();
        $results = [];
        
        foreach ($dueTasks as $task) {
            $results[] = [
                'task' => $task['name'],
                'result' => $this->executeTask($task['id'])
            ];
        }
        
        return [
            'tasks_executed' => count($dueTasks),
            'results' => $results
        ];
    }
    
/**
     * Create new task
     */
    public function createTask(string $name, string $command, string $schedule, array $options = []): array
    {
        try {
            $tid = $this->getTenantId();
            $sql = "INSERT INTO scheduled_tasks 
                (name, task_type, schedule, command, timezone, is_active, status, configuration, tenant_id)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)";
            
            $stmt = $this->database->prepare($sql);
            $stmt->execute([
                $name,
                $options['task_type'] ?? 'notification',
                $schedule,
                $command,
                $options['timezone'] ?? 'Asia/Kolkata',
                ($options['is_active'] ?? 1) ? 1 : 0,
                ($options['is_active'] ?? 1) ? 'active' : 'inactive',
                json_encode([
                    'description' => $options['description'] ?? null,
                    'timeout' => $options['timeout'] ?? 300
                ]),
                $tid
            ]);
            
            $taskId = $this->database->lastInsertId();
            
            // Calculate first run
            $this->calculateNextRun($taskId);
            
            return [
                'success' => true,
                'task_id' => $taskId
            ];
            
} catch (\Throwable $e) {
            return [
                'success' => false,
                'error' => $e->getMessage()
            ];
        }
    }
    
/**
     * Update task
     */
    public function updateTask(int $taskId, array $data): array
    {
        $tid = $this->getTenantId();
        $allowed = ['name', 'description', 'command', 'schedule', 'is_active', 'timeout_seconds'];
        $updates = [];
        $values = [];
        
        foreach ($data as $key => $value) {
            if (in_array($key, $allowed)) {
                $updates[] = "$key = ?";
                $values[] = $value;
            }
        }
        
        if (empty($updates)) {
            return ['success' => false, 'error' => 'No valid fields to update'];
        }
        
        $values[] = $taskId;
        if ($tid > 1) $values[] = $tid;
        
        $sql = "UPDATE scheduled_tasks SET " . implode(', ', $updates) . " WHERE id = ?";
        if ($tid > 1) $sql .= " AND tenant_id = ?";
        $stmt = $this->database->prepare($sql);
        
        return [
            'success' => $stmt->execute($values)
        ];
    }
    
/**
     * Delete task
     */
    public function deleteTask(int $taskId): bool
    {
        $tid = $this->getTenantId();
        
        // Delete dependencies first
        $depSql = "DELETE FROM task_dependencies WHERE (task_id = ? OR depends_on_task_id = ?)";
        if ($tid > 1) $depSql .= " AND tenant_id = ?";
        $depParams = [$taskId, $taskId];
        if ($tid > 1) $depParams[] = $tid;
        $depStmt = $this->database->prepare($depSql);
        $depStmt->execute($depParams);
        
        // Delete logs
        $logSql = "DELETE FROM task_execution_logs WHERE task_id = ?";
        if ($tid > 1) $logSql .= " AND tenant_id = ?";
        $logParams = [$taskId];
        if ($tid > 1) $logParams[] = $tid;
        $logStmt = $this->database->prepare($logSql);
        $logStmt->execute($logParams);
        
        // Delete task
        $sql = "DELETE FROM scheduled_tasks WHERE id = ?";
        if ($tid > 1) $sql .= " AND tenant_id = ?";
        $params = [$taskId];
        if ($tid > 1) $params[] = $tid;
        $stmt = $this->database->prepare($sql);
        return $stmt->execute($params);
    }
    
    /**
     * Get task execution history
     */
    public function getExecutionHistory(int $taskId, int $limit = 50): array
    {
        $tid = $this->getTenantId();
        $sql = "SELECT * FROM task_execution_logs 
            WHERE task_id = ?";
        $params = [$taskId];
        if ($tid > 1) {
            $sql .= " AND tenant_id = ?";
            $params[] = $tid;
        }
        $sql .= " ORDER BY started_at DESC LIMIT ?";
        $params[] = $limit;
        
        $stmt = $this->database->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(\PDO::FETCH_ASSOC);
    }
    
    /**
     * Get task statistics
     */
    public function getTaskStats(int $taskId): array
    {
        $tid = $this->getTenantId();
        $sql = "SELECT 
            COUNT(*) as total_runs,
            SUM(CASE WHEN status = 'success' THEN 1 ELSE 0 END) as success_count,
            SUM(CASE WHEN status = 'failed' THEN 1 ELSE 0 END) as fail_count,
            AVG(execution_time_seconds) as avg_execution_time,
            MAX(execution_time_seconds) as max_execution_time
            FROM task_execution_logs 
            WHERE task_id = ?";
        $params = [$taskId];
        if ($tid > 1) {
            $sql .= " AND tenant_id = ?";
            $params[] = $tid;
        }
        
        $stmt = $this->database->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetch(\PDO::FETCH_ASSOC);
    }
    
    /**
     * Add dependency
     */
    public function addDependency(int $taskId, int $dependsOnTaskId): bool
    {
        $tid = $this->getTenantId();
        $sql = "INSERT IGNORE INTO task_dependencies (task_id, depends_on_task_id, tenant_id) VALUES (?, ?, ?)";
        $stmt = $this->database->prepare($sql);
        return $stmt->execute([$taskId, $dependsOnTaskId, $tid]);
    }
    
    /**
     * Remove dependency
     */
    public function removeDependency(int $taskId, int $dependsOnTaskId): bool
    {
        $tid = $this->getTenantId();
        $sql = "DELETE FROM task_dependencies WHERE task_id = ? AND depends_on_task_id = ?";
        if ($tid > 1) $sql .= " AND tenant_id = ?";
        $params = [$taskId, $dependsOnTaskId];
        if ($tid > 1) $params[] = $tid;
        $stmt = $this->database->prepare($sql);
        return $stmt->execute($params);
    }
    
/**
     * Get task dependencies
     */
    private function getDependencies(int $taskId): array
    {
        try {
            $tid = $this->getTenantId();
            $sql = "SELECT * FROM task_dependencies WHERE task_id = ?";
            if ($tid > 1) $sql .= " AND tenant_id = ?";
            $params = [$taskId];
            if ($tid > 1) $params[] = $tid;
            $stmt = $this->database->prepare($sql);
            $stmt->execute($params);
            return $stmt->fetchAll(\PDO::FETCH_ASSOC);
        } catch (\Throwable $e) {
            // Gracefully handle dropped table ref
            error_log($e->getMessage());
            return [];
        }
    }
    
    /**
     * Get single task
     */
    private function getTask(int $taskId): ?array
    {
        $tid = $this->getTenantId();
        $sql = "SELECT * FROM scheduled_tasks WHERE id = ?";
        $params = [$taskId];
        if ($tid > 1) {
            $sql .= " AND tenant_id = ?";
            $params[] = $tid;
        }
        $stmt = $this->database->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetch(\PDO::FETCH_ASSOC) ?: null;
    }
    
    /**
     * Update task status
     */
    private function updateTaskStatus(int $taskId, string $status): void
    {
        try {
            $tid = $this->getTenantId();
            // Live schema: status ENUM(active,inactive,failed) vs
            // last_status ENUM(success,failed,running). Run-state values
            // belong in last_status — writing 'running' to status 1265s.
            $column = ($status === 'running' || $status === 'success') ? 'last_status' : 'status';
            $sql = "UPDATE scheduled_tasks SET {$column} = ? WHERE id = ?";
            $params = [$status, $taskId];
            if ($tid > 1) {
                $sql .= " AND tenant_id = ?";
                $params[] = $tid;
            }
            $stmt = $this->database->prepare($sql);
            $stmt->execute($params);
        } catch (\Throwable $e) {
            // Schema mismatch - skip
                    error_log("TaskSchedulerService.php: " . $e->getMessage());
        }
    }
    
    /**
     * Update task after run
     */
    private function updateTaskAfterRun(int $taskId, string $status, ?string $output, ?string $error): void
    {
        try {
            $tid = $this->getTenantId();
            // Live schema: last_status holds success/failed; status stays
            // active/inactive/failed. Persist output/error + counters too
            // (previously dropped — every after-run update 1265'd silently).
            $sql = "UPDATE scheduled_tasks SET
                last_run_at = NOW(),
                last_status = ?,
                last_output = ?,
                last_error = ?,
                run_count = run_count + 1,
                fail_count = fail_count + ?
                WHERE id = ?";
            $params = [$status, $output, $error, $status === 'failed' ? 1 : 0, $taskId];
            if ($tid > 1) {
                $sql .= " AND tenant_id = ?";
                $params[] = $tid;
            }
            
            $stmt = $this->database->prepare($sql);
            $stmt->execute($params);
        } catch (\Throwable $e) {
            // Schema mismatch - skip
                    error_log("TaskSchedulerService.php: " . $e->getMessage());
        }
    }
    
    /**
     * Calculate next run time
     */
    private function calculateNextRun(int $taskId): void
    {
        $task = $this->getTask($taskId);
        if (!$task) return;
        
        $cronExpression = $task['schedule'];
        $nextRun = $this->getNextRunDate($cronExpression);
        
        try {
            $tid = $this->getTenantId();
            $sql = "UPDATE scheduled_tasks SET next_run_at = ? WHERE id = ?";
            $params = [$nextRun, $taskId];
            if ($tid > 1) {
                $sql .= " AND tenant_id = ?";
                $params[] = $tid;
            }
            $stmt = $this->database->prepare($sql);
            $stmt->execute($params);
        } catch (\Throwable $e) {
            // Schema mismatch - skip
                    error_log("TaskSchedulerService.php: " . $e->getMessage());
        }
    }
    
    /**
     * Get next run date from cron expression
     */
    private function getNextRunDate(string $cronExpression): string
    {
        // Simplified - in production use proper cron parser
        // For now, add 1 hour as default
        return date('Y-m-d H:i:s', strtotime('+1 hour'));
    }
    
    /**
     * Log execution start
     */
    private function logExecutionStart(int $taskId): int
    {
        try {
            $tid = $this->getTenantId();
            $sql = "INSERT INTO task_execution_logs (task_id, tenant_id) VALUES (?, ?)";
            $stmt = $this->database->prepare($sql);
            $stmt->execute([$taskId, $tid]);
            return $this->database->lastInsertId();
        } catch (\Throwable $e) {
            // Logging must never break execution (e.g. FK pointing at the
            // legacy `tasks` table instead of scheduled_tasks).
            error_log('TaskSchedulerService logExecutionStart: ' . $e->getMessage());
            return 0;
        }
    }
    
    /**
     * Log execution complete
     */
    private function logExecutionComplete(int $logId, string $status, ?string $output,
        ?string $error, int $executionTime, int $memoryUsage): void
    {
        if ($logId <= 0) {
            return;
        }
        try {
        $tid = $this->getTenantId();
        $sql = "UPDATE task_execution_logs SET 
            finished_at = NOW(),
            status = ?,
            output = ?,
            error = ?,
            execution_time_seconds = ?,
            memory_usage_mb = ?
            WHERE id = ?";
        $params = [$status, $output, $error, $executionTime, $memoryUsage, $logId];
        if ($tid > 1) {
            $sql .= " AND tenant_id = ?";
            $params[] = $tid;
        }

        $stmt = $this->database->prepare($sql);
        $stmt->execute($params);
        } catch (\Throwable $e) {
            error_log('TaskSchedulerService logExecutionComplete: ' . $e->getMessage());
        }
    }
    
    /**
     * Run command
     */
    private function runCommand(string $command): array
    {
        // HONEST FAILURE (2026-12-07): this service never executed commands —
        // it returned mock success while nothing ran. Scheduled work belongs
        // to the master cron runner (scripts/run_all_crons.php) + Windows
        // Task Scheduler; this registry is manual/admin-only until a real
        // executor exists. Report that instead of faking success.
        return [
            'success' => false,
            'output' => 'Executor not implemented: scheduled commands are NOT executed by TaskSchedulerService. Use scripts/run_all_crons.php (Task Scheduler) for scheduled work.',
        ];
    }
    
    /**
     * Get scheduler health
     */
    public function getHealth(): array
    {
        try {
            $tid = $this->getTenantId();
            $sql = "SELECT 
                COUNT(*) as total_tasks,
                SUM(CASE WHEN status = 'active' THEN 1 ELSE 0 END) as active_tasks,
                SUM(CASE WHEN status = 'failed' THEN 1 ELSE 0 END) as failed_tasks,
                SUM(CASE WHEN last_run_at < DATE_SUB(NOW(), INTERVAL 1 DAY) THEN 1 ELSE 0 END) as stale_tasks
                FROM scheduled_tasks";
            $params = [];
            if ($tid > 1) {
                $sql .= " WHERE tenant_id = ?";
                $params[] = $tid;
            }
            
            $stmt = $this->database->query($sql);
            $stats = $stmt->fetch(\PDO::FETCH_ASSOC);
        } catch (\Throwable $e) {
            $stats = ['total_tasks' => 0, 'active_tasks' => 0, 'failed_tasks' => 0, 'stale_tasks' => 0];
        }
        
        return [
            'total_tasks' => $stats['total_tasks'],
            'active_tasks' => $stats['active_tasks'],
            'failed_tasks' => $stats['failed_tasks'],
            'stale_tasks' => $stats['stale_tasks'],
            'executions_24h' => 0,
            'healthy' => $stats['failed_tasks'] == 0 && $stats['stale_tasks'] == 0
        ];
    }
    
    /**
     * Cleanup old logs
     */
    public function cleanupLogs(int $days = 30): int
    {
        $sql = "DELETE FROM task_execution_logs WHERE started_at < DATE_SUB(NOW(), INTERVAL ? DAY)";
        $stmt = $this->database->prepare($sql);
        $stmt->execute([$days]);
        return $stmt->rowCount();
    }
}
