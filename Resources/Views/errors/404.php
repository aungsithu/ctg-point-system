<?php $title = '404 — Page not found'; ?>
<!DOCTYPE html>
<html lang="<?= function_exists('locale') ? locale() : 'en' ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $title ?> | CTG Points</title>
    <link rel="stylesheet" href="<?= asset('css/app.css') ?>">
    <style>
        body { background: var(--bg, #faf8f3); margin: 0; display: flex; align-items: center; justify-content: center; min-height: 100vh; }
        .err-card { background: #fff; border: 1px solid var(--line, #e5e0d6); border-radius: 16px; padding: 56px 48px; max-width: 480px; width: 90%; text-align: center; box-shadow: 0 4px 32px rgba(0,0,0,0.06); }
        .err-brand { font-family: var(--font-display, Georgia, serif); font-size: 20px; font-weight: 500; color: var(--ink-mute, #8a857f); margin-bottom: 32px; letter-spacing: -0.01em; }
        .err-brand span { color: var(--brand, #c8351c); }
        .err-code { font-family: var(--font-display, Georgia, serif); font-size: 96px; font-weight: 500; line-height: 1; color: var(--line, #e5e0d6); margin: 0 0 8px; }
        .err-title { font-size: 22px; font-weight: 600; color: var(--ink, #1a1817); margin: 0 0 10px; }
        .err-sub { font-size: 14px; color: var(--ink-mute, #8a857f); margin: 0 0 32px; line-height: 1.6; }
        .err-actions { display: flex; gap: 10px; justify-content: center; flex-wrap: wrap; }
    </style>
</head>
<body>
    <div class="err-card">
        <div class="err-brand">CTG<span>·</span>Points</div>
        <p class="err-code">404</p>
        <h1 class="err-title">Page not found</h1>
        <p class="err-sub">The page you're looking for doesn't exist or may have been moved.</p>
        <div class="err-actions">
            <a href="<?= url('/console') ?>" class="btn btn-primary">Go to dashboard</a>
            <button onclick="history.back()" class="btn btn-ghost">Go back</button>
        </div>
    </div>
</body>
</html>