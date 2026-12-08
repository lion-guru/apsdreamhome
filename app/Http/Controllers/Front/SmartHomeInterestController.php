<?php

namespace App\Http\Controllers\Front;

use App\Core\Database\Database;
use App\Core\Middleware\TenantContext;
use App\Http\Controllers\BaseController;

/**
 * SmartHomeInterestController — customer smart-home interest desk.
 *
 * A logged-in customer registers interest in a smart-home device
 * (optionally a specific active iot_device_catalog entry) and a preferred
 * date; the desk then contacts them to discuss installation. Interest
 * register only — no price, order, payment or installation is confirmed
 * through this form.
 */
class SmartHomeInterestController extends BaseController
{
    use \App\Traits\TenantAwareTrait;

    /**
     * Mirror of CustomerInsightsController::requireCustomerLogin():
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

    public function submit()
    {
        $this->requireCustomerLogin();
        $this->validateCsrfOrFail();

        $tid = (int) TenantContext::getId();
        if ($tid <= 0) {
            $tid = 1;
        }
        $db = Database::getInstance();

        // Optional device: verify an active catalogue entry and snapshot
        // its name at submission time (catalogue renames must not rewrite
        // what the customer asked about).
        $deviceRaw = trim((string) ($_POST['device_id'] ?? ''));
        $deviceId = null;
        $deviceName = null;
        if ($deviceRaw !== '') {
            $deviceIdParsed = filter_var($deviceRaw, FILTER_VALIDATE_INT);
            $device = null;
            if ($deviceIdParsed !== false && (int) $deviceIdParsed > 0) {
                $tidSql = $tid > 1 ? " AND tenant_id = ?" : "";
                $device = $db->fetchOne(
                    "SELECT id, name FROM iot_device_catalog WHERE id = ? AND is_active = 1{$tidSql} LIMIT 1",
                    $tid > 1 ? [(int) $deviceIdParsed, $tid] : [(int) $deviceIdParsed]
                );
            }
            if (!$device) {
                $this->setFlash('error', 'Please choose a valid smart-home device, or leave the device blank.');
                $this->redirect('/user/smart-home');
                return;
            }
            $deviceId = (int) $device['id'];
            $name = mb_substr(trim((string) ($device['name'] ?? '')), 0, 150);
            $deviceName = $name !== '' ? $name : null;
        }

        // Optional preferred date: only a real Y-m-d date today or later.
        $preferredDate = trim((string) ($_POST['preferred_date'] ?? ''));
        if ($preferredDate !== '') {
            $parsedDate = \DateTimeImmutable::createFromFormat('Y-m-d', $preferredDate);
            if ($parsedDate === false || $parsedDate->format('Y-m-d') !== $preferredDate || $preferredDate < date('Y-m-d')) {
                $this->setFlash('error', 'Please choose a valid future preferred date, or leave it blank.');
                $this->redirect('/user/smart-home');
                return;
            }
        }

        $notes = mb_substr(trim((string) ($_POST['notes'] ?? '')), 0, 2000);

        try {
            $db->insert('smart_home_requests', [
                'tenant_id' => $tid,
                'customer_id' => (int) $_SESSION['user_id'],
                'device_id' => $deviceId,
                'device_name' => $deviceName,
                'preferred_date' => $preferredDate !== '' ? $preferredDate : null,
                'notes' => $notes !== '' ? $notes : null,
                'status' => 'pending',
            ]);
            $this->setFlash('success', 'Smart-home interest submitted — our desk will contact you to discuss installation. No price is promised here.');
        } catch (\Throwable $e) {
            error_log('SmartHomeInterestController::submit: ' . $e->getMessage());
            $this->setFlash('error', 'Could not submit your interest. Please try again.');
        }
        $this->redirect('/user/smart-home');
    }
}
