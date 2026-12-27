<?php

if (php_sapi_name() !== 'cli') { http_response_code(403); exit('CLI only'); }

/**
 * migrate_agentic_tables.php — durable schema for the Agentic AI tables (idempotent).
 *
 * These five tables used to be created at runtime by
 * AgenticAIController::ensureAgentTables(), whose inline DDL was stale: it
 * never declared tenant_id, while the controller and the orchestrator query
 * and insert with tenant_id. This script owns the schema instead:
 *   - missing table  → CREATE TABLE (canonical definition, with tenant_id)
 *   - existing table → ALTER TABLE ADD COLUMN for any missing column
 *   - existing table → ALTER TABLE ADD INDEX for any missing index
 *
 * Usage: php scripts/migrate_agentic_tables.php
 */

require __DIR__ . '/../config/bootstrap.php';

$pdo = App\Core\Database\Database::getInstance()->getConnection();
$dbName = $pdo->query('SELECT DATABASE()')->fetchColumn();

$definitions = [
    'agent_task_logs' => [
        'ddl' => "CREATE TABLE IF NOT EXISTS `agent_task_logs` (
            `id` int(11) NOT NULL AUTO_INCREMENT,
            `tenant_id` int(10) unsigned NOT NULL DEFAULT 1,
            `agent_type` varchar(50) NOT NULL,
            `task_name` varchar(200) NOT NULL,
            `task_data` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`task_data`)),
            `status` varchar(20) NOT NULL DEFAULT 'pending',
            `result` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`result`)),
            `confidence` float DEFAULT 0,
            `triggered_by` int(11) DEFAULT NULL,
            `started_at` datetime DEFAULT NULL,
            `completed_at` datetime DEFAULT NULL,
            `created_at` datetime NOT NULL,
            PRIMARY KEY (`id`),
            KEY `idx_agent` (`agent_type`),
            KEY `idx_status` (`status`),
            KEY `idx_date` (`created_at`),
            KEY `idx_agent_task_logs_tenant_id` (`tenant_id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci",
        'columns' => [
            'tenant_id' => "int(10) unsigned NOT NULL DEFAULT 1",
            'agent_type' => "varchar(50) NOT NULL",
            'task_name' => "varchar(200) NOT NULL",
            'task_data' => "longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL",
            'status' => "varchar(20) NOT NULL DEFAULT 'pending'",
            'result' => "longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL",
            'confidence' => "float DEFAULT 0",
            'triggered_by' => "int(11) DEFAULT NULL",
            'started_at' => "datetime DEFAULT NULL",
            'completed_at' => "datetime DEFAULT NULL",
            'created_at' => "datetime NOT NULL",
        ],
        'indexes' => [
            'idx_agent' => '`agent_type`',
            'idx_status' => '`status`',
            'idx_date' => '`created_at`',
            'idx_agent_task_logs_tenant_id' => '`tenant_id`',
        ],
    ],
    'agent_insights' => [
        'ddl' => "CREATE TABLE IF NOT EXISTS `agent_insights` (
            `id` int(11) NOT NULL AUTO_INCREMENT,
            `tenant_id` int(10) unsigned NOT NULL DEFAULT 1,
            `agent_type` varchar(50) NOT NULL,
            `insight_type` varchar(50) NOT NULL,
            `title` varchar(200) NOT NULL,
            `summary` text DEFAULT NULL,
            `data` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`data`)),
            `priority` varchar(10) DEFAULT 'normal',
            `is_read` tinyint(1) DEFAULT 0,
            `created_at` datetime NOT NULL,
            PRIMARY KEY (`id`),
            KEY `idx_agent` (`agent_type`),
            KEY `idx_date` (`created_at`),
            KEY `idx_agent_insights_tenant_id` (`tenant_id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci",
        'columns' => [
            'tenant_id' => "int(10) unsigned NOT NULL DEFAULT 1",
            'agent_type' => "varchar(50) NOT NULL",
            'insight_type' => "varchar(50) NOT NULL",
            'title' => "varchar(200) NOT NULL",
            'summary' => "text DEFAULT NULL",
            'data' => "longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL",
            'priority' => "varchar(10) DEFAULT 'normal'",
            'is_read' => "tinyint(1) DEFAULT 0",
            'created_at' => "datetime NOT NULL",
        ],
        'indexes' => [
            'idx_agent' => '`agent_type`',
            'idx_date' => '`created_at`',
            'idx_agent_insights_tenant_id' => '`tenant_id`',
        ],
    ],
    'agent_escalations' => [
        'ddl' => "CREATE TABLE IF NOT EXISTS `agent_escalations` (
            `id` int(11) NOT NULL AUTO_INCREMENT,
            `tenant_id` int(10) unsigned NOT NULL DEFAULT 1,
            `agent_type` varchar(50) NOT NULL,
            `escalation_type` varchar(50) NOT NULL,
            `title` varchar(200) NOT NULL,
            `description` text DEFAULT NULL,
            `context` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`context`)),
            `status` varchar(20) DEFAULT 'pending',
            `assigned_to` int(11) DEFAULT NULL,
            `resolved_by` int(11) DEFAULT NULL,
            `created_at` datetime NOT NULL,
            `resolved_at` datetime DEFAULT NULL,
            PRIMARY KEY (`id`),
            KEY `idx_agent` (`agent_type`),
            KEY `idx_status` (`status`),
            KEY `idx_agent_escalations_tenant_id` (`tenant_id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci",
        'columns' => [
            'tenant_id' => "int(10) unsigned NOT NULL DEFAULT 1",
            'agent_type' => "varchar(50) NOT NULL",
            'escalation_type' => "varchar(50) NOT NULL",
            'title' => "varchar(200) NOT NULL",
            'description' => "text DEFAULT NULL",
            'context' => "longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL",
            'status' => "varchar(20) DEFAULT 'pending'",
            'assigned_to' => "int(11) DEFAULT NULL",
            'resolved_by' => "int(11) DEFAULT NULL",
            'created_at' => "datetime NOT NULL",
            'resolved_at' => "datetime DEFAULT NULL",
        ],
        'indexes' => [
            'idx_agent' => '`agent_type`',
            'idx_status' => '`status`',
            'idx_agent_escalations_tenant_id' => '`tenant_id`',
        ],
    ],
    'agent_conversations' => [
        'ddl' => "CREATE TABLE IF NOT EXISTS `agent_conversations` (
            `id` int(11) NOT NULL AUTO_INCREMENT,
            `tenant_id` int(10) unsigned NOT NULL DEFAULT 1,
            `lead_id` int(11) DEFAULT NULL,
            `agent_id` int(11) DEFAULT NULL,
            `channel` varchar(20) NOT NULL DEFAULT 'chatbot',
            `status` varchar(20) NOT NULL DEFAULT 'active',
            `last_message` text DEFAULT NULL,
            `last_message_at` datetime DEFAULT NULL,
            `claimed_at` datetime DEFAULT NULL,
            `resolved_at` datetime DEFAULT NULL,
            `created_at` datetime NOT NULL,
            PRIMARY KEY (`id`),
            KEY `idx_agent` (`agent_id`),
            KEY `idx_status` (`status`),
            KEY `idx_agent_conversations_tenant_id` (`tenant_id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci",
        'columns' => [
            'tenant_id' => "int(10) unsigned NOT NULL DEFAULT 1",
            'lead_id' => "int(11) DEFAULT NULL",
            'agent_id' => "int(11) DEFAULT NULL",
            'channel' => "varchar(20) NOT NULL DEFAULT 'chatbot'",
            'status' => "varchar(20) NOT NULL DEFAULT 'active'",
            'last_message' => "text DEFAULT NULL",
            'last_message_at' => "datetime DEFAULT NULL",
            'claimed_at' => "datetime DEFAULT NULL",
            'resolved_at' => "datetime DEFAULT NULL",
            'created_at' => "datetime NOT NULL",
        ],
        'indexes' => [
            'idx_agent' => '`agent_id`',
            'idx_status' => '`status`',
            'idx_agent_conversations_tenant_id' => '`tenant_id`',
        ],
    ],
    'agent_messages' => [
        'ddl' => "CREATE TABLE IF NOT EXISTS `agent_messages` (
            `id` int(11) NOT NULL AUTO_INCREMENT,
            `tenant_id` int(10) unsigned NOT NULL DEFAULT 1,
            `conversation_id` int(11) NOT NULL,
            `sender_type` varchar(20) NOT NULL DEFAULT 'customer',
            `sender_id` int(11) DEFAULT NULL,
            `message` text NOT NULL,
            `created_at` datetime NOT NULL,
            PRIMARY KEY (`id`),
            KEY `idx_conv` (`conversation_id`),
            KEY `idx_agent_messages_tenant_id` (`tenant_id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci",
        'columns' => [
            'tenant_id' => "int(10) unsigned NOT NULL DEFAULT 1",
            'conversation_id' => "int(11) NOT NULL",
            'sender_type' => "varchar(20) NOT NULL DEFAULT 'customer'",
            'sender_id' => "int(11) DEFAULT NULL",
            'message' => "text NOT NULL",
            'created_at' => "datetime NOT NULL",
        ],
        'indexes' => [
            'idx_conv' => '`conversation_id`',
            'idx_agent_messages_tenant_id' => '`tenant_id`',
        ],
    ],
];

$tableExists = $pdo->prepare(
    "SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = ? AND TABLE_NAME = ?"
);
$columnExists = $pdo->prepare(
    "SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = ? AND TABLE_NAME = ? AND COLUMN_NAME = ?"
);
$indexExists = $pdo->prepare(
    "SELECT COUNT(*) FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = ? AND TABLE_NAME = ? AND INDEX_NAME = ?"
);

$addedColumns = 0;
$addedIndexes = 0;

foreach ($definitions as $table => $def) {
    $tableExists->execute([$dbName, $table]);
    if ((int)$tableExists->fetchColumn() === 0) {
        $pdo->exec($def['ddl']);
        echo "created {$table}\n";
        continue;
    }

    echo "{$table} already exists\n";

    foreach ($def['columns'] as $column => $columnDdl) {
        $columnExists->execute([$dbName, $table, $column]);
        if ((int)$columnExists->fetchColumn() === 0) {
            $after = $column === 'tenant_id' ? ' AFTER `id`' : '';
            $pdo->exec("ALTER TABLE `{$table}` ADD COLUMN `{$column}` {$columnDdl}{$after}");
            echo "  added column {$table}.{$column}\n";
            $addedColumns++;
        }
    }

    foreach ($def['indexes'] as $index => $indexCols) {
        $indexExists->execute([$dbName, $table, $index]);
        if ((int)$indexExists->fetchColumn() === 0) {
            $pdo->exec("ALTER TABLE `{$table}` ADD INDEX `{$index}` ({$indexCols})");
            echo "  added index {$table}.{$index}\n";
            $addedIndexes++;
        }
    }
}

echo "agentic tables ready (columns added: {$addedColumns}, indexes added: {$addedIndexes})\n";
