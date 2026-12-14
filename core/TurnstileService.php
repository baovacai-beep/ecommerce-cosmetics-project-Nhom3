<?php
declare(strict_types=1);

/**
 * TurnstileService
 * Xác thực Cloudflare Turnstile chống spam/bot theo nguyên tắc fail-closed:
 *  - Ngoài chế độ Demo cục bộ (App::isLocalDemoMode), thiếu Secret Key hoặc lỗi kết nối đều từ chối.
 *  - Hỗ trợ tiêm httpTransport cho kiểm thử mock/fixture cục bộ không gọi mạng ngoài.
 */
class TurnstileService
{
    private const VERIFY_URL = 'https://challenges.cloudflare.com/turnstile/v0/siteverify';

    /** @var callable|null */
    private static $httpTransport = null;

    public static function setHttpTransport(?callable $transport): void
    {
        self::$httpTransport = $transport;
    }

    public static function verify(?string $token, ?string $remoteIp = null, ?PDO $pdo = null): bool
    {
        $integrations = require dirname(__DIR__) . DIRECTORY_SEPARATOR . 'config' . DIRECTORY_SEPARATOR . 'integrations.php';
        $secret = trim((string) ($integrations['turnstile']['secret_key'] ?? ''));
        $isLocalDemo = class_exists('App') && App::isLocalDemoMode($pdo);

        if ($secret === '') {
            if ($isLocalDemo) {
                return true;
            }
            error_log('TurnstileService: TURNSTILE_SECRET_KEY is missing outside local demo mode (fail-closed).');
            return false;
        }

        $cleanToken = trim((string) $token);
        if ($cleanToken === '' || strlen($cleanToken) > 2048) {
            return false;
        }

        $payload = [
            'secret' => $secret,
            'response' => $cleanToken,
            'remoteip' => (string) ($remoteIp ?? $_SERVER['REMOTE_ADDR'] ?? ''),
        ];

        if (self::$httpTransport !== null) {
            $res = (array) call_user_func(self::$httpTransport, self::VERIFY_URL, $payload);
            $httpCode = (int) ($res['http_code'] ?? 0);
            $curlErr = (int) ($res['curl_errno'] ?? 0);
            $raw = $res['body'] ?? '';
        } else {
            if (!function_exists('curl_init')) {
                error_log('TurnstileService: cURL extension unavailable (fail-closed).');
                return false;
            }

            $ch = curl_init(self::VERIFY_URL);
            curl_setopt_array($ch, [
                CURLOPT_POST => true,
                CURLOPT_POSTFIELDS => http_build_query($payload),
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_CONNECTTIMEOUT => 4,
                CURLOPT_TIMEOUT => 6,
                CURLOPT_SSL_VERIFYPEER => true,
                CURLOPT_SSL_VERIFYHOST => 2,
            ]);
            $raw = curl_exec($ch);
            $curlErr = curl_errno($ch);
            $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);
        }

        if ($curlErr !== 0 || $httpCode !== 200 || !is_string($raw) || $raw === '') {
            error_log('TurnstileService: siteverify failed (http=' . $httpCode . ', curl_errno=' . $curlErr . ').');
            return false;
        }

        $json = json_decode($raw, true);
        return is_array($json) && ($json['success'] ?? false) === true;
    }
}
