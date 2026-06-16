<?php
namespace App\Models;

use App\Core\Database;

class Setting
{
    /** Cache resolved settings within a single request to avoid repeated queries */
    private static array $cache = [];

    /**
     * Get a setting value. Returns $default if not found.
     */
    public static function get(string $key, $default = null)
    {
        if (array_key_exists($key, self::$cache)) {
            return self::$cache[$key];
        }

        $row = Database::fetch(
            'SELECT `value` FROM app_settings WHERE `key` = :k LIMIT 1',
            [':k' => $key]
        );

        $value = $row ? $row['value'] : $default;
        self::$cache[$key] = $value;
        return $value;
    }

    /**
     * Get a setting as integer.
     */
    public static function getInt(string $key, int $default = 0): int
    {
        $v = self::get($key, $default);
        return (int)$v;
    }

    /**
     * Get a setting as boolean (1/0, true/false, "yes"/"no", "on"/"off").
     */
    public static function getBool(string $key, bool $default = false): bool
    {
        $v = self::get($key, $default);
        if (is_bool($v)) return $v;
        return in_array(strtolower((string)$v), ['1', 'true', 'yes', 'on'], true);
    }

    /**
     * Set a setting value. Inserts if missing, updates if exists.
     */
    public static function set(string $key, $value, ?int $userId = null): void
    {
        Database::execute(
            'INSERT INTO app_settings (`key`, `value`, updated_by)
             VALUES (:k, :v, :u)
             ON DUPLICATE KEY UPDATE `value` = :v2, updated_by = :u2, updated_at = CURRENT_TIMESTAMP',
            [
                ':k'  => $key,
                ':v'  => (string)$value,
                ':u'  => $userId,
                ':v2' => (string)$value,
                ':u2' => $userId,
            ]
        );

        self::$cache[$key] = (string)$value;
    }

    /**
     * Get all settings as a flat key=>value array (for admin UI).
     */
    public static function all(): array
    {
        $rows = Database::fetchAll('SELECT `key`, `value`, description, updated_at FROM app_settings ORDER BY `key`');
        $out = [];
        foreach ($rows as $r) {
            $out[$r['key']] = $r;
        }
        return $out;
    }

    /**
     * Calculate an expiry date for a given earned date based on current settings.
     * Returns NULL if expiry is disabled.
     */
    public static function calculateExpiry(string $earnedAt = 'now'): ?string
    {
        if (!self::getBool('point_expiry_enabled', true)) {
            return null;
        }

        $months = self::getInt('point_expiry_months', 12);
        if ($months <= 0) return null;

        $ts = strtotime($earnedAt);
        if ($ts === false) $ts = time();

        return date('Y-m-d H:i:s', strtotime("+{$months} months", $ts));
    }
}
