<?php

namespace App\Services\Auth;

use App\Core\Database;
use App\Core\Middleware\TenantContext;
use App\Core\Security;
use PDO;
use Exception;

class ApiAuthService
{
    protected $db;

    public function __construct()
    {
        $this->db = Database::getInstance()->getPdo();
    }

    private function getTenantId(): int
    {
        try {
            return TenantContext::getId();
        } catch (\Throwable $e) {
            return 1;
        }
    }

    /**
     * Refresh an API token.
     *
     * MobileAuthApiController::refresh() / ::refreshV2() call this, but the
     * method was never implemented -> both endpoints 500'd with
     * "Call to undefined method App\Services\Auth\ApiAuthService::refreshToken()".
     *
     * Rules:
     *  - the access token must still be valid
     *  - the refresh token must match the stored one
     *  - the old token row is revoked and a new one issued
     */
    public function refreshToken(string $accessToken, string $refreshToken = ''): array
    {
        try {
            if ($accessToken === '') {
                return ['success' => false, 'message' => 'Token is required'];
            }

            $tid = $this->getTenantId();

            $stmt = $this->db->prepare(
                "SELECT id, user_id, token, expires_at FROM api_tokens
                 WHERE token = ?" . ($tid > 1 ? " AND tenant_id = ?" : "") . "
                 LIMIT 1"
            );
            $params = [hash('sha256', $accessToken)];
            if ($tid > 1) $params[] = $tid;
            $stmt->execute($params);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$row) {
                return ['success' => false, 'message' => 'Invalid token'];
            }

            if (!empty($row['expires_at']) && strtotime((string)$row['expires_at']) <= time()) {
                return ['success' => false, 'message' => 'Token expired'];
            }

            // A refresh token must be supplied and must match.
            if ($refreshToken === '' || !hash_equals((string)$row['token'], hash('sha256', $refreshToken))) {
                return ['success' => false, 'message' => 'Invalid refresh token'];
            }

            // Revoke the old token, issue a new one.
            $newToken = Security::generateRandomString(64);
            $expiresAt = date('Y-m-d H:i:s', strtotime('+30 days'));

            $this->db->prepare("DELETE FROM api_tokens WHERE id = ?")->execute([(int)$row['id']]);

            $ins = $this->db->prepare(
                "INSERT INTO api_tokens (user_id, token, expires_at, created_at" . ($tid > 1 ? ", tenant_id" : "") . ")
                 VALUES (?, ?, ?, NOW()" . ($tid > 1 ? ", ?" : "") . ")"
            );
            $insParams = [(int)$row['user_id'], hash('sha256', $newToken), $expiresAt];
            if ($tid > 1) $insParams[] = $tid;
            $ins->execute($insParams);

            $userStmt = $this->db->prepare(
                "SELECT id, name, email, phone, role FROM users WHERE id = ? LIMIT 1"
            );
            $userStmt->execute([(int)$row['user_id']]);
            $user = $userStmt->fetch(PDO::FETCH_ASSOC) ?: [];

            return [
                'success'     => true,
                'message'     => 'Token refreshed',
                'token'       => $newToken,
                'refresh_token' => $newToken,
                'expires_at'  => $expiresAt,
                'user'        => $user,
            ];
        } catch (\Throwable $e) {
            error_log('[ApiAuthService::refreshToken] ' . $e->getMessage());
            return ['success' => false, 'message' => 'Could not refresh the token'];
        }
    }

    /**
     * Firebase ID-token login.
     *
     * MobileAuthApiController::firebaseLogin() has called this method
     * since the route was registered, but it was never implemented —
     * every attempt 500'd with "Call to undefined method". The mobile
     * app currently sends no Firebase tokens (no Firebase Auth imports),
     * so this stays fail-closed until a Firebase project is configured:
     * the expected audience is the FIREBASE_PROJECT_ID env value (the
     * `aud` claim of Firebase ID tokens); without it every attempt is
     * refused structurally instead of crashing. With it set, the token
     * is verified via Google tokeninfo (audience + expiry + verified
     * email required) and only then is a session token issued for an
     * existing active account — no auto-create here.
     */
    public function firebaseLogin($idToken): array
    {
        try {
            $idToken = substr(trim((string)$idToken), 0, 2048);
            if (strlen($idToken) < 100) {
                return ['success' => false, 'message' => 'Valid Firebase ID token required'];
            }
            $expectedAud = trim((string)(getenv('FIREBASE_PROJECT_ID') ?: ''));
            if ($expectedAud === '') {
                return ['success' => false, 'message' => 'Firebase login is not configured on this server'];
            }
            $raw = @file_get_contents(
                'https://oauth2.googleapis.com/tokeninfo?id_token=' . urlencode($idToken),
                false,
                stream_context_create(['http' => ['timeout' => 10, 'method' => 'GET', 'header' => "User-Agent: apsdreamhome\r\n"]])
            );
            if ($raw === false) {
                return ['success' => false, 'message' => 'Could not reach Google to verify token'];
            }
            $ti = json_decode($raw, true);
            if (!is_array($ti)) {
                return ['success' => false, 'message' => 'Google returned an invalid verification response'];
            }
            if ((string)($ti['aud'] ?? '') !== $expectedAud) {
                return ['success' => false, 'message' => 'Firebase token audience mismatch'];
            }
            if ((int)($ti['expires_in'] ?? -1) < 0) {
                return ['success' => false, 'message' => 'Firebase token already expired'];
            }
            $email = strtolower(trim((string)($ti['email'] ?? '')));
            if ($email === '' || (string)($ti['email_verified'] ?? 'false') !== 'true') {
                return ['success' => false, 'message' => 'Firebase token carried no verified email'];
            }

            $tid = $this->getTenantId();
            $stmt = $this->db->prepare("SELECT * FROM users WHERE email = ?" . ($tid > 1 ? " AND tenant_id = ?" : ""));
            $params = [$email];
            if ($tid > 1) $params[] = $tid;
            $stmt->execute($params);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$user || ($user['status'] ?? 'active') !== 'active') {
                return ['success' => false, 'message' => 'Invalid credentials'];
            }

            $token = Security::generateRandomString(64);
            $expiresAt = date('Y-m-d H:i:s', strtotime('+30 days'));
            $deviceInfo = trim((string)($_SERVER['HTTP_USER_AGENT'] ?? ''));
            $tokenCols = "user_id, token, expires_at, created_at";
            $tokenVals = "?, ?, ?, NOW()";
            $tokenParams = [$user['id'], hash('sha256', $token), $expiresAt];
            if ($deviceInfo !== '') {
                $tokenCols .= ", device_info";
                $tokenVals .= ", ?";
                $tokenParams[] = substr($deviceInfo, 0, 255);
            }
            if ($tid > 1) {
                $tokenCols .= ", tenant_id";
                $tokenVals .= ", ?";
                $tokenParams[] = $tid;
            }
            $this->db->prepare("INSERT INTO api_tokens ($tokenCols) VALUES ($tokenVals)")->execute($tokenParams);

            try {
                $this->db->prepare("UPDATE users SET last_login_at = NOW() WHERE id = ?" . ($tid > 1 ? " AND tenant_id = ?" : ""))
                    ->execute($tid > 1 ? [$user['id'], $tid] : [$user['id']]);
            } catch (\Throwable $e) { /* login stamp is best-effort */ }

            return [
                'success' => true,
                'data' => [
                    'user' => [
                        'userId' => (int)$user['id'],
                        'name' => $user['name'] ?? '',
                        'email' => $user['email'] ?? $email,
                        'phone' => $user['phone'] ?? '',
                        'role' => $user['role'] ?? 'customer',
                    ],
                    'token' => $token,
                ],
                'expires_at' => $expiresAt,
            ];
        } catch (\Throwable $e) {
            error_log('[ApiAuthService::firebaseLogin] ' . $e->getMessage());
            return ['success' => false, 'message' => 'Firebase login failed'];
        }
    }

    /**
     * Authenticate a user and generate an API token
     */
    public function login($email, $password, $deviceInfo = null)
    {
        try {
            $tid = $this->getTenantId();
            $stmt = $this->db->prepare("SELECT * FROM users WHERE email = ?" . ($tid > 1 ? " AND tenant_id = ?" : ""));
            $params = [$email];
            if ($tid > 1) $params[] = $tid;
            $stmt->execute($params);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);

            // Account lockout (mirrors AuthService): 5 failures within
            // 15 minutes lock the account; failures recorded per attempt.
            if ($user) {
                try {
                    $lockStmt = $this->db->prepare("SELECT COUNT(*) FROM login_attempts WHERE user_id = ? AND success = 0 AND created_at >= DATE_SUB(NOW(), INTERVAL 15 MINUTE)");
                    $lockStmt->execute([$user['id']]);
                    if ((int)$lockStmt->fetchColumn() >= 5) {
                        return ['success' => false, 'message' => 'Invalid credentials'];
                    }
                } catch (\Throwable $e) { /* lockout check is best-effort */ }
            }

            if (!$user || ($user['status'] ?? 'active') !== 'active' || !Security::verifyPassword($password, $user['password'])) {
                if ($user) {
                    try {
                        $this->db->prepare("INSERT INTO login_attempts (identifier, user_id, success, ip_address, user_agent, created_at) VALUES (?, ?, 0, ?, ?, NOW())")
                            ->execute([$email, $user['id'], $_SERVER['REMOTE_ADDR'] ?? '', substr($_SERVER['HTTP_USER_AGENT'] ?? '', 0, 255)]);
                    } catch (\Throwable $e) { /* attempt logging is best-effort */ }
                }
                return ['success' => false, 'message' => 'Invalid credentials'];
            }

            try { $this->db->prepare("DELETE FROM login_attempts WHERE user_id = ? AND success = 0")->execute([$user['id']]); } catch (\Throwable $e) {}

            // Generate token
            $token = Security::generateRandomString(64);
            $expiresAt = date('Y-m-d H:i:s', strtotime('+30 days'));

            // Device capture for token analytics: app-supplied string
            // wins; HTTP_USER_AGENT fallback mirrors JWTAuthService.
            $deviceInfo = is_string($deviceInfo) ? trim($deviceInfo) : '';
            if ($deviceInfo === '') {
                $deviceInfo = trim((string)($_SERVER['HTTP_USER_AGENT'] ?? ''));
            }
            $deviceInfo = $deviceInfo !== '' ? substr($deviceInfo, 0, 255) : null;

            $tokenCols = "user_id, token, expires_at, created_at";
            $tokenVals = "?, ?, ?, NOW()";
            $apiParams = [$user['id'], hash('sha256', $token), $expiresAt];
            if ($deviceInfo !== null) {
                $tokenCols .= ", device_info";
                $tokenVals .= ", ?";
                $apiParams[] = $deviceInfo;
            }
            if ($tid > 1) {
                $tokenCols .= ", tenant_id";
                $tokenVals .= ", ?";
                $apiParams[] = $tid;
            }
            $stmt = $this->db->prepare("INSERT INTO api_tokens ($tokenCols) VALUES ($tokenVals)");
            $stmt->execute($apiParams);

            // Stamp last_login_at on successful API login (mirrors
            // AuthService::updateLastLogin). Without it the column stayed
            // NULL for mobile logins and every "active in last N days"
            // report was fiction. Best-effort: never fail a login for it.
            try {
                $this->db->prepare("UPDATE users SET last_login_at = NOW() WHERE id = ?" . ($tid > 1 ? " AND tenant_id = ?" : ""))
                    ->execute($tid > 1 ? [$user['id'], $tid] : [$user['id']]);
            } catch (\Throwable $e) { /* login stamp is best-effort */ }

            try {
                // Fetch full profile info for initial app state
                $stmt = $this->db->prepare(
                    "SELECT u.id as userId, u.name, u.email, u.phone, u.role,
                            COALESCE(u.created_at, NOW()) as createdAt, 
                            COALESCE(u.updated_at, NOW()) as updatedAt,
                            COALESCE(mp.current_level, 'Customer') as rank
                     FROM users u
                     LEFT JOIN mlm_profiles mp ON u.id = mp.user_id
                     WHERE u.id = ?" . ($tid > 1 ? " AND u.tenant_id = ?" : "")
                );
            } catch (\Throwable $e) {
            // Gracefully handle dropped table ref
            error_log($e->getMessage());
            }
            $profileParams = [$user['id']];
            if ($tid > 1) $profileParams[] = $tid;
            $stmt->execute($profileParams);
            $userData = $stmt->fetch(PDO::FETCH_ASSOC);

            $userData['avatar'] = null;
            $userData['target'] = 0.0;

            return [
                'success' => true,
                'data' => [
                    'user' => $userData,
                    'token' => $token,
                ],
                'expires_at' => $expiresAt
            ];

        } catch (\Throwable $e) {
            error_log("API Login Error: " . $e->getMessage());
            return ['success' => false, 'message' => 'Internal server error'];
        }
    }

    /**
     * Logout and revoke API token
     */
    /**
     * Send password reset token (used by mobile forgot password flow)
     */
    public function sendPasswordReset(string $email): string
    {
        try {
            $tid = $this->getTenantId();
            $stmt = $this->db->prepare(
                "SELECT id, email FROM users WHERE email = ? AND deleted_at IS NULL" . ($tid > 1 ? " AND tenant_id = ?" : "")
            );
            $params = [$email];
            if ($tid > 1) $params[] = $tid;
            $stmt->execute($params);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$user) {
                throw new \Exception('Email not found');
            }

            $token = bin2hex(random_bytes(32));

            $stmt = $this->db->prepare(
                "UPDATE users SET reset_token = ?, reset_token_expiry = DATE_ADD(NOW(), INTERVAL 1 HOUR), updated_at = NOW() WHERE id = ?" . ($tid > 1 ? " AND tenant_id = ?" : "")
            );
            $params = [$token, $user['id']];
            if ($tid > 1) $params[] = $tid;
            $stmt->execute($params);

            try {
                $emailService = new \App\Services\Communication\EmailService();
                $emailService->sendPasswordResetEmail($email, $token);
            } catch (\Throwable $e) {
                error_log("Failed to send password reset email: " . $e->getMessage());
            }

            return $token;
        } catch (\Throwable $e) {
            error_log("API sendPasswordReset Error: " . $e->getMessage());
            throw $e;
        }
    }

    public function logout($token)
    {
        try {
            $tid = $this->getTenantId();
            try {
                $stmt = $this->db->prepare("DELETE FROM api_tokens WHERE token = ?" . ($tid > 1 ? " AND tenant_id = ?" : ""));
            } catch (\Throwable $e) {
            // Gracefully handle dropped table ref
            error_log($e->getMessage());
            }
            $params = [$token];
            if ($tid > 1) $params[] = $tid;
            $stmt->execute($params);
            return ['success' => true];
        } catch (\Throwable $e) {
            return ['success' => false, 'message' => $e->getMessage()];
        }
    }
}
