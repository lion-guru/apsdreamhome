<?php

namespace App\Http\Controllers\Front;

use App\Http\Controllers\BaseController;
use App\Services\Campaign\CampaignService;

/**
 * Public tracking endpoints for marketing campaigns (email/sms/whatsapp).
 * No auth by design (email clients / link clicks). Token is capability secret.
 * Redirects are allowlisted to same-host/relative URLs to prevent open redirect abuse.
 */
class CampaignTrackingController extends BaseController
{
    private function service(): CampaignService
    {
        return new CampaignService($this->db);
    }

    public function open($token = '')
    {
        $token = trim((string)$token);
        if ($token !== '') {
            try {
                $this->service()->markRecipientOpenedByToken($token, $this->meta());
            } catch (\Throwable $e) {
                error_log('CampaignTrackingController::open: ' . $e->getMessage());
            }
        }
        $gif = base64_decode('R0lGODlhAQABAIAAAAAAAP///yH5BAEAAAAALAAAAAABAAEAAAIBRAA7', true) ?: '';
        header('Content-Type: image/gif');
        header('Content-Length: ' . strlen($gif));
        header('Cache-Control: no-store, no-cache, must-revalidate');
        echo $gif;
        exit;
    }

    public function click($token = '')
    {
        $token = trim((string)$token);
        $target = trim((string)($_GET['url'] ?? ''));
        $safe = $this->safeRedirectTarget($target);
        if ($safe === null) {
            http_response_code(400);
            header('Content-Type: text/plain; charset=UTF-8');
            echo 'Invalid or missing redirect URL.';
            exit;
        }
        if ($token !== '') {
            try {
                $this->service()->markRecipientClickedByToken($token, $this->meta(['target_url' => $safe]));
            } catch (\Throwable $e) {
                error_log('CampaignTrackingController::click: ' . $e->getMessage());
            }
        }
        header('Location: ' . $safe, true, 302);
        exit;
    }

    public function convert($token = '')
    {
        $token = trim((string)$token);
        $target = trim((string)($_GET['url'] ?? ''));
        $safe = $this->safeRedirectTarget($target, true);
        if ($token !== '') {
            try {
                $this->service()->markRecipientConvertedByToken($token, $this->meta(['target_url' => $safe ?? '', 'source' => $_GET['source'] ?? 'tracked_link']));
            } catch (\Throwable $e) {
                error_log('CampaignTrackingController::convert: ' . $e->getMessage());
            }
        }

        if ($safe !== null) {
            header('Location: ' . $safe, true, 302);
            exit;
        }

        $accept = strtolower((string)($_SERVER['HTTP_ACCEPT'] ?? ''));
        if (str_contains($accept, 'application/json') || ($_GET['format'] ?? '') === 'json') {
            header('Content-Type: application/json; charset=UTF-8');
            echo json_encode(['ok' => $token !== '', 'tracked' => $token !== '']);
            exit;
        }

        header('Content-Type: text/html; charset=UTF-8');
        echo '<!doctype html><html><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Thank you</title></head><body style="font-family:Arial,sans-serif;padding:24px;max-width:720px;margin:0 auto;"><h2>Thank you</h2><p>Your response has been recorded.</p><p><a href="' . htmlspecialchars(rtrim((string)BASE_URL, '/'), ENT_QUOTES, 'UTF-8') . '">Go to website</a></p></body></html>';
        exit;
    }

    private function meta(array $extra = []): array
    {
        return $extra + [
            'ip_address' => (string)($_SERVER['REMOTE_ADDR'] ?? ''),
            'user_agent' => (string)($_SERVER['HTTP_USER_AGENT'] ?? ''),
            'referer' => (string)($_SERVER['HTTP_REFERER'] ?? ''),
        ];
    }

    private function safeRedirectTarget(string $target, bool $allowEmpty = false): ?string
    {
        $base = rtrim((string)BASE_URL, '/');
        $baseHost = parse_url($base, PHP_URL_HOST);
        if ($target === '') {
            return $allowEmpty ? null : $base . '/';
        }
        $isRelative = str_starts_with($target, '/') && !str_starts_with($target, '//');
        $host = parse_url($target, PHP_URL_HOST);
        $scheme = strtolower((string)(parse_url($target, PHP_URL_SCHEME) ?? ''));
        $isSameHost = $host !== null && $baseHost !== null && strcasecmp((string)$host, (string)$baseHost) === 0 && in_array($scheme, ['http', 'https'], true);
        if ($isRelative) return $base . $target;
        if ($isSameHost) return $target;
        return null;
    }
}
