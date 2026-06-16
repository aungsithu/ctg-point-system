<?php
namespace App\Controllers;

use App\Core\Lang;

class LocaleController
{
    /**
     * Switch the session locale and bounce back to the page the user came from.
     * Route: GET /lang/{locale}?to=/some/path
     */
    public function set(string $locale): void
    {
        // Whitelist supported locales — never trust the URL
        if (!in_array($locale, Lang::SUPPORTED, true)) {
            $locale = Lang::DEFAULT;
        }

        Lang::setLocale($locale);

        // Where to send them back to — must be a relative path on this site
        $to = $_GET['to'] ?? '/';
        $to = $this->sanitizeReturn($to);

        // Don't bounce back to /lang/... or we'd loop
        if (strpos($to, '/lang/') === 0) {
            $to = '/';
        }

        redirect($to);
    }

    /**
     * Reject anything that isn't a simple relative path on our own site.
     * Strips off any matched script base so the redirect helper can add it back.
     */
    private function sanitizeReturn(string $raw): string
    {
        $raw = trim($raw);
        if ($raw === '') return '/';

        // Reject protocol-relative or absolute URLs (open-redirect protection)
        if (str_contains($raw, '://') || strpos($raw, '//') === 0) {
            return '/';
        }

        // Strip the script base if present (e.g. /heatpoints/Public)
        $base = rtrim(dirname($_SERVER['SCRIPT_NAME'] ?? ''), '/\\');
        if ($base && strpos($raw, $base) === 0) {
            $raw = substr($raw, strlen($base));
        }

        if ($raw === '' || $raw[0] !== '/') {
            $raw = '/' . ltrim($raw, '/');
        }
        return $raw;
    }
}
