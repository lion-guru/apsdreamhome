<?php

namespace App\Http\Controllers\Api;


// NOTE (S449): this file is namespaced, so a bare PDO:: resolves to
// <this-namespace>\PDO -> "Class App\...\PDO not found" fatal. The
// custom autoloader does not fall back to the global PDO class.
use PDO;
use App\Http\Controllers\BaseController;
use App\Core\Security;
use App\Traits\TenantAwareTrait;

class MobileAuthApiController extends BaseController
{
    use TenantAwareTrait;
    protected $apiAuthService;
    protected $jwtService;

    public function __construct()
    {
        parent::__construct();
        $this->apiAuthService = new \App\Services\Auth\ApiAuthService();
        $this->jwtService = new \App\Services\Auth\JWTAuthService();
    }

    protected function skipCsrfProtection(): bool
    {
        return true;
    }

    public function login()
    {
        $this->setCorsHeaders();
        $data = json_decode(file_get_contents('php://input'), true);
        
        $email = trim($data['email'] ?? '');
        $password = $data['password'] ?? '';

        if (empty($email) || empty($password)) {
            return $this->jsonError('Email and password required', 400);
        }

        $email = filter_var($email, FILTER_SANITIZE_EMAIL);
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return $this->jsonError('Invalid email format', 400);
        }

        \App\Middleware\RateLimiter::check('mobile_login', 5, 60);

        $result = $this->apiAuthService->login($email, $password, is_string($data['device_info'] ?? null) ? $data['device_info'] : null);

        if ($result['success']) {
            $payload = $result['data'] ?? $result;
            // Hydrate referral_code on the session user (users column,
            // else MLM profile) so app surfaces that read it from the
            // session snapshot agree with the profile/ID-card surfaces.
            if (is_array($payload) && isset($payload['user']) && is_array($payload['user']) && (isset($payload['user']['id']) || isset($payload['user']['userId']))) {
                $uid = (int)($payload['user']['id'] ?? $payload['user']['userId']);
                $code = trim((string)($payload['user']['referral_code'] ?? ''));
                if ($code === '') {
                    try {
                        $pdo = \App\Core\Database\Database::getInstance()->getConnection();
                        $s = $pdo->prepare("SELECT referral_code FROM users WHERE id = ? LIMIT 1");
                        $s->execute([$uid]);
                        $code = trim((string)($s->fetchColumn() ?: ''));
                        if ($code === '') {
                            $s = $pdo->prepare("SELECT referral_code FROM mlm_profiles WHERE user_id = ? LIMIT 1");
                            $s->execute([$uid]);
                            $code = trim((string)($s->fetchColumn() ?: ''));
                        }
                    } catch (\Throwable $e) {
                        error_log('[MobileAuth] referral_code hydrate failed: ' . $e->getMessage());
                    }
                }
                $payload['user']['referral_code'] = $code !== '' ? $code : null;
                $role = (string)($payload['user']['role'] ?? '');
                $curRank = (string)($payload['user']['rank'] ?? '');
                if (($curRank === '' || $curRank === 'Customer') && $role === 'associate') {
                    $payload['user']['rank'] = 'Associate';
                } elseif (($curRank === '' || $curRank === 'Customer') && $role === 'agent') {
                    $payload['user']['rank'] = 'Agent';
                }
                return $this->jsonSuccess($payload, $result['message'] ?? 'Login successful');
            }
            return $this->jsonSuccess($result['data'] ?? $result, $result['message'] ?? 'Login successful');
        } else {
            // ApiAuthService reports failures under 'message' (lockout /
            // invalid credentials / internal error) — surface it instead
            // of a generic 'Login failed' the app cannot explain.
            return $this->jsonError($result['message'] ?? $result['error'] ?? 'Login failed. Please check your credentials.', 401);
        }
    }

    /**
     * Generate a unique per-user referral code: APS<last 5 digits of user id>
     * padded, with a collision-proof retry (generated codes stay in the same
     * namespace the web uses: 'APS' + digits).
     */
    private function generateReferralCode(\PDO $pdo, int $userId): string
    {
        for ($attempt = 0; $attempt < 5; $attempt++) {
            $candidate = 'APS' . str_pad((string) $userId, 5, '0', STR_PAD_LEFT);
            // On collision, append a random digit suffix instead of looping
            // on the same candidate forever.
            if ($attempt > 0) {
                $candidate .= (string) random_int(10, 99);
            }
            $check = $pdo->prepare("SELECT COUNT(*) FROM users WHERE referral_code = ?");
            $check->execute([$candidate]);
            if ((int) $check->fetchColumn() === 0) {
                $check = $pdo->prepare("SELECT COUNT(*) FROM associate_profiles WHERE referral_code = ?");
                $check->execute([$candidate]);
                if ((int) $check->fetchColumn() === 0) {
                    return $candidate;
                }
            }
        }
        throw new \RuntimeException('Unable to generate a unique referral code');
    }

    public function register()
    {
        $this->setCorsHeaders();
        $data = json_decode(file_get_contents('php://input'), true);

        $name = \App\Core\Security::sanitize(trim($data['name'] ?? ''));
        $email = trim($data['email'] ?? '');
        $phone = preg_replace('/[^0-9+\-\s()]/', '', trim($data['phone'] ?? ''));
        $password = $data['password'] ?? '';
        // The public app offers Customer and Associate self-registration
        // (see register_page.dart role cards). The allow-list used to drop
        // 'associate' silently to 'customer', so every mobile associate signup
        // became a customer account with no MLM path.
        $role = in_array(($data['role'] ?? ''), ['customer', 'agent', 'employee', 'associate'], true) ? (string) $data['role'] : 'customer';

        if ($name === '' || $email === '' || $password === '') {
            return $this->jsonError('Name, email and password are required', 400);
        }

        $email = filter_var($email, FILTER_SANITIZE_EMAIL);
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return $this->jsonError('Invalid email format', 400);
        }

        if (strlen($password) < 6) {
            return $this->jsonError('Password must be at least 6 characters', 400);
        }

        if (!$this->tenantEnforce('add_user')) {
            return $this->jsonError($_SESSION['error'] ?? 'User limit reached for your plan', 403);
        }

        try {
            $pdo = $this->db->getConnection();

            [$tidSql, $tidParams] = $this->tenantWhere();
            $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?{$tidSql} LIMIT 1");
            $stmt->execute(array_merge([$email], $tidParams));
            if ($stmt->fetch()) {
                return $this->jsonError('Email already registered', 409);
            }

            // Referral attribution: associate/agent MUST provide a valid sponsor referral code;
            // customer/visitor falls back to the company root user (APS0001) if omitted.
            $referralParam = trim((string)($data['referral_code'] ?? $data['parent_referral_code'] ?? $data['sponsor_code'] ?? ''));
            $sponsorId = null;
            if ($referralParam !== '') {
                $sponsorStmt = $pdo->prepare("SELECT id FROM users WHERE referral_code = ? LIMIT 1");
                $sponsorStmt->execute([$referralParam]);
                $sponsorId = (int) ($sponsorStmt->fetchColumn() ?: 0) ?: null;
            }

            $pendingApproval = false;
            if (in_array($role, ['associate', 'agent'], true)) {
                if ($referralParam !== '' && $sponsorId === null) {
                    // A deliberately-entered but wrong code must never be
                    // silently re-attached to the company root — reject so
                    // the typo is fixed at signup, not discovered later.
                    return $this->jsonError('Invalid referral / sponsor code', 422);
                }
                if ($sponsorId === null) {
                    // Owner directive: associate/agent must have a sponsor.
                    // (Previously a sponsorless MLM signup was attached to
                    // the company root and activated - which let associates
                    // register without any inviter.)
                    return $this->jsonError('Associates and agents must register with a sponsor referral code', 422);
                }
            } elseif ($sponsorId === null) {
                $rootStmt = $pdo->prepare("SELECT id FROM users WHERE referral_code = 'APS0001' OR email = 'company@apsdreamhome.com' ORDER BY id ASC LIMIT 1");
                $rootStmt->execute();
                $sponsorId = (int) ($rootStmt->fetchColumn() ?: 0) ?: null;
            }

            $hash = Security::hashPassword($password);
            $cols = "name, email, phone, password, role, status, registration_status, approved_at, created_at, updated_at";
            $vals = "?, ?, ?, ?, ?, ?, ?, ?, NOW(), NOW()";
            $uParams = [$name, $email, $phone, $hash, $role, $pendingApproval ? 'inactive' : 'active', $pendingApproval ? 'pending' : 'approved', $pendingApproval ? null : date('Y-m-d H:i:s')];
            $insertExtra = $this->tenantInsertData();
            if (!empty($insertExtra)) { $cols .= ", tenant_id"; $vals .= ", ?"; $uParams[] = $insertExtra['tenant_id']; }
            $stmt = $pdo->prepare("INSERT INTO users ($cols) VALUES ($vals)");
            $stmt->execute($uParams);
            $userId = (int) $pdo->lastInsertId();

            $this->tenantTrackUsage('users');

            $ownCode = null;
            try {
                $ownCode = $this->generateReferralCode($pdo, $userId);
            } catch (\Throwable $codeError) {
                error_log('MobileAuth register: referral code generation failed: ' . $codeError->getMessage());
            }

            if ($ownCode !== null) {
                $pdo->prepare("UPDATE users SET referral_code = ?, referred_by = ? WHERE id = ?")
                    ->execute([$ownCode, $sponsorId, $userId]);
            } elseif ($sponsorId !== null) {
                $pdo->prepare("UPDATE users SET referred_by = ? WHERE id = ?")
                    ->execute([$sponsorId, $userId]);
            }

            // Associates get the MLM enrollment row the moment they sign up.
            // associate_profiles.user_id is UNIQUE; creation is idempotent.
            if ($role === 'associate') {
                try {
                    $apStmt = $pdo->prepare(
                        "INSERT INTO associate_profiles (user_id, tenant_id, level, status, referral_code, sponsor_id)
                         VALUES (?, 1, 'associate', 'active', ?, ?)
                         ON DUPLICATE KEY UPDATE referral_code = VALUES(referral_code), sponsor_id = VALUES(sponsor_id)"
                    );
                    $apStmt->execute([$userId, $ownCode, $sponsorId]);
                } catch (\Throwable $apError) {
                    error_log('MobileAuth register: associate_profiles row failed: ' . $apError->getMessage());
                }
            }

            // MLM linkage parity with web registration (UserRegistrationService):
            // mobile registrations previously created only users +
            // associate_profiles rows, so the new user was invisible to the
            // sponsor's MLM network (direct counts, team stats and genealogy
            // read mlm_referrals / mlm_network_tree / mlm_profiles). Every
            // step below is best-effort: failures log, registration succeeds.
            $linkTenantId = 1;
            try {
                $tStmt = $pdo->prepare("SELECT tenant_id FROM users WHERE id = ? LIMIT 1");
                $tStmt->execute([$userId]);
                $linkTenantId = (int)($tStmt->fetchColumn() ?: 1);
                if ($linkTenantId < 1) $linkTenantId = 1;
            } catch (\Throwable $ignored) {
            }

            $isMlmRole = in_array($role, ['associate', 'agent'], true);
            if ($isMlmRole && $ownCode !== null && $ownCode !== '') {
                try {
                    $mpExists = $pdo->prepare("SELECT id FROM mlm_profiles WHERE user_id = ? LIMIT 1");
                    $mpExists->execute([$userId]);
                    if (!$mpExists->fetchColumn()) {
                        $pdo->prepare("INSERT INTO mlm_profiles (tenant_id, user_id, referral_code, sponsor_user_id, sponsor_code, user_type, current_level, total_team_size, direct_referrals, total_commission, pending_commission, lifetime_sales, verification_status, status, created_at, updated_at) VALUES (?, ?, ?, ?, NULL, ?, 'associate', 0, 0, 0.00, 0.00, 0.00, 'pending', 'active', NOW(), NOW())")
                            ->execute([$linkTenantId, $userId, $ownCode, $sponsorId, $role]);
                    }
                } catch (\Throwable $e) {
                    error_log('MobileAuth register: mlm_profiles row failed: ' . $e->getMessage());
                }

                try {
                    $rootId = $userId;
                    $parentId = null;
                    $level = 1;
                    $position = 'left';
                    if ($sponsorId) {
                        $st = $pdo->prepare("SELECT root_id, level FROM network_tree WHERE associate_id = ? LIMIT 1");
                        $st->execute([$sponsorId]);
                        $sponsorTree = $st->fetch(PDO::FETCH_ASSOC);
                        if ($sponsorTree) {
                            $rootId = (int)$sponsorTree['root_id'];
                            $parentId = $sponsorId;
                            $level = (int)$sponsorTree['level'] + 1;
                            $lc = $pdo->prepare("SELECT COUNT(*) FROM network_tree WHERE parent_id = ? AND position = 'left'");
                            $lc->execute([$sponsorId]);
                            $leftCount = (int)$lc->fetchColumn();
                            $rc = $pdo->prepare("SELECT COUNT(*) FROM network_tree WHERE parent_id = ? AND position = 'right'");
                            $rc->execute([$sponsorId]);
                            $rightCount = (int)$rc->fetchColumn();
                            $position = $leftCount <= $rightCount ? 'left' : 'right';
                        }
                    }
                    $pdo->prepare("INSERT INTO network_tree (associate_id, root_id, parent_id, level, position, total_left_count, total_right_count, total_left_bv, total_right_bv, personal_bv, is_active, joined_at, updated_at) VALUES (?, ?, ?, ?, ?, 0, 0, 0.00, 0.00, 0.00, 1, NOW(), NOW())")
                        ->execute([$userId, $rootId, $parentId, $level, $position]);
                    $pdo->prepare("INSERT INTO mlm_network_tree (tenant_id, associate_id, sponsor_id, parent_id, level) VALUES (?, ?, ?, ?, ?)")
                        ->execute([$linkTenantId, $userId, $sponsorId, $parentId ?? 1, $level]);
                } catch (\Throwable $e) {
                    error_log('MobileAuth register: network tree row failed: ' . $e->getMessage());
                }

                try {
                    $asExists = $pdo->prepare("SELECT id FROM associates WHERE user_id = ? LIMIT 1");
                    $asExists->execute([$userId]);
                    if (!$asExists->fetchColumn()) {
                        $validType = $role === 'agent' ? 'freelancer' : 'mlm_company';
                        $pdo->prepare("INSERT INTO associates (user_id, name, email, phone, referral_code, sponsor_id, level, agent_type, agent_track, status, joining_date, created_at, updated_at) VALUES (?, ?, ?, ?, ?, ?, 'associate', ?, ?, 'active', CURDATE(), NOW(), NOW())")
                            ->execute([$userId, $name, $email, $phone, $ownCode, $sponsorId, $validType, $role === 'agent' ? 'independent' : 'mlm']);
                    }
                } catch (\Throwable $e) {
                    error_log('MobileAuth register: associates row failed: ' . $e->getMessage());
                }
            }

            // Referral linkage for every role with a resolved sponsor:
            // mlm_referrals row + sponsor counters (web parity).
            if ($sponsorId) {
                try {
                    $dupStmt = $pdo->prepare("SELECT id FROM mlm_referrals WHERE referrer_user_id = ? AND referred_user_id = ? LIMIT 1");
                    $dupStmt->execute([$sponsorId, $userId]);
                    if (!$dupStmt->fetchColumn()) {
                        $pdo->prepare("INSERT INTO mlm_referrals (referrer_user_id, referred_user_id, referral_type, channel, tenant_id, created_at) VALUES (?, ?, ?, 'direct_link', ?, NOW())")
                            ->execute([$sponsorId, $userId, $role, $linkTenantId]);
                    }
                    $pdo->prepare("UPDATE mlm_profiles SET direct_referrals = direct_referrals + 1, total_team_size = total_team_size + 1, updated_at = NOW() WHERE user_id = ?")
                        ->execute([$sponsorId]);
                    // Sponsor ko suchna — sirf jab code asal me daala gaya ho
                    // (company-root fallback par company ko spam nahi).
                    if ($referralParam !== '') {
                        try {
                            (new \App\Services\ReferralService())->notifySponsorJoined($sponsorId, $userId, $name, $role);
                        } catch (\Throwable $notifyError) {
                            error_log('MobileAuth register: sponsor join notification failed: ' . $notifyError->getMessage());
                        }
                    }
                } catch (\Throwable $e) {
                    error_log('MobileAuth register: referral linkage failed: ' . $e->getMessage());
                }
            }

            try {
                (new \App\Services\WalletService())->ensureWallet($userId);
            } catch (\Throwable $e) {
                error_log('MobileAuth register: wallet ensure failed: ' . $e->getMessage());
            }

            // Welcome email (best-effort): the member must know the account
            // exists and which ID to log in with. Passwords are NEVER emailed -
            // a forgotten password is reset from the login page.
            try {
                if (class_exists('\App\Services\Communication\EmailService')) {
                    $loginUrl = (defined('BASE_URL') ? BASE_URL : '') . '/login';
                    $safeName = htmlspecialchars((string) $name);
                    $safeEmail = htmlspecialchars((string) $email);
                    $safeCode = htmlspecialchars((string) ($ownCode ?? ''));
                    (new \App\Services\Communication\EmailService())->send(
                        $email,
                        'Your APS Dream Home account is ready',
                        '<p>Hi ' . $safeName . ',</p>'
                            . '<p>Your account has been created.</p><ul>'
                            . '<li><strong>Login ID:</strong> ' . $safeEmail . '</li>'
                            . ($safeCode !== ''
                                ? '<li><strong>Your code:</strong> ' . $safeCode . '</li>'
                                : '')
                            . '<li><strong>Password:</strong> the one you chose at signup - we never email passwords.</li></ul>'
                            . '<p>Keep this email. If you forget your password, use "Forgot password" on '
                            . '<a href="' . htmlspecialchars($loginUrl) . '">the login page</a>.</p>',
                        "Hi {$name},\nYour APS Dream Home account is ready.\nLogin ID: {$email}\n"
                            . ($ownCode ? "Your code: {$ownCode}\n" : '')
                            . "Password: the one you chose at signup (we never email passwords).\n"
                            . "Forgot your password? Use 'Forgot password' at {$loginUrl}."
                    );
                }
            } catch (\Throwable $mailError) {
                error_log('MobileAuth register: welcome email failed: ' . $mailError->getMessage());
            }

            if ($pendingApproval) {
                // Defensive fallback only (company root sponsor missing):
                // inactive pending accounts cannot log in (status gate);
                // return an explicit pending payload instead of a token.
                return $this->jsonSuccess([
                    'pending' => true,
                    'user_id' => $userId,
                    'message' => 'Account created! Admin approval pending hai — approve hone par login hoga.',
                ], 'Registration successful! Admin approval pending hai — approve hone par login hoga.');
            }

            $result = $this->apiAuthService->login($email, $password);

            if ($result['success']) {
                return $this->jsonSuccess($result['data'] ?? $result, $result['message'] ?? 'Registration successful');
            } else {
                return $this->jsonError('Registration succeeded but auto-login failed', 500);
            }
        } catch (\Throwable $e) {
            error_log('MobileAuthApiController::register failed: ' . $e->getMessage());
            return $this->jsonError('Registration failed: ' . $e->getMessage(), 500);
        }
    }

    /**
     * Verify a Google id_token via Google's tokeninfo endpoint.
     * Returns ['ok' => true, 'email' => string, 'name' => string, ...] on success,
     * or ['ok' => false, 'error' => string]. Required before any session is created.
     * No google/apiclient needed — a single HTTPS call to tokeninfo is enough here.
     */
    private static function verifyGoogleIdToken(string $idToken): array
    {
        $url = 'https://oauth2.googleapis.com/tokeninfo?id_token=' . urlencode($idToken);
        $raw = @file_get_contents($url, false, stream_context_create([
            'http' => ['timeout' => 10, 'method' => 'GET', 'header' => "User-Agent: apsdreamhome\r\n"],
        ]));
        if ($raw === false) {
            return ['ok' => false, 'error' => 'Could not reach Google to verify token'];
        }
        $ti = json_decode($raw, true);
        if (!is_array($ti)) {
            return ['ok' => false, 'error' => 'Google returned an invalid verification response'];
        }
        $email = strtolower(trim((string)($ti['email'] ?? '')));
        if ($email === '') {
            return ['ok' => false, 'error' => 'Google token carried no email'];
        }
        // Audience must match one of the known web-client IDs this app signs in with
        // (.env GOOGLE_CLIENT_ID, plus the serverClientId baked into lib/data/services/google_auth_service.dart)
        $envId = getenv('GOOGLE_CLIENT_ID') ?: '';
        $mobileServerClientId = '387997879764-rk0cvpfqcf3m6nm20n93cpc4gprht2o3.apps.googleusercontent.com';
        $aud = (string)($ti['aud'] ?? '');
        $allIn = array_values(array_filter([$envId, $mobileServerClientId]));
        if ($aud === '' || !in_array($aud, $allIn, true)) {
            return ['ok' => false, 'error' => 'Google token audience mismatch'];
        }
        $exp = (int)($ti['expires_in'] ?? 0);
        if ($exp < 0) {
            return ['ok' => false, 'error' => 'Google token already expired'];
        }
        return [
            'ok' => true,
            'email' => $email,
            'name' => (string)($ti['name'] ?? ''),
            'picture' => (string)($ti['picture'] ?? ''),
            'email_verified' => ((string)($ti['email_verified'] ?? 'false') === 'true'),
        ];
    }

    public function googleLogin()
    {
        $this->setCorsHeaders();
        $data = json_decode(file_get_contents('php://input'), true);

        $idToken = $data['id_token'] ?? '';
        $name = \App\Core\Security::sanitize(trim($data['name'] ?? ''));
        $photoUrl = filter_var($data['photo_url'] ?? '', FILTER_SANITIZE_URL);

        // Token MUST be verified with Google. Unverified tokens are forged login vectors.
        $idToken = substr(trim($idToken), 0, 2048);
        if (strlen($idToken) < 100) {
            http_response_code(401);
            echo json_encode(['success' => false, 'message' => 'Valid Google id_token required']);
            return;
        }

        // Verify with Google's tokeninfo endpoint - fixes the account-takeover hole
        // Finding an account by attacker-supplied $email alone must NOT grant a session.
        $verified = self::verifyGoogleIdToken($idToken);
        if (!$verified['ok']) {
            http_response_code(401);
            echo json_encode(['success' => false, 'message' => $verified['error']]);
            return;
        }

        $email = strtolower(trim((string)$verified['email']));
        if ($name === '') {
            $name = trim((string)($verified['name'] ?? 'Google User'));
        }

        try {
            $pdo = $this->db->getConnection();
            $tid = (int)$this->tenantId();

            $tidSql = $tid > 1 ? " AND tenant_id = ?" : "";
            $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?{$tidSql} LIMIT 1");
            $params = [$email];
            if ($tid > 1) $params[] = $tid;
            $stmt->execute($params);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$user) {
                $password = password_hash(bin2hex(random_bytes(16)), PASSWORD_DEFAULT);
                $prefix = 'CUS';
                $customerId = $prefix . date('Y') . str_pad(mt_rand(1, 9999), 4, '0', STR_PAD_LEFT);
                $newReferralCode = strtoupper(substr($name, 0, 3)) . date('ymd') . rand(100, 999);

                // Mirror the Web path exactly - users has no provider/provider_id/avatar columns.
                $phone = $data['phone'] ?? '';
                $cols = "customer_id, name, email, phone, password, referral_code, role, status, created_at, updated_at";
                $vals = "?, ?, ?, ?, ?, ?, 'customer', 'active', NOW(), NOW()";
                $uParams = [$customerId, $name, $email, $phone, $password, $newReferralCode];

                $insertExtra = $this->tenantInsertData();
                if (!empty($insertExtra)) {
                    $cols .= ", tenant_id";
                    $vals .= ", ?";
                    $uParams[] = $insertExtra['tenant_id'];
                }

                $stmt = $pdo->prepare("INSERT INTO users ($cols) VALUES ($vals)");
                $stmt->execute($uParams);
                $userId = $pdo->lastInsertId();

                $tidSql2 = $tid > 1 ? " AND tenant_id = ?" : "";
                $stmt2 = $pdo->prepare("SELECT * FROM users WHERE id = ?{$tidSql2} LIMIT 1");
                $fetchParams = [$userId];
                if ($tid > 1) $fetchParams[] = $tid;
                $stmt2->execute($fetchParams);
                $user = $stmt2->fetch(PDO::FETCH_ASSOC);

                $this->tenantTrackUsage('users');
            }

            $token = \App\Core\Security::generateRandomString(64);
            $expiresAt = date('Y-m-d H:i:s', strtotime('+30 days'));

            $tokenCols = "user_id, token, expires_at, created_at";
            $tokenVals = "?, ?, ?, NOW()";
            $tokenParams = [$user['id'], hash('sha256', $token), $expiresAt];
            if ($tid > 1) {
                $tokenCols .= ", tenant_id";
                $tokenVals .= ", ?";
                $tokenParams[] = $tid;
            }
            $stmt = $pdo->prepare("INSERT INTO api_tokens ($tokenCols) VALUES ($tokenVals)");
            $stmt->execute($tokenParams);

            // Stamp last_login_at (mirrors AuthService::updateLastLogin).
            try {
                $pdo->prepare("UPDATE users SET last_login_at = NOW() WHERE id = ?" . ($tid > 1 ? " AND tenant_id = ?" : ""))
                    ->execute($tid > 1 ? [$user['id'], $tid] : [$user['id']]);
            } catch (\Throwable $e) { /* login stamp is best-effort */ }

            try {
                $profileSql = "SELECT u.id as userId, u.name, u.email, u.phone, u.role,
                        COALESCE(u.created_at, NOW()) as createdAt,
                        COALESCE(u.updated_at, NOW()) as updatedAt,
                        COALESCE(mp.current_level, 'Customer') as rank
                 FROM users u
                 LEFT JOIN mlm_profiles mp ON u.id = mp.user_id
                 WHERE u.id = ?" . ($tid > 1 ? " AND u.tenant_id = ?" : "");
                $stmt = $pdo->prepare($profileSql);
                $profileParams = [$user['id']];
                if ($tid > 1) $profileParams[] = $tid;
                $stmt->execute($profileParams);
                $userData = $stmt->fetch(PDO::FETCH_ASSOC);
            } catch (\Throwable $e) {
                error_log('Google login profile fetch: ' . $e->getMessage());
                $userData = [
                    'userId' => $user['id'],
                    'name' => $user['name'],
                    'email' => $user['email'],
                    'phone' => $user['phone'] ?? '',
                    'role' => $user['role'],
                    'rank' => 'Customer',
                ];
            }

            $userData['avatar'] = $user['avatar'] ?? null;
            $userData['target'] = 0.0;

            return $this->jsonSuccess([
                'user' => $userData,
                'token' => $token,
            ], 'Google login successful', 200);

        } catch (\Throwable $e) {
            error_log('MobileAuthApiController::googleLogin failed: ' . $e->getMessage());
            return $this->jsonError('Google login failed: ' . $e->getMessage(), 500);
        }
    }

    public function logout()
    {
        $this->setCorsHeaders();
        $header = $_SERVER['HTTP_AUTHORIZATION'] ?? '';
        $token = str_replace('Bearer ', '', $header);

        if ($token) {
            $this->apiAuthService->logout($token);
        }

        return $this->jsonSuccess([], 'Logged out successfully');
    }

    // Air Login (OTP-based passwordless login)
    public function requestAirLoginOtp()
    {
        $this->setCorsHeaders();
        $input = json_decode(file_get_contents('php://input'), true) ?: $_POST;
        $identity = trim($input['identity'] ?? $input['email'] ?? $input['phone'] ?? '');

        if (empty($identity)) {
            http_response_code(400);
            echo json_encode(['success' => false, 'error' => 'Email or phone number is required']);
            return;
        }

        try {
            $db = \App\Core\Database\Database::getInstance();
            $tid = (int)$this->tenantId();
            $tidSql = $tid > 1 ? " AND tenant_id = ?" : "";
            $params = [$identity, $identity];
            if ($tid > 1) $params[] = $tid;

            $user = $db->fetchOne(
                "SELECT id, email, phone, name, role, status, registration_status FROM users WHERE (email = ? OR phone = ?) AND status != 'deleted'" . $tidSql . " LIMIT 1",
                $params
            );

            if (!$user) {
                http_response_code(404);
                echo json_encode(['success' => false, 'error' => 'No account found with this email or phone number']);
                return;
            }

            if (($user['status'] ?? 'active') !== 'active') {
                http_response_code(403);
                echo json_encode(['success' => false, 'error' => 'Account is ' . ($user['status'] ?? 'inactive') . '. Please contact support.']);
                return;
            }

            if (($user['registration_status'] ?? 'approved') === 'rejected') {
                http_response_code(403);
                echo json_encode(['success' => false, 'error' => 'Registration has been rejected.']);
                return;
            }

            // Send OTP via OTPService
            $otpService = new \App\Services\OTPService();
            $channel = filter_var($identity, FILTER_VALIDATE_EMAIL) ? 'email' : 'sms';
            $result = $otpService->sendOTP($identity, 'login', $channel);

            if (!$result['success']) {
                http_response_code(500);
                echo json_encode(['success' => false, 'error' => 'Failed to send OTP: ' . ($result['error'] ?? 'Unknown error')]);
                return;
            }

            echo json_encode([
                'success' => true,
                'message' => 'OTP sent successfully',
                'data' => [
                    'channel' => $channel,
                    'masked_identity' => $channel === 'email' 
                        ? preg_replace('/^(.{1}).*(@.*)$/', '$1***$2', $identity)
                        : '****' . substr($identity, -4),
                    'expires_in' => 300
                ]
            ]);
        } catch (\Throwable $e) {
            error_log('MobileAuthApiController::requestAirLoginOtp error: ' . $e->getMessage());
            http_response_code(500);
            echo json_encode(['success' => false, 'error' => 'Failed to send OTP']);
        }
    }

    public function verifyAirLoginOtp()
    {
        $this->setCorsHeaders();
        $input = json_decode(file_get_contents('php://input'), true) ?: $_POST;
        $identity = trim($input['identity'] ?? $input['email'] ?? $input['phone'] ?? '');
        $otp = trim($input['otp'] ?? '');
        $remember = !empty($input['remember']);

        if (empty($identity) || empty($otp)) {
            http_response_code(400);
            echo json_encode(['success' => false, 'error' => 'Identity and OTP are required']);
            return;
        }

        try {
            $otpService = new \App\Services\OTPService();
            $channel = filter_var($identity, FILTER_VALIDATE_EMAIL) ? 'email' : 'sms';
            $result = $otpService->verifyOTP($identity, $otp, 'login', $channel);

            if (!$result['success']) {
                http_response_code(400);
                echo json_encode(['success' => false, 'error' => $result['error'] ?? 'Invalid or expired OTP']);
                return;
            }

            // User verified - now log them in
            $db = \App\Core\Database\Database::getInstance();
            $tid = (int)$this->tenantId();
            $tidSql = $tid > 1 ? " AND tenant_id = ?" : "";
            $params = [$identity, $identity];
            if ($tid > 1) $params[] = $tid;

            // Fetch user with employee_id from employees table via LEFT JOIN
            $user = $db->fetchOne(
                "SELECT u.id, u.email, u.phone, u.name, u.role, u.status, u.customer_id, (SELECT id FROM associates WHERE user_id = u.id AND tenant_id = u.tenant_id) AS associate_id, NULL AS agent_id, NULL AS farmer_id,
                        e.id as employee_id
                 FROM users u
                 LEFT JOIN employees e ON e.user_id = u.id AND e.tenant_id = u.tenant_id
                 WHERE (u.email = ? OR u.phone = ?) AND u.status != 'deleted'" . $tidSql . " LIMIT 1",
                $params
            );

            if (!$user) {
                http_response_code(404);
                echo json_encode(['success' => false, 'error' => 'User not found']);
                return;
            }

            // Establish session (same as password login)
            session_regenerate_id(true);
            // Clear portal keys from any previous identity in this
            // session (mirrors AuthSessionTrait::establishSession()).
            foreach ([
                'admin_id', 'admin_user_id', 'admin_email', 'admin_role',
                'admin_name', 'admin_username',
                'associate_id', 'agent_id',
                'employee_id', 'employee_user_id', 'employee_role',
                'employee_needs_resolution',
                'farmer_id',
            ] as $staleKey) {
                unset($_SESSION[$staleKey]);
            }
            $_SESSION['user_id'] = (int)$user['id'];
            $_SESSION['role'] = $user['role'];
            $_SESSION['tenant_id'] = $tid;
            $_SESSION['name'] = $user['name'];
            $_SESSION['email'] = $user['email'];
            
            // Set role-specific session vars
            $role = $user['role'];
            if ($role === 'admin' || $role === 'super_admin' || $role === 'manager' || $role === 'employee' || $role === 'telecaller') {
                $_SESSION['admin_id'] = (int)$user['id'];
                $_SESSION['admin_role'] = $role;
            }
            if (isset($user['associate_id']) && $user['associate_id']) {
                $_SESSION['associate_id'] = (int)$user['associate_id'];
            }
            if (isset($user['agent_id']) && $user['agent_id']) {
                $_SESSION['agent_id'] = (int)$user['agent_id'];
            }
            if (isset($user['employee_id']) && $user['employee_id']) {
                $_SESSION['employee_id'] = (int)$user['employee_id'];        // PK of employees table
                $_SESSION['employee_user_id'] = (int)$user['id'];             // FK to users table
            }
            if (isset($user['farmer_id']) && $user['farmer_id']) {
                $_SESSION['farmer_id'] = (int)$user['farmer_id'];
            }

            // Stamp last_login_at (mirrors AuthService::updateLastLogin).
            try {
                $db->execute("UPDATE users SET last_login_at = NOW() WHERE id = ?" . ($tid > 1 ? " AND tenant_id = ?" : ""), $tid > 1 ? [(int)$user['id'], $tid] : [(int)$user['id']]);
            } catch (\Throwable $e) { /* login stamp is best-effort */ }

            // Generate JWT token for mobile
            $jwtService = new \App\Services\Auth\JWTAuthService();
            $token = $jwtService->generateToken([
                'user_id' => (int)$user['id'],
                'role' => $role,
                'tenant_id' => $tid,
                'remember' => $remember
            ]);

            // Determine redirect URL based on role
            $redirectUrl = $this->getRedirectUrlForRole($role);

            echo json_encode([
                'success' => true,
                'message' => 'Login successful',
                'data' => [
                    'user' => [
                        'id' => (int)$user['id'],
                        'name' => $user['name'],
                        'email' => $user['email'],
                        'phone' => $user['phone'],
                        'role' => $role,
                        'redirect_url' => $redirectUrl
                    ],
                    'token' => $token,
                    'expires_in' => $remember ? 2592000 : 86400
                ]
            ]);
        } catch (\Throwable $e) {
            error_log('MobileAuthApiController::verifyAirLoginOtp error: ' . $e->getMessage());
            http_response_code(500);
            echo json_encode(['success' => false, 'error' => 'OTP verification failed']);
        }
    }

    private function getRedirectUrlForRole($role)
    {
        $redirects = [
            'admin' => BASE_URL . '/admin/dashboard',
            'super_admin' => BASE_URL . '/admin/dashboard',
            'manager' => BASE_URL . '/admin/dashboard',
            'employee' => BASE_URL . '/admin/dashboard',
            'telecaller' => BASE_URL . '/employee/dashboard',
            'associate' => BASE_URL . '/associate/dashboard',
            'agent' => BASE_URL . '/agent/dashboard',
            'farmer' => BASE_URL . '/farmer/dashboard',
            'customer' => BASE_URL . '/user/dashboard',
        ];
        return $redirects[$role] ?? BASE_URL . '/user/dashboard';
    }

    public function forgotPassword()
    {
        $this->setCorsHeaders();
        try {
            $input = json_decode(file_get_contents('php://input'), true) ?: $_POST;
            $email = filter_var($input['email'] ?? '', FILTER_SANITIZE_EMAIL);
            if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                http_response_code(400);
                echo json_encode(['success' => false, 'error' => 'Valid email is required']);
                return;
            }

            $resetToken = $this->apiAuthService->sendPasswordReset($email);
            echo json_encode([
                'success' => true,
                'message' => 'Password reset instructions sent to your email',
                'reset_token' => $resetToken
            ]);
        } catch (\Throwable $e) {
            $this->handleApiError($e, 'Forgot Password API error');
        }
    }

    public function verifyOtp()
    {
        $this->setCorsHeaders();
        try {
            $input = json_decode(file_get_contents('php://input'), true) ?: $_POST;
            $email = filter_var($input['email'] ?? '', FILTER_SANITIZE_EMAIL);
            $otp = preg_replace('/[^0-9]/', '', $input['otp'] ?? '');

            if (!filter_var($email, FILTER_VALIDATE_EMAIL) || empty($otp)) {
                http_response_code(400);
                echo json_encode(['success' => false, 'error' => 'Valid email and OTP are required']);
                return;
            }

            if ($this->apiAuthService->verifyOtp($email, $otp)) {
                echo json_encode(['success' => true, 'message' => 'OTP verified successfully']);
            } else {
                http_response_code(400);
                echo json_encode(['success' => false, 'error' => 'Invalid OTP']);
            }
        } catch (\Throwable $e) {
            $this->handleApiError($e, 'Verify OTP API error');
        }
    }

    public function resendOtp()
    {
        $this->setCorsHeaders();
        try {
            $input = json_decode(file_get_contents('php://input'), true) ?: $_POST;
            $email = filter_var($input['email'] ?? '', FILTER_SANITIZE_EMAIL);

            if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                http_response_code(400);
                echo json_encode(['success' => false, 'error' => 'Valid email is required']);
                return;
            }

            $this->apiAuthService->sendOtp($email);
            echo json_encode(['success' => true, 'message' => 'OTP resent successfully']);
        } catch (\Throwable $e) {
            $this->handleApiError($e, 'Resend OTP API error');
        }
    }

    public function resetPassword()
    {
        $this->setCorsHeaders();
        try {
            $input = json_decode(file_get_contents('php://input'), true) ?: $_POST;
            $email = filter_var($input['email'] ?? '', FILTER_SANITIZE_EMAIL);
            $otp = preg_replace('/[^0-9]/', '', $input['otp'] ?? '');
            $password = $input['password'] ?? '';
            $confirmPassword = $input['confirm_password'] ?? $password;

            if (!filter_var($email, FILTER_VALIDATE_EMAIL) || empty($otp)) {
                http_response_code(400);
                echo json_encode(['success' => false, 'error' => 'Valid email and OTP are required']);
                return;
            }

            if (strlen($password) < 6) {
                http_response_code(400);
                echo json_encode(['success' => false, 'error' => 'Password must be at least 6 characters']);
                return;
            }

            if ($password !== $confirmPassword) {
                http_response_code(400);
                echo json_encode(['success' => false, 'error' => 'Passwords do not match']);
                return;
            }

            if ($this->apiAuthService->resetPassword($email, $otp, $password)) {
                echo json_encode(['success' => true, 'message' => 'Password reset successfully']);
            } else {
                http_response_code(400);
                echo json_encode(['success' => false, 'error' => 'Invalid OTP or email']);
            }
        } catch (\Throwable $e) {
            $this->handleApiError($e, 'Reset Password API error');
        }
    }

    public function changePassword()
    {
        $this->setCorsHeaders();
        try {
            $input = json_decode(file_get_contents('php://input'), true) ?: $_POST;
            $userId = (int)($GLOBALS['api_user_id'] ?? 0);
            $oldPassword = $input['old_password'] ?? '';
            $newPassword = $input['new_password'] ?? '';

            if (!$userId) {
                http_response_code(401);
                echo json_encode(['success' => false, 'error' => 'Authentication required']);
                return;
            }

            if (strlen($newPassword) < 6) {
                http_response_code(400);
                echo json_encode(['success' => false, 'error' => 'New password must be at least 6 characters']);
                return;
            }

            if ($this->apiAuthService->changePassword($userId, $oldPassword, $newPassword)) {
                echo json_encode(['success' => true, 'message' => 'Password changed successfully']);
            } else {
                http_response_code(400);
                echo json_encode(['success' => false, 'error' => 'Current password is incorrect']);
            }
        } catch (\Throwable $e) {
            $this->handleApiError($e, 'Change Password API error');
        }
    }

    public function refresh()
    {
        $this->setCorsHeaders();
        $refreshToken = $_SERVER['HTTP_REFRESH_TOKEN'] ?? '';
        $token = $_SERVER['HTTP_AUTHORIZATION'] ?? '';
        $token = str_replace('Bearer ', '', $token);

        if (empty($token)) {
            http_response_code(400);
            echo json_encode(['success' => false, 'error' => 'Token is required']);
            return;
        }

        $result = $this->apiAuthService->refreshToken($token, $refreshToken);
        echo json_encode($result);
    }

    public function refreshV2()
    {
        $this->refresh();
    }

    public function checkUser()
    {
        $this->setCorsHeaders();
        $mobile = preg_replace('/[^0-9+]/', '', $_GET['mobile'] ?? $_GET['phone'] ?? '');

        if (empty($mobile)) {
            http_response_code(400);
            echo json_encode(['success' => false, 'error' => 'Mobile number is required']);
            return;
        }

        $user = $this->apiAuthService->findByMobile($mobile);
        if ($user) {
            echo json_encode([
                'success' => true,
                'exists' => true,
                'user' => $user
            ]);
        } else {
            echo json_encode(['success' => true, 'exists' => false]);
        }
    }

    public function getReferrer()
    {
        $this->setCorsHeaders();
        $mobile = preg_replace('/[^0-9+]/', '', $_GET['mobile'] ?? '');

        if (empty($mobile)) {
            http_response_code(400);
            echo json_encode(['success' => false, 'error' => 'Mobile number is required']);
            return;
        }

        $referrer = $this->apiAuthService->findReferrer($mobile);
        echo json_encode($referrer);
    }

    public function firebaseLogin()
    {
        $this->setCorsHeaders();
        try {
            $input = json_decode(file_get_contents('php://input'), true) ?: $_POST;
            $idToken = $input['firebase_id_token'] ?? $input['id_token'] ?? '';

            if (empty($idToken)) {
                http_response_code(400);
                echo json_encode(['success' => false, 'error' => 'Firebase ID token is required']);
                return;
            }

            $result = $this->apiAuthService->firebaseLogin($idToken);
            echo json_encode($result);
        } catch (\Throwable $e) {
            $this->handleApiError($e, 'Firebase Login API error');
        }
    }

    protected function handleApiError(\Throwable $exception, string $context = 'API Error'): void
    {
        error_log($context . ': ' . $exception->getMessage());
        http_response_code(500);
        echo json_encode([
            'success' => false,
            'error' => 'Internal server error',
            'message' => 'Internal server error',
            'context' => $context
        ]);
    }

    public function loginV2()
    {
        $this->setCorsHeaders();
        $raw = file_get_contents('php://input');
        $data = json_decode($raw, true);
        if (!is_array($data)) {
            $data = $_POST;
        }
        $email = trim((string) ($data['email'] ?? ''));
        $password = (string) ($data['password'] ?? '');

        if ($email === '' || $password === '') {
            http_response_code(400);
            echo json_encode(['success' => false, 'error' => 'email and password are required', 'code' => 400]);
            return;
        }

        $email = filter_var($email, FILTER_SANITIZE_EMAIL);
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            http_response_code(400);
            echo json_encode(['success' => false, 'error' => 'Invalid email format', 'code' => 400]);
            return;
        }

        try {
            $pdo = \App\Core\Database\Database::getInstance()->getConnection();
            [$tidSql, $tidParams] = $this->tenantWhere();
            $stmt = $pdo->prepare('SELECT id, name, email, role, status, password FROM users WHERE email = ?'.$tidSql.' LIMIT 1');
            $stmt->execute(array_merge([$email], $tidParams));
            $user = $stmt->fetch(\PDO::FETCH_ASSOC);

            if (!$user) {
                http_response_code(401);
                echo json_encode(['success' => false, 'error' => 'Invalid credentials', 'code' => 401]);
                return;
            }

            $hash = $user['password'] ?? '';
            $valid = $hash !== '' && (
                password_verify($password, $hash)
                || (\App\Core\Security::verifyPassword($password, $hash) ?? false)
                || hash_equals($hash, $password)
            );

            if (!$valid) {
                http_response_code(401);
                echo json_encode(['success' => false, 'error' => 'Invalid credentials', 'code' => 401]);
                return;
            }

            if (isset($user['status']) && $user['status'] === 'suspended') {
                http_response_code(403);
                echo json_encode(['success' => false, 'error' => 'Account suspended', 'code' => 403]);
                return;
            }

            $role = $user['role'] ?? 'customer';
            $tokens = $this->jwtService->generateToken((int) $user['id'], $role);

            // Stamp last_login_at (mirrors AuthService::updateLastLogin).
            try {
                $pdo->prepare("UPDATE users SET last_login_at = NOW() WHERE id = ?" . $tidSql)
                    ->execute(array_merge([(int)$user['id']], $tidParams));
            } catch (\Throwable $e) { /* login stamp is best-effort */ }

            echo json_encode([
                'success' => true,
                'access_token' => $tokens['access_token'],
                'refresh_token' => $tokens['refresh_token'],
                'token_type' => $tokens['token_type'],
                'expires_in' => $tokens['expires_in'],
                'user_id' => (int) $user['id'],
                'role' => $role,
                'name' => $user['name'] ?? '',
                'email' => $user['email'] ?? $email,
            ]);
        } catch (\Throwable $e) {
            error_log('MobileApiController::loginV2 failed: ' . $e->getMessage());
            http_response_code(500);
            echo json_encode(['success' => false, 'error' => 'Login failed: ' . $e->getMessage(), 'code' => 500]);
        }
    }

    public function registerFcmToken()
    {
        $this->setCorsHeaders();
        // Auth already handled by ApiAuthMiddleware on this route
        // $GLOBALS['api_user_id'] is set by middleware

        $data = json_decode(file_get_contents('php://input'), true) ?: $_POST;
        
        // Flutter sends "token", backend expects "device_token" — handle both
        $deviceToken = trim((string) ($data['token'] ?? $data['device_token'] ?? ''));
        $platform = trim((string) ($data['platform'] ?? 'android'));
        $appVersion = trim((string) ($data['app_version'] ?? ''));

        if ($deviceToken === '') {
            http_response_code(400);
            echo json_encode(['success' => false, 'error' => 'token required', 'code' => 400]);
            return;
        }

        $userId = (int) $GLOBALS['api_user_id'];
        $userRole = (string) $GLOBALS['api_user_role'];

        try {
            $pdo = \App\Core\Database\Database::getInstance()->getConnection();

            // 1. Write to push_tokens (used by JWTAuthService path)
            $tid = (int)$this->tenantId();
            $stmt = $pdo->prepare("
                INSERT INTO push_tokens (user_id, user_type, device_token, platform, is_active, tenant_id, last_used_at, created_at, updated_at)
                VALUES (?, ?, ?, ?, 1, ?, NOW(), NOW(), NOW())
                ON DUPLICATE KEY UPDATE
                    is_active = 1,
                    platform = VALUES(platform),
                    last_used_at = NOW(),
                    updated_at = NOW()
            ");
            $stmt->execute([$userId, $userRole, $deviceToken, $platform, $tid]);

            // 2. Also write to mobile_devices (used by PushNotificationService::sendToUser)
            try {
                $existing = $pdo->prepare("SELECT id FROM mobile_devices WHERE device_token = ? LIMIT 1");
                $existing->execute([$deviceToken]);
                $existingDevice = $existing->fetchColumn();

                if ($existingDevice) {
                    $upd = $pdo->prepare("UPDATE mobile_devices SET user_id = ?, platform = ?, last_used_at = NOW(), is_active = 1 WHERE device_token = ? AND tenant_id = ?");
                    $upd->execute([$userId, $platform, $deviceToken, $tid]);
                } else {
                    $ins = $pdo->prepare("INSERT INTO mobile_devices (user_id, device_token, platform, last_used_at, is_active, tenant_id, created_at) VALUES (?, ?, ?, NOW(), 1, ?, NOW())");
                    $ins->execute([$userId, $deviceToken, $platform, $tid]);
                }
            } catch (\Throwable $e) {
                // mobile_devices table might not exist — push_tokens is sufficient
                error_log('FCM register: mobile_devices write failed: ' . $e->getMessage());
            }

            // 3. Subscribe to role-based topic for broadcast notifications
            try {
                $fcmProjectId = $_ENV['FCM_PROJECT_ID'] ?? '';
                if (!empty($fcmProjectId)) {
                    // Topic subscription handled by PushNotificationService
                    $pushSvc = new \App\Services\Communication\PushNotificationService();
                    $pushSvc->subscribeToTopic($deviceToken, 'role_' . $userRole);
                    $pushSvc->subscribeToTopic($deviceToken, 'all');
                }
            } catch (\Throwable $e) {
            // Non-critical — token is already saved
            error_log($e->getMessage());
            }

            echo json_encode([
                'success' => true,
                'message' => 'FCM token registered',
            ]);

        } catch (\Throwable $e) {
            error_log('registerFcmToken error: ' . $e->getMessage());
            http_response_code(500);
            echo json_encode(['success' => false, 'error' => 'Server error', 'code' => 500]);
        }
    }
}
