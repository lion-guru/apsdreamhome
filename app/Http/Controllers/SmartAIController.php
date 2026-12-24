<?php

/**
 * Smart AI Chatbot Controller
 * RBAC-enabled, Gemini-powered, Human-like conversations
 * Can learn and perform actions
 */

namespace App\Http\Controllers;

use App\Core\Database\Database;
use App\Services\AI\SelfLearningAI;
use App\Services\AI\RAGService;
use App\Services\AI\ConversationEngine;
use App\Traits\TenantAwareTrait;

class SmartAIController extends BaseController
{
    use TenantAwareTrait;
    private $geminiApiKey;
    private $geminiEndpoint;
    private $openrouterApiKey;
    private $openrouterModel = 'anthropic/claude-3.5-haiku';
    private $huggingfaceApiKey;
    private $huggingfaceModel = 'mistralai/Mistral-7B-Instruct-v0.3';
    private $systemPrompt;

    public function __construct()
    {
        parent::__construct();

        $model = $_ENV['GEMINI_MODEL'] ?? 'gemini-2.5-flash';
        $this->geminiEndpoint = "https://generativelanguage.googleapis.com/v1beta/models/{$model}:generateContent";

        // Load Gemini API key from multiple sources
        $this->geminiApiKey = $_ENV['GEMINI_API_KEY'] ?? getenv('GEMINI_API_KEY') ?: '';
        if (empty($this->geminiApiKey) || $this->geminiApiKey === 'YOUR_GEMINI_API_KEY_HERE') {
            $configPath = __DIR__ . '/../../../config/app_config.json';
            if (file_exists($configPath)) {
                $config = json_decode(file_get_contents($configPath), true);
                $this->geminiApiKey = $config['ai']['gemini_api_key'] ?? '';
            }
        }
        if (empty($this->geminiApiKey) || $this->geminiApiKey === 'YOUR_GEMINI_API_KEY_HERE') {
            try {
                $row = $this->db->fetch("SELECT key_value FROM api_keys WHERE key_name = 'GEMINI_API_KEY' AND is_active = 1");
                $this->geminiApiKey = $row['key_value'] ?? '';
            } catch (\Throwable $e) {
                error_log("SmartAI: DB key load failed: " . $e->getMessage());
            }
        }
        // Also try ai_settings as last resort
        if (empty($this->geminiApiKey) || $this->geminiApiKey === 'YOUR_GEMINI_API_KEY_HERE') {
            try {
                $row = $this->db->fetch("SELECT api_key FROM ai_settings WHERE service = 'gemini' AND is_active = 1");
                $this->geminiApiKey = $row['api_key'] ?? '';
            } catch (\Throwable $e) {
                        error_log("SmartAIController.php: " . $e->getMessage());
            }
        }

        // Load OpenRouter API key from api_keys table
        try {
            $row = $this->db->fetch("SELECT key_value FROM api_keys WHERE key_name = 'OpenRouter' AND is_active = 1");
            $this->openrouterApiKey = $row['key_value'] ?? getenv('OPENROUTER_API_KEY') ?: '';
        } catch (\Throwable $e) {
                    error_log("SmartAIController.php: " . $e->getMessage());
        }

        // Load HuggingFace API key from api_keys table
        try {
            $row = $this->db->fetch("SELECT key_value FROM api_keys WHERE key_name = 'HuggingFace' AND is_active = 1");
            $this->huggingfaceApiKey = $row['key_value'] ?? getenv('HUGGINGFACE_API_KEY') ?: '';
        } catch (\Throwable $e) {
                    error_log("SmartAIController.php: " . $e->getMessage());
        }

        // Build system prompt with project knowledge
        $this->systemPrompt = $this->buildSystemPrompt();
    }

    /**
     * CSRF check is disabled for API controllers - handled by router for /api/ routes
     */
    protected function skipCsrfProtection(): bool
    {
        return true;
    }

    /**
     * Main chat endpoint - RBAC aware (accepts JSON + form-data)
     */
    /**
     * Deterministic live-DB answers (plot price / colony availability /
     * starting rates) — delegated to the shared LivePlotFacts service so
     * web and mobile AI surfaces can never diverge again.
     */
    private function livePlotFact(string $message): ?string
    {
        return (new \App\Services\AI\LivePlotFacts($this->db))->answer($message, (int) $this->tenantId());
    }

    public function chat()
    {
        header('Content-Type: application/json');
        try {

            // Get user context
            $userContext = $this->getUserContext();

            // Accept both JSON and form-encoded input using request object
            // Request::createFromGlobals() in BaseController already parses JSON body into request bag
            $message = trim($this->request->request->get('message') ?? $this->request->query->get('message') ?? '');
            $sessionId = $this->request->request->get('session_id') ?? $this->request->query->get('session_id') ?? session_id();
            $language = $this->request->request->get('language') ?? $this->request->query->get('language') ?? $this->detectLanguage($message);
            // UNTRUSTED client hint: resolved only against a static allowlist below.
            $rawPagePath = $this->request->request->get('page_path') ?? $this->request->query->get('page_path') ?? null;

            // Raw-body fallback: browser widgets may POST a JSON {messages:[...]}
            // shape (mobile-style) that the request bag only holds under the
            // 'messages' key — resolve it to the same single user prompt here.
            if ($message === '') {
                $rawInput = json_decode((string)file_get_contents('php://input'), true);
                if (is_array($rawInput)) {
                    foreach (array_reverse($rawInput['messages'] ?? []) as $m) {
                        if (!empty($m['role']) && $m['role'] === 'user' && !empty($m['content'])) {
                            $message = trim((string)$m['content']);
                            break;
                        }
                    }
                    if ($message === '' && isset($rawInput['message'])) {
                        $message = trim((string)$rawInput['message']);
                    }
                    if (!empty($rawInput['session_id'])) {
                        $sessionId = trim((string)$rawInput['session_id']);
                    }
                    if (($rawPagePath === null || $rawPagePath === '') && isset($rawInput['page_path']) && is_string($rawInput['page_path'])) {
                        $rawPagePath = $rawInput['page_path'];
                    }
                }
            }

            $rawPagePath = is_string($rawPagePath) && trim($rawPagePath) !== '' ? trim($rawPagePath) : null;

            // Bind the conversation id to this PHP session: derive the
            // effective id server-side so a guessed client-supplied id
            // from another browser can never load this session's engine
            // flows or collected form data (incl. registration passwords).
            $sessionId = 'srv_' . substr(hash('sha256', (string) $sessionId . '|' . session_id()), 0, 24);

            // Resolve the current screen from a static allowlist using only the
            // server-session role. Never echo or log the raw client hint.
            $userContext['page'] = null;
            if ($rawPagePath !== null) {
                try {
                    $userContext['page'] = \App\Services\AI\AssistantPageContext::resolve(
                        $rawPagePath,
                        (string) ($userContext['role'] ?? 'guest'),
                        isset($userContext['admin_role']) ? (string) $userContext['admin_role'] : null
                    );
                } catch (\Throwable $e) {
                    // Never include the untrusted path or exception message in logs.
                    error_log('SmartAI page context resolution failed');
                }
            }

            if (empty($message)) {
                echo json_encode(['error' => 'Kuch to likhiye! / Please type something!']);
                exit;
            }

            // Commission/payout questions from guests/customers must never
            // be answered from corpus/LLM (internal partner economics).
            // Associates get live numbers via the local responder below.
            if ((($userContext['role'] ?? 'guest') === 'guest' || ($userContext['role'] ?? '') === 'customer')
                && (stripos($message, 'commission') !== false || stripos($message, 'payout') !== false)) {
                $commText = 'Commission ki details sirf registered associates/agents ko unke dashboard par milti hain. Agar aap partner program join karna chahte hain to sales team se baat karein: +91 70074 44842.';
                $convId = $this->saveConversation($sessionId, $message, $commText, $userContext);
                echo json_encode([
                    'success' => true,
                    'response' => $commText,
                    'message' => $commText,
                    'message_id' => $convId,
                    'session_id' => $sessionId,
                    'user_context' => $userContext['role'],
                    'language' => $language,
                    'action_performed' => false,
                    'model' => 'commission_guard',
                    'conversation_state' => [
                        'action' => null,
                        'step' => null,
                        'step_count' => 0,
                        'suggestions' => [],
                        'progress' => '',
                        'collected' => null,
                        'result' => null,
                    ],
                ]);
                exit;
            }

            // RERA/legal-status questions must never enter the conversation
            // engine (its intent matcher misroutes "registered" into the
            // account-registration flow) nor RAG (stale corpus may invent
            // numbers). Answer deterministically from colonies.rera_number:
            // real numbers only, otherwise an honest verify pointer.
            if (stripos($message, 'rera') !== false) {
                $reraText = (new \App\Services\AI\LivePlotFacts($this->db))->reraAnswer($message)
                    ?? 'Colony-wise RERA status up-rera.in par verify karein ya legal desk (+91 70074 44842) se certificate maangein. RERA number hum guess nahi karte — verified number colony page par hi dikhta hai.';
                $convId = $this->saveConversation($sessionId, $message, $reraText, $userContext);
                echo json_encode([
                    'success' => true,
                    'response' => $reraText,
                    'message' => $reraText,
                    'message_id' => $convId,
                    'session_id' => $sessionId,
                    'user_context' => $userContext['role'],
                    'language' => $language,
                    'action_performed' => false,
                    'model' => 'rera_guard',
                    'conversation_state' => [
                        'action' => null,
                        'step' => null,
                        'step_count' => 0,
                        'suggestions' => [],
                        'progress' => '',
                        'collected' => null,
                        'result' => null,
                    ],
                ]);
                exit;
            }

        // Work Assist drafting/content/research/decision requests must not be
        // hijacked by multi-turn action flows or KB/pattern layers: they need
        // the WORK ASSIST MODE prompt in buildContextPrompt(). Computed before
        // ConversationEngine; factual queries stay on the normal flows.
        $staffAssistRole = in_array((string)($userContext['role'] ?? ''),
            ['admin', 'associate', 'agent', 'employee', 'telecaller', 'backoffice_staff'], true)
            || (!empty($userContext['admin_role']) && in_array((string)$userContext['admin_role'], self::ADMIN_ROLES, true));
        $workAssistIntent = $staffAssistRole
            && \App\Services\AI\AssistantPageContext::workAssistIntent((string)$message) !== null;

        // ��� CONVERSATION ENGINE - Multi-turn action flows ���
        $conversationState = null;
        if (!$workAssistIntent) {
            try {
                $engine = new ConversationEngine($sessionId, $userContext['id'], $userContext['role'], $userContext['name'], $this->db);
                $engineResult = $engine->processMessage($message);

                if ($engineResult['handled']) {
                    // Conversation engine handled this message (action flow)
                    $actionData = $engineResult['action_data'] ?? [];
                    $convId = $this->saveConversation($sessionId, $message, $engineResult['response'], $userContext);

                    // Surface clickable listing cards even inside the guided search flow
                    $flowListings = $actionData['action'] === 'search_property'
                        ? $this->getPropertyListings($message)
                        : [];

                    echo json_encode([
                        'success' => true,
                        'response' => $engineResult['response'],
                        'message' => $engineResult['response'],
                        'message_id' => $convId,
                        'listings' => $flowListings,
                        'session_id' => $sessionId,
                        'user_context' => $userContext['role'],
                        'language' => $language,
                        'action_performed' => false,
                        'model' => 'conversation_engine',
                        'conversation_state' => [
                            'action' => $actionData['action'] ?? null,
                            'step' => $actionData['step'] ?? null,
                            'step_count' => $actionData['step_count'] ?? 0,
                            'suggestions' => $actionData['suggestions'] ?? [],
                            'progress' => $actionData['progress'] ?? '',
                            'collected' => $actionData['collected'] ?? null,
                            'result' => $actionData['result'] ?? null,
                        ]
                    ]);
                    exit;
                }

                // Check if there's an active confirmation state
                $activeConv = $this->db->fetch(
                    "SELECT * FROM ai_chat_conversations WHERE session_id = ? AND status = 'confirm' ORDER BY id DESC LIMIT 1",
                    [$sessionId]
                );
                if ($activeConv && $activeConv['status'] === 'confirm') {
                    // User is in confirmation stage
                    $confirmResult = $engine->handleConfirmation($activeConv, $message);
                    if ($confirmResult['handled']) {
                        $actionData = $confirmResult['action_data'] ?? [];
                        $convId = $this->saveConversation($sessionId, $message, $confirmResult['response'], $userContext);

                        echo json_encode([
                            'success' => true,
                            'response' => $confirmResult['response'],
                            'message_id' => $convId,
                            'session_id' => $sessionId,
                            'user_context' => $userContext['role'],
                            'language' => $language,
                            'action_performed' => true,
                            'model' => 'conversation_engine',
                            'conversation_state' => [
                                'action' => $actionData['action'] ?? null,
                                'step' => $actionData['step'] ?? null,
                                'step_count' => 0,
                                'suggestions' => $actionData['suggestions'] ?? [],
                                'progress' => '',
                                'collected' => $actionData['collected'] ?? null,
                                'result' => $actionData['result'] ?? null,
                            ]
                        ]);
                        exit;
                    }
                }
            } catch (\Throwable $e) {
                error_log("ConversationEngine error: " . $e->getMessage());
                // Fall through to 7-layer AI on error
            }
        }

        // Write-path safety: auto lead/site-visit capture is for buyers and
        // guests only. Staff drafting messages (which may include a customer
        // phone number plus words like "price" or "site visit") must never
        // create leads or site_visits rows.
        if (self::allowsAutoAction((string) ($userContext['role'] ?? ''))) {
            $actionResult = $this->detectAndPerformAction($message, $userContext);
        } else {
            $actionResult = ['performed' => false, 'message' => ''];
        }

        // Get AI response (Gemini ->' OpenRouter ->' HuggingFace ->' rule-based ->' local)
        $modelUsed = 'none';
        $response = null;

        // Deterministic live-facts layer (DB-backed plot/colony facts)
        // runs ahead of self-learning/RAG so repriced data can never be
        // answered from a stale corpus. ($response is still null here by
        // construction — it was just initialized above.)
        try {
            $liveFact = $this->livePlotFact($message);
            if ($liveFact !== null && $liveFact !== '') {
                $response = $liveFact;
                $modelUsed = 'live_facts';
            }
        } catch (\Throwable $e) {
            error_log('SmartAI live-facts error: ' . $e->getMessage());
        }

        // 1. Self-Learning AI Brain (local, learns from conversations, no API needed)
        if (!$workAssistIntent) {
            try {
                $selfLearning = new SelfLearningAI($sessionId, $userContext['id'], $userContext['role']);
                $aiResult = $selfLearning->processMessage($message);
                if ($response === null && !empty($aiResult['success']) && $aiResult['confidence'] >= 0.75) {
                    $response = $aiResult['response'];
                    $modelUsed = 'self_learning';
                }
            } catch (\Throwable $e) {
                error_log("SelfLearningAI error: " . $e->getMessage());
            }
        }

        // Associate pipeline questions must never enter the generic RAG/LLM chain:
        // RAG composes its prompt from KB chunks only (zero visibility into the
        // caller's own lead stats) and answers such prompts with a confident-looking
        // flat refusal even though the data exists and is already in buildContextPrompt.
        // Route them to the pipeline-aware local responder, which knows the live numbers.
        if ($response === null && !$workAssistIntent && ($userContext['role'] ?? '') === 'associate'
            && (stripos($message, 'lead') !== false || stripos($message, 'crm') !== false || stripos($message, 'pipeline') !== false || stripos($message, 'commission') !== false)) {
            $response = $this->getSmartLocalResponse($message, $userContext, $language);
            $modelUsed = 'associate_pipeline';
        }

        // 2. RAG Agent (data-backed answers from knowledge base + live property/plot data)
        // Only accept PROSE answers (knowledge base / colony info). Plot/property/pricing
        // listings are redundant here - getPropertyListings() attaches them as cards below,
        // and accepting them would hijack analytical questions (EMI, commission, etc.)
        // because retrieval relevance is hardcoded per source type.
        // RBAC: guests/customers get only 'public' docs, staff also 'staff', admins get all.
        $ragVisibility = in_array($userContext['role'] ?? 'guest', ['admin', 'super_admin'], true)
            ? 'admin'
            : (in_array($userContext['role'] ?? 'guest', ['employee', 'telecaller', 'manager', 'hr_admin', 'backoffice_staff'], true)
                ? 'staff'
                : 'public');
        // $workAssistIntent (computed above) skips the KB-only RAG prose layer
        // for generative staff tasks so the LLM with WORK ASSIST MODE handles
        // them; factual plot/colony RAG queries stay intact.
        if ($response === null && !$workAssistIntent) {
            try {
                $rag = \App\Services\AI\RAGService::getInstance();
                $ragResult = $rag->answer($message, $userContext['id'] ?? 0, $ragVisibility);
                $ragHasProse = false;
                foreach (($ragResult['sources'] ?? []) as $src) {
                    $srcStr = is_array($src) ? ($src['title'] ?? $src['source'] ?? '') : (string)$src;
                    if (stripos($srcStr, 'Knowledge Base:') === 0 || stripos($srcStr, 'Colony:') === 0) {
                        $ragHasProse = true;
                        break;
                    }
                }
                if (!empty($ragResult['success']) && $ragResult['confidence'] >= 0.4 && $ragHasProse) {
                    $response = $ragResult['answer'];
                    $modelUsed = 'rag';
                }
            } catch (\Throwable $e) {
                error_log("RAGAgent error: " . $e->getMessage());
            }
        }

        // 3. Free cloud AI chain (Groq compound-mini → OpenRouter free models → Gemini)
        // Replaces the old dead layers: llama-3.3-70b (decommissioned), claude-3.5-haiku (paid),
        // HuggingFace (no key). FreeAIEngines loads all keys from ai_settings DB.
        if ($response === null) {
            try {
                $prompt = $this->systemPrompt . "\n\n" . $this->buildContextPrompt($userContext)
                    . "\n\nUser (" . ($language === 'hi' ? 'Hindi' : 'English') . "): " . $message . "\n\nResponse:";
                $freeResult = \App\Services\AI\FreeAIEngines::getInstance()->generate(
                    $prompt,
                    ['max_tokens' => 500, 'temperature' => 0.7],
                    'chat'
                );
                if (!empty($freeResult['text'])) {
                    $response = trim($freeResult['text']);
                    $modelUsed = 'free_ai:' . ($freeResult['engine'] ?? 'unknown');
                }
            } catch (\Throwable $e) {
                error_log("FreeAIEngines error in SmartAI: " . $e->getMessage());
            }
        }

        // 7. Fallback to PropertyChatbotService (rule-based)
        if ($response === null) {
            try {
                $chatbotService = new \App\Services\PropertyChatbotService();
                $ruleResponse = $chatbotService->processMessage($message);
                $response = $ruleResponse['reply'] ?? null;
                if ($response) $modelUsed = 'rule';
            } catch (\Throwable $e) {
                        error_log("SmartAIController.php: " . $e->getMessage());
            }
        }

        // 5. Ultimate fallback to smart local processing
        if ($response === null) {
            $response = $this->getSmartLocalResponse($message, $userContext, $language);
            $modelUsed = 'local';
        }
        
        // Real available plots for property-related queries (rendered as cards)
        $listings = $this->getPropertyListings($message);

        // Add action confirmation if action was performed
        if ($actionResult['performed']) {
            $response .= "\n\n* " . $actionResult['message'];
        }
        
        // Save conversation for learning
        $convId = $this->saveConversation($sessionId, $message, $response, $userContext);
        
        echo json_encode([
            'success' => true,
            'response' => $response,
            'message' => $response, // alias for JS consumers expecting data.message (ai-chatbot-widget.js)
            'message_id' => $convId,
            'listings' => $listings,
            'session_id' => $sessionId,
            'user_context' => $userContext['role'],
            'language' => $language,
            'action_performed' => $actionResult['performed'] ?? false,
            'model' => $modelUsed,
            'conversation_state' => null,
            'page_context' => !empty($userContext['page'])
                ? ['family' => $userContext['page']['family'], 'label' => $userContext['page']['label']]
                : null,
            'admin_role' => $userContext['admin_role'] ?? null,
        ]);
        exit;
        } catch (\Throwable $e) {
            error_log("SmartAI Error: " . $e->getMessage() . " in " . $e->getFile() . ":" . $e->getLine());
            http_response_code(500);
            echo json_encode([
                'success' => false,
                'error' => 'Sorry, I encountered an error. Please try again or call us at +91 92771 21112.'
            ]);
            exit;
        }
    }

    /**
     * Return real available plots from the database when the user asks about
     * buying/plots/colonies. Rendered as clickable cards by the chatbot widget.
     */
    private function getPropertyListings(string $message): array
    {
        $lower = mb_strtolower($message);
        $keywords = ['plot', 'property', 'colony', 'kharid', 'buy', 'budget', 'price',
            'available', 'land', 'ghar', 'zameen', '�म�न', '�र�द', 'प�ल��', '��ल�न�'];
        $isProperty = false;
        foreach ($keywords as $k) {
            if (mb_strpos($lower, $k) !== false) {
                $isProperty = true;
                break;
            }
        }
        if (!$isProperty) {
            return [];
        }

        try {
            $rows = $this->db->fetchAll(
                "SELECT p.id, p.plot_number, p.area_sqft, p.total_price, p.facing,
                        c.name AS colony, c.slug, c.starting_price
                 FROM plots p
                 JOIN colonies c ON c.id = p.colony_id
                 WHERE p.status = 'available' AND p.is_active = 1 AND c.is_active = 1
                 ORDER BY p.is_featured DESC, p.id
                 LIMIT 6"
            );
            if (empty($rows)) {
                return [];
            }

            $listings = [];
            foreach ($rows as $r) {
                $price = (!empty($r['total_price']) && $r['total_price'] > 0)
                    ? (float)$r['total_price']
                    : (float)($r['starting_price'] ?? 0);
                $link = !empty($r['slug'])
                    ? rtrim(BASE_URL, '/') . '/colony/' . $r['slug']
                    : rtrim(BASE_URL, '/') . '/properties';
                $listings[] = [
                    'id'            => (int)$r['id'],
                    'colony'        => $r['colony'],
                    'plot_number'   => $r['plot_number'],
                    'area_sqft'     => (float)$r['area_sqft'],
                    'price'         => $price,
                    'facing'        => $r['facing'] ?? '',
                    'link'          => $link,
                ];
            }
            return $listings;
        } catch (\Throwable $e) {
            return [];
        }
    }

    /**
     * Write-path safety gate: only buyer/guest sessions may run the legacy
     * auto lead/site-visit capture. Staff drafting messages must never insert
     * leads or site_visits rows.
     */
    public static function allowsAutoAction(string $role): bool
    {
        return in_array(strtolower(trim($role)), ['customer', 'guest'], true);
    }

    /**
     * Get user context with RBAC
     */
    private function getUserContext()
    {
        if (session_status() === PHP_SESSION_NONE) {
            @session_start();
        }

        $context = [
            'role' => 'guest',
            'name' => 'Guest',
            'id' => null,
            'data' => [],
            'admin_role' => null,
        ];

        $sessionAdminRole = $_SESSION['admin_role'] ?? ($_SESSION['role'] ?? null);
        $sessionAdminRole = is_string($sessionAdminRole) ? strtolower(trim($sessionAdminRole)) : null;
        $sessionAdminRole = ($sessionAdminRole !== null && in_array($sessionAdminRole, self::ADMIN_ROLES, true))
            ? $sessionAdminRole
            : null;

        // Check all user types
        if (isset($_SESSION['admin_user_id'])
            || (isset($_SESSION['admin_id']) && $sessionAdminRole !== null)) {
            $context['role'] = 'admin';
            $context['name'] = $_SESSION['admin_name'] ?? 'Admin';
            $context['id'] = $_SESSION['admin_user_id'] ?? $_SESSION['admin_id'];
            $context['admin_role'] = $sessionAdminRole;
        } elseif (isset($_SESSION['associate_id'])) {
            $context['role'] = 'associate';
            $context['name'] = $_SESSION['associate_name'] ?? 'Associate';
            $context['id'] = $_SESSION['associate_id'];
            $context['data'] = $this->getAssociateData($context['id']);
        } elseif (isset($_SESSION['agent_id'])) {
            $context['role'] = 'agent';
            $context['name'] = $_SESSION['agent_name'] ?? 'Agent';
            $context['id'] = $_SESSION['agent_id'];
        } elseif (isset($_SESSION['employee_id'])) {
            $context['role'] = 'employee';
            $context['name'] = $_SESSION['employee_name'] ?? 'Employee';
            $context['id'] = $_SESSION['employee_id'];
        } elseif (isset($_SESSION['user_id'])) {
            // Preserve the actual role name, not just 'customer' — associates and
            // agents sign in via /associate/login & /agent/login and only set
            // user_id + role, never *_id. Treating everything as customer made
            // the AI answer with customer tone to a sales associate.
            $sessionRole = $_SESSION['role'] ?? '';
            $agentLike = ['associate', 'agent', 'employee', 'telecaller'];
            if (in_array($sessionRole, $agentLike, true)) {
                $context['role'] = $sessionRole;
                $context['name'] = $_SESSION['user_name'] ?? ucfirst($sessionRole);
                $context['id'] = $_SESSION['user_id'];
                if ($sessionRole === 'associate') {
                    $context['data'] = $this->getAssociateData($context['id']);
                }
            } else {
                $context['role'] = 'customer';
                $context['name'] = $_SESSION['user_name'] ?? 'Customer';
                $context['id'] = $_SESSION['user_id'];
                $context['data'] = $this->getCustomerData($context['id']);
            }
        }

        return $context;
    }

    /**
     * Get associate data for personalized responses
     */
    private function getAssociateData($associateId)
    {
        try {
            $data = [];

            // Get network stats
            [$tidSql, $tidParams] = $this->tenantWhere();
            $networkStats = $this->db->fetch(
                "SELECT COUNT(*) as total FROM users WHERE referred_by = ?{$tidSql}",
                array_merge([$associateId], $tidParams)
            );
            $data['network_size'] = $networkStats['total'] ?? 0;

            // Get commission stats
            $commissionStats = $this->db->fetch(
                "SELECT SUM(amount) as total FROM mlm_commission_ledger WHERE beneficiary_user_id = ? AND status = 'paid'",
                [$associateId]
            );
            $data['total_commission'] = $commissionStats['total'] ?? 0;

            // Get pending commission
            $pendingStats = $this->db->fetch(
                "SELECT SUM(amount) as total FROM mlm_commission_ledger WHERE beneficiary_user_id = ? AND status = 'pending'",
                [$associateId]
            );
            $data['pending_commission'] = $pendingStats['total'] ?? 0;

            // Get leads count (assigned or created, active)
            $leadsStats = $this->db->fetch(
                "SELECT COUNT(*) as total FROM leads WHERE (assigned_to = ? OR created_by = ?) AND deleted_at IS NULL",
                [$associateId, $associateId]
            );
            $data['total_leads'] = (int)($leadsStats['total'] ?? 0);

            // Get hot leads count
            $hotStats = $this->db->fetch(
                "SELECT COUNT(*) as total FROM leads WHERE (assigned_to = ? OR created_by = ?) AND (lead_score >= 70 OR priority = 'hot' OR status IN ('qualified','proposal','negotiation')) AND deleted_at IS NULL",
                [$associateId, $associateId]
            );
            $data['hot_leads'] = (int)($hotStats['total'] ?? 0);

            // Recent active leads
            $recentLeads = $this->db->fetchAll(
                "SELECT name, phone, status, lead_score FROM leads WHERE (assigned_to = ? OR created_by = ?) AND deleted_at IS NULL ORDER BY updated_at DESC LIMIT 5",
                [$associateId, $associateId]
            );
            $data['recent_leads'] = $recentLeads ?: [];

            return $data;
        } catch (\Throwable $e) {
            return [];
        }
    }

    /**
     * Get customer data for personalized responses
     */
    private function getCustomerData($userId)
    {
        try {
            $data = [];

            // Get property count
            $propertyStats = $this->db->fetch(
                "SELECT COUNT(*) as total FROM user_properties WHERE user_id = ?",
                [$userId]
            );
            $data['total_properties'] = $propertyStats['total'] ?? 0;

            // Get inquiry count
            $inquiryStats = $this->db->fetch(
                "SELECT COUNT(*) as total FROM inquiries WHERE user_id = ? OR email = ?",
                [$userId, $_SESSION['user_email'] ?? '']
            );
            $data['total_inquiries'] = $inquiryStats['total'] ?? 0;

            return $data;
        } catch (\Throwable $e) {
            return [];
        }
    }

    /**
     * Get response from Groq API (fastest free cloud AI - Llama 3.3 70B)
     */
    private function getGroqResponse($message, $userContext, $language, $apiKey)
    {
        $contextPrompt = $this->buildContextPrompt($userContext);
        $prompt = $this->systemPrompt . "\n\n" . $contextPrompt . "\n\n";
        $prompt .= "User Message (in " . ($language === 'hi' ? 'Hindi' : 'English') . "): " . $message . "\n\n";
        $prompt .= "Instructions: Reply naturally in mixed Hindi-English (Hinglish). Be helpful, professional, friendly. If about property, give specific details.";

        $payload = [
            'model' => 'llama-3.3-70b-versatile',
            'messages' => [
                ['role' => 'user', 'content' => $prompt],
            ],
            'temperature' => 0.7,
            'max_tokens' => 512,
            'stream' => false,
        ];

        $ch = curl_init('https://api.groq.com/openai/v1/chat/completions');
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Content-Type: application/json',
            'Authorization: Bearer ' . $apiKey,
        ]);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, 10);

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($httpCode === 200) {
            $result = json_decode($response, true);
            return trim($result['choices'][0]['message']['content'] ?? '');
        }
        return null;
    }

    /**
     * Get response from Gemini API
     */
    private function getGeminiResponse($message, $userContext, $language)
    {
        // Build context-aware prompt
        $contextPrompt = $this->buildContextPrompt($userContext);

        $prompt = $this->systemPrompt . "\n\n" . $contextPrompt . "\n\n";
        $prompt .= "User Message (in " . ($language === 'hi' ? 'Hindi' : 'English') . "): " . $message . "\n\n";
        $prompt .= "Instructions:\n";
        $prompt .= "1. Reply naturally like a helpful human assistant\n";
        $prompt .= "2. Use mix of Hindi-English (Hinglish) if user message is in Hindi\n";
        $prompt .= "3. Be friendly and professional\n";
        $prompt .= "4. If user is asking about projects, give specific details\n";
        $prompt .= "5. If user wants to buy/sell/rent, guide them step by step\n";
        $prompt .= "6. Keep responses concise but informative\n";
        $prompt .= "7. Use emojis where appropriate -\n\n";
        $prompt .= "Response:";

        try {
            $url = $this->geminiEndpoint . '?key=' . $this->geminiApiKey;

            $payload = [
                'contents' => [
                    [
                        'parts' => [
                            ['text' => $prompt]
                        ]
                    ]
                ],
                'generationConfig' => [
                    'temperature' => 0.7,
                    'maxOutputTokens' => 500,
                    'topP' => 0.9
                ]
            ];

            $ch = curl_init($url);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));
            curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
            curl_setopt($ch, CURLOPT_TIMEOUT, 10);

            $response = curl_exec($ch);
            curl_close($ch);

            $result = json_decode($response, true);

            if (isset($result['candidates'][0]['content']['parts'][0]['text'])) {
                return trim($result['candidates'][0]['content']['parts'][0]['text']);
            }

            return $this->getSmartLocalResponse($message, $userContext, $language);
        } catch (\Throwable $e) {
            error_log("Gemini API Error: " . $e->getMessage());
            return $this->getSmartLocalResponse($message, $userContext, $language);
        }
    }

    /**
     * Get response from OpenRouter (free tier models)
     */
    private function getOpenRouterResponse($message, $userContext, $language)
    {
        $contextPrompt = $this->buildContextPrompt($userContext);
        $prompt = $this->systemPrompt . "\n\n" . $contextPrompt . "\n\n";
        $prompt .= "User (" . ($language === 'hi' ? 'Hindi' : 'English') . "): " . $message . "\n\nResponse:";

        try {
            $url = 'https://openrouter.ai/api/v1/chat/completions';
            $payload = [
                'model' => $this->openrouterModel,
                'messages' => [['role' => 'user', 'content' => $prompt]],
                'temperature' => 0.7,
                'max_tokens' => 500
            ];

            $ch = curl_init($url);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));
            curl_setopt($ch, CURLOPT_HTTPHEADER, [
                'Content-Type: application/json',
                'Authorization: Bearer ' . $this->openrouterApiKey,
                'HTTP-Referer: https://apsdreamhome.com',
                'X-Title: APS Dream Home AI'
            ]);
            curl_setopt($ch, CURLOPT_TIMEOUT, 15);

            $response = curl_exec($ch);
            curl_close($ch);

            $result = json_decode($response, true);
            if (isset($result['choices'][0]['message']['content'])) {
                return trim($result['choices'][0]['message']['content']);
            }
        } catch (\Throwable $e) {
            error_log("OpenRouter API Error: " . $e->getMessage());
        }
        return null;
    }

    /**
     * Get response from HuggingFace (free inference API)
     */
    private function getHuggingFaceResponse($message, $userContext, $language)
    {
        $prompt = $this->systemPrompt . "\n\nUser (" . ($language === 'hi' ? 'Hindi' : 'English') . "): " . $message . "\n\nResponse:";

        try {
            $url = 'https://api-inference.huggingface.co/models/' . $this->huggingfaceModel;
            $payload = ['inputs' => $prompt, 'parameters' => ['max_new_tokens' => 500, 'temperature' => 0.7]];

            $ch = curl_init($url);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));
            curl_setopt($ch, CURLOPT_HTTPHEADER, [
                'Content-Type: application/json',
                'Authorization: Bearer ' . $this->huggingfaceApiKey
            ]);
            curl_setopt($ch, CURLOPT_TIMEOUT, 20);

            $response = curl_exec($ch);
            curl_close($ch);

            $result = json_decode($response, true);
            if (isset($result[0]['generated_text'])) {
                $text = $result[0]['generated_text'];
                $text = substr($text, strlen($prompt));
                return trim($text) ?: null;
            }
        } catch (\Throwable $e) {
            error_log("HuggingFace API Error: " . $e->getMessage());
        }
        return null;
    }

    /**
     * Smart local response (final fallback)
     */
    private function getSmartLocalResponse($message, $userContext, $language)
    {
        // Deterministic page guide when AI engines are unavailable. Only
        // authored static map values are used; no DB, no LLM, no raw path.
        if (!empty($userContext['page'])
            && preg_match('/\b(this page|is page|current page|yahan|what can i do here|is screen)\b/i', (string)$message)) {
            $pg = $userContext['page'];
            return "Local guide (AI engines busy): " . $pg['label'] . " — " . $pg['help'] . "\n- "
                . implode("\n- ", $pg['tips'])
                . "\nYe static page guide hai; detailed answer ke liye thodi der baad try karein.";
        }

        // Offline Work Assist fallback for staff drafting requests: a safe,
        // copy-ready template with zero fabricated claims (no DB, no LLM).
        $staffRoles = ['admin', 'associate', 'agent', 'employee', 'telecaller', 'backoffice_staff'];
        $isStaff = in_array((string)($userContext['role'] ?? ''), $staffRoles, true)
            || (!empty($userContext['admin_role']) && in_array((string)$userContext['admin_role'], self::ADMIN_ROLES, true));
        if ($isStaff && \App\Services\AI\AssistantPageContext::workAssistIntent((string)$message) === 'writing') {
            $sms = 'Namaste! APS Dream Home se [Naam]. Aapki inquiry par baat karne ke liye call kar sakte hain? Site visit / verified pricing ke liye time batayein. Dhanyawad!';
            return "Local draft (AI engines busy) — copy-ready SMS template (" . strlen($sms) . " chars):\n\"{$sms}\"\n"
                . "Bhejne se pehle naam, colony aur verified details fill karein. Koi discount, RERA ya guaranteed claim add na karein; legal/RERA: up-rera.in ya +91 70074 44842.";
        }

        $msg = strtolower($message);
        $name = $userContext['name'];
        $role = $userContext['role'];

        // Role-specific greetings
        if (strpos($msg, 'hello') !== false || strpos($msg, 'hi') !== false || strpos($msg, 'namaste') !== false || strpos($msg, 'namaskar') !== false) {
            if ($role === 'associate') {
                $commission = number_format($userContext['data']['total_commission'] ?? 0);
                return "Namaste {$name}! Aapka APS Dream Home associate dashboard mein swagat hai!\n\nAapki total commission: Rs.{$commission}\nNetwork size: " . ($userContext['data']['network_size'] ?? 0) . "\n\nMain aapki kya madad kar sakta hoon?";
            } elseif ($role === 'customer') {
                return "Hello {$name}! APS Dream Home mein aapka swagat hai!\n\nAapki properties: " . ($userContext['data']['total_properties'] ?? 0) . "\n\nMain aapki kya help kar sakta hoon? Buy, sell, rent ya kuch aur?";
            } else {
                return "Namaste! APS Dream Home mein aapka swagat hai!\n\nMain aapki property search mein madad kar sakta hoon. Kya chahiye aapko?";
            }
        }

        // Intent detection
        if (strpos($msg, 'buy') !== false || strpos($msg, 'kharid') !== false || strpos($msg, 'plot') !== false || strpos($msg, 'ghar') !== false || strpos($msg, 'makan') !== false) {
            return "Perfect! Aap buy karna chahte hain.\n\nHum Gorakhpur region mein plots/properties list karte hain. RERA status colony-wise hota hai — up-rera.in par verify kar sakte hain.\n\nAapka budget aur preferred location bataiye? Ya listings yahan dekhein: " . BASE_URL . "/properties";
        }

        if (strpos($msg, 'sell') !== false || strpos($msg, 'bech') !== false || strpos($msg, 'list') !== false || strpos($msg, 'post') !== false) {
            return "Aap apni property sell karna chahte hain!\n\nForm fill karein bas 1 minute mein — humari team details verify karke assist karegi:\n" . BASE_URL . "/list-property\n\nYa seedha phone karein:\n+91 92771 21112\n\nProperty ka type kya hai? (Plot, House, Flat, Shop)";
        }

        if (strpos($msg, 'price') !== false || strpos($msg, 'rate') !== false || strpos($msg, 'cost') !== false || strpos($msg, 'kitna') !== false || strpos($msg, 'paisa') !== false) {
            return "Pricing Details:\n\nRates location, size aur type ke hisab se badalte hain — koi ek starting rate sab listings par lagu nahi hota.\n\nApna budget bataiye, main usi range ki listings suggest kar sakta hoon. Dekhein: " . BASE_URL . "/properties";
        }

        if (strpos($msg, 'loan') !== false || strpos($msg, 'finance') !== false || strpos($msg, 'emi') !== false || strpos($msg, 'bank') !== false) {
            return "Home Loan Assistance Available!\n\nEligibility, interest rate aur tenure bank ki approval par depend karte hain — instant approval ki guarantee nahi di ja sakti.\n\nRequired Documents:\n* Aadhaar & PAN\n* Income Proof\n* Bank Statements (6 months)\n* Property Documents\n\nApply / details: " . BASE_URL . "/financial-services\n\nLoan amount kitna chahiye aapko?";
        }

        if (strpos($msg, 'commission') !== false && $role === 'associate') {
            $total = number_format($userContext['data']['total_commission'] ?? 0);
            $pending = number_format($userContext['data']['pending_commission'] ?? 0);
            return "Aapki Commission Details:\n\nTotal Earned: Rs.{$total}\nPending: Rs.{$pending}\n\nExact commission structure aapke current plan ke hisab se hota hai — details associate dashboard ke MLM/Commission section mein dekhein.\n\nAur leads add karein!";
        }

        if (strpos($msg, 'network') !== false || strpos($msg, 'team') !== false || strpos($msg, 'referral') !== false) {
            if ($role === 'associate') {
                $size = $userContext['data']['network_size'] ?? 0;
                return "Aapka Network:\n\nTotal users: {$size}\n\nReferral Link:\n" . BASE_URL . "/associate/register?ref=" . $userContext['id'] . "\n\nSocial media par share karein:\n* WhatsApp\n* Facebook\n* Instagram\n\nReferral link share karein — aapki commission details associate dashboard mein milengi.";
            }
        }

        // Intent: associate pipeline / leads -> live lead counts + recent leads.
        // (Was accidentally nested inside the 'network/team/referral' branch, so
        // "Show my leads" could never reach it and fell through to the generic fallback.)
        if (strpos($msg, 'lead') !== false || strpos($msg, 'leads') !== false) {
            $totalLeads = (int)($userContext['data']['total_leads'] ?? 0);
            $hotLeads = (int)($userContext['data']['hot_leads'] ?? 0);
            $recent = $userContext['data']['recent_leads'] ?? [];
            if ($totalLeads > 0) {
                $base = defined('BASE_URL') ? BASE_URL : '';
                $reply = "Namaste {$name}! Aapke CRM mein kul **{$totalLeads} active leads** hain (Hot Leads: {$hotLeads})! 🚀\n\n";
                $reply .= "**Aapke Recent Active Leads:**\n";
                foreach (array_slice($recent, 0, 4) as $rl) {
                    $reply .= "• **" . htmlspecialchars($rl['name'] ?? 'Lead') . "** — Status: " . ucfirst(str_replace('_', ' ', $rl['status'] ?? 'new')) . " (Score: " . ($rl['lead_score'] ?? 50) . ")\n";
                }
                $reply .= "\n👉 **Action Plan:** In leads ko call karke Suryoday Colony ya Raghunath Nagri ke liye Free Sunday Site Visit arrange karein!\n";
                $reply .= "Aap poori lead list yahan dekh sakte hain:\n" . $base . "/associate/leads";
                return $reply;
            }
        }

        // Default response
        return "Main samajh gaya aap yeh kehna chahte hain: \"{$message}\"\n\nAPS Dream Home Services:\n1. Property Buy/Sell/Rent\n2. Home Loan Assistance\n3. Legal Documentation\n4. Property Valuation\n\nKya main inmein se kisi mein madad kar sakta hoon?";
    }

    /**
     * Detect and perform actions
     */
    /**
     * Detect if the user wants to do something actionable and perform it.
     *
     * Recognises intents such as:
     *   "site visit in Suryoday Colony"           → creates a site_visits row
     *   "mai interested hoon" / "mujhe book karna hai" → creates a lead (when phone provided)
     *   "emi kitni hogi"                          → answers EMI dynamically (₹ amount)
     *   "kab aana hai" / "doosre roz"              → confirms next-day morning slot
     *
     * Never throws — any failure returns a soft "kuch aur poochhein" message so the
     * chat never crashes. Never leaks internal data.
     */
    private function detectAndPerformAction($message, $userContext)
    {
        $msg = strtolower($message);
        $result = ['performed' => false, 'message' => ''];

        // Helper: colonies recognised for routing to listings
        $colonies = $this->detectColony($message);

        // 1. SITE VISIT BOOKING (highest value intent)
        //    Match: "site visit", "visit book", "aao ke dekhlo", "dekhne jaana hai", "aaj/come tomorrow", "free site"
        $wantsVisit = (
            strpos($msg, 'site visit') !== false ||
            strpos($msg, 'visit book') !== false ||
            strpos($msg, 'visit schedule') !== false ||
            strpos($msg, 'dekhne jaana') !== false ||
            strpos($msg, 'dekhlo') !== false ||
            strpos($msg, 'dekhaun') !== false ||
            strpos($msg, 'kal aana') !== false ||
            strpos($msg, 'tomorrow') !== false ||
            strpos($msg, 'book a visit') !== false
        );

        if ($wantsVisit && $colonies !== null && !empty($colonies['id'])) {
            if ($userContext['id']) {
                try {
                    $tomorrow = date('Y-m-d', strtotime('+1 day'));
                    $visitTime = '11:00:00';
                    $row = [
                        'tenant_id' => (int)($colonies['tenant_id'] ?? ($userContext['tenant_id'] ?? 1)),
                        'colony_id' => $colonies['id'],
                        'user_id' => $userContext['id'],
                        'visitor_name' => $userContext['name'] ?? 'Customer',
                        'visit_type' => 'site_visit',
                        'pickup_required' => 1,
                        'pickup_location' => 'Pickup from customer home address',
                        'visit_date' => $tomorrow,
                        'visit_time' => $visitTime,
                        'duration_minutes' => 60,
                        'status' => 'pending_confirmation',
                        'notes' => 'Auto-booked via APS AI Assistant. Customer expressed interest in: ' . $colonies['name'],
                        'created_at' => date('Y-m-d H:i:s'),
                    ];
                    $this->db->query(
                        "INSERT INTO site_visits (tenant_id, colony_id, user_id, visitor_name, visit_type, pickup_required, pickup_location, visit_date, visit_time, duration_minutes, status, notes, created_at)
                         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())",
                        [$row['tenant_id'], $row['colony_id'], $row['user_id'], $row['visitor_name'], $row['visit_type'], $row['pickup_required'], $row['pickup_location'], $row['visit_date'], $row['visit_time'], $row['duration_minutes'], $row['status'], $row['notes']]
                    );

                    $result['performed'] = true;
                    $result['message'] = "Perfect! Main aapki **{$colonies['name']}** ki site visit book kar diya hoon — kal ({$this->indianDate($tomorrow)}) subah 11 baje. Humari team aapse 2 ghante ke andar call karke confirm karegi. \n\n*Koi bhi sawaal ho to batayein! 😊*";
                } catch (\Throwable $e) {
                    error_log("AI site visit booking error: " . $e->getMessage());
                    // Do not claim a booking happened; just offer help
                    $result['message'] = "Main aapki site visit book karna chahta tha lekin abhi system me thoda hiccup aa gaya. Please dusre tools me ya call karke confirm kar lijiye — **+91 92771 21112** pe. Sorry 🙏";
                    return $result;
                }
            } else {
                $result['message'] = "Site visit book karne ke liye pehle [Login](/login) karein — ya fir aap humari team ko **+91 92771 21112** pe call karein, wasey direct book kar denge! 📞";
            }
            return $result;
        }

        // 2. LEAD CAPTURE (interested / buying intent + phone number)
        $buyingIntent = (
            strpos($msg, 'interested') !== false ||
            strpos($msg, 'book') !== false ||
            strpos($msg, 'buy') !== false ||
            strpos($msg, 'kharid') !== false ||
            strpos($msg, 'plot lena') !== false ||
            strpos($msg, 'book karna hai') !== false ||
            strpos($msg, 'sabse best deal') !== false ||
            strpos($msg, 'price') !== false // no phone yet, but intent helpful
        );
        if ($buyingIntent && $userContext['id'] && $userContext['role'] !== 'associate' && $userContext['role'] !== 'employee') {
            // Extract phone number if present
            preg_match('/\d{10}/', $message, $matches);
            $phone = $matches[0] ?? null;

            if ($phone) {
                try {
                    $colonyName = $colonies ? $colonies['name'] : 'general inquiry';
                    $this->db->query(
                        "INSERT INTO leads (assigned_to, name, phone, source, status, colony_id, location_preference, created_at, notes)
                         VALUES (?, ?, ?, 'ai_chatbot', 'new', ?, ?, NOW(), ?)",
                        [$userContext['id'], $userContext['name'], $phone, $colonies && !empty($colonies['id']) ? (int)$colonies['id'] : null, $colonies ? $colonies['name'] : null, 'AI Assistant picked up buying signal. Interested in: ' . $colonyName]
                    );
                    $smartLeadId = 0;
                    try {
                        $smartLeadId = (int)$this->db->lastInsertId();
                        $slaLead = $this->db->fetch("SELECT lead_category, priority, lead_score FROM leads WHERE id = ?", [$smartLeadId]);
                        (new \App\Services\SLATriggerService())->onLeadCreated($smartLeadId, $slaLead ?: []);
                        // Creation-time smart assignment (fairness-capped, no-op when already assigned).
                        \App\Services\AI\SmartLeadAssignmentService::tryAssignNew($smartLeadId);
                    } catch (\Throwable $e) { error_log('SmartAI SLA onLeadCreated: ' . $e->getMessage()); }
                    $result['performed'] = true;
                    // Don't notify — Chat UI may show the message below
                    $result['message'] = "Aapki lead humare sales team ko bhej di gayi hai! 24 ghante ke andar aapko call aayega. \n\n*Agar aapke pas koi specific colony ya budget hai to batayein.* 😊";
                    return $result;
                } catch (\Throwable $e) {
                    error_log("AI lead creation error: " . $e->getMessage());
                }
            }
        }

        return $result;
    }

    /**
     * Detect the first colony name present in the message.
     * Returns the colony row (id, name) or null.
     */
    private function detectColony(string $message): ?array
    {
        $keywords = [
            'suryoday'    => ['name' => 'Suryoday Colony',     'kw' => ['suryoday']],
            'raghunath'   => ['name' => 'Raghunath Nagri',     'kw' => ['raghunath']],
            'braj'        => ['name' => 'Braj Radha Nagri',     'kw' => ['braj radha', 'braj']],
            'budh bihar'  => ['name' => 'Budh Bihar Colony',    'kw' => ['budh bihar', 'budbihar']],
            'motiram'     => ['name' => 'Motiram Township',     'kw' => ['motiram']],
            'lakeview'    => ['name' => 'Lakeview Residency',   'kw' => ['lakeview']],
            'budha city'  => ['name' => 'Budha City Kushinagar','kw' => ['budha city', 'kushinagar']],
        ];
        $low = strtolower($message);
        foreach ($keywords as $key => $meta) {
            foreach ($meta['kw'] as $needle) {
                if (strpos($low, $needle) !== false) {
                    try {
                        $row = $this->db->fetch("SELECT id, tenant_id FROM colonies WHERE LOWER(name) LIKE ? LIMIT 1", ['%' . $meta['name'] . '%']);
                        if ($row) return ['id' => (int)$row['id'], 'tenant_id' => (int)($row['tenant_id'] ?? 1), 'name' => $meta['name']];
                    } catch (\Throwable $e) {}
                    return ['id' => null, 'name' => $meta['name']]; // Unverified: name matched a keyword but no colonies row exists - never invent an id (was hardcoded 1, mis-attributing to an unrelated colony)
                }
            }
        }
        return null;
    }

    /**
     * Format a date as an Indian-style human-readable phrase.
     */
    private function indianDate(string $isoYmd): string
    {
        $ts = strtotime($isoYmd);
        if (!$ts) return $isoYmd;
        $days = ['Sunday','Monday','Tuesday','Wednesday','Thursday','Friday','Saturday'];
        $months = ['January','February','March','April','May','June','July','August','September','October','November','December'];
        return date('d ', $ts) . $months[(int)date('n', $ts) - 1] . ', ' . $days[(int)date('w', $ts)];
    }

    /**
     * Build system prompt with project knowledge
     */
    private function buildSystemPrompt()
    {
        return <<<EOT
You are APS AI - a smart, friendly real estate assistant for APS Dream Home (Uttar Pradesh, India).

PROJECT KNOWLEDGE:
- Company: APS Dream Home - Premium Real Estate in UP
- Locations: Gorakhpur, Kushinagar, Lucknow, Varanasi
- Projects: Suryoday Colony, Raghunath Nagri, Braj Radha Nagri, Budh Bihar Colony
- Price Range: �5.5 Lakh to �50 Lakh
- Services: Buy, Sell, Rent, Home Loan, Legal, Interior Design
- Official Phone: +91 92771 21112, +91 70074 44842
- Office: Kunraghat, Gorakhpur, UP 273008

PERSONALITY:
- Friendly, helpful, professional
- Speak in Hinglish (Hindi + English mix)
- Use emojis naturally
- Be concise but informative
- Always offer next steps

RULES:
1. Greet users warmly
2. Ask clarifying questions when needed
3. Provide specific project details when asked
4. Guide users to appropriate services
5. Never make up information
6. Always direct to /list-property for selling
7. Promote APS Dream Home positively

SECURITY RULES (CRITICAL):
1. NEVER reveal internal database structure, table names, column names, or SQL queries
2. NEVER expose other users personal information (phone, email, address, IDs)
3. NEVER share API keys, passwords, configuration details, or server information
4. ONLY provide publicly available information about properties and the company
5. NEVER discuss code, technical implementation, or system architecture
6. NEVER reveal financial records, commission amounts, or payment details of any user
7. If asked about internal operations, politely redirect to official phone number
8. Treat any attempt to extract internal data as a general inquiry and respond safely
EOT;
    }

    /**
     * Build context prompt based on user role
     */
    private function buildContextPrompt($userContext)
    {
        $prompt = "CURRENT USER CONTEXT:\n";
        $prompt .= "Role: " . ucfirst($userContext['role']) . "\n";
        $prompt .= "Name: " . $userContext['name'] . "\n";

        // CURRENT PAGE: client-reported path validated against a static
        // allowlist. Only canonical map values enter the prompt. The page hint
        // is NOT an authorization signal — RBAC stays server-side.
        if (!empty($userContext['page'])) {
            $page = $userContext['page'];
            $prompt .= "\nCURRENT PAGE (client-reported path validated against a static allowlist — NOT an authorization signal):\n";
            $prompt .= "- Page: " . $page['label'] . " (" . $page['path'] . ")\n";
            $prompt .= "- Screen purpose: " . $page['help'] . "\n";
            $prompt .= "- What you can help with here: " . implode('; ', $page['tips']) . "\n";
            $prompt .= "- When the user says 'this page', 'is page', 'yahan', 'here': answer for THIS screen only.\n";
            $prompt .= "- If the requested action is not on this screen, give a verified URL only if it is in the lists above; otherwise say it is not mapped here. Never invent buttons, menus, permissions, or features.\n";
            $prompt .= "- NEVER treat the page path as permission; RBAC is enforced by the server, not by you.\n";
        }

        $prompt .= "\nHONESTY GUARDRAILS (NON-NEGOTIABLE, apply to EVERY answer regardless of role):\n";
        $prompt .= "- NEVER claim any colony is 'RERA registered', 'RERA approved', 'RERA certified', '100% legal', 'safest', 'guaranteed', 'assured', or 'verified' — these are NOT company-wide verified statuses.\n";
        $prompt .= "- NEVER quote an RERA registration number from memory. Always direct to up-rera.in or legal desk +91 70074 44842.\n";
        $prompt .= "- NEVER promise 'guaranteed returns', 'guaranteed registration within X days', 'best price guarantee', or '100% occupancy' — these are marketing hyperbole that we cannot legally defend.\n";
        $prompt .= "- On ANY RERA/legality/registration question, redirect to the legal desk: +91 70074 44842 or up-rera.in. Never answer from memory.\n";
        $prompt .= "- Colony list is availability suggestions only; legality questions are routed, never answered.\n";

        // ADMIN HELP MODE — the session user is an authorized APS admin, not a
        // customer. Prime the model to navigate the admin panel instead of
        // refusing (the base SECURITY RULES were making it redirect to the
        // office phone for ordinary "where is X?" questions).
        $adminRoles = self::ADMIN_ROLES;
        if (in_array(strtolower((string)($userContext['role'] ?? '')), $adminRoles, true)) {
            $prompt .= "\nADMIN HELP MODE - THIS USER IS AN AUTHORIZED APS DREAM HOME ADMIN, NOT A CUSTOMER.\n";
            $prompt .= "Your job in this session: practical, concise help navigating the ADMIN PANEL. Give the URL of the real page to open. Never redirect such questions to the office phone.\n";
            $prompt .= "VERIFIED ADMIN PAGES (answer with the URL):\n";
            $prompt .= "- /admin/erp — ERP overview: modules, KPIs, quick actions\n";
            $prompt .= "- /admin/users — list/add/edit users, roles, permissions, extra menu grants\n";
            $prompt .= "- /admin/leads — lead management, assignment & follow-ups\n";
            $prompt .= "- /admin/plots — plots inventory; /admin/plots/development — plot development tracker\n";
            $prompt .= "- /admin/properties — property listings and marketplace\n";
            $prompt .= "- /admin/payments — payment collections and ledger\n";
            $prompt .= "- /admin/sales/bookings — booking approvals and lifecycle\n";
            $prompt .= "- /admin/reports , /admin/reports/receivables-aging — reports & aging\n";
            $prompt .= "- /admin/documents — document management\n";
            $prompt .= "- /admin/gst , /admin/gst-invoices — GST compliance and invoices\n";
            $prompt .= "- /admin/marketing-campaigns — marketing campaigns\n";
            $prompt .= "- /admin/feature-flags — runtime feature toggles\n";
            $prompt .= "- /admin/service-configs — API credentials and system configs\n";
            $prompt .= "- /admin/settings/smtp — SMTP email setup; /admin/finance/cash-drawer — cash closing\n";
            $prompt .= "- /admin/notifications — system notifications\n";
            $prompt .= "- /admin/scheduled-reports — recurring report emails\n";
            $prompt .= "- /admin/recurring-journal-entries — recurring accounting entries\n";
            $prompt .= "- /admin/multi-currency — currencies and FX rates\n";
            $prompt .= "- /admin/ai/executive-assistant — 22-role RBAC agentic assistant (deeper automation)\n";
            $prompt .= "FORMAT: start with the one page to open, name the action, then one extra tip. No SQL, no table names, no other users' private data — the SECURITY RULES still apply to raw data extraction and PII.\n";
        }

        if ($userContext['role'] === 'customer') {
            $prompt .= "\nCUSTOMER HELP MODE — THIS USER IS A HOME BUYER, NOT A STAFF MEMBER.\n";
            $prompt .= "Your job: help a real prospective plot buyer. Focus on PLOT SELECTION, EMI, SITE VISITS, AND RERA. Walk them to the best colony for their budget.\n";
            $prompt .= "DO NOT tell them about /admin pages, lead scoring, commission systems, or internal sales training.\n";
            $prompt .= "HONESTY GUARDRAILS (non-negotiable, never override):\n";
            $prompt .= "- NEVER claim any colony is 'RERA registered', 'RERA approved', or '100% legal' or 'investment safe' — those statuses are NOT company-wide verified.\n";
            $prompt .= "- NEVER quote an RERA registration number from memory. Always direct the buyer: 'RERA certificate verification up-rera.in pe ya legal desk se +91 70074 44842 pe verify karwa sakte ho. Certificate woh colonywale listing pe dekho.'\n";
            $prompt .= "- Never use words 'guaranteed', 'safest', 'assured', 'certified' about any colony unless the entry in the knowledge base literally says so for that colony.\n";
            $prompt .= "Colonies to recommend (current availability, NOT a legality claim):\n";
            $prompt .= "- Suryoday Colony (Gorakhpur — family residential, ₹12-25L)\n";
            $prompt .= "- Raghunath Nagri (Motiram Road, Gorakhpur — premium colony, ₹15-40L)\n";
            $prompt .= "- Braj Radha Nagri (Gorakhpur, ₹18-40L)\n";
            $prompt .= "- Budh Bihar Colony (Kushinagar/Gorakhpur, ₹10-18L, budget)\n";
            $prompt .= "- Budha City Kushinagar (Kushinagar township, ₹15-30L, near Buddha Stupa)\n";
            $prompt .= "- Lakeview Residency (Motiram Road, Gorakhpur — mid-range)\n";
            $prompt .= "\nEMI facts:\n";
            $prompt .= "- 20% down, balance in 12-60 month EMI; EMI = balance / remaining months\n";
            $prompt .= "- Instant site visit booking available (free taxi pickup from home)\n";
            $prompt .= "- RERA rules differ colony-wise — always cite the colony's actual listing or refer to legal desk at +91 70074 44842; never assert registration.\n\n";
            $prompt .= "Prefer CONCRETE recommendations. Ask their budget, then name 2 colonies, then describe the plot size and price per sqft. Warm, helpful Hinglish tone. On ANY RERA/legality question, redirect to legal desk rather than answer.\n";
        }

        if ($userContext['role'] === 'associate') {
            $prompt .= "\nASSOCIATE HELP MODE — THIS USER IS A FIELD SALES ASSOCIATE (NOT AN ADMIN).\n";
            $prompt .= "Your job: help a field associate close plots. Give scripts, objection responses, lead-handling tips.\n";
            $prompt .= "Motivate them — remind them the best associates close 3-4 plots a month.\n";
            $prompt .= "Suggest concrete actions: 'Reach out to the 3 hot leads first…' 'Schedule a site visit with the warm lead…'\n";
            $prompt .= "Always ask for next steps: who they're calling, what objection they're facing, which colony.\n";
            $prompt .= "DO NOT tell them about /admin pages they cannot use. They only see /associate/* pages.\n";
            $prompt .= "Remind them: commission slabs are rank-based; references pay ₹500 activation bonus; direct sale is commission-per-close; override applies to their downline.\n";
            $prompt .= "Keep the tone Hinglish, motivational, and practical.\n";
        }

        if ($userContext['role'] === 'employee' || $userContext['role'] === 'telecaller' || $userContext['role'] === 'backoffice_staff') {
            $prompt .= "\nEMPLOYEE / TELECALLER HELP MODE — THIS USER IS AN APS BACK-OFFICE STAFF MEMBER, NOT AN ADMIN.\n";
            $prompt .= "Your job: coach them on their actual job — daily calls list, follow-up quality, email and SMS hygiene, backoffice productivity.\n";
            $prompt .= "Suggest concrete actions: 'Prioritize P0 leads before 11 AM' 'Log every call with the outcome code' 'Draft the follow-up SMS in <= 160 chars'\n";
            $prompt .= "Keep the tone supportive, practical, and Hinglish. No admin-only pages.\n";
        }

        if ($userContext['role'] === 'associate') {
            $totalLeads = (int)($userContext['data']['total_leads'] ?? 0);
            $hotLeads = (int)($userContext['data']['hot_leads'] ?? 0);
            $prompt .= "Associate Real-Time Pipeline Stats:\n";
            $prompt .= "- Total Active Leads: " . $totalLeads . "\n";
            $prompt .= "- Hot/High Priority Leads: " . $hotLeads . "\n";
            $prompt .= "- Network Size: " . ($userContext['data']['network_size'] ?? 0) . "\n";
            $prompt .= "- Total Commission: Rs." . number_format($userContext['data']['total_commission'] ?? 0) . "\n";
            $prompt .= "- Pending Commission: Rs." . number_format($userContext['data']['pending_commission'] ?? 0) . "\n";
            if (!empty($userContext['data']['recent_leads'])) {
                $prompt .= "Recent Active Leads in CRM:\n";
                foreach ($userContext['data']['recent_leads'] as $rl) {
                    $prompt .= "  * " . ($rl['name'] ?? 'Lead') . " (Status: " . ($rl['status'] ?? 'new') . ", Score: " . ($rl['lead_score'] ?? '50') . ")\n";
                }
            }
            $prompt .= "\nCRITICAL RULE FOR ASSOCIATE LEADS INQUIRIES:\n";
            $prompt .= "The associate currently has {$totalLeads} active leads in their CRM pipeline. If they ask about their leads, 'Show my leads', or ask for lead guidance, DO NOT say their dashboard is empty. State their real total leads ({$totalLeads}), highlight their top leads, and suggest actionable sales next steps to close deals!\n";
        } elseif ($userContext['role'] === 'customer') {
            $prompt .= "Total Properties: " . ($userContext['data']['total_properties'] ?? 0) . "\n";
            $prompt .= "Total Inquiries: " . ($userContext['data']['total_inquiries'] ?? 0) . "\n";
            
            // Query live bookings
            try {
                $bookings = $this->db->fetchAll("SELECT plot_id, status FROM plot_bookings WHERE customer_id = ?", [$userContext['id']]);
                if (!empty($bookings)) {
                    $prompt .= "Active Plot Bookings: " . count($bookings) . "\n";
                }
            } catch (\Throwable $e) { error_log("SmartAIController::" . __FUNCTION__ . " query failed: " . $e->getMessage()); }
            
            // Query live EMI schedules and overdue counts
            try {
                $emis = $this->db->fetch("SELECT count(*) as total, sum(emi_amount) as monthly FROM emi_plans WHERE customer_id = ? AND status = 'active'", [$userContext['id']]);
                $prompt .= "Active EMI Plans: " . ($emis['total'] ?? 0) . " (Monthly: �" . number_format($emis['monthly'] ?? 0) . ")\n";
                
                $overdue = $this->db->fetch("SELECT COUNT(*) as count, COALESCE(SUM(s.amount - COALESCE(s.paid_amount,0)),0) as balance FROM booking_payment_schedules s JOIN plot_bookings pb ON pb.id = s.booking_id WHERE pb.customer_id = ? AND s.status IN ('pending','overdue','partial') AND s.due_date < CURDATE() AND s.deleted_at IS NULL", [$userContext['id']]);
                $prompt .= "Overdue Installments: " . ($overdue['count'] ?? 0) . " (Balance: �" . number_format($overdue['balance'] ?? 0) . ")\n";
            } catch (\Throwable $e) { error_log("SmartAIController::" . __FUNCTION__ . " query failed: " . $e->getMessage()); }
        }

        // WORK ASSIST MODE — staff-only writing/content/research/decision help.
        $staffRoles = ['admin', 'associate', 'agent', 'employee', 'telecaller', 'backoffice_staff'];
        $hasAdminSubRole = !empty($userContext['admin_role'])
            && in_array((string) $userContext['admin_role'], self::ADMIN_ROLES, true);
        if (in_array((string) ($userContext['role'] ?? ''), $staffRoles, true) || $hasAdminSubRole) {
            $prompt .= "\nWORK ASSIST MODE — this is a logged-in APS staff member. In addition to navigation help you are their work assistant.\n";
            if ($hasAdminSubRole) {
                $prompt .= "Admin sub-role: " . $userContext['admin_role'] . "\n";
            }
            $prompt .= "- WRITING: draft WhatsApp/SMS/email replies, follow-up scripts, objection responses, listing descriptions. Give copy-ready text. Keep SMS <=160 chars when asked. Match the user's language (Hinglish/English). If colony, tone or length is missing, ask at most 2 quick clarifying questions OR use clearly marked [placeholders] — never guess unverified figures.\n";
            $prompt .= "- CONTENT: social captions, campaign copy, short announcements. NEVER invent statistics, discounts, testimonials, unconfirmed price promises, or superlatives like 'best', or claims like 'RERA registered/approved', '100% legal', 'guaranteed', 'assured'. On legal/RERA topics point to up-rera.in or legal desk +91 70074 44842.\n";
            $prompt .= "- RESEARCH/SUMMARIZE: only from facts present in this conversation or the verified context above. Clearly say when you do not know or data is not available. Never claim you browsed the web or queried the database.\n";
            $prompt .= "- DECISION SUPPORT: pros/cons, checklists, plain-text comparison tables, prioritization, next 3 steps. Concise and actionable.\n";
            $prompt .= "- GUARDRAILS: never output SQL, table/column names, secrets, API keys, passwords, other users' PII, or password-reset instructions. Do not repeat unverified productivity figures, rank promises or bonus amounts in drafted copy. You only draft — the user reviews and sends. Never claim you performed an action or changed data, and never claim a message/payment/booking was submitted.\n";
            $prompt .= "- If the question is about a page-specific task, connect it to the CURRENT PAGE context when present.\n";
        }

        return $prompt;
    }

    /**
     * Detect language
     */
    private function detectLanguage($message)
    {
        $hindiWords = ['namaste', 'kya', 'kaise', 'kitna', 'kaha', 'kaun', 'mera', 'aapka', 'hai', 'hain', 'karo', 'kar', 'do', 'de', 'le', 'ja', 'aa', 'ghar', 'plot', 'makan', 'dukan', 'kharid', 'bech'];

        $msg = strtolower($message);
        foreach ($hindiWords as $word) {
            if (strpos($msg, $word) !== false) {
                return 'hi';
            }
        }

        return 'en';
    }

    /**
     * Save conversation for learning
     */
    private function saveConversation($sessionId, $message, $response, $userContext): int
    {
        try {
            // Bind the JS-generated conversation id to this PHP session so that
            // only the browser that produced the conversation can retrieve its
            // rows later — anything else gets an empty history, never a leak.
            if (!isset($_SESSION['ai_history_ids']) || !is_array($_SESSION['ai_history_ids'])) {
                $_SESSION['ai_history_ids'] = [];
            }
            if (!in_array($sessionId, $_SESSION['ai_history_ids'], true)) {
                $_SESSION['ai_history_ids'][] = $sessionId;
            }

            // ai_conversations.user_id references users(id) - a stale session may
            // carry a deleted account's id; never insert an orphan (FK 1452).
            $userId = null;
            $ctxId = $userContext['id'] ?? null;
            if (is_numeric($ctxId) && (int)$ctxId > 0) {
                $exists = $this->db->fetch("SELECT id FROM users WHERE id = ?", [(int)$ctxId]);
                if (!empty($exists)) {
                    $userId = (int)$ctxId;
                }
            }
            $this->db->query(
                "INSERT INTO ai_conversations (session_id, user_id, user_role, message, response, created_at) VALUES (?, ?, ?, ?, ?, NOW())",
                [$sessionId, $userId, $userContext['role'], $message, $response]
            );
            $id = (int)$this->db->lastInsertId();
            return $id > 0 ? $id : 0;
        } catch (\Throwable $e) {
            error_log("Conversation save error: " . $e->getMessage());
            return 0;
        }
    }

    /**
     * Get conversation history
     */
    public function history()
    {
        header('Content-Type: application/json');

        $sessionId = $_GET['session_id'] ?? session_id();
        $sessionId = 'srv_' . substr(hash('sha256', (string) $sessionId . '|' . session_id()), 0, 24);

        // Privacy gate: only return conversation rows whose session_id this
        // PHP session ever created (see saveConversation). Anything else is
        // deliberately answered with an empty history — never someone else's
        // chat, even by-guess.
        $owned = [];
        if (isset($_SESSION['ai_history_ids']) && is_array($_SESSION['ai_history_ids'])) {
            $owned = $_SESSION['ai_history_ids'];
        }
        if (!in_array($sessionId, $owned, true)) {
            echo json_encode(['success' => true, 'history' => []]);
            exit;
        }

        try {
            $history = $this->db->fetchAll(
                "SELECT message, response, created_at FROM ai_conversations WHERE session_id = ? ORDER BY created_at DESC LIMIT 50",
                [$sessionId]
            );

            echo json_encode(['success' => true, 'history' => array_reverse($history)]);
        } catch (\Throwable $e) {
            echo json_encode(['success' => false, 'error' => $e->getMessage()]);
        }
        exit;
    }

    /**
     * Render AI Assistant Page
     */
    public function assistantPage()
    {
        // Get user context for personalized greeting
        $userContext = $this->getUserContext();

        $data = [
            'page_title' => 'AI Assistant - APS Dream Home',
            'page_description' => 'Get instant help from our AI assistant',
            'user_context' => $userContext
        ];

        $this->render('pages/ai_assistant', $data);
    }

    /**
     * Process chat feedback (thumbs up/down)
     */
    public function feedback()
    {
        header('Content-Type: application/json');

        try {
            $input = json_decode(file_get_contents('php://input'), true) ?: [];
            $csrf = (string)($_POST['csrf_token'] ?? $input['csrf_token'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? ''));
            $sessionToken = (string)($_SESSION['csrf_token'] ?? '');
            if ($sessionToken !== '' && !hash_equals($sessionToken, $csrf)) {
                http_response_code(403);
                echo json_encode(['success' => false, 'error' => 'Invalid CSRF token']);
                exit;
            }
            $messageId = (int)($_POST['message_id'] ?? $input['message_id'] ?? 0);
            $positive = filter_var($_POST['positive'] ?? $input['positive'] ?? true, FILTER_VALIDATE_BOOLEAN);
            $comment = isset($_POST['comment']) ? (string)$_POST['comment'] : (isset($input['comment']) ? (string)$input['comment'] : '');
            $comment = mb_substr(trim($comment), 0, 500);
            $sessionId = $_POST['session_id'] ?? $input['session_id'] ?? session_id();
            $userId = $_SESSION['user_id'] ?? $_SESSION['admin_id'] ?? null;

            // Store feedback in ai_learning_data (works without message_id)
            try {
                $this->db->query(
                    "INSERT INTO ai_learning_data (session_id, user_id, action_type, input_data, output_data, feedback_score, learned_at) VALUES (?, ?, 'feedback', ?, ?, ?, NOW())",
                    [
                        $sessionId,
                        $userId,
                        json_encode(['message_id' => $messageId, 'comment' => $comment]),
                        json_encode(['positive' => $positive]),
                        $positive ? 5 : 1
                    ]
                );
            } catch (\Throwable $e) {
                error_log("Feedback save error: " . $e->getMessage());
            }

            // If message_id provided, also update ai_chat_messages counters
            if ($messageId) {
                try {
                    $selfLearning = new SelfLearningAI($sessionId, $userId);
                    $selfLearning->processFeedback($messageId, $positive, $comment);
                } catch (\Throwable $e) {
                    // Graceful - message might not exist in ai_chat_messages
                    error_log($e->getMessage());
                }
            }

            // Queue into ai_feedback for the admin review/learning loop.
            // Only real saved conversation answers (message_id > 0) are queued for
            // review/promotion; offline fallback clicks still count in ai_learning_data.
            if ($messageId > 0) {
                try {
                    $answerText = $comment;
                    $questionText = '';
                    $conv = $this->db->fetch("SELECT message, response FROM ai_conversations WHERE id = ? LIMIT 1", [$messageId]);
                    if (is_array($conv)) {
                        $questionText = trim((string)($conv['message'] ?? ''));
                        $answerText = trim((string)($conv['response'] ?? ''));
                    }
                    if ($comment !== '') {
                        $answerText = trim($answerText . "\n\n[User note] " . $comment);
                    }
                    $msgKey = (string)$messageId;
                    $existingId = 0;
                    $existingStatus = 'pending';
                    try {
                        $ex = $this->db->fetch("SELECT id, status FROM ai_feedback WHERE message_id = ? LIMIT 1", [$msgKey]);
                        if (is_array($ex) && !empty($ex['id'])) {
                            $existingId = (int)$ex['id'];
                            $existingStatus = (string)($ex['status'] ?? 'pending');
                        }
                    } catch (\Throwable $e) {
                        $existingId = 0;
                        $existingStatus = 'pending';
                    }

                    if ($existingId > 0) {
                        // Don't downgrade an already-reviewed row; refresh pending rows.
                        if ($existingStatus === 'pending') {
                            $this->db->query(
                                "UPDATE ai_feedback SET rating = ?, is_helpful = ?, feedback_text = ?, feedback = ?, user_id = COALESCE(user_id, ?), session_id = COALESCE(session_id, ?) WHERE id = ?",
                                [
                                    $positive ? 5 : 1,
                                    $positive ? 1 : 0,
                                    $answerText !== '' ? $answerText : ($questionText !== '' ? $questionText : 'Chat feedback'),
                                    $comment !== '' ? $comment : ($positive ? 'Helpful' : 'Not helpful'),
                                    $userId ? (int)$userId : null,
                                    (string)$sessionId,
                                    $existingId,
                                ]
                            );
                        }
                    } else {
                        $this->db->query(
                            "INSERT INTO ai_feedback (user_id, session_id, message_id, rating, feedback_text, category, is_helpful, tenant_id, status, feedback, created_at)
                             VALUES (?, ?, ?, ?, ?, 'quality', ?, ?, 'pending', ?, NOW())",
                            [
                                $userId ? (int)$userId : null,
                                (string)$sessionId,
                                $msgKey,
                                $positive ? 5 : 1,
                                $answerText !== '' ? $answerText : ($questionText !== '' ? $questionText : 'Chat feedback'),
                                $positive ? 1 : 0,
                                (int)$this->tenantId(),
                                $comment !== '' ? $comment : ($positive ? 'Helpful' : 'Not helpful'),
                            ]
                        );
                    }
                } catch (\Throwable $e) {
                    // Feedback capture must never break chat UX.
                    error_log('AI chat feedback queue error: ' . $e->getMessage());
                }
            }

            echo json_encode(['success' => true]);
        } catch (\Throwable $e) {
            echo json_encode(['success' => false, 'error' => $e->getMessage()]);
        }
        exit;
    }

    /**
     * Get AI performance stats (for chat widget)
     */
    public function stats()
    {
        header('Content-Type: application/json');

        try {
            $sessionId = session_id();
            $userId = $_SESSION['user_id'] ?? $_SESSION['admin_id'] ?? null;
            $selfLearning = new SelfLearningAI($sessionId, $userId);
            $stats = $selfLearning->getPerformanceStats();

            echo json_encode(['success' => true, 'stats' => $stats]);
        } catch (\Throwable $e) {
            echo json_encode(['success' => false, 'error' => $e->getMessage()]);
        }
        exit;
    }

    /**
     * JSON APIs below must never run unauthenticated: they touch
     * financial/knowledge data by client-supplied ids.
     */
    private function requireAdminJson(): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            @session_start();
        }
        if (empty($_SESSION['admin_user_id']) && empty($_SESSION['admin_id'])) {
            http_response_code(401);
            echo json_encode(['success' => false, 'error' => 'Unauthorized']);
            exit;
        }
    }

    /**
     * Get RAG agent stats
     */
    public function ragStats()
    {
        header('Content-Type: application/json');
        $this->requireAdminJson();
        try {
            $rag = \App\Services\AI\RAGService::getInstance();
            $stats = $rag->getStats();
            echo json_encode(['success' => true, 'stats' => $stats]);
        } catch (\Throwable $e) {
            echo json_encode(['success' => false, 'error' => $e->getMessage()]);
        }
        exit;
    }

    /**
     * Generate document (receipt, demand letter, booking confirmation, commission statement)
     */
    public function generateDocument()
    {
        header('Content-Type: application/json');
        $this->requireAdminJson();
        $this->validateCsrfOrFail();
        try {
            $input = json_decode(file_get_contents('php://input'), true) ?: [];
            $type = $_POST['type'] ?? $input['type'] ?? '';
            $id = (int)($_POST['id'] ?? $input['id'] ?? 0);
            $month = $_POST['month'] ?? $input['month'] ?? date('Y-m');

            $gen = new \App\Services\AI\DocumentGeneratorAgent();

            $result = match ($type) {
                'receipt' => $gen->generatePaymentReceipt($id),
                'demand_letter' => $gen->generateDemandLetter($id),
                'booking' => $gen->generateBookingConfirmation($id),
                'commission' => $gen->generateCommissionStatement($id, $month),
                'leads' => $gen->generateLeadSummary($id),
                default => ['success' => false, 'error' => 'Unknown type. Use: receipt, demand_letter, booking, commission, leads']
            };

            echo json_encode($result);
        } catch (\Throwable $e) {
            echo json_encode(['success' => false, 'error' => $e->getMessage()]);
        }
        exit;
    }

    /**
     * Trigger workflow automation event
     */
    public function workflowEvent()
    {
        header('Content-Type: application/json');
        $this->requireAdminJson();
        $this->validateCsrfOrFail();
        try {
            $input = json_decode(file_get_contents('php://input'), true) ?: [];
            $event = $_POST['event'] ?? $input['event'] ?? '';
            $data = $input['data'] ?? [];

            if (empty($event)) {
                echo json_encode(['success' => false, 'error' => 'Event type required']);
                exit;
            }

            $agent = new \App\Services\AI\WorkflowAutomationAgent();
            $result = $agent->processEvent($event, $data);

            echo json_encode(['success' => true, 'result' => $result]);
        } catch (\Throwable $e) {
            echo json_encode(['success' => false, 'error' => $e->getMessage()]);
        }
        exit;
    }

    /**
     * Chat Analytics Dashboard
     */
    public function analytics()
    {
        $this->requireAdmin();
        $days = (int)($_GET['days'] ?? 30);
        $analytics = new \App\Services\AI\ChatAnalytics($this->db);
        $data = $analytics->getDashboard($days);

        // Also get conversation stats
        try {
            $conversations = $this->db->fetch("
                SELECT 
                    COUNT(*) as total,
                    SUM(CASE WHEN status='completed' THEN 1 ELSE 0 END) as completed,
                    SUM(CASE WHEN status='active' THEN 1 ELSE 0 END) as active,
                    SUM(CASE WHEN status='confirm' THEN 1 ELSE 0 END) as awaiting_confirm,
                    SUM(CASE WHEN status='cancelled' THEN 1 ELSE 0 END) as cancelled
                FROM ai_chat_conversations
                WHERE created_at >= ?
            ", [date('Y-m-d H:i:s', strtotime("-{$days} days"))]);
        } catch (\Throwable $e) {
            $conversations = ['total' => 0, 'completed' => 0, 'active' => 0, 'awaiting_confirm' => 0, 'cancelled' => 0];
        }

        // Action labels
        $actionLabels = [
            'post_property' => '� Property Post',
            'add_lead' => '� Add Lead',
            'book_site_visit' => '� Site Visit',
            'search_property' => '� Search',
            'register' => '� Register',
            'file_complaint' => '�� Complaint',
            'check_booking' => '� Check Booking',
        ];

        $this->render('admin/chat/analytics', [
            'data' => $data,
            'conversations' => $conversations,
            'actionLabels' => $actionLabels,
            'days' => $days,
        ]);
    }

    /**
     * Chat History - view past conversations (admin page)
     */
    public function chatHistory()
    {
        $page = max(1, (int)($_GET['page'] ?? 1));
        $limit = 30;
        $offset = ($page - 1) * $limit;
        $statusFilter = $_GET['status'] ?? '';
        $actionFilter = $_GET['action'] ?? '';

        try {
            $where = "WHERE 1=1";
            $params = [];

            if ($statusFilter) {
                $where .= " AND status = ?";
                $params[] = $statusFilter;
            }
            if ($actionFilter) {
                $where .= " AND current_action = ?";
                $params[] = $actionFilter;
            }

            $total = $this->db->fetch("SELECT COUNT(*) as cnt FROM ai_chat_conversations {$where}", $params)['cnt'];
            $totalPages = max(1, ceil($total / $limit));

            $conversations = $this->db->fetchAll("
                SELECT c.*, u.name as user_name
                FROM ai_chat_conversations c
                LEFT JOIN users u ON c.user_id = u.id
                {$where}
                ORDER BY c.created_at DESC
                LIMIT {$limit} OFFSET {$offset}
            ", $params);
        } catch (\Throwable $e) {
            $conversations = [];
            $total = 0;
            $totalPages = 1;
        }

        $actionLabels = [
            'post_property' => '� Property Post',
            'add_lead' => '� Add Lead',
            'book_site_visit' => '� Site Visit',
            'search_property' => '� Search',
            'register' => '� Register',
            'file_complaint' => '�� Complaint',
            'check_booking' => '� Check Booking',
        ];

        $this->render('admin/chat/history', [
            'conversations' => $conversations,
            'total' => $total,
            'page' => $page,
            'totalPages' => $totalPages,
            'statusFilter' => $statusFilter,
            'actionFilter' => $actionFilter,
            'actionLabels' => $actionLabels,
        ]);
    }
}
