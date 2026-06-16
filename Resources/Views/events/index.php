<?php
use App\Core\View;
use App\Models\HeatEvent;
View::extend('layouts.app');
View::section('content');

$byYear = [];
foreach ($events as $ev) {
    $y = (int)($ev['event_year'] ?? 0) ?: 'no_year';
    $byYear[$y][] = $ev;
}
krsort($byYear);
?>

<div class="page-head">
    <div>
        <p class="eyebrow"><?= t('events.crumb') ?></p>
        <h1 class="page-title"><?= t('events.page_title') ?></h1>
        <p class="page-sub"><?= t('events.page_sub') ?></p>
    </div>
    <div class="page-actions">
        <?php if (can('events.edit')): ?>
            <a href="<?= url('/catalog/pricing') ?>" class="btn btn-ghost"><?= t('events.pricing_link') ?></a>
        <?php endif; ?>
        <?php if (can('events.create')): ?>
            <a href="<?= url('/catalog/new') ?>" class="btn btn-primary"><?= t('events.new_event') ?></a>
        <?php endif; ?>
    </div>
</div>

<?php if (!empty($years)): ?>
<div class="toolbar mt-0" style="margin-bottom:16px;">
  <form method="get" action="<?= url('/catalog') ?>" class="filters" style="margin:0;">
    <div class="field">
      <label><?= t('events.idx_year_filter') ?></label>
      <select name="year" onchange="this.form.submit()">
        <option value=""><?= t('events.idx_filter_all') ?></option>
        <?php foreach ($years as $y): ?>
          <option value="<?= $y ?>" <?= ($selectedYear ?? null) == $y ? 'selected' : '' ?>><?= $y ?></option>
        <?php endforeach; ?>
      </select>
    </div>
  </form>
  <div class="spacer"></div>
  <span class="muted-text"><?= t('events.count_total', ['n' => number_format(count($events))]) ?></span>
</div>
<?php endif; ?>

<?php if (empty($events)): ?>
    <div class="panel"><div class="panel-body">
        <div class="empty-state">
            <div class="icon">◈</div>
            <p><?= t('events.no_events') ?></p>
            <?php if (can('events.create')): ?>
                <a href="<?= url('/catalog/new') ?>" class="btn btn-primary mt-2"><?= t('events.create_first') ?></a>
            <?php endif; ?>
        </div>
    </div></div>
<?php else: ?>

<?php foreach ($byYear as $year => $yrEvents): ?>
<div class="panel" style="margin-bottom: 18px;">
    <div class="panel-head">
        <h2 class="panel-title">
            <?= $year === 'no_year' ? t('common.unknown') : $year ?>
        </h2>
        <span class="muted-text"><?= count($yrEvents) ?> <?= t('events.th_event') ?></span>
    </div>
    <div class="panel-body p-0">
        <table class="data-table">
            <thead>
                <tr>
                    <th><?= t('events.th_event') ?></th>
                    <th><?= t('events.category_label') ?></th>
                    <th><?= t('events.th_status') ?></th>
                    <th><?= t('events.th_dates') ?></th>
                    <th class="num"><?= t('events.th_cost') ?></th>
                    <th class="num"><?= t('events.th_slots') ?></th>
                    <th class="num"><?= t('common.actions') ?></th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($yrEvents as $ev):
                $status = HeatEvent::computeStatus($ev);
                $statusBadges = [
                    'inactive' => [t('events.st_inactive'), 'badge-neutral'],
                    'upcoming' => [t('events.st_upcoming'), 'badge-active'],
                    'ongoing'  => [t('events.st_ongoing'),  'badge-warn'],
                    'past'     => [t('events.st_past'),     'badge-neutral'],
                    'open'     => [t('events.st_open'),     'badge-active'],
                ];
                [$bL, $bC] = $statusBadges[$status] ?? ['—', 'badge-neutral'];
                $slotsLeft = ($ev['total_slots'] !== null) ? (int)$ev['total_slots'] - (int)$ev['slots_used'] : null;
                $perDay = (float)($ev['points_per_day'] ?? 0);
                $days   = max(1, (int)($ev['duration_days'] ?? 1));
                $catKey = $ev['category'] ?: 'other';
                $catLabel = t('events.cat_' . $catKey);
            ?>
                <tr>
                    <td>
                        <strong>
                            <a href="<?= url('/catalog/' . $ev['id']) ?>" class="link"><?= e($ev['name']) ?></a>
                        </strong>
                        <?php if (!empty($ev['location'])): ?>
                            <div class="muted-text" style="font-size:12px;"><?= e($ev['location']) ?></div>
                        <?php endif; ?>
                    </td>
                    <td>
                        <span class="muted-text" style="font-size: 12px;"><?= e($catLabel) ?></span>
                    </td>
                    <td><span class="status-badge <?= $bC ?>"><?= $bL ?></span></td>
                    <td class="muted-text" style="font-size: 13px;">
                        <?php if ($ev['event_starts_at']): ?>
                            <?= format_date_loc($ev['event_starts_at']) ?>
                            <?php if ($ev['event_ends_at'] && date('Y-m-d', strtotime($ev['event_ends_at'])) !== date('Y-m-d', strtotime($ev['event_starts_at']))): ?>
                                – <?= format_date_loc($ev['event_ends_at']) ?>
                            <?php endif; ?>
                        <?php else: ?>
                            <em><?= t('events.no_date_set') ?></em>
                        <?php endif; ?>
                    </td>
                    <td class="num">
                        <strong><?= number_format($ev['point_cost']) ?></strong>
                        <?php if ($days > 1): ?>
                            <div class="muted-text" style="font-size: 11px;">
                                <?= number_format($perDay) ?> × <?= $days ?>
                            </div>
                        <?php endif; ?>
                    </td>
                    <td class="num">
                        <?php if ($ev['total_slots'] !== null): ?>
                            <?= number_format($ev['slots_used']) ?> / <?= number_format($ev['total_slots']) ?>
                            <?php if ($slotsLeft <= 0): ?>
                                <span class="status-badge badge-expired" style="margin-left:4px;"><?= t('events.full') ?></span>
                            <?php elseif ($slotsLeft <= 5): ?>
                                <span class="status-badge badge-warn" style="margin-left:4px;"><?= t('events.n_left', ['n' => $slotsLeft]) ?></span>
                            <?php endif; ?>
                        <?php else: ?>
                            <span class="muted-text"><?= t('common.unlimited') ?></span>
                        <?php endif; ?>
                    </td>
                    <td class="num">
                        <?php if (can('events.edit')): ?>
                            <a href="<?= url('/catalog/' . $ev['id'] . '/edit') ?>" class="btn btn-ghost btn-xs"><?= t('common.edit') ?></a>
                        <?php endif; ?>
                        <?php if (can('events.delete')): ?>
                            <form method="POST" action="<?= url('/catalog/' . $ev['id'] . '/destroy') ?>"
                                  style="display:inline" onsubmit="return confirm('<?= e(t('events.delete_confirm', ['name' => $ev['name']])) ?>')">
                                <?= csrf_field() ?>
                                <button type="submit" class="btn btn-ghost btn-xs btn-danger-text"><?= t('common.remove') ?></button>
                            </form>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?php endforeach; ?>

<?php endif; ?>

<?php View::endSection(); ?>
