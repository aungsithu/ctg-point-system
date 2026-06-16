<?php
$customerName  = $_SESSION['customer_name']  ?? 'Customer';
$customerEmail = $_SESSION['customer_email'] ?? '';
$currentPath = '/' . trim(parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH) ?? '', '/');
$base = rtrim(dirname($_SERVER['SCRIPT_NAME']), '/\\');
if ($base && strpos($currentPath, $base) === 0) $currentPath = substr($currentPath, strlen($base));
$currentPath = '/' . trim($currentPath, '/');

$isActive = function ($p) use ($currentPath) {
    if ($p === '/my' && $currentPath === '/my') return 'active';
    if ($p === '/my' && $currentPath !== '/my' && strpos($currentPath, '/my/') === 0) return '';
    if (strpos($currentPath, $p) === 0 && $p !== '/my') return 'active';
    return '';
};
?>
<!DOCTYPE html>
<html lang="<?= e(locale()) ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= isset($title) ? e($title) . ' | ' : '' ?>CTG Points</title>
    <link rel="stylesheet" href="<?= asset('css/app.css') ?>">
    <?php if (locale() === 'th'): ?>
        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Sans+Thai:wght@400;500;600;700&family=Sarabun:wght@400;500;600;700&display=swap" rel="stylesheet">
    <?php endif; ?>
    <style>
        body { background: var(--bg); }
        .customer-shell { min-height: 100vh; display: flex; flex-direction: column; }

        /* Top header — dark, with brand accent */
        .customer-topbar {
            background: linear-gradient(180deg, #1a1817 0%, #221f1d 100%);
            color: #fff;
            border-bottom: 3px solid var(--brand);
            box-shadow: 0 2px 10px rgba(0,0,0,0.06);
        }
        .customer-topbar-inner {
            max-width: 1200px;
            margin: 0 auto;
            padding: 18px 36px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 24px;
        }
        .customer-topbar .brand-logo {
            font-family: var(--font-display);
            font-size: 24px;
            font-weight: 500;
            color: #fff;
            letter-spacing: -0.01em;
            text-decoration: none;
        }
        .customer-topbar .brand-logo .accent { color: var(--brand); }
        .customer-topbar .brand-tag-line {
            font-size: 10px;
            letter-spacing: 0.25em;
            text-transform: uppercase;
            color: #8a857f;
            margin-top: 2px;
        }

        .customer-nav {
            display: flex;
            gap: 4px;
            align-items: center;
        }
        .customer-nav a {
            color: #c8c2b6;
            text-decoration: none;
            font-size: 14px;
            font-weight: 500;
            padding: 8px 16px;
            border-radius: 6px;
            transition: all 0.15s;
        }
        .customer-nav a:hover {
            color: #fff;
            background: rgba(255,255,255,0.06);
            text-decoration: none;
        }
        .customer-nav a.active {
            color: #fff;
            background: rgba(200, 53, 28, 0.25);
        }
        .customer-nav .signout {
            color: #8a857f;
            margin-left: 8px;
            padding-left: 16px;
            border-left: 1px solid #2a2522;
            border-radius: 0;
        }
        .customer-nav .signout:hover {
            background: transparent;
            color: var(--brand-soft);
        }

        .customer-content {
            flex: 1;
            max-width: 1200px;
            width: 100%;
            margin: 0 auto;
            padding: 36px;
        }

        .customer-foot {
            text-align: center;
            padding: 24px 36px;
            color: var(--ink-mute);
            font-size: 12px;
            border-top: 1px solid var(--line);
            background: var(--surface);
        }

        @media (max-width: 700px) {
            .customer-topbar-inner { padding: 14px 18px; flex-direction: column; gap: 14px; align-items: stretch; }
            .customer-topbar .brand-logo { text-align: center; }
            .customer-nav { justify-content: center; flex-wrap: wrap; }
            .customer-content { padding: 24px 18px; }
        }
    </style>
</head>
<body>
<div class="customer-shell">
    <header class="customer-topbar">
        <div class="customer-topbar-inner">
            <a href="<?= url('/my') ?>" class="brand-logo">
                CTG<span class="accent">·</span>Points
                <div class="brand-tag-line"><?= t('common.tagline') ?></div>
            </a>
            <nav class="customer-nav">
                <a href="<?= url('/my') ?>" class="<?= $isActive('/my') ?>"><?= t('cnav.my_points') ?></a>
                <a href="<?= url('/my/profile') ?>" class="<?= $isActive('/my/profile') ?>"><?= t('cnav.profile') ?></a>
                <?php $langSwitchVariant = 'light'; include VIEWS_PATH . '/partials/lang_switch.php'; ?>
                <a href="<?= url('/logout') ?>" class="signout"><?= t('cnav.sign_out') ?></a>
            </nav>
        </div>
    </header>

    <main class="customer-content">
        <?php if ($flash = flash_pop('success')): ?>
            <div class="flash success" style="margin-bottom: 22px;"><span><?= e($flash) ?></span></div>
        <?php endif; ?>
        <?php if ($flash = flash_pop('error')): ?>
            <div class="flash error" style="margin-bottom: 22px;"><span><?= e($flash) ?></span></div>
        <?php endif; ?>

        <?= $sections['content'] ?? '' ?>
    </main>

    <footer class="customer-foot">
        <?= t('cnav.signed_in_as') ?> <?= e($customerName) ?>
        <?php if ($customerEmail): ?>· <?= e($customerEmail) ?><?php endif; ?>
    </footer>
</div>
</body>
</html>
