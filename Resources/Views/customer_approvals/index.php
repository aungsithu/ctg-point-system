<?php
use App\Core\View;
View::extend('layouts.app');
View::section('content');
?>

<div class="page-head">
    <div>
        <p class="eyebrow"><?= t('approvals.crumb') ?></p>
        <h1 class="page-title"><?= t('approvals.page_title') ?></h1>
        <p class="page-sub"><?= t('approvals.page_sub') ?></p>
    </div>
</div>

<div class="panel">
    <div class="panel-head">
        <h2 class="panel-title"><?= t('approvals.awaiting') ?></h2>
        <span class="muted-text"><?= t('approvals.count_total', ['n' => number_format(count($pending))]) ?></span>
    </div>
    <div class="panel-body p-0">
        <table class="data-table">
            <thead>
                <tr>
                    <th><?= t('approvals.th_name') ?></th>
                    <th><?= t('approvals.th_email') ?></th>
                    <th><?= t('approvals.th_phone') ?></th>
                    <th><?= t('approvals.th_license') ?></th>
                    <th><?= t('approvals.th_registered') ?></th>
                    <th class="num"><?= t('common.actions') ?></th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($pending)): ?>
                    <tr>
                        <td colspan="6" class="empty-cell">
                            <?= t('approvals.no_pending') ?>
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($pending as $c): ?>
                        <tr>
                            <td>
                                <strong><?= e($c['name']) ?></strong>
                                <?php if (!empty($c['billing_address'])): ?>
                                    <div class="muted-text" style="font-size: 11px; margin-top: 4px; max-width: 320px; white-space: pre-wrap;"><?= e(mb_substr($c['billing_address'], 0, 80)) ?><?= mb_strlen($c['billing_address']) > 80 ? '…' : '' ?></div>
                                <?php endif; ?>
                            </td>
                            <td><?= e($c['email']) ?></td>
                            <td class="muted-text"><?= e($c['phone'] ?: '—') ?></td>
                            <td>
                                <?php if (!empty($c['medical_license'])): ?>
                                    <code class="code-pill"><?= e($c['medical_license']) ?></code>
                                    <?php if (!empty($c['license_type'])): ?>
                                        <?php
                                            $licenseLabel = [
                                                'medical' => t('auth.license_medical'),
                                                'clinic'  => t('auth.license_clinic'),
                                                'other'   => t('auth.license_other'),
                                            ][strtolower($c['license_type'])] ?? ucfirst($c['license_type']);
                                        ?>
                                        <div class="muted-text" style="font-size: 11px; margin-top: 4px;"><?= e($licenseLabel) ?></div>
                                    <?php endif; ?>
                                <?php else: ?>
                                    <span class="muted-text">—</span>
                                <?php endif; ?>
                            </td>
                            <td class="muted-text" style="font-size: 13px;">
                                <?php if (!empty($c['registered_at'])): ?>
                                    <?= format_date_loc($c['registered_at']) ?>
                                    <div style="font-size: 11px; color: var(--ink-mute);">
                                        <?= date('H:i', strtotime($c['registered_at'])) ?>
                                    </div>
                                <?php else: ?>
                                    <em><?= t('common.unknown') ?></em>
                                <?php endif; ?>
                            </td>
                            <td class="num">
                                <a href="<?= url('/ledger/customers/' . $c['id']) ?>" class="btn btn-ghost btn-xs"><?= t('approvals.view') ?></a>

                                <form method="POST" action="<?= url('/approvals/' . $c['id'] . '/approve') ?>" style="display:inline">
                                    <?= csrf_field() ?>
                                    <button type="submit" class="btn btn-primary btn-xs"><?= t('approvals.approve') ?></button>
                                </form>

                                <form method="POST" action="<?= url('/approvals/' . $c['id'] . '/reject') ?>"
                                      style="display:inline"
                                      onsubmit="return confirm('<?= e(t('approvals.reject_confirm', ['name' => $c['name']])) ?>')">
                                    <?= csrf_field() ?>
                                    <button type="submit" class="btn btn-ghost btn-xs btn-danger-text"><?= t('approvals.reject') ?></button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php View::endSection(); ?>
