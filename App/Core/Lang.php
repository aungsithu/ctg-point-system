<?php
namespace App\Core;

/**
 * Lightweight i18n. Reads language strings from Resources/lang/<locale>.php
 * and resolves dotted keys like 'nav.dashboard' with placeholder substitution.
 *
 * Falls back to English if a key is missing in the active locale.
 */
class Lang
{
    public const SUPPORTED = ['en', 'th'];
    public const DEFAULT   = 'en';

    /** @var array Cached language arrays: ['en' => [...], 'th' => [...]] */
    private static array $cache = [];

    /** Return the currently active locale (from session, else default). */
    public static function current(): string
    {
        if (session_status() === PHP_SESSION_NONE) {
            @session_start();
        }
        $loc = $_SESSION['locale'] ?? self::DEFAULT;
        return in_array($loc, self::SUPPORTED, true) ? $loc : self::DEFAULT;
    }

    /** Set the session locale (called by LocaleController). */
    public static function setLocale(string $locale): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            @session_start();
        }
        if (in_array($locale, self::SUPPORTED, true)) {
            $_SESSION['locale'] = $locale;
        }
    }

    /**
     * Resolve a dotted key like 'nav.dashboard' to its translated string.
     * Placeholders use :name syntax — pass values in $params.
     *
     * If the key is missing in the active locale, falls back to English.
     * If still missing, returns the key itself so devs can spot it.
     */
    public static function get(string $key, array $params = []): string
    {
        $loc = self::current();
        $val = self::lookup($loc, $key);

        if ($val === null && $loc !== self::DEFAULT) {
            $val = self::lookup(self::DEFAULT, $key);
        }

        if ($val === null) {
            return $key;  // Fallback — visible to devs so missing keys can be added
        }

        if ($params) {
            foreach ($params as $k => $v) {
                $val = str_replace(':' . $k, (string)$v, $val);
            }
        }
        return $val;
    }

    /** Resolve a dotted key against a specific locale's data, or NULL if missing. */
    private static function lookup(string $locale, string $key): ?string
    {
        $data = self::load($locale);
        $parts = explode('.', $key);
        $cur = $data;
        foreach ($parts as $p) {
            if (!is_array($cur) || !array_key_exists($p, $cur)) return null;
            $cur = $cur[$p];
        }
        return is_string($cur) ? $cur : null;
    }

    /** Load and cache a language file. */
    private static function load(string $locale): array
    {
        if (isset(self::$cache[$locale])) return self::$cache[$locale];

        $path = self::langPath() . '/' . $locale . '.php';
        if (!is_file($path)) {
            self::$cache[$locale] = [];
            return self::$cache[$locale];
        }

        $data = include $path;
        self::$cache[$locale] = is_array($data) ? $data : [];
        return self::$cache[$locale];
    }

    /** Compute Resources/lang path relative to the project root. */
    private static function langPath(): string
    {
        // BASE_PATH is set in Public/index.php and points to project root
        if (defined('BASE_PATH')) {
            return BASE_PATH . '/Resources/lang';
        }
        // Fallback: 3 levels up from App/Core/
        return dirname(__DIR__, 2) . '/Resources/lang';
    }

    /** Detect browser's preferred locale from Accept-Language header. */
    public static function detectFromBrowser(): string
    {
        $hdr = $_SERVER['HTTP_ACCEPT_LANGUAGE'] ?? '';
        if (stripos($hdr, 'th') === 0 || str_contains(strtolower($hdr), ',th')) {
            return 'th';
        }
        return self::DEFAULT;
    }
}
