<?php

namespace App\Http\Controllers\Api;

use PDO;
use App\Core\Controller;
use App\Services\Voice\TwilioVoiceService;
use App\Services\Voice\TwiMLBuilder;

/**
 * APS Dream Home - Twilio Voice Webhook Controller
 *
 * Receives inbound POSTs from Twilio:
 *   - /api/twilio/voice          : initial call answer
 *   - /api/twilio/voice/status   : call status changes (queued/completed/...)
 *   - /api/twilio/voice/recording: recording ready
 *   - /api/twilio/voice/gather   : DTMF/speech result from <Gather>
 *
 * All responses are TwiML XML. All inbound requests are verified via
 * the X-Twilio-Signature HMAC.
 *
 * Skip CSRF — Twilio can't carry our CSRF token.
 */
class TwilioVoiceWebhookController extends Controller
{
    /** @var TwilioVoiceService */
    protected $voice;

    public function __construct($request = null)
    {
        parent::__construct($request);
        $this->voice = new TwilioVoiceService();
    }

    /**
     * Build the full URL Twilio used to call us (for HMAC verification).
     * Behind ngrok/Apache we may see X-Forwarded-Proto/Host instead of HTTPS.
     */
    protected function buildCallbackUrl()
    {
        $proto = $_SERVER['HTTP_X_FORWARDED_PROTO'] ?? null;
        if (!$proto) {
            $proto = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
        }
        $proto = strtolower((string) $proto);
        if (!in_array($proto, ['http', 'https'], true)) {
            $proto = 'http';
        }

        $host = $_SERVER['HTTP_X_FORWARDED_HOST'] ?? $_SERVER['HTTP_HOST'] ?? 'localhost';
        $uri  = $_SERVER['REQUEST_URI'] ?? '/api/twilio/voice';
        return $proto . '://' . $host . $uri;
    }

    /**
     * Verify the incoming Twilio request. In test mode (TWILIO_TEST_MODE=true),
     * we skip verification so test scripts can drive the webhooks.
     */
    protected function verifyTwilioOrTest()
    {
        $testMode = ($_ENV['TWILIO_TEST_MODE'] ?? '') === 'true' || getenv('TWILIO_TEST_MODE') === 'true';
        if ($testMode) return true;
        $sig = $_SERVER['HTTP_X_TWILIO_SIGNATURE'] ?? '';
        $params = $_POST ?: [];
        return $this->voice->verifyWebhookSignature($this->buildCallbackUrl(), $params, $sig);
    }

    /**
     * Return a TwiML response.
     */
    protected function respondTwiML($xml)
    {
        header('Content-Type: text/xml; charset=utf-8');
        echo $xml;
        exit;
    }

    /**
     * Resolve the lead name + tenant for a scheduled AI call so the dynamic
     * script can personalise its greeting (and read ai_call_scripts in the
     * correct tenant scope). Best-effort: null when unavailable.
     */
    protected function resolveScheduleLead(int $scheduleId): ?array
    {
        if ($scheduleId <= 0) {
            return null;
        }
        try {
            $pdo = \App\Core\Database\Database::getInstance()->getConnection();
            $stmt = $pdo->prepare(
                "SELECT l.name AS name, s.tenant_id AS tenant_id
                   FROM ai_calling_schedule s
                   LEFT JOIN leads l ON l.id = s.lead_id
                  WHERE s.id = ?"
            );
            $stmt->execute([$scheduleId]);
            $row = $stmt->fetch(\PDO::FETCH_ASSOC);
            return $row ?: null;
        } catch (\Throwable $e) {
            error_log('TwilioVoiceWebhookController::resolveScheduleLead: ' . $e->getMessage());
            return null;
        }
    }

    /* ------------------------------------------------------------------ */
    /*  POST /api/twilio/voice — initial inbound / outbound answer        */
    /* ------------------------------------------------------------------ */
    public function voice()
    {
        $params = $_POST;
        $callSid = $params['CallSid'] ?? '';
        $from    = $params['From']    ?? '';
        $to      = $params['To']      ?? '';
        $direction = $params['Direction'] ?? 'outbound-api';

        if (!$this->verifyTwilioOrTest()) {
            http_response_code(403);
            echo 'Forbidden: invalid Twilio signature';
            return;
        }

        // For inbound calls, play a greeting and gather DTMF.
        // For outbound AI calls, generate the appropriate TwiML for the
        // agent type (site_visit / property_inquiry / follow_up).
        $type = $params['CustomParam'] ?? $_GET['type'] ?? 'greeting';
        $gatherUrl = '/api/twilio/voice/gather';

        // Dynamic script path: when the AI dialer passes ?script=<code>,
        // build TwiML from ai_call_scripts rather than the static menu.
        // Falls back to the static menu if the script cannot be resolved.
        $scriptCode = trim((string)($_GET['script'] ?? ''));
        if ($scriptCode !== '') {
            $scheduleId = isset($_GET['schedule_id']) ? (int)$_GET['schedule_id'] : 0;
            $lead = $this->resolveScheduleLead($scheduleId);
            $xml = $this->voice->generateTwiMLFromScript($scriptCode, [
                'gatherUrl' => $gatherUrl,
                'lead_name' => $lead['name'] ?? '',
                'tenant_id' => isset($lead['tenant_id']) ? (int)$lead['tenant_id'] : 1,
            ]);
            $this->respondTwiML($xml);
            return;
        }

        switch ($type) {
            case 'site_visit':
                $xml = $this->voice->generateSiteVisitTwiML(['gatherUrl' => '/api/twilio/voice/gather']);
                break;
            case 'property_inquiry':
                $xml = $this->voice->generatePropertyInquiryTwiML(['gatherUrl' => '/api/twilio/voice/gather']);
                break;
            case 'follow_up':
                $xml = $this->voice->generateFollowUpTwiML(['gatherUrl' => '/api/twilio/voice/gather']);
                break;
            case 'greeting':
            default:
                $xml = $this->voice->generateGreetingTwiML();
                break;
        }

        $this->respondTwiML($xml);
    }

    /* ------------------------------------------------------------------ */
    /*  POST /api/twilio/voice/status — call status callback              */
    /* ------------------------------------------------------------------ */
    public function status()
    {
        $params = $_POST;
        $callSid = $params['CallSid'] ?? '';
        $status  = $params['CallStatus'] ?? 'unknown';
        $duration = isset($params['CallDuration']) ? (int)$params['CallDuration'] : null;

        if (!$this->verifyTwilioOrTest()) {
            http_response_code(403);
            echo 'Forbidden';
            return;
        }

        $this->voice->updateSessionStatus($callSid, $status, ['duration' => $duration]);

        // Close the outbound schedule row so the CRM dialer reports the real
        // outcome once Twilio finishes the call (previously left 'processing').
        // Retry window (2026-12-16): busy / no-answer are NOT terminal —
        // the schedule returns to 'pending' for the next attempt (cron
        // time check + attempt_count < max_attempts gate the redial), so
        // a busy customer is retried instead of dying at attempt 1 of 3.
        // True failures and exhausted attempts stay terminal 'failed'.
        $terminal = [
            'completed' => 'completed',
            'busy'      => 'pending',
            'failed'    => 'failed',
            'no-answer' => 'pending',
            'canceled'  => 'cancelled',
        ];
        $target = $terminal[strtolower($status)] ?? null;
        if ($target !== null && $callSid !== '') {
            try {
                $db = \App\Core\Database\Database::getInstance();
$pdo = $db->getPdo();
                if ($pdo) {
                    if ($target === 'pending') {
                        // Reschedule: +6h within the same day; business
                        // hours cap (cron window 9-20) keeps it sane.
                        $stmt = $pdo->prepare(
                            "UPDATE ai_calling_schedule s
                               JOIN ai_call_sessions ss ON ss.id = s.call_session_id
                                  SET s.status = 'pending',
                                      s.scheduled_date = IF(DATE_ADD(NOW(), INTERVAL 6 HOUR) > CONCAT(CURDATE(), ' 20:00:00'), DATE_ADD(CURDATE(), INTERVAL 1 DAY), DATE_ADD(CURDATE(), INTERVAL 6 HOUR)),
                                      s.scheduled_time = IF(DATE_ADD(NOW(), INTERVAL 6 HOUR) > CONCAT(CURDATE(), ' 20:00:00'), '10:00:00', DATE_FORMAT(DATE_ADD(NOW(), INTERVAL 6 HOUR), '%H:%i:%s')),
                                      s.result_notes = CONCAT('call_status=', ?, ' duration=', ?, ' retry_scheduled'),
                                      s.updated_at = NOW()
                                WHERE ss.call_sid = ? AND s.attempt_count < s.max_attempts"
                        );
                        $stmt->execute([$status, $duration !== null ? (string)$duration : '', $callSid]);
                    } else {
                        $stmt = $pdo->prepare(
                            "UPDATE ai_calling_schedule s
                               JOIN ai_call_sessions ss ON ss.id = s.call_session_id
                                  SET s.status = ?,
                                      s.result_notes = CONCAT('call_status=', ?, ' duration=', ?),
                                      s.updated_at = NOW()
                                WHERE ss.call_sid = ?"
                        );
                        $stmt->execute([$target, $status, $duration !== null ? (string)$duration : '', $callSid]);
                    }
                }
            } catch (\Throwable $e) {
                error_log('TwilioVoiceWebhookController::status schedule close: ' . $e->getMessage());
            }
        }

        // Twilio expects 200 OK + TwiML (or 204) for status callbacks.
        header('Content-Type: text/xml; charset=utf-8');
        echo '<?xml version="1.0" encoding="UTF-8"?><Response/>';
        exit;
    }

    /* ------------------------------------------------------------------ */
    /*  POST /api/twilio/voice/recording — recording ready                */
    /* ------------------------------------------------------------------ */
    public function recording()
    {
        $params = $_POST;
        $callSid       = $params['CallSid']       ?? '';
        $recordingSid  = $params['RecordingSid']  ?? '';
        $recordingUrl  = $params['RecordingUrl']  ?? '';
        $duration      = $params['RecordingDuration'] ?? null;

        if (!$this->verifyTwilioOrTest()) {
            http_response_code(403);
            echo 'Forbidden';
            return;
        }

        if (!$this->voice || !$callSid) {
            header('Content-Type: text/xml; charset=utf-8');
            echo '<?xml version="1.0" encoding="UTF-8"?><Response/>';
            exit;
        }

        // Try to persist the recording URL to ai_call_sessions for playback.
        try {
            $db = \App\Core\Database\Database::getInstance();
$pdo = $db->getPdo();
            if ($pdo) {
                $stmt = $pdo->prepare(
                    "UPDATE ai_call_sessions
                        SET recording_url = ?,
                            recording_duration = COALESCE(?, recording_duration),
                            updated_at = NOW()
                      WHERE call_sid = ?"
                );
                $stmt->execute([$recordingUrl, $duration !== null ? (int)$duration : null, $callSid]);
            }
        } catch (\Throwable $e) {
        // Best-effort; never fail the webhook.
        error_log($e->getMessage());
        }

        header('Content-Type: text/xml; charset=utf-8');
        echo '<?xml version="1.0" encoding="UTF-8"?><Response/>';
        exit;
    }

    /* ------------------------------------------------------------------ */
    /*  POST /api/twilio/voice/gather — DTMF/speech input                  */
    /* ------------------------------------------------------------------ */
    public function gather()
    {
        $params = $_POST;
        $callSid   = $params['CallSid']   ?? '';
        $digits    = $params['Digits']    ?? '';
        $speech    = $params['SpeechResult'] ?? '';
        $type      = $params['CustomParam'] ?? $_GET['type'] ?? 'site_visit';

        if (!$this->verifyTwilioOrTest()) {
            http_response_code(403);
            echo 'Forbidden';
            return;
        }

        // Map the DTMF digit to a semantic outcome so the CRM learns what the
        // customer chose — not just the numeral.
        $outcome = null;
        $interest = 'none';
        $followUp = 0;
        $followUpDate = null;
        if ($digits === '1') {
            $outcome = 'interested';
            $interest = 'warm';
            $followUp = 1;
            $followUpDate = (new \DateTimeImmutable('+1 day'))->format('Y-m-d');
        } elseif ($digits === '2') {
            $outcome = 'callback';
            $interest = 'cold';
            $followUp = 1;
            $followUpDate = (new \DateTimeImmutable('+2 days'))->format('Y-m-d');
        } elseif ($digits === '3') {
            $outcome = 'transfer';
            $interest = 'hot';
            $followUp = 0;
        } elseif ($digits !== '') {
            $outcome = 'no_response';
            $interest = 'none';
        }

        // Persist the DTMF result against the session AND close the schedule
        // row so the dialer does not re-call someone who already answered.
        $pdo = null;
        try {
            $db = \App\Core\Database\Database::getInstance();
            $pdo = $db->getPdo();
            if ($pdo && $callSid) {
                $sets = [
                    "call_transcript = CONCAT(COALESCE(call_transcript, ''), IFNULL(?, ''), IFNULL(CONCAT(' ', ?), ''))",
                    "transcript = CONCAT(COALESCE(transcript, ''), IFNULL(?, ''), IFNULL(CONCAT(' ', ?), ''))",
                    "updated_at = NOW()",
                ];
                $params = [$digits ?: null, $speech ?: null, $digits ?: null, $speech ?: null];

                if ($outcome !== null) {
                    $sets[] = 'customer_response = ?';
                    $sets[] = 'interest_level = ?';
                    $sets[] = 'outcome = ?';
                    $sets[] = 'follow_up_required = ?';
                    $params[] = $outcome;
                    $params[] = $interest;
                    $params[] = $outcome;
                    $params[] = $followUp;
                    if ($followUpDate !== null) {
                        $sets[] = 'follow_up_date = ?';
                        $params[] = $followUpDate;
                    }
                }

                $stmt = $pdo->prepare(
                    'UPDATE ai_call_sessions SET ' . implode(', ', $sets) . ' WHERE call_sid = ?'
                );
                $params[] = $callSid;
                $stmt->execute($params);

                if ($outcome !== null) {
                    $stmt = $pdo->prepare(
                        "UPDATE ai_calling_schedule s
                           JOIN ai_call_sessions ss ON ss.id = s.call_session_id
                              SET s.status = 'completed',
                                  s.result_notes = CONCAT('digit=', ?, ' outcome=', ?),
                                  s.updated_at = NOW()
                            WHERE ss.call_sid = ?"
                    );
                    $stmt->execute([$digits, $outcome, $callSid]);
                }
            }
        } catch (\Throwable $e) {
        // ignore
        error_log($e->getMessage());
        }
        // Outcome handoff: log the call outcome on the lead's timeline and
        // ping the assigned owner so follow-up actually happens.
        if ($outcome !== null && $callSid !== '' && $pdo) {
            try {
                $db = \App\Core\Database\Database::getInstance();
                $handoff = $pdo->prepare(
                    "SELECT s.lead_id, s.phone AS sched_phone, s.script_template, s.tenant_id AS sched_tenant, ss.id AS session_pk, l.assigned_to, l.phone AS lead_phone
                       FROM ai_call_sessions ss
                       JOIN ai_calling_schedule s ON s.call_session_id = ss.id
                       LEFT JOIN leads l ON l.id = s.lead_id
                      WHERE ss.call_sid = ?
                      LIMIT 1"
                );
                $handoff->execute([$callSid]);
                $row = $handoff->fetch(\PDO::FETCH_ASSOC);
                $leadId = (int)($row['lead_id'] ?? 0);
                if ($leadId > 0) {
                    $note = 'AI call outcome: ' . $outcome . ' (digit ' . $digits . ')';
                    if ($followUpDate !== null) {
                        $note .= ' - follow up by ' . $followUpDate;
                    }
                    $pdo->prepare(
                        "INSERT INTO lead_activities (lead_id, activity_type, description, new_value, tenant_id, created_at)
                         VALUES (?, 'ai_call_outcome', ?, ?, 1, NOW())"
                    )->execute([$leadId, $note, $outcome]);

                    $assignedTo = (int)($row['assigned_to'] ?? 0);
                    if ($assignedTo > 0) {
                        $notifier = new \App\Services\NotificationService($db);
                        $notifier->notify(
                            'ai_call_outcome',
                            'Lead #' . $leadId . ': AI call outcome ' . strtoupper((string)$outcome)
                                . ($followUpDate !== null ? ' - follow up by ' . $followUpDate : ' - follow up now') . '.',
                            $assignedTo,
                            '/employee/leads/' . $leadId,
                            'AI Call Outcome'
                        );
                    }

                    // Book the follow-up into the CRM task queue (upgrade
                    // 2026-12-16): outcome note + notification alone left
                    // the callback to memory. Interested/callback outcomes
                    // with a due date and an assignee get a real call task.
                    // Dedupe: skip when an open AI-call task for this lead
                    // already exists (Twilio retries this webhook).
                    if ($assignedTo > 0 && $followUpDate !== null && in_array($outcome, ['interested', 'callback'], true)) {
                        $existsStmt = $pdo->prepare(
                            "SELECT id FROM crm_tasks
                              WHERE lead_id = ? AND task_type = 'call' AND status IN ('pending','in_progress')
                                AND title LIKE ?
                              LIMIT 1"
                        );
                        $existsStmt->execute([$leadId, '%AI call%']);
                        if (!$existsStmt->fetch(\PDO::FETCH_ASSOC)) {
                            $tenantStmt = $pdo->query("SELECT tenant_id FROM leads WHERE id = " . (int)$leadId);
                            $leadTenant = (int)($tenantStmt->fetchColumn() ?: 1);
                            $pdo->prepare(
                                "INSERT INTO crm_tasks
                                    (tenant_id, lead_id, assigned_to, created_by, task_type, title, description, priority, status, due_date)
                                 VALUES (?, ?, ?, ?, 'call', ?, ?, ?, 'pending', ?)"
                            )->execute([
                                $leadTenant,
                                $leadId,
                                $assignedTo,
                                $assignedTo,
                                'AI call follow-up: ' . $outcome,
                                $note . ' (CallSid ' . $callSid . ')',
                                $outcome === 'interested' ? 'high' : 'medium',
                                $followUpDate,
                            ]);
                        }
                    }

                    // Callback loop closure (upgrade 2026-12-16): digit 2
                    // promises "we will call you back" but previously no
                    // new AI schedule was ever booked, so the AI never
                    // called back. Book the callback AI call now (same
                    // script, follow-up date, 10:00) via the existing
                    // scheduleCall() dedupe (pending/processing guard).
                    // Digit 3 (talk to agent) with live transfer unavailable
                    // also promises an agent callback in the TwiML below —
                    // book the CRM task for that path too.
                    if ($outcome === 'callback' && $followUpDate !== null) {
                        try {
                            $cbPhone = trim((string)($row['sched_phone'] ?? '')) !== ''
                                ? (string)$row['sched_phone']
                                : (string)($row['lead_phone'] ?? '');
                            $cbScript = (string)($row['script_template'] ?? 'follow_up');
                            $cbAgent = $assignedTo > 0 ? $assignedTo : 1;
                            $cbResult = $this->voice->scheduleCall(
                                $leadId,
                                $cbPhone,
                                $cbAgent,
                                $followUpDate,
                                '10:00:00',
                                $cbScript !== '' ? $cbScript : 'follow_up',
                                'high',
                                ''
                            );
                            if (!empty($cbResult['success'])) {
                                $pdo->prepare(
                                    "INSERT INTO lead_activities (lead_id, activity_type, description, new_value, tenant_id, created_at)
                                     VALUES (?, 'ai_call_callback_scheduled', ?, ?, ?, NOW())"
                                )->execute([$leadId, 'AI callback booked for ' . $followUpDate . ' (schedule #' . (int)$cbResult['schedule_id'] . ', CallSid ' . $callSid . ')', $followUpDate, (int)($row['sched_tenant'] ?? 1)]);
                            }
                        } catch (\Throwable $e) {
                            error_log('TwilioVoiceWebhookController::gather callback schedule: ' . $e->getMessage());
                        }
                    } elseif ($outcome === 'transfer' && $assignedTo > 0) {
                        try {
                            $existsStmt = $pdo->prepare(
                                "SELECT id FROM crm_tasks
                                  WHERE lead_id = ? AND task_type = 'call' AND status IN ('pending','in_progress')
                                    AND title LIKE ?
                                  LIMIT 1"
                            );
                            $existsStmt->execute([$leadId, '%AI call%']);
                            if (!$existsStmt->fetch(\PDO::FETCH_ASSOC)) {
                                $leadTenant = (int)($row['sched_tenant'] ?? 1);
                                $pdo->prepare(
                                    "INSERT INTO crm_tasks
                                        (tenant_id, lead_id, assigned_to, created_by, task_type, title, description, priority, status, due_date)
                                     VALUES (?, ?, ?, ?, 'call', ?, ?, 'urgent', 'pending', CURDATE())"
                                )->execute([
                                    $leadTenant,
                                    $leadId,
                                    $assignedTo,
                                    $assignedTo,
                                    'AI call transfer: agent callback',
                                    $note . ' (CallSid ' . $callSid . ')',
                                ]);
                            }
                        } catch (\Throwable $e) {
                            error_log('TwilioVoiceWebhookController::gather transfer task: ' . $e->getMessage());
                        }
                    }
                }
            } catch (\Throwable $e) {
                error_log('TwilioVoiceWebhookController::gather handoff: ' . $e->getMessage());
            }
        }
        $builder = new TwiMLBuilder();

        if ($digits === '1') {
            $builder->say("Thank you. Your response has been recorded. An agent will follow up shortly.", 'alice', 'en')
                    ->hangup();
        } elseif ($digits === '2') {
            $builder->say("Got it. We will reschedule and call you back. Goodbye.", 'alice', 'en')
                    ->hangup();
        } elseif ($digits === '3') {
            $forward = trim((string)($_ENV['AGENT_FORWARD_NUMBER'] ?? getenv('AGENT_FORWARD_NUMBER') ?: ''));
            if ($forward !== '' && preg_match('/^\+[1-9][0-9]{8,14}$/', $forward)) {
                $builder->say("Connecting you to an agent now. Please hold.", 'alice', 'en')
                        ->dial($forward, ['timeout' => 30]);
            } else {
                $builder->say("Thank you. One of our agents will call you back shortly. Goodbye.", 'alice', 'en')
                        ->hangup();
            }
        } else {
            $builder->say("Sorry, we did not understand your selection. Goodbye.", 'alice', 'en')
                    ->hangup();
        }

        $this->respondTwiML($builder->toXml());
    }
}
