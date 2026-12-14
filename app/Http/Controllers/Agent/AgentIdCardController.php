<?php
namespace App\Http\Controllers\Agent;

use App\Http\Controllers\BaseController;

class AgentIdCardController extends BaseController
{
    protected $db;
    protected $userId;

    public function __construct()
    {
        parent::__construct();
        $this->db = \App\Core\Database\Database::getInstance();
        $this->layout = 'layouts/agent';
        $this->userId = (int)($_SESSION['user_id'] ?? 0);
    }

    public function index()
    {
        if ($this->userId <= 0) {
            $this->redirect('/agent/login');
            return;
        }
        $user = $this->db->fetchOne("SELECT id, name, email, phone, role, referral_code, created_at FROM users WHERE id = ? AND role = 'agent'", [$this->userId]);
        if (!$user) {
            $this->redirect('/agent/login');
            return;
        }
        // Honest ID card (mirrors mobile getAssociateIdCard): only a real
        // stored referral code (users, else mlm_profiles) is shown, and
        // the rank label is the stored mlm_profiles.current_level string.
        // Previously a code-less agent was issued an INVENTED 'AGT'+id
        // code and a Gold/Silver badge from an arbitrary agent count.
        $profile = null;
        try {
            $profile = $this->db->fetchOne("SELECT referral_code, current_level FROM mlm_profiles WHERE user_id = ? LIMIT 1", [$this->userId]);
        } catch (\Throwable $e) {
            error_log('[AgentIdCard] profile lookup failed: ' . $e->getMessage());
        }
        $profileRow = is_array($profile) ? $profile : [];
        $referralCode = !empty($user['referral_code']) ? (string)$user['referral_code']
            : (!empty($profileRow['referral_code']) ? (string)$profileRow['referral_code'] : null);
        $currentLevel = !empty($profileRow['current_level']) ? (string)$profileRow['current_level'] : null;
        $rankBadge = ['label' => $currentLevel, 'class' => 'bg-warning text-dark'];
        $qrCodeUrl = $referralCode !== null
            ? 'https://api.qrserver.com/v1/create-qr-code/?size=120x120&data=' . urlencode($referralCode)
            : '';
        return $this->render('agent/id_card', [
            'page_title' => 'My ID Card',
            'user' => $user,
            'rankBadge' => $rankBadge,
            'referralCode' => $referralCode,
            'qrCodeUrl' => $qrCodeUrl,
        ]);
    }
}
