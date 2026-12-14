<?php
declare(strict_types=1);

/**
 * VnPayService
 * Tạo URL thanh toán VNPay Sandbox ký HMAC-SHA512 và xác thực chữ ký Return / IPN.
 * Khi dev chưa gắn VNPAY_TMN_CODE / VNPAY_HASH_SECRET, hỗ trợ trang mô phỏng Sandbox nội bộ ký HMAC local.
 */
class VnPayService
{
    public const MIN_AMOUNT_VND = 5000;
    public const MAX_AMOUNT_VND = 1000000000;
    public const PROVIDER_LIVE = 'VNPAY';
    public const PROVIDER_SANDBOX = 'VNPAY_SANDBOX';
    public const PROVIDER_LOCAL_SANDBOX = 'VNPAY_LOCAL_SANDBOX';

    private const DEFAULT_SANDBOX_URL = 'https://sandbox.vnpaytest.vn/paymentv2/vpcpay.html';
    private const ALLOWED_SANDBOX_HOSTS = ['sandbox.vnpaytest.vn', 'sandbox.vnpayment.vn'];
    private const ALLOWED_LIVE_HOSTS = ['pay.vnpay.vn', 'pay.vnpayment.vn'];
    private const ALLOWED_PAYMENT_PATH = '/paymentv2/vpcpay.html';

    public static function getConfig(): array
    {
        $integrations = require dirname(__DIR__) . DIRECTORY_SEPARATOR . 'config' . DIRECTORY_SEPARATOR . 'integrations.php';
        $cfg = $integrations['vnpay'] ?? [];

        return [
            'tmn_code' => trim((string) ($cfg['tmn_code'] ?? '')),
            'hash_secret' => trim((string) ($cfg['hash_secret'] ?? '')),
            'url' => trim((string) ($cfg['url'] ?? '')) ?: self::DEFAULT_SANDBOX_URL,
            'sandbox_enabled' => trim((string) ($cfg['sandbox_enabled'] ?? '0')),
            'sandbox_allowed_emails' => trim((string) ($cfg['sandbox_allowed_emails'] ?? '')),
        ];
    }

    public static function isAllowedPaymentUrl(string $rawUrl): bool
    {
        $clean = trim($rawUrl);
        if ($clean === '' || strpbrk($clean, "\r\n\t ") !== false) {
            return false;
        }
        $url = parse_url($clean);
        if (!is_array($url)) {
            return false;
        }
        $scheme = strtolower((string) ($url['scheme'] ?? ''));
        $host = strtolower((string) ($url['host'] ?? ''));
        $path = (string) ($url['path'] ?? '');
        $allowedHosts = array_merge(self::ALLOWED_SANDBOX_HOSTS, self::ALLOWED_LIVE_HOSTS);

        return $scheme === 'https'
            && in_array($host, $allowedHosts, true)
            && $path === self::ALLOWED_PAYMENT_PATH
            && !isset($url['user']) && !isset($url['pass'])
            && (!isset($url['port']) || $url['port'] === 443)
            && !isset($url['query']) && !isset($url['fragment']);
    }

    public static function isSandboxUrl(?string $rawUrl = null): bool
    {
        $target = $rawUrl !== null ? trim($rawUrl) : self::getConfig()['url'];
        if (!self::isAllowedPaymentUrl($target)) {
            return false;
        }
        $host = strtolower((string) (parse_url($target, PHP_URL_HOST) ?? ''));
        return in_array($host, self::ALLOWED_SANDBOX_HOSTS, true);
    }

    public static function isSandboxEnabled(): bool
    {
        $flag = strtolower(self::getConfig()['sandbox_enabled']);
        return in_array($flag, ['1', 'true', 'yes', 'on'], true);
    }

    public static function isSandboxMode(?PDO $pdo = null): bool
    {
        return (self::isConfigured() && self::isSandboxUrl()) || self::isLocalSandboxAllowed($pdo);
    }

    public static function ipnGatewayName(): string
    {
        return self::isSandboxUrl() ? 'vnpay_sandbox_ipn' : 'vnpay_ipn';
    }

    public static function resolveOrderProvider(?PDO $pdo = null): string
    {
        if (self::isConfigured()) {
            return self::isSandboxUrl() ? self::PROVIDER_SANDBOX : self::PROVIDER_LIVE;
        }
        if (self::isLocalSandboxAllowed($pdo)) {
            return self::PROVIDER_LOCAL_SANDBOX;
        }
        return self::PROVIDER_LIVE;
    }

    public static function isVnPayOrder(array $order): bool
    {
        $provider = strtoupper(trim((string) ($order['ewallet_provider'] ?? '')));
        return (string) ($order['payment_method'] ?? '') === 'ewallet'
            && in_array($provider, [self::PROVIDER_LIVE, self::PROVIDER_SANDBOX, self::PROVIDER_LOCAL_SANDBOX], true);
    }

    public static function isSandboxOrder(array $order): bool
    {
        $provider = strtoupper(trim((string) ($order['ewallet_provider'] ?? '')));
        if ((string) ($order['payment_method'] ?? '') === 'ewallet'
            && in_array($provider, [self::PROVIDER_SANDBOX, self::PROVIDER_LOCAL_SANDBOX], true)) {
            return true;
        }
        $txs = $order['payment_transactions'] ?? [];
        if (is_array($txs)) {
            foreach ($txs as $tx) {
                $gw = strtolower(trim((string) ($tx['gateway'] ?? '')));
                if (in_array($gw, ['vnpay_sandbox', 'vnpay_sandbox_ipn', 'vnpay_local_sandbox'], true)) {
                    return true;
                }
            }
        }
        return false;
    }

    public static function isLocalSandboxOrder(array $order): bool
    {
        return (string) ($order['payment_method'] ?? '') === 'ewallet'
            && strtoupper(trim((string) ($order['ewallet_provider'] ?? ''))) === self::PROVIDER_LOCAL_SANDBOX;
    }

    public static function isRemoteSandboxOrder(array $order): bool
    {
        return (string) ($order['payment_method'] ?? '') === 'ewallet'
            && strtoupper(trim((string) ($order['ewallet_provider'] ?? ''))) === self::PROVIDER_SANDBOX;
    }

    /**
     * Ma trận RBAC C05 cho VNPay Sandbox:
     * - Staff: KHÔNG được checkout, tạo đơn hoặc retry thanh toán.
     * - Guest: KHÔNG được dùng VNPay Sandbox.
     * - Admin: được dùng trong phạm vi QA/demo khi VNPAY_SANDBOX_ENABLED=1.
     * - Customer: CHỈ được dùng khi email nằm trong VNPAY_SANDBOX_ALLOWED_EMAILS.
     */
    public static function isUserAllowedForSandbox(?array $user): bool
    {
        if (!self::isSandboxEnabled() || !is_array($user)) {
            return false;
        }
        $role = strtolower(trim((string) ($user['role'] ?? '')));
        if ($role === 'staff') {
            return false;
        }
        if ($role === 'admin') {
            return true;
        }
        if ($role !== 'customer') {
            return false;
        }
        $email = strtolower(trim((string) ($user['email'] ?? '')));
        if ($email === '') {
            return false;
        }
        $rawAllowed = self::getConfig()['sandbox_allowed_emails'];
        if ($rawAllowed === '') {
            return false;
        }
        $allowedList = array_filter(array_map(
            static fn(string $item): string => strtolower(trim($item)),
            explode(',', $rawAllowed)
        ));
        return in_array($email, $allowedList, true);
    }

    public static function isConfigured(): bool
    {
        $cfg = self::getConfig();
        return preg_match('/^[A-Za-z0-9]{4,20}$/D', $cfg['tmn_code']) === 1
            && strlen($cfg['hash_secret']) >= 8
            && self::isAllowedPaymentUrl($cfg['url']);
    }

    public static function paymentReturnUrl(?array $user = null): ?string
    {
        if (!self::isConfigured()) {
            return null;
        }
        if (is_array($user) && strtolower(trim((string) ($user['role'] ?? ''))) === 'staff') {
            return null;
        }
        if (self::isSandboxUrl() && !self::isUserAllowedForSandbox($user)) {
            return null;
        }
        $url = App::absoluteUrl('?c=order&a=vnpayReturn');
        return $url !== null && str_starts_with($url, 'https://') ? $url : null;
    }

    public static function isCheckoutReady(?PDO $pdo = null, ?array $user = null): bool
    {
        if (is_array($user) && strtolower(trim((string) ($user['role'] ?? ''))) === 'staff') {
            return false;
        }
        return self::paymentReturnUrl($user) !== null || self::isLocalSandboxAllowed($pdo);
    }

    public static function canRetryOrder(array $order): bool
    {
        return self::isVnPayOrder($order)
            && (string) ($order['status'] ?? '') !== 'cancelled'
            && (string) ($order['payment_status'] ?? '') === 'pending_verify';
    }

    public static function isLocalSandboxAllowed(?PDO $pdo = null): bool
    {
        if (self::isConfigured()) {
            return false;
        }
        return class_exists('App') && App::isLocalDemoMode($pdo);
    }

    private static function localDevSecret(): string
    {
        $cfg = self::getConfig();
        if ($cfg['hash_secret'] !== '') {
            return $cfg['hash_secret'];
        }
        return hash('sha256', 'BAKEMATE_VNPAY_SANDBOX_DEV|' . __DIR__);
    }

    public static function signParams(array $params, string $secret): string
    {
        unset($params['vnp_SecureHash'], $params['vnp_SecureHashType']);
        ksort($params);

        $hashParts = [];
        foreach ($params as $key => $val) {
            if ($val === '' || $val === null) {
                continue;
            }
            $hashParts[] = urlencode((string) $key) . '=' . urlencode((string) $val);
        }

        return hash_hmac('sha512', implode('&', $hashParts), $secret);
    }

    public static function buildPaymentUrl(string $orderCode, int $amount, string $returnUrl, string $ipAddr = '127.0.0.1'): string
    {
        if (!self::isConfigured()) {
            return '';
        }
        if ($amount < self::MIN_AMOUNT_VND || $amount > self::MAX_AMOUNT_VND) {
            return '';
        }
        $cfg = self::getConfig();

        $cleanRef = preg_replace('/[^A-Z0-9-]/', '', strtoupper($orderCode)) ?: 'BMORDER';
        $safeAmount = $amount * 100;
        $now = time();

        $params = [
            'vnp_Version' => '2.1.0',
            'vnp_Command' => 'pay',
            'vnp_TmnCode' => $cfg['tmn_code'],
            'vnp_Amount' => (string) $safeAmount,
            'vnp_CreateDate' => date('YmdHis', $now),
            'vnp_CurrCode' => 'VND',
            'vnp_IpAddr' => $ipAddr !== '' ? $ipAddr : '127.0.0.1',
            'vnp_Locale' => 'vn',
            'vnp_OrderInfo' => 'Thanh toan don hang BakeMate ' . $cleanRef,
            'vnp_OrderType' => 'other',
            'vnp_ReturnUrl' => $returnUrl,
            'vnp_TxnRef' => $cleanRef,
            'vnp_ExpireDate' => date('YmdHis', $now + 900),
        ];

        $secureHash = self::signParams($params, $cfg['hash_secret']);
        ksort($params);

        return rtrim($cfg['url'], '?') . '?' . http_build_query($params) . '&vnp_SecureHash=' . $secureHash;
    }

    public static function buildSignedLocalReturnParams(string $orderCode, int $amount, string $responseCode = '00'): array
    {
        $cleanRef = preg_replace('/[^A-Z0-9-]/', '', strtoupper($orderCode)) ?: 'BMORDER';
        $isOk = ($responseCode === '00');
        $params = [
            'vnp_Amount' => (string) (max(0, $amount) * 100),
            'vnp_BankCode' => 'NCB',
            'vnp_CardType' => 'ATM',
            'vnp_OrderInfo' => 'Thanh toan don hang BakeMate ' . $cleanRef,
            'vnp_PayDate' => date('YmdHis'),
            'vnp_ResponseCode' => $responseCode,
            'vnp_TmnCode' => 'BAKEMATESB',
            'vnp_TransactionNo' => $isOk ? ('VNP' . date('ymdHis')) : '0',
            'vnp_TransactionStatus' => $isOk ? '00' : '02',
            'vnp_TxnRef' => $cleanRef,
            'vnp_SandboxMode' => 'local_dev',
        ];
        $params['vnp_SecureHash'] = self::signParams($params, self::localDevSecret());
        return $params;
    }

    public static function verifyReturnParams(array $rawParams, ?PDO $pdo = null): array
    {
        $vnpParams = [];
        foreach ($rawParams as $key => $val) {
            if (is_string($key) && str_starts_with($key, 'vnp_')) {
                $vnpParams[$key] = is_scalar($val) ? (string) $val : '';
            }
        }

        $receivedHash = strtolower(trim((string) ($vnpParams['vnp_SecureHash'] ?? '')));
        if ($receivedHash === '' || empty($vnpParams['vnp_TxnRef'])) {
            return ['valid_sig' => false, 'success' => false, 'message' => 'Thiếu chữ ký hoặc mã giao dịch VNPay.'];
        }

        $isLocalDev = ($vnpParams['vnp_SandboxMode'] ?? '') === 'local_dev' && self::isLocalSandboxAllowed($pdo);
        $cfg = self::getConfig();
        $secret = $isLocalDev ? self::localDevSecret() : $cfg['hash_secret'];
        if ($secret === '') {
            return ['valid_sig' => false, 'success' => false, 'message' => 'Chưa cấu hình VNPAY_HASH_SECRET để xác thực chữ ký.'];
        }

        $receivedTmn = trim((string) ($vnpParams['vnp_TmnCode'] ?? ''));
        $expectedTmn = $isLocalDev ? 'BAKEMATESB' : $cfg['tmn_code'];
        if ($expectedTmn === '' || $receivedTmn === '' || !hash_equals($expectedTmn, $receivedTmn)) {
            return [
                'valid_sig' => false,
                'success' => false,
                'error_code' => 'tmn_mismatch',
                'message' => 'Mã merchant VNPay (vnp_TmnCode) không khớp cấu hình hệ thống.',
            ];
        }

        $expectedHash = strtolower(self::signParams($vnpParams, $secret));
        if (!hash_equals($expectedHash, $receivedHash)) {
            return ['valid_sig' => false, 'success' => false, 'message' => 'Chữ ký bảo mật VNPay không hợp lệ (Invalid Signature).'];
        }

        $rawVnpAmt = trim((string) ($vnpParams['vnp_Amount'] ?? ''));
        $vndAmount = null;
        if (preg_match('/^\d+$/D', $rawVnpAmt) === 1) {
            if ($rawVnpAmt === '0') {
                $vndAmount = 0;
            } elseif (strlen($rawVnpAmt) >= 3 && str_ends_with($rawVnpAmt, '00')) {
                $vndStr = ltrim(substr($rawVnpAmt, 0, -2), '0');
                $vndStr = $vndStr === '' ? '0' : $vndStr;
                $validated = filter_var($vndStr, FILTER_VALIDATE_INT, ['options' => ['min_range' => 0, 'max_range' => 4294967295]]);
                if ($validated !== false) {
                    $vndAmount = (int) $validated;
                }
            }
        }

        $respCode = (string) ($vnpParams['vnp_ResponseCode'] ?? '');
        $txStatus = (string) ($vnpParams['vnp_TransactionStatus'] ?? $respCode);
        $isSuccess = ($respCode === '00' && $txStatus === '00');

        return [
            'valid_sig' => true,
            'success' => $isSuccess,
            'is_local_sandbox' => $isLocalDev,
            'is_sandbox' => $isLocalDev || self::isSandboxUrl(),
            'tmn_code' => $receivedTmn,
            'order_code' => (string) ($vnpParams['vnp_TxnRef'] ?? ''),
            'amount' => $vndAmount,
            'transaction_no' => trim((string) ($vnpParams['vnp_TransactionNo'] ?? '')),
            'response_code' => $respCode,
            'bank_code' => (string) ($vnpParams['vnp_BankCode'] ?? ''),
            'pay_date' => (string) ($vnpParams['vnp_PayDate'] ?? ''),
            'message' => $isSuccess
                ? 'Thanh toán qua cổng VNPay thành công.'
                : 'Giao dịch VNPay chưa hoàn tất (mã phản hồi: ' . $respCode . ').',
        ];
    }
}
