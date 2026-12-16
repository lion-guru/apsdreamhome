<?php

namespace App\Services\Voice;

use App\Services\AI\VoiceService as UnifiedAIService;

/**
 * AIVoicePipeline - Legacy wrapper for backward compatibility
 *
 * @deprecated Use App\Services\AI\VoiceService instead
 * AI voice pipeline merged into unified VoiceService.
 */
class AIVoicePipeline extends UnifiedAIService
{
    /**
     * @deprecated Use parent constructor instead
     */
    public function __construct()
    {
        parent::__construct();
    }

    /**
     * One voice-chat turn (called by AutoDialerController::voiceChat).
     *
     * This method was referenced by the endpoint but never implemented,
     * so every voice-chat turn threw "Call to undefined method" and the
     * caller fell back to a generic apology — the public voice booking
     * widget could never actually book anything. Implementation mirrors
     * SmartAIController's proven wiring: ConversationEngine slot-flow
     * first (book_site_visit etc., persisted in ai_chat_conversations),
     * confirmation executes via ActionHandlers, otherwise AIService for
     * general replies. Transcript is appended to the call session, and
     * a successful site-visit booking closes the session as completed/
     * interested so sessions do not leak in 'in_progress'.
     *
     * @return array{response_text:string,fallback:string,intent:string,sentiment:string,engine:string,booked:bool}
     */
    public function processTurn($sessionId, $message, $channel = 'text'): array
    {
        $sessionId = (int)$sessionId;
        $message = trim((string)$message);
        $reply = '';
        $intent = 'general';
        $engineName = 'fallback';
        $booked = false;
        $cancelled = false;

        $userId = null;
        $role = 'guest';
        $userName = 'Guest';
        if (!empty($_SESSION['user_id'])) {
            $userId = (int)$_SESSION['user_id'];
            $role = (string)($_SESSION['role'] ?? 'guest');
            $userName = (string)($_SESSION['name'] ?? 'Guest');
        }

        $db = \App\Core\Database\Database::getInstance();
        $engineSessionId = 'voice_' . $sessionId;
        try {
            $engine = new \App\Services\AI\ConversationEngine($engineSessionId, $userId, $role, $userName, $db);
            $r = $engine->processMessage($message);
            if (!empty($r['handled'])) {
                $reply = (string)($r['response'] ?? '');
                $intent = (string)($r['action_data']['action'] ?? 'general');
                $engineName = 'conversation';
                // Cancel exit: engine cancelled the slot-flow (reply is the
                // flow cancel_message or the no-active notice) - close the
                // voice session instead of leaking it in_progress. The
                // engine keeps the action name in action_data on cancel,
                // so detect on the cancel-intent input + reply wording.
                if (preg_match('/^(cancel|cancel\s*karo|ruk|stop|nahi\s*chahiye|bhool\s*jao|chhodo|exit)$/i', $message)
                    && preg_match('/cancel/i', $reply)) {
                    $cancelled = true;
                }
            } else {
                $active = null;
                try {
                    $active = $db->fetch(
                        "SELECT * FROM ai_chat_conversations WHERE session_id = ? AND status = 'confirm' ORDER BY id DESC LIMIT 1",
                        [$engineSessionId]
                    );
                } catch (\Throwable $e) {
                    $active = null;
                }
                if ($active) {
                    $cr = $engine->handleConfirmation($active, $message);
                    if (!empty($cr['handled'])) {
                        $reply = (string)($cr['response'] ?? '');
                        $intent = (string)($cr['action_data']['action'] ?? 'general');
                        $engineName = 'conversation';
                        $result = $cr['action_data']['result'] ?? null;
                        if (is_array($result) && $intent === 'book_site_visit' && !empty($result['success'])) {
                            $booked = true;
                        }
                    }
                }
            }
        } catch (\Throwable $e) {
            error_log('AIVoicePipeline ConversationEngine: ' . $e->getMessage());
        }

        if ($reply === '') {
            try {
                $ai = new \App\Services\AI\AIService();
                $aiResult = $ai->processMessage($message, [
                    'session_id' => $engineSessionId,
                    'user_id' => $userId ?? 0,
                    'role' => $role,
                ]);
                $reply = (string)($aiResult['response'] ?? '');
                $intent = (string)($aiResult['intent'] ?? 'general');
                $engineName = $reply !== '' ? 'ai' : 'fallback';
            } catch (\Throwable $e) {
                error_log('AIVoicePipeline AIService: ' . $e->getMessage());
            }
        }
        if ($reply === '') {
            $reply = 'माफ़ कीजिए, मैं समझ नहीं पाया। कृपया दोबारा बताएं।';
            $engineName = 'fallback';
        }

        // Persist transcript; close the session on booking or cancel.
        try {
            if ($cancelled && !$booked) {
                $db->execute(
                    "UPDATE ai_call_sessions
                        SET transcript = CONCAT(COALESCE(transcript, ''), '\n[User] ', ?, '\n[Assistant] ', ?),
                            last_intent = 'cancelled', status = 'completed', ended_at = NOW(),
                            outcome = 'cancelled', customer_response = 'no_answer',
                            interest_level = 'none', updated_at = NOW()
                      WHERE id = ?",
                    [$message, $reply, $sessionId]
                );
            } elseif ($booked) {
                $db->execute(
                    "UPDATE ai_call_sessions
                        SET transcript = CONCAT(COALESCE(transcript, ''), '\n[User] ', ?, '\n[Assistant] ', ?),
                            last_intent = ?, status = 'completed', ended_at = NOW(),
                            outcome = 'interested', customer_response = 'interested',
                            interest_level = 'warm', follow_up_required = 1,
                            follow_up_date = DATE_ADD(CURDATE(), INTERVAL 1 DAY),
                            updated_at = NOW()
                      WHERE id = ?",
                    [$message, $reply, $intent, $sessionId]
                );
            } else {
                $db->execute(
                    "UPDATE ai_call_sessions
                        SET transcript = CONCAT(COALESCE(transcript, ''), '\n[User] ', ?, '\n[Assistant] ', ?),
                            last_intent = ?, updated_at = NOW()
                      WHERE id = ?",
                    [$message, $reply, $intent, $sessionId]
                );
            }
        } catch (\Throwable $e) {
            error_log('AIVoicePipeline transcript persist: ' . $e->getMessage());
        }

        return [
            'response_text' => $reply,
            'fallback' => $reply,
            'intent' => $intent,
            'sentiment' => 'neutral',
            'engine' => $engineName,
            'booked' => $booked,
            'cancelled' => $cancelled,
        ];
    }
}
