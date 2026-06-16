<?php $this->extend('layouts/app'); ?>

<?php $this->section('content'); ?>
<div class="page-head">
    <div>
        <p class="eyebrow"><?= t('profile.crumb') ?></p>
        <h1 class="page-title"><?= t('profile.page_title') ?></h1>
        <p class="page-sub"><?= t('profile.page_sub') ?></p>
    </div>
</div>

<div class="profile-grid">
    <div class="panel form-panel">
        <div class="panel-head">
            <h2 class="panel-title"><?= t('profile.account_details') ?></h2>
        </div>
        <div class="panel-body">
            <form method="POST" action="<?= url('/profile') ?>">
                <?= csrf_field() ?>
                <input type="hidden" name="_method" value="PUT">

                <div class="form-group">
                    <label class="form-label" for="full_name"><?= t('profile.full_name') ?></label>
                    <input type="text" name="full_name" id="full_name" class="form-input"
                           value="<?= e($user['full_name']) ?>" required maxlength="120">
                </div>

                <div class="form-group">
                    <label class="form-label" for="email"><?= t('profile.email') ?></label>
                    <input type="email" name="email" id="email" class="form-input"
                           value="<?= e($user['email']) ?>" maxlength="160">
                </div>

                <div class="form-group">
                    <label class="form-label"><?= t('profile.username_label') ?></label>
                    <input type="text" class="form-input" value="<?= e($user['username']) ?>" disabled>
                    <p class="form-hint"><?= t('profile.username_hint') ?></p>
                </div>

                <div class="form-group">
                    <label class="form-label"><?= t('profile.role') ?></label>
                    <div>
                        <?php
                            $roleLabel = [
                                'user'       => t('users.role_user'),
                                'staff'      => t('users.role_staff'),
                                'admin'      => t('users.role_admin'),
                                'superadmin' => t('users.role_super'),
                            ][$user['role']] ?? $user['role'];
                        ?>
                        <span class="role-badge role-<?= e($user['role']) ?>">
                            <?= e($roleLabel) ?>
                        </span>
                    </div>
                </div>

                <div class="form-actions">
                    <button type="submit" class="btn btn-primary"><?= t('profile.save_details') ?></button>
                </div>
            </form>
        </div>
    </div>

    <div class="panel form-panel">
        <div class="panel-head">
            <h2 class="panel-title"><?= t('profile.change_password') ?></h2>
        </div>
        <div class="panel-body">
            <form method="POST" action="<?= url('/profile/password') ?>">
                <?= csrf_field() ?>

                <div class="form-group">
                    <label class="form-label" for="current_password"><?= t('profile.current_password') ?></label>
                    <input type="password" name="current_password" id="current_password"
                           class="form-input" required autocomplete="current-password">
                </div>

                <div class="form-group">
                    <label class="form-label" for="new_password"><?= t('profile.new_password') ?></label>
                    <input type="password" name="new_password" id="new_password"
                           class="form-input" required minlength="8" autocomplete="new-password">
                    <p class="form-hint"><?= t('profile.pw_hint_8') ?></p>
                </div>

                <div class="form-group">
                    <label class="form-label" for="new_password_confirm"><?= t('profile.confirm_new_pw') ?></label>
                    <input type="password" name="new_password_confirm" id="new_password_confirm"
                           class="form-input" required minlength="8" autocomplete="new-password">
                </div>

                <div class="form-actions">
                    <button type="submit" class="btn btn-primary"><?= t('profile.update_password') ?></button>
                </div>
            </form>
        </div>
    </div>
</div>

<style>
.profile-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 24px;
}
@media (max-width: 980px) {
    .profile-grid { grid-template-columns: 1fr; }
}
</style>
<?php $this->endSection(); ?>
