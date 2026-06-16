<?php
/**
 * Global helper functions
 */

function e(?string $value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES | ENT_HTML5, 'UTF-8');
}

function url(string $path = ''): string
{
    $base = rtrim(($_SERVER['SCRIPT_NAME'] ? dirname($_SERVER['SCRIPT_NAME']) : '/'), '/\\');
    if ($base === '\\' || $base === '.') $base = '';
    return $base . '/' . ltrim($path, '/');
}

function asset(string $path): string
{
    return url('assets/' . ltrim($path, '/'));
}

function redirect(string $path): void
{
    header('Location: ' . url($path));
    exit;
}

function back(): void
{
    $ref = $_SERVER['HTTP_REFERER'] ?? url('/');
    header('Location: ' . $ref);
    exit;
}

function old(string $key, $default = ''): string
{
    $old = \App\Core\Session::flashGet('_old');
    return e($old[$key] ?? $default);
}

function csrf_token(): string
{
    return \App\Core\Session::csrfToken();
}

function csrf_field(): string
{
    return '<input type="hidden" name="_token" value="' . csrf_token() . '">';
}

function auth(): ?array
{
    return \App\Core\Auth::user();
}

function user_role(): ?string
{
    $u = auth();
    return $u['role'] ?? null;
}

function can(string $action): bool
{
    return \App\Core\Auth::can($action);
}

function flash(string $type, string $msg): void
{
    \App\Core\Session::flash('flash', ['type' => $type, 'message' => $msg]);
}

function flash_pop(string $type): ?string
{
    $f = $_SESSION['_flash_old']['flash'] ?? null;
    if ($f && ($f['type'] ?? null) === $type) {
        unset($_SESSION['_flash_old']['flash']);
        return $f['message'] ?? null;
    }
    return null;
}

function format_number($num, int $decimals = 0): string
{
    if ($num === null || $num === '') return '-';
    return number_format((float)$num, $decimals, '.', ',');
}

function format_points($num): string
{
    if ($num === null || (float)$num == 0) return '-';
    return number_format((float)$num, 0, '.', ',');
}

function format_date($date): string
{
    if (!$date) return '-';
    return date('d/m/Y', strtotime($date));
}

function format_datetime($date): string
{
    if (!$date) return '-';
    return date('d/m/Y H:i', strtotime($date));
}

function thai_month(int $m): string
{
    $months = ['', 'มกราคม', 'กุมภาพันธ์', 'มีนาคม', 'เมษายน', 'พฤษภาคม', 'มิถุนายน',
               'กรกฎาคม', 'สิงหาคม', 'กันยายน', 'ตุลาคม', 'พฤศจิกายน', 'ธันวาคม'];
    return $months[$m] ?? '';
}

function view(string $name, array $data = []): string
{
    return \App\Core\View::render($name, $data);
}

// ─────────────────────────────────────────────────────────────────────────
// i18n helpers — language strings and locale-aware date formatting
// (Added by the language patch — required by the lang_switch partial and views)
// ─────────────────────────────────────────────────────────────────────────

/**
 * Translate a key. Returns the string with HTML entities escaped — safe for
 * direct use in views like `<?= t('nav.dashboard') ?>`.
 *
 * Use t_raw() instead if your translation includes intentional HTML (<strong>, etc).
 */
if (!function_exists('t')) {
    function t(string $key, array $params = []): string
    {
        $raw = \App\Core\Lang::get($key, $params);
        return htmlspecialchars($raw, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}

/**
 * Translate a key WITHOUT escaping. Use ONLY when the translation contains
 * trusted HTML markup like <strong> or <em> from your lang file. Placeholder
 * values are NOT escaped either — pass pre-escaped values if user-provided.
 */
if (!function_exists('t_raw')) {
    function t_raw(string $key, array $params = []): string
    {
        return \App\Core\Lang::get($key, $params);
    }
}

/** Current active locale (e.g. 'en' or 'th'). */
if (!function_exists('locale')) {
    function locale(): string
    {
        return \App\Core\Lang::current();
    }
}

/**
 * Format a date in the active locale.
 *   en: '8 May 2026'
 *   th: '8 พ.ค. 2569'   (Buddhist Era year)
 *
 * Accepts a string (anything strtotime() understands) or a Unix timestamp.
 */
if (!function_exists('format_date_loc')) {
    function format_date_loc($value): string
    {
        if (!$value) return '—';
        $ts = is_numeric($value) ? (int)$value : strtotime((string)$value);
        if ($ts === false) return '—';

        if (locale() === 'th') {
            $abbr = ['', 'ม.ค.', 'ก.พ.', 'มี.ค.', 'เม.ย.', 'พ.ค.', 'มิ.ย.',
                     'ก.ค.', 'ส.ค.', 'ก.ย.', 'ต.ค.', 'พ.ย.', 'ธ.ค.'];
            return (int)date('j', $ts) . ' ' . $abbr[(int)date('n', $ts)] . ' ' . (date('Y', $ts) + 543);
        }
        return date('j M Y', $ts);
    }
}
