<?php

namespace App\Http\Controllers\Traits;

/**
 * Trait HasRateLimiting
 *
 * Provides rate limiting enforcement for controllers.
 * Include this trait in controllers that need rate limiting.
 */
trait HasRateLimiting
{
    /**
     * Enforce rate limiting based on request type.
     * Called automatically in BaseController::__construct() for POST and API requests.
     */
    protected function enforceRateLimit(): void
    {
        if (!class_exists('\\App\\Core\\Middleware\\RateLimitMiddleware')) {
            return;
        }

        $type = $this->rateLimitTypeForUri($_SERVER['REQUEST_URI'] ?? '');

        try {
            $rateLimiter = new \App\Core\Middleware\RateLimitMiddleware();
            if (!$rateLimiter->check($type)) {
                $remaining = $rateLimiter->getRemaining($type);
                header('X-RateLimit-Remaining: ' . $remaining);
                header('Retry-After: 60');
                \App\Core\ErrorHandler::render(429, "Too many requests. Please try again later.");
                exit;
            }
        } catch (\Throwable $e) {
            // Rate limiting should never break the app
            error_log('Rate limit error: ' . $e->getMessage());
        }
    }

    /**
     * Rate-limit tier for a request URI.
     *
     * The deployment may live under a sub-directory (/apsdreamhome/api/...),
     * so the URI is normalized against BASE_URL's path before matching - the
     * old prefix check silently downgraded every API request to the 'web'
     * tier in sub-directory deployments (D-071).
     */
    protected function rateLimitTypeForUri(string $uri): string
    {
        $path = (string)(parse_url($uri, PHP_URL_PATH) ?: '/');
        $basePath = defined('BASE_URL')
            ? rtrim((string)(parse_url((string)BASE_URL, PHP_URL_PATH) ?: ''), '/')
            : '';
        if ($basePath !== '' && str_starts_with($path, $basePath)) {
            $path = substr($path, strlen($basePath));
        }
        $path = '/' . ltrim($path, '/');

        if (str_starts_with($path, '/auth/') || $path === '/login' || str_starts_with($path, '/login/')) {
            return 'auth';
        }
        if (str_starts_with($path, '/api/')) {
            return 'api';
        }
        return 'web';
    }
}