<?php
declare(strict_types=1);

/**
 * UploadService
 * Xác thực và lưu tệp ảnh tải lên an toàn vào public/uploads/<subdir>/ dựa trên MIME thực.
 */
class UploadService
{
    public const MAX_BYTES = 3145728; // 3MB
    public const MAX_AGGREGATE_BYTES = 6291456; // 6MB an toàn dưới giới hạn 8MB post_max_size trên Hosting
    private const ALLOWED_MIMES = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
    ];

    public static function parseIniBytes(string $val): int
    {
        $trimmed = trim($val);
        if ($trimmed === '') {
            return 0;
        }
        $num = (float) $trimmed;
        $unit = strtolower(substr($trimmed, -1));
        return match ($unit) {
            'g' => (int) round($num * 1024 * 1024 * 1024),
            'm' => (int) round($num * 1024 * 1024),
            'k' => (int) round($num * 1024),
            default => (int) round($num),
        };
    }

    public static function maxAggregateUploadBytes(): int
    {
        $postMax = self::parseIniBytes((string) ini_get('post_max_size'));
        if ($postMax > 1048576) {
            return min(self::MAX_AGGREGATE_BYTES, max(self::MAX_BYTES, $postMax - 524288));
        }
        return self::MAX_AGGREGATE_BYTES;
    }

    public static function deleteUploadedPath(string $relativePath): bool
    {
        $normalized = ltrim(str_replace('\\', '/', trim($relativePath)), '/');
        if (!preg_match('#^uploads/([a-z0-9_-]+)/([a-zA-Z0-9._-]+)$#', $normalized, $m)) {
            return false;
        }
        if (str_contains($m[2], '..')) {
            return false;
        }
        $uploadsRoot = realpath(dirname(__DIR__) . DIRECTORY_SEPARATOR . 'public' . DIRECTORY_SEPARATOR . 'uploads');
        if ($uploadsRoot === false) {
            return false;
        }
        $target = $uploadsRoot . DIRECTORY_SEPARATOR . $m[1] . DIRECTORY_SEPARATOR . $m[2];
        $realTarget = realpath($target);
        if ($realTarget === false || !is_file($realTarget)) {
            return false;
        }
        $prefix = rtrim($uploadsRoot, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR;
        if (!str_starts_with($realTarget, $prefix)) {
            return false;
        }
        return @unlink($realTarget);
    }

    public static function storeImage(array $file, string $subDir = 'reviews'): array
    {
        $errCode = (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE);
        if (empty($file['tmp_name']) || $errCode !== UPLOAD_ERR_OK) {
            $errMsg = match ($errCode) {
                UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE => 'Dung lượng ảnh vượt quá giới hạn máy chủ cho phép (tối đa 3MB/ảnh).',
                UPLOAD_ERR_PARTIAL => 'Tệp ảnh chỉ được tải lên một phần. Vui lòng thử lại.',
                default => 'Tệp ảnh tải lên không hợp lệ.',
            };
            return ['ok' => false, 'path' => '', 'error' => $errMsg];
        }
        $size = (int) ($file['size'] ?? 0);
        if ($size <= 0 || $size > self::MAX_BYTES) {
            return ['ok' => false, 'path' => '', 'error' => 'Dung lượng ảnh không được vượt quá 3MB.'];
        }

        $finfo = function_exists('finfo_open') ? @finfo_open(FILEINFO_MIME_TYPE) : false;
        $mime = $finfo ? (string) @finfo_file($finfo, (string) $file['tmp_name']) : (string) @mime_content_type((string) $file['tmp_name']);
        if ($finfo) {
            @finfo_close($finfo);
        }

        if (!isset(self::ALLOWED_MIMES[$mime])) {
            return ['ok' => false, 'path' => '', 'error' => 'Chỉ chấp nhận ảnh định dạng JPG, PNG hoặc WEBP.'];
        }

        $imgInfo = @getimagesize((string) $file['tmp_name']);
        if (!is_array($imgInfo) || empty($imgInfo[0]) || empty($imgInfo[1])) {
            return ['ok' => false, 'path' => '', 'error' => 'Tệp tải lên không phải là ảnh hợp lệ.'];
        }

        $safeDir = preg_replace('/[^a-z0-9_-]/i', '', $subDir) ?: 'reviews';
        $targetDir = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'public' . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . $safeDir;
        if (!is_dir($targetDir)) {
            @mkdir($targetDir, 0755, true);
        }

        $ext = self::ALLOWED_MIMES[$mime];
        $fileName = date('Ymd_His') . '_' . bin2hex(random_bytes(6)) . '.' . $ext;
        $targetPath = $targetDir . DIRECTORY_SEPARATOR . $fileName;

        $moved = is_uploaded_file((string) $file['tmp_name'])
            ? @move_uploaded_file((string) $file['tmp_name'], $targetPath)
            : @rename((string) $file['tmp_name'], $targetPath);

        if (!$moved) {
            return ['ok' => false, 'path' => '', 'error' => 'Không thể lưu tệp ảnh lên máy chủ.'];
        }

        return [
            'ok' => true,
            'path' => 'uploads/' . $safeDir . '/' . $fileName,
            'error' => '',
        ];
    }
}
