<?php

namespace App\Http\Controllers\Front;

use App\Core\Middleware\TenantContext;
use App\Http\Controllers\BaseController;

/**
 * MuhuratController — customer view of upcoming muhurat dates.
 *
 * Read-only calendar of dates entered by our desk from traditional
 * calendars. This system computes no panchang and generates no
 * auspicious dates of its own; the page tells customers to verify
 * with their family priest/panchang before finalising.
 */
class MuhuratController extends BaseController
{
    use \App\Traits\TenantAwareTrait;

    /**
     * Mirror of SmartHomeInterestController::requireCustomerLogin():
     * customers are identified by the user_id session key, and a session
     * carrying a non-customer role is sent back to /login.
     */
    private function requireCustomerLogin(): void
    {
        @session_start();
        if (!isset($_SESSION['user_id'])) {
            header('Location: ' . (defined('BASE_URL') ? BASE_URL : '') . '/login');
            exit;
        }
        $userType = $_SESSION['role'] ?? '';
        if ($userType !== '' && $userType !== 'customer') {
            header('Location: ' . (defined('BASE_URL') ? BASE_URL : '') . '/login');
            exit;
        }
    }

    public function index()
    {
        $this->requireCustomerLogin();

        $tid = (int) TenantContext::getId();
        if ($tid <= 0) {
            $tid = 1;
        }
        $tidSql = $tid > 1 ? ' AND tenant_id = ?' : '';

        $rows = [];
        try {
            $rows = $this->db->fetchAll(
                "SELECT id, muhurat_date, label, notes
                 FROM muhurat_dates
                 WHERE is_active = 1 AND muhurat_date >= ?{$tidSql}
                 ORDER BY muhurat_date ASC, id ASC
                 LIMIT 100",
                array_merge([date('Y-m-d')], $tid > 1 ? [$tid] : [])
            ) ?: [];
        } catch (\Throwable $e) {
            error_log('MuhuratController::index: ' . $e->getMessage());
            $rows = [];
        }

        $grouped = [];
        foreach ($rows as $row) {
            $date = (string) ($row['muhurat_date'] ?? '');
            $monthKey = strlen($date) >= 7 ? substr($date, 0, 7) : 'unknown';
            $ts = strtotime($date);
            $monthLabel = $ts !== false ? date('F Y', $ts) : $monthKey;
            if (!isset($grouped[$monthKey])) {
                $grouped[$monthKey] = ['label' => $monthLabel, 'rows' => []];
            }
            $grouped[$monthKey]['rows'][] = $row;
        }

        return $this->render('user/calc/muhurat', [
            'page_title' => 'Muhurat Dates',
            'rows' => $rows,
            'grouped' => $grouped,
        ]);
    }
}
