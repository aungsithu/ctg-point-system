<?php
/**
 * Language switcher pill — segmented toggle with globe icon.
 *
 * Drop in via:  <?php include VIEWS_PATH . '/partials/lang_switch.php'; ?>
 *
 * Optional vars (set BEFORE include):
 *   $langSwitchVariant  'light' (for dark backgrounds — sidebars, customer header)
 *                       'dark'  (for light pages — admin topbar, login screens)
 *   $langSwitchClass    extra CSS class on the wrapper
 */

$variant = $langSwitchVariant ?? 'light';
$extra   = $langSwitchClass   ?? '';
$cur     = locale();

// Where to bounce back to — current path + query string, locale-switch-safe
$requestUri = $_SERVER['REQUEST_URI'] ?? '/';
$base       = rtrim(dirname($_SERVER['SCRIPT_NAME'] ?? ''), '/\\');

// Strip the script base (e.g. /Public) from the URI
$returnTo = $requestUri;
if ($base && strpos($returnTo, $base) === 0) {
    $returnTo = substr($returnTo, strlen($base));
}
$returnTo = '/' . ltrim($returnTo, '/');

// Never bounce back to the lang switcher itself (would loop)
if (strpos($returnTo, '/lang/') === 0) {
    $returnTo = '/';
}

$qs = '?to=' . rawurlencode($returnTo);
?>
<div class="lang-switch lang-switch--<?= e($variant) ?> <?= e($extra) ?>" role="group" aria-label="<?= t('common.language') ?>">
    <span class="lang-switch-icon" aria-hidden="true">
        <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <circle cx="12" cy="12" r="10"></circle>
            <path d="M2 12h20"></path>
            <path d="M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z"></path>
        </svg>
    </span>
    <a href="<?= url('/lang/en' . $qs) ?>"
       class="lang-opt <?= $cur === 'en' ? 'is-active' : '' ?>"
       aria-current="<?= $cur === 'en' ? 'true' : 'false' ?>"
       hreflang="en">EN</a>
    <a href="<?= url('/lang/th' . $qs) ?>"
       class="lang-opt <?= $cur === 'th' ? 'is-active' : '' ?>"
       aria-current="<?= $cur === 'th' ? 'true' : 'false' ?>"
       hreflang="th">ไทย</a>
</div>