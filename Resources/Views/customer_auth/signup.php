<?php
$old = $old ?? [];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sign up | CTG Points</title>
    <link rel="stylesheet" href="<?= asset('css/app.css') ?>">
</head>
<body class="auth-page">
    <div class="auth-card" style="max-width: 560px;">
        <div class="brand-mark">
            <div class="logo">CTG<span class="accent">·</span>Points</div>
            <div class="tagline">Customer Registration</div>
        </div>

        <?php if ($flash = flash_pop('error')): ?>
            <div class="flash error" style="margin-bottom: 18px;"><span><?= e($flash) ?></span></div>
        <?php endif; ?>
        <?php if ($flash = flash_pop('success')): ?>
            <div class="flash success" style="margin-bottom: 18px;"><span><?= e($flash) ?></span></div>
        <?php endif; ?>

        <form method="POST" action="<?= url('/signup') ?>">
            <?= csrf_field() ?>

            <div class="form-group">
                <label class="form-label">Full name *</label>
                <input type="text" name="name" class="form-input" required maxlength="180"
                       value="<?= e($old['name'] ?? '') ?>" placeholder="Dr. John Smith">
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label class="form-label">Email *</label>
                    <input type="email" name="email" class="form-input" required maxlength="160"
                           value="<?= e($old['email'] ?? '') ?>" placeholder="you@clinic.com">
                </div>
                <div class="form-group">
                    <label class="form-label">Phone</label>
                    <input type="text" name="phone" class="form-input" maxlength="40"
                           value="<?= e($old['phone'] ?? '') ?>" placeholder="+66...">
                </div>
            </div>

            <div class="form-group">
                <label class="form-label">Billing address</label>
                <textarea name="billing_address" class="form-input" rows="2"
                          placeholder="Street, City, Postal Code, Country"><?= e($old['billing_address'] ?? '') ?></textarea>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label class="form-label">License number</label>
                    <input type="text" name="medical_license" class="form-input" maxlength="120"
                           value="<?= e($old['medical_license'] ?? '') ?>" placeholder="License/permit number">
                </div>
                <div class="form-group">
                    <label class="form-label">License type</label>
                    <select name="license_type" class="form-input">
                        <option value="">— select —</option>
                        <option value="medical" <?= ($old['license_type'] ?? '') === 'medical' ? 'selected' : '' ?>>Medical License</option>
                        <option value="clinic"  <?= ($old['license_type'] ?? '') === 'clinic'  ? 'selected' : '' ?>>Clinic License</option>
                        <option value="other"   <?= ($old['license_type'] ?? '') === 'other'   ? 'selected' : '' ?>>Other</option>
                    </select>
                </div>
            </div>

            <div class="form-divider"><span>Set your password</span></div>

            <div class="form-row">
                <div class="form-group">
                    <label class="form-label">Password *</label>
                    <input type="password" name="password" class="form-input" required minlength="8" autocomplete="new-password">
                    <p class="form-hint">At least 8 characters.</p>
                </div>
                <div class="form-group">
                    <label class="form-label">Confirm password *</label>
                    <input type="password" name="password_confirm" class="form-input" required minlength="8" autocomplete="new-password">
                </div>
            </div>

            <button type="submit" class="btn btn-primary" style="width: 100%; margin-top: 12px;">Create account</button>

            <p style="text-align: center; margin-top: 18px; font-size: 13px; color: var(--ink-mute);">
                Already have an account? <a href="<?= url('/login') ?>" class="link" style="color: var(--brand-dk);">Sign in</a>
            </p>
        </form>
    </div>
</body>
</html>
