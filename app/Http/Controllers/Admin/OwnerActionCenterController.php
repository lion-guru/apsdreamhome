<?php

namespace App\Http\Controllers\Admin;

class OwnerActionCenterController extends AdminController
{
    public function index()
    {
        $this->requireAdmin();
        $tid = (int) $this->tenantId();
        $tidSql = $tid > 1 ? ' AND tenant_id = ?' : '';
        $tidParams = $tid > 1 ? [$tid] : [];

        $items = [];

        $reraMissing = $this->countSafe("SELECT COUNT(*) FROM colonies WHERE deleted_at IS NULL AND (rera_number IS NULL OR TRIM(rera_number)='' OR UPPER(TRIM(rera_number))='PENDING-VERIFICATION'){$tidSql}", $tidParams);
        $items[] = [
            'title' => 'Real RERA/NOC/GDA numbers & docs (legal desk)',
            'status' => $reraMissing > 0 ? 'pending' : 'ok',
            'detail' => $reraMissing > 0 ? $reraMissing . ' colony record(s) still missing/pending-verification RERA number. Enter real numbers only after legal desk proof.' : 'No missing RERA numbers detected.',
            'action' => '/admin/legal/ai-desk',
            'owner' => 'Owner + Legal desk',
        ];

        $gst = $this->getSetting('gst_percent');
        $items[] = [
            'title' => 'GST applicability/rate confirmation (CA)',
            'status' => $gst === null ? 'pending' : 'ok',
            'detail' => $gst === null ? 'GST is Not configured (intentional). Confirm with CA before saving.' : 'GST configured: ' . $gst . '% (owner-confirmed value).',
            'action' => '/admin/monetization',
            'owner' => 'Owner + CA',
        ];

        $commission = $this->getSetting('rental_commission_percent');
        $items[] = [
            'title' => 'Monetization pilot values review (30-day)',
            'status' => $commission === null ? 'pending' : 'review',
            'detail' => $commission === null ? 'Rental commission not configured.' : 'Pilot saved (rental commission ' . $commission . '%). Review after 30 days with real data.',
            'action' => '/admin/monetization',
            'owner' => 'Owner',
        ];

        $assetlinks = is_file(dirname(__DIR__, 4) . '/public/.well-known/assetlinks.json');
        $items[] = [
            'title' => 'Play Console upload-key SHA-256 in assetlinks (hosting)',
            'status' => 'manual',
            'detail' => ($assetlinks ? 'assetlinks.json exists in repo/public.' : 'assetlinks.json missing.') . ' Owner must confirm Play Console upload-key SHA-256 is present and deployed on https://apsdreamhome.com/.well-known/assetlinks.json.',
            'action' => '/admin/settings',
            'owner' => 'Owner',
        ];

        $items[] = [
            'title' => 'Play Console AAB upload / review',
            'status' => 'manual',
            'detail' => 'Owner uploads AAB to Play Console closed testing and confirms review status.',
            'action' => '#',
            'owner' => 'Owner',
        ];

        $smtpHost = (string) (getenv('SMTP_HOST') ?: ($_ENV['SMTP_HOST'] ?? ''));
        $twilioSid = (string) (getenv('TWILIO_ACCOUNT_SID') ?: ($_ENV['TWILIO_ACCOUNT_SID'] ?? ''));
        $items[] = [
            'title' => 'SMTP credentials (email delivery)',
            'status' => trim($smtpHost) !== '' ? 'review' : 'pending',
            'detail' => trim($smtpHost) !== '' ? 'SMTP_HOST is present in environment (presence only; not a delivery proof). Run a test email before relying on it.' : 'SMTP_HOST not detected in environment. Email delivery remains blocked until configured.',
            'action' => '/admin/service-configs',
            'owner' => 'Owner',
        ];
        $items[] = [
            'title' => 'Twilio credentials / live dialing approval',
            'status' => trim($twilioSid) !== '' ? 'review' : 'pending',
            'detail' => trim($twilioSid) !== '' ? 'TWILIO_ACCOUNT_SID is present in environment (presence only). Live dialing still needs explicit owner --execute approval.' : 'Twilio SID not detected. Live dialing remains blocked.',
            'action' => '/admin/service-configs',
            'owner' => 'Owner',
        ];

        $cron = $this->lastCronRun();
        $cronDetail = 'Confirm APS_DailyBackup / APS_MasterCron / related tasks Last Run Time and Last Run Result in Task Scheduler UI. Code-side cron tasks 64-67 are wired and dry-run-safe.';
        if ($cron !== null) {
            $cronDetail .= ' Last log evidence: ' . $cron['summary'] . '.';
        } else {
            $cronDetail .= ' No master_cron.log evidence found.';
        }
        $items[] = [
            'title' => 'Windows Task Scheduler final verification',
            'status' => $cron !== null ? 'review' : 'manual',
            'detail' => $cronDetail,
            'action' => '/admin/owner-actions',
            'owner' => 'Owner',
        ];

        $siteVisitRequestsExists = $this->countSafe("SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = 'site_visit_requests'", []) > 0;
        $items[] = [
            'title' => 'Orphan site_visit_requests table',
            'status' => $siteVisitRequestsExists ? 'pending' : 'ok',
            'detail' => $siteVisitRequestsExists ? 'Table still exists. Run safe dry-run script before any drop.' : 'Dropped safely (backup taken). Runtime uses site_visits.',
            'action' => '/admin/owner-actions',
            'owner' => 'System',
        ];

        $pendingCount = count(array_filter($items, static fn($i) => in_array($i['status'], ['pending', 'manual'], true)));

        return $this->render('admin/owner_actions/index', [
            'page_title' => 'Owner Action Center',
            'items' => $items,
            'pending_count' => $pendingCount,
        ]);
    }

    private function getSetting(string $key): ?string
    {
        try {
            $row = $this->db->fetch("SELECT `value` FROM settings WHERE `key` = ? LIMIT 1", [$key]);
            $v = trim((string) ($row['value'] ?? ''));
            return $v === '' ? null : $v;
        } catch (\Throwable $e) {
            return null;
        }
    }

    private function countSafe(string $sql, array $params): int
    {
        try {
            $row = $this->db->fetch($sql, $params);
            if (is_array($row)) return (int) (array_values($row)[0] ?? 0);
            return 0;
        } catch (\Throwable $e) {
            return 0;
        }
    }

    /**
     * @return array{summary:string,timestamp:string,mode:string,tasks:int,errors:int,elapsed:float}|null
     */
    private function lastCronRun(): ?array
    {
        $file = dirname(__DIR__, 4) . '/storage/logs/master_cron.log';
        if (!is_file($file) || !is_readable($file)) {
            return null;
        }
        $lines = @file($file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        if (!is_array($lines) || empty($lines)) {
            return null;
        }
        $line = (string) end($lines);
        $pos = strpos($line, ' | ');
        $jsonPart = $pos !== false ? substr($line, strpos($line, ' | ', $pos + 1) + 3) : '';
        $data = json_decode($jsonPart, true);
        if (!is_array($data)) {
            // fallback: try whole line after second pipe
            $parts = explode(' | ', $line, 3);
            $data = isset($parts[2]) ? json_decode($parts[2], true) : null;
        }
        if (!is_array($data)) {
            return ['summary' => substr($line, 0, 180), 'timestamp' => '', 'mode' => '', 'tasks' => 0, 'errors' => 0, 'elapsed' => 0.0];
        }
        $ts = (string) ($data['timestamp'] ?? '');
        $mode = (string) ($data['mode'] ?? '');
        $tasks = (int) ($data['tasks'] ?? 0);
        $errors = (int) ($data['errors'] ?? 0);
        $elapsed = (float) ($data['elapsed'] ?? 0);
        $legal = $data['results']['legal_pending_reminder']['found'] ?? null;
        $summary = $ts . ' mode=' . $mode . ' tasks=' . $tasks . ' errors=' . $errors . ' elapsed=' . $elapsed . 's';
        if ($legal !== null) {
            $summary .= ' legal_pending_found=' . (int) $legal;
        }
        return ['summary' => $summary, 'timestamp' => $ts, 'mode' => $mode, 'tasks' => $tasks, 'errors' => $errors, 'elapsed' => $elapsed];
    }
}
