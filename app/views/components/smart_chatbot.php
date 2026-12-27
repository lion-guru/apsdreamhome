<?php

/**
 * Smart AI Chatbot Widget
 * Floating chat interface with RBAC awareness
 */
if (session_status() === PHP_SESSION_NONE) @session_start();

// Detect user context for personalized greeting
$isLoggedIn = false;
$userName = 'Guest';
$userRole = 'guest';

$sessionRole = $_SESSION['role'] ?? '';
if (isset($_SESSION['admin_id']) || isset($_SESSION['admin_user_id']) || in_array($sessionRole, ['admin', 'super_admin'], true)) {
    $isLoggedIn = true;
    $userName = $_SESSION['admin_name'] ?? $_SESSION['user_name'] ?? 'Admin';
    $userRole = 'admin';
    $adminRole = $_SESSION['admin_role'] ?? 'admin';
} elseif (isset($_SESSION['associate_id']) || $sessionRole === 'associate') {
    $isLoggedIn = true;
    $userName = $_SESSION['associate_name'] ?? $_SESSION['user_name'] ?? 'Associate';
    $userRole = 'associate';
} elseif (isset($_SESSION['agent_id']) || $sessionRole === 'agent') {
    $isLoggedIn = true;
    $userName = $_SESSION['agent_name'] ?? $_SESSION['user_name'] ?? 'Agent';
    $userRole = 'agent';
} elseif (isset($_SESSION['employee_id']) || in_array($sessionRole, ['employee', 'telecaller'], true)) {
    $isLoggedIn = true;
    $userName = $_SESSION['employee_name'] ?? $_SESSION['user_name'] ?? 'Team Member';
    $userRole = 'employee';
} elseif (isset($_SESSION['user_id'])) {
    $isLoggedIn = true;
    $userName = $_SESSION['user_name'] ?? 'Customer';
    $userRole = 'customer';
}

// Canonical screen label from the static allowlist only; the raw
// REQUEST_URI is never rendered. Role gate uses the same server session.
$widgetPage = null;
try {
    $widgetAdminSubRole = $_SESSION['admin_role'] ?? null;
    $widgetAdminValid = is_string($widgetAdminSubRole)
        && in_array(strtolower(trim($widgetAdminSubRole)), \App\Http\Controllers\BaseController::ADMIN_ROLES, true);
    // Mirror SmartAIController::getUserContext() so a partial/stale session
    // never gets an admin chip/prompts that the API itself would reject.
    $widgetPageRole = (isset($_SESSION['admin_user_id']) || (isset($_SESSION['admin_id']) && $widgetAdminValid))
        ? 'admin'
        : $userRole;
    $widgetPage = \App\Services\AI\AssistantPageContext::resolve(
        $_SERVER['REQUEST_URI'] ?? null,
        $widgetPageRole,
        $widgetAdminValid ? strtolower(trim($widgetAdminSubRole)) : null
    );
} catch (\Throwable $e) {
    $widgetPage = null;
}
?>

<!-- Smart AI Chatbot Widget -->
<div id="aps-chatbot-widget" class="chatbot-widget">
    <!-- Chat Button -->
    <button id="chatbot-toggle" class="chatbot-toggle" onclick="toggleChatbot()">
        <i class="fas fa-robot"></i>
        <span class="chatbot-label"><?= __('component_aps_ai_label', 'APS AI') ?></span>
    </button>

    <!-- Chat Window -->
    <div id="chatbot-window" class="chatbot-window">
        <!-- Header -->
        <div class="chatbot-header">
            <div class="chatbot-avatar">
                <i class="fas fa-robot"></i>
            </div>
            <div class="chatbot-info">
                <h2 class="fs-6 mb-0"><?= __('component_aps_ai_assistant', 'APS AI Assistant') ?></h2>
                <span class="status"><i class="fas fa-circle"></i> <?= __('component_online', 'Online') ?></span>
                <?php if (!empty($widgetPage)): ?>
                <span class="chatbot-page-chip" title="<?= htmlspecialchars(__('component_current_screen', 'Current screen')) ?>"><?= htmlspecialchars($widgetPage['label']) ?></span>
                <?php endif; ?>
            </div>
            <div class="chatbot-actions">
                <?php if ($userRole === 'admin'): ?>
                <a href="<?= defined('BASE_URL') ? BASE_URL : '' ?>/admin/ai/executive-assistant" target="_blank" title="<?= htmlspecialchars(__('component_powerful_help', 'Powerful Help (RBAC)')) ?>" style="color:inherit;text-decoration:none;margin-right:6px;"><i class="fas fa-bolt"></i></a>
                <?php endif; ?>
                <button onclick="clearChat()" title="<?= htmlspecialchars(__('component_clear_chat', 'Clear Chat')) ?>"><i class="fas fa-trash"></i></button>
                <button onclick="toggleChatbot()" title="<?= htmlspecialchars(__('component_close', 'Close')) ?>"><i class="fas fa-times"></i></button>
            </div>
        </div>

        <!-- Messages Area -->
        <div id="chatbot-messages" class="chatbot-messages">
            <!-- Welcome Message -->
            <div class="message bot-message">
                <div class="message-avatar">
                    <i class="fas fa-robot"></i>
                </div>
                <div class="message-content">
                    <p>👍 Namaste <?php echo htmlspecialchars($userName ?? ''); ?>! <br><br>
                        <?php if ($userRole === 'admin' || $userRole === 'super_admin'): ?>
                        Main APS AI hoon, aapka admin panel assistant! 🛠️<br><br>
                        💬 Aap mujhse pooch sakte hain:<br>
                        💬 Admin panel navigation (ERP / Users / Reports)<br>
                        💬 Kaun sa page kahan hai (payments, GST, leads)<br>
                        💬 Reports &amp; analytics kahan milega<br>
                        💬 Feature flags / service configs<br><br>
                        Kya main aapki madad kar sakta hoon? 😊</p>
                        <?php elseif ($userRole === 'associate'): ?>
                        Main APS AI hoon, aapka associate business partner! 🤝<br><br>
                        💬 Aap mujhse pooch sakte hain:<br>
                        💬 Show my leads &amp; hot prospects<br>
                        💬 My commissions &amp; payouts info<br>
                        💬 Colony plots &amp; pricing details<br>
                        💬 Sunday free site visit booking<br><br>
                        Kya main aapki madad kar sakta hoon? 😊</p>
                        <?php elseif ($userRole === 'employee'): ?>
                        Main APS AI hoon, aapka productivity coach! 📌<br><br>
                        💬 Aap mujhse pooch sakte hain:<br>
                        💬 My priority tasks today<br>
                        💬 Attendance &amp; leave<br>
                        💬 Call follow-up scripts<br>
                        💬 Reports &amp; escalation<br><br>
                        Kya main aapki madad kar sakta hoon? 😊</p>
                        <?php else: ?>
                        Main APS AI hoon, aapka smart real estate assistant! 🏠<br><br>
                        💬 Aap mujhse pooch sakte hain:<br>
                        💬 Property buy/sell/rent<br>
                        💬 Prices &amp; locations<br>
                        💬 Home loan info<br>
                        💬 Project details<br><br>
                        Kya main aapki madad kar sakta hoon? 😊</p>
                        <?php endif; ?>
                    <span class="message-time"><?php echo date('h:i A'); ?></span>
                </div>
            </div>
        </div>

        <!-- Page-aware quick prompts (canonical static tips only; no raw path) -->
        <?php if (!empty($widgetPage['tips'])): ?>
        <div class="chatbot-page-prompts">
            <span class="chatbot-page-prompts-label"><i class="fas fa-bolt me-1"></i> <?= htmlspecialchars($widgetPage['label']) ?> par:</span>
            <?php foreach (array_slice($widgetPage['tips'], 0, 2) as $pageTip): ?>
                <button type="button" onclick="sendQuickMessage(<?= htmlspecialchars(json_encode($pageTip, JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8') ?>)"><?= htmlspecialchars($pageTip) ?></button>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>

        <!-- Quick Suggestions (RBAC-aware) -->
        <div class="chatbot-suggestions">
            <?php if ($userRole === 'admin' || $userRole === 'super_admin'): ?>
                <button onclick="sendQuickMessage('Show me admin dashboard overview')">Dashboard</button>
                <button onclick="sendQuickMessage('How to manage users?')">Users</button>
                <button onclick="sendQuickMessage('Show reports and analytics')">Reports</button>
                <button onclick="window.open('<?= defined('BASE_URL') ? BASE_URL : '' ?>/admin/ai/executive-assistant','_blank')">Powerful Help</button>
            <?php elseif ($userRole === 'associate'): ?>
                <button onclick="sendQuickMessage('Show my leads')">My Leads</button>
                <button onclick="sendQuickMessage('Show my commissions')">Commissions</button>
                <button onclick="sendQuickMessage('Add new lead')">Add Lead</button>
                <button onclick="window.open('<?= defined('BASE_URL') ? BASE_URL : '' ?>/associate/id-card','_blank')">ID Card</button>
            <?php elseif ($userRole === 'agent'): ?>
                <button onclick="sendQuickMessage('Show my bookings')">Bookings</button>
                <button onclick="sendQuickMessage('Show my leads')">Leads</button>
                <button onclick="sendQuickMessage('Property prices?')">Pricing</button>
            <?php elseif ($userRole === 'employee'): ?>
                <button onclick="sendQuickMessage('My priority tasks today')">My Tasks</button>
                <button onclick="sendQuickMessage('Which page for leave request?')">Leave</button>
                <button onclick="sendQuickMessage('Show me my attendance')">Attendance</button>
                <button onclick="sendQuickMessage('Help me write a call follow-up SMS')">Follow-up</button>
            <?php elseif ($userRole === 'customer'): ?>
                <button onclick="sendQuickMessage('My bookings')">My Bookings</button>
                <button onclick="sendQuickMessage('Pay EMI')">Pay EMI</button>
                <button onclick="sendQuickMessage('My documents')">Documents</button>
            <?php else: ?>
                <button onclick="sendQuickMessage('Plot kharidna hai')">Buy Plot</button>
                <button onclick="sendQuickMessage('Property bechni hai')">Sell Property</button>
                <button onclick="sendQuickMessage('Price kya hai?')">Pricing</button>
                <button onclick="sendQuickMessage('Home loan chahiye')">Home Loan</button>
            <?php endif; ?>
        </div>

        <!-- Input Area -->
        <div class="chatbot-input-area">
            <input aria-label="Chatbot input" type="text"
                id="chatbot-input"
                placeholder="<?= htmlspecialchars(__('component_type_message_hindi_english', 'Type message in Hindi or English...')) ?>"
                onkeypress="handleKeyPress(event)"
                autocomplete="off">
            <button onclick="sendMessage()" class="send-btn" aria-label="Send"><i class="fas fa-paper-plane"></i></button>
        </div>
    </div>
</div>

<style>
    /* Chatbot Widget Styles */
    .chatbot-widget {
        position: fixed;
        bottom: 20px;
        right: 20px;
        z-index: 9999;
        font-family: 'Segoe UI', system-ui, sans-serif;
    }

    /* D-052: fixed widget overlaps last-row actions at bottom-right; give
       admin main scrollable clearance so actions can scroll above it. */
    #aps-main-content {
        padding-bottom: 110px;
    }

    .chatbot-toggle {
        background: linear-gradient(135deg, #0d9488 0%, #0f766e 100%);
        color: white;
        border: none;
        border-radius: 50px;
        padding: 15px 25px;
        font-size: 16px;
        cursor: pointer;
        box-shadow: 0 4px 15px rgba(102, 126, 234, 0.4);
        transition: all 0.3s ease;
        display: flex;
        align-items: center;
        gap: 10px;
    }

    .chatbot-toggle:hover {
        transform: translateY(-3px);
        box-shadow: 0 6px 20px rgba(102, 126, 234, 0.5);
    }

    .chatbot-toggle i {
        font-size: 20px;
    }

    .chatbot-window {
        position: absolute;
        bottom: 70px;
        right: 0;
        width: 380px;
        height: 550px;
        background: white;
        border-radius: 20px;
        box-shadow: 0 10px 40px rgba(0, 0, 0, 0.2);
        display: none;
        flex-direction: column;
        overflow: hidden;
        animation: slideUp 0.3s ease;
    }

    .chatbot-window.active {
        display: flex;
    }

    @keyframes slideUp {
        from {
            opacity: 0;
            transform: translateY(20px);
        }

        to {
            opacity: 1;
            transform: translateY(0);
        }
    }

    .chatbot-header {
        background: linear-gradient(135deg, #0d9488 0%, #0f766e 100%);
        color: white;
        padding: 15px 20px;
        display: flex;
        align-items: center;
        gap: 12px;
    }

    .chatbot-avatar {
        width: 45px;
        height: 45px;
        background: rgba(255, 255, 255, 0.2);
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 20px;
    }

    .chatbot-info {
        flex: 1;
    }

    .chatbot-info h2 {
        margin: 0;
        font-size: 16px;
        font-weight: 600;
    }

    .chatbot-info .status {
        font-size: 12px;
        opacity: 0.9;
    }

    .chatbot-info .status i {
        color: #4ade80;
        font-size: 8px;
        margin-right: 5px;
    }

    .chatbot-info .chatbot-page-chip {
        display: inline-block;
        margin-top: 4px;
        padding: 1px 7px;
        font-size: 11px;
        border-radius: 10px;
        background: rgba(255, 255, 255, 0.18);
        color: white;
        max-width: 220px;
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
    }

    .chatbot-actions {
        display: flex;
        gap: 8px;
    }

    .chatbot-actions button {
        background: rgba(255, 255, 255, 0.2);
        border: none;
        color: white;
        width: 32px;
        height: 32px;
        border-radius: 8px;
        cursor: pointer;
        transition: all 0.2s;
    }

    .chatbot-actions button:hover {
        background: rgba(255, 255, 255, 0.3);
    }

    .chatbot-messages {
        flex: 1;
        overflow-y: auto;
        padding: 20px;
        background: #f8fafc;
    }

    .message {
        display: flex;
        gap: 10px;
        margin-bottom: 15px;
        animation: fadeIn 0.3s ease;
    }

    @keyframes fadeIn {
        from {
            opacity: 0;
            transform: translateY(10px);
        }

        to {
            opacity: 1;
            transform: translateY(0);
        }
    }

    .message-avatar {
        width: 35px;
        height: 35px;
        background: linear-gradient(135deg, #0d9488 0%, #0f766e 100%);
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        color: white;
        font-size: 14px;
        flex-shrink: 0;
    }

    .user-message .message-avatar {
        background: linear-gradient(135deg, #10b981 0%, #059669 100%);
    }

    .message-content {
        background: white;
        padding: 12px 16px;
        border-radius: 16px;
        max-width: 280px;
        box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
    }

    .user-message {
        flex-direction: row-reverse;
    }

    .user-message .message-content {
        background: linear-gradient(135deg, #0d9488 0%, #0f766e 100%);
        color: white;
    }

    .message-content p {
        margin: 0;
        line-height: 1.5;
        font-size: 14px;
    }

    .message-time {
        font-size: 11px;
        color: #94a3b8;
        margin-top: 5px;
        display: block;
    }

    .user-message .message-time {
        color: rgba(255, 255, 255, 0.8);
    }

    .chatbot-page-prompts {
        padding: 8px 15px 2px;
        background: #f8fafc;
        border-top: 1px solid #e2e8f0;
        display: flex;
        flex-wrap: wrap;
        gap: 6px;
        align-items: center;
    }

    .chatbot-page-prompts-label {
        width: 100%;
        font-size: 11px;
        font-weight: 600;
        color: #0f766e;
    }

    .chatbot-page-prompts button {
        background: #f0fdfa;
        border: 1px solid #99f6e4;
        padding: 5px 10px;
        border-radius: 18px;
        font-size: 11px;
        cursor: pointer;
        color: #0f766e;
        transition: all 0.2s;
    }

    .chatbot-page-prompts button:hover {
        background: #ccfbf1;
        border-color: #5eead4;
    }

    .chatbot-suggestions {
        padding: 10px 15px;
        background: white;
        border-top: 1px solid #e2e8f0;
        display: flex;
        flex-wrap: wrap;
        gap: 8px;
    }

    .chatbot-suggestions button {
        background: #f1f5f9;
        border: 1px solid #e2e8f0;
        padding: 6px 12px;
        border-radius: 20px;
        font-size: 12px;
        cursor: pointer;
        transition: all 0.2s;
        color: #475569;
    }

    .chatbot-suggestions button:hover {
        background: #e2e8f0;
        border-color: #cbd5e1;
    }

    .chatbot-listings {
        display: flex;
        flex-direction: column;
        gap: 8px;
        margin-top: 6px;
    }

    .chatbot-listing {
        display: block;
        text-decoration: none;
        background: rgba(13, 148, 136, 0.08);
        border: 1px solid rgba(13, 148, 136, 0.25);
        border-radius: 10px;
        padding: 10px 12px;
        color: #0f766e;
        transition: all 0.2s;
    }

    .chatbot-listing:hover {
        background: rgba(13, 148, 136, 0.16);
        transform: translateY(-1px);
        box-shadow: 0 4px 12px rgba(13, 148, 136, 0.18);
    }

    .chatbot-listing .cl-colony {
        font-weight: 700;
        font-size: 14px;
        color: #0f766e;
    }

    .chatbot-listing .cl-sub {
        font-size: 12px;
        color: #475569;
        margin: 2px 0;
    }

    .chatbot-listing .cl-price {
        font-size: 13px;
        font-weight: 700;
        color: #0d9488;
    }

    .chatbot-input-area {
        padding: 15px;
        background: white;
        border-top: 1px solid #e2e8f0;
        display: flex;
        gap: 10px;
    }

    #chatbot-input {
        flex: 1;
        border: 1px solid #e2e8f0;
        border-radius: 25px;
        padding: 12px 20px;
        font-size: 14px;
        outline: none;
        transition: all 0.2s;
    }

    #chatbot-input:focus {
        border-color: #0d9488;
        box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
    }

    .send-btn {
        background: linear-gradient(135deg, #0d9488 0%, #0f766e 100%);
        color: white;
        border: none;
        width: 45px;
        height: 45px;
        border-radius: 50%;
        cursor: pointer;
        transition: all 0.2s;
        display: flex;
        align-items: center;
        justify-content: center;
    }

    .send-btn:hover {
        transform: scale(1.05);
        box-shadow: 0 4px 12px rgba(102, 126, 234, 0.3);
    }

    .typing-indicator {
        display: flex;
        gap: 5px;
        padding: 10px 15px;
        background: white;
        border-radius: 16px;
        width: fit-content;
    }

    .typing-indicator span {
        width: 8px;
        height: 8px;
        background: #0d9488;
        border-radius: 50%;
        animation: typing 1.4s infinite;
    }

    .typing-indicator span:nth-child(2) {
        animation-delay: 0.2s;
    }

    .typing-indicator span:nth-child(3) {
        animation-delay: 0.4s;
    }

    @keyframes typing {

        0%,
        60%,
        100% {
            transform: translateY(0);
        }

        30% {
            transform: translateY(-10px);
        }
    }

    /* Mobile Responsive */
    @media (max-width: 480px) {
        .chatbot-widget {
            bottom: 10px;
            right: 10px;
        }

        .chatbot-window {
            width: calc(100vw - 20px);
            height: 500px;
            right: -10px;
        }

        .chatbot-label {
            display: none;
        }
    }
</style>

<script>
    const CHAT_API_URL = '<?php echo BASE_URL; ?>/api/smart-ai/chat';
    const BASE_PATH = <?= json_encode(parse_url(BASE_URL, PHP_URL_PATH) ?: '') ?>;
    let sessionId = '<?php echo session_id(); ?>';

    function getPagePathForContext() {
        let p = window.location.pathname || '/';
        if (BASE_PATH && p.indexOf(BASE_PATH) === 0) { p = p.slice(BASE_PATH.length) || '/'; }
        return p;
    }

    function toggleChatbot() {
        const window = document.getElementById('chatbot-window');
        window.classList.toggle('active');

        if (window.classList.contains('active')) {
            document.getElementById('chatbot-input').focus();
        }
    }

    function handleKeyPress(e) {
        if (e.key === 'Enter') {
            sendMessage();
        }
    }

    function sendQuickMessage(message) {
        document.getElementById('chatbot-input').value = message;
        sendMessage();
    }

    function sendMessage() {
        const input = document.getElementById('chatbot-input');
        const message = input.value.trim();

        if (!message) return;

        // Add user message
        addMessage(message, 'user');
        input.value = '';

        // Show typing indicator
        showTyping();

        // Send to API
        fetch(CHAT_API_URL, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded'
                },
                body: `message=${encodeURIComponent(message)}&session_id=${sessionId}&role=${encodeURIComponent('<?= $userRole ?>')}&page_path=${encodeURIComponent(getPagePathForContext())}`
            })
            .then(res => res.json())
            .then(data => {
                hideTyping();
                if (data.success) {
                    addMessage(data.response, 'bot');
                    if (data.listings && data.listings.length) {
                        renderListings(data.listings);
                    }
                } else {
                    addMessage('Sorry, kuch problem ho gayi. Please try again! 📢', 'bot');
                }
            })
            .catch(err => {
                hideTyping();
                addMessage('Network error. Please check your connection! 😊', 'bot');
                console.error(err);
            });
    }

    function addMessage(text, sender) {
        const messagesDiv = document.getElementById('chatbot-messages');
        const time = new Date().toLocaleTimeString('en-US', {
            hour: '2-digit',
            minute: '2-digit'
        });

        const messageHTML = `
        <div class="message ${sender}-message">
            <div class="message-avatar">
                <i class="fas ${sender === 'bot' ? 'fa-robot' : 'fa-user'}"></i>
            </div>
            <div class="message-content">
                <p>${formatMessage(text)}</p>
                <span class="message-time">${time}</span>
            </div>
        </div>
    `;

        messagesDiv.insertAdjacentHTML('beforeend', messageHTML);
        messagesDiv.scrollTop = messagesDiv.scrollHeight;
    }

    function formatMessage(text) {
        // Escape all model/user text BEFORE adding our own safe markup.
        // Work Assist drafts may contain HTML-like characters or markdown;
        // they must render as text, never execute inside insertAdjacentHTML.
        const escaped = escapeHtml(String(text == null ? '' : text));
        // Lightweight markdown: **bold** (model replies otherwise leak raw ** markers)
        const bolded = escaped.replace(/\*\*([^*]+)\*\*/g, '<strong>$1</strong>');
        // Convert escaped http(s) URLs to links (rel=noopener for safety)
        const linked = bolded.replace(/(https?:\/\/[^\s<]+)/g, '<a href="$1" target="_blank" rel="noopener noreferrer">$1</a>');
        // Convert newlines to breaks
        return linked.replace(/\n/g, '<br>');
    }

    function showTyping() {
        const messagesDiv = document.getElementById('chatbot-messages');
        const typingHTML = `
        <div id="typing-indicator" class="message bot-message">
            <div class="message-avatar">
                <i class="fas fa-robot"></i>
            </div>
            <div class="typing-indicator">
                <span></span>
                <span></span>
                <span></span>
            </div>
        </div>
    `;
        messagesDiv.insertAdjacentHTML('beforeend', typingHTML);
        messagesDiv.scrollTop = messagesDiv.scrollHeight;
    }

    function hideTyping() {
        const typing = document.getElementById('typing-indicator');
        if (typing) typing.remove();
    }

    function renderListings(listings) {
        const messagesDiv = document.getElementById('chatbot-messages');
        const cards = listings.map(function(l) {
            const price = '₹' + Number(l.price).toLocaleString('en-IN');
            const area = Number(l.area_sqft).toLocaleString('en-IN') + ' sqft';
            const facing = l.facing ? ' 💬 ' + l.facing + ' facing' : '';
            return '<a class="chatbot-listing" href="' + escapeHtml(String(l.link || '#')) + '" target="_blank" rel="noopener noreferrer">' +
                '<div class="cl-colony">' + escapeHtml(l.colony) + '</div>' +
                '<div class="cl-sub">Plot ' + escapeHtml(String(l.plot_number)) + ' 💬 ' + area + facing + '</div>' +
                '<div class="cl-price">' + price + '</div>' +
                '</a>';
        }).join('');
        const html = '<div class="message bot-message">' +
            '<div class="message-avatar"><i class="fas fa-robot"></i></div>' +
            '<div class="message-content"><div class="chatbot-listings">' + cards + '</div></div></div>';
        messagesDiv.insertAdjacentHTML('beforeend', html);
        messagesDiv.scrollTop = messagesDiv.scrollHeight;
    }

    function escapeHtml(str) {
        return String(str).replace(/[&<>"']/g, function(m) {
            return ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[m];
        });
    }

    function clearChat() {
        const messagesDiv = document.getElementById('chatbot-messages');
        messagesDiv.innerHTML = `
        <div class="message bot-message">
            <div class="message-avatar">
                <i class="fas fa-robot"></i>
            </div>
            <div class="message-content">
                <p>👍 Chat cleared! Kya main aapki madad kar sakta hoon?</p>
                <span class="message-time">${new Date().toLocaleTimeString('en-US', { hour: '2-digit', minute: '2-digit' })}</span>
            </div>
        </div>
    `;
    }

    // Auto-open on first visit (optional)
    // setTimeout(() => toggleChatbot(), 3000);
</script>