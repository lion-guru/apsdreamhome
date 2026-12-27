<?php
// HTML content-type only for web SAPIs without output yet — CLI cron
// scripts that echo progress before requiring bootstrap otherwise
// emit "headers already sent" warnings into their logs.
if (php_sapi_name() !== 'cli' && !headers_sent()) {
    header('Content-Type: text/html; charset=UTF-8');
}
error_reporting(E_ALL);

if ((defined('APS_ENV') && APS_ENV === 'development') || getenv('APS_ENV') === 'development' || (defined('ENVIRONMENT') && ENVIRONMENT === 'development')) {
    ini_set('display_errors', 1);
} else {
    ini_set('display_errors', 0);
    ini_set('log_errors', 1);
}

// Define constants only if not already defined
if (!defined('APP_NAME')) define('APP_NAME', 'APSDreamHome');
if (!defined('APP_VERSION')) define('APP_VERSION', '1.0.0');
if (!defined('ENVIRONMENT')) define('ENVIRONMENT', 'development');

// Define application constants only if not already defined
if (!defined('APP_ROOT')) define('APP_ROOT', dirname(__DIR__));
if (!defined('CONFIG_PATH')) define('CONFIG_PATH', APP_ROOT . '/config');
if (!defined('APP_PATH')) define('APP_PATH', APP_ROOT . '/app');
if (!defined('PUBLIC_PATH')) define('PUBLIC_PATH', APP_ROOT . '/public');
if (!defined('STORAGE_PATH')) define('STORAGE_PATH', APP_ROOT . '/storage');
if (!defined('VIEW_PATH')) define('VIEW_PATH', APP_PATH . '/views');
if (!defined('CORE_PATH')) define('CORE_PATH', APP_PATH . '/core');
if (!defined('CONTROLLER_PATH')) define('CONTROLLER_PATH', APP_PATH . '/controllers');
if (!defined('MODEL_PATH')) define('MODEL_PATH', APP_PATH . '/models');
if (!defined('HELPER_PATH')) define('HELPER_PATH', APP_PATH . '/helpers');
if (!defined('ROUTE_PATH')) define('ROUTE_PATH', APP_PATH . '/routes');
if (!defined('SERVICE_PATH')) define('SERVICE_PATH', APP_PATH . '/services');
if (!defined('MIDDLEWARE_PATH')) define('MIDDLEWARE_PATH', APP_PATH . '/middleware');
if (!defined('CACHE_PATH')) define('CACHE_PATH', STORAGE_PATH . '/cache');
if (!defined('LOG_PATH')) define('LOG_PATH', STORAGE_PATH . '/logs');
if (!defined('SESSION_PATH')) define('SESSION_PATH', STORAGE_PATH . '/sessions');
if (!defined('UPLOAD_PATH')) define('UPLOAD_PATH', PUBLIC_PATH . '/uploads');

// Session configuration - MUST be before session_start(). CLI
// (cron runner) skips this: session.* ini settings cannot be
// changed after output has been sent, and the master runner echoes
// progress before bootstrap-adjacent includes — that warning was
// aborting nightly runs as run_incomplete.
if (php_sapi_name() !== 'cli') {
    if (!ini_get('session.save_handler') || ini_get('session.save_handler') === 'files') {
        ini_set('session.save_path', SESSION_PATH);
    }
    ini_set('session.gc_maxlifetime', 3600);
    ini_set('session.cookie_httponly', 1);
    ini_set('session.use_strict_mode', 1);
    ini_set('session.cookie_samesite', 'Lax');
}

if (!defined('BASE_URL')) {
    $envBase = getenv('BASE_URL') ?: (getenv('APP_URL') ?: '');
    if (php_sapi_name() === 'cli' && !empty($envBase)) {
        define('BASE_URL', rtrim($envBase, '/'));
    } else {
        $isHttps = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on') || 
                   (isset($_SERVER['HTTP_X_FORWARDED_PROTO']) && $_SERVER['HTTP_X_FORWARDED_PROTO'] === 'https');
        $protocol = $isHttps ? 'https' : 'http';

    if (php_sapi_name() === 'cli') {
        // CLI mode (cron scripts, artisan): detect from project structure
        $appDir = dirname(__DIR__); // config/ -> project root
        // Check if we're in XAMPP htdocs or similar web root
        $webRoot = dirname($appDir); // project root -> htdocs
        $base = '/' . basename($appDir);
        define('BASE_URL', $protocol . '://localhost' . $base);
    } else {
        $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
        $script = isset($_SERVER['SCRIPT_NAME']) ? dirname($_SERVER['SCRIPT_NAME']) : '';
        $script = str_replace('\\', '/', $script);
        // Remove /public if it exists in the path
        if (substr($script, -7) === '/public') {
            $script = substr($script, 0, -7);
        }
        // Remove /index.php if it exists
        $script = str_replace('/index.php', '', $script);

        // Fallback for test environments where SCRIPT_NAME might be empty
        if (empty($script)) {
            $script = '/apsdreamhome';
        }

        define('BASE_URL', rtrim("$protocol://$host$script", '/'));
    }
}
}

// Ensure BASE_URL is always defined as a last resort
if (!defined('BASE_URL')) {
    define('BASE_URL', 'http://localhost/apsdreamhome');
}

if (!defined('WHATSAPP_SERVICE_URL')) {
    define('WHATSAPP_SERVICE_URL', getenv('WHATSAPP_SERVICE_URL') ?: 'http://localhost:3001');
}
if (!defined('WHATSAPP_API_VERSION')) {
    define('WHATSAPP_API_VERSION', getenv('WHATSAPP_API_VERSION') ?: 'v21.0');
}
if (!defined('WHATSAPP_CATALOG_ID')) {
    define('WHATSAPP_CATALOG_ID', getenv('WHATSAPP_CATALOG_ID') ?: '');
}
if (!defined('WHATSAPP_BUSINESS_ACCOUNT_ID')) {
    define('WHATSAPP_BUSINESS_ACCOUNT_ID', getenv('WHATSAPP_BUSINESS_ACCOUNT_ID') ?: '');
}
if (!defined('WHATSAPP_WEBHOOK_VERIFY_TOKEN')) {
    define('WHATSAPP_WEBHOOK_VERIFY_TOKEN', getenv('WHATSAPP_WEBHOOK_VERIFY_TOKEN') ?: '');
}
if (!defined('WHATSAPP_APP_SECRET')) {
    define('WHATSAPP_APP_SECRET', getenv('WHATSAPP_APP_SECRET') ?: '');
}

// Environment detection
$environment = getenv('APP_ENV') ?: 'development';
if (!defined('APP_ENV')) {
    define('APP_ENV', $environment);
}

// Initialize global configuration array
global $config;
$config = [];

// Load environment-specific configuration
if (file_exists(CONFIG_PATH . '/environments/' . APP_ENV . '.php')) {
    $envConfig = require CONFIG_PATH . '/environments/' . APP_ENV . '.php';
    if (!is_array($envConfig)) {
        error_log("Environment config returned non-array: " . gettype($envConfig));
        $envConfig = [];
    }
    $config = array_merge($config, (array)$envConfig);
}

// Load helper functions first
if (file_exists(CONFIG_PATH . '/helpers.php')) {
    require_once CONFIG_PATH . '/helpers.php';
}

// Load database configuration
if (file_exists(CONFIG_PATH . '/database.php')) {
    try {
        $dbConfig = require CONFIG_PATH . '/database.php';
        if (!is_array($dbConfig)) {
            error_log("Database config returned non-array: " . gettype($dbConfig));
            $dbConfig = [];
        }
        $config = array_merge($config, $dbConfig);
    } catch (Exception $e) {
        error_log("Database config failed to load: " . $e->getMessage());
        // Continue without database config
    }
}

// Load application configuration
if (file_exists(CONFIG_PATH . '/application.php')) {
    $appConfig = require CONFIG_PATH . '/application.php';
    if (!is_array($appConfig)) {
        error_log("Application config returned non-array: " . gettype($appConfig));
        $appConfig = [];
    }
    $config = array_merge($config, $appConfig);
}

// Load security configuration
if (file_exists(CONFIG_PATH . '/security.php')) {
    $securityConfig = require CONFIG_PATH . '/security.php';
    if (is_array($securityConfig)) {
        $config = array_merge($config, $securityConfig);
    }
}

// Include vendor autoloader for PSR interfaces FIRST
if (file_exists(APP_ROOT . '/vendor/autoload.php')) {
    require_once APP_ROOT . '/vendor/autoload.php';
}

// Psr\Log\LoggerInterface is now a declared dependency (psr/log is in
// composer.json's require), so the interface is always available.  The
// old fallback shim (app/core/LoggerInterfaceFallback.php) was a PSR-4
// compliance violation and is gone.

// Include core system files
require_once CORE_PATH . '/Autoloader.php';
// Register autoloader
\App\Core\Autoloader::getInstance()->register();

// SessionManager is now autoloaded
// require_once CORE_PATH . '/SessionManager.php';
if (file_exists(CORE_PATH . '/ErrorHandler.php')) {
    require_once CORE_PATH . '/ErrorHandler.php';
    \App\Core\ErrorHandler::initialize();
}
if (file_exists(CORE_PATH . '/SystemIntegration.php')) {
    require_once CORE_PATH . '/SystemIntegration.php';
}
// Database is autoloaded
// require_once CORE_PATH . '/Database.php';

// Include global helper functions
if (file_exists(APP_PATH . '/helpers.php')) {
    require_once APP_PATH . '/helpers.php';
}

// NOTE (S451): app/Helpers/env.php defines the global config() and route()
// helpers (app/helpers.php has env(), asset(), csrf_token() ... but NOT
// config()). It was only ever required from app/Core/Config.php, which is
// never loaded, so `config('app.name')` was an UNDEFINED FUNCTION - a fatal
// in Core\SEOOptimizer and Models\Pivot.
// It is loaded AFTER app/helpers.php on purpose: app/helpers.php owns the
// richer env() (boolean/null casting, quote stripping) and every function in
// env.php is function_exists-guarded, so only config() + route() are added.
if (file_exists(APP_PATH . '/Helpers/env.php')) {
    require_once APP_PATH . '/Helpers/env.php';
}

// Validate critical configuration after autoloader is ready
if (class_exists('App\Core\ConfigService')) {
    try {
        $configService = \App\Core\ConfigService::getInstance();
        
        // Validate required secrets in production
        if (defined('APP_ENV') && APP_ENV === 'production') {
            $requiredSecrets = [
                'JWT_SECRET' => 'JWT signing secret',
                'APP_KEY' => 'Application encryption key',
                'DB_PASS' => 'Database password',
                'SMTP_PASS' => 'SMTP password',
            ];
            
            foreach ($requiredSecrets as $key => $description) {
                $value = getenv($key) ?: ($_ENV[$key] ?? '');
                if (empty($value) || $value === 'generate-with-php-artisan-key-generate' || $value === 'your-secret-here') {
                    error_log("CRITICAL CONFIG: Missing or default $key ($description) in production!");
                    // Don't die in production - log and continue, but this should be fixed
                }
            }
        }
        
        // Validate database connection
        $dbConfig = $configService->getDatabaseConfig();
        if (empty($dbConfig['host']) || empty($dbConfig['database'])) {
            error_log("WARNING: Database configuration incomplete");
        }
    } catch (\Throwable $e) {
        error_log("Config validation error: " . $e->getMessage());
    }
}

// Global escaping helpers
if (!function_exists('e')) {
    function e($string, $flags = ENT_QUOTES, $encoding = 'UTF-8', $doubleEncode = true) {
        if (is_array($string) || is_object($string)) {
            return '';
        }
        return htmlspecialchars((string)$string, $flags, $encoding, $doubleEncode);
    }
}

if (!function_exists('h')) {
    function h($string, $flags = ENT_QUOTES, $encoding = 'UTF-8', $doubleEncode = true) {
        return e($string, $flags, $encoding, $doubleEncode);
    }
}

if (!function_exists('esc_url')) {
    function esc_url($url) {
        if (empty($url)) return '';
        return htmlspecialchars($url, ENT_QUOTES, 'UTF-8', false);
    }
}

if (!function_exists('esc_attr')) {
    function esc_attr($string) {
        return e($string, ENT_QUOTES);
    }
}

if (!function_exists('esc_html')) {
    function esc_html($string) {
        return e($string, ENT_QUOTES);
    }
}

// Canonical display title for a property row. user_properties has NO title
// column: associate/wizard forms type a title that is persisted in the
// metadata JSON (metadata.title), mobile owner listings keep the typed
// title directly in `name` (posted_by_type='owner'), and legacy rows only
// have the poster's personal name in `name` - so name is NEVER a safe
// default title. Priority: real title column -> metadata.title ->
// mobile owner `name` -> synthesized "Type in Location" label.
if (!function_exists('property_title')) {
    function property_title($row): string {
        if (!is_array($row)) {
            return 'Untitled';
        }
        $direct = trim((string)($row['title'] ?? ''));
        if ($direct !== '') {
            return $direct;
        }
        $meta = $row['metadata'] ?? null;
        if (is_string($meta) && $meta !== '') {
            $decoded = json_decode($meta, true);
            if (is_array($decoded)) {
                $meta = $decoded;
            }
        }
        if (is_array($meta)) {
            $metaTitle = trim((string)($meta['title'] ?? ''));
            if ($metaTitle !== '') {
                return $metaTitle;
            }
        }
        $name = trim((string)($row['name'] ?? ''));
        if (($row['posted_by_type'] ?? '') === 'owner' && $name !== '') {
            return $name;
        }
        $isAgri = is_array($meta) && (($meta['subtype'] ?? '') === 'agricultural_land');
        $type = trim((string)($row['property_type'] ?? ''));
        $typeLabel = $isAgri ? 'Agricultural Land' : ($type !== '' ? ucfirst(str_replace('_', ' ', $type)) : '');
        $loc = trim((string)($row['location'] ?? ($row['city_name'] ?? '')));
        if ($typeLabel === '' && $loc === '') {
            return $name !== '' ? $name : 'Untitled';
        }
        return ($typeLabel !== '' ? $typeLabel : 'Property') . ($loc !== '' ? ' in ' . $loc : '');
    }
}

// OPcache preload configuration for production
if (APP_ENV === 'production' && function_exists('opcache_compile_file')) {
    $preloadFiles = [
        APP_ROOT . '/config/bootstrap.php',
        APP_ROOT . '/config/database.php',
        APP_ROOT . '/config/cache.php',
        APP_ROOT . '/app/core/Database/Database.php',
        APP_ROOT . '/app/core/Http/Request.php',
        APP_ROOT . '/app/core/Http/Response.php',
        APP_ROOT . '/app/Http/Controllers/BaseController.php',
        APP_ROOT . '/app/Http/Controllers/Front/MarketplaceController.php',
        APP_ROOT . '/app/Http/Controllers/Front/PropertyPageController.php',
        APP_ROOT . '/app/Http/Controllers/Front/UserController.php',
        APP_ROOT . '/app/services/CacheService.php',
        APP_ROOT . '/app/services/MarketplaceService.php',
        APP_ROOT . '/app/services/NotificationService.php',
        APP_ROOT . '/app/Helpers/TranslationHelper.php',
        APP_ROOT . '/app/Helpers/ViewHelper.php',
    ];

    foreach ($preloadFiles as $file) {
        if (file_exists($file)) {
            opcache_compile_file($file);
        }
    }
}
?>