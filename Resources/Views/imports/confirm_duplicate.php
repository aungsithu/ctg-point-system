<?php
use App\Core\View;
View::extend('layouts.app');
View::section('content');
?>

<div class="page-head">
    <div>
        <p class="eyebrow"><?= t('imports.crumb') ?></p>
        <h1 class="page-title"><?= t('imports.dup_title') ?></h1>
        <p class="page-sub"><?= t('imports.dup_sub') ?></p>
    </div>
</div>

<div class="panel" style="border-color: var(--warn); border-left: 4px solid var(--warn);">
    <div class="panel-head" style="background: var(--warn-bg);">
        <h2 class="panel-title" style="color: var(--warn);"><?= t('imports.dup_warn_title') ?></h2>
    </div>
    <div class="panel-body">
        <p style="margin: 0 0 18px;">
            <?= t_raw('imports.dup_about_to', ['period' => e($period_label)]) ?>
        </p>

        <div style="background: var(--surface-2); border: 1px solid var(--line); border-radius: 8px; padding: 16px; margin-bottom: 18px;">
            <div style="display: grid; grid-template-columns: 140px 1fr; gap: 8px 16px; font-size: 14px;">
                <span class="muted-text"><?= t('imports.dup_existing') ?></span>
                <strong>
                    <a href="<?= url('/intake/' . $existing['id']) ?>" target="_blank" class="link">
                        <?= e($existing['batch_label']) ?>
                    </a>
                </strong>

                <span class="muted-text"><?= t('imports.dup_imported_on') ?></span>
                <span><?= format_date_loc($existing['created_at']) ?>, <?= date('H:i', strtotime($existing['created_at'])) ?></span>

                <span class="muted-text"><?= t('imports.dup_rows') ?></span>
                <span><?= number_format($existing['total_rows']) ?></span>

                <span class="muted-text"><?= t('imports.dup_points') ?></span>
                <span><?= number_format($existing['total_points_added']) ?></span>
            </div>
        </div>

        <p style="margin: 0 0 18px;">
            <strong><?= t('imports.dup_what_happens') ?></strong><br>
            <?= t_raw('imports.dup_what_msg') ?>
        </p>

        <div style="background: #fef0ed; border: 1px solid #f0b8ad; border-radius: 8px; padding: 14px; margin-bottom: 22px;">
            <p style="margin: 0 0 8px; font-weight: 600; color: var(--brand-dk);"><?= t('imports.dup_recommended') ?></p>
            <p style="margin: 0; font-size: 14px;">
                <?= t_raw('imports.dup_rec_msg', ['url' => url('/intake/' . $existing['id'])]) ?>
            </p>
        </div>

        <form method="POST" action="<?= url('/intake') ?>" enctype="multipart/form-data">
            <?= csrf_field() ?>
            <input type="hidden" name="confirmed_duplicate" value="1">
            <input type="hidden" name="file_hash" value="<?= e($new_filehash) ?>">
            <input type="hidden" name="batch_label" value="<?= e($new_label) ?>">
            <input type="hidden" name="period_type" value="<?= e($period_type) ?>">
            <input type="hidden" name="period_year" value="<?= e($period_year) ?>">
            <?php if ($period_month !== null): ?>
                <input type="hidden" name="period_month" value="<?= e($period_month) ?>">
            <?php endif; ?>
            <input type="hidden" name="notes" value="<?= e($notes ?? '') ?>">
            <input type="hidden" name="csv_file_marker" value="<?= e($new_filename) ?>">

            <div class="form-group">
                <label class="form-checkbox">
                    <input type="checkbox" name="i_understand" value="1" required>
                    <span><?= t('imports.dup_understand', ['period' => e($period_label)]) ?></span>
                </label>
            </div>

            <div class="form-actions">
                <button type="submit" class="btn btn-danger"><?= t('imports.dup_import_anyway') ?></button>
                <a href="<?= url('/intake/new') ?>" class="btn btn-ghost"><?= t('imports.dup_cancel_back') ?></a>
            </div>
        </form>
    </div>
</div>

<?php View::endSection(); ?>
