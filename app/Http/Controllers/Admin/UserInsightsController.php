<?php
namespace App\Http\Controllers\Admin;

/**
 * User Insights — who uses the web/app on what device, what problems
 * they hit, and what feedback/suggestions they leave. Read-only
 * aggregation over existing captures (visitor tracking, api_tokens,
 * app_feedback, grievance/helpdesk queues, monitoring errors). Every
 * section degrades to an honest empty state instead of breaking.
 */
class UserInsightsController extends AdminController
{
    public function index()
    {
        $this->requireAdmin();
        $tid = (int)($_SESSION['tenant_id'] ?? 1);

        $data = ['page_title' => 'User Insights — Devices, Problems & Feedback'];
        $data['deviceSplit'] = $this->deviceSplit($tid);
        $data['uaCoverage'] = $this->safeOne(fn() => $this->db->fetchOne(
            "SELECT COUNT(*) AS total_sessions, SUM(user_agent IS NULL OR user_agent = '') AS ua_empty
               FROM visitor_sessions
              WHERE tenant_id = ? AND first_visit >= DATE_SUB(NOW(), INTERVAL 30 DAY)",
            [$tid]
        ), ['total_sessions' => 0, 'ua_empty' => 0]);
        $data['topPages'] = $this->safeFetch(fn() => $this->db->fetchAll(
            "SELECT page_url, COUNT(*) AS views FROM visitor_page_views
              WHERE tenant_id = ? AND created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)
              GROUP BY page_url ORDER BY views DESC LIMIT 8",
            [$tid]
        ), []);
        $data['tokenStats'] = $this->safeOne(fn() => $this->db->fetchOne(
            "SELECT COUNT(*) AS total,
                    SUM(device_info IS NOT NULL AND device_info <> '') AS with_device,
                    SUM(last_used_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)) AS active_30d
               FROM api_tokens WHERE tenant_id = ?",
            [$tid]
        ), ['total' => 0, 'with_device' => 0, 'active_30d' => 0]);
        $data['pushPlatforms'] = $this->safeFetch(fn() => $this->db->fetchAll(
            "SELECT platform, COUNT(*) AS c, SUM(last_used_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)) AS active_30d
               FROM push_tokens WHERE tenant_id = ? GROUP BY platform ORDER BY c DESC LIMIT 8",
            [$tid]
        ), []);
        $data['pushByRole'] = $this->safeFetch(fn() => $this->db->fetchAll(
            "SELECT user_type, platform, COUNT(*) AS c, SUM(last_used_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)) AS active_30d
               FROM push_tokens WHERE tenant_id = ? GROUP BY user_type, platform ORDER BY c DESC LIMIT 12",
            [$tid]
        ), []);
        $data['feedbackCounts'] = $this->safeFetch(fn() => $this->db->fetchAll(
            "SELECT platform, feedback_type, status, COUNT(*) AS c FROM app_feedback
              WHERE tenant_id = ? GROUP BY platform, feedback_type, status ORDER BY c DESC LIMIT 15",
            [$tid]
        ), []);
        $data['recentFeedback'] = $this->safeFetch(fn() => $this->db->fetchAll(
            "SELECT id, title, description, feedback_type, platform, app_version, rating, status, created_at
               FROM app_feedback WHERE tenant_id = ? ORDER BY id DESC LIMIT 8",
            [$tid]
        ), []);
        $data['suggestions'] = $this->safeFetch(fn() => $this->db->fetchAll(
            "SELECT id, title, platform, rating, status, created_at FROM app_feedback
              WHERE tenant_id = ? AND feedback_type = 'suggestion' ORDER BY id DESC LIMIT 5",
            [$tid]
        ), []);
        $data['openCounts'] = [
            'grievances' => $this->safeCount(fn() => (int)$this->db->fetchOne(
                "SELECT COUNT(*) AS c FROM township_resident_grievances WHERE tenant_id = ? AND status NOT IN ('closed','resolved')",
                [$tid]
            )['c']),
            'helpdesk' => $this->safeCount(fn() => (int)$this->db->fetchOne(
                "SELECT COUNT(*) AS c FROM helpdesk_tickets WHERE tenant_id = ? AND status = 'open'",
                [$tid]
            )['c']),
            'support' => $this->safeCount(fn() => (int)$this->db->fetchOne(
                "SELECT COUNT(*) AS c FROM support_tickets WHERE tenant_id = ? AND status = 'open'",
                [$tid]
            )['c']),
        ];
        $data['recentErrors'] = $this->safeFetch(
            fn() => \App\Services\Monitoring\ErrorTrackerService::getRecent(5),
            []
        );

        return $this->render('admin/user_insights', $data);
    }

    /**
     * Web views/sessions by device class, last 30 days. Device class is
     * derived from the UA stored on visitor_sessions (first visit);
     * sessions without a UA (probes/bots/dev clients) stay 'unknown'
     * and are shown honestly rather than guessed.
     */
    private function deviceSplit(int $tid): array
    {
        return $this->safeFetch(fn() => $this->db->fetchAll(
            "SELECT CASE
                WHEN ua IS NULL OR ua = '' THEN 'unknown'
                WHEN ua LIKE '%iPad%' OR ua LIKE '%Tablet%' OR (ua LIKE '%Android%' AND ua NOT LIKE '%Mobile%') THEN 'tablet'
                WHEN ua LIKE '%Mobile%' OR ua LIKE '%Android%' OR ua LIKE '%iPhone%' OR ua LIKE '%iPod%' THEN 'mobile'
                ELSE 'desktop' END AS device_type,
                COUNT(*) AS views, COUNT(DISTINCT v.session_id) AS sessions
               FROM visitor_page_views v
               LEFT JOIN (
                    SELECT session_id, MAX(user_agent) AS ua
                      FROM visitor_sessions WHERE tenant_id = ? GROUP BY session_id
               ) u ON u.session_id = v.session_id
              WHERE v.tenant_id = ? AND v.created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)
              GROUP BY device_type ORDER BY views DESC",
            [$tid, $tid]
        ), []);
    }

    private function safeFetch(callable $fn, array $default): array
    {
        try {
            $r = $fn();
            return is_array($r) ? $r : $default;
        } catch (\Throwable $e) {
            error_log('UserInsights: ' . $e->getMessage());
            return $default;
        }
    }

    private function safeOne(callable $fn, array $default): array
    {
        try {
            $r = $fn();
            return is_array($r) ? $r : $default;
        } catch (\Throwable $e) {
            error_log('UserInsights: ' . $e->getMessage());
            return $default;
        }
    }

    private function safeCount(callable $fn): int
    {
        try {
            return (int)$fn();
        } catch (\Throwable $e) {
            error_log('UserInsights: ' . $e->getMessage());
            return 0;
        }
    }
}
