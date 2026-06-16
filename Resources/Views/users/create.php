<?php $this->extend('layouts/app'); ?>

<?php $this->section('content'); ?>
<div class="page-head">
    <div>
        <p class="eyebrow"><?= t('users.crumb') ?></p>
        <h1 class="page-title"><?= t('users.new_title') ?></h1>
        <p class="page-sub"><?= t('users.new_sub') ?></p>
    </div>
    <div class="page-actions">
        <a href="<?= url('/vault') ?>" class="btn btn-ghost"><?= t('users.back_users') ?></a>
    </div>
</div>

<div class="panel form-panel">
    <div class="panel-body">
    <form method="POST" action="<?= url('/vault') ?>">
        <?= csrf_field() ?>

        <div class="form-row">
            <div class="form-group">
                <label class="form-label" for="full_name"><?= t('users.full_name') ?></label>
                <input type="text" name="full_name" id="full_name" class="form-input"
                       value="<?= e($old['full_name'] ?? '') ?>" required maxlength="120">
            </div>
            <div class="form-group">
                <label class="form-label" for="email"><?= t('users.email') ?> <span class="muted-text"><?= t('common.optional') ?></span></label>
                <input type="email" name="email" id="email" class="form-input"
                       value="<?= e($old['email'] ?? '') ?>" maxlength="160">
            </div>
        </div>

        <div class="form-row">
            <div class="form-group">
                <label class="form-label" for="username"><?= t('users.username') ?></label>
                <input type="text" name="username" id="username" class="form-input"
                       value="<?= e($old['username'] ?? '') ?>" required maxlength="60"
                       pattern="[a-zA-Z0-9_.]+" autocomplete="off">
                <p class="form-hint"><?= t('users.username_hint') ?></p>
            </div>
            <div class="form-group">
                <label class="form-label" for="role"><?= t('users.role') ?></label>
                <select name="role" id="role" class="form-input" required>
                    <option value="user"      <?= ($old['role'] ?? '') === 'user' ? 'selected' : '' ?>><?= t('users.role_user_full') ?></option>
                    <option value="staff"     <?= ($old['role'] ?? '') === 'staff' ? 'selected' : '' ?>><?= t('users.role_staff_full') ?></option>
                    <option value="admin"     <?= ($old['role'] ?? '') === 'admin' ? 'selected' : '' ?>><?= t('users.role_admin_full') ?></option>
                    <?php if (auth()['role'] === 'superadmin'): ?>
                        <option value="superadmin" <?= ($old['role'] ?? '') === 'superadmin' ? 'selected' : '' ?>><?= t('users.role_super_full') ?></option>
                    <?php endif; ?>
                </select>
            </div>
        </div>

        <div class="form-row">
            <div class="form-group">
                <label class="form-label" for="password"><?= t('users.password') ?></label>
                <input type="password" name="password" id="password" class="form-input"
                       required minlength="8" autocomplete="new-password">
                <p class="form-hint"><?= t('users.pw_hint') ?></p>
            </div>
            <div class="form-group">
                <label class="form-label" for="password_confirm"><?= t('users.confirm_pw') ?></label>
                <input type="password" name="password_confirm" id="password_confirm" class="form-input"
                       required minlength="8" autocomplete="new-password">
            </div>
        </div>

        <div class="form-group">
            <label class="form-checkbox">
                <input type="checkbox" name="is_active" value="1"
                       <?= !isset($old['is_active']) || $old['is_active'] ? 'checked' : '' ?>>
                <span><?= t('users.active_can_login') ?></span>
            </label>
        </div>

        <div class="form-actions">
            <button type="submit" class="btn btn-primary"><?= t('users.create_user_btn') ?></button>
            <a href="<?= url('/vault') ?>" class="btn btn-ghost"><?= t('common.cancel') ?></a>
        </div>
    </form>
    </div>
</div>
<?php $this->endSection(); ?>
