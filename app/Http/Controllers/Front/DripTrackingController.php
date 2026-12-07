<?php

namespace App\Http\Controllers\Front;

use App\Http\Controllers\BaseController;

/**
 * DripTrackingController — public open/click tracking for drip emails
 * (backlog #23, AB campaigns only — pixel/links are injected solely when a
 * campaign has is_ab_test enabled, see CampaignService::processDripQueue).
 *
 * These are unauthenticated capability endpoints by design (mail clients
 * fetch them). Worst-case abuse is polluting open/click statistics for a
 * guessed log id; click redirects are allowlisted to this site's own URLs
 * to prevent open-redirect abuse.
 */
class DripTrackingController extends BaseController
{
    public function open($id)
    {
        $logId = (int) $id;
        if ($logId > 0) {
            try {
                $this->db->execute(
                    "UPDATE drip_email_log SET opened_at = COALESCE(opened_at, NOW()) WHERE id = ?",
                    [$logId]
                );
            } catch (\Throwable $e) {
                error_log('DripTrackingController::open: ' . $e->getMessage());
            }
        }
        $gif = base64_decode('R0lGODlhAQABAIAAAAAAAP///yH5BAEAAAAALAAAAAABAAEAAAIBRAA7', true) ?: '';
        header('Content-Type: image/gif');
        header('Content-Length: ' . strlen($gif));
        header('Cache-Control: no-store, no-cache, must-revalidate');
        echo $gif;
        exit;
    }

    public function click($id)
    {
        $logId = (int) $id;
        $target = trim((string) ($_GET['url'] ?? ''));
        $base = rtrim((string) BASE_URL, '/');
        $baseHost = parse_url($base, PHP_URL_HOST);

        $isRelative = str_starts_with($target, '/') && !str_starts_with($target, '//');
        $host = $target !== '' ? parse_url($target, PHP_URL_HOST) : null;
        $isSameHost = $host !== null && $baseHost !== null && strcasecmp($host, (string) $baseHost) === 0;
        if ($target === '' || (!$isRelative && !$isSameHost)) {
            http_response_code(400);
            exit('Invalid link');
        }

        if ($logId > 0) {
            try {
                $this->db->execute(
                    "UPDATE drip_email_log SET opened_at = COALESCE(opened_at, NOW()), clicked_at = COALESCE(clicked_at, NOW()) WHERE id = ?",
                    [$logId]
                );
            } catch (\Throwable $e) {
                error_log('DripTrackingController::click: ' . $e->getMessage());
            }
        }

        header('Location: ' . ($isRelative ? $base . $target : $target), true, 302);
        exit;
    }
}
