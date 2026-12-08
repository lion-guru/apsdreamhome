<?php

namespace App\Http\Controllers\Associate;

use App\Core\Middleware\TenantContext;
use App\Http\Controllers\BaseController;
use App\Traits\TenantAwareTrait;

/**
 * SocialPostsController (associate) — company social posts to share
 * (Round-4 verify B).
 *
 * Read-only: lists scheduled/published posts from the marketing desk's
 * content queue so an associate can copy a caption and share it on their
 * own channels. Posting stays with the admin desk/Promo AI — associates
 * never post on the company pages from here. Zero writes.
 */
class SocialPostsController extends BaseController
{
    use TenantAwareTrait;

    private function requireAuth()
    {
        @session_start();
        if (empty($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'associate') {
            $_SESSION['error'] = 'Please login as an associate to access this page';
            $this->redirect('/associate/login');
        }
    }

    public function index()
    {
        $this->requireAuth();
        $tid = (int) TenantContext::getId();
        $tidSql = $tid > 1 ? ' AND tenant_id = ?' : '';
        $params = $tid > 1 ? [$tid] : [];

        $rows = [];
        try {
            $rows = $this->db->fetchAll(
                "SELECT id, platform, post_content, image_url, post_url, scheduled_date, status, created_at
                 FROM social_media_posts
                 WHERE status IN ('scheduled', 'published'){$tidSql}
                 ORDER BY scheduled_date DESC, created_at DESC
                 LIMIT 50",
                $params
            ) ?: [];
        } catch (\Throwable $e) {
            error_log('Associate SocialPostsController::index: ' . $e->getMessage());
        }

        $this->render('associate/social_posts', [
            'page_title' => 'Company Social Posts - Associate Portal',
            'rows' => $rows,
        ], 'layouts/associate');
    }
}
