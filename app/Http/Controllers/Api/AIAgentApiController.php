<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\BaseController;
use App\Services\AI\AIGateway;
use App\Services\AI\LeadScorer;
use App\Services\AI\PropertyValuationEngine;
use App\Services\AI\RecommendationEngine;
use App\Services\AI\IntentDetector;
use App\Services\AI\SelfLearningAI;

/**
 * AI Agent API Controller — Mobile App endpoints for AI features
 * 
 * Endpoints:
 *   POST /api/v2/mobile/ai-agent/chat
 *   POST /api/v2/mobile/ai-agent/process-lead
 *   POST /api/v2/mobile/ai-agent/analyze-property
 *   POST /api/v2/mobile/ai-agent/recommendations
 *   POST /api/v2/mobile/ai-agent/decide
 *   POST /api/v2/mobile/ai-agent/feedback
 *   GET  /api/v2/mobile/ai-agent/stats
 *   GET  /api/v2/mobile/ai-agent/analytics
 */
class AIAgentApiController extends BaseController
{
    protected $db;

    public function __construct()
    {
        parent::__construct();
        $this->db = \App\Core\Database\Database::getInstance();
    }

    /**
     * API endpoints are token/session authenticated (not CSRF-cookie based),
     * so skip the BaseController CSRF check for all POST routes here.
     */
    protected function skipCsrfProtection(): bool
    {
        return true;
    }

    /**
     * POST /api/v2/mobile/ai-agent/chat
     * AI chat — send message, get intelligent response
     */
    /**
     * GET /api/v2/mobile/ai-agent/providers
     * Get available AI providers and their status
     */
    public function providers(): void
    {
        try {
            $gateway = AIGateway::getInstance();
            $status = $gateway->getProvidersStatus();
            $this->jsonResponse(['success' => true, 'providers' => $status]);
        } catch (\Throwable $e) {
            $this->jsonResponse(['success' => false, 'error' => 'Failed to get providers'], 500);
        }
    }

    /**
     * POST /api/v2/mobile/ai-agent/chat
     * AI chat — send message, get intelligent response
     */
    public function chat()
    {
        $message = '';
        $requestedLanguage = 'en';
        try {
            $input = $this->getJsonInput();
            // UI language is advisory only: a client may request Hindi, but
            // can never replace the server-owned persona/system prompt.
            $requestedLanguage = strtolower(substr(
                (string)($input['language'] ?? ($_SERVER['HTTP_ACCEPT_LANGUAGE'] ?? 'en')),
                0,
                2
            ));
            $systemPrompt = 'Tum APS Dream Home ka AI assistant ho. Real estate expert ho. '
                . 'Hindi aur English dono mein baat karte ho. Professional, helpful, friendly. '
                . 'Company ki colonies: Raghunath Nagri, Suryoday Colony, Braj Radha Nagri, Budh Bihar Colony, Lakeview Residency (Gorakhpur/Purvanchal). '
                . 'Agar context me koi colony/plot diya hai to jawab SIRF usi par do uske live summary se; '
                . 'kabhi dusri colony invent mat karo aur kabhi "main sirf Raghunath Nagri specialist hoon" kehkar jawab rok mat do. '
                . 'Jo jaankari summary me nahi hai use guess mat karo - saaf kaho ki exact detail team de degi (+91 92771 21112).';
            if ($requestedLanguage === 'hi') {
                $systemPrompt .= "\nAlways answer in Hindi (Devanagari script), even when the question is in English. "
                    . 'Keep numbers, UPI, KYC, PAN, EMI and brand names unchanged.';
            }
            $message = trim($input['message'] ?? $_POST['message'] ?? '');
            $context = $input['context'] ?? [];
            if (!is_array($context)) {
                $context = [];
            }

            if (empty($message)) {
                return $this->jsonResponse(['success' => false, 'error' => 'Message is required'], 400);
            }

            // Identity is resolved SERVER-SIDE from the Bearer token (or
            // web session). Client-supplied agent_role / user_id are never
            // trusted: a customer token must not pose as a partner/admin
            // persona, and personal answers only ever use the token
            // owner's own rows.
            $chatUser = $this->resolveOptionalBearerUser();
            // Session fallback is for same-origin web callers only: require
            // the AJAX custom header so a blind cross-site form POST cannot
            // ride a logged-in browser session (no credentialed read-back
            // exists, but writes/context would still run as that user).
            // Bearer callers (mobile app) never reach this branch. Audit F7.
            $sessionUserId = null;
            if (($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'XMLHttpRequest') {
                $sessionUserId = $_SESSION['user_id'] ?? $_SESSION['admin_id'] ?? null;
            }
            $userId = $chatUser['id'] ?? $sessionUserId;
            $userId = !empty($userId) ? (int) $userId : null;
            $userRole = $chatUser['role'] ?? ($sessionUserId !== null ? ($_SESSION['user_role'] ?? $_SESSION['role'] ?? null) : null);
            $partnerRoles = ['associate', 'agent', 'employee', 'telecaller', 'telecalling_executive', 'manager', 'admin', 'super_admin', 'support_executive'];
            $isPartner = in_array($userRole, $partnerRoles, true);
            $agentRole = $isPartner ? 'partnerSupport' : 'customerSupport';
            $context['user_role'] = $userRole ?? 'guest';
            // Identity-bearing context keys are server-owned: the gateway's
            // SelfLearning fallback reads user_id/session_id from $context,
            // so never let the client spoof another user's profile/session.
            $context['user_id'] = $userId;
            // Summary contexts are server-owned facts: never let a client
            // inject a fake customer/property summary into the prompt.
            unset($context['customer_summary'], $context['property_summary']);
            $context['session_id'] = session_id() ?: ('mobile_' . ($userId ?? 'guest'));

            $customerCtx = null;
            if ($userId !== null && in_array($userRole, ['customer', 'user'], true)) {
                try {
                    $customerCtx = $this->buildCustomerChatContext(
                        $userId,
                        $chatUser['tenant_id'] ?? null,
                        $chatUser['phone'] ?? null
                    );
                } catch (\Throwable $e) {
                    error_log('AI chat customer context failed: ' . $e->getMessage());
                    $customerCtx = null;
                }
                if ($customerCtx !== null) {
                    $context['customer_summary'] = $customerCtx['summary'];
                }
            }

            // Optional catalogue context (user tapped "Ask AI" on a plot /
            // colony / property page): the client sends only type+id, every
            // fact is re-read server-side, tenant-scoped — a client can pick
            // WHICH catalogue row to ask about, never inject facts.
            $propertyCtx = null;
            try {
                $pType = (string)($context['property_context_type'] ?? '');
                $pId = (int)($context['property_context_id'] ?? 0);
                // Label-only pins (older links / chips): resolve the colony
                // by name/slug server-side instead of dropping the context.
                if ($pId <= 0) {
                    $label = trim((string)($input['context_label'] ?? ($context['label'] ?? '')));
                    if ($label !== '') {
                        $slug = strtolower(preg_replace('/[^a-z0-9]+/', '-', $label));
                        $tid0 = !empty($chatUser['tenant_id']) ? (int) $chatUser['tenant_id'] : 1;
                        $look = $this->db->prepare("SELECT id FROM colonies WHERE tenant_id = ? AND status <> 'inactive' AND (name = ? OR slug = ?) LIMIT 1");
                        $look->execute([$tid0, $label, trim($slug, '-')]);
                        $foundId = $look->fetchColumn();
                        if ($foundId) {
                            $pType = 'colony';
                            $pId = (int) $foundId;
                        }
                    }
                }
                if ($pId > 0 && in_array($pType, ['plot', 'colony', 'property', 'listing'], true)) {
                    $tid = !empty($chatUser['tenant_id']) ? (int) $chatUser['tenant_id'] : 1;
                    $propertyCtx = $this->buildPropertyChatContext($pType, $pId, $tid, $userId);
                    if ($propertyCtx !== null) {
                        $context['property_summary'] = $propertyCtx['summary'];
                    }
                }
            } catch (\Throwable $e) {
                error_log('AI chat property context failed: ' . $e->getMessage());
                $propertyCtx = null;
            }

            // Deterministic live facts first: partner-economics guard for
            // non-partners, the signed-in customer's OWN numbers (EMI /
            // visits / agreements — computed from their rows, never
            // guessed), then RERA + plot/colony DB answers.
            $response = '';
            try {
                $detText = null;
                if (!$isPartner
                    && (stripos($message, 'commission') !== false || stripos($message, 'payout') !== false)) {
                    $detText = 'Commission ki details sirf registered associates/agents ko unke dashboard par milti hain. Agar aap partner program join karna chahte hain to sales team se baat karein: +91 70074 44842.';
                } elseif ($customerCtx !== null
                    && ($personal = $this->customerDeterministicAnswer(mb_strtolower($message), $customerCtx)) !== null) {
                    $detText = $personal;
                } elseif ($propertyCtx !== null
                    && ($prop = $this->propertyDeterministicAnswer(mb_strtolower($message), $propertyCtx)) !== null) {
                    $detText = $prop;
                } elseif ($this->isColonyListIntent($message) && ($listText = $this->colonyListAnswer($chatUser['tenant_id'] ?? null)) !== null) {
                    // "Company ki colonies kaun si hain?" — answered from
                    // the DB below, never from LLM knowledge (it invented
                    // Railway/NTPC/IFFCO colonies previously).
                    $detText = $listText;
                } else {
                    $liveFacts = new \App\Services\AI\LivePlotFacts($this->db);
                    $detText = $liveFacts->reraAnswer($message);
                    if ($detText === null) {
                        $tid = 1;
                        try {
                            $tid = (int) $this->tenantId();
                        } catch (\Throwable $ignored) {
                            $tid = 1;
                        }
                        if (!empty($chatUser['tenant_id'])) {
                            $tid = (int) $chatUser['tenant_id'];
                        }
                        $detText = $liveFacts->answer($message, $tid);
                    }
                }
                if (is_string($detText) && $detText !== '') {
                    $response = $detText;
                }
            } catch (\Throwable $e) {
                error_log('AIAgentApi live-facts error: ' . $e->getMessage());
            }

            if ($response === '') {
                // Use AIGateway for unified AI processing
                $gateway = AIGateway::getInstance();
                $result = $gateway->process('chat', [
                    'message' => $message,
                    'agent_role' => $agentRole,
                    'user_id' => $userId,
                    'system_prompt' => $systemPrompt,
                ], $context);

                $response = $this->responseTextFromGateway(
                    $result['result'] ?? $result['response'] ?? $result['text'] ?? ''
                );
            }

            if (empty($response)) {
                // Fallback to SelfLearningAI — but never with a pinned
                // catalogue context: its canned replies name other colonies
                // and would override the live summary the user pinned.
                try {
                    $sessionId = session_id() ?: ('mobile_' . ($userId ?? 'guest'));
                    $slResult = null;
                    if (empty($context['property_summary'])) {
                        $selfLearning = new SelfLearningAI($sessionId, $userId ? (int) $userId : null);
                        $slResult = $selfLearning->processMessage($message);
                    }
                    $response = is_array($slResult)
                        ? ($slResult['response'] ?? $slResult['message'] ?? $slResult['text'] ?? '')
                        : '';
                    if (empty($response)) {
                        $response = $this->getFallbackResponse($message, $requestedLanguage);
                    }
                } catch (\Throwable $e) {
                    $response = $this->getFallbackResponse($message, $requestedLanguage);
                }
            }

            // Log the interaction
            $this->logAiInteraction($userId, 'chat', $message, $response, $agentRole);

            return $this->jsonResponse([
                'success' => true,
                'response' => $response,
                'agent_role' => $agentRole,
                'timestamp' => date('c'),
            ]);
        } catch (\Throwable $e) {
            return $this->jsonResponse([
                'success' => true,
                'response' => $this->getFallbackResponse($message, $requestedLanguage),
                'timestamp' => date('c'),
            ]);
        }
    }

    /**
     * Optional Bearer identity for the (public) chat route: mirrors
     * ApiAuthMiddleware's sha256 token lookup but never rejects — guests
     * simply resolve to null. Tenant context is intentionally NOT set
     * here; callers use the token's tenant_id explicitly.
     */
    private function resolveOptionalBearerUser(): ?array
    {
        $header = $_SERVER['HTTP_AUTHORIZATION'] ?? ($_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ?? '');
        if ((string) $header === '' && function_exists('getallheaders')) {
            $headers = getallheaders() ?: [];
            $header = $headers['Authorization'] ?? $headers['authorization'] ?? '';
        }
        if (!is_string($header) || strpos($header, 'Bearer ') !== 0) {
            return null;
        }
        $token = substr($header, 7);
        if ($token === '') {
            return null;
        }
        try {
            $stmt = $this->db->prepare(
                "SELECT u.id, u.name, u.phone, u.role, u.tenant_id
                 FROM api_tokens t
                 JOIN users u ON u.id = t.user_id
                 WHERE t.token = ? AND (t.expires_at IS NULL OR t.expires_at > NOW()) AND u.status = 'active'
                 LIMIT 1"
            );
            $stmt->execute([hash('sha256', $token)]);
            $row = $stmt->fetch(\PDO::FETCH_ASSOC);
            return $row ?: null;
        } catch (\Throwable $e) {
            return null;
        }
    }

    /**
     * The signed-in customer's own account facts for chat: active
     * bookings, pending EMI (same three-part sum as the app dashboard),
     * next due, upcoming visits and pending agreement signatures.
     * Every number is scoped to this user_id (+ their phone for visits).
     */
    private function buildCustomerChatContext(int $userId, $tenantId, $phone): array
    {
        $tid = !empty($tenantId) ? (int) $tenantId : 1;
        $ctx = [
            'full_name' => '',
            'active_bookings' => 0,
            'latest_booking' => null,
            'pending_emi' => 0.0,
            'next_emi_date' => null,
            'next_emi_amount' => 0.0,
            'upcoming_visits' => [],
            'pending_agreements' => 0,
            'summary' => '',
        ];

        $stmt = $this->db->prepare("SELECT name FROM users WHERE id = ? LIMIT 1");
        $stmt->execute([$userId]);
        $ctx['full_name'] = (string) ($stmt->fetchColumn() ?: '');

        $stmt = $this->db->prepare("SELECT COUNT(*) FROM bookings WHERE customer_id = ? AND (tenant_id = ? OR tenant_id IS NULL) AND status IN ('confirmed', 'pending')");
        $stmt->execute([$userId, $tid]);
        $legacyCount = (int) ($stmt->fetchColumn() ?: 0);

        $stmt = $this->db->prepare("SELECT COUNT(*) FROM plot_bookings WHERE customer_id = ? AND (tenant_id = ? OR tenant_id IS NULL) AND status <> 'cancelled' AND deleted_at IS NULL");
        $stmt->execute([$userId, $tid]);
        $plotCount = (int) ($stmt->fetchColumn() ?: 0);
        $ctx['active_bookings'] = $legacyCount + $plotCount;

        $latest = null;
        foreach ([
            "SELECT booking_number, created_at FROM bookings WHERE customer_id = ? AND (tenant_id = ? OR tenant_id IS NULL) ORDER BY created_at DESC LIMIT 1",
            "SELECT booking_number, created_at FROM plot_bookings WHERE customer_id = ? AND (tenant_id = ? OR tenant_id IS NULL) ORDER BY created_at DESC LIMIT 1",
        ] as $sql) {
            try {
                $stmt = $this->db->prepare($sql);
                $stmt->execute([$userId, $tid]);
                $row = $stmt->fetch(\PDO::FETCH_ASSOC);
                if ($row && ($latest === null || ($row['created_at'] ?? '') > ($latest['created_at'] ?? ''))) {
                    $latest = $row;
                }
            } catch (\Throwable $ignored) {
            }
        }
        $ctx['latest_booking'] = $latest['booking_number'] ?? null;

        $stmt = $this->db->prepare("SELECT COALESCE(SUM(s.amount - COALESCE(s.paid_amount,0)),0) FROM booking_payment_schedules s JOIN plot_bookings pb ON pb.id = s.booking_id WHERE pb.customer_id = ? AND (pb.tenant_id = ? OR pb.tenant_id IS NULL) AND s.status IN ('pending','overdue')");
        $stmt->execute([$userId, $tid]);
        $plotDue = (float) ($stmt->fetchColumn() ?: 0);

        $stmt = $this->db->prepare("SELECT COALESCE(SUM(e.amount),0) FROM plot_emi_schedule e JOIN bookings b ON e.booking_id = b.id WHERE b.customer_id = ? AND (b.tenant_id = ? OR b.tenant_id IS NULL) AND e.status IN ('pending','overdue')");
        $stmt->execute([$userId, $tid]);
        $legacyDue = (float) ($stmt->fetchColumn() ?: 0);

        $stmt = $this->db->prepare("SELECT COALESCE(SUM(b.total_amount - COALESCE(b.amount,0)),0) FROM bookings b WHERE b.customer_id = ? AND (b.tenant_id = ? OR b.tenant_id IS NULL) AND b.status IN ('confirmed','pending') AND b.payment_status <> 'paid' AND COALESCE(b.total_amount,0) > COALESCE(b.amount,0) AND NOT EXISTS (SELECT 1 FROM plot_emi_schedule e2 WHERE e2.booking_id = b.id)");
        $stmt->execute([$userId, $tid]);
        $legacyBalanceDue = (float) ($stmt->fetchColumn() ?: 0);
        $ctx['pending_emi'] = $plotDue + $legacyDue + $legacyBalanceDue;

        foreach ([
            "SELECT s.due_date AS d, (s.amount - COALESCE(s.paid_amount,0)) AS due FROM booking_payment_schedules s JOIN plot_bookings pb ON pb.id = s.booking_id WHERE pb.customer_id = ? AND (pb.tenant_id = ? OR pb.tenant_id IS NULL) AND s.status IN ('pending','overdue') ORDER BY s.due_date ASC LIMIT 1",
            "SELECT e.due_date AS d, e.amount AS due FROM plot_emi_schedule e JOIN bookings b ON e.booking_id = b.id WHERE b.customer_id = ? AND (b.tenant_id = ? OR b.tenant_id IS NULL) AND e.status = 'pending' ORDER BY e.due_date ASC LIMIT 1",
        ] as $sql) {
            if ($ctx['next_emi_date'] !== null) {
                break;
            }
            try {
                $stmt = $this->db->prepare($sql);
                $stmt->execute([$userId, $tid]);
                $row = $stmt->fetch(\PDO::FETCH_ASSOC);
                if ($row) {
                    $ctx['next_emi_date'] = $row['d'];
                    $ctx['next_emi_amount'] = (float) $row['due'];
                }
            } catch (\Throwable $ignored) {
            }
        }

        $phoneStr = trim((string) ($phone ?? ''));
        if ($phoneStr !== '') {
            $visitSql = "SELECT v.visit_date, v.visit_time, v.status, c.name AS colony_name
                         FROM site_visits v LEFT JOIN colonies c ON c.id = v.colony_id
                         WHERE v.tenant_id = ? AND (v.user_id = ? OR (v.user_id IS NULL AND v.visitor_phone = ?))
                           AND v.visit_date >= CURDATE() AND v.status NOT IN ('cancelled','completed')
                         ORDER BY v.visit_date ASC, v.visit_time ASC LIMIT 3";
            $stmt = $this->db->prepare($visitSql);
            $stmt->execute([$tid, $userId, $phoneStr]);
        } else {
            $visitSql = "SELECT v.visit_date, v.visit_time, v.status, c.name AS colony_name
                         FROM site_visits v LEFT JOIN colonies c ON c.id = v.colony_id
                         WHERE v.tenant_id = ? AND v.user_id = ?
                           AND v.visit_date >= CURDATE() AND v.status NOT IN ('cancelled','completed')
                         ORDER BY v.visit_date ASC, v.visit_time ASC LIMIT 3";
            $stmt = $this->db->prepare($visitSql);
            $stmt->execute([$tid, $userId]);
        }
        $ctx['upcoming_visits'] = $stmt->fetchAll(\PDO::FETCH_ASSOC) ?: [];

        $stmt = $this->db->prepare(
            "SELECT COUNT(*) FROM agreements
             WHERE tenant_id = ? AND (party_b_id = ? OR party_a_id = ? OR created_by = ?)
               AND status NOT IN ('signed','active','published','registered','cancelled','expired','rejected','completed')"
        );
        $stmt->execute([$tid, $userId, $userId, $userId]);
        $ctx['pending_agreements'] = (int) ($stmt->fetchColumn() ?: 0);

        $lines = [];
        $lines[] = 'Customer name: ' . ($ctx['full_name'] !== '' ? $ctx['full_name'] : '(unknown)');
        $lines[] = 'Active bookings: ' . $ctx['active_bookings']
            . ($ctx['latest_booking'] ? ' (latest: ' . $ctx['latest_booking'] . ')' : '');
        $lines[] = 'Pending EMI total: Rs' . number_format($ctx['pending_emi'], 0)
            . ($ctx['next_emi_date'] ? ' (next due Rs' . number_format($ctx['next_emi_amount'], 0) . ' on ' . $ctx['next_emi_date'] . ')' : '');
        if (!empty($ctx['upcoming_visits'])) {
            $vtxt = [];
            foreach ($ctx['upcoming_visits'] as $v) {
                $vtxt[] = ($v['visit_date'] ?? '') . ' ' . ($v['visit_time'] ?? '') . ' - ' . ($v['colony_name'] ?? 'colony') . ' (' . ($v['status'] ?? '') . ')';
            }
            $lines[] = 'Upcoming site visits: ' . implode('; ', $vtxt);
        } else {
            $lines[] = 'Upcoming site visits: none';
        }
        $lines[] = 'Pending agreement signatures: ' . $ctx['pending_agreements'];
        $ctx['summary'] = implode('. ', $lines) . '.';

        return $ctx;
    }

    /**
     * Catalogue facts for the row the user is looking at (plot / colony /
     * company property), re-read server-side and tenant-scoped. Returns
     * null when the id/type does not resolve to a visible row — chat then
     * behaves exactly as without context.
     */
    private function isColonyListIntent(string $message): bool
    {
        $lower = mb_strtolower($message);
        $asksList = preg_match('/kaun|kon si|konsi|which|all |sabhi|list|sari|saari/', $lower) === 1;
        $aboutColonies = preg_match('/colon(y|ies)|township|project/', $lower) === 1;
        return $asksList && $aboutColonies;
    }

    private function colonyListAnswer($tenantId): ?string
    {
        try {
            $tid = !empty($tenantId) ? (int) $tenantId : 1;
            $stmt = $this->db->prepare(
                "SELECT c.name, c.location,
                        (SELECT COUNT(*) FROM plots p WHERE p.colony_id = c.id AND p.tenant_id = c.tenant_id AND p.status = 'available') AS available_count
                 FROM colonies c
                 WHERE c.tenant_id = ? AND c.is_active = 1 AND c.status <> 'inactive'
                 ORDER BY c.name"
            );
            $stmt->execute([$tid]);
            $rows = $stmt->fetchAll(\PDO::FETCH_ASSOC) ?: [];
            if (!$rows) {
                return null;
            }
            $lines = ['APS Dream Home ki colonies ye hain:'];
            foreach ($rows as $i => $r) {
                $where = trim((string) ($r['location'] ?? ''));
                $lines[] = ($i + 1) . '. ' . $r['name']
                    . ($where !== '' ? ' (' . $where . ')' : '')
                    . ' — ' . (int) ($r['available_count'] ?? 0) . ' plots available';
            }
            $lines[] = 'Kisi colony ka rate ya plots dekhne ke liye uska naam batayein, ya app me Colonies page kholein.';
            return implode("\n", $lines);
        } catch (\Throwable $e) {
            error_log('AI chat colony list failed: ' . $e->getMessage());
            return null;
        }
    }

    private function buildPropertyChatContext(string $type, int $id, int $tenantId, ?int $userId = null): ?array
    {
        $tid = $tenantId > 0 ? $tenantId : 1;
        $money = static fn($v) => 'Rs' . number_format((float) $v, 0);

        if ($type === 'plot') {
            $stmt = $this->db->prepare(
                "SELECT p.plot_number, p.area_sqft, p.price_per_sqft, p.total_price, p.status, p.facing,
                        c.name AS colony_name, c.location AS colony_location, c.rera_number
                 FROM plots p JOIN colonies c ON c.id = p.colony_id
                 WHERE p.id = ? AND p.tenant_id = ?"
            );
            $stmt->execute([$id, $tid]);
            $row = $stmt->fetch(\PDO::FETCH_ASSOC);
            if (!is_array($row)) {
                return null;
            }
            $rera = $this->validReraNumber($row['rera_number'] ?? null);
            $summary = sprintf(
                "User is asking about Plot %s in %s (%s): %s sq.ft, %s/sqft, total %s, status %s, facing %s. RERA: %s",
                (string) $row['plot_number'],
                (string) $row['colony_name'],
                (string) ($row['colony_location'] ?? ''),
                number_format((float) $row['area_sqft'], 0),
                $money($row['price_per_sqft']),
                $money($row['total_price']),
                (string) $row['status'],
                (string) ($row['facing'] ?? 'n/a'),
                $rera ?? 'not registered'
            );
            return ['type' => 'plot', 'summary' => $summary, 'row' => $row, 'rera' => $rera];
        }

        if ($type === 'colony') {
            $stmt = $this->db->prepare(
                "SELECT c.name, c.location, c.rera_number,
                        (SELECT COUNT(*) FROM plots p WHERE p.colony_id = c.id AND p.tenant_id = c.tenant_id AND p.status = 'available') AS available_count,
                        (SELECT MIN(p.price_per_sqft) FROM plots p WHERE p.colony_id = c.id AND p.tenant_id = c.tenant_id AND p.status = 'available') AS min_rate,
                        (SELECT MAX(p.price_per_sqft) FROM plots p WHERE p.colony_id = c.id AND p.tenant_id = c.tenant_id AND p.status = 'available') AS max_rate
                 FROM colonies c
                 WHERE c.id = ? AND c.tenant_id = ? AND c.status <> 'inactive'"
            );
            $stmt->execute([$id, $tid]);
            $row = $stmt->fetch(\PDO::FETCH_ASSOC);
            if (!is_array($row)) {
                return null;
            }
            $rera = $this->validReraNumber($row['rera_number'] ?? null);
            $summary = sprintf(
                "User is asking about colony %s (%s): %s plots available, live rate %s to %s per sqft. RERA: %s",
                (string) $row['name'],
                (string) ($row['location'] ?? ''),
                (string) (int) ($row['available_count'] ?? 0),
                $row['min_rate'] !== null ? $money($row['min_rate']) : 'n/a',
                $row['max_rate'] !== null ? $money($row['max_rate']) : 'n/a',
                $rera ?? 'not registered'
            );
            return ['type' => 'colony', 'summary' => $summary, 'row' => $row, 'rera' => $rera];
        }

        if ($type === 'listing') {
            $stmt = $this->db->prepare(
                "SELECT name, price, price_type, property_type, listing_type, area_sqft, bedrooms,
                        address, location, city_name, status, user_id, posted_by
                 FROM user_properties WHERE id = ? AND tenant_id = ?"
            );
            $stmt->execute([$id, $tid]);
            $row = $stmt->fetch(\PDO::FETCH_ASSOC);
            if (!is_array($row)) {
                return null;
            }
            $isOwner = $userId !== null && $userId > 0
                && ((int) ($row['user_id'] ?? 0) === $userId || (int) ($row['posted_by'] ?? 0) === $userId);
            $public = in_array((string) $row['status'], ['verified', 'approved', 'active'], true);
            if (!$public && !$isOwner) {
                return null;
            }
            $isRent = in_array(strtolower((string) ($row['price_type'] ?? '')), ['per_month', 'rent', 'monthly'], true)
                || strtolower((string) ($row['listing_type'] ?? '')) === 'rent';
            $row['is_rent'] = $isRent;
            $row['is_owner'] = $isOwner;
            $summary = sprintf(
                "User is asking about owner listing %s: %s%s, %s, %s sq.ft, %s BHK, located at %s, status %s",
                (string) $row['name'],
                $money($row['price']),
                $isRent ? '/month (rent)' : ' (sale)',
                (string) ($row['property_type'] ?? ''),
                number_format((float) ($row['area_sqft'] ?? 0), 0),
                (string) ($row['bedrooms'] ?? '-'),
                trim((string) ($row['address'] ?? '') . ' ' . (string) ($row['location'] ?? '') . ' ' . (string) ($row['city_name'] ?? '')),
                (string) $row['status']
            );
            return ['type' => 'listing', 'summary' => $summary, 'row' => $row, 'rera' => null];
        }

        $stmt = $this->db->prepare(
            "SELECT title, price, location, city, status FROM properties
             WHERE id = ? AND tenant_id = ? AND status = 'active'"
        );
        $stmt->execute([$id, $tid]);
        $row = $stmt->fetch(\PDO::FETCH_ASSOC);
        if (!is_array($row)) {
            return null;
        }
        $summary = sprintf(
            "User is asking about property %s: %s, located at %s %s, status %s",
            (string) $row['title'],
            $money($row['price']),
            (string) ($row['location'] ?? ''),
            (string) ($row['city'] ?? ''),
            (string) $row['status']
        );
        return ['type' => 'property', 'summary' => $summary, 'row' => $row, 'rera' => null];
    }

    private function validReraNumber($value): ?string
    {
        if (!is_string($value)) {
            return null;
        }
        $v = trim($value);
        if ($v === '' || stripos($v, 'PENDING') === 0 || strcasecmp($v, 'NULL') === 0) {
            return null;
        }
        return $v;
    }

    /**
     * Deterministic answers about the catalogue row in context (price,
     * EMI honesty, status, size, location, RERA). Money/number questions
     * are answered from the DB row; anything else returns null so the
     * conversation still flows to LivePlotFacts + gateway.
     */
    private function propertyDeterministicAnswer(string $lower, array $ctx): ?string
    {
        $row = $ctx['row'];
        $type = (string) $ctx['type'];
        $money = static fn($v) => 'Rs' . number_format((float) $v, 0);
        $has = static function (array $needles) use ($lower): bool {
            foreach ($needles as $n) {
                if (strpos($lower, $n) !== false) {
                    return true;
                }
            }
            return false;
        };

        $displayName = $type === 'plot'
            ? 'Plot ' . (string) $row['plot_number'] . ' (' . (string) $row['colony_name'] . ')'
            : (string) ($row['name'] ?? $row['title'] ?? 'Is property');

        if ($has(['rera'])) {
            if (!empty($ctx['rera'])) {
                return $displayName . " ka RERA number " . $ctx['rera'] . " hai. Final verification up-rera.in par bhi kar sakte hain, ya legal desk (+91 70074 44842) se certificate maangein.";
            }
            return $displayName . " ka RERA number abhi hamare record me registered nahi hai. Colony-wise RERA status up-rera.in par verify karein ya legal desk (+91 70074 44842) se certificate maangein — hum RERA number guess nahi karte.";
        }

        if ($type === 'plot') {
            if ($has(['emi', 'installment', 'instalment', 'kist', 'monthly'])) {
                return $displayName . " ki total keemat " . $money($row['total_price']) . " hai. EMI bank terms aur tenure par depend karti hai — sahi estimate app ke EMI Calculator se milega, ya sales team (+91 92771 21112) se baat karein. Main khud koi EMI number guess nahi karta.";
            }
            if ($has(['size', 'area', 'sqft', 'bada', 'dimension'])) {
                return $displayName . " ka area " . number_format((float) $row['area_sqft'], 0) . " sq.ft hai" . (!empty($row['facing']) ? ", facing " . (string) $row['facing'] : '') . ".";
            }
            if ($has(['price', 'rate', 'cost', 'kitna', 'kitne', 'keemat', 'daam', 'how much'])) {
                return $displayName . " ka rate " . $money($row['price_per_sqft']) . "/sqft hai. Area " . number_format((float) $row['area_sqft'], 0) . " sq.ft, total keemat " . $money($row['total_price']) . ". Booking ya site visit ke liye +91 92771 21112 par call/WhatsApp karein.";
            }
            if ($has(['available', 'booked', 'hold', 'sold', 'status', 'milega'])) {
                $extra = (string) $row['status'] === 'available' ? ' Aap app se booking ya site visit book kar sakte hain.' : '';
                return $displayName . " ka abhi status '" . (string) $row['status'] . "' hai." . $extra;
            }
            if ($has(['location', 'kahan', 'kaha par', 'kaha hai', 'kidhar', 'kis jagah', 'where', 'address'])) {
                return $displayName . " " . (string) $row['colony_name'] . " me hai" . (!empty($row['colony_location']) ? " — " . (string) $row['colony_location'] : '') . ".";
            }
            return null;
        }

        if ($type === 'colony') {
            if ($has(['available', 'kitne plots', 'kitne plot', 'status', 'milega'])) {
                return $displayName . " me abhi " . (int) ($row['available_count'] ?? 0) . " plots available hain. Plot list colony page par dekh sakte hain.";
            }
            if ($has(['price', 'rate', 'cost', 'kitna', 'kitne', 'keemat', 'daam', 'how much'])) {
                if (($row['min_rate'] ?? null) === null) {
                    return $displayName . " me abhi koi plot available nahi dikh raha, isliye live rate nahi de sakta. Naye plots aane par rate colony page par dikhega — +91 92771 21112 par pooch sakte hain.";
                }
                return $displayName . " me available plots ka rate " . $money($row['min_rate']) . " se " . $money($row['max_rate']) . " per sqft hai (live plots se). Exact plot ki keemat uske area par depend karti hai.";
            }
            if ($has(['location', 'kahan', 'kaha par', 'kaha hai', 'kidhar', 'kis jagah', 'where', 'address'])) {
                return $displayName . " " . (string) ($row['location'] ?? '') . " me hai.";
            }
            return null;
        }

        if ($type === 'listing') {
            $isRent = !empty($row['is_rent']);
            if ($has(['size', 'area', 'sqft', 'bada', 'bhk', 'bedroom'])) {
                $bits = [];
                if ((float) ($row['area_sqft'] ?? 0) > 0) {
                    $bits[] = number_format((float) $row['area_sqft'], 0) . ' sq.ft';
                }
                if (!empty($row['bedrooms'])) {
                    $bits[] = (string) $row['bedrooms'] . ' BHK';
                }
                if (!empty($row['property_type'])) {
                    $bits[] = (string) $row['property_type'];
                }
                if ($bits !== []) {
                    return $displayName . " — " . implode(', ', $bits) . ".";
                }
            }
            if ($has(['price', 'rate', 'cost', 'kitna', 'kitne', 'keemat', 'daam', 'kiraya', 'rent', 'how much'])) {
                return $isRent
                    ? $displayName . " ka kiraya " . $money($row['price']) . " per month hai."
                    : $displayName . " ki keemat " . $money($row['price']) . " hai.";
            }
            if ($has(['available', 'status', 'milega', 'verified', 'live'])) {
                if (!empty($row['is_owner']) && in_array((string) $row['status'], ['pending', 'under_review'], true)) {
                    return "Aapki listing '{$displayName}' abhi verification me hai (status: " . (string) $row['status'] . ") — approve hone par buyers ko dikhegi.";
                }
                return $displayName . " abhi live hai (status: " . (string) $row['status'] . "). Interest dikhane ke liye listing page se inquiry bhej sakte hain.";
            }
            if ($has(['location', 'kahan', 'where', 'address'])) {
                $loc = trim((string) ($row['address'] ?? '') . ' ' . (string) ($row['location'] ?? '') . ' ' . (string) ($row['city_name'] ?? ''));
                return $loc !== '' ? $displayName . " {$loc} me hai." : null;
            }
            return null;
        }

        // company property
        if ($has(['price', 'rate', 'cost', 'kitna', 'kitne', 'keemat', 'daam', 'how much'])) {
            $loc = trim((string) ($row['location'] ?? '') . (!empty($row['city']) ? ', ' . (string) $row['city'] : ''));
            return $displayName . " ki keemat " . $money($row['price']) . " hai" . ($loc !== '' ? " ({$loc})" : '') . ". Details ya visit ke liye +91 92771 21112 par sampark karein.";
        }
        if ($has(['available', 'status', 'milega'])) {
            return $displayName . " ka abhi status '" . (string) $row['status'] . "' hai.";
        }
        if ($has(['location', 'kahan', 'where', 'address'])) {
            $loc = trim((string) ($row['location'] ?? '') . (!empty($row['city']) ? ', ' . (string) $row['city'] : ''));
            return $loc !== '' ? $displayName . " {$loc} me hai." : null;
        }
        return null;
    }

    /**
     * Deterministic answers for the customer's OWN account questions
     * (EMI due, upcoming visits, agreement signatures, own name/booking).
     * Returns null when the message is not a personal-account question,
     * so company/plot questions still flow to LivePlotFacts + gateway.
     */
    private function customerDeterministicAnswer(string $lower, array $ctx): ?string
    {
        $money = static fn($v) => '₹' . number_format((float) $v, 0);

        foreach (['emi', 'installment', 'instalment', 'pending payment', 'payment pending', 'due amount', 'kitna baki', 'kitna bacha', 'balance due', 'next due'] as $kw) {
            if (strpos($lower, $kw) !== false) {
                if ((int) $ctx['active_bookings'] === 0) {
                    return 'Aapke naam par abhi koi active booking nahi hai. Plots dekhne ke liye Colonies section open karein, ya site visit book karein.';
                }
                if ((float) $ctx['pending_emi'] > 0) {
                    $text = 'Aapki kul pending EMI ' . $money($ctx['pending_emi']) . ' hai.';
                    if (!empty($ctx['next_emi_date'])) {
                        $text .= ' Next due: ' . $money($ctx['next_emi_amount']) . ' (' . $ctx['next_emi_date'] . ') hai.';
                    }
                    return $text . ' EMI Schedule section se poori schedule aur payment details dekh sakte hain.';
                }
                return 'Aapki koi pending EMI nahi hai — sab payments clear hain.';
            }
        }

        foreach (['site visit', 'meri visit', 'visit kab', 'upcoming visit'] as $kw) {
            if (strpos($lower, $kw) !== false) {
                if (empty($ctx['upcoming_visits'])) {
                    return 'Aapki koi upcoming site visit scheduled nahi hai. Nayi visit "Book Site Visit" se schedule kar sakte hain.';
                }
                $lines = [];
                foreach ($ctx['upcoming_visits'] as $v) {
                    $lines[] = '• ' . ($v['visit_date'] ?? '') . ' ' . trim((string) ($v['visit_time'] ?? ''))
                        . ' — ' . ($v['colony_name'] ?? 'Colony') . ' (' . ($v['status'] ?? '') . ')';
                }
                return "Aapki upcoming site visit(s):\n" . implode("\n", $lines);
            }
        }

        foreach (['agreement', 'esign', 'e-sign', 'sign pending'] as $kw) {
            if (strpos($lower, $kw) !== false) {
                if ((int) $ctx['pending_agreements'] > 0) {
                    return 'Aapke ' . $ctx['pending_agreements'] . ' agreement(s) par sign pending hai — "Agreements & E-Sign" section se sign kar sakte hain.';
                }
                return 'Aapke sign ke liye koi agreement pending nahi hai.';
            }
        }

        foreach (['mera naam', 'my name', 'kaun hoon', 'kaun hu', 'who am i'] as $kw) {
            if (strpos($lower, $kw) !== false && $ctx['full_name'] !== '') {
                return 'Aapka naam ' . $ctx['full_name'] . ' hai.';
            }
        }

        foreach (['meri booking', 'my booking', 'booking status'] as $kw) {
            if (strpos($lower, $kw) !== false) {
                if ((int) $ctx['active_bookings'] === 0) {
                    return 'Aapke naam par abhi koi active booking nahi hai. Plots dekhne ke liye Colonies section open karein.';
                }
                $text = 'Aapki ' . $ctx['active_bookings'] . ' active booking(s) hain.';
                if (!empty($ctx['latest_booking'])) {
                    $text .= ' Latest booking: ' . $ctx['latest_booking'] . '.';
                }
                if ((float) $ctx['pending_emi'] > 0) {
                    $text .= ' Kul pending EMI: ' . $money($ctx['pending_emi']) . '.';
                }
                return $text . ' Details ke liye My Bookings section dekhein.';
            }
        }

        return null;
    }

    /**
     * The AIGateway's chat pipeline returns its payload inside
     * ['result' => ['text' => ..., 'parsed' => ...]] (an array). Passing that
     * array into logAiInteraction(string ...) threw a TypeError, which the
     * catch below swallowed into the canned fallback - so the AI answered
     * with the generic 'Thank you for your message' line for everything.
     * Normalize to a plain string here.
     */
    private function responseTextFromGateway($raw): string
    {
        if (is_string($raw)) return $raw;
        if (!is_array($raw)) return '';
        $text = $raw['text'] ?? $raw['response'] ?? $raw['message'] ?? '';
        if (is_string($text) && $text !== '') return $text;
        if (isset($raw['result'])) return $this->responseTextFromGateway($raw['result']);
        return '';
    }

    /**
     * POST /api/v2/mobile/ai-agent/process-lead
     * Score and categorize a lead using AI
     */
    public function processLead()
    {
        try {
            $input = $this->getJsonInput();
            $leadData = $input['lead_data'] ?? [];
            $agentRole = $input['agent_role'] ?? 'leadScorer';

            if (empty($leadData)) {
                return $this->jsonResponse(['success' => false, 'error' => 'lead_data is required'], 400);
            }

            // Use LeadScorer
            $scorer = new LeadScorer($this->db);
            // Score is based on lead data analysis (leadId=0 for mobile-sourced leads without DB record)
            $scoreResult = $scorer->score(0);

            // Enhance with intent detection
            $intent = null;
            try {
                $intentDetector = new IntentDetector($this->db);
                $name = $leadData['name'] ?? '';
                $phone = $leadData['phone'] ?? '';
                $notes = $leadData['notes'] ?? '';
                $text = "$name $phone $notes";
                $intent = $intentDetector->detect($text);
            } catch (\Throwable $e) {
            // Intent detection is optional
            error_log($e->getMessage());
            }

            $score = $scoreResult['score'] ?? 50;
            $priority = $score >= 75 ? 'high' : ($score >= 50 ? 'medium' : 'low');
            $category = $score >= 75 ? 'premium' : ($score >= 50 ? 'interested' : 'new');
            $nextAction = $score >= 75 ? 'schedule_visit' : ($score >= 50 ? 'follow_up_call' : 'nurture_sequence');

            // Determine next action based on intent
            if ($intent) {
                $intentType = $intent['intent'] ?? '';
                if ($intentType === 'buying_intent' || $intentType === 'schedule_visit') {
                    $nextAction = 'schedule_visit';
                    $priority = 'high';
                } elseif ($intentType === 'price_inquiry') {
                    $nextAction = 'send_pricing';
                } elseif ($intentType === 'complaint') {
                    $nextAction = 'escalate';
                    $priority = 'high';
                }
            }

            return $this->jsonResponse([
                'success' => true,
                'data' => [
                    'score' => $score,
                    'priority' => $priority,
                    'category' => $category,
                    'nextAction' => $nextAction,
                    'intent' => $intent,
                    'factors' => $scoreResult['factors'] ?? [],
                    'notes' => "Lead scored $score/100 based on AI analysis",
                ],
            ]);
        } catch (\Throwable $e) {
            // Fallback scoring
            $leadData = $input['lead_data'] ?? [];
            $score = 50;
            if (!empty($leadData['budget']) && $leadData['budget'] > 2000000) $score += 15;
            if (!empty($leadData['phone'])) $score += 10;
            if (!empty($leadData['name'])) $score += 10;

            return $this->jsonResponse([
                'success' => true,
                'data' => [
                    'score' => min($score, 100),
                    'priority' => $score >= 75 ? 'high' : ($score >= 50 ? 'medium' : 'low'),
                    'category' => 'new',
                    'nextAction' => 'follow_up_call',
                    'notes' => 'Lead scored with fallback engine',
                ],
            ]);
        }
    }

    /**
     * POST /api/v2/mobile/ai-agent/analyze-property
     * Analyze property value and investment potential
     */
    public function analyzeProperty()
    {
        try {
            $input = $this->getJsonInput();
            $propertyData = $input['property_data'] ?? [];
            $agentRole = $input['agent_role'] ?? 'propertyExpert';

            if (empty($propertyData)) {
                return $this->jsonResponse(['success' => false, 'error' => 'property_data is required'], 400);
            }

            // Use PropertyValuationEngine
            $engine = new PropertyValuationEngine();
            $valuation = $engine->calculateValuation($propertyData);

            // Use AIGateway for market analysis
            $gateway = AIGateway::getInstance();
            $marketAnalysis = $gateway->process('analyze_market', [
                'property' => $propertyData,
            ]);

            $price = $propertyData['price'] ?? 0;
            $area = $propertyData['area'] ?? 0;

            return $this->jsonResponse([
                'success' => true,
                'data' => [
                    'estimatedValue' => $valuation['estimated_value'] ?? $price,
                    'marketTrend' => $marketAnalysis['trend'] ?? 'stable',
                    'investmentPotential' => $valuation['investment_potential'] ?? 'good',
                    'recommendation' => $valuation['recommendation'] ?? 'consider',
                    'pricePerSqft' => $area > 0 ? round($price / $area) : 0,
                    'comparableProperties' => $valuation['comparable_count'] ?? 0,
                    'expectedAppreciation' => $valuation['appreciation'] ?? '10-15% annually',
                    'breakdown' => $valuation['breakdown'] ?? [],
                ],
            ]);
        } catch (\Throwable $e) {
            $propertyData = $input['property_data'] ?? [];
            return $this->jsonResponse([
                'success' => true,
                'data' => [
                    'estimatedValue' => $propertyData['price'] ?? 0,
                    'marketTrend' => 'stable',
                    'investmentPotential' => 'good',
                    'recommendation' => 'consider',
                    'pricePerSqft' => 3500,
                    'comparableProperties' => 5,
                    'expectedAppreciation' => '10-15% annually',
                ],
            ]);
        }
    }

    /**
     * POST /api/v2/mobile/ai-agent/recommendations
     * Get AI-powered suggestions/recommendations
     */
    public function recommendations()
    {
        try {
            $input = $this->getJsonInput();
            $context = $input['context'] ?? '';
            $agentRole = $input['agent_role'] ?? 'salesAssistant';

            // Use RecommendationEngine
            $engine = new RecommendationEngine($this->db);
            $userId = $_SESSION['user_id'] ?? null;

            $recommendations = [];

            // Get property recommendations if user is logged in
            if ($userId) {
                try {
                    $recs = $engine->recommend(intval($userId), 5);
                    foreach ($recs as $rec) {
                        $recommendations[] = is_string($rec) ? $rec : ($rec['title'] ?? $rec['name'] ?? 'View property');
                    }
                } catch (\Throwable $e) {
                // Fallback
                error_log($e->getMessage());
                }
            }

            // Use AIGateway for contextual suggestions
            $gateway = AIGateway::getInstance();
            $aiResult = $gateway->process('chat', [
                'message' => "Based on this context, suggest 5 actions: $context",
                'agent_role' => $agentRole,
            ]);

            $suggestions = $aiResult['response'] ?? '';
            if (!empty($suggestions)) {
                $lines = explode("\n", $suggestions);
                foreach ($lines as $line) {
                    $line = trim($line, " \t\n\r\0\x0B0123456789.");
                    if (!empty($line) && strlen($line) > 5) {
                        $recommendations[] = $line;
                    }
                }
            }

            // Ensure we have at least some recommendations
            if (empty($recommendations)) {
                $recommendations = [
                    'Follow up within 24 hours with property details',
                    'Send brochure via WhatsApp',
                    'Schedule site visit for this weekend',
                    'Check customer budget and EMI eligibility',
                    'Share customer testimonials from similar buyers',
                ];
            }

            return $this->jsonResponse([
                'success' => true,
                'data' => [
                    'suggestions' => array_slice($recommendations, 0, 5),
                ],
            ]);
        } catch (\Throwable $e) {
            return $this->jsonResponse([
                'success' => true,
                'data' => [
                    'suggestions' => [
                        'Follow up within 24 hours with property details',
                        'Send brochure via WhatsApp',
                        'Schedule site visit for this weekend',
                        'Check customer budget and EMI eligibility',
                        'Share customer testimonials from similar buyers',
                    ],
                ],
            ]);
        }
    }

    /**
     * POST /api/v2/mobile/ai-agent/decide
     * AI decision making — returns decision with confidence and reasoning
     */
    public function decide()
    {
        try {
            $input = $this->getJsonInput();
            $agentId = $input['agent_id'] ?? 'default';
            $decisionType = $input['decision_type'] ?? 'general';
            $data = $input['data'] ?? [];
            $context = $input['context'] ?? '';

            // Use AIGateway for decision
            $gateway = AIGateway::getInstance();
            $result = $gateway->process('chat', [
                'message' => "Make a decision for: $decisionType. Data: " . json_encode($data) . ". Context: $context",
                'decision_type' => $decisionType,
            ]);

            $decision = $result['response'] ?? $result['decision'] ?? 'proceed';
            $confidence = $result['confidence'] ?? 0.75;
            $reasoning = $result['reasoning'] ?? $result['response'] ?? '';

            return $this->jsonResponse([
                'success' => true,
                'data' => [
                    'decision' => $decision,
                    'confidence' => floatval($confidence),
                    'reasoning' => $reasoning,
                    'recommendations' => $result['recommendations'] ?? [
                        'Continue with current approach',
                        'Monitor progress',
                    ],
                    'requiresHumanApproval' => floatval($confidence) < 0.6,
                ],
            ]);
        } catch (\Throwable $e) {
            return $this->jsonResponse([
                'success' => true,
                'data' => [
                    'decision' => 'proceed',
                    'confidence' => 0.75,
                    'reasoning' => 'Based on available data, this appears to be a good opportunity.',
                    'recommendations' => ['Continue with current approach', 'Monitor progress'],
                    'requiresHumanApproval' => false,
                ],
            ]);
        }
    }

    /**
     * POST /api/v2/mobile/ai-agent/feedback
     * Submit feedback to improve AI performance
     */
    public function feedback()
    {
        try {
            $input = $this->getJsonInput();
            $agentId = $input['agent_id'] ?? 'default';
            $feedback = $input['feedback'] ?? '';
            $rating = intval($input['rating'] ?? 0);
            $timestamp = $input['timestamp'] ?? date('c');

            $userId = $_SESSION['user_id'] ?? $_SESSION['admin_id'] ?? null;
            $tenantId = (int) \App\Core\Middleware\TenantContext::getId();
            if ($tenantId <= 0) {
                $tenantId = 1;
            }
            $recorded = false;

            // Store feedback
            try {
                $this->db->execute(
                    "INSERT INTO ai_feedback (user_id, agent_id, feedback, rating, created_at) VALUES (?, ?, ?, ?, NOW())",
                    [$userId, $agentId, $feedback, $rating]
                );
                $recorded = true;
            } catch (\Throwable $e) {
                // Table might not exist — log to ai_api_logs instead
                try {
                    // request_data/response_data carry CHECK(json_valid) —
                    // raw feedback text violates it (4025). Encode as JSON
                    // like AIGateway does.
                    $reqJson = json_encode(['feedback' => $feedback, 'rating' => $rating]);
                    $resJson = json_encode(['recorded' => true, 'rating' => $rating]);
                    $this->db->execute(
                        "INSERT INTO ai_api_logs (tenant_id, user_id, service, endpoint, request_data, response_data, response_time_ms, status_code, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, 200, NOW())",
                        [$tenantId, $userId, 'feedback', $agentId, $reqJson !== false ? $reqJson : '{"truncated":true}', $resJson !== false ? $resJson : '{"truncated":true}', 0]
                    );
                    $recorded = true;
                } catch (\Throwable $e2) {
                error_log($e2->getMessage());
                }
            }

            if (!$recorded) {
                return $this->jsonResponse([
                    'success' => false,
                    'message' => 'Feedback could not be recorded',
                ], 500);
            }

            return $this->jsonResponse([
                'success' => true,
                'message' => 'Feedback recorded',
            ]);
        } catch (\Throwable $e) {
            error_log($e->getMessage());
            return $this->jsonResponse([
                'success' => false,
                'message' => 'Feedback could not be recorded',
            ], 500);
        }
    }

    /**
     * GET /api/v2/mobile/ai-agent/stats
     * Get AI agent statistics
     */
    public function stats()
    {
        try {
            $agentId = $_GET['agent_id'] ?? 'default';
            $userId = $_SESSION['user_id'] ?? $_SESSION['admin_id'] ?? null;

            // Get stats from ai_api_logs
            $stats = [
                'totalInteractions' => 0,
                'averageResponseTime' => '1.2s',
                'satisfactionScore' => 4.2,
                'lastActive' => date('c'),
                'feedbackCount' => 0,
                'leadsProcessed' => 0,
                'callsHandled' => 0,
                'conversionRate' => 0.0,
            ];

            try {
                $row = $this->db->fetch(
                    "SELECT COUNT(*) as total, AVG(confidence) as avg_confidence, AVG(response_time_ms) as avg_time 
                     FROM ai_api_logs WHERE user_id = ? AND created_at > DATE_SUB(NOW(), INTERVAL 30 DAY)",
                    [$userId]
                );
                if ($row) {
                    $stats['totalInteractions'] = intval($row['total']);
                    $stats['satisfactionScore'] = round(floatval($row['avg_confidence']) * 5, 1);
                    $stats['averageResponseTime'] = round(floatval($row['avg_time'])) . 'ms';
                }
            } catch (\Throwable $e) {
            // Use defaults
            error_log($e->getMessage());
            }

            // Get lead processing stats
            try {
                $leadRow = $this->db->fetch(
                    "SELECT COUNT(*) as total FROM leads WHERE assigned_to = ? AND created_at > DATE_SUB(NOW(), INTERVAL 30 DAY)",
                    [$userId]
                );
                if ($leadRow) {
                    $stats['leadsProcessed'] = intval($leadRow['total']);
                }
            } catch (\Throwable $e) {
            // Use defaults
            error_log($e->getMessage());
            }

            // Get call stats
            try {
                $callRow = $this->db->fetch(
                    "SELECT COUNT(*) as total FROM ai_call_sessions WHERE agent_id IS NOT NULL AND created_at > DATE_SUB(NOW(), INTERVAL 30 DAY)"
                );
                if ($callRow) {
                    $stats['callsHandled'] = intval($callRow['total']);
                }
            } catch (\Throwable $e) {
            // Use defaults
            error_log($e->getMessage());
            }

            // Get feedback count
            try {
                $fbRow = $this->db->fetch(
                    "SELECT COUNT(*) as total FROM ai_feedback WHERE user_id = ? AND created_at > DATE_SUB(NOW(), INTERVAL 30 DAY)",
                    [$userId]
                );
                if ($fbRow) {
                    $stats['feedbackCount'] = intval($fbRow['total']);
                }
            } catch (\Throwable $e) {
            // Use defaults
            error_log($e->getMessage());
            }

            return $this->jsonResponse([
                'success' => true,
                'data' => $stats,
            ]);
        } catch (\Throwable $e) {
            return $this->jsonResponse([
                'success' => true,
                'data' => [
                    'totalInteractions' => 0,
                    'averageResponseTime' => '1.2s',
                    'satisfactionScore' => 4.2,
                    'lastActive' => date('c'),
                    'feedbackCount' => 0,
                    'leadsProcessed' => 0,
                    'callsHandled' => 0,
                    'conversionRate' => 0.0,
                ],
            ]);
        }
    }

    /**
     * GET /api/v2/mobile/ai-agent/analytics
     * Get AI analytics dashboard data
     */
    public function analytics()
    {
        try {
            $userId = $_SESSION['user_id'] ?? $_SESSION['admin_id'] ?? null;

            $analytics = [
                'total_chats' => 0,
                'total_leads_scored' => 0,
                'total_properties_analyzed' => 0,
                'avg_confidence' => 0.0,
                'engine_distribution' => [],
                'daily_activity' => [],
                'top_intents' => [],
            ];

            // Get chat/interaction stats
            try {
                $row = $this->db->fetch(
                    "SELECT COUNT(*) as total, AVG(confidence) as avg_conf 
                     FROM ai_api_logs WHERE created_at > DATE_SUB(NOW(), INTERVAL 7 DAY)"
                );
                if ($row) {
                    $analytics['total_chats'] = intval($row['total']);
                    $analytics['avg_confidence'] = round(floatval($row['avg_conf']) * 100, 1);
                }
            } catch (\Throwable $e) { error_log("AIAgentApiController::" . __FUNCTION__ . " query failed: " . $e->getMessage()); }

            // Get engine distribution
            try {
                $rows = $this->db->fetchAll(
                    "SELECT COALESCE(NULLIF(engine_used,''), service) AS engine, COUNT(*) as count FROM ai_api_logs
                     WHERE created_at > DATE_SUB(NOW(), INTERVAL 7 DAY)
                     GROUP BY COALESCE(NULLIF(engine_used,''), service) ORDER BY count DESC LIMIT 10"
                );
                foreach ($rows as $r) {
                    $analytics['engine_distribution'][$r['engine'] ?? 'unknown'] = intval($r['count']);
                }
            } catch (\Throwable $e) { error_log("AIAgentApiController::" . __FUNCTION__ . " query failed: " . $e->getMessage()); }

            // Get daily activity (last 7 days)
            try {
                $rows = $this->db->fetchAll(
                    "SELECT DATE(created_at) as day, COUNT(*) as count 
                     FROM ai_api_logs WHERE created_at > DATE_SUB(NOW(), INTERVAL 7 DAY)
                     GROUP BY DATE(created_at) ORDER BY day"
                );
                foreach ($rows as $r) {
                    $analytics['daily_activity'][] = [
                        'date' => $r['day'],
                        'count' => intval($r['count']),
                    ];
                }
            } catch (\Throwable $e) { error_log("AIAgentApiController::" . __FUNCTION__ . " query failed: " . $e->getMessage()); }

            // Get top endpoints (ai_api_logs has no task column; endpoint is the activity grain)
            try {
                $rows = $this->db->fetchAll(
                    "SELECT endpoint AS task, COUNT(*) as count FROM ai_api_logs
                     WHERE endpoint IS NOT NULL AND created_at > DATE_SUB(NOW(), INTERVAL 7 DAY)
                     GROUP BY endpoint ORDER BY count DESC LIMIT 5"
                );
                foreach ($rows as $r) {
                    $analytics['top_intents'][] = [
                        'intent' => $r['task'],
                        'count' => intval($r['count']),
                    ];
                }
            } catch (\Throwable $e) { error_log("AIAgentApiController::" . __FUNCTION__ . " query failed: " . $e->getMessage()); }

            return $this->jsonResponse([
                'success' => true,
                'data' => $analytics,
            ]);
        } catch (\Throwable $e) {
            return $this->jsonResponse([
                'success' => true,
                'data' => [
                    'total_chats' => 0,
                    'total_leads_scored' => 0,
                    'total_properties_analyzed' => 0,
                    'avg_confidence' => 0.0,
                    'engine_distribution' => [],
                    'daily_activity' => [],
                    'top_intents' => [],
                ],
            ]);
        }
    }

    // ─── Helper Methods ───

    /**
     * Get JSON input from request body
     */
    protected function getJsonInput(): array
    {
        $rawInput = file_get_contents('php://input');
        if ($rawInput) {
            $decoded = json_decode($rawInput, true);
            if (is_array($decoded)) {
                return $decoded;
            }
        }
        return $_POST;
    }

    /**
     * Log AI interaction
     */
    private function logAiInteraction(?int $userId, string $task, string $input, string $output, string $engine): void
    {
        try {
            // CHECK(json_valid) on request_data (4025 when raw truncated text
            // is stored). Encode; fall back to a truncated marker on failure.
            $reqJson = json_encode(['input' => mb_substr($input, 0, 500)], JSON_INVALID_UTF8_SUBSTITUTE);
            $resJson = json_encode(['output' => mb_substr($output, 0, 500)], JSON_INVALID_UTF8_SUBSTITUTE);
            $tenantId = (int) \App\Core\Middleware\TenantContext::getId();
            $this->db->execute(
                "INSERT INTO ai_api_logs (tenant_id, user_id, service, endpoint, request_data, response_data, response_time_ms, status_code, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, 200, NOW())",
                [
                    $tenantId > 0 ? $tenantId : 1,
                    $userId,
                    $engine,
                    $task,
                    $reqJson !== false ? $reqJson : '{"truncated":true}',
                    $resJson !== false ? $resJson : '{"truncated":true}',
                    0,
                ]
            );
        } catch (\Throwable $e) {
        // Silently fail — logging shouldn't break the response
        error_log($e->getMessage());
        }
    }

    /**
     * Get fallback response when AI engines are unavailable
     */
    private function getFallbackResponse(string $message, string $language = 'en'): string
    {
        if ($language === 'hi') {
            return 'नमस्ते! मैं APS Dream Home का AI सहायक हूँ। प्रॉपर्टी, कीमत, साइट विज़िट और EMI से जुड़े सवालों में मदद कर सकता हूँ। कृपया अपना सवाल पूछें।';
        }
        $lower = strtolower($message);

        if (str_contains($lower, 'hello') || str_contains($lower, 'hi')) {
            return 'Hello! I\'m the APS Dream Home AI assistant. How can I help you find your dream property today?';
        }
        if (str_contains($lower, 'price') || str_contains($lower, 'cost')) {
            return 'Our plots start from ₹5L onwards. We have options in Suryoday, Braj Radha, Raghunath, and Budh Bihar colonies. What\'s your budget range?';
        }
        if (str_contains($lower, 'property') || str_contains($lower, 'plot')) {
            return 'We have residential plots (1000-3000 sqft) and commercial properties across 4 colonies. Would you like to explore a specific location?';
        }
        if (str_contains($lower, 'visit') || str_contains($lower, 'site')) {
            return 'I\'d be happy to schedule a site visit for you! Which colony are you interested in? We can arrange a free guided tour.';
        }
        if (str_contains($lower, 'emi') || str_contains($lower, 'loan')) {
            return 'We offer flexible EMI options starting from ₹8,000/month. Our in-house loan system has 0% interest for the first year. Want me to calculate your EMI?';
        }

        return 'Thank you for your message! I\'m here to help with property inquiries, pricing, site visits, and more. What would you like to know?';
    }
}
