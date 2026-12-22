<?php

namespace App\Http\Controllers\Associate;

use App\Http\Controllers\BaseController;
use App\Services\Communication\PropertyMessageThreadService;
use App\Traits\TenantAwareTrait;

/**
 * Associate-side property message inbox.
 *
 * Thin wrapper around PropertyMessageThreadService (the same engine the
 * customer portal uses) with the associate auth gate and layout.
 */
class MessageController extends BaseController
{
    use TenantAwareTrait;

    /**
     * Require associate authentication (same gate as the other associate pages).
     */
    private function requireAuth(): void
    {
        @session_start();
        if (empty($_SESSION['user_id']) || !in_array($_SESSION['role'] ?? '', ['associate', 'senior_associate', 'associate_team_lead'], true)) {
            $_SESSION['error'] = 'Please login as an associate to access this page';
            $this->redirect('/associate/login');
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function getUser(): array
    {
        try {
            $row = $this->db->fetch("SELECT * FROM users WHERE id = ? LIMIT 1", [(int)($_SESSION['user_id'] ?? 0)]);
            return $row ?: [];
        } catch (\Throwable $e) {
            error_log('AssociateMessageController::getUser: ' . $e->getMessage());
            return [];
        }
    }

    private function threadsService(): PropertyMessageThreadService
    {
        return new PropertyMessageThreadService($this->db, $this->tenantId());
    }

    /**
     * Inbox: inquiries I sent + inquiries on my listings.
     */
    public function threads()
    {
        $this->requireAuth();
        $user = $this->getUser();
        $uid = (int)($user['id'] ?? ($_SESSION['user_id'] ?? 0));

        $threads = $this->threadsService()->listThreads($uid);

        $this->render('pages/user/inquiry_threads', [
            'page_title' => 'Property Messages - Associate Portal',
            'user' => $user,
            'sent' => $threads['sent'],
            'received' => $threads['received'],
            'threads_base' => '/associate/messages',
            'list_property_url' => '/associate/add-property',
        ], 'layouts/associate');
    }

    /**
     * Single thread + reply box.
     */
    public function thread($id = null)
    {
        $this->requireAuth();
        $user = $this->getUser();
        $uid = (int)($user['id'] ?? ($_SESSION['user_id'] ?? 0));

        // The reply form posts this token back; make sure it exists.
        $this->getCsrfToken();

        $thread = $this->threadsService()->getThread((int)$id, $uid);
        if ($thread['error'] !== null) {
            $_SESSION['error'] = $thread['error'];
            $this->redirect('/associate/messages');
        }

        $this->render('pages/user/inquiry_thread_detail', [
            'page_title' => 'Conversation - Associate Portal',
            'user' => $user,
            'inquiry' => $thread['inquiry'],
            'messages' => $thread['messages'],
            'other_id' => $thread['other_id'],
            'error' => $_SESSION['error'] ?? null,
            'threads_base' => '/associate/messages',
        ], 'layouts/associate');
        unset($_SESSION['error']);
    }

    /**
     * Reply POST (CSRF-checked, thread membership enforced by the service).
     */
    public function reply($id = null)
    {
        $this->requireAuth();
        $this->validateCsrfOrFail();
        $user = $this->getUser();
        $uid = (int)($user['id'] ?? ($_SESSION['user_id'] ?? 0));

        $result = $this->threadsService()->reply((int)$id, $uid, (string)($_POST['message'] ?? ''), $user);

        if ($result['error'] !== null) {
            $_SESSION['error'] = $result['error'];
        } else {
            $_SESSION['success'] = 'Message sent.';
        }
        $this->redirect('/associate/messages/' . (int)$id);
    }
}
