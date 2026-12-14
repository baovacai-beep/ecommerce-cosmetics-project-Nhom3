<?php
declare(strict_types=1);

/**
 * SePayService
 * Đối soát giao dịch ngân hàng MB Bank tự động qua SePay API & Webhook (miễn phí).
 * Hỗ trợ TTL poll cache chống spam, chuẩn hóa định dạng giao dịch v1/v2, khớp mã đơn ranh giới chuẩn
 * và chống dùng lại mã giao dịch giữa các đơn hàng.
 */
class SePayService
{
    /** @var callable|null */
    private static $httpTransport = null;

    public static function setHttpTransport(?callable $transport): void
    {
        self::$httpTransport = $transport;
    }

    public static function getConfig(): array
    {
        $integrations = require dirname(__DIR__) . DIRECTORY_SEPARATOR . 'config' . DIRECTORY_SEPARATOR . 'integrations.php';
        $sepay = $integrations['sepay'] ?? [];
        $vietqr = VietQrBankService::getConfig();

        return [
            'api_token' => trim((string) ($sepay['api_token'] ?? '')),
            'api_url' => trim((string) ($sepay['api_url'] ?? '')) ?: 'https://my.sepay.vn/userapi/transactions/list',
            'webhook_secret' => trim((string) ($sepay['webhook_secret'] ?? '')),
            'account_no' => $vietqr['account_no'],
            'poll_cache_ttl_sec' => max(0, (int) ($sepay['poll_cache_ttl_sec'] ?? 4)),
            'payment_ttl_hours' => $vietqr['payment_ttl_hours'],
        ];
    }

    /** MySQL TIMESTAMP được trả về theo múi giờ phiên DB; SQLite CURRENT_TIMESTAMP dùng UTC. */
    public static function dbOffsetMinutes(?PDO $pdo): ?int
    {
        if ($pdo === null) {
            return null;
        }
        try {
            if ($pdo->getAttribute(PDO::ATTR_DRIVER_NAME) === 'sqlite') {
                return 0;
            }
            $offset = $pdo->query('SELECT TIMESTAMPDIFF(MINUTE, UTC_TIMESTAMP(), NOW())')->fetchColumn();
            return is_numeric($offset) && (int) $offset >= -720 && (int) $offset <= 840 ? (int) $offset : null;
        } catch (Throwable) {
            return null;
        }
    }

    private static function orderCreatedTimestamp(string $createdAt, ?int $dbOffsetMinutes): ?int
    {
        if ($dbOffsetMinutes === null || preg_match('/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}$/D', $createdAt) !== 1) {
            return null;
        }
        $sign = $dbOffsetMinutes < 0 ? '-' : '+';
        $abs = abs($dbOffsetMinutes);
        $zone = new DateTimeZone(sprintf('%s%02d:%02d', $sign, intdiv($abs, 60), $abs % 60));
        $created = DateTimeImmutable::createFromFormat('!Y-m-d H:i:s', $createdAt, $zone);
        return $created === false ? null : $created->getTimestamp();
    }

    public static function isConfigured(): bool
    {
        return self::getConfig()['api_token'] !== '' && VietQrBankService::isReady();
    }

    private static function stateFilePath(array $cfg): string
    {
        $sig = md5($cfg['api_token'] . '|' . $cfg['account_no']);
        return rtrim(sys_get_temp_dir(), '/\\') . DIRECTORY_SEPARATOR . 'bakemate_sepay_' . $sig . '.json';
    }

    public static function normalizeTransactions(array $rawList): array
    {
        $out = [];
        if (!VietQrBankService::isReady()) {
            return $out;
        }
        $receiver = self::getConfig()['account_no'];
        if ($receiver === '') {
            return $out;
        }
        foreach ($rawList as $tx) {
            if (!is_array($tx)) {
                continue;
            }
            $account = $tx['account_number'] ?? $tx['accountNumber'] ?? null;
            if (!is_string($account) && !is_int($account)) {
                continue;
            }
            if (trim((string) $account) !== $receiver) {
                continue;
            }
            // Hỗ trợ cả v1 (amount_in / transaction_content) và webhook/v2 (transferAmount / content)
            // Từ chối nghiêm ngặt số tiền thập phân, ký pháp khoa học, tràn số hoặc sai kiểu trước khi ép kiểu.
            $rawAmt = null;
            if (array_key_exists('transferAmount', $tx)) {
                if (($tx['transferType'] ?? null) !== 'in') {
                    continue;
                }
                $rawAmt = $tx['transferAmount'];
            } elseif (array_key_exists('amount_in', $tx)) {
                if (isset($tx['transferType']) && $tx['transferType'] !== 'in') {
                    continue;
                }
                $rawAmt = $tx['amount_in'];
            }

            // API SePay v1 biểu diễn VND nguyên dưới dạng "9000.00".
            // Chỉ bỏ phần .00, không chấp nhận tiền lẻ hoặc ký pháp khoa học.
            if (is_string($rawAmt) && preg_match('/^\d+\.00$/D', trim($rawAmt)) === 1) {
                $rawAmt = substr(trim($rawAmt), 0, -3);
            }

            $amtIn = Model::parseStrictVndAmount($rawAmt, false);
            if ($amtIn === null) {
                continue;
            }

            $rawIdCandidate = $tx['id'] ?? $tx['reference_number'] ?? $tx['referenceCode'] ?? null;
            if (!is_scalar($rawIdCandidate) || is_bool($rawIdCandidate)) {
                continue;
            }
            $rawId = trim((string) $rawIdCandidate);
            if ($rawId === '' || $rawId === '0') {
                continue;
            }
            $tid = 'SEPAY-' . $rawId;
            $desc = is_scalar($tx['transaction_content'] ?? $tx['content'] ?? $tx['description'] ?? '')
                ? trim((string) ($tx['transaction_content'] ?? $tx['content'] ?? $tx['description'] ?? ''))
                : '';
            $when = is_scalar($tx['transaction_date'] ?? $tx['transactionDate'] ?? '')
                ? trim((string) ($tx['transaction_date'] ?? $tx['transactionDate'] ?? ''))
                : '';
            $parsedWhen = $when !== '' ? DateTimeImmutable::createFromFormat('!Y-m-d H:i:s', $when, new DateTimeZone('Asia/Ho_Chi_Minh')) : false;
            if ($parsedWhen === false || $parsedWhen->format('Y-m-d H:i:s') !== $when) {
                continue;
            }

            $out[] = [
                'tid' => $tid,
                'amount' => $amtIn,
                'description' => $desc,
                'when' => $when,
            ];
        }
        return $out;
    }

    /** Chỉ nhận giao dịch phát sinh trong cửa sổ thanh toán của chính đơn hàng. */
    public static function filterForOrder(array $records, string $createdAt, int $ttlHours, ?int $dbOffsetMinutes): array
    {
        $created = self::orderCreatedTimestamp($createdAt, $dbOffsetMinutes);
        if ($created === null) {
            return [];
        }
        $start = $created - 300; // Dung sai đồng hồ giữa ngân hàng và ứng dụng: 5 phút.
        $end = min(time() + 300, $created + max(1, $ttlHours) * 3600);
        return array_values(array_filter($records, static function ($tx) use ($start, $end): bool {
            if (!is_array($tx) || !is_string($tx['when'] ?? null)) {
                return false;
            }
            $time = DateTimeImmutable::createFromFormat('!Y-m-d H:i:s', $tx['when'], new DateTimeZone('Asia/Ho_Chi_Minh'));
            return $time !== false && $time->getTimestamp() >= $start && $time->getTimestamp() <= $end;
        }));
    }

    public static function fetchTransactions(?string $fromDate = null, int $limit = 40, bool $bypassCache = false): array
    {
        $cfg = self::getConfig();
        if (!VietQrBankService::isReady() || $cfg['api_token'] === '' || (self::$httpTransport === null && !function_exists('curl_init'))) {
            return ['ok' => false, 'error' => 'missing_token', 'records' => [], 'from_cache' => false];
        }

        $statePath = self::stateFilePath($cfg);
        if (is_file($statePath) && !is_link($statePath)) {
            @chmod($statePath, 0600);
        }
        $state = is_file($statePath) && !is_link($statePath) ? (json_decode((string) @file_get_contents($statePath), true) ?: []) : [];
        $now = time();
        $ttl = $cfg['poll_cache_ttl_sec'];

        if (
            !$bypassCache
            && $ttl > 0
            && ($state['version'] ?? null) === 2
            && !empty($state['cached_records'])
            && is_array($state['cached_records'])
            && ($now - (int) ($state['cached_at'] ?? 0)) < $ttl
        ) {
            return [
                'ok' => true,
                'records' => $state['cached_records'],
                'from_cache' => true,
                'http_code' => 200,
            ];
        }

        $safeDate = $fromDate && preg_match('/^\d{4}-\d{2}-\d{2}$/', $fromDate)
            ? $fromDate
            : date('Y-m-d', strtotime('-2 days'));

        $sep = str_contains($cfg['api_url'], '?') ? '&' : '?';
        $url = $cfg['api_url'] . $sep . http_build_query([
            'account_number' => $cfg['account_no'],
            'transaction_date_min' => $safeDate,
            'limit' => max(10, min(100, $limit)),
        ]);

        $headers = [
            'Authorization: Bearer ' . $cfg['api_token'],
            'Content-Type: application/json',
            'Accept: application/json',
        ];

        if (self::$httpTransport !== null) {
            $mock = (array) call_user_func(self::$httpTransport, 'GET', $url, $headers, null);
            $resp = $mock['body'] ?? false;
            $curlErr = (int) ($mock['curl_errno'] ?? 0);
            $httpCode = (int) ($mock['http_code'] ?? 0);
        } else {
            $ch = curl_init($url);
            curl_setopt_array($ch, [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_CONNECTTIMEOUT => 5,
                CURLOPT_TIMEOUT => 12,
                CURLOPT_SSL_VERIFYPEER => true,
                CURLOPT_SSL_VERIFYHOST => 2,
                CURLOPT_HTTPHEADER => $headers,
            ]);
            $resp = curl_exec($ch);
            $curlErr = curl_errno($ch);
            $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);
        }

        if ($resp === false || $curlErr !== 0 || $httpCode >= 400) {
            $errType = $httpCode === 429 ? 'rate_limited' : (($httpCode === 401 || $httpCode === 403) ? 'unauthorized' : 'upstream_error');
            return [
                'ok' => false,
                'error' => $errType,
                'http_code' => $httpCode,
                'records' => [],
                'from_cache' => false,
            ];
        }

        $decoded = json_decode((string) $resp, true);
        $rawList = [];
        if (is_array($decoded)) {
            if (isset($decoded['transactions']) && is_array($decoded['transactions'])) {
                $rawList = $decoded['transactions'];
            } elseif (isset($decoded['data']['transactions']) && is_array($decoded['data']['transactions'])) {
                $rawList = $decoded['data']['transactions'];
            } elseif (isset($decoded['data']) && is_array($decoded['data'])) {
                $rawList = $decoded['data'];
            }
        }

        $normalized = self::normalizeTransactions($rawList);
        // Cache chỉ giữ mã tham chiếu đơn, không lưu nguyên văn diễn giải giao dịch ngân hàng.
        $cached = [];
        foreach ($normalized as $record) {
            if (preg_match('/(?<![A-Z0-9])BM[- ]?([A-F0-9]{12})(?![A-Z0-9])/i', $record['description'], $match) === 1) {
                $record['description'] = 'BM' . strtoupper($match[1]);
                $cached[] = $record;
            }
        }
        $cacheBody = json_encode(['version' => 2, 'cached_records' => $cached, 'cached_at' => $now], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        $tmp = $cacheBody !== false ? @tempnam(dirname($statePath), 'bakemate_sepay_') : false;
        if ($tmp !== false) {
            @chmod($tmp, 0600);
            if (@file_put_contents($tmp, $cacheBody, LOCK_EX) !== false) {
                if (!@rename($tmp, $statePath)) {
                    @unlink($tmp);
                }
            } else {
                @unlink($tmp);
            }
        }

        return [
            'ok' => true,
            'records' => $normalized,
            'from_cache' => false,
            'http_code' => $httpCode,
        ];
    }

    public static function verifyTransfer(string $orderCode, int $expectedAmount, array $options = []): array
    {
        if (VietQrBankService::normalizeOrderReference($orderCode) === '' || $expectedAmount <= 0) {
            return [
                'verified' => false,
                'mode' => 'invalid_request',
                'message' => 'Thông tin đơn hàng hoặc số tiền đối soát không hợp lệ.',
            ];
        }

        $cfg = self::getConfig();
        if (!VietQrBankService::isReady()) {
            return ['verified' => false, 'mode' => 'receiver_unconfirmed', 'message' => 'Tài khoản nhận VietQR chưa được xác nhận.'];
        }
        $dbOffset = self::dbOffsetMinutes($options['pdo'] ?? null);
        if ($dbOffset === null) {
            return ['verified' => false, 'mode' => 'timezone_unavailable', 'message' => 'Chưa thể xác định thời gian tạo đơn để đối soát an toàn.'];
        }
        if (!empty($options['created_at'])) {
            $createdTs = self::orderCreatedTimestamp((string) $options['created_at'], $dbOffset);
            if ($createdTs === null || (time() - $createdTs) > ($cfg['payment_ttl_hours'] * 3600)) {
                return [
                    'verified' => false,
                    'mode' => 'expired',
                    'message' => 'Mã QR thanh toán đã hết hạn (' . $cfg['payment_ttl_hours'] . ' giờ).',
                ];
            }
        }

        if ($cfg['api_token'] === '') {
            return [
                'verified' => false,
                'mode' => 'not_configured',
                'message' => 'Chưa cấu hình SEPAY_API_TOKEN trong .env.',
            ];
        }

        $manual = !empty($options['manual']);
        $fromDate = !empty($options['created_at'])
            ? date('Y-m-d', strtotime((string) $options['created_at'] . ' -1 day'))
            : date('Y-m-d', strtotime('-2 days'));

        $txResult = self::fetchTransactions($fromDate, 40, $manual);
        if (!$txResult['ok']) {
            $err = (string) ($txResult['error'] ?? 'upstream_error');
            if ($err === 'unauthorized') {
                return [
                    'verified' => false,
                    'mode' => 'sepay_unauthorized',
                    'message' => 'SEPAY_API_TOKEN trong .env không hợp lệ hoặc đã bị tắt trên my.sepay.vn (HTTP ' . (int) ($txResult['http_code'] ?? 401) . ').',
                ];
            }
            if ($err === 'rate_limited') {
                return [
                    'verified' => false,
                    'mode' => 'rate_limited',
                    'message' => 'SePay đang giới hạn tần suất kiểm tra, hệ thống sẽ tự thử lại sau vài giây.',
                ];
            }
            return [
                'verified' => false,
                'mode' => 'sepay_error',
                'message' => 'Không thể kết nối SePay lúc này. Hệ thống sẽ tự kiểm tra lại.',
            ];
        }

        $usedTids = is_array($options['used_tids'] ?? null) ? $options['used_tids'] : [];
        $eligible = self::filterForOrder($txResult['records'], (string) ($options['created_at'] ?? ''), $cfg['payment_ttl_hours'], $dbOffset);
        $matched = CassoService::matchOrderTransaction($eligible, $orderCode, $expectedAmount, $usedTids);

        if ($matched !== null) {
            return [
                'verified' => true,
                'mode' => 'sepay_live',
                'transaction' => $matched,
                'message' => 'Đã tự động đối soát thành công giao dịch ' . $matched['transaction_id'] . ' qua SePay MB Bank.',
            ];
        }

        return [
            'verified' => false,
            'mode' => 'pending_bank',
            'message' => 'Chưa ghi nhận giao dịch khớp mã ' . VietQrBankService::normalizeOrderReference($orderCode) . ' trên SePay. Hệ thống đang tự động kiểm tra...',
        ];
    }

    public static function verifyWebhookAuth(string $authHeader): bool
    {
        $cfg = self::getConfig();
        $secret = $cfg['webhook_secret'];
        if ($secret === '') {
            return false;
        }
        $clean = trim($authHeader);
        // SePay gửi "Apikey <SECRET>" hoặc có thể cấu hình bearer/raw token
        if (preg_match('/^(?:Apikey|Bearer)\s+(.+)$/i', $clean, $m)) {
            $clean = trim($m[1]);
        }
        return $clean !== '' && hash_equals($secret, $clean);
    }

    public static function extractWebhookTransactions(string $rawBody): array
    {
        $decoded = json_decode($rawBody, true);
        if (!is_array($decoded)) {
            return [];
        }
        $list = isset($decoded[0]) && is_array($decoded[0]) ? $decoded : [$decoded];
        return self::normalizeTransactions($list);
    }
}
