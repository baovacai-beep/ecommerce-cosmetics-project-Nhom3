<?php
declare(strict_types=1);

/**
 * Model
 * Lớp cơ sở trừu tượng cho tất cả các Model tầng dữ liệu, hỗ trợ Dependency Injection (?PDO $db)
 * và tương thích cả hai driver MySQL & SQLite (fallback khi không bật XAMPP).
 */
abstract class Model
{
    protected PDO $db;
    private static array $schemaCache = [];

    public function __construct(?PDO $db = null)
    {
        $this->db = $db ?? Database::getInstance();
    }

    public function getConnection(): PDO
    {
        return $this->db;
    }

    protected function isMysql(): bool
    {
        return strtolower((string) $this->db->getAttribute(PDO::ATTR_DRIVER_NAME)) === 'mysql';
    }

    protected function insertIgnoreVerb(): string
    {
        return $this->isMysql() ? 'INSERT IGNORE INTO' : 'INSERT OR IGNORE INTO';
    }

    protected function forUpdateSuffix(bool $lockRows = true): string
    {
        return ($lockRows && $this->isMysql()) ? ' FOR UPDATE' : '';
    }

    protected function tableExists(string $table): bool
    {
        $key = spl_object_id($this->db) . ':tbl:' . $table;
        if (array_key_exists($key, self::$schemaCache)) {
            return self::$schemaCache[$key];
        }
        try {
            if ($this->isMysql()) {
                $stmt = $this->db->prepare(
                    'SELECT 1 FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ?'
                );
                $stmt->execute([$table]);
                $exists = (bool) $stmt->fetchColumn();
            } else {
                $stmt = $this->db->prepare("SELECT name FROM sqlite_master WHERE type='table' AND name=?");
                $stmt->execute([$table]);
                $exists = (bool) $stmt->fetchColumn();
            }
        } catch (Throwable) {
            $exists = false;
        }
        self::$schemaCache[$key] = $exists;
        return $exists;
    }

    protected function columnExists(string $table, string $column): bool
    {
        $key = spl_object_id($this->db) . ':col:' . $table . '.' . $column;
        if (array_key_exists($key, self::$schemaCache)) {
            return self::$schemaCache[$key];
        }
        if (!$this->tableExists($table)) {
            self::$schemaCache[$key] = false;
            return false;
        }
        try {
            if ($this->isMysql()) {
                $stmt = $this->db->prepare(
                    'SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?'
                );
                $stmt->execute([$table, $column]);
                $exists = (bool) $stmt->fetchColumn();
            } else {
                $safeTable = preg_replace('/[^a-zA-Z0-9_]/', '', $table);
                $rows = $this->db->query("PRAGMA table_info(`{$safeTable}`)")->fetchAll();
                $exists = in_array($column, array_column($rows, 'name'), true);
            }
        } catch (Throwable) {
            $exists = false;
        }
        self::$schemaCache[$key] = $exists;
        return $exists;
    }

    protected function clearSchemaCache(): void
    {
        self::$schemaCache = [];
    }

    public static function parseBoolFlagStrict(mixed $value): ?bool
    {
        if (is_bool($value)) {
            return $value;
        }
        if (is_int($value)) {
            if ($value === 1) {
                return true;
            }
            if ($value === 0) {
                return false;
            }
            return null;
        }
        if (is_string($value)) {
            $normalized = strtolower(trim($value));
            if (in_array($normalized, ['1', 'true', 'on', 'yes'], true)) {
                return true;
            }
            if (in_array($normalized, ['0', 'false', 'off', 'no', ''], true)) {
                return false;
            }
        }
        return null;
    }

    public static function parseBoolFlag(mixed $value, bool $default = false): bool
    {
        $parsed = self::parseBoolFlagStrict($value);
        return $parsed !== null ? $parsed : $default;
    }

    public static function parseStrictVndAmount(mixed $raw, bool $allowZero = true): ?int
    {
        $min = $allowZero ? 0 : 1;
        if (is_int($raw)) {
            return ($raw >= $min && $raw <= 4294967295) ? $raw : null;
        }
        if (is_float($raw)) {
            if (!is_finite($raw) || floor($raw) !== $raw || $raw < $min || $raw > 4294967295) {
                return null;
            }
            return (int) $raw;
        }
        if (is_string($raw)) {
            $trimmed = trim($raw);
            if ($trimmed === '' || preg_match('/^\d+$/D', $trimmed) !== 1) {
                return null;
            }
            $validated = filter_var($trimmed, FILTER_VALIDATE_INT, ['options' => ['min_range' => $min, 'max_range' => 4294967295]]);
            return $validated !== false ? (int) $validated : null;
        }
        return null;
    }
}
