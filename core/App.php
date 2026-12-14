<?php
declare(strict_types=1);

/**
 * App
 * Front Controller điều phối tuyến đường (?c=...&a=... và Clean URL),
 * quản lý Session, URL Helper, Asset Cache-busting và Escape XSS.
 */
class App
{
    private static ?string $rawBodyCache = null;

    private const CLEAN_ROUTES = [
        '' => ['home', 'index'],
        'index' => ['home', 'index'],
        'home' => ['home', 'index'],
        'about' => ['home', 'about'],
        'contact' => ['home', 'contact'],
        'blog' => ['home', 'blog'],
        'blog-detail' => ['home', 'blogDetail'],
        'tin-tuc' => ['home', 'blog'],
        'tin-tuc-chi-tiet' => ['home', 'blogDetail'],
        'products' => ['product', 'catalog'],
        'product-detail' => ['product', 'detail'],
        'wishlist' => ['product', 'wishlist'],
        'recipes' => ['recipe', 'index'],
        'recipe-detail' => ['recipe', 'detail'],
        'cart' => ['order', 'cart'],
        'checkout' => ['order', 'checkout'],
        'order-success' => ['order', 'orderSuccess'],
        'orders' => ['order', 'orders'],
        'casso-webhook' => ['order', 'cassoWebhook'],
        'sepay-webhook' => ['order', 'sepayWebhook'],
        'vnpay-sandbox' => ['order', 'vnpaySandbox'],
        'vnpay-local-complete' => ['order', 'vnpayLocalComplete'],
        'vnpay-return' => ['order', 'vnpayReturn'],
        'vnpay-ipn' => ['order', 'vnpayIpn'],
        'login' => ['auth', 'login'],
        'dang-nhap' => ['auth', 'login'],
        'register' => ['auth', 'register'],
        'dang-ky' => ['auth', 'register'],
        'forgot-password' => ['auth', 'forgotPassword'],
        'quen-mat-khau' => ['auth', 'forgotPassword'],
        'logout' => ['auth', 'logout'],
        'profile' => ['auth', 'profile'],
        'tai-khoan' => ['auth', 'profile'],
        'staff' => ['staff', 'index'],
        'admin' => ['admin', 'index'],
    ];

    private const CONTROLLER_MAP = [
        'home' => 'HomeController',
        'product' => 'ProductController',
        'recipe' => 'RecipeController',
        'order' => 'OrderController',
        'auth' => 'AuthController',
        'staff' => 'StaffController',
        'admin' => 'AdminController',
    ];

    public static function initSession(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            return;
        }

        $savePath = (string) ini_get('session.save_path');
        if ($savePath === '' || (!str_contains($savePath, ';') && (!is_dir($savePath) || !is_writable($savePath)))) {
            $fallbackDir = sys_get_temp_dir();
            if ($fallbackDir !== '' && is_dir($fallbackDir) && is_writable($fallbackDir)) {
                @session_save_path($fallbackDir);
            }
        }

        $base = self::basePath();
        $cookiePath = '/';
        if ($base !== '') {
            $encodedSegs = array_map('rawurlencode', explode('/', trim($base, '/')));
            $cookiePath = '/' . implode('/', $encodedSegs) . '/';
        }

        $isHttps = self::shouldUseSecureSessionCookie();
        session_set_cookie_params([
            'lifetime' => 0,
            'path' => $cookiePath,
            'domain' => '',
            'secure' => $isHttps,
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        session_name('BAKEMATESESSID');
        @session_start();
    }

    /**
     * Chỉ coi là môi trường phát triển cục bộ khi APP_ENV được cấu hình tường minh
     * thuộc local/dev/development/testing. Thiếu hoặc sai APP_ENV sẽ fail-closed sang production-like.
     */
    public static function isLocalDevEnv(): bool
    {
        $rawEnv = strtolower(trim((string) Env::get('APP_ENV', '')));
        return in_array($rawEnv, ['local', 'dev', 'development', 'testing'], true);
    }

    /**
     * Trả về true khi ứng dụng chạy ở môi trường triển khai (hoặc thiếu/sai APP_ENV).
     */
    public static function isProductionLikeEnv(): bool
    {
        return !self::isLocalDevEnv();
    }

    /**
     * Phân tích nghiêm ngặt APP_URL đã cấu hình. Trả về null nếu trống hoặc sai định dạng.
     * - Không chấp nhận ký tự điều khiển, khoảng trắng, backslash, userinfo, query, fragment, dot-segment.
     * - Ở môi trường production-like bắt buộc scheme https://; ở local tường minh cho phép http:// hoặc https://.
     *
     * @return array{scheme:string,host:string,port:?int,effective_port:int,path:string,origin:string}|null
     */
    public static function canonicalAppUrl(): ?array
    {
        $rawConfigured = (string) Env::get('APP_URL', '');
        if (preg_match('/[\x00-\x1F\x7F\\\\]/', $rawConfigured) === 1) {
            return null;
        }
        $configured = trim($rawConfigured);
        if ($configured === '' || preg_match('/\s/', $configured) === 1) {
            return null;
        }
        $parts = parse_url($configured);
        if (
            !is_array($parts)
            || isset($parts['user'])
            || isset($parts['pass'])
            || isset($parts['query'])
            || isset($parts['fragment'])
        ) {
            return null;
        }
        $scheme = strtolower((string) ($parts['scheme'] ?? ''));
        $host = strtolower(trim((string) ($parts['host'] ?? '')));
        $allowedSchemes = self::isProductionLikeEnv() ? ['https'] : ['http', 'https'];
        if (!in_array($scheme, $allowedSchemes, true) || !self::isValidHostname($host)) {
            return null;
        }
        $port = isset($parts['port']) ? (int) $parts['port'] : null;
        if ($port !== null && ($port < 1 || $port > 65535)) {
            return null;
        }

        $rawPath = (string) ($parts['path'] ?? '');
        if ($rawPath !== '') {
            if (
                str_contains($rawPath, '//')
                || preg_match('#(?:^|/)\.\.?(?:/|$)#', $rawPath) === 1
                || preg_match('#^/[A-Za-z0-9._~/%-]*$#', $rawPath) !== 1
            ) {
                return null;
            }
        }
        $path = rtrim($rawPath, '/');

        $defaultPort = $scheme === 'https' ? 443 : 80;
        $effectivePort = $port ?? $defaultPort;
        $portSuffix = ($port !== null && $port !== $defaultPort) ? ':' . $port : '';

        return [
            'scheme' => $scheme,
            'host' => $host,
            'port' => $port,
            'effective_port' => $effectivePort,
            'path' => $path,
            'origin' => $scheme . '://' . $host . $portSuffix,
        ];
    }

    /**
     * Xác thực tên miền/IPv4 chuẩn (chặn Host header độc hại chứa ký tự lạ/CRLF/userinfo).
     */
    private static function isValidHostname(string $host): bool
    {
        if ($host === '' || strlen($host) > 253) {
            return false;
        }
        if (filter_var($host, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4) !== false) {
            return true;
        }
        return preg_match('/^[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?(?:\.[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?)*$/i', $host) === 1;
    }

    /**
     * Chỉ tin cậy tiêu đề proxy chuyển tiếp khi:
     * 1) TRUST_PROXY_HEADERS=1/true/yes/on được bật chủ động;
     * 2) TRUSTED_PROXY_IPS KHÔNG rỗng và chứa danh sách IP hợp lệ;
     * 3) REMOTE_ADDR là IP hợp lệ khớp chính xác danh sách TRUSTED_PROXY_IPS.
     * Mặc định fail-closed (false).
     */
    public static function isTrustedProxyRequest(): bool
    {
        $flag = strtolower(trim((string) Env::get('TRUST_PROXY_HEADERS', '')));
        if (!in_array($flag, ['1', 'true', 'yes', 'on'], true)) {
            return false;
        }
        $allowRaw = trim((string) Env::get('TRUSTED_PROXY_IPS', ''));
        if ($allowRaw === '') {
            return false;
        }
        $remoteIp = trim((string) ($_SERVER['REMOTE_ADDR'] ?? ''));
        if ($remoteIp === '' || filter_var($remoteIp, FILTER_VALIDATE_IP) === false) {
            return false;
        }
        $allowed = [];
        foreach (explode(',', $allowRaw) as $entry) {
            $ip = trim($entry);
            if ($ip !== '' && filter_var($ip, FILTER_VALIDATE_IP) !== false) {
                $allowed[] = $ip;
            }
        }
        return !empty($allowed) && in_array($remoteIp, $allowed, true);
    }

    /**
     * Kiểm tra kết nối truyền tải thực tế có đang dùng HTTPS hay không.
     * KHÔNG dùng APP_URL để suy đoán transport thực tế; từ chối X-Forwarded-Proto đa giá trị hoặc sai định dạng.
     */
    public static function isHttpsRequest(): bool
    {
        $httpsVal = strtolower(trim((string) ($_SERVER['HTTPS'] ?? '')));
        if ($httpsVal !== '' && $httpsVal !== 'off' && $httpsVal !== '0') {
            return true;
        }
        if ((int) ($_SERVER['SERVER_PORT'] ?? 0) === 443) {
            return true;
        }
        if (strtolower(trim((string) ($_SERVER['REQUEST_SCHEME'] ?? ''))) === 'https') {
            return true;
        }

        if (self::isTrustedProxyRequest()) {
            $xfpRaw = trim((string) ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? ''));
            if ($xfpRaw !== '' && !str_contains($xfpRaw, ',')) {
                $proto = strtolower($xfpRaw);
                if ($proto === 'https') {
                    return true;
                }
                if ($proto === 'http') {
                    return false;
                }
            }
        }

        return false;
    }

    /**
     * Chính sách cờ Secure cho Session Cookie:
     * - Luôn bật true trên kết nối HTTPS thực tế, môi trường production-like (bắt buộc HTTPS công khai)
     *   hoặc khi APP_URL cấu hình https://.
     * - Chỉ cho phép false khi chạy local tường minh qua HTTP thuần.
     */
    public static function shouldUseSecureSessionCookie(): bool
    {
        if (self::isHttpsRequest() || self::isProductionLikeEnv()) {
            return true;
        }
        $appUrl = self::canonicalAppUrl();
        return $appUrl !== null && $appUrl['scheme'] === 'https';
    }

    /**
     * Trả về Origin chuẩn (scheme, host, effective_port) phục vụ kiểm tra Same-Origin
     * và tạo URL callback thanh toán.
     * - Ở môi trường production-like: BẮT BUỘC APP_URL HTTPS hợp lệ, TUYỆT ĐỐI không fallback sang HTTP_HOST.
     * - Ở môi trường local tường minh: ưu tiên APP_URL nếu có; chỉ dùng HTTP_HOST hợp lệ khi APP_URL trống.
     *
     * @return array{valid:bool,scheme:string,host:string,effective_port:int,origin:string,source:string}
     */
    public static function canonicalOrigin(): array
    {
        $rawAppUrl = trim((string) Env::get('APP_URL', ''));
        if (self::isProductionLikeEnv()) {
            $parsed = self::canonicalAppUrl();
            if ($parsed === null) {
                return [
                    'valid' => false,
                    'scheme' => '',
                    'host' => '',
                    'effective_port' => 0,
                    'origin' => '',
                    'source' => 'missing_or_invalid_prod_app_url',
                ];
            }
            return [
                'valid' => true,
                'scheme' => $parsed['scheme'],
                'host' => $parsed['host'],
                'effective_port' => $parsed['effective_port'],
                'origin' => $parsed['origin'],
                'source' => 'app_url',
            ];
        }

        if ($rawAppUrl !== '') {
            $parsed = self::canonicalAppUrl();
            if ($parsed === null) {
                return ['valid' => false, 'scheme' => '', 'host' => '', 'effective_port' => 0, 'origin' => '', 'source' => 'invalid_app_url'];
            }
            return [
                'valid' => true,
                'scheme' => $parsed['scheme'],
                'host' => $parsed['host'],
                'effective_port' => $parsed['effective_port'],
                'origin' => $parsed['origin'],
                'source' => 'app_url',
            ];
        }

        $rawHost = trim((string) ($_SERVER['HTTP_HOST'] ?? ''));
        if ($rawHost === '' || preg_match('/[\x00-\x1F\x7F\s\/\\\\@]/', $rawHost) === 1) {
            return ['valid' => false, 'scheme' => '', 'host' => '', 'effective_port' => 0, 'origin' => '', 'source' => 'invalid_host'];
        }
        $parsedHost = parse_url('http://' . $rawHost);
        if (!is_array($parsedHost) || isset($parsedHost['user']) || isset($parsedHost['pass']) || isset($parsedHost['path']) || isset($parsedHost['query']) || isset($parsedHost['fragment'])) {
            return ['valid' => false, 'scheme' => '', 'host' => '', 'effective_port' => 0, 'origin' => '', 'source' => 'invalid_host'];
        }
        $host = strtolower(trim((string) ($parsedHost['host'] ?? '')));
        if (!self::isValidHostname($host)) {
            return ['valid' => false, 'scheme' => '', 'host' => '', 'effective_port' => 0, 'origin' => '', 'source' => 'invalid_host'];
        }
        $port = isset($parsedHost['port']) ? (int) $parsedHost['port'] : null;
        if ($port !== null && ($port < 1 || $port > 65535)) {
            return ['valid' => false, 'scheme' => '', 'host' => '', 'effective_port' => 0, 'origin' => '', 'source' => 'invalid_host'];
        }

        $scheme = self::isHttpsRequest() ? 'https' : 'http';
        $defaultPort = $scheme === 'https' ? 443 : 80;
        $effectivePort = $port ?? $defaultPort;
        $portSuffix = ($port !== null && $port !== $defaultPort) ? ':' . $port : '';

        return [
            'valid' => true,
            'scheme' => $scheme,
            'host' => $host,
            'effective_port' => $effectivePort,
            'origin' => $scheme . '://' . $host . $portSuffix,
            'source' => 'http_host',
        ];
    }

    /**
     * Xác thực tiêu đề Origin theo canonicalOrigin() với cơ chế fail-closed:
     * - Từ chối ngay nếu canonicalOrigin() không hợp lệ (kể cả khi thiếu Origin).
     * - Ở môi trường production-like: bắt buộc có Origin hợp lệ (trừ khi $requireHeader = false).
     * - Từ chối mọi Origin có userinfo, path, query, fragment, ký tự điều khiển hoặc lệch scheme/host/cổng.
     */
    public static function verifySameOriginHeader(?string $originHeader, ?bool $requireHeader = null): bool
    {
        $canonical = self::canonicalOrigin();
        if (!$canonical['valid']) {
            return false;
        }

        $mustHaveHeader = $requireHeader ?? self::isProductionLikeEnv();
        $rawOrigin = (string) ($originHeader ?? '');
        if (preg_match('/[\x00-\x1F\x7F\\\\]/', $rawOrigin) === 1) {
            return false;
        }
        $origin = trim($rawOrigin);
        if ($origin === '') {
            return !$mustHaveHeader;
        }
        if (preg_match('/\s/', $origin) === 1) {
            return false;
        }

        $parsed = parse_url($origin);
        if (
            !is_array($parsed)
            || isset($parsed['user'])
            || isset($parsed['pass'])
            || isset($parsed['path'])
            || isset($parsed['query'])
            || isset($parsed['fragment'])
        ) {
            return false;
        }

        $originScheme = strtolower((string) ($parsed['scheme'] ?? ''));
        $originHost = strtolower(trim((string) ($parsed['host'] ?? '')));
        if (!in_array($originScheme, ['http', 'https'], true) || !self::isValidHostname($originHost)) {
            return false;
        }

        $originPort = isset($parsed['port']) ? (int) $parsed['port'] : null;
        if ($originPort !== null && ($originPort < 1 || $originPort > 65535)) {
            return false;
        }
        $defaultPort = $originScheme === 'https' ? 443 : 80;
        $effectivePort = $originPort ?? $defaultPort;

        return $originScheme === $canonical['scheme']
            && $originHost === $canonical['host']
            && $effectivePort === $canonical['effective_port'];
    }

    /**
     * Xây dựng URL tuyệt đối an toàn dựa trên canonicalOrigin() + url().
     * Trả về null (fail-closed) nếu cấu hình canonicalOrigin() không hợp lệ.
     */
    public static function absoluteUrl(string $path = ''): ?string
    {
        $originInfo = self::canonicalOrigin();
        if (!$originInfo['valid']) {
            return null;
        }
        return $originInfo['origin'] . self::url($path);
    }

    public static function getRawBody(): string
    {
        if (self::$rawBodyCache === null) {
            $raw = @file_get_contents('php://input');
            self::$rawBodyCache = is_string($raw) ? $raw : '';
        }
        return self::$rawBodyCache;
    }

    /**
     * Chế độ Demo cục bộ bắt buộc bật chủ động (positive opt-in):
     *  1) BAKEMATE_LOCAL_DEMO=1/true
     *  2) Môi trường localhost & APP_ENV=local
     *  3) CSDL cô lập (SQLite cục bộ hoặc schema db_bakemate_demo* / db_bakemate_qa*), tuyệt đối không phải db_bakemate thật.
     */
    public static function isLocalDemoMode(?PDO $pdo = null): bool
    {
        $flag = strtolower(trim((string) (class_exists('Env') ? Env::get('BAKEMATE_LOCAL_DEMO', '') : (getenv('BAKEMATE_LOCAL_DEMO') ?: ''))));
        if (!in_array($flag, ['1', 'true', 'yes', 'on'], true)) {
            return false;
        }

        $appEnv = strtolower(trim((string) (class_exists('Env') ? Env::get('APP_ENV', 'local') : (getenv('APP_ENV') ?: 'local'))));
        if ($appEnv !== 'local') {
            return false;
        }

        $dbCfg = require dirname(__DIR__) . DIRECTORY_SEPARATOR . 'config' . DIRECTORY_SEPARATOR . 'database.php';
        if (strtolower(trim((string) ($dbCfg['mode'] ?? ''))) !== 'localhost') {
            return false;
        }

        $effectivePdo = $pdo;
        if ($effectivePdo === null && class_exists('Database') && Database::hasActiveConnection()) {
            $effectivePdo = Database::getExistingInstance();
        }

        // Bắt buộc phải có kết nối PDO cô lập thực tế; tuyệt đối không bật demo chỉ dựa vào chuỗi cấu hình.
        if ($effectivePdo === null) {
            return false;
        }

        $driver = strtolower((string) $effectivePdo->getAttribute(PDO::ATTR_DRIVER_NAME));
        if ($driver === 'sqlite') {
            return true;
        }
        if ($driver === 'mysql') {
            try {
                $activeDb = strtolower(trim((string) $effectivePdo->query('SELECT DATABASE()')->fetchColumn()));
                return preg_match('/^db_bakemate_(?:demo|qa)[a-z0-9_]*$/', $activeDb) === 1;
            } catch (Throwable) {
                return false;
            }
        }
        return false;
    }

    public static function basePath(): string
    {
        $parsedAppUrl = self::canonicalAppUrl();
        if ($parsedAppUrl !== null) {
            return $parsedAppUrl['path'];
        }
        $scriptName = str_replace('\\', '/', (string) ($_SERVER['SCRIPT_NAME'] ?? '/index.php'));
        $dir = str_replace('\\', '/', dirname($scriptName));
        if ($dir === '/' || $dir === '.' || $dir === '\\') {
            return '';
        }
        return rtrim($dir, '/');
    }

    public static function url(string $path = ''): string
    {
        $base = self::basePath();
        $clean = ltrim($path, '/');
        if ($clean === '') {
            return $base === '' ? '/' : $base . '/';
        }
        if (str_starts_with($clean, '?')) {
            return ($base === '' ? '' : $base) . '/index.php' . $clean;
        }
        return ($base === '' ? '' : $base) . '/' . $clean;
    }

    public static function asset(string $relativePath): string
    {
        $clean = ltrim($relativePath, '/');
        if (!str_starts_with($clean, 'public/')) {
            $publicCandidate = 'public/' . $clean;
            $full = dirname(__DIR__) . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $publicCandidate);
            if (is_file($full)) {
                $clean = $publicCandidate;
            }
        }
        $fullPath = dirname(__DIR__) . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $clean);
        $version = is_file($fullPath) ? '?v=' . filemtime($fullPath) : '';
        return self::url($clean) . $version;
    }

    public static function e(mixed $value): string
    {
        return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
    }

    public static function isAjaxRequest(): bool
    {
        $requestedWith = strtolower((string) ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? ''));
        $accept = strtolower((string) ($_SERVER['HTTP_ACCEPT'] ?? ''));
        $contentType = strtolower((string) ($_SERVER['CONTENT_TYPE'] ?? ''));
        $action = (string) ($_GET['a'] ?? '');

        return $requestedWith === 'xmlhttprequest'
            || str_contains($accept, 'application/json')
            || str_contains($contentType, 'application/json')
            || str_starts_with($action, 'ajax');
    }

    public static function formatCurrency(int|float|string $amount): string
    {
        return number_format((float) $amount, 0, ',', '.') . ' ₫';
    }

    public static function resolveRoute(): array
    {
        $c = trim((string) ($_GET['c'] ?? ''));
        $a = trim((string) ($_GET['a'] ?? ''));

        if ($c !== '') {
            $c = strtolower($c);
            $a = $a !== '' ? $a : 'index';
            return [$c, $a];
        }

        $routeParam = trim((string) ($_GET['route'] ?? ''), '/');
        if ($routeParam === '') {
            $uriPath = (string) parse_url((string) ($_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_PATH);
            $base = self::basePath();
            if ($base !== '' && str_starts_with($uriPath, $base)) {
                $uriPath = substr($uriPath, strlen($base));
            }
            $routeParam = trim($uriPath, '/');
            if ($routeParam === 'index.php') {
                $routeParam = '';
            }
        }

        $routeKey = strtolower($routeParam);
        $routeKey = preg_replace('/\.php$/', '', $routeKey) ?? $routeKey;

        if (isset(self::CLEAN_ROUTES[$routeKey])) {
            return self::CLEAN_ROUTES[$routeKey];
        }

        // Hỗ trợ dạng ?route=controller/action
        if (str_contains($routeParam, '/')) {
            $parts = explode('/', $routeParam, 2);
            $segC = strtolower(trim($parts[0]));
            $segA = trim($parts[1]);
            if (isset(self::CONTROLLER_MAP[$segC])) {
                return [$segC, $segA !== '' ? $segA : 'index'];
            }
        }

        return ['home', 'notFound'];
    }

    public function dispatch(): void
    {
        [$controllerKey, $action] = self::resolveRoute();
        $controllerClass = self::CONTROLLER_MAP[$controllerKey] ?? 'HomeController';
        if (!isset(self::CONTROLLER_MAP[$controllerKey])) {
            $action = 'notFound';
        }

        $controllerFile = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'controllers' . DIRECTORY_SEPARATOR . $controllerClass . '.php';
        if (!is_file($controllerFile)) {
            http_response_code(404);
            echo 'Controller not found.';
            return;
        }
        require_once $controllerFile;

        $controller = new $controllerClass();
        if (str_starts_with($action, '__') || !method_exists($controller, $action) || !is_callable([$controller, $action])) {
            $action = 'notFound';
            $controller = new HomeController();
        }

        $routePermissionKey = $controllerKey . '.' . $action;
        if (!str_starts_with($action, 'ajax')) {
            Rbac::checkPagePermission($routePermissionKey);
        }

        $controller->{$action}();
    }
}
