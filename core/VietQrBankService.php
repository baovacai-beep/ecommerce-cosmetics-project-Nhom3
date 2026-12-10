<?php
declare(strict_types=1);

/**
 * VietQrBankService
 * Sinh thông tin chuyển khoản VietQR chuẩn Napas 247 (MB Bank) và lấy danh mục ngân hàng.
 */
class VietQrBankService
{
    private const ALLOWED_TEMPLATES = ['compact', 'compact2', 'qr_only', 'print'];
    private const BANKS_ENDPOINT = 'https://api.vietqr.io/v2/banks';

    public static function getConfig(): array
    {
        $integrations = require dirname(__DIR__) . DIRECTORY_SEPARATOR . 'config' . DIRECTORY_SEPARATOR . 'integrations.php';
        $cfg = $integrations['vietqr'] ?? [];

        $template = trim((string) ($cfg['template'] ?? 'compact2'));
        if (!in_array($template, self::ALLOWED_TEMPLATES, true)) {
            $template = 'compact2';
        }

        $prefix = preg_replace('/[^A-Z0-9]/', '', strtoupper(trim((string) ($cfg['transfer_prefix'] ?? 'BM')))) ?? 'BM';
        if ($prefix === '') {
            $prefix = 'BM';
        }

        return [
            'bank_id' => strtoupper(trim((string) ($cfg['bank_id'] ?? ''))),
            'bank_name' => trim((string) ($cfg['bank_name'] ?? '')),
            'bank_bin' => trim((string) ($cfg['bank_bin'] ?? '')),
            'account_no' => trim((string) ($cfg['account_no'] ?? '')),
            'account_name' => trim((string) ($cfg['account_name'] ?? '')),
            'receiver_confirmed' => in_array(strtolower(trim((string) ($cfg['receiver_confirmed'] ?? '0'))), ['1', 'true', 'yes', 'on'], true),
            'template' => $template,
            'transfer_prefix' => $prefix,
            'payment_ttl_hours' => max(1, (int) ($cfg['payment_ttl_hours'] ?? 24)),
        ];
    }

    public static function isReady(): bool
    {
        $cfg = self::getConfig();
        $name = mb_strtoupper($cfg['account_name'], 'UTF-8');
        $bankName = mb_strtoupper($cfg['bank_name'], 'UTF-8');
        $isSample = static fn(string $value): bool => str_contains($value, 'BAKEMATE STORE')
            || preg_match('/(*UCP)\b(?:TEST|DEMO|SAMPLE|FIXTURE)\b/u', $value) === 1;
        return $cfg['receiver_confirmed']
            && preg_match('/^[A-Z0-9]{2,12}$/D', $cfg['bank_id']) === 1
            && $bankName !== '' && !$isSample($bankName)
            && preg_match('/^\d{6}$/D', $cfg['bank_bin']) === 1
            && preg_match('/^\d{6,20}$/D', $cfg['account_no']) === 1
            && preg_match('/^(\d)\1+$/D', $cfg['account_no']) !== 1
            && $cfg['account_no'] !== '0388889999'
            && mb_strlen($name, 'UTF-8') >= 3
            && mb_strlen($name, 'UTF-8') <= 100
            && !$isSample($name);
    }

    public static function normalizeOrderReference(string $orderCode): string
    {
        $cfg = self::getConfig();
        $clean = preg_replace('/[^A-Z0-9]/', '', strtoupper(trim($orderCode))) ?? '';
        if ($clean === '') {
            return '';
        }

        $prefix = $cfg['transfer_prefix'];
        if ($prefix !== '' && !str_starts_with($clean, $prefix)) {
            return $prefix . $clean;
        }
        return $clean;
    }

    public static function buildTransferMemo(string $orderCode): string
    {
        $reference = self::normalizeOrderReference($orderCode);
        return $reference !== '' ? 'THANH TOAN ' . $reference : 'THANH TOAN BAKEMATE';
    }

    public static function buildPaymentPayload(string $orderCode, int $amount, ?string $template = null): array
    {
        if (!self::isReady()) {
            throw new DomainException('VietQR chưa có tài khoản nhận đã được xác nhận.');
        }
        $cfg = self::getConfig();
        $bankId = $cfg['bank_id'];
        $accountNo = $cfg['account_no'];
        $accountName = $cfg['account_name'];
        $safeTemplate = ($template !== null && in_array($template, self::ALLOWED_TEMPLATES, true))
            ? $template
            : $cfg['template'];
        $referenceCode = self::normalizeOrderReference($orderCode);
        $cleanMemo = self::buildTransferMemo($orderCode);
        $safeAmount = max(0, $amount);

        $qrImageUrl = sprintf(
            'https://img.vietqr.io/image/%s-%s-%s.png?amount=%d&addInfo=%s&accountName=%s',
            rawurlencode($bankId),
            rawurlencode($accountNo),
            rawurlencode($safeTemplate),
            $safeAmount,
            rawurlencode($cleanMemo),
            rawurlencode($accountName)
        );

        return [
            'bank_id' => $bankId,
            'bank_name' => $cfg['bank_name'],
            'bank_bin' => $cfg['bank_bin'],
            'account_no' => $accountNo,
            'account_name' => $accountName,
            'amount' => $safeAmount,
            'reference_code' => $referenceCode,
            'transfer_memo' => $cleanMemo,
            'transfer_prefix' => $cfg['transfer_prefix'],
            'ttl_hours' => $cfg['payment_ttl_hours'],
            'template' => $safeTemplate,
            'qr_image_url' => $qrImageUrl,
        ];
    }

    public static function fetchBanksDirectory(): array
    {
        $cacheFile = rtrim(sys_get_temp_dir(), '/\\') . DIRECTORY_SEPARATOR . 'bakemate_vietqr_banks.json';
        if (is_file($cacheFile) && (time() - (int) @filemtime($cacheFile)) < 86400) {
            $cached = json_decode((string) @file_get_contents($cacheFile), true);
            if (is_array($cached) && !empty($cached)) {
                return $cached;
            }
        }

        if (!function_exists('curl_init')) {
            return [];
        }

        $ch = curl_init(self::BANKS_ENDPOINT);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 4,
            CURLOPT_TIMEOUT => 8,
        ]);
        $raw = curl_exec($ch);
        $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if (!is_string($raw) || $raw === '' || $httpCode >= 400) {
            return [];
        }
        $json = json_decode($raw, true);
        $banks = (is_array($json) && isset($json['data']) && is_array($json['data'])) ? $json['data'] : [];
        if (!empty($banks)) {
            @file_put_contents($cacheFile, json_encode($banks, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), LOCK_EX);
        }
        return $banks;
    }
}
