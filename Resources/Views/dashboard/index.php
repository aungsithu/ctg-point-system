<?php
use App\Core\View;
View::extend('layouts.app');
$pageTitle = 'Dashboard';
$crumb = 'Overview';
$title = 'Dashboard — CTG Points';
View::section('content');
?>

<div class="stat-grid">
  <div class="stat">
    <div class="label">Customers</div>
    <div class="value"><?= number_format($stats['customers']) ?></div>
    <div class="sub">total in ledger</div>
  </div>
  <div class="stat">
    <div class="label">Transactions</div>
    <div class="value"><?= number_format($stats['transactions']) ?></div>
    <div class="sub">point movements</div>
  </div>
  <div class="stat">
    <div class="label">Import batches</div>
    <div class="value"><?= number_format($stats['batches']) ?></div>
    <div class="sub">historical periods</div>
  </div>
  <div class="stat brand-heat">
    <div class="label">Total points</div>
    <div class="value"><?= number_format($stats['total_points']) ?></div>
    <div class="sub">across all brands</div>
  </div>
</div>

<div class="section-title">By Brand</div>
<div class="stat-grid">
  <?php foreach ($byBrand as $b):
    $cls = 'brand-' . str_replace('_','-', $b['code']);
  ?>
  <div class="stat <?= e($cls) ?>">
    <div class="label"><?= e($b['name']) ?></div>
    <div class="value"><?= number_format((float)$b['total']) ?></div>
    <div class="sub">points awarded</div>
  </div>
  <?php endforeach; ?>
</div>

<div style="display:grid;grid-template-columns:1fr 1fr;gap:20px;margin-top:24px;">
  <div class="card">
    <div class="card-header">
      <h2>Top customers</h2>
      <a href="<?= url('/ledger/customers') ?>" class="btn btn-ghost btn-sm">View all →</a>
    </div>
    <?php if (!$topCustomers): ?>
      <div class="empty-state"><div class="icon">○</div>No customers yet</div>
    <?php else: ?>
    <div class="tbl-wrap" style="border:0;">
      <table class="tbl">
        <thead><tr><th>Customer</th><th class="num">Points</th></tr></thead>
        <tbody>
        <?php foreach ($topCustomers as $c): ?>
          <tr>
            <td><a href="<?= url('/ledger/customers/' . $c['id']) ?>"><?= e($c['name']) ?></a></td>
            <td class="num"><?= format_points($c['total']) ?></td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <?php endif; ?>
  </div>

  <div class="card">
    <div class="card-header">
      <h2>Recent imports</h2>
      <?php if (in_array(user_role(), ['superadmin','admin','staff'], true)): ?>
        <a href="<?= url('/intake') ?>" class="btn btn-ghost btn-sm">All imports →</a>
      <?php endif; ?>
    </div>
    <?php if (!$recentBatches): ?>
      <div class="empty-state"><div class="icon">○</div>No imports yet</div>
    <?php else: ?>
    <div class="tbl-wrap" style="border:0;">
      <table class="tbl">
        <thead><tr><th>Batch</th><th>Period</th><th class="num">Rows</th><th class="num">Points</th></tr></thead>
        <tbody>
        <?php foreach ($recentBatches as $b):
            $period = $b['period_month']
              ? thai_month((int)$b['period_month']) . ' ' . $b['period_year']
              : $b['period_year'];
        ?>
          <tr>
            <td><?= e($b['batch_label']) ?></td>
            <td class="muted"><?= e($period) ?></td>
            <td class="num"><?= number_format($b['total_rows']) ?></td>
            <td class="num"><?= number_format((float)$b['total_points_added']) ?></td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <?php endif; ?>
  </div>
</div>

<?php View::endSection(); ?>
