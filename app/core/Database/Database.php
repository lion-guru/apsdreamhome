<?php

namespace App\Core\Database;

use PDO;
use PDOException;

class Database
{
    private static ?self $instance = null;
    private static $initialized = false;
    protected ?\PDO $pdo = null;
    protected $config;

    // Performance optimization features
    private $query_count = 0;
    private $query_log = [];
    private $slow_query_threshold = 1.0; // seconds
    private $performance_log = [];

    public static function getInstance(array $config = []): self
    {
        if (self::$instance === null) {
            self::$instance = new self($config);
        }
        return self::$instance;
    }

    public function __construct(array $config = [])
    {
        // Use ConfigService if no config is provided
        if (empty($config)) {
            $configService = \App\Core\ConfigService::getInstance();
            $config = $configService->getDatabaseConfig() ?: [];
        }

        $this->config = array_merge([
            'driver' => 'mysql',
            'host' => '127.0.0.1', // Use 127.0.0.1 instead of localhost for port-based connection
            'database' => 'apsdreamhome',
            'username' => 'root',
            'password' => '',
            'charset' => 'utf8mb4',
            'collation' => 'utf8mb4_unicode_ci',
            'prefix' => '',
            'port' => 3306, // XAMPP MySQL port (service listens on 3306)
            'socket' => null,
            'options' => extension_loaded('pdo') ? [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
            ] : [],
        ], $config);

        // Enforce 127.0.0.1 if using custom port (localhost ignores port on Linux/WSL)
        if ($this->config['host'] === 'localhost') {
            $this->config['host'] = '127.0.0.1';
        }

        $this->connect();
    }

    public static function isInitialized(): bool
    {
        return self::$initialized && self::$instance !== null && self::$instance->pdo !== null;
    }

    protected function connect()
    {
        try {
            $dsn = sprintf(
                '%s:host=%s;port=%s;dbname=%s;charset=%s',
                $this->config['driver'],
                $this->config['host'],
                $this->config['port'] ?? 3306,
                $this->config['database'],
                $this->config['charset']
            );

            $this->pdo = new PdoCompat(
                $dsn,
                $this->config['username'],
                $this->config['password'],
                $this->config['options']
            );

            // Lock MySQL session clock to PHP's clock. Server OS TZ and PHP TZ
            // differ here (SYSTEM=next-day vs Europe/Berlin), so CURDATE()/NOW()
            // and PHP date() disagreed around midnight. Offset format needs no
            // mysql.time_zone tables. Fail-soft: never break boot on this.
            try {
                $this->pdo->exec("SET time_zone = '" . date('P') . "'");
            } catch (\Throwable $tzEx) {
                error_log("Database: SET time_zone skipped: " . $tzEx->getMessage());
            }
        } catch (PDOException $e) {
            throw new \RuntimeException("Database connection failed: " . $e->getMessage());
        }
    }

    public function getConnection()
    {
        return $this->pdo;
    }

    public function query($sql, $params = [])
    {
        $startTime = microtime(true);

        try {
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute($params);

            $endTime = microtime(true);
            $executionTime = $endTime - $startTime;

            $this->logQuery($sql, $params, $executionTime);

            return $stmt;
        } catch (PDOException $e) {
            // Single source of truth for every 1054/23000/08004: log the SQL, surface it in the
            // exception, and let the app-wrapper layer handle user messaging (lesson 246).
            error_log("DB Query failed [{$e->getCode()}]: {$e->getMessage()} | SQL: {$sql}");
            $preview = mb_substr(preg_replace('/\s+/', ' ', trim($sql)), 0, 600);
            throw new \RuntimeException("Query failed: " . $e->getMessage() . " | SQL: {$preview}");
        }
    }

    public function execute($sql, $params = [])
    {
        return $this->query($sql, $params);
    }

    public function fetch($sql, $params = [])
    {
        return $this->query($sql, $params)->fetch();
    }

    public function fetchOne($sql, $params = [])
    {
        return $this->fetch($sql, $params);
    }

    public function fetchRow($sql, $params = [])
    {
        return $this->fetch($sql, $params);
    }

    public function fetchAll($sql, $params = [])
    {
        return $this->query($sql, $params)->fetchAll();
    }

    /**
     * Alias for fetchAll for compatibility with some services
     */
    public function select($sql, $params = [])
    {
        return $this->fetchAll($sql, $params);
    }

    /**
     * Alias for fetch for compatibility with some services
     */
    public function selectOne($sql, $params = [])
    {
        return $this->fetch($sql, $params);
    }

    public function fetchColumn($sql, $params = [], $column = 0)
    {
        return $this->query($sql, $params)->fetchColumn($column);
    }

    public function fetchCached($sql, $params = [], $ttl = 300)
    {
        return \App\Core\Cache::rememberQuery(md5($sql . serialize($params)), $sql, $params, $ttl);
    }

    public function fetchAllCached($sql, $params = [], $ttl = 300)
    {
        return \App\Core\Cache::rememberQuery(md5($sql . serialize($params)), $sql, $params, $ttl);
    }

    public function lastInsertId()
    {
        return $this->pdo->lastInsertId();
    }

    public function insert($table, $data)
    {
        $columns = implode(', ', array_keys($data));
        $placeholders = implode(', ', array_map(fn($key) => ":$key", array_keys($data)));
        $sql = "INSERT INTO {$table} ({$columns}) VALUES ({$placeholders})";

        $this->execute($sql, $data);
        return $this->lastInsertId();
    }

    public function update($table, $data, $where, $whereParams = [])
    {
        $set = implode(', ', array_map(fn($key) => "$key = :$key", array_keys($data)));

        if (is_array($where)) {
            $conditions = [];
            $bindings = [];
            foreach ($where as $col => $val) {
                $conditions[] = "$col = :_where_$col";
                $bindings["_where_$col"] = $val;
            }
            $sql = "UPDATE {$table} SET {$set} WHERE " . implode(' AND ', $conditions);
            $params = array_merge($data, $bindings);
        } else {
            // SET uses named placeholders; convert positional WHERE markers to named
            // so the statement never mixes ? with :name (PDO HY093).
            $bindings = [];
            $idx = 0;
            $whereNamed = preg_replace_callback('/\?/', function () use (&$idx) {
                return ':_w' . ($idx++);
            }, $where);
            foreach (array_values($whereParams) as $i => $val) {
                $bindings['_w' . $i] = $val;
            }
            // Safety net: bind null for any ? placeholders without a matching param
            // to prevent HY093 "mixed named and positional parameters"
            for ($i = count($bindings); $i < $idx; $i++) {
                $bindings['_w' . $i] = null;
            }
            $sql = "UPDATE {$table} SET {$set} WHERE {$whereNamed}";
            $params = array_merge($data, $bindings);
        }

        return $this->execute($sql, $params)->rowCount();
    }

    public function delete($table, $where, $params = [])
    {
        if (is_array($where)) {
            $conditions = [];
            $bindings = [];
            foreach ($where as $col => $val) {
                $conditions[] = "$col = ?";
                $bindings[] = $val;
            }
            $sql = "DELETE FROM {$table} WHERE " . implode(' AND ', $conditions);
            return $this->execute($sql, $bindings)->rowCount();
        }
        $sql = "DELETE FROM {$table} WHERE {$where}";
        return $this->execute($sql, $params)->rowCount();
    }

    /**
     * Transaction depth. Outer beginTransaction() uses a real transaction;
     * inner calls (e.g. wallet credit inside payEncashment) become SAVEPOINTs
     * so nested callers can't fatal with "There is already an active transaction"
     * and inner rollbacks only undo the nested work.
     */
    private int $txnDepth = 0;

    public function beginTransaction()
    {
        if ($this->txnDepth > 0) {
            $this->txnDepth++;
            $name = 'aps_sp_' . $this->txnDepth;
            $this->pdo->exec("SAVEPOINT {$name}");
            return true;
        }
        $this->txnDepth = 1;
        return $this->pdo->beginTransaction();
    }

    public function commit()
    {
        if ($this->txnDepth > 1) {
            $name = 'aps_sp_' . $this->txnDepth;
            $this->pdo->exec("RELEASE SAVEPOINT {$name}");
            $this->txnDepth--;
            return true;
        }
        $this->txnDepth = 0;
        return $this->pdo->commit();
    }

    public function rollBack()
    {
        if ($this->txnDepth > 1) {
            $name = 'aps_sp_' . $this->txnDepth;
            $this->pdo->exec("ROLLBACK TO SAVEPOINT {$name}");
            $this->txnDepth--;
            return true;
        }
        $this->txnDepth = 0;
        return $this->pdo->rollBack();
    }

    public function inTransaction()
    {
        return $this->pdo ? $this->pdo->inTransaction() : false;
    }

    public function table($table)
    {
        return new QueryBuilder($this, $table);
    }

    public function getPdo(): ?\PDO
    {
        return $this->pdo;
    }

    /**
     * Log query performance
     */
    private function logQuery($sql, $params = [], $executionTime = 0)
    {
        $this->query_count++;

        $this->query_log[] = [
            'sql' => $sql,
            'params' => $params,
            'execution_time' => $executionTime,
            'timestamp' => date('Y-m-d H:i:s')
        ];

        // Log slow queries
        if ($executionTime > $this->slow_query_threshold) {
            $this->performance_log[] = [
                'type' => 'slow_query',
                'sql' => $sql,
                'execution_time' => $executionTime,
                'threshold' => $this->slow_query_threshold,
                'timestamp' => date('Y-m-d H:i:s')
            ];
        }
    }

    private function logError($sql, $errorMessage)
    {
        $this->performance_log[] = [
            'type' => 'error',
            'sql' => $sql,
            'error_message' => $errorMessage,
            'timestamp' => date('Y-m-d H:i:s')
        ];
    }

    /**
     * Get query performance statistics
     */
    public function prepare($sql)
    {
        $startTime = microtime(true);

        try {
            $stmt = $this->pdo->prepare($sql);

            $endTime = microtime(true);
            $executionTime = $endTime - $startTime;

            $this->logQuery($sql, [], $executionTime);

            return $stmt;
        } catch (PDOException $e) {
            $this->logError($sql, $e->getMessage());
            throw $e;
        }
    }

    public function getPerformanceStats()
    {
        return [
            'query_count' => $this->query_count,
            'slow_queries' => count($this->performance_log),
            'average_time' => $this->query_count > 0 ?
                array_sum(array_column($this->query_log, 'execution_time')) / $this->query_count : 0,
            'performance_log' => $this->performance_log
        ];
    }

    /**
     * Get the last inserted ID
     */
    public function getLastInsertId()
    {
        return $this->pdo->lastInsertId();
    }
}

// Class alias for backward compatibility
if (!class_exists('App\\Core\\Database', false)) {
    class_alias('App\\Core\\Database\\Database', 'App\\Core\\Database');
}
