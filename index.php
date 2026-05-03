<?php
require_once __DIR__ . '/includes/auth.php';
$companies = fetch_all_assoc(q('SELECT * FROM companies ORDER BY id'));
?><!doctype html>
<html lang="en"><head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title><?= APP_NAME ?></title>
<link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css?v=<?= @filemtime(__DIR__.'/assets/css/style.css') ?: time() ?>">
</head><body>
<div class="landing">
  <div class="panel">
    <img class="big-logo-img" src="<?= BASE_URL ?>/assets/images/zdg.png" alt="ZDG">
    <h1>ZAMBEZI DIAMOND Group</h1>
    <p class="sub">Mothers Day Application Portal &middot; Choose your company to continue</p>
    <div class="company-grid">
      <?php foreach ($companies as $c): ?>
        <a class="company-card" href="<?= BASE_URL ?>/login.php?company=<?= h($c['code']) ?>" title="<?= h($c['name']) ?>" aria-label="<?= h($c['name']) ?>">
          <img class="company-logo" src="<?= BASE_URL ?>/assets/images/<?= h(strtolower($c['code'])) ?>.png" alt="<?= h($c['name']) ?>">
          <span class="company-name"><?= h($c['name']) ?></span>
        </a>
      <?php endforeach; ?>
    </div>
    <div style="margin-top:28px;color:#6b7280;font-size:.9rem">
      HR / Admin? <a href="<?= BASE_URL ?>/hr/login.php">Sign in here</a>
    </div>
  </div>
</div>
</body></html>
