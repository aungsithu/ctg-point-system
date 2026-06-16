<?php $this->extend('layouts/app'); ?>

<?php $this->section('content'); ?>
<div class="page-head">
    <div>
        <p class="eyebrow"><?= t('users.crumb') ?></p>
        <h1 class="page-title"><?= t('users.page_title') ?></h1>
        <p class="page-sub"><?= t('users.page_sub') ?></p>
    </div>
    <div class="page-actions">
        <a href="<?= url('/vault/new') ?>" class="btn btn-primary"><?= t('users.new_user') ?></a>
    </div>
</div>

<div class="panel">
    <div class="panel-head">
        <h2 class="panel-title"><?= t('users.all_accounts') ?></h2>
        <span class="muted-text"><?= t('users.count_users', ['n' => number_format(count($users))]) ?></span>
    </div>
    <div class="panel-body p-0">
        <table class="data-table">
            <thead>
                <tr>
                    <th><?= t('users.th_name') ?></th>
                    <th><?= t('users.th_username') ?></th>
                    <th><?= t('users.th_role') ?></th>
                    <th><?= t('users.th_status') ?></th>
                    <th><?= t('users.th_last_login') ?></th>
                    <th class="num"><?= t('common.actions') ?></th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($users)): ?>
                    <tr><td colspan="6" class="empty-cell"><?= t('users.no_users') ?></td></tr>
                <?php else: ?>
                    <?php foreach ($users as $u):
                        $roleLabel = [
                            'user'       => t('users.role_user'),
                            'staff'      => t('users.role_staff'),
                            'admin'      => t('users.role_admin'),
                            'superadmin' => t('users.role_super'),
                        ][$u['role']] ?? $u['role'];
                    ?>
                        <tr>
                            <td>
                                <strong><?= e($u['full_name']) ?></strong>
                                <?php if (!empty($u['email'])): ?>
                                    <div class="muted-text" style="font-size: 12px;"><?= e($u['email']) ?></div>
                                <?php endif; ?>
                            </td>
                            <td><code class="code-pill"><?= e($u['username']) ?></code></td>
                            <td>
                                <span class="role-badge role-<?= e($u['role']) ?>">
                                    <?= e($roleLabel) ?>
                                </span>
                            </td>
                            <td>
                                <?php if ($u['is_active']): ?>
                                    <span class="status-dot status-active"><?= t('users.st_active') ?></span>
                                <?php else: ?>
                                    <span class="status-dot status-inactive"><?= t('users.st_disabled') ?></span>
                                <?php endif; ?>
                            </td>
                            <td class="muted-text">
                                <?= $u['last_login_at'] ? format_date_loc($u['last_login_at']) . ', ' . date('H:i', strtotime($u['last_login_at'])) : t('users.never') ?>
                            </td>
                            <td class="num">
                                <a href="<?= url('/vault/' . $u['id'] . '/edit') ?>" class="btn btn-ghost btn-xs"><?= t('users.edit') ?></a>
                                <?php if ($u['id'] != auth()['id']): ?>
                                    <form method="POST" action="<?= url('/vault/' . $u['id'] . '/remove') ?>" style="display:inline" onsubmit="return confirm('<?= e(t('users.delete_confirm', ['name' => $u['username']])) ?>')">
                                        <?= csrf_field() ?>
                                        <button type="submit" class="btn btn-ghost btn-xs btn-danger-text"><?= t('users.remove') ?></button>
                                    </form>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?php $this->endSection(); ?>
