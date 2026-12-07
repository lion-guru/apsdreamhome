<?php

namespace App\Services\Communication;

use App\Core\Database\Database;
use App\Helpers\SecurityHelper;

/**
 * OutboundAutopilotService — per-user, paced outreach foundation (S840).
 *
 * WHAT THIS IS:
 *  - An opt-in switch per user (with recorded consent).
 *  - A queue with per-user daily/hourly caps, quiet hours and spacing, so a
 *    book of leads is dripped out slowly instead of blasted at once.
 *  - A worker that is DRY-RUN BY DEFAULT. Live hand-off to existing provider
 *    queues requires APS_ALLOW_AUTOPILOT_LIVE=1.
 *
 * WHAT THIS IS NOT (be explicit — do not overclaim):
 *  - It cannot send from a consumer's personal SIM. Jio/Airtel landline and
 *    Jio Join have no dial/SMS API. Messages go through the existing provider
 *    queues (SmsService / whatsapp_messages); caller-ID masking is a provider
 *    feature, not something this service can guarantee.
 *  - Live auto-dialing is NOT enabled here. `call` rows are skipped with an
 *    honest reason until the owner opts in separately.
 */
class OutboundAutopilotService
{
    private $db;

    public const CHANNELS = ['sms', 'whatsapp', 'call'];
    public const MAX_DAILY_CAP = 500;   // hard ceiling (owner may lower per user)
    public const MAX_HOURLY_CAP = 60;
    public const MIN_PACE_SECONDS = 5;
    public const MAX_PACE_SECONDS = 3600;

    public function __construct()
    {
        $this->db = Database::getInstance();
    }

    /** Default settings for a user who never opted in. Always disabled. */
    private function tenantIdForUser(int $userId): int
    {
        try {
            $row = $this->db->fetchOne('SELECT tenant_id FROM users WHERE id = ?', [$userId]);
            if ($row && isset($row['tenant_id'])) return max(1, (int)$row['tenant_id']);
        } catch (\Throwable $e) {
        }
        return 1;
    }

    public function defaults(int $userId): array
    {
        return [
            'user_id'      => $userId,
            'enabled'      => 0,
            'channels'     => 'sms,whatsapp',
            'daily_cap'    => 300,
            'hourly_cap'   => 20,
            'pace_seconds' => 30,
            'quiet_start'  => '21:00:00',
            'quiet_end'    => '08:00:00',
            'consent_at'   => null,
        ];
    }

    public function getSettings(int $userId): array
    {
        if ($userId <= 0) return $this->defaults($userId);
        $row = $this->db->fetchOne('SELECT * FROM autopilot_settings WHERE user_id = ? LIMIT 1', [$userId]);
        return $row ?: $this->defaults($userId);
    }

    /**
     * Save per-user settings. Enabling requires an explicit consent flag from
     * the UI (consent=1); without it the switch stays OFF.
     */
    public function saveSettings(int $userId, array $data): array
    {
        if ($userId <= 0) return ['success' => false, 'error' => 'Invalid user'];

        $cur = $this->getSettings($userId);
        $rawChannels = $data['channels'] ?? $cur['channels'];
        if (is_array($rawChannels)) {
            $parts = $rawChannels;
        } else {
            $parts = explode(',', (string)$rawChannels);
        }
        $channels = [];
        foreach ($parts as $c) {
            $c = trim((string)$c);
            if (in_array($c, self::CHANNELS, true) && !in_array($c, $channels, true)) $channels[] = $c;
        }
        if (!$channels) $channels = ['sms'];

        $enabled = !empty($data['enabled']) ? 1 : 0;
        $consentAt = $cur['consent_at'];
        if ($enabled && empty($consentAt)) {
            if (empty($data['consent'])) {
                return ['success' => false, 'error' => 'Consent is required before enabling autopilot'];
            }
            $consentAt = date('Y-m-d H:i:s');
        }
        // Opting out clears consent so a future opt-in is a fresh, explicit act.
        if (!$enabled) $consentAt = null;

        $daily = max(1, min(self::MAX_DAILY_CAP, (int)($data['daily_cap'] ?? $cur['daily_cap'])));
        $hourly = max(1, min(self::MAX_HOURLY_CAP, (int)($data['hourly_cap'] ?? $cur['hourly_cap'])));
        $pace = max(self::MIN_PACE_SECONDS, min(self::MAX_PACE_SECONDS, (int)($data['pace_seconds'] ?? $cur['pace_seconds'])));

        $quietStart = $this->validTime($data['quiet_start'] ?? $cur['quiet_start']) ?: '21:00:00';
        $quietEnd = $this->validTime($data['quiet_end'] ?? $cur['quiet_end']) ?: '08:00:00';

        try {
            $existing = $this->db->fetchOne('SELECT id FROM autopilot_settings WHERE user_id = ?', [$userId]);
            $fields = [
                'enabled' => $enabled,
                'channels' => implode(',', $channels),
                'daily_cap' => $daily,
                'hourly_cap' => $hourly,
                'pace_seconds' => $pace,
                'quiet_start' => $quietStart,
                'quiet_end' => $quietEnd,
                'consent_at' => $consentAt,
                'tenant_id' => $this->tenantIdForUser($userId),
                'user_id' => $userId,
            ];
            if ($existing) {
                unset($fields['user_id']);
                $this->db->update('autopilot_settings', $fields, 'user_id = :uid', ['uid' => $userId]);
            } else {
                $this->db->insert('autopilot_settings', $fields);
            }
            return ['success' => true, 'settings' => $this->getSettings($userId)];
        } catch (\Throwable $e) {
            error_log('[Autopilot] saveSettings failed: ' . $e->getMessage());
            return ['success' => false, 'error' => 'Could not save settings'];
        }
    }

    /**
     * Queue one outreach item. Caps are enforced BEFORE insert so nobody can
     * blow through their daily allowance by spamming enqueue calls.
     */
    public function enqueue(int $userId, int $leadId, string $phone, string $channel, string $message): array
    {
        if ($userId <= 0) return ['success' => false, 'error' => 'Invalid user'];
        $phone = preg_replace('/\D+/', '', $phone);
        if (strlen($phone) < 10 || strlen($phone) > 15) return ['success' => false, 'error' => 'Valid phone required'];
        if (!in_array($channel, self::CHANNELS, true)) return ['success' => false, 'error' => 'Invalid channel'];
        $message = trim($message);
        if ($message === '') return ['success' => false, 'error' => 'Message required'];
        $message = mb_substr($message, 0, 500);

        $s = $this->getSettings($userId);
        // Dedupe: identical phone+channel+message within 24h.
        $dup = $this->db->fetchOne(
            'SELECT id FROM autopilot_queue WHERE user_id=? AND phone=? AND channel=? AND message=? AND created_at >= DATE_SUB(NOW(), INTERVAL 24 HOUR) LIMIT 1',
            [$userId, $phone, $channel, $message]
        );
        if ($dup) return ['success' => true, 'duplicate' => true, 'message' => 'Already queued in the last 24 hours'];

        $todayRow = $this->db->fetchOne(
            "SELECT COUNT(*) AS c FROM autopilot_queue WHERE user_id=? AND created_at >= CURDATE() AND status IN ('pending','processing','sent')",
            [$userId]
        );
        $today = (int)($todayRow['c'] ?? 0);
        if ($today >= (int)$s['daily_cap']) {
            return ['success' => false, 'error' => 'Daily cap reached (' . (int)$s['daily_cap'] . ')'];
        }

        // Pace: never schedule two items closer than pace_seconds for one user.
        $last = $this->db->fetchOne('SELECT scheduled_at FROM autopilot_queue WHERE user_id=? ORDER BY scheduled_at DESC LIMIT 1', [$userId]);
        $when = $last && !empty($last['scheduled_at'])
            ? date('Y-m-d H:i:s', max(time(), strtotime($last['scheduled_at']) + (int)$s['pace_seconds']))
            : date('Y-m-d H:i:s');

        try {
            $id = $this->db->insert('autopilot_queue', [
                'tenant_id' => $this->tenantIdForUser($userId),
                'user_id' => $userId,
                'lead_id' => $leadId ?: null,
                'phone' => $phone,
                'channel' => $channel,
                'message' => $message,
                'scheduled_at' => $when,
                'status' => 'pending',
                'attempts' => 0,
                'created_at' => date('Y-m-d H:i:s'),
            ]);
            return ['success' => true, 'id' => $id, 'scheduled_at' => $when];
        } catch (\Throwable $e) {
            error_log('[Autopilot] enqueue failed: ' . $e->getMessage());
            return ['success' => false, 'error' => 'Could not queue'];
        }
    }

    public function stats(int $userId): array
    {
        if ($userId <= 0) return ['sent_today' => 0, 'queued' => 0, 'failed' => 0, 'by_channel' => []];
        $sent = $this->db->fetchOne(
            "SELECT COUNT(*) AS c FROM autopilot_queue WHERE user_id=? AND sent_at >= CURDATE() AND status='sent'",
            [$userId]
        );
        $queued = $this->db->fetchOne(
            "SELECT COUNT(*) AS c FROM autopilot_queue WHERE user_id=? AND status='pending'",
            [$userId]
        );
        $failed = $this->db->fetchOne(
            "SELECT COUNT(*) AS c FROM autopilot_queue WHERE user_id=? AND status IN ('failed','skipped') AND created_at >= CURDATE()",
            [$userId]
        );
        $rows = $this->db->fetchAll(
            "SELECT channel, COUNT(*) AS c FROM autopilot_queue WHERE user_id=? AND sent_at >= CURDATE() AND status='sent' GROUP BY channel",
            [$userId]
        );
        $by = [];
        foreach ($rows as $r) $by[$r['channel']] = (int)$r['c'];
        return [
            'sent_today' => (int)($sent['c'] ?? 0),
            'queued' => (int)($queued['c'] ?? 0),
            'failed' => (int)($failed['c'] ?? 0),
            'by_channel' => $by,
        ];
    }

    public function recent(int $userId, int $limit = 10): array
    {
        if ($userId <= 0) return [];
        $limit = max(1, min(50, $limit));
        return $this->db->fetchAll(
            'SELECT id, phone, channel, status, scheduled_at, sent_at, error FROM autopilot_queue WHERE user_id=? ORDER BY id DESC LIMIT ' . $limit,
            [$userId]
        );
    }

    /**
     * Paced worker. DRY-RUN by default — never touches provider queues unless
     * APS_ALLOW_AUTOPILOT_LIVE=1. Call channel is always skipped (owner gate).
     */
    public function processDue(int $limit = 20, bool $dryRun = null): array
    {
        if ($dryRun === null) $dryRun = strtoupper((string)(getenv('APS_ALLOW_AUTOPILOT_LIVE') ?: '')) !== '1';
        $limit = max(1, min(100, $limit));

        $users = $this->db->fetchAll(
            "SELECT s.* FROM autopilot_settings s WHERE s.enabled=1 AND s.consent_at IS NOT NULL"
        );
        $out = ['dry_run' => $dryRun, 'users' => 0, 'processed' => 0, 'sent' => 0, 'skipped' => 0, 'failed' => 0, 'preview' => []];

        foreach ($users as $s) {
            $uid = (int)$s['user_id'];
            if ($this->inQuietHours($s)) continue;
            $out['users']++;

            $hourSent = (int)$this->db->fetchOne(
                "SELECT COUNT(*) AS c FROM autopilot_queue WHERE user_id=? AND sent_at >= DATE_SUB(NOW(), INTERVAL 1 HOUR) AND status='sent'",
                [$uid]
            )['c'];
            $daySent = (int)$this->db->fetchOne(
                "SELECT COUNT(*) AS c FROM autopilot_queue WHERE user_id=? AND sent_at >= CURDATE() AND status='sent'",
                [$uid]
            )['c'];
            if ($hourSent >= (int)$s['hourly_cap'] || $daySent >= (int)$s['daily_cap']) continue;

            $slots = min($limit - $out['processed'], (int)$s['hourly_cap'] - $hourSent, (int)$s['daily_cap'] - $daySent);
            if ($slots <= 0) continue;

            $last = $this->db->fetchOne('SELECT sent_at FROM autopilot_queue WHERE user_id=? AND sent_at IS NOT NULL ORDER BY sent_at DESC LIMIT 1', [$uid]);
            $nextAt = $last && !empty($last['sent_at'])
                ? strtotime($last['sent_at']) + (int)$s['pace_seconds']
                : 0;

            $rows = $this->db->fetchAll(
                "SELECT * FROM autopilot_queue WHERE user_id=? AND status='pending' AND scheduled_at <= NOW() ORDER BY scheduled_at ASC LIMIT " . $slots,
                [$uid]
            );
            $allowed = explode(',', (string)$s['channels']);

            foreach ($rows as $row) {
                if ($nextAt > time()) break; // spacing — drip, never burst
                $out['processed']++;
                $id = (int)$row['id'];
                $channel = $row['channel'];

                if ($dryRun) {
                    $out['preview'][] = ['id' => $id, 'user_id' => $uid, 'channel' => $channel, 'phone' => $row['phone']];
                    $nextAt = time() + (int)$s['pace_seconds'];
                    continue;
                }
                if (!in_array($channel, $allowed, true)) {
                    $this->db->update('autopilot_queue', ['status' => 'skipped', 'error' => 'Channel not enabled for this user'], 'id = :id', ['id' => $id]);
                    $out['skipped']++;
                    continue;
                }
                if ($channel === 'call') {
                    // Explicit owner gate — never auto-dial a real customer.
                    $this->db->update('autopilot_queue', ['status' => 'skipped', 'error' => 'Live auto-dial is owner-gated'], 'id = :id', ['id' => $id]);
                    $out['skipped']++;
                    continue;
                }

                try {
                    $ref = $this->handOff($channel, $row['phone'], $row['message'], $uid, (int)($s['tenant_id'] ?? 1));
                    $this->db->update('autopilot_queue', [
                        'status' => 'sent', 'sent_at' => date('Y-m-d H:i:s'),
                        'provider_ref' => $ref, 'attempts' => (int)$row['attempts'] + 1,
                    ], 'id = :id', ['id' => $id]);
                    $out['sent']++;
                    $nextAt = time() + (int)$s['pace_seconds'];
                } catch (\Throwable $e) {
                    $this->db->update('autopilot_queue', [
                        'status' => 'failed', 'error' => mb_substr($e->getMessage(), 0, 250),
                        'attempts' => (int)$row['attempts'] + 1,
                    ], 'id = :id', ['id' => $id]);
                    $out['failed']++;
                }
            }
        }
        return $out;
    }

    /** Hand a due item to the EXISTING provider queues — no new carrier API. */
    private function handOff(string $channel, string $phone, string $message, int $userId, int $tenantId = 1): string
    {
        if ($channel === 'sms') {
            $svc = new SmsService();
            $r = $svc->queue($phone, $message);
            if (empty($r['success'])) throw new \RuntimeException('SMS queue rejected');
            return 'sms_queue:user=' . $userId;
        }
        if ($channel === 'whatsapp') {
            $this->db->insert('whatsapp_messages', [
                'tenant_id' => max(1, $tenantId),
                'phone_number' => $phone,
                'message' => mb_substr($message, 0, 500),
                'direction' => 'outbound',
                'status' => 'pending',
                'contact_phone' => $phone,
                'created_at' => date('Y-m-d H:i:s'),
                'updated_at' => date('Y-m-d H:i:s'),
            ]);
            return 'whatsapp_messages:user=' . $userId;
        }
        throw new \RuntimeException('Unsupported channel');
    }

    private function inQuietHours(array $s): bool
    {
        $now = date('H:i:s');
        $start = $s['quiet_start'] ?? '21:00:00';
        $end = $s['quiet_end'] ?? '08:00:00';
        if ($start === $end) return false;
        if ($start < $end) return $now >= $start && $now < $end; // e.g. 01:00-08:00
        return $now >= $start || $now < $end;                   // e.g. 21:00-08:00
    }

    private function validTime($v): ?string
    {
        if (!is_string($v)) return null;
        return preg_match('/^([01]\d|2[0-3]):[0-5]\d(:[0-5]\d)?$/', $v) ? $v : null;
    }
}
