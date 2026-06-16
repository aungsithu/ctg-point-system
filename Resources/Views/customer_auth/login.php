<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sign in | CTG Points</title>
    <link rel="stylesheet" href="<?= asset('css/app.css') ?>">
</head>
<body class="auth-page">
    <div class="auth-card">
        <div class="brand-mark">
            <div class="logo">CTG<span class="accent">·</span>Points</div>
            <div class="tagline">Customer Sign In</div>
        </div>

        <?php if ($flash = flash_pop('error')): ?>
            <div class="flash error" style="margin-bottom: 18px;"><span><?= e($flash) ?></span></div>
        <?php endif; ?>
        <?php if ($flash = flash_pop('success')): ?>
            <div class="flash success" style="margin-bottom: 18px;"><span><?= e($flash) ?></span></div>
        <?php endif; ?>

        <form method="POST" action="<?= url('/login') ?>">
            <?= csrf_field() ?>

            <div class="form-group">
                <label class="form-label">Email</label>
                <input type="email" name="email" class="form-input" required autofocus>
            </div>

            <div class="form-group">
                <label class="form-label">Password</label>
                <input type="password" name="password" class="form-input" required autocomplete="current-password">
            </div>

            <button type="submit" class="btn btn-primary" style="width: 100%; margin-top: 12px;">Sign in</button>

            <p style="text-align: center; margin-top: 18px; font-size: 13px; color: var(--ink-mute);">
                Don't have an account? <a href="<?= url('/signup') ?>" class="link" style="color: var(--brand-dk);">Sign up</a>
            </p>
        </form>

        <div style="margin-top: 28px; padding-top: 18px; border-top: 1px solid var(--line-soft); text-align: center;">
            <p style="font-size: 12px; color: var(--ink-mute); margin: 0;">
                Staff portal: <a href="<?= url('/portal') ?>" class="link">/portal</a>
            </p>
        </div>
    </div>
</body>
</html>
