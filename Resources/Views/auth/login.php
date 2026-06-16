<?php
use App\Core\View;
$flash = \App\Core\Session::flashGet('flash');
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Sign In — CTG Points</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Fraunces:opsz,wght@9..144,400;9..144,500;9..144,600&family=Inter+Tight:wght@400;500;600&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="<?= asset('css/app.css') ?>">
</head>
<body class="auth-page">

  <div class="auth-card">
    <div class="brand-mark">
      <div class="logo">CTG<span class="accent">·</span>Points</div>
      <div class="tagline">Loyalty Ledger</div>
    </div>

    <?php if ($flash): ?>
      <div class="flash <?= e($flash['type']) ?>">
        <span><?= e($flash['message']) ?></span>
      </div>
    <?php endif; ?>

    <form method="post" action="<?= url('/portal') ?>" novalidate>
      <?= csrf_field() ?>

      <div class="field" style="margin-bottom:14px;">
        <label for="username">Username or email</label>
        <input type="text" id="username" name="username" autocomplete="username" required autofocus>
      </div>

      <div class="field" style="margin-bottom:20px;">
        <label for="password">Password</label>
        <input type="password" id="password" name="password" autocomplete="current-password" required>
      </div>

      <button type="submit" class="btn btn-primary" style="width:100%;justify-content:center;padding:11px;">
        Sign in
      </button>
    </form>

    <div style="text-align:center;margin-top:24px;font-size:0.78rem;color:var(--ink-mute);letter-spacing:0.05em;">
      Authorised personnel only · Session protected
    </div>
  </div>

</body>
</html>
