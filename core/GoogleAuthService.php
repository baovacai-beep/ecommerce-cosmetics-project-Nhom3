<?php
declare(strict_types=1);

/**
 * GoogleAuthService
 * Xác thực nghiêm ngặt Google OAuth cho cả luồng ID Token và Access Token:
 *  - Bắt buộc đối chiếu aud/azp với GOOGLE_CLIENT_ID đã cấu hình.
 *  - Kiểm tra issuer (iss), hạn dùng (exp / expires_in) và email_verified nghiêm ngặt.
 *  - Giới hạn timeout cURL hữu hạn và hỗ trợ tiêm httpTransport cho kiểm thử mock cục bộ.
 */
class GoogleAuthService
{
    private const TOKENINFO_URL = 'https://oauth2.googleapis.com/tokeninfo';
    private const USERINFO_URL = 'https://www.googleapis.com/oauth2/v3/userinfo';
    private const VALID_ISSUERS = ['accounts.google.com', 'https://accounts.google.com'];

    /** @var callable|null */
    private static $httpTransport = null;

    public static function setHttpTransport(?callable $transport): void
    {
        self::$httpTransport = $transport;
    }

    public static function getConfiguredClientId(): string
    {
        $integrations = require dirname(__DIR__) . DIRECTORY_SEPARATOR . 'config' . DIRECTORY_SEPARATOR . 'integrations.php';
        return trim((string) ($integrations['google_oauth']['client_id'] ?? ''));
    }

    public static function isEmailVerified(mixed $value): bool
    {
        if ($value === true || $value === 1) {
            return true;
        }
        if (is_string($value)) {
            $norm = strtolower(trim($value));
            return $norm === 'true' || $norm === '1';
        }
        return false;
    }

    public static function isGoogleManagedEmail(string $email, string $hostedDomain = ''): bool
    {
        $cleanEmail = strtolower(trim($email));
        $atPos = strrpos($cleanEmail, '@');
        if ($atPos === false) {
            return false;
        }
        $domain = substr($cleanEmail, $atPos + 1);
        if (in_array($domain, ['gmail.com', 'googlemail.com'], true)) {
            return true;
        }
        $cleanHd = strtolower(trim($hostedDomain));
        return $cleanHd !== '' && hash_equals($domain, $cleanHd);
    }

    /**
     * Xác thực credential (ID token) hoặc access_token từ Google.
     *
     * @return array{ok:bool, code?:int, error_key?:string, message?:string, email?:string, full_name?:string, sub?:string, hd?:string, is_google_managed?:bool, token_type?:string}
     */
    public static function verifyIdentity(string $credential = '', string $accessToken = ''): array
    {
        $clientId = self::getConfiguredClientId();
        if ($clientId === '') {
            return [
                'ok' => false,
                'code' => 503,
                'error_key' => 'not_configured',
                'message' => 'Tính năng đăng nhập Google hiện chưa sẵn sàng trên hệ thống.',
            ];
        }

        $cleanCred = trim($credential);
        $cleanAccess = trim($accessToken);

        if ($cleanCred !== '') {
            return self::verifyIdToken($cleanCred, $clientId);
        }
        if ($cleanAccess !== '') {
            return self::verifyAccessToken($cleanAccess, $clientId);
        }

        return [
            'ok' => false,
            'code' => 422,
            'error_key' => 'missing_token',
            'message' => 'Không nhận được mã xác thực từ Google.',
        ];
    }

    private static function verifyIdToken(string $idToken, string $clientId): array
    {
        if (strlen($idToken) > 8192) {
            return [
                'ok' => false,
                'code' => 401,
                'error_key' => 'invalid_token',
                'message' => 'Mã xác thực Google không hợp lệ.',
            ];
        }

        $res = self::httpGet(self::TOKENINFO_URL . '?id_token=' . rawurlencode($idToken));
        if ($res['curl_errno'] !== 0) {
            return [
                'ok' => false,
                'code' => 502,
                'error_key' => 'upstream_unreachable',
                'message' => 'Không thể kết nối đến máy chủ xác thực Google.',
            ];
        }
        if ($res['http_code'] !== 200 || $res['body'] === '') {
            return [
                'ok' => false,
                'code' => 401,
                'error_key' => 'invalid_id_token',
                'message' => 'Mã xác thực Google không hợp lệ hoặc đã hết hạn.',
            ];
        }

        $payload = json_decode($res['body'], true);
        if (!is_array($payload)) {
            return [
                'ok' => false,
                'code' => 401,
                'error_key' => 'malformed_payload',
                'message' => 'Dữ liệu xác thực Google không hợp lệ.',
            ];
        }

        $sub = trim((string) ($payload['sub'] ?? ''));
        if ($sub === '' || strlen($sub) > 255) {
            return [
                'ok' => false,
                'code' => 401,
                'error_key' => 'missing_subject',
                'message' => 'Mã xác thực Google thiếu định danh tài khoản (sub).',
            ];
        }

        $aud = trim((string) ($payload['aud'] ?? ''));
        $azp = trim((string) ($payload['azp'] ?? ''));
        if ($aud === '' || !hash_equals($clientId, $aud)) {
            return [
                'ok' => false,
                'code' => 401,
                'error_key' => 'audience_mismatch',
                'message' => 'Mã xác thực Google không dành cho ứng dụng BakeMate.',
            ];
        }
        if ($azp !== '' && !hash_equals($clientId, $azp)) {
            return [
                'ok' => false,
                'code' => 401,
                'error_key' => 'audience_mismatch',
                'message' => 'Mã xác thực Google chứa thông tin bên được ủy quyền (azp) mâu thuẫn.',
            ];
        }

        $iss = trim((string) ($payload['iss'] ?? ''));
        if (!in_array($iss, self::VALID_ISSUERS, true)) {
            return [
                'ok' => false,
                'code' => 401,
                'error_key' => 'issuer_mismatch',
                'message' => 'Nguồn phát hành mã xác thực Google không hợp lệ.',
            ];
        }

        $now = time();
        $exp = $payload['exp'] ?? null;
        if (!is_numeric($exp) || (int) $exp <= $now) {
            return [
                'ok' => false,
                'code' => 401,
                'error_key' => 'token_expired',
                'message' => 'Phiên xác thực Google đã hết hạn. Vui lòng thử lại.',
            ];
        }
        if (array_key_exists('expires_in', $payload) && (!is_numeric($payload['expires_in']) || (int) $payload['expires_in'] <= 0)) {
            return [
                'ok' => false,
                'code' => 401,
                'error_key' => 'token_expired',
                'message' => 'Thông tin thời hạn của mã xác thực Google mâu thuẫn hoặc đã hết hạn.',
            ];
        }
        if (array_key_exists('iat', $payload) && (!is_numeric($payload['iat']) || (int) $payload['iat'] > ($now + 300))) {
            return [
                'ok' => false,
                'code' => 401,
                'error_key' => 'invalid_issued_at',
                'message' => 'Thời điểm phát hành mã xác thực Google không hợp lệ.',
            ];
        }

        $email = strtolower(trim((string) ($payload['email'] ?? '')));
        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || !self::isEmailVerified($payload['email_verified'] ?? null)) {
            return [
                'ok' => false,
                'code' => 422,
                'error_key' => 'email_not_verified',
                'message' => 'Tài khoản Google chưa xác minh địa chỉ email.',
            ];
        }

        $fullName = trim((string) ($payload['name'] ?? ''));
        if ($fullName === '') {
            $fullName = strstr($email, '@', true) ?: 'Khách hàng Google';
        }
        $hd = strtolower(trim((string) ($payload['hd'] ?? '')));

        return [
            'ok' => true,
            'email' => $email,
            'full_name' => mb_substr($fullName, 0, 120, 'UTF-8'),
            'sub' => $sub,
            'hd' => $hd,
            'is_google_managed' => self::isGoogleManagedEmail($email, $hd),
            'token_type' => 'id_token',
        ];
    }

    private static function verifyAccessToken(string $accessToken, string $clientId): array
    {
        if (strlen($accessToken) > 4096 || preg_match('/[\r\n]/', $accessToken) === 1) {
            return [
                'ok' => false,
                'code' => 401,
                'error_key' => 'invalid_token',
                'message' => 'Access Token Google không hợp lệ.',
            ];
        }

        // Bước 1: Bắt buộc kiểm tra tokeninfo để xác minh audience (aud/azp) và hạn dùng không mâu thuẫn
        $infoRes = self::httpGet(self::TOKENINFO_URL . '?access_token=' . rawurlencode($accessToken));
        if ($infoRes['curl_errno'] !== 0) {
            return [
                'ok' => false,
                'code' => 502,
                'error_key' => 'upstream_unreachable',
                'message' => 'Không thể kết nối đến máy chủ xác thực Google.',
            ];
        }
        if ($infoRes['http_code'] !== 200 || $infoRes['body'] === '') {
            return [
                'ok' => false,
                'code' => 401,
                'error_key' => 'invalid_access_token',
                'message' => 'Access Token Google không hợp lệ hoặc đã hết hạn.',
            ];
        }

        $tokenInfo = json_decode($infoRes['body'], true);
        if (!is_array($tokenInfo)) {
            return [
                'ok' => false,
                'code' => 401,
                'error_key' => 'malformed_tokeninfo',
                'message' => 'Dữ liệu xác thực Access Token không hợp lệ.',
            ];
        }

        $aud = trim((string) ($tokenInfo['aud'] ?? ($tokenInfo['issued_to'] ?? '')));
        $azp = trim((string) ($tokenInfo['azp'] ?? ''));
        if ($aud === '' && $azp === '') {
            return [
                'ok' => false,
                'code' => 401,
                'error_key' => 'audience_mismatch',
                'message' => 'Access Token Google thiếu thông tin ứng dụng được cấp quyền.',
            ];
        }
        if (($aud !== '' && !hash_equals($clientId, $aud)) || ($azp !== '' && !hash_equals($clientId, $azp))) {
            return [
                'ok' => false,
                'code' => 401,
                'error_key' => 'audience_mismatch',
                'message' => 'Access Token Google không được cấp cho ứng dụng BakeMate hoặc có claim aud/azp mâu thuẫn.',
            ];
        }

        $now = time();
        $hasExpKey = array_key_exists('exp', $tokenInfo);
        $hasExpiresInKey = array_key_exists('expires_in', $tokenInfo);
        if (!$hasExpKey && !$hasExpiresInKey) {
            return [
                'ok' => false,
                'code' => 401,
                'error_key' => 'token_expired',
                'message' => 'Access Token Google thiếu thông tin thời hạn.',
            ];
        }
        if ($hasExpKey && (!is_numeric($tokenInfo['exp']) || (int) $tokenInfo['exp'] <= $now)) {
            return [
                'ok' => false,
                'code' => 401,
                'error_key' => 'token_expired',
                'message' => 'Access Token Google đã hết hạn (exp). Vui lòng thử lại.',
            ];
        }
        if ($hasExpiresInKey && (!is_numeric($tokenInfo['expires_in']) || (int) $tokenInfo['expires_in'] <= 0)) {
            return [
                'ok' => false,
                'code' => 401,
                'error_key' => 'token_expired',
                'message' => 'Access Token Google đã hết hạn (expires_in). Vui lòng thử lại.',
            ];
        }

        // Bước 2: Đọc thông tin hồ sơ từ userinfo endpoint
        $userRes = self::httpGet(self::USERINFO_URL, [
            'Authorization: Bearer ' . $accessToken,
        ]);
        if ($userRes['curl_errno'] !== 0) {
            return [
                'ok' => false,
                'code' => 502,
                'error_key' => 'upstream_unreachable',
                'message' => 'Không thể kết nối đến máy chủ hồ sơ Google.',
            ];
        }
        if ($userRes['http_code'] !== 200 || $userRes['body'] === '') {
            return [
                'ok' => false,
                'code' => 401,
                'error_key' => 'userinfo_failed',
                'message' => 'Không thể xác minh thông tin tài khoản Google.',
            ];
        }

        $userInfo = json_decode($userRes['body'], true);
        if (!is_array($userInfo)) {
            return [
                'ok' => false,
                'code' => 401,
                'error_key' => 'malformed_userinfo',
                'message' => 'Dữ liệu hồ sơ Google không hợp lệ.',
            ];
        }

        $tokenSub = trim((string) ($tokenInfo['sub'] ?? ''));
        $userSub = trim((string) ($userInfo['sub'] ?? ''));
        $effectiveSub = $userSub !== '' ? $userSub : $tokenSub;
        if ($effectiveSub === '' || strlen($effectiveSub) > 255) {
            return [
                'ok' => false,
                'code' => 401,
                'error_key' => 'missing_subject',
                'message' => 'Hồ sơ Google thiếu mã định danh ổn định (sub).',
            ];
        }
        if ($tokenSub !== '' && $userSub !== '' && !hash_equals($tokenSub, $userSub)) {
            return [
                'ok' => false,
                'code' => 401,
                'error_key' => 'subject_mismatch',
                'message' => 'Thông tin định danh Google không đồng nhất.',
            ];
        }

        $email = strtolower(trim((string) ($userInfo['email'] ?? '')));
        $tokenEmail = strtolower(trim((string) ($tokenInfo['email'] ?? '')));
        if ($email !== '' && $tokenEmail !== '' && $email !== $tokenEmail) {
            return [
                'ok' => false,
                'code' => 401,
                'error_key' => 'email_mismatch',
                'message' => 'Địa chỉ email trong mã xác thực Google không đồng nhất.',
            ];
        }

        $verifiedClaim = array_key_exists('email_verified', $userInfo)
            ? $userInfo['email_verified']
            : ($tokenInfo['email_verified'] ?? null);
        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || !self::isEmailVerified($verifiedClaim)) {
            return [
                'ok' => false,
                'code' => 422,
                'error_key' => 'email_not_verified',
                'message' => 'Tài khoản Google chưa xác minh địa chỉ email.',
            ];
        }

        $userHd = strtolower(trim((string) ($userInfo['hd'] ?? '')));
        $tokenHd = strtolower(trim((string) ($tokenInfo['hd'] ?? '')));
        if ($userHd !== '' && $tokenHd !== '' && !hash_equals($userHd, $tokenHd)) {
            return [
                'ok' => false,
                'code' => 401,
                'error_key' => 'hd_mismatch',
                'message' => 'Thông tin miền quản trị Google (hd) không đồng nhất.',
            ];
        }
        $hd = $userHd !== '' ? $userHd : $tokenHd;

        $fullName = trim((string) ($userInfo['name'] ?? ''));
        if ($fullName === '') {
            $fullName = strstr($email, '@', true) ?: 'Khách hàng Google';
        }

        return [
            'ok' => true,
            'email' => $email,
            'full_name' => mb_substr($fullName, 0, 120, 'UTF-8'),
            'sub' => $effectiveSub,
            'hd' => $hd,
            'is_google_managed' => self::isGoogleManagedEmail($email, $hd),
            'token_type' => 'access_token',
        ];
    }

    /**
     * @param array<int, string> $headers
     * @return array{http_code:int, body:string, curl_errno:int}
     */
    private static function httpGet(string $url, array $headers = []): array
    {
        if (self::$httpTransport !== null) {
            $res = (array) call_user_func(self::$httpTransport, $url, $headers);
            return [
                'http_code' => (int) ($res['http_code'] ?? 0),
                'body' => is_string($res['body'] ?? null) ? $res['body'] : '',
                'curl_errno' => (int) ($res['curl_errno'] ?? 0),
            ];
        }

        if (!function_exists('curl_init')) {
            return ['http_code' => 0, 'body' => '', 'curl_errno' => -1];
        }

        $reqHeaders = array_merge(['Accept: application/json'], $headers);
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 4,
            CURLOPT_TIMEOUT => 7,
            CURLOPT_HTTPHEADER => $reqHeaders,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
        ]);
        $raw = curl_exec($ch);
        $curlErr = curl_errno($ch);
        $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        return [
            'http_code' => $httpCode,
            'body' => is_string($raw) ? $raw : '',
            'curl_errno' => $curlErr,
        ];
    }
}
