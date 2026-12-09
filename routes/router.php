<?php

/**
 * APS Dream Home - Router Class
 * Clean routing with consistent URI handling
 */
class Router
{
    public $routes = [];
    private $lastMethod;
    private $lastPath;

    public function __construct()
    {
        // Router initialized
    }

    public function get($path, $handler)
    {
        return $this->addRoute('GET', $path, $handler);
    }

    public function post($path, $handler)
    {
        return $this->addRoute('POST', $path, $handler);
    }

    /**
     * Register a route that matches any HTTP method (GET or POST)
     */
    public function any($path, $handler)
    {
        $this->addRoute('GET', $path, $handler);
        return $this->addRoute('POST', $path, $handler);
    }

    public function put($path, $handler)
    {
        return $this->addRoute('PUT', $path, $handler);
    }

    public function delete($path, $handler)
    {
        return $this->addRoute('DELETE', $path, $handler);
    }

    private function addRoute($method, $path, $handler)
    {
        // Store routes WITH leading slash for consistency
        if ($path !== '/' && !str_starts_with($path, '/')) {
            $path = '/' . $path;
        }

        $this->routes[$method][$path] = [
            'handler' => $handler,
            'middleware' => []
        ];

        $this->lastMethod = $method;
        $this->lastPath = $path;

        return $this;
    }

    public function middleware($middleware)
    {
        if ($this->lastMethod && $this->lastPath) {
            $this->routes[$this->lastMethod][$this->lastPath]['middleware'][] = $middleware;
        }
        return $this;
    }

    public function getRoutes()
    {
        return $this->routes;
    }

    public function dispatch($uri = null)
    {
        // RFC 9110 §9.3.2: HEAD responses MUST NOT carry a body. Map HEAD to GET
        // for route resolution and discard any output the handler produces.
        $rawMethod = $_SERVER['REQUEST_METHOD'] ?? 'GET';
        $isHead = $rawMethod === 'HEAD';
        if ($isHead) {
            $headBufferLevel = ob_get_level();
            ob_start();
            register_shutdown_function(static function () use ($headBufferLevel) {
                while (ob_get_level() > $headBufferLevel) { ob_end_clean(); }
            });
            $method = 'GET';
        } else {
            $method = $rawMethod;
        }

        // Step 1: Get URI
        if ($uri === null) {
            $uri = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?? '/';
        }
        $uri = (string) $uri;

        // Step 2: Strip /apsdreamhome prefix if present
        if (strpos($uri, '/apsdreamhome') === 0) {
            $uri = substr($uri, strlen('/apsdreamhome'));
            if (empty($uri)) $uri = '/';
        }

        // Step 2b: Strip /public prefix if present (from .htaccess rewrite)
        if (strpos($uri, '/public') === 0) {
            $uri = substr($uri, strlen('/public'));
            if (empty($uri)) $uri = '/';
        }

        // Step 3: Normalize double slashes to single
        $uri = preg_replace('#/+#', '/', $uri);

        // Step 4: Remove .php extension
        $uri = preg_replace('/\.php$/', '', $uri);

        // Step 5: Ensure leading slash for non-root URIs
        if ($uri !== '/' && !str_starts_with($uri, '/')) {
            $uri = '/' . $uri;
        }

        // Step 5b: Global CSRF validation for POST/PUT/DELETE
        if (in_array($_SERVER['REQUEST_METHOD'] ?? 'GET', ['POST', 'PUT', 'DELETE'])) {
            $excludedPaths = [
                '/subscribe',
                '/push/',
                '/api/',
                '/api/v2/mobile/',
                '/apsdreamhome/api/',
                '/ad-click/',
                '/register',
                '/login',
                '/logout',
                '/auth/',
                '/profile/photo/',
                '/associate/login',
                '/associate/register',
                '/associate/logout',
                '/associate/wallet/process-withdrawal',
                '/associate/wallet/purchase',
                '/associate/wallet/verify-payment',
                '/agent/wallet/purchase',
                '/agent/wallet/verify-payment',
                '/wallet/withdrawal/process',
                '/agent/login',
                '/agent/register',
                '/agent/logout',
                '/farmer/login',
                '/farmer/register',
                '/farmer/logout',
                '/employee/login',
                '/employee/register',
                '/employee/logout',
                '/ai/property-valuation/generate',
                '/apsdreamhome/api/',
                '/ai/',
                '/admin/ai/',
                '/admin/login',
                '/csp-report',
                '/webhook/',
                '/whatsapp-webhook',
                '/compare/',
                '/careers/submit-application',
                '/forgot-password',
                '/form/', // public CRM lead form submit (honeypot+throttle in handler; no visitor session)
                '/service-interest', // public interior/service inquiry (mobile JSON + web form; handler persists + validates name/phone)
                '/construction-services/inquiry', // public construction inquiry (same as above)
                '/reset-password',
                '/verify-otp',
                '/resend-otp',
                '/check-user',
                '/check-referrer',
                '/firebase-login',
                '/tenant-signup',
                '/track/',
                '/customer/journey/',
            ];
            $skip = false;
            foreach ($excludedPaths as $path) {
                if (strpos($uri, $path) === 0) {
                    $skip = true;
                    break;
                }
            }
            if (!$skip && class_exists('\App\Helpers\SecurityHelper')) {
                $token = $_POST['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
                if (!\App\Helpers\SecurityHelper::validateCsrfToken($token)) {
                    if (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest') {
                        header('Content-Type: application/json');
                        echo json_encode(['success' => false, 'error' => 'Invalid CSRF token']);
                        exit;
                    }
                    $_SESSION['error'] = 'Security token expired. Please try again.';
                    $referer = $_SERVER['HTTP_REFERER'] ?? '/';
                    header('Location: ' . $referer);
                    exit;
                }
            }
        }

        // Step 5c: Cross-origin guard for DESTRUCTIVE GET requests.
        //
        // S461: 25 admin routes were registered for GET but DELETE, TOGGLE,
        // SEND, APPROVE or CANCEL - for example
        //   /admin/drip-campaigns/delete
        //   /admin/marketing-campaigns/send/{id}
        //   /admin/mlm-realestate/bookings/{id}/approve
        //   /admin/api-keys/toggle/{id}
        // A GET is safe by definition, so any third-party page could trigger
        // them with a single <img src="..."> - CSRF with no token and no
        // same-origin check at all.  A live GET sweep even proved the risk:
        // it reached /admin/drip-campaigns/delete with an admin session and
        // would have deleted 5 rows.
        //
        // The POST CSRF gate above does not help here - it only runs for
        // POST/PUT/DELETE.  These routes have no POST twin either, so
       // rather than break the admin UI the router now refuses a
        // CROSS-ORIGIN GET on them:
        //   - Sec-Fetch-Site: cross-site  (every modern browser sends it)
        //   - a Referer whose host is not this host
        // A same-origin navigation - the admin clicking the button - is
        // unaffected, and a direct URL / bookmark is still allowed.
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'GET') {
            $destructiveGetPaths = [
                '#^/admin/app-feedback/[^/]+/delete$#',
                '#^/admin/auctions/delete/[^/]+$#',
                '#^/admin/blogs/comment/[^/]+/(delete|approve|reject)$#',
                '#^/admin/campaign-templates/delete/[^/]+$#',
                // S790: campaign launch mutates status + notifies the audience.
                '#^/admin/campaigns/[^/]+/launch$#',
                // S792: further mutating GETs confirmed by handler read — they
                // finalize auctions, fire NPS triggers, close surveys and
                // approve commissions. Cross-origin only; same-origin unaffected.
                '#^/admin/auctions/process-ending$#',
                '#^/admin/nps/process-triggers$#',
                '#^/admin/engagement/surveys/(activate|close)/[^/]+$#',
                '#^/admin/commission-manage/approve/[^/]+$#',
                '#^/admin/coding-challenges/delete/[^/]+$#',
                '#^/admin/crm/drip/[^/]+/delete$#',
                '#^/admin/drip-campaigns/(delete|toggle|process)$#',
                // S765: six more mutating GETs found by the admin audit — they
                // send mail, assign/close chats, start auctions, complete visits
                // and write usage history. Same cross-origin guard applies.
                '#^/admin/live-chat/(assign|close)$#',
                '#^/admin/auctions/start/[^/]+$#',
                '#^/admin/visits/complete$#',
                '#^/admin/saved-searches/apply/[^/]+$#',
                '#^/admin/faqs/[^/]+/delete$#',
                '#^/admin/financial-inquiries/[^/]+/delete$#',
                '#^/admin/gallery/[^/]+/destroy$#',
                '#^/admin/locations/(districts|states)/delete/[^/]+$#',
                '#^/admin/marketing-campaigns/(delete|send/[^/]+)$#',
                '#^/admin/property-alerts/delete$#',
                '#^/admin/voice-uploads/[^/]+/delete$#',
                '#^/admin/api-keys/toggle/[^/]+$#',
                '#^/admin/chatbot/train/toggle/[^/]+$#',
                '#^/admin/deal-pipeline/[^/]+/mark-(won|lost)$#',
                '#^/admin/mlm-realestate/bookings/[^/]+/approve$#',
                '#^/admin/property-allocations/[^/]+/cancel$#',
                '#^/user/upgrade-to-associate$#',
                // S804: employee attendance check-in/out are registered as GET
                // in routes/employee.php and resolve case-insensitively to
                // checkIn()/checkOut(), which INSERT/UPDATE employee_attendance.
                // No CSRF, no UI caller; canonical POST twins already exist in
                // routes/web.php. Cross-origin GET is refused (S463 contract).
                '#^/employee/(checkin|checkout)$#',
            ];

            foreach ($destructiveGetPaths as $destructivePattern) {
                if (!preg_match($destructivePattern, $uri)) {
                    continue;
                }

                $crossOrigin = false;
                $reason = '';

                $fetchSite = strtolower((string)($_SERVER['HTTP_SEC_FETCH_SITE'] ?? ''));
                if ($fetchSite === 'cross-site') {
                    $crossOrigin = true;
                    $reason = 'Sec-Fetch-Site: cross-site';
                }

                if (!$crossOrigin) {
                    $referer = (string)($_SERVER['HTTP_REFERER'] ?? '');
                    if ($referer !== '') {
                        $refHost = parse_url($referer, PHP_URL_HOST);
                        $ourHost = (string)($_SERVER['HTTP_HOST'] ?? '');
                        if ($refHost !== null && $ourHost !== '' && strcasecmp($refHost, $ourHost) !== 0) {
                            $crossOrigin = true;
                            $reason = 'Referer host ' . $refHost . ' != ' . $ourHost;
                        }
                    }
                }

                if ($crossOrigin) {
                    error_log("CROSS-ORIGIN-GET: blocked GET {$uri} ({$reason})");
                    if (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest') {
                        header('Content-Type: application/json', true, 403);
                        echo json_encode(['success' => false, 'error' => 'Cross-origin request blocked']);
                        exit;
                    }
                    http_response_code(403);
                    echo '403 Forbidden: cross-origin requests are not allowed for this action.';
                    exit;
                }
                break;
            }
        }

        // Step 5b: Global admin authentication gate
        // Every /admin/* route requires an authenticated session whose role is in
        // BaseController::ADMIN_ROLES. Controllers may still enforce stricter
        // per-route RBAC via requireAdmin(). /admin/login is exempt.
        if (preg_match('#^/admin(/|$)#', $uri) && !preg_match('#^/admin/login#', $uri)) {
            $gateRole = $_SESSION['admin_role'] ?? $_SESSION['role'] ?? '';
            $gateLoggedIn = isset($_SESSION['admin_id']) || isset($_SESSION['user_id'])
                || isset($_SESSION['associate_id']) || isset($_SESSION['agent_id'])
                || isset($_SESSION['employee_id']);
            if (!$gateLoggedIn || !in_array($gateRole, \App\Http\Controllers\BaseController::ADMIN_ROLES, true)) {
                error_log("ADMIN-GATE: blocked {$method} {$uri} role=" . ($gateRole ?: '(none)'));
                if (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest') {
                    header('Content-Type: application/json', true, 401);
                    echo json_encode(['success' => false, 'error' => 'Admin authentication required']);
                    exit;
                }
                $_SESSION['error'] = 'Admin access required';
                $base = defined('BASE_URL') ? rtrim(BASE_URL, '/') : '/apsdreamhome';
                // Authenticated non-admin roles land on their own portal home
                // instead of a login page they cannot use.
                header('Location: ' . $base . \App\Http\Controllers\BaseController::portalHomeForRole($gateRole));
                exit;
            }
        }

        // Step 6: Route lookup
        $routeData = null;
        $params = [];

        if (isset($this->routes[$method][$uri])) {
            // Exact match found
            $routeData = $this->routes[$method][$uri];
        } else {
            // Try dynamic route matching
            $matchedRoute = $this->matchDynamicRoute($method, $uri);
            if ($matchedRoute) {
                $routeData = $matchedRoute['route_data'];
                $params = $matchedRoute['params'];
            }
        }

        // S779: expose named route params to controllers. Several legacy
        // controllers call $this->getRouteParam($key), which used to be an
        // undefined method; the positional params are already in $params.
        $GLOBALS['route_params'] = $params;

        // Step 7: Handle no match
        if ($routeData === null) {
            $this->show404($method, $uri);
            return;
        }

        // Step 8: Get handler
        $handler = is_array($routeData) ? $routeData['handler'] : $routeData;
        $middlewareList = is_array($routeData) ? ($routeData['middleware'] ?? []) : [];

        // Step 9: Execute middleware
        foreach ($middlewareList as $middlewareClass) {
            if (class_exists($middlewareClass)) {
                $middleware = new $middlewareClass();
                if (method_exists($middleware, 'handle')) {
                    $request = \App\Core\Http\Request::createFromGlobals();
                    $middleware->handle($request, function ($req) {
                        return $req;
                    });
                }
            }
        }

        // Step 10: Execute handler
        if (is_callable($handler)) {
            if (!empty($params)) {
                $result = call_user_func_array($handler, $params);
            } else {
                $result = call_user_func($handler);
            }
            $this->emitReturnedResponse($result);
        } elseif (is_string($handler)) {
            if (strpos($handler, '@') !== false) {
                list($controller, $handlerMethod) = explode('@', $handler);

                // Resolve controller class and file path
                if (strpos($controller, 'App\\') === 0) {
                    $controllerClass = $controller;
                    $relativePath = substr($controller, 4);
                    $controllerFile = __DIR__ . '/../app/' . str_replace('\\', '/', $relativePath) . '.php';
                } elseif (strpos($controller, 'Admin\\') === 0) {
                    $controllerClass = "App\\Http\\Controllers\\Admin\\" . substr($controller, 6);
                    $controllerFile = __DIR__ . '/../app/Http/Controllers/Admin/' . substr(str_replace('\\', '/', $controller), 6) . '.php';
                } elseif (strpos($controller, 'Front\\') === 0) {
                    $controllerClass = "App\\Http\\Controllers\\Front\\" . substr($controller, 6);
                    $controllerFile = __DIR__ . '/../app/Http/Controllers/Front/' . substr(str_replace('\\', '/', $controller), 6) . '.php';
                } elseif (strpos($controller, 'Auth\\') === 0) {
                    $controllerClass = "App\\Http\\Controllers\\Auth\\" . substr($controller, 5);
                    $controllerFile = __DIR__ . '/../app/Http/Controllers/Auth/' . substr(str_replace('\\', '/', $controller), 5) . '.php';
                } elseif (strpos($controller, 'MLM\\') === 0) {
                    $controllerClass = "App\\Http\\Controllers\\MLM\\" . substr($controller, 4);
                    $controllerFile = __DIR__ . '/../app/Http/Controllers/MLM/' . substr(str_replace('\\', '/', $controller), 4) . '.php';
                } elseif (strpos($controller, 'AI\\') === 0) {
                    $controllerClass = "App\\Http\\Controllers\\AI\\" . substr($controller, 3);
                    $controllerFile = __DIR__ . '/../app/Http/Controllers/AI/' . substr(str_replace('\\', '/', $controller), 3) . '.php';
                } elseif (strpos($controller, 'Employee\\') === 0) {
                    $controllerClass = "App\\Http\\Controllers\\Employee\\" . substr($controller, 9);
                    $controllerFile = __DIR__ . '/../app/Http/Controllers/Employee/' . substr(str_replace('\\', '/', $controller), 9) . '.php';
                } elseif (strpos($controller, 'Api\\') === 0) {
                    $controllerClass = "App\\Http\\Controllers\\Api\\" . substr($controller, 4);
                    $controllerFile = __DIR__ . '/../app/Http/Controllers/Api/' . substr(str_replace('\\', '/', $controller), 4) . '.php';
                } elseif (strpos($controller, 'Property\\') === 0) {
                    $controllerClass = "App\\Http\\Controllers\\Property\\" . substr($controller, 9);
                    $controllerFile = __DIR__ . '/../app/Http/Controllers/Property/' . substr(str_replace('\\', '/', $controller), 9) . '.php';
                } elseif (strpos($controller, 'Tech\\') === 0) {
                    $controllerClass = "App\\Http\\Controllers\\Tech\\" . substr($controller, 5);
                    $controllerFile = __DIR__ . '/../app/Http/Controllers/Tech/' . substr(str_replace('\\', '/', $controller), 5) . '.php';
                } else {
                    // Try autoloader first (for classmap'd root-namespace controllers)
                    if (class_exists($controller)) {
                        $controllerClass = $controller;
                        $controllerFile = null;
                    } else {
                        $controllerClass = "App\\Http\\Controllers\\" . $controller;
                        $controllerFile = __DIR__ . '/../app/Http/Controllers/' . str_replace('\\', '/', $controller) . '.php';
                    }
                }

                if ($controllerFile === null || file_exists($controllerFile)) {
                    try {
                        // Load base controllers first
                        $baseController = __DIR__ . '/../app/Http/Controllers/BaseController.php';
                        $adminBaseController = __DIR__ . '/../app/Http/Controllers/AdminBaseController.php';
                        if (file_exists($baseController)) require_once $baseController;
                        if (file_exists($adminBaseController)) require_once $adminBaseController;

                        if ($controllerFile !== null) {
                            require_once $controllerFile;
                        }
                        $controllerInstance = new $controllerClass();

                        if (!empty($params)) {
                            $result = call_user_func_array([$controllerInstance, $handlerMethod], $params);
                        } else {
                            $result = $controllerInstance->$handlerMethod();
                        }
                        $this->emitReturnedResponse($result);
                    } catch (\Throwable $e) {
                        error_log("Controller error: " . $e->getMessage() . " in " . $e->getFile() . ":" . $e->getLine());
                        $this->show500($e->getMessage() . "\n" . $e->getTraceAsString());
                    } catch (\Error $e) {
                        error_log("Controller fatal: " . $e->getMessage() . " in " . $e->getFile() . ":" . $e->getLine());
                        $this->show500($e->getMessage() . "\n" . $e->getTraceAsString());
                    }
                } else {
                    error_log("Controller file not found: $controllerFile");
                    $this->show500("Controller not found: " . $controllerClass);
                }
            } else {
                call_user_func($handler);
            }
        }
    }

    /**
     * Emit a handler's returned value when the handler produced no output.
     *
     * Many controllers still `return` an array (e.g. ['success' => true, ...])
     * instead of echoing it. The router used to discard that value, so those
     * routes answered HTTP 200 with a 0-byte body (45 endpoints: employee
     * desks, marketing automation, careers, async tasks, ...). Emitting JSON
     * here fixes the whole family without touching every controller, and stays
     * inert for handlers that already rendered or echoed their response.
     */
    private function emitReturnedResponse($result): void
    {
        if ($result === null || headers_sent()) {
            return;
        }

        $buffered = ob_get_length();
        if ($buffered !== false && $buffered > 0) {
            return; // handler already produced output
        }

        if (is_array($result) || is_object($result)) {
            header('Content-Type: application/json');
            echo json_encode(
                $result,
                JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
            );
        } elseif (is_string($result) && $result !== '') {
            echo $result;
        }
    }

    /**
     * Render 404 error page using the template view
     */
    private function show404($method, $uri)
    {
        http_response_code(404);
        $errorView = __DIR__ . '/../app/views/errors/404.php';
        if (file_exists($errorView)) {
            include $errorView;
        } else {
            echo '<html><head>
    <meta name="viewport" content="width=device-width, initial-scale=1.0"><title>404</title></head><body class="style-2958">';
            echo '<h1>404</h1><p>' . htmlspecialchars($method . ' ' . $uri) . '</p></body></html>';
        }
    }

    /**
     * Render 500 error page using the template view
     */
    private function show500($error = '')
    {
        http_response_code(500);
        error_log("show500: " . $error);
        $errorView = __DIR__ . '/../app/views/errors/500.php';
        if (file_exists($errorView)) {
            include $errorView;
        } else {
            echo '<html><head><title>500</title></head><body class="style-2958">';
            echo '<h1>500 - Server Error</h1>';
            if (ini_get('display_errors')) {
                echo '<pre>' . htmlspecialchars($error) . '</pre>';
            }
            echo '</body></html>';
        }
    }

    /**
     * Match dynamic routes with parameters
     */
    private function matchDynamicRoute($method, $uri)
    {
        if (!isset($this->routes[$method])) {
            return null;
        }

        foreach ($this->routes[$method] as $route => $handler) {
            $pattern = preg_replace('/\{([^}]+)\}/', '([^/]+)', $route);
            $pattern = '#^' . $pattern . '$#';

            if (preg_match($pattern, $uri, $matches)) {
                array_shift($matches);
                return [
                    'route_data' => $handler,
                    'params' => $matches
                ];
            }
        }

        return null;
    }
}?>