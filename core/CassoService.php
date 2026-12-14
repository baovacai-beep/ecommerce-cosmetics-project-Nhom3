<?php
declare(strict_types=1);

/**
 * CassoService
 * Đối soát chuyển khoản ngân hàng tự động qua Casso API v2:
 *  - Ép đồng bộ giao dịch mới nhất (POST /v2/sync) kèm cooldown chống rate-limit 429
 *  - Đọc lịch sử giao dịch (GET /v2/transactions) với TTL poll cache
 *  - Khớp chính xác ranh giới mã đơn hàng, tiền vào > 0 và kiểm tra chống trùng mã giao dịch tid
 *  - Xác thực Casso Webhook Token (hash_equals)
 */
class CassoService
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
        $casso = $integrations['casso'] ?? [];
        $vietqr = VietQrBankService::getConfig();

        return [
            'api_base' => rtrim((string) ($casso['api_base'] ?? 'https://oauth.casso.vn/v2'), '/'),
            'api_key' => trim((string) ($casso['api_key'] ?? '')),
            'webhook_secret' => trim((string) ($casso['webhook_secret'] ?? '')),
            'bank_acc_id' => $vietqr['account_no'],
            'sync_cooldown_sec' => max(5, (int) ($casso['sync_cooldown_sec'] ?? 15)),
            'manual_sync_cooldown_sec' => max(3, (int) ($casso['manual_sync_cooldown_sec'] ?? 8)),
            'poll_cache_ttl_sec' => max(0, (int) ($casso['poll_cache_ttl_sec'] ?? 4)),
            'payment_ttl_hours' => $vietqr['payment_ttl_hours'],
        ];
    }

    private static function stateFilePath(array $cfg): string
    {
        $sig = md5($cfg['api_key'] . '|' . $cfg['bank_acc_id']);
        return rtrim(sys_get_temp_dir(), '/\\') . DIRECTORY_SEPARATOR . 'bakemate_casso_' . $sig . '.json';
    }

    private static function readState(string $path): array
    {
        if (!is_file($path)) {
            return [];
        }
        $decoded = json_decode((string) @file_get_contents($path), true);
        return is_array($decoded) ? $decoded : [];
    }

    private static function writeState(string $path, array $state): void
    {
        @file_put_contents($path, json_encode($state, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), LOCK_EX);
    }

    public static function triggerBankSync(bool $manual = false): array
    {
        $cfg = self::getConfig();
        if ($cfg['api_key'] === '' || (self::$httpTransport === null && !function_exists('curl_init'))) {
            return ['ok' => false, 'skipped' => true, 'reason' => 'not_configured'];
        }

        $statePath = self::stateFilePath($cfg);
        $state = self::readState($statePath);
        $now = time();
        $cooldown = $manual ? $cfg['manual_sync_cooldown_sec'] : $cfg['sync_cooldown_sec'];
        $lastSyncAt = (int) ($state['last_sync_at'] ?? 0);

        if ($lastSyncAt > 0 && ($now - $lastSyncAt) < $cooldown) {
            return [
                'ok' => true,
                'skipped' => true,
                'wait_seconds' => $cooldown - ($now - $lastSyncAt),
            ];
        }

        $syncUrl = $cfg['api_base'] . '/sync';
        $syncBody = json_encode(['bank_acc_id' => $cfg['bank_acc_id']], JSON_UNESCAPED_UNICODE);
        $syncHeaders = [
            'Authorization: Apikey ' . $cfg['api_key'],
            'Content-Type: application/json',
            'Accept: application/json',
        ];
        if (self::$httpTransport !== null) {
            $mock = (array) call_user_func(self::$httpTransport, 'POST', $syncUrl, $syncHeaders, $syncBody);
            $resp = $mock['body'] ?? false;
            $curlErr = (int) ($mock['curl_errno'] ?? 0);
            $httpCode = (int) ($mock['http_code'] ?? 0);
        } else {
            $ch = curl_init($syncUrl);
            curl_setopt_array($ch, [
                CURLOPT_POST => true,
                CURLOPT_POSTFIELDS => $syncBody,
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_CONNECTTIMEOUT => 5,
                CURLOPT_TIMEOUT => 10,
                CURLOPT_SSL_VERIFYPEER => true,
                CURLOPT_SSL_VERIFYHOST => 2,
                CURLOPT_HTTPHEADER => $syncHeaders,
            ]);
            $resp = curl_exec($ch);
            $curlErr = curl_errno($ch);
            $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);
        }

        $state['last_sync_at'] = $now;
        self::writeState($statePath, $state);

        if ($httpCode === 429) {
            return ['ok' => false, 'rate_limited' => true, 'http_code' => 429];
        }

        return [
            'ok' => $resp !== false && $curlErr === 0 && $httpCode < 400,
            'skipped' => false,
            'http_code' => $httpCode,
        ];
    }

    public static function fetchTransactions(?string $fromDate = null, int $pageSize = 40, bool $bypassCache = false): array
    {
        $cfg = self::getConfig();
        if ($cfg['api_key'] === '' || (self::$httpTransport === null && !function_exists('curl_init'))) {
            return ['ok' => false, 'error' => 'missing_api_key', 'records' => [], 'from_cache' => false];
        }

        $statePath = self::stateFilePath($cfg);
        $state = self::readState($statePath);
        $now = time();
        $ttl = $cfg['poll_cache_ttl_sec'];

        if (
            !$bypassCache
            && $ttl > 0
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

        $query = http_build_query([
            'page' => 1,
            'pageSize' => max(10, min(100, $pageSize)),
            'sort' => 'DESC',
            'bankSubAccId' => $cfg['bank_acc_id'],
            'fromDate' => $safeDate,
        ]);

        $txUrl = $cfg['api_base'] . '/transactions?' . $query;
        $txHeaders = [
            'Authorization: Apikey ' . $cfg['api_key'],
            'Content-Type: application/json',
            'Accept: application/json',
        ];
        if (self::$httpTransport !== null) {
            $mock = (array) call_user_func(self::$httpTransport, 'GET', $txUrl, $txHeaders, null);
            $resp = $mock['body'] ?? false;
            $curlErr = (int) ($mock['curl_errno'] ?? 0);
            $httpCode = (int) ($mock['http_code'] ?? 0);
        } else {
            $ch = curl_init($txUrl);
            curl_setopt_array($ch, [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_CONNECTTIMEOUT => 5,
                CURLOPT_TIMEOUT => 12,
                CURLOPT_SSL_VERIFYPEER => true,
                CURLOPT_SSL_VERIFYHOST => 2,
                CURLOPT_HTTPHEADER => $txHeaders,
            ]);
            $resp = curl_exec($ch);
            $curlErr = curl_errno($ch);
            $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);
        }

        if ($resp === false || $curlErr !== 0 || $httpCode >= 400) {
            $errType = 'upstream_error';
            if ($httpCode === 429) {
                $errType = 'rate_limited';
            } elseif ($httpCode === 401 || $httpCode === 403) {
                $errType = 'unauthorized';
            }
            return [
                'ok' => false,
                'error' => $errType,
                'http_code' => $httpCode,
                'records' => [],
                'from_cache' => false,
            ];
        }

        $decoded = json_decode((string) $resp, true);
        $records = is_array($decoded) && isset($decoded['data']['records']) && is_array($decoded['data']['records'])
            ? $decoded['data']['records']
            : [];

        $state['cached_records'] = $records;
        $state['cached_at'] = $now;
        self::writeState($statePath, $state);

        return [
            'ok' => true,
            'records' => $records,
            'from_cache' => false,
            'http_code' => $httpCode,
        ];
    }

    public static function matchOrderTransaction(array $records, string $orderCode, int $expectedAmount, array $usedTids = []): ?array
    {
        $reference = VietQrBankService::normalizeOrderReference($orderCode);
        if ($reference === '' || $expectedAmount <= 0) {
            return null;
        }

        $usedLookup = [];
        foreach ($usedTids as $k => $v) {
            $tidKey = is_string($k) && $v === true ? $k : (string) $v;
            if ($tidKey !== '') {
                $usedLookup[$tidKey] = true;
            }
        }

        $rawSpaced = trim((string) (preg_replace('/[^A-Z0-9]+/i', ' ', strtoupper($orderCode)) ?? ''));
        $candidates = array_values(array_unique(array_filter([$reference, $rawSpaced])));

        foreach ($records as $tx) {
            if (!is_array($tx)) {
                continue;
            }

            $amt = Model::parseStrictVndAmount($tx['amount'] ?? null, false);
            if ($amt === null || $amt < $expectedAmount) {
                continue;
            }

            $rawTid = $tx['tid'] ?? $tx['id'] ?? null;
            if (!is_scalar($rawTid) || is_bool($rawTid)) {
                continue;
            }
            $txId = trim((string) $rawTid);
            if ($txId === '' || $txId === '0' || isset($usedLookup[$txId])) {
                continue;
            }

            $rawDesc = strtoupper((string) ($tx['description'] ?? ''));
            $tokenizedDesc = trim((string) (preg_replace('/[^A-Z0-9]+/', ' ', $rawDesc) ?? ''));
            if ($tokenizedDesc === '') {
                continue;
            }

            $matched = false;
            foreach ($candidates as $cand) {
                if (preg_match('/(?<![A-Z0-9])' . preg_quote($cand, '/') . '(?![A-Z0-9])/', $tokenizedDesc) === 1) {
                    $matched = true;
                    break;
                }
            }

            if ($matched) {
                return [
                    'transaction_id' => $txId,
                    'amount' => $amt,
                    'description' => (string) ($tx['description'] ?? ''),
                    'when' => (string) ($tx['when'] ?? ''),
                ];
            }
        }

        return null;
    }

    public static function verifyWebhookToken(string $receivedToken): bool
    {
        $cfg = self::getConfig();
        $expectedSecret = $cfg['webhook_secret'];
        $provided = trim($receivedToken);

        if ($expectedSecret === '' || $provided === '') {
            return false;
        }

        return hash_equals($expectedSecret, $provided);
    }

    public static function extractWebhookTransactions(string $rawBody): array
    {
        $decoded = json_decode($rawBody, true);
        if (!is_array($decoded)) {
            return [];
        }

        $data = $decoded['data'] ?? $decoded;
        if (!is_array($data)) {
            return [];
        }

        // Hỗ trợ cả payload là danh sách records lẫn object giao dịch đơn lẻ
        if (isset($data['amount']) || isset($data['description'])) {
            $records = [$data];
        } else {
            $records = array_values(array_filter($data, 'is_array'));
        }

        return array_values(array_filter(
            $records,
            static fn(array $tx): bool => Model::parseStrictVndAmount($tx['amount'] ?? null, false) !== null
        ));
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
        if (!empty($options['created_at'])) {
            $createdTs = strtotime((string) $options['created_at']);
            if ($createdTs !== false && (time() - $createdTs) > ($cfg['payment_ttl_hours'] * 3600)) {
                return [
                    'verified' => false,
                    'mode' => 'expired',
                    'message' => 'Mã QR thanh toán đã hết hạn (' . $cfg['payment_ttl_hours'] . ' giờ). Vui lòng đặt đơn mới hoặc liên hệ hỗ trợ.',
                ];
            }
        }

        $pdo = ($options['pdo'] ?? null) instanceof PDO ? $options['pdo'] : null;
        if ($cfg['api_key'] === '' || (self::$httpTransport === null && !function_exists('curl_init'))) {
            if (!class_exists('App') || !App::isLocalDemoMode($pdo)) {
                return [
                    'verified' => false,
                    'mode' => 'not_configured',
                    'message' => 'Chưa cấu hình cổng đối soát chuyển khoản tự động (chỉ bật mô phỏng khi BAKEMATE_LOCAL_DEMO=1 trên CSDL demo cô lập).',
                ];
            }
            return [
                'verified' => true,
                'mode' => 'simulation_fallback',
                'transaction' => [
                    'transaction_id' => 'SIM-' . strtoupper(substr(md5($orderCode . '|' . $expectedAmount), 0, 10)),
                    'amount' => $expectedAmount,
                    'description' => VietQrBankService::buildTransferMemo($orderCode),
                    'when' => date('Y-m-d H:i:s'),
                ],
                'message' => 'Đã xác nhận thanh toán theo chế độ DEMO cục bộ (BAKEMATE_LOCAL_DEMO=1, không phải giao dịch ngân hàng thật).',
            ];
        }

        $manual = !empty($options['manual']);
        $syncInfo = self::triggerBankSync($manual);
        $fromDate = !empty($options['created_at'])
            ? date('Y-m-d', strtotime((string) $options['created_at'] . ' -1 day'))
            : date('Y-m-d', strtotime('-2 days'));

        $txResult = self::fetchTransactions($fromDate, 40, $manual);
        if (!$txResult['ok']) {
            $errCode = (string) ($txResult['error'] ?? 'upstream_error');
            if ($errCode === 'unauthorized') {
                return [
                    'verified' => false,
                    'mode' => 'casso_unauthorized',
                    'sync_info' => $syncInfo,
                    'message' => 'CASSO_API_KEY trong .env không hợp lệ hoặc đã hết hạn/thu hồi (HTTP ' . (int) ($txResult['http_code'] ?? 401) . '). Vui lòng cập nhật API Key mới từ Casso.',
                ];
            }
            if ($errCode === 'rate_limited') {
                return [
                    'verified' => false,
                    'mode' => 'rate_limited',
                    'sync_info' => $syncInfo,
                    'message' => 'Cổng Casso đang giới hạn tần suất kiểm tra, hệ thống sẽ tự thử lại sau vài giây.',
                ];
            }
            return [
                'verified' => false,
                'mode' => 'casso_error',
                'sync_info' => $syncInfo,
                'message' => 'Không thể kết nối Casso lúc này. Đơn hàng vẫn được lưu và sẽ tự kiểm tra lại.',
            ];
        }

        $usedTids = is_array($options['used_tids'] ?? null) ? $options['used_tids'] : [];
        $matched = self::matchOrderTransaction($txResult['records'], $orderCode, $expectedAmount, $usedTids);

        if ($matched !== null) {
            return [
                'verified' => true,
                'mode' => 'casso_live',
                'transaction' => $matched,
                'sync_info' => $syncInfo,
                'message' => 'Đã tự động đối soát thành công giao dịch ' . $matched['transaction_id'] . ' từ MB Bank.',
            ];
        }

        return [
            'verified' => false,
            'mode' => 'pending_bank',
            'sync_info' => $syncInfo,
            'message' => 'Chưa ghi nhận giao dịch khớp mã ' . VietQrBankService::normalizeOrderReference($orderCode) . '. Hệ thống đang tự động kiểm tra...',
        ];
    }
}
