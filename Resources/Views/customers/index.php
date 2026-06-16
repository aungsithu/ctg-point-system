<?php
use App\Core\View;
View::extend('layouts.app');
$pageTitle = 'Customers';
$crumb = 'Records';
$title = 'Customers — CTG Points';
$rows = $result['data'];
View::section('content');
?>

<div class="toolbar mt-0" style="margin-bottom:16px;">
  <form method="get" action="<?= url('/ledger/customers') ?>" class="filters" style="margin:0;flex:1;">
    <div class="field" style="min-width:240px;flex:1;">
      <label>Search by name</label>
      <input type="text" name="q" value="<?= e($q ?? '') ?>" placeholder="ลูกค้า, MD, Clinic...">
    </div>
    <div class="field">
      <label>Year</label>
      <select name="year">
        <option value="">All</option>
        <?php for ($y = (int)date('Y'); $y >= 2020; $y--): ?>
          <option value="<?= $y ?>" <?= ($year ?? 0) == $y ? 'selected' : '' ?>><?= $y ?></option>
        <?php endfor; ?>
      </select>
    </div>
    <div class="field">
      <label>Month</label>
      <select name="month">
        <option value="">All</option>
        <?php for ($m = 1; $m <= 12; $m++): ?>
          <option value="<?= $m ?>" <?= ($month ?? 0) == $m ? 'selected' : '' ?>>
            <?= str_pad((string)$m, 2, '0', STR_PAD_LEFT) ?> — <?= thai_month($m) ?>
          </option>
        <?php endfor; ?>
      </select>
    </div>
    <button class="btn btn-dark" type="submit">Filter</button>
    <a class="btn btn-ghost" href="<?= url('/ledger/customers') ?>">Reset</a>
  </form>

  <div class="spacer"></div>

  <?php if (can('exports.run')): ?>
    <?php
      $exportQs = http_build_query(array_filter([
        'year' => $year ?? null, 'month' => $month ?? null,
      ]));
    ?>
    <a class="btn btn-ghost" href="<?= url('/payload/customers' . ($exportQs ? '?' . $exportQs : '')) ?>">↥ Export CSV</a>
  <?php endif; ?>
  <?php if (can('customers.create')): ?>
    <a class="btn btn-primary" href="<?= url('/ledger/customers/create') ?>">+ New Customer</a>
  <?php endif; ?>
</div>

<div class="tbl-wrap">
  <table class="tbl">
    <thead>
      <tr>
        <th style="width:50px;">#</th>
        <th>Customer</th>
        <th class="num">Celtac</th>
        <th class="num">Celtac Lab</th>
        <th class="num">Troya</th>
        <th class="num">WURX</th>
        <th class="num">HEAT</th>
        <th class="num">Total</th>
        <th class="actions"></th>
      </tr>
    </thead>
    <tbody>
    <?php
      $i = ($result['current_page'] - 1) * $result['per_page'] + 1;
      foreach ($rows as $r):
    ?>
      <tr>
        <td class="row-num"><?= $i++ ?></td>
        <td><a href="<?= url('/ledger/customers/' . $r['id']) ?>"><?= e($r['name']) ?></a></td>
        <td class="num"><?= format_points($r['pts_celtac']) ?></td>
        <td class="num"><?= format_points($r['pts_celtac_lab']) ?></td>
        <td class="num"><?= format_points($r['pts_troya']) ?></td>
        <td class="num"><?= format_points($r['pts_wurx']) ?></td>
        <td class="num"><?= format_points($r['pts_heat']) ?></td>
        <td class="num"><strong><?= format_points($r['pts_total']) ?></strong></td>
        <td class="actions">
          <a href="<?= url('/ledger/customers/' . $r['id']) ?>" class="btn btn-ghost btn-sm">View</a>
        </td>
      </tr>
    <?php endforeach; ?>
    <?php if (!$rows): ?>
      <tr><td colspan="9"><div class="empty-state"><div class="icon">○</div>No customers found</div></td></tr>
    <?php endif; ?>
    </tbody>
  </table>
</div>

<?php if ($result['last_page'] > 1):
  $qs = $_GET; unset($qs['page']);
  $base = url('/ledger/customers') . '?' . http_build_query($qs);
  $sep = $qs ? '&' : '';
?>
<div class="pagination">
  <?php
    $cp = $result['current_page'];
    $lp = $result['last_page'];
    $start = max(1, $cp - 2);
    $end   = min($lp, $cp + 2);
  ?>
  <?php if ($cp > 1): ?>
    <a href="<?= $base ?><?= $sep ?>page=1">« First</a>
    <a href="<?= $base ?><?= $sep ?>page=<?= $cp - 1 ?>">‹ Prev</a>
  <?php endif; ?>

  <?php for ($p = $start; $p <= $end; $p++): ?>
    <?php if ($p === $cp): ?>
      <span class="current"><?= $p ?></span>
    <?php else: ?>
      <a href="<?= $base ?><?= $sep ?>page=<?= $p ?>"><?= $p ?></a>
    <?php endif; ?>
  <?php endfor; ?>

  <?php if ($cp < $lp): ?>
    <a href="<?= $base ?><?= $sep ?>page=<?= $cp + 1 ?>">Next ›</a>
    <a href="<?= $base ?><?= $sep ?>page=<?= $lp ?>">Last »</a>
  <?php endif; ?>

  <span class="info">Showing page <?= $cp ?> of <?= $lp ?> · <?= number_format($result['total']) ?> total</span>
</div>
<?php endif; ?>

<?php View::endSection(); ?>
