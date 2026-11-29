<?php

namespace App\Http\Controllers\Front;

use App\Http\Controllers\BaseController;
use App\Services\Communication\OutboundAutopilotService;

/**
 * AutopilotController — per-user, opt-in outbound outreach desk (S840).
 *
 * Works in the mobile app's browser view and in any browser at /user/autopilot.
 * Opt-in requires explicit consent; the worker is dry-run by default.
 */
class AutopilotController extends BaseController
{
    private function requireUser(): int
    {
        $uid = (int)($_SESSION['user_id'] ?? 0);
        if ($uid <= 0) {
            header('Location: ' . BASE_URL . '/login?redirect=/user/autopilot');
            exit;
        }
        return $uid;
    }

    public function index()
    {
        $uid = $this->requireUser();
        $svc = new OutboundAutopilotService();

        // S850: the desk is linked from customer Support AND associate Field Ops
        // (and reachable by agent/employee deep links). Render it in the caller's
        // own portal chrome — a hardcoded customer layout stranded associates in
        // the buyer sidebar with no way back to their desk. Mirrors UserController.
        $this->layout = match ($_SESSION['role'] ?? '') {
            'associate' => 'layouts/associate',
            'agent'     => 'layouts/agent',
            'employee', 'telecaller', 'backoffice_staff' => 'layouts/employee',
            default     => 'layouts/customer',
        };
        $this->render('pages/user/autopilot', [
            'page_title'   => 'Auto Outreach - APS Dream Home',
            'current_page' => 'autopilot',
            'settings'     => $svc->getSettings($uid),
            'stats'        => $svc->stats($uid),
            'recent'       => $svc->recent($uid, 10),
            'flash_success' => $this->getFlash('flash_success', ''),
            'flash_error'   => $this->getFlash('flash_error', ''),
        ]);
    }

    public function saveSettings()
    {
        $uid = $this->requireUser();
        $this->validateCsrfOrFail();
        $svc = new OutboundAutopilotService();
        $r = $svc->saveSettings($uid, [
            'enabled'      => !empty($_POST['enabled']) ? 1 : 0,
            'consent'      => !empty($_POST['consent']) ? 1 : 0,
            'channels'     => $_POST['channels'] ?? [],
            'daily_cap'    => $_POST['daily_cap'] ?? null,
            'hourly_cap'   => $_POST['hourly_cap'] ?? null,
            'pace_seconds' => $_POST['pace_seconds'] ?? null,
            'quiet_start'  => $_POST['quiet_start'] ?? null,
            'quiet_end'    => $_POST['quiet_end'] ?? null,
        ]);
        $this->setFlash($r['success'] ? 'flash_success' : 'flash_error',
            $r['success'] ? 'Auto outreach settings saved.' : ($r['error'] ?? 'Could not save'));
        header('Location: ' . BASE_URL . '/user/autopilot');
        exit;
    }

    public function enqueue()
    {
        $uid = $this->requireUser();
        $this->validateCsrfOrFail();
        $svc = new OutboundAutopilotService();
        $r = $svc->enqueue(
            $uid,
            (int)($_POST['lead_id'] ?? 0),
            (string)($_POST['phone'] ?? ''),
            (string)($_POST['channel'] ?? 'sms'),
            (string)($_POST['message'] ?? '')
        );
        if (!empty($r['duplicate'])) {
            $this->setFlash('flash_success', 'Already queued in the last 24 hours.');
        } elseif (!empty($r['success'])) {
            $this->setFlash('flash_success', 'Queued for ' . (string)($_POST['channel'] ?? 'sms') . ' at ' . ($r['scheduled_at'] ?? 'now'));
        } else {
            $this->setFlash('flash_error', $r['error'] ?? 'Could not queue');
        }
        header('Location: ' . BASE_URL . '/user/autopilot');
        exit;
    }
}
