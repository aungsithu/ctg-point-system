<?php $this->extend('layouts/app'); ?>

<?php $this->section('content'); ?>
<div class="page-head">
    <div>
        <p class="eyebrow"><?= t('users.crumb') ?></p>
        <h1 class="page-title"><?= t('users.edit_title') ?></h1>
        <p class="page-sub"><?= e($user['full_name']) ?> &middot; <code class="code-pill"><?= e($user['username']) ?></code></p>
    </div>
    <div class="page-actions">
        <a href="<?= url('/vault') ?>" class="btn btn-ghost"><?= t('users.back_users') ?></a>
    </div>
</div>

<div class="panel form-panel">
    <div class="panel-body">
    <form method="POST" action="<?= url('/vault/' . $user['id']) ?>">
        <?= csrf_field() ?>
        <input type="hidden" name="_method" value="PUT">

        <div class="form-row">
            <div class="form-group">
                <label class="form-label" for="full_name"><?= t('users.full_name') ?></label>
                <input type="text" name="full_name" id="full_name" class="form-input"
                       value="<?= e($user['full_name']) ?>" required maxlength="120">
            </div>
            <div class="form-group">
                <label class="form-label" for="email"><?= t('users.email') ?> <span class="muted-text"><?= t('common.optional') ?></span></label>
                <input type="email" name="email" id="email" class="form-input"
                       value="<?= e($user['email']) ?>" maxlength="160">
            </div>
        </div>

        <div class="form-row">
            <div class="form-group">
                <label class="form-label" for="username"><?= t('users.username') ?></label>
                <input type="text" name="username" id="username" class="form-input"
                       value="<?= e($user['username']) ?>" required maxlength="60"
                       pattern="[a-zA-Z0-9_.]+">
            </div>
            <div class="form-group">
                <label class="form-label" for="role"><?= t('users.role') ?></label>
                <select name="role" id="role" class="form-input" required
                        <?= ($user['id'] == auth()['id'] && $user['role'] === 'superadmin') ? 'disabled' : '' ?>>
                    <option value="user"      <?= $user['role'] === 'user' ? 'selected' : '' ?>><?= t('users.role_user') ?></option>
                    <option value="staff"     <?= $user['role'] === 'staff' ? 'selected' : '' ?>><?= t('users.role_staff') ?></option>
                    <option value="admin"     <?= $user['role'] === 'admin' ? 'selected' : '' ?>><?= t('users.role_admin') ?></option>
                    <?php if (auth()['role'] === 'superadmin'): ?>
                        <option value="superadmin" <?= $user['role'] === 'superadmin' ? 'selected' : '' ?>><?= t('users.role_super') ?></option>
                    <?php endif; ?>
                </select>
                <?php if ($user['id'] == auth()['id'] && $user['role'] === 'superadmin'): ?>
                    <input type="hidden" name="role" value="superadmin">
                    <p class="form-hint"><?= t('users.cant_demote') ?></p>
                <?php endif; ?>
            </div>
        </div>

        <div class="form-divider">
            <span><?= t('users.pw_section') ?></span>
        </div>

        <div class="form-row">
            <div class="form-group">
                <label class="form-label" for="password"><?= t('users.new_pw') ?> <span class="muted-text"><?= t('users.new_pw_hint') ?></span></label>
                <input type="password" name="password" id="password" class="form-input"
                       minlength="8" autocomplete="new-password">
            </div>
            <div class="form-group">
                <label class="form-label" for="password_confirm"><?= t('users.confirm_new_pw') ?></label>
                <input type="password" name="password_confirm" id="password_confirm" class="form-input"
                       minlength="8" autocomplete="new-password">
            </div>
        </div>

        <div class="form-group">
            <label class="form-checkbox">
                <input type="checkbox" name="is_active" value="1"
                       <?= $user['is_active'] ? 'checked' : '' ?>
                       <?= $user['id'] == auth()['id'] ? 'disabled' : '' ?>>
                <span><?= t('users.active_can_login') ?></span>
            </label>
            <?php if ($user['id'] == auth()['id']): ?>
                <input type="hidden" name="is_active" value="1">
                <p class="form-hint"><?= t('users.cant_disable_self') ?></p>
            <?php endif; ?>
        </div>

        <div class="form-actions">
            <button type="submit" class="btn btn-primary"><?= t('common.save_changes') ?></button>
            <a href="<?= url('/vault') ?>" class="btn btn-ghost"><?= t('common.cancel') ?></a>
        </div>
    </form>
    </div>
</div>
<?php $this->endSection(); ?>
