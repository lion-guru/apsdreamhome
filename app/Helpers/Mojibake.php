<?php

namespace App\Helpers;

/**
 * Repairs double-encoded UTF-8 ("mojibake").
 *
 * Example: the ₹ symbol (UTF-8 bytes E2 82 B9) was once stored/displayed as
 * CP437 ("Γé╣") or Windows-1252 ("â‚¹"). This reverses that at read time.
 */
class Mojibake
{
    /**
     * Returns the repaired string, or the original when it does not look
     * double-encoded (never guesses on clean text).
     */
    public static function fix(?string $value): ?string
    {
        if ($value === null || $value === '') {
            return $value;
        }
        // Only strings containing the usual mojibake leads are considered.
        if (!preg_match('/[ÃÂâΓ]/u', $value)) {
            return $value;
        }
        // Some values were encoded twice - repair up to 3 levels.
        $current = $value;
        for ($pass = 0; $pass < 3; $pass++) {
            $fixed = null;
            // Re-encode to the encoding that produced the wrong glyphs, then
            // check whether the resulting bytes are valid UTF-8.
            foreach (['CP437', 'Windows-1252'] as $encoding) {
                $bytes = @iconv('UTF-8', $encoding, $current);
                if ($bytes === false || $bytes === $current) {
                    continue;
                }
                if (mb_check_encoding($bytes, 'UTF-8')) {
                    $fixed = $bytes;
                    break;
                }
            }
            if ($fixed === null || $fixed === $current) {
                break;
            }
            $current = $fixed;
            if (!preg_match('/[ÃÂâΓ]/u', $current)) {
                break;
            }
        }
        return $current;
    }
}
