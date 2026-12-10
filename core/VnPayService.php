<?php
declare(strict_types=1);

/**
 * VnPayService
 * Tạo URL thanh toán VNPay Sandbox ký HMAC-SHA512 và xác thực chữ ký Return / IPN.
 * Khi dev chưa gắn VNPAY_TMN_CODE / VNPAY_HASH_SECRET, hỗ trợ trang mô phỏng Sandbox nội bộ ký HMAC local.
 */
class VnPayService
{
    private const DEFAULT_SANDBOX_URL = 'https://sandbox.vnpayment.vn/paymentv2/vpcpay.html';

    public static function getConfig(): array
    {
        $integrations = require dirname(__DIR__) . DIRECTORY_SEPARATOR . 'config' . DIRECTORY_SEPARATOR . 'integrations.php';
        $cfg = $integrations['vnpay'] ?? [];

        return [
            'tmn_code' => trim((string) ($cfg['tmn_code'] ?? '')),
            'hash_secret' => trim((string) ($cfg['hash_secret'] ?? '')),
            'url' => trim((string) ($cfg['url'] ?? '')) ?: self::DEFAULT_SANDBOX_URL,
        ];
    }

    public static function isConfigured(): bool
    {
        $cfg = self::getConfig();
        $url = parse_url($cfg['url']);
        $host = is_array($url) ? strtolower((string) ($url['host'] ?? '')) : '';
        return preg_match('/^[A-Za-z0-9]{4,20}$/D', $cfg['tmn_code']) === 1
            && strlen($cfg['hash_secret']) >= 8
            && is_array($url)
            && strtolower((string) ($url['scheme'] ?? '')) === 'https'
            && ($host === 'vnpayment.vn' || str_ends_with($host, '.vnpayment.vn'))
            && str_starts_with((string) ($url['path'] ?? ''), '/')
            && !isset($url['user']) && !isset($url['pass'])
            && (!isset($url['port']) || $url['port'] === 443)
            && !isset($url['query']) && !isset($url['fragment']);
    }

    public static function paymentReturnUrl(): ?string
    {
        if (!self::isConfigured()) {
            return null;
        }
        $url = App::absoluteUrl('?c=order&a=vnpayReturn');
        return $url !== null && str_starts_with($url, 'https://') ? $url : null;
    }

    public static function isCheckoutReady(?PDO $pdo = null): bool
    {
        return self::paymentReturnUrl() !== null || self::isLocalSandboxAllowed($pdo);
    }

    public static function canRetryOrder(array $order): bool
    {
        return (string) ($order['payment_method'] ?? '') === 'ewallet'
            && strtoupper(trim((string) ($order['ewallet_provider'] ?? ''))) === 'VNPAY'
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
        $cfg = self::getConfig();
        if ($cfg['tmn_code'] === '' || $cfg['hash_secret'] === '') {
            return '';
        }

        $cleanRef = preg_replace('/[^A-Z0-9-]/', '', strtoupper($orderCode)) ?: 'BMORDER';
        $safeAmount = max(1000, $amount) * 100;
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
        $secret = $isLocalDev ? self::localDevSecret() : self::getConfig()['hash_secret'];
        if ($secret === '') {
            return ['valid_sig' => false, 'success' => false, 'message' => 'Chưa cấu hình VNPAY_HASH_SECRET để xác thực chữ ký.'];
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
