<?php
use App\Core\View;

/** @var array $user */
$user             = auth() ?: ['full_name' => '', 'username' => '', 'role' => 'user'];
$role             = $user['role'] ?? 'user';
$pendingApprovals = $pendingApprovals ?? 0;

// Active-link helper
$current = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?? '/';
$base    = rtrim(dirname($_SERVER['SCRIPT_NAME'] ?? ''), '/\\');
if ($base && strpos($current, $base) === 0) {
    $current = substr($current, strlen($base));
}
$active = function (string $path) use ($current) {
    return strpos($current, $path) === 0 ? 'is-active' : '';
};

$flash = $_SESSION['_flash'] ?? null;
unset($_SESSION['_flash']);
?>
<!DOCTYPE html>
<html lang="<?= e(locale()) ?>">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= e($title ?? 'CTG Points System') ?></title>
  <link rel="stylesheet" href="<?= asset('css/app.css') ?>">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Fraunces:ital,opsz,wght@0,9..144,300..700;1,9..144,300..700&family=Inter+Tight:wght@400;500;600;700&family=IBM+Plex+Sans+Thai:wght@400;500;600;700&family=Sarabun:wght@400;500;600;700&display=swap" rel="stylesheet">
</head>
<body>
<div class="app-shell">
  <aside class="sidebar">
    <div class="sidebar-brand">
      <div class="logo">CTG<span class="accent">·</span>Points</div>
      <div class="tagline"><?= t('common.tagline') ?></div>
    </div>

    <div class="sidebar-section"><?= t('nav.overview') ?></div>
    <ul class="sidebar-nav">
      <li><a href="<?= url('/console') ?>" class="<?= $active('/console') ?>"><span class="icon">◆</span> <?= t('nav.dashboard') ?></a></li>
    </ul>

    <div class="sidebar-section"><?= t('nav.records') ?></div>
    <ul class="sidebar-nav">
      <li><a href="<?= url('/ledger/customers') ?>" class="<?= $active('/ledger') ?>"><span class="icon">◇</span> <?= t('nav.customers') ?></a></li>
      <?php if (in_array($role, ['superadmin','admin','staff'], true)): ?>
      <li>
        <a href="<?= url('/approvals') ?>" class="<?= $active('/approvals') ?>" style="display: flex; align-items: center; gap: 12px;">
          <span class="icon">◐</span>
          <span style="flex: 1;"><?= t('nav.approvals') ?></span>
          <?php if ($pendingApprovals > 0): ?>
            <span style="background: var(--brand); color: #fff; font-size: 10px; font-weight: 700; padding: 2px 7px; border-radius: 999px; min-width: 18px; text-align: center;"><?= $pendingApprovals ?></span>
          <?php endif; ?>
        </a>
      </li>
      <li><a href="<?= url('/catalog') ?>" class="<?= $active('/catalog') ?>"><span class="icon">◈</span> <?= t('nav.heat_events') ?></a></li>
      <li><a href="<?= url('/redemptions') ?>" class="<?= $active('/redemptions') ?>"><span class="icon">◊</span> <?= t('nav.redemptions') ?></a></li>
      <?php endif; ?>
    </ul>

    <?php if (in_array($role, ['superadmin','admin','staff'], true)): ?>
    <div class="sidebar-section"><?= t('nav.data_movement') ?></div>
    <ul class="sidebar-nav">
      <li><a href="<?= url('/intake') ?>" class="<?= $active('/intake') ?>"><span class="icon">↧</span> <?= t('nav.imports') ?></a></li>
      <li><a href="<?= url('/payload/customers') ?>"><span class="icon">↥</span> <?= t('nav.export_customers') ?></a></li>
      <li><a href="<?= url('/payload/transactions') ?>"><span class="icon">↥</span> <?= t('nav.export_transactions') ?></a></li>
      <li><a href="<?= url('/payload/template') ?>"><span class="icon">⬚</span> <?= t('nav.csv_template') ?></a></li>
    </ul>
    <?php endif; ?>

    <?php if ($role === 'superadmin'): ?>
    <div class="sidebar-section"><?= t('nav.administration') ?></div>
    <ul class="sidebar-nav">
      <li><a href="<?= url('/vault') ?>" class="<?= $active('/vault') ?>"><span class="icon">◈</span> <?= t('nav.users') ?></a></li>
      <li><a href="<?= url('/logs') ?>" class="<?= $active('/logs') ?>"><span class="icon">◈</span> Activity Log</a></li>
      <li><a href="<?= url('/settings') ?>" class="<?= $active('/settings') ?>"><span class="icon">⚙</span> <?= t('nav.settings') ?></a></li>
    </ul>
    <?php endif; ?>

    <div class="sidebar-section"><?= t('nav.account') ?></div>
    <ul class="sidebar-nav">
      <li><a href="<?= url('/profile') ?>" class="<?= $active('/profile') ?>"><span class="icon">◯</span> <?= t('nav.my_profile') ?></a></li>
      <li>
        <form method="post" action="<?= url('/portal/exit') ?>" style="margin:0;">
          <?= csrf_field() ?>
          <button type="submit" style="background:none;border:0;color:#e0dbd2;font:inherit;cursor:pointer;padding:9px 24px;display:flex;align-items:center;gap:12px;width:100%;text-align:left;font-size:0.92rem;">
            <span class="icon">⏻</span> <?= t('nav.sign_out') ?>
          </button>
        </form>
      </li>
    </ul>

    <div class="sidebar-foot">
      <?= t('nav.signed_in_as') ?> <strong style="color:#fff"><?= e($user['full_name'] ?? '') ?></strong><br>
      <span style="opacity:0.7"><?= e('@' . ($user['username'] ?? '')) ?></span>
    </div>
  </aside>

  <main class="main">
    <div class="topbar">
      <div>
        <div class="crumb"><?= e($crumb ?? t('nav.dashboard')) ?></div>
        <h1><?= e($pageTitle ?? t('adash.page_title')) ?></h1>
      </div>
      <div class="topbar-right">
        <?php $langSwitchVariant = 'dark'; include VIEWS_PATH . '/partials/lang_switch.php'; ?>
        <div class="user-pill">
          <span class="role role-<?= e($role) ?>"><?= e($role) ?></span>
          <span><?= e($user['full_name'] ?? '') ?></span>
        </div>
      </div>
    </div>

    <div class="content">
      <?php if ($flash): ?>
        <div class="flash <?= e($flash['type']) ?>">
          <span><?= e($flash['message']) ?></span>
        </div>
      <?php endif; ?>

      <?= View::yield('content') ?>
    </div>
  </main>
</div>
</body>
</html>