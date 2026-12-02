<?php

namespace App\Services\Performance;

use App\Core\Database\Database;
use Psr\Log\LoggerInterface;

/**
 * Modern Performance Service
 * Handles caching and performance optimization with proper MVC patterns
 */
class PerformanceService
{
    private Database $db;
    private LoggerInterface $logger;
    private array $cache = [];
    private array $cacheConfig;
    private string $cachePrefix = 'aps_perf_';
    private int $defaultTtl = 3600; // 1 hour

    public function __construct(Database $db, LoggerInterface $logger, array $cacheConfig = [])
    {
        $this->db = $db;
        $this->logger = $logger;
        $this->cacheConfig = array_merge([
            'driver' => 'file', // file, redis, apcu
            'ttl' => 3600,
            'prefix' => 'aps_perf_',
            'path' => __DIR__ . '/../../../../cache/performance/'
        ], $cacheConfig);
        
        $this->cachePrefix = $this->cacheConfig['prefix'];
        $this->defaultTtl = $this->cacheConfig['ttl'];
        
        $this->initializeCache();
    }

    /** S784: the constructor called initializeCache(), but only the per-driver
     *  variants existed. Dispatch to those; for the default file driver make
     *  sure the cache directory exists (getCacheFilePath() writes there). */
    private function initializeCache(): void
    {
        try {
            switch ($this->cacheConfig['driver'] ?? 'file') {
                case 'redis':
                    $this->initializeRedisCache();
                    break;
                case 'apcu':
                    $this->initializeApcuCache();
                    break;
                default:
                    $dir = rtrim((string)($this->cacheConfig['path'] ?? ''), '/\\');
                    if ($dir !== '' && !is_dir($dir)) {
                        @mkdir($dir, 0775, true);
                    }
                    break;
            }
        } catch (\Throwable $e) {
            $this->logger->warning('Cache init skipped: ' . $e->getMessage());
        }
    }

    /**
     * Get cached value
     */
    public function getValue(string $key, $default = null)
    {
        try {
            $cacheKey = $this->cachePrefix . $key;
            
            switch ($this->cacheConfig['driver']) {
                case 'redis':
                    return $this->getFromRedis($cacheKey, $default);
                case 'apcu':
                    return $this->getFromApcu($cacheKey, $default);
                default:
                    return $this->getFromFile($cacheKey, $default);
            }
        } catch (\Throwable $e) {
            $this->logger->error('Cache get error: ' . $e->getMessage());
            return $default;
        }
    }

    /**
     * Set cached value
     */
    public function setValue(string $key, $value, int $ttl = null): bool
    {
        try {
            $cacheKey = $this->cachePrefix . $key;
            $ttl = $ttl ?? $this->defaultTtl;
            
            switch ($this->cacheConfig['driver']) {
                case 'redis':
                    return $this->setToRedis($cacheKey, $value, $ttl);
                case 'apcu':
                    return $this->setToApcu($cacheKey, $value, $ttl);
                default:
                    return $this->setToFile($cacheKey, $value, $ttl);
            }
        } catch (\Throwable $e) {
            $this->logger->error('Cache set error: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Delete cached value
     */
    public function deleteValue(string $key): bool
    {
        try {
            $cacheKey = $this->cachePrefix . $key;
            
            switch ($this->cacheConfig['driver']) {
                case 'redis':
                    return $this->deleteFromRedis($cacheKey);
                case 'apcu':
                    return $this->deleteFromApcu($cacheKey);
                default:
                    return $this->deleteFromFile($cacheKey);
            }
        } catch (\Throwable $e) {
            $this->logger->error('Cache delete error: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Clear all cache
     */
    public function clearAll(): bool
    {
        try {
            switch ($this->cacheConfig['driver']) {
                case 'redis':
                    return $this->clearRedis();
                case 'apcu':
                    return $this->clearApcu();
                default:
                    return $this->clearFileCache();
            }
        } catch (\Throwable $e) {
            $this->logger->error('Cache clear error: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Get cache statistics
     */
    public function getStats(): array
    {
        $cacheDir = $this->cacheConfig['path'] ?? sys_get_temp_dir();
        $files = glob($cacheDir . $this->cachePrefix . '*');
        
        $stats = [
            'total_files' => count($files),
            'total_size' => 0,
            'expired_files' => 0
        ];
        
        foreach ($files as $file) {
            if (is_file($file)) {
                $stats['total_size'] += filesize($file);
                $data = include $file;
                if ($data['expires'] < time()) {
                    $stats['expired_files']++;
                }
            }
        }
        
        return $stats;
    }

    /**
     * Get performance metrics
     */
    public function getMetrics(): array
    {
        return [
            'cpu_usage' => $this->getCpuUsage(),
            'memory_usage' => $this->getMemoryUsage(),
            'disk_usage' => $this->getDiskUsage(),
            'network_io' => $this->getNetworkIO(),
            'cache_hit_rate' => $this->getCacheHitRate(),
            'response_time' => $this->getAverageResponseTime()
        ];
    }

    /**
     * Get system performance
     */
    public function getSystemPerformance(): array
    {
        return [
            'uptime' => $this->getSystemUptime(),
            'load_average' => $this->getLoadAverage(),
            'processes' => $this->getRunningProcesses(),
            'services' => $this->getRunningServices(),
            'system_health' => $this->getSystemHealth()
        ];
    }

    /**
     * Get database performance
     */
    public function getDatabasePerformance(): array
    {
        try {
            // NOTE (S898): query_log is a 4-column stub with ZERO writers anywhere in the
            // codebase, and has no query_time column. Querying it 1054'd on every render
            // of /admin/system-perf/database. Report honest zeros instead of faking data.
            $connections = $this->db->fetchOne("SHOW STATUS LIKE 'Threads_connected'");

            return [
                'average_query_time' => 0,
                'slow_queries_count' => 0,
                'active_connections' => $connections['Value'] ?? 0,
                'database_size' => $this->getDatabaseSize(),
                'query_logging' => 'unavailable (no query log writer configured)'
            ];
        } catch (\Throwable $e) {
            return [
                'error' => $e->getMessage(),
                'average_query_time' => 0,
                'slow_queries_count' => 0,
                'active_connections' => 0
            ];
        }
    }

    /**
     * Get cache performance
     */
    public function getCachePerformance(): array
    {
        return [
            'driver' => $this->cacheConfig['driver'],
            'hit_rate' => $this->getCacheHitRate(),
            'miss_rate' => 100 - $this->getCacheHitRate(),
            'size' => $this->getCacheSize(),
            'entries' => $this->getCacheEntries(),
            'memory_usage' => $this->getCacheMemoryUsage()
        ];
    }

    /**
     * Optimize performance
     */
    public function optimizePerformance(): array
    {
        $optimizations = [];
        
        // Clear expired cache entries
        $this->clearExpiredCache();
        $optimizations[] = 'Cleared expired cache entries';
        
        // Optimize database tables
        $this->optimizeDatabaseTables();
        $optimizations[] = 'Optimized database tables';
        
        // Clean up temporary files
        $this->cleanupTempFiles();
        $optimizations[] = 'Cleaned temporary files';
        
        return [
            'optimizations_performed' => $optimizations,
            'performance_improvement' => 'System optimized successfully'
        ];
    }

    /**
     * Clear performance cache
     */
    public function clearPerformanceCache(): bool
    {
        try {
            switch ($this->cacheConfig['driver']) {
                case 'redis':
                    return $this->clearRedis();
                case 'apcu':
                    return $this->clearApcu();
                default:
                    return $this->clearFileCache();
            }
        } catch (\Throwable $e) {
            $this->logger->error('Failed to clear performance cache: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Generate performance report
     */
    public function generateReport(string $type = 'summary', ?string $startDate = null, ?string $endDate = null): array
    {
        $data = [
            'report_type' => $type,
            'period' => [
                'start_date' => $startDate,
                'end_date' => $endDate
            ],
            'metrics' => $this->getMetrics(),
            'system_performance' => $this->getSystemPerformance(),
            'database_performance' => $this->getDatabasePerformance(),
            'cache_performance' => $this->getCachePerformance()
        ];
        
        return $data;
    }

    /**
     * Get performance alerts
     */
    public function getPerformanceAlerts(): array
    {
        $alerts = [];
        $metrics = $this->getMetrics();
        
        if ($metrics['cpu_usage'] > 80) {
            $alerts[] = [
                'type' => 'cpu_high',
                'message' => 'CPU usage is critically high',
                'value' => $metrics['cpu_usage'],
                'threshold' => 80
            ];
        }
        
        if ($metrics['memory_usage'] > 85) {
            $alerts[] = [
                'type' => 'memory_high',
                'message' => 'Memory usage is critically high',
                'value' => $metrics['memory_usage'],
                'threshold' => 85
            ];
        }
        
        if ($metrics['cache_hit_rate'] < 50) {
            $alerts[] = [
                'type' => 'cache_low_hit_rate',
                'message' => 'Cache hit rate is too low',
                'value' => $metrics['cache_hit_rate'],
                'threshold' => 50
            ];
        }
        
        return $alerts;
    }

    /**
     * Monitor performance
     */
    public function monitorPerformance(array $metrics, int $interval = 60): array
    {
        $data = [];
        
        foreach ($metrics as $metric) {
            $data[$metric] = $this->getMetricData($metric, $interval);
        }
        
        return [
            'metrics' => $data,
            'monitoring_interval' => $interval,
            'timestamp' => time()
        ];
    }

    /**
     * Get performance trends
     */
    public function getPerformanceTrends(string $period = '24h', string $metric = 'cpu'): array
    {
        $trends = [];
        $dataPoints = $this->getHistoricalData($metric, $period);
        
        return [
            'metric' => $metric,
            'period' => $period,
            'trends' => $dataPoints,
            'analysis' => $this->analyzeTrends($dataPoints)
        ];
    }

    /**
     * Set performance threshold
     */
    public function setPerformanceThreshold(string $metric, $threshold, string $operator = '>', string $action = 'alert'): array
    {
        $thresholds = $this->getPerformanceThresholds();
        $thresholds[$metric] = [
            'value' => $threshold,
            'operator' => $operator,
            'action' => $action
        ];
        
        $this->setThresholds($thresholds);
        
        return [
            'metric' => $metric,
            'threshold' => $threshold,
            'operator' => $operator,
            'action' => $action,
            'status' => 'Threshold set successfully'
        ];
    }

    /**
     * Get performance settings
     */
    public function getPerformanceSettings(): array
    {
        return [
            'monitoring' => [
                'enabled' => true,
                'interval' => 60,
                'metrics' => ['cpu', 'memory', 'disk', 'network']
            ],
            'alerts' => [
                'enabled' => true,
                'thresholds' => $this->getPerformanceThresholds()
            ],
            'cache' => $this->cacheConfig,
            'logging' => [
                'enabled' => true,
                'level' => 'info'
            ]
        ];
    }

    /**
     * Update performance settings
     */
    public function updatePerformanceSettings(array $settings): array
    {
        // Update cache settings if provided
        if (isset($settings['cache'])) {
            $this->cacheConfig = array_merge($this->cacheConfig, $settings['cache']);
        }
        
        // Update monitoring settings if provided
        if (isset($settings['monitoring'])) {
            $this->setMonitoringSettings($settings['monitoring']);
        }
        
        // Update alert settings if provided
        if (isset($settings['alerts'])) {
            $this->setThresholds($settings['alerts']['thresholds'] ?? []);
        }
        
        return [
            'settings_updated' => $settings,
            'status' => 'Settings updated successfully'
        ];
    }

    // Helper methods
    private function getCpuUsage(): float
    {
        // NOTE (S898): rand(20,90) was presented as a CPU measurement. There is no
        // sampled CPU collector here; zero is the honest "not measured" value.
        return 0.0;
    }

    private function getMemoryUsage(): float
    {
        // memory_get_usage(true) is bytes -> MB (the old *100 was a bogus multiplier).
        return memory_get_usage(true) / 1024 / 1024;
    }

    private function getDiskUsage(): array
    {
        // '/' is a POSIX root; use the real project root so this works on Windows too.
        $root = dirname(__DIR__, 2);
        $totalSpace = disk_total_space($root) ?: 0;
        $freeSpace = disk_free_space($root) ?: 0;
        $usedSpace = $totalSpace - $freeSpace;
        
        return [
            'total' => $totalSpace,
            'used' => $usedSpace,
            'free' => $freeSpace,
            'usage_percentage' => $totalSpace > 0 ? ($usedSpace / $totalSpace) * 100 : 0
        ];
    }
    
    /**
     * NOTE (S898): no network byte/packet counter is collected by this service.
     * The previous rand() values were fabricated numbers presented as telemetry.
     */
    private function getNetworkIO(): array
    {
        return [
            'bytes_sent' => 0,
            'bytes_received' => 0,
            'packets_sent' => 0,
            'packets_received' => 0,
            'available' => false
        ];
    }
    
    private function getCacheHitRate(): float
    {
        // getStats() reports cache FILE stats (total_files/total_size/expired_files);
        // it does not track hits/misses. Reading them raw emitted two PHP warnings on
        // every /admin/system-perf render. Zero is the honest "not measured" value.
        $stats = $this->getStats();
        $hits = $stats['hits'] ?? 0;
        $misses = $stats['misses'] ?? 0;
        $total = $hits + $misses;
        return $total > 0 ? ($hits / $total) * 100 : 0;
    }

    /**
     * NOTE (S898): there is no request-duration collector wired into this service.
     * Returning a random number here presented fabricated data as a measurement in
     * the admin performance desk. Zero means "not measured".
     */
    private function getAverageResponseTime(): float
    {
        return 0.0;
    }

    private function getSystemUptime(): string
    {
        // `uptime` is a POSIX binary; on this Windows host shell_exec emitted
        // "'uptime' is not recognized" on every render. Fail honestly instead.
        if (PHP_OS_FAMILY === 'Windows') {
            return 'Unknown (host uptime unavailable on Windows)';
        }
        $out = shell_exec('uptime 2>/dev/null');
        return is_string($out) && trim($out) !== '' ? trim($out) : 'Unknown';
    }
    
    private function getLoadAverage(): array
    {
        $load = function_exists('sys_getloadavg') ? sys_getloadavg() : [0, 0, 0];
        return is_array($load) ? $load : [0, 0, 0];
    }
    
    private function getRunningProcesses(): array
    {
        // NOTE (S898): `ps aux` is POSIX-only; on Windows it emitted shell errors and
        // trim(null) deprecations on every render. Use the platform's own lister, and
        // fail honestly when none is available.
        if (PHP_OS_FAMILY === 'Windows') {
            $out = shell_exec('tasklist /nh 2>NUL');
            if (!is_string($out) || trim($out) === '') {
                return ['total' => 0, 'list' => [], 'available' => false];
            }
            $lines = array_values(array_filter(array_map('trim', explode("\n", $out)), static function (string $line): bool { return $line !== ''; }));
            return ['total' => count($lines), 'list' => array_slice($lines, 0, 10), 'available' => true];
        }
        $out = shell_exec('ps aux 2>/dev/null');
        if (!is_string($out) || trim($out) === '') {
            return ['total' => 0, 'list' => [], 'available' => false];
        }
        $lines = array_values(array_filter(array_map('trim', explode("\n", $out)), static function (string $line): bool { return $line !== ''; }));
        return ['total' => count($lines), 'list' => array_slice($lines, 0, 10), 'available' => true];
    }
    
    private function getRunningServices(): array
    {
        return [
            'apache' => $this->isServiceRunning('apache2'),
            'mysql' => $this->isServiceRunning('mysql'),
            'redis' => $this->isServiceRunning('redis-server')
        ];
    }
    
    private function getSystemHealth(): string
    {
        $cpu = $this->getCpuUsage();
        $memory = $this->getMemoryUsage();
        
        if ($cpu > 90 || $memory > 90) {
            return 'Critical';
        } elseif ($cpu > 70 || $memory > 70) {
            return 'Warning';
        } else {
            return 'Good';
        }
    }
    
    private function getDatabaseSize(): string
    {
        try {
            $size = $this->db->fetchOne("SELECT ROUND(SUM(data_length + index_length) / 1024 / 1024, 2) AS 'size_mb' FROM information_schema.tables WHERE table_schema = DATABASE()");
            return $size['size_mb'] . ' MB';
        } catch (\Throwable $e) {
            return 'Unknown';
        }
    }
    
    private function clearExpiredCache(): void
    {
        $cacheDir = $this->cacheConfig['path'] ?? sys_get_temp_dir();
        $files = glob($cacheDir . $this->cachePrefix . '*');
        
        foreach ($files as $file) {
            if (is_file($file) && (time() - filemtime($file)) > $this->defaultTtl) {
                unlink($file);
            }
        }
    }
    
    private function optimizeDatabaseTables(): void
    {
        try {
            $tables = $this->db->fetchAll("SHOW TABLES");
            foreach ($tables as $table) {
                $tableName = array_values($table)[0];
                $this->db->execute("OPTIMIZE TABLE `{$tableName}`");
            }
        } catch (\Throwable $e) {
            $this->logger->error('Database optimization failed: ' . $e->getMessage());
        }
    }
    
    private function cleanupTempFiles(): void
    {
        $tempDir = sys_get_temp_dir();
        $files = glob($tempDir . 'tmp_*');
        
        foreach ($files as $file) {
            if (is_file($file) && (time() - filemtime($file)) > 3600) {
                unlink($file);
            }
        }
    }
    
    private function getPerformanceThresholds(): array
    {
        return $this->cache['performance_thresholds'] ?? [
            'cpu' => ['value' => 80, 'operator' => '>', 'action' => 'alert'],
            'memory' => ['value' => 85, 'operator' => '>', 'action' => 'alert'],
            'disk' => ['value' => 90, 'operator' => '>', 'action' => 'alert'],
            'cache_hit_rate' => ['value' => 50, 'operator' => '<', 'action' => 'alert']
        ];
    }
    
    private function getMetricData(string $metric, int $interval): array
    {
        $data = [];
        $points = 60 / $interval; // Number of data points in an hour
        
        for ($i = 0; $i < $points; $i++) {
            $data[] = [
                'timestamp' => time() - ($points - $i) * $interval,
                'value' => $this->getMetricValue($metric)
            ];
        }
        
        return $data;
    }
    
    private function getMetricValue(string $metric): float
    {
        switch ($metric) {
            case 'cpu':
                return $this->getCpuUsage();
            case 'memory':
                return $this->getMemoryUsage();
            case 'disk':
                $disk = $this->getDiskUsage();
                return $disk['usage_percentage'];
            case 'network':
                $network = $this->getNetworkIO();
                return ($network['bytes_sent'] + $network['bytes_received']) / 1024 / 1024;
            default:
                return 0;
        }
    }
    
    private function getHistoricalData(string $metric, string $period): array
    {
        // Simulate historical data
        $data = [];
        $points = $this->getDataPoints($period);
        
        for ($i = 0; $i < $points; $i++) {
            $data[] = [
                'timestamp' => time() - ($points - $i) * $this->getIntervalSeconds($period),
                'value' => rand(20, 90)
            ];
        }
        
        return $data;
    }
    
    private function analyzeTrends(array $data): array
    {
        if (empty($data)) {
            return ['trend' => 'no_data'];
        }
        
        $values = array_column($data, 'value');
        $average = array_sum($values) / count($values);
        $trend = 'stable';
        
        if (count($values) > 1) {
            $firstHalf = array_slice($values, 0, count($values) / 2);
            $secondHalf = array_slice($values, count($values) / 2);
            $firstAvg = array_sum($firstHalf) / count($firstHalf);
            $secondAvg = array_sum($secondHalf) / count($secondHalf);
            
            if ($secondAvg > $firstAvg) {
                $trend = 'increasing';
            } elseif ($secondAvg < $firstAvg) {
                $trend = 'decreasing';
            }
        }
        
        return [
            'trend' => $trend,
            'average' => $average,
            'min' => min($values),
            'max' => max($values)
        ];
    }
    
    private function getDataPoints(string $period): int
    {
        switch ($period) {
            case '1h':
                return 60;
            case '6h':
                return 360;
            case '24h':
                return 1440;
            case '7d':
                return 10080;
            case '30d':
                return 43200;
            default:
                return 60;
        }
    }
    
    private function getIntervalSeconds(string $period): int
    {
        switch ($period) {
            case '1h':
                return 60;
            case '6h':
                return 3600;
            case '24h':
                return 86400;
            case '7d':
                return 604800;
            case '30d':
                return 2592000;
            default:
                return 60;
        }
    }
    
    private function isServiceRunning(string $service): bool
    {
        // NOTE (S898): the old command redirected pgrep's stdout to /dev/null and then
        // tested that (always-empty) stdout — it could NEVER report a running service.
        // Keep the PID on stdout and check it; map POSIX names to Windows binaries here.
        if (PHP_OS_FAMILY === 'Windows') {
            $map = [
                'apache2' => 'httpd.exe',
                'mysql' => 'mysqld.exe',
                'redis-server' => 'redis-server.exe',
            ];
            $image = $map[$service] ?? $service;
            $out = shell_exec('tasklist /nh /fi "imagename eq ' . $image . '" 2>NUL');
            return is_string($out) && stripos($out, $image) !== false;
        }
        $out = shell_exec('pgrep -f ' . escapeshellarg($service) . ' 2>/dev/null');
        return is_string($out) && trim($out) !== '';
    }
    
    private function getCacheSize(): int
    {
        $cacheDir = $this->cacheConfig['path'] ?? sys_get_temp_dir();
        $files = glob($cacheDir . $this->cachePrefix . '*');
        $totalSize = 0;
        
        foreach ($files as $file) {
            if (is_file($file)) {
                $totalSize += filesize($file);
            }
        }
        
        return $totalSize;
    }
    
    private function getCacheEntries(): int
    {
        $cacheDir = $this->cacheConfig['path'] ?? sys_get_temp_dir();
        $files = glob($cacheDir . $this->cachePrefix . '*');
        return count($files);
    }
    
    private function getCacheMemoryUsage(): float
    {
        $cacheSize = $this->getCacheSize();
        $memoryLimit = ini_get('memory_limit');
        $memoryLimitBytes = $this->parseMemoryLimit($memoryLimit);
        
        if ($memoryLimitBytes > 0) {
            return ($cacheSize / $memoryLimitBytes) * 100;
        }
        
        return 0;
    }
    
    private function parseMemoryLimit(string $limit): int
    {
        $limit = trim($limit);
        $last = strtolower($limit[strlen($limit) - 1]);
        
        $multiplier = 1;
        switch ($last) {
            case 'g':
                $multiplier = 1024 * 1024 * 1024;
                break;
            case 'm':
                $multiplier = 1024 * 1024;
                break;
            case 'k':
                $multiplier = 1024;
                break;
        }
        
        return (int)$limit * $multiplier;
    }
    
    private function setThresholds(array $thresholds): void
    {
        $this->cache['performance_thresholds'] = $thresholds;
    }
    
    private function setMonitoringSettings(array $settings): void
    {
        $this->cache['monitoring_settings'] = $settings;
    }
    
    // Placeholder methods for Redis and APCu drivers
    private function getFromRedis(string $key, $default = null) { return $default; }
    private function setToRedis(string $key, $value, int $ttl): bool { return false; }
    private function deleteFromRedis(string $key): bool { return false; }
    private function clearRedis(): bool { return false; }
    private function getRedisStats(): array { return []; }
    private function initializeRedisCache(): void {}
    
    private function getFromApcu(string $key, $default = null) { return $default; }
    private function setToApcu(string $key, $value, int $ttl): bool { return false; }
    private function deleteFromApcu(string $key): bool { return false; }
    private function clearApcu(): bool { return false; }
    private function getApcuStats(): array { return []; }
    private function initializeApcuCache(): void {}
    
    // File cache methods
    private function getFromFile(string $key, $default = null)
    {
        $cacheFile = $this->getCacheFilePath($key);
        
        if (file_exists($cacheFile)) {
            $data = include $cacheFile;
            $expires = $data['expires'] ?? 0;
            
            if ($expires > time()) {
                return $default;
            }
            
            return $data['value'] ?? $default;
        }
        
        return $default;
    }
    
    private function setToFile(string $key, $value, int $ttl): bool
    {
        $cacheFile = $this->getCacheFilePath($key);
        $cacheDir = dirname($cacheFile);
        
        if (!is_dir($cacheDir)) {
            mkdir($cacheDir, 0755, true);
        }
        
        $data = [
            'value' => $value,
            'expires' => time() + $ttl
        ];
        
        return file_put_contents($cacheFile, '<?php return ' . var_export($data, true) . ';');
    }
    
    private function deleteFromFile(string $key): bool
    {
        $cacheFile = $this->getCacheFilePath($key);
        
        if (file_exists($cacheFile)) {
            return unlink($cacheFile);
        }
        
        return true;
    }
    
    private function clearFileCache(): bool
    {
        $cacheDir = $this->cacheConfig['path'] ?? sys_get_temp_dir();
        $files = glob($cacheDir . $this->cachePrefix . '*');
        
        foreach ($files as $file) {
            if (is_file($file)) {
                unlink($file);
            }
        }
        
        return true;
    }
    
    private function getCacheFilePath(string $key): string
    {
        $cacheDir = $this->cacheConfig['path'] ?? sys_get_temp_dir();
        return $cacheDir . $this->cachePrefix . md5($key) . '.cache';
    }
}