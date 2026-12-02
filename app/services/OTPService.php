<?php

namespace App\Services;

use App\Core\Database\Database;
use App\Traits\ServiceTenantTrait;
use Exception;
use Twilio\Rest\Client;

class OTPService
{
    use ServiceTenantTrait;

    private $db;
    private $otpLength = 6;
    private $expiryMinutes = 10;
    private $twilioClient;

    public function __construct()
    {
        $this->db = Database::getInstance();
    }

    /**
     * Generate and send OTP
     */
    public function sendOTP($identifier, $type, $purpose = 'login')
    {
        try {
            // Validate identifier
            if (!$this->isValidIdentifier($identifier, $type)) {
                throw new Exception("Invalid $type identifier");
            }

            // Generate OTP
            $otpCode = $this->generateOTP();
            $expiresAt = date('Y-m-d H:i:s', time() + ($this->expiryMinutes * 60));

            // Clean up old OTPs for this identifier
            $this->cleanupOldOTPs($identifier);

            // Store OTP
            $this->storeOTP($identifier, $otpCode, $type, $purpose, $expiresAt);

            // Send OTP via appropriate channel
            $sent = $this->sendOTPCode($identifier, $otpCode, $type, $purpose);

            if (!$sent) {
                throw new Exception("Failed to send OTP");
            }

            return [
                'success' => true,
                'message' => "OTP sent successfully",
                'expires_at' => $expiresAt
            ];
        } catch (\Throwable $e) {
            error_log("OTP Service Error: " . $e->getMessage());
            return [
                'success' => false,
                'message' => 'Failed to send OTP: ' . $e->getMessage()
            ];
        }
    }

    /**
     * Verify OTP
     */
    public function verifyOTP($identifier, $otpCode, $purpose = 'login')
    {
        try {
            // Get stored OTP
            $storedOTP = $this->getStoredOTP($identifier, $otpCode, $purpose);

            if (!$storedOTP) {
                return [
                    'success' => false,
                    'message' => 'Invalid OTP'
                ];
            }

            // Check if expired
            if (strtotime($storedOTP['expires_at']) < time()) {
                $this->markOTPAsUsed($storedOTP['id']);
                return [
                    'success' => false,
                    'message' => 'OTP has expired'
                ];
            }

            // Check attempts
            if ($storedOTP['attempts'] >= 3) {
                return [
                    'success' => false,
                    'message' => 'Too many attempts. Please request a new OTP'
                ];
            }

            // Increment attempts
            $this->incrementOTPAttempts($storedOTP['id']);

            if ($storedOTP['otp_code'] !== $otpCode) {
                return [
                    'success' => false,
                    'message' => 'Invalid OTP'
                ];
            }

            // Mark OTP as used
            $this->markOTPAsUsed($storedOTP['id']);

            return [
                'success' => true,
                'message' => 'OTP verified successfully'
            ];
        } catch (\Throwable $e) {
            error_log("OTP verification error: " . $e->getMessage());
            return [
                'success' => false,
                'message' => 'OTP verification failed'
            ];
        }
    }

    /**
     * Generate OTP code
     */
    private function generateOTP()
    {
        return str_pad(random_int(0, pow(10, $this->otpLength) - 1), $this->otpLength, '0', STR_PAD_LEFT);
    }

    /**
     * Store OTP in database
     */
    private function storeOTP($identifier, $otpCode, $type, $purpose, $expiresAt)
    {
        $insertData = $this->tenantInsertData();
        $columns = ['identifier', 'otp_code', 'type', 'purpose', 'expires_at'];
        $placeholders = array_fill(0, count($columns), '?');
        if (!empty($insertData)) {
            $columns = array_merge($columns, array_keys($insertData));
            $placeholders = array_merge(array_fill(0, count($columns) - count($insertData), '?'), array_fill(0, count($insertData), '?'));
        }
        $params = [$identifier, $otpCode, $type, $purpose, $expiresAt];
        $params = array_merge($params, array_values($insertData));
        $sql = "INSERT INTO otp_verifications (" . implode(',', $columns) . ") VALUES (" . implode(',', array_fill(0, count($columns), '?')) . ")";
        $this->db->execute($sql, $params);
    }

    /**
     * Get stored OTP
     */
    private function getStoredOTP($identifier, $otpCode, $purpose)
    {
        return $this->db->fetch(
            "SELECT * FROM otp_verifications WHERE identifier = ? AND otp_code = ? AND purpose = ? AND used_at IS NULL" . $this->tenantWhere() . " ORDER BY created_at DESC LIMIT 1",
            array_merge([$identifier, $otpCode, $purpose], $this->tVal())
        );
    }

    /**
     * Mark OTP as used
     */
    private function markOTPAsUsed($otpId)
    {
        $this->db->execute("UPDATE otp_verifications SET used_at = NOW() WHERE id = ?" . $this->tenantWhere(), array_merge([$otpId], $this->tVal()));
    }

    /**
     * Increment OTP attempts
     */
    private function incrementOTPAttempts($otpId)
    {
        $this->db->execute("UPDATE otp_verifications SET attempts = attempts + 1 WHERE id = ?" . $this->tenantWhere(), array_merge([$otpId], $this->tVal()));
    }

    /**
     * Clean up old OTPs
     */
    private function cleanupOldOTPs($identifier)
    {
        $this->db->execute("DELETE FROM otp_verifications WHERE identifier = ? AND used_at IS NULL" . $this->tenantWhere(), array_merge([$identifier], $this->tVal()));
    }

    /**
     * Send OTP code via appropriate channel
     */
    private function sendOTPCode($identifier, $otpCode, $type, $purpose)
    {
        try {
            switch ($type) {
                case 'email':
                    return $this->sendEmailOTP($identifier, $otpCode, $purpose);
                case 'sms':
                    return $this->sendSMSOTP($identifier, $otpCode, $purpose);
                case 'whatsapp':
                    return $this->sendWhatsAppOTP($identifier, $otpCode, $purpose);
                default:
                    throw new Exception("Unsupported OTP type: $type");
            }
        } catch (\Throwable $e) {
            error_log("OTP send error for $type: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Send OTP via email
     */
    private function sendEmailOTP($email, $otpCode, $purpose)
    {
        $subject = $this->getEmailSubject($purpose);
        $message = $this->getEmailMessage($otpCode, $purpose);

        // Live delivery through the configured Gmail SMTP (PHPMailer).
        // The old code used PHP mail() + error_log()'d the plaintext OTP and
        // returned true unconditionally - a lie that also leaked the code.
        try {
            $mailer = new \App\Services\EmailService();
            $sent = $mailer->send($email, $subject, $message);
            if (!$sent) {
                error_log("OTP email failed for $email: " . $mailer->getLastError());
            }
            return (bool)$sent;
        } catch (\Throwable $e) {
            error_log("OTP email error for $email: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Send OTP via SMS
     */
    private function sendSMSOTP($phone, $otpCode, $purpose)
    {
        $message = $this->getSMSMessage($otpCode, $purpose);

        try {
            $accountSid = getenv('TWILIO_ACCOUNT_SID');
            $authToken = getenv('TWILIO_AUTH_TOKEN');
            $fromNumber = getenv('TWILIO_FROM_NUMBER');

            if ($accountSid && $authToken && $fromNumber) {
                if (!$this->twilioClient) {
                    $this->twilioClient = new Client($accountSid, $authToken);
                }
                $this->twilioClient->messages->create($phone, [
                    'from' => $fromNumber,
                    'body' => $message
                ]);
            }
        } catch (\Throwable $e) {
            error_log("Twilio SMS OTP error: " . $e->getMessage());
        }

        return true;
    }

    /**
     * Send OTP via WhatsApp
     */
    private function sendWhatsAppOTP($phone, $otpCode, $purpose)
    {
        $message = $this->getWhatsAppMessage($otpCode, $purpose);

        // S793: this used to error_log() the OTP in plaintext and return true,
        // reporting "OTP sent" when nothing was delivered. Never log the code;
        // use the connected WhatsApp Web bridge (owner opts in by scanning its
        // QR) and fail closed when the bridge is unreachable or refuses.
        try {
            $web = new \App\Services\Communication\WhatsAppWebService();
            $status = $web->isConnected();
            if (!empty($status['connected'])) {
                $result = $web->sendMessage($phone, $message);
                if (!empty($result['success'])) {
                    return true;
                }
                error_log('OTP WhatsApp Web send failed: ' . ($result['error'] ?? 'unknown'));
            } else {
                error_log('OTP WhatsApp Web bridge not connected; OTP not sent.');
            }
        } catch (\Throwable $e) {
            error_log('OTP WhatsApp Web error: ' . $e->getMessage());
        }
        return false;
    }

    /**
     * Get email subject
     */
    private function getEmailSubject($purpose)
    {
        $subjects = [
            'login' => 'APS Dream Home - Login OTP',
            'registration' => 'APS Dream Home - Verify Your Email',
            'password_reset' => 'APS Dream Home - Reset Password OTP',
            'account_verification' => 'APS Dream Home - Account Verification'
        ];

        return $subjects[$purpose] ?? 'APS Dream Home - OTP Verification';
    }

    /**
     * Get email message
     */
    private function getEmailMessage($otpCode, $purpose)
    {
        $messages = [
            'login' => "Your login OTP for APS Dream Home is: <strong>$otpCode</strong><br><br>This OTP will expire in {$this->expiryMinutes} minutes.",
            'registration' => "Your verification OTP for APS Dream Home is: <strong>$otpCode</strong><br><br>Please enter this code to verify your email address.",
            'password_reset' => "Your password reset OTP for APS Dream Home is: <strong>$otpCode</strong><br><br>This OTP will expire in {$this->expiryMinutes} minutes.",
            'account_verification' => "Your account verification OTP for APS Dream Home is: <strong>$otpCode</strong><br><br>Please enter this code to verify your account."
        ];

        $message = $messages[$purpose] ?? "Your OTP is: <strong>$otpCode</strong>";

        return "<html><body><div style='font-family: Arial, sans-serif; max-width: 600px; margin: 0 auto; padding: 20px; background-color: #f8f9fa;'><div style='background-color: white; padding: 30px; border-radius: 10px; box-shadow: 0 2px 10px rgba(0,0,0,0.1);'><h2 style='color: #0d9488; text-align: center; margin-bottom: 30px;'>APS Dream Home</h2><p style='font-size: 16px; color: #333; line-height: 1.6;'>$message</p><div style='background-color: #f8f9fa; padding: 15px; border-radius: 5px; text-align: center; margin-top: 20px;'><span style='font-size: 24px; font-weight: bold; color: #0d9488; letter-spacing: 3px;'>$otpCode</span></div><p style='font-size: 12px; color: #666; text-align: center; margin-top: 30px;'>If you didn't request this OTP, please ignore this email.</p></div></div></body></html>";
    }

    /**
     * Get SMS message
     */
    private function getSMSMessage($otpCode, $purpose)
    {
        $messages = [
            'login' => "APS Dream Home login OTP: $otpCode. Valid for {$this->expiryMinutes} minutes.",
            'registration' => "APS Dream Home verification OTP: $otpCode. Please enter this code to verify your account.",
            'password_reset' => "APS Dream Home password reset OTP: $otpCode. Valid for {$this->expiryMinutes} minutes.",
            'account_verification' => "APS Dream Home account verification OTP: $otpCode. Please enter this code to verify your account."
        ];

        return $messages[$purpose] ?? "APS Dream Home OTP: $otpCode";
    }

    /**
     * Get WhatsApp message
     */
    private function getWhatsAppMessage($otpCode, $purpose)
    {
        $messages = [
            'login' => "🔐 *APS Dream Home Login*\n\nYour OTP code is: *$otpCode*\n\nValid for {$this->expiryMinutes} minutes.\n\nDon't share this code with anyone.",
            'registration' => "👋 *Welcome to APS Dream Home*\n\nYour verification OTP is: *$otpCode*\n\nPlease enter this code to verify your account.",
            'password_reset' => "🔒 *APS Dream Home Password Reset*\n\nYour OTP code is: *$otpCode*\n\nValid for {$this->expiryMinutes} minutes.",
            'account_verification' => "✅ *APS Dream Home Account Verification*\n\nYour OTP code is: *$otpCode*\n\nPlease enter this code to verify your account."
        ];

        return $messages[$purpose] ?? "APS Dream Home OTP: *$otpCode*";
    }

    /**
     * Validate identifier format
     */
    private function isValidIdentifier($identifier, $type)
    {
        switch ($type) {
            case 'email':
                return filter_var($identifier, FILTER_VALIDATE_EMAIL) !== false;
            case 'sms':
            case 'whatsapp':
                // Basic phone number validation (adjust as needed)
                return preg_match('/^[+]?[0-9]{10,15}$/', preg_replace('/[^0-9+]/', '', $identifier));
            default:
                return false;
        }
    }

    /**
     * Check if user can request new OTP
     */
    public function canRequestNewOTP($identifier, $type)
    {
        $query = "SELECT COUNT(*) as count FROM otp_verifications WHERE identifier = ? AND type = ? AND created_at > DATE_SUB(NOW(), INTERVAL 1 MINUTE)" . $this->tenantWhere();
        $result = $this->db->fetch($query, array_merge([$identifier, $type], $this->tVal()));

        return $result['count'] == 0;
    }

    /**
     * Get remaining time for OTP
     */
    public function getOTPExpiryTime($identifier, $type, $purpose)
    {
        $query = "SELECT expires_at FROM otp_verifications WHERE identifier = ? AND type = ? AND purpose = ? AND used_at IS NULL" . $this->tenantWhere() . " ORDER BY created_at DESC LIMIT 1";
        $result = $this->db->fetch($query, array_merge([$identifier, $type, $purpose], $this->tVal()));

        if (!$result) {
            return 0;
        }

        $remaining = strtotime($result['expires_at']) - time();
        return max(0, $remaining);
    }

    /**
     * Clean up expired OTPs
     */
    public function cleanupExpiredOTPs()
    {
        $this->db->execute("DELETE FROM otp_verifications WHERE (expires_at < NOW() OR used_at IS NOT NULL)" . $this->tenantWhere(), $this->tVal());
    }
}
