<?php

namespace App\Http\Controllers\Admin;


class CronHealthController extends AdminController
{
    public function index()
    {
        $entries = $this->parseCronLogEntries(50);

        // Check if cron is running (last run time)
        $lastRun = null;
        if (!empty($entries)) {
            $lastRun = $entries[0]['timestamp'] ?? null;
        }

        // Check Windows Task Scheduler status (basic check)
        $cronStatus = $this->checkCronStatus();

        return $this->render('admin/cron-health/index', [
            'page_title' => 'Cron Health Monitor',
            'entries' => $entries,
            'latest_failures' => $this->latestFailures($entries),
            'last_run' => $lastRun,
            'cron_status' => $cronStatus,
        ]);
    }

    public function run()
    {
        $this->requireAdmin();

        $mode = $_POST['mode'] ?? 'daily';
        if (!in_array($mode, ['daily', 'monthly', 'all'], true)) {
            $this->setFlash('error', 'Invalid cron mode requested');
            return $this->redirect('/admin/cron-health');
        }
        $dryRun = isset($_POST['dry_run']);

        $cmd = 'php ' . escapeshellarg(BASE_PATH . '/scripts/run_all_crons.php') . ' --mode=' . escapeshellarg($mode);
        if ($dryRun) {
            $cmd .= " --dry-run";
        }

        // Run in background
        exec($cmd . " > /dev/null 2>&1 &");

        $this->setFlash('success', "Cron job started in {$mode} mode" . ($dryRun ? " (dry run)" : ""));
        $this->redirect('/admin/cron-health');
    }

    public function status()
    {
        $this->requireAdmin();

        $entries = $this->parseCronLogEntries(10);

        header('Content-Type: application/json');
        echo json_encode([
            'success' => true,
            'last_run' => $entries[0]['timestamp'] ?? null,
            'last_mode' => $entries[0]['mode'] ?? null,
            'latest_failures' => $this->latestFailures($entries),
            'recent' => $entries,
        ]);
        exit;
    }

    /**
     * Parse master_cron.log newest-first. Current runner format:
     * "Y-m-d H:i:s | MODE | {json}" (3 segments); legacy 4-segment lines
     * are tolerated by taking the last segment as the JSON payload.
     *
     * @return array<int, array{timestamp: string, mode: string, data: array}>
     */
    private function parseCronLogEntries(int $limit): array
    {
        $logFile = STORAGE_PATH . '/logs/master_cron.log';
        if (!file_exists($logFile)) {
            return [];
        }
        $lines = array_reverse(file($logFile) ?: []);
        $entries = [];
        foreach (array_slice($lines, 0, $limit) as $line) {
            $line = trim($line);
            if ($line === '') {
                continue;
            }
            $parts = explode(' | ', $line, 4);
            if (count($parts) < 3) {
                continue;
            }
            $data = json_decode((string) end($parts), true);
            $mode = strtoupper($parts[1]);
            if ($mode === '' && is_array($data) && isset($data['mode'])) {
                $mode = strtoupper((string) $data['mode']);
            }
            $entries[] = [
                'timestamp' => $parts[0],
                'mode' => $mode,
                'data' => is_array($data) ? $data : [],
            ];
        }
        return $entries;
    }

    /**
     * Task names that failed in the newest log entry (results entries with
     * success=false). String/INFO results are not failures.
     *
     * @param array<int, array{data: array}> $entries
     * @return string[]
     */
    private function latestFailures(array $entries): array
    {
        if (empty($entries)) {
            return [];
        }
        $results = $entries[0]['data']['results'] ?? [];
        if (!is_array($results)) {
            return [];
        }
        $failures = [];
        foreach ($results as $taskName => $val) {
            if (is_array($val) && array_key_exists('success', $val) && !$val['success']) {
                $failures[] = (string) $taskName;
            }
        }
        return $failures;
    }

    private function checkCronStatus(): array
    {
        $status = [
            'daily_task' => false,
            'monthly_task' => false,
            'daily_stale' => false,
            'monthly_stale' => false,
            'last_daily_run' => null,
            'last_monthly_run' => null,
            'log_file_exists' => file_exists(STORAGE_PATH . '/logs/master_cron.log'),
            'log_file_writable' => is_writable(dirname(STORAGE_PATH . '/logs/master_cron.log')),
        ];

        foreach ($this->parseCronLogEntries(500) as $entry) {
            if ($entry['mode'] === 'DAILY' && !$status['last_daily_run']) {
                $status['last_daily_run'] = $entry['timestamp'];
                $status['daily_task'] = true;
            }
            if ($entry['mode'] === 'MONTHLY' && !$status['last_monthly_run']) {
                $status['last_monthly_run'] = $entry['timestamp'];
                $status['monthly_task'] = true;
            }
            if ($status['last_daily_run'] && $status['last_monthly_run']) {
                break;
            }
        }

        // Stale = scheduler has demonstrably not fired (conservative
        // thresholds: daily runs every day, monthly within any month).
        if ($status['last_daily_run']) {
            $ts = strtotime((string) $status['last_daily_run']);
            $status['daily_stale'] = $ts !== false && $ts < time() - 36 * 3600;
        }
        if ($status['last_monthly_run']) {
            $ts = strtotime((string) $status['last_monthly_run']);
            $status['monthly_stale'] = $ts !== false && $ts < time() - 40 * 86400;
        }

        return $status;
    }
}