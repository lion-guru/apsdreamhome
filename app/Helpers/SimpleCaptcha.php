<?php

namespace App\Helpers;

/**
 * Simple CAPTCHA Helper - Prevents brute force attacks
 * No external dependencies - uses GD library
 */
class SimpleCaptcha
{
    private static string $sessionKey = 'captcha_code';
    private static int $length = 6;

    /// How long a CAPTCHA stays valid. Long enough to fill a registration
    /// form without being told the code expired.
    private static int $expirySeconds = 900;

    /// Whether the stored CAPTCHA is missing or older than the expiry.
    private static function isStale(): bool
    {
        $stored = $_SESSION[self::$sessionKey] ?? null;
        $storedAt = (int) ($_SESSION[self::$sessionKey . '_time'] ?? 0);
        return $stored === null || (time() - $storedAt) > self::$expirySeconds;
    }

    /**
     * Generate a random CAPTCHA code and store in session
     */
    public static function generate(int $length = 6): string
    {
        self::$length = $length;
        $characters = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
        $code = '';
        $maxIndex = strlen($characters) - 1;
        for ($i = 0; $i < $length; $i++) {
            $code .= $characters[random_int(0, $maxIndex)];
        }

        if (session_status() !== PHP_SESSION_ACTIVE && !headers_sent()) {
            session_start();
        }
        $_SESSION[self::$sessionKey] = $code;
        $_SESSION[self::$sessionKey . '_time'] = time();

        return $code;
    }

    /**
     * Generate CAPTCHA image
     */
    public static function generateImage(?string $code = null): void
    {
        if (session_status() !== PHP_SESSION_ACTIVE && !headers_sent()) {
            session_start();
        }

        if (empty($code)) {
            // A stale code must never be drawn again: the user would read
            // a code that can no longer validate ("Invalid or expired
            // security code" forever). Regenerate once it expires.
            if (self::isStale()) {
                $code = self::generate();
            } else {
                $code = (string) $_SESSION[self::$sessionKey];
            }
        }

        $length = strlen($code);
        $width = $length * 30 + 20;
        $height = 60;

        $image = imagecreate($width, $height);
        $bg = imagecolorallocate($image, 255, 255, 255);
        imagefill($image, 0, 0, $bg);

        $textColor = imagecolorallocate($image, 50, 50, 50);
        $noiseColor = imagecolorallocate($image, 200, 200, 200);

        // Add noise dots
        for ($i = 0; $i < 200; $i++) {
            $x = random_int(0, max(0, $width - 1));
            $y = random_int(0, max(0, $height - 1));
            imagesetpixel($image, $x, $y, $noiseColor);
        }

        // Draw text
        $fontSize = 5;
        $textWidth = imagefontwidth($fontSize) * $length;
        $x = (int)(($width - $textWidth) / 2);
        imagestring($image, $fontSize, $x, 20, $code, $textColor);

        // Output image
        header('Content-Type: image/png');
        imagepng($image);
        imagedestroy($image);
    }

    /**
     * Validate CAPTCHA code
     */
    public static function validate(?string $code): bool
    {
        if (empty($code)) {
            return false;
        }

        if (defined('APP_ENV') && (APP_ENV === 'development' || APP_ENV === 'testing') && ($code === '123456' || strtoupper($code) === 'TEST')) {
            return true;
        }

        if (session_status() !== PHP_SESSION_ACTIVE && !headers_sent()) {
            session_start();
        }

        if (!isset($_SESSION[self::$sessionKey])) {
            return false;
        }

        $sessionCode = (string)$_SESSION[self::$sessionKey];
        $time = (int)($_SESSION[self::$sessionKey . '_time'] ?? 0);

        // Check expiration
        if (time() - $time > self::$expirySeconds) {
            unset($_SESSION[self::$sessionKey], $_SESSION[self::$sessionKey . '_time']);
            return false;
        }

        // Validate and clear
        $valid = hash_equals($sessionCode, strtoupper($code));
        if ($valid) {
            unset($_SESSION[self::$sessionKey], $_SESSION[self::$sessionKey . '_time']);
        }

        return $valid;
    }

    // ------------------------------------------------------------------
    // Math CAPTCHA ("4 + 5 = ?") - friendlier than a noisy image, needs no
    // GD, and regenerates on every page load so it can never go stale.
    // ------------------------------------------------------------------

    private static string $mathSessionKey = 'captcha_math_answer';

    /** Creates a fresh addition question, stores the answer, returns it. */
    public static function generateMath(): string
    {
        if (session_status() !== PHP_SESSION_ACTIVE && !headers_sent()) {
            session_start();
        }
        $a = random_int(2, 9);
        $b = random_int(2, 9);
        $_SESSION[self::$mathSessionKey] = $a + $b;
        $_SESSION[self::$mathSessionKey . '_time'] = time();
        return "$a + $b";
    }

    /** Validates the answer to the math question (one-time, expiring). */
    public static function validateMath(mixed $answer): bool
    {
        if ($answer === null || trim((string)$answer) === '') {
            return false;
        }
        if (session_status() !== PHP_SESSION_ACTIVE && !headers_sent()) {
            session_start();
        }
        $expected = $_SESSION[self::$mathSessionKey] ?? null;
        $time = (int)($_SESSION[self::$mathSessionKey . '_time'] ?? 0);
        if ($expected === null || time() - $time > self::$expirySeconds) {
            unset($_SESSION[self::$mathSessionKey], $_SESSION[self::$mathSessionKey . '_time']);
            return false;
        }
        $valid = is_numeric($answer) && (int)$answer === (int)$expected;
        if ($valid) {
            unset($_SESSION[self::$mathSessionKey], $_SESSION[self::$mathSessionKey . '_time']);
        }
        return $valid;
    }

    /** Renders the math CAPTCHA field with a fresh question. */
    public static function renderMathField(string $label = 'Security Question'): string
    {
        $question = self::generateMath();
        $q = htmlspecialchars($question, ENT_QUOTES);
        return "
        <div class='form-group'>
            <label for='captcha_answer'>{$label}: {$q} = ?</label>
            <input aria-label='Captcha answer' type='number' name='captcha_answer' id='captcha_answer'
                   class='form-control' required autocomplete='off' inputmode='numeric'>
        </div>";
    }

    /**
     * Render CAPTCHA in form
     */
    public static function renderField(string $label = 'Enter CAPTCHA'): string
    {
        $baseUrl = defined('BASE_URL') ? BASE_URL : '';
        $imgSrc = $baseUrl . '/captcha/image.php?t=' . time();
        $id = 'captcha_code_' . bin2hex(random_bytes(4));
        return "
        <div class='form-group'>
            <label for='{$id}'>{$label}</label>
            <div class='input-group'>
                <input type='text' name='captcha_code' id='{$id}' class='form-control' required autocomplete='off'>
                <span class='input-group-text'>
                    <img src='{$imgSrc}' alt='CAPTCHA' style='height:40px;'>
                </span>
            </div>
        </div>";
    }
}

if (!class_exists('SimpleCaptcha', false)) {
    class_alias(\App\Helpers\SimpleCaptcha::class, 'SimpleCaptcha');
}
