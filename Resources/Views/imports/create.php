<?php
use App\Core\View;
View::extend('layouts.app');
$pageTitle = t('imports.new_title');
$crumb     = t('imports.crumb');
$title     = t('imports.new_title');
View::section('content');
?>

<div class="toolbar mt-0" style="margin-bottom:18px;">
  <a href="<?= url('/intake') ?>" class="btn btn-ghost btn-sm"><?= t('imports.back_to_imports') ?></a>
</div>

<div class="card" style="max-width:780px;">
  <div class="card-header">
    <h2><?= t('imports.upload_csv') ?></h2>
    <a class="btn btn-ghost btn-sm" href="<?= url('/payload/template') ?>"><?= t('imports.download_template') ?></a>
  </div>

  <form method="post" action="<?= url('/intake') ?>" enctype="multipart/form-data">
    <?= csrf_field() ?>

    <div class="form-row full">
      <div class="field">
        <label><?= t('imports.csv_file') ?></label>
        <input type="file" name="csv_file" accept=".csv,text/csv" required>
        <span class="help"><?= t('imports.csv_help') ?></span>
      </div>
    </div>

    <div class="form-row full">
      <div class="field">
        <label><?= t('imports.batch_label') ?></label>
        <input type="text" name="batch_label" required placeholder="<?= t('imports.batch_label_ph') ?>" value="<?= e('Import ' . date('Y-m-d')) ?>">
      </div>
    </div>

    <div class="form-row thirds">
      <div class="field">
        <label><?= t('imports.period_type') ?></label>
        <select name="period_type" id="period_type">
          <option value="month" selected><?= t('imports.period_monthly') ?></option>
          <option value="year"><?= t('imports.period_yearly') ?></option>
          <option value="custom"><?= t('imports.period_custom') ?></option>
        </select>
      </div>
      <div class="field">
        <label><?= t('imports.year_label') ?></label>
        <select name="period_year" required>
          <?php for ($y = (int)date('Y') + 1; $y >= 2020; $y--): ?>
            <option value="<?= $y ?>" <?= $y == (int)date('Y') ? 'selected' : '' ?>><?= $y ?></option>
          <?php endfor; ?>
        </select>
      </div>
      <div class="field" id="month_field">
        <label><?= t('imports.month_label') ?></label>
        <select name="period_month">
          <?php for ($m = 1; $m <= 12; $m++): ?>
            <option value="<?= $m ?>" <?= $m == (int)date('n') ? 'selected' : '' ?>>
              <?= str_pad((string)$m, 2, '0', STR_PAD_LEFT) ?> — <?= thai_month($m) ?>
            </option>
          <?php endfor; ?>
        </select>
      </div>
    </div>

    <div class="form-row full">
      <div class="field">
        <label><?= t('imports.notes_label') ?></label>
        <textarea name="notes" rows="2" placeholder="<?= t('imports.notes_ph') ?>"></textarea>
      </div>
    </div>

    <div class="flash info" style="border-left-color:var(--info);">
      <span><?= t_raw('imports.tip_msg') ?></span>
    </div>

    <button type="submit" class="btn btn-primary"><?= t('imports.preview_btn') ?></button>
    <a href="<?= url('/intake') ?>" class="btn btn-ghost"><?= t('common.cancel') ?></a>
  </form>
</div>

<?php if (!empty($recent_periods)): ?>
<div class="card mt-3" style="max-width:780px;">
  <div class="card-header">
    <h2><?= t('imports.recent_periods') ?></h2>
    <span class="muted-text" style="font-size:12px;"><?= t('imports.last_12_batches') ?></span>
  </div>
  <div style="overflow-x:auto;">
    <table class="data-table">
      <thead>
        <tr>
          <th><?= t('imports.th_period') ?></th>
          <th class="num"><?= t('imports.th_batches') ?></th>
          <th class="num"><?= t('imports.th_rows') ?></th>
          <th class="num"><?= t('imports.th_points') ?></th>
          <th><?= t('imports.th_last_imported') ?></th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($recent_periods as $rp): ?>
          <tr>
            <td>
              <strong>
                <?php if ($rp['period_month']): ?>
                  <?= e(thai_month((int)$rp['period_month'])) ?> <?= e($rp['period_year']) ?>
                <?php else: ?>
                  <?= t('imports.year_only', ['year' => e($rp['period_year'])]) ?>
                <?php endif; ?>
              </strong>
              <?php if ((int)$rp['batch_count'] > 1): ?>
                <span class="badge warn" style="margin-left: 6px;"><?= t('imports.n_batches', ['n' => (int)$rp['batch_count']]) ?></span>
              <?php endif; ?>
            </td>
            <td class="num"><?= number_format($rp['batch_count']) ?></td>
            <td class="num"><?= number_format($rp['rows_total']) ?></td>
            <td class="num"><?= number_format($rp['points_total']) ?></td>
            <td class="muted-text" style="font-size:13px;">
              <?= format_date_loc($rp['last_imported']) ?>, <?= date('H:i', strtotime($rp['last_imported'])) ?>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
<?php endif; ?>

<script>
(function () {
  var sel = document.getElementById('period_type');
  var mfield = document.getElementById('month_field');
  function sync() { mfield.style.display = (sel.value === 'month') ? '' : 'none'; }
  sel.addEventListener('change', sync); sync();
})();
</script>

<?php View::endSection(); ?>
