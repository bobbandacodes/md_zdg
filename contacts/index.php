<?php
require_once __DIR__ . '/includes/auth.php';
$companies = fetch_all_assoc(q('SELECT c.*, (SELECT COUNT(*) FROM contacts WHERE company_id=c.id) AS n
                                FROM contact_companies c ORDER BY c.sort_order, c.name'));
?><!doctype html>
<html lang="en"><head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title><?= APP_NAME ?></title>
<link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css">
</head><body>
<div class="landing">
  <div class="panel">
    <h1>ZAMBEZI DIAMOND Group</h1>
    <p class="sub">Internal Contacts Directory &middot; Choose a company to see its people</p>
    <div class="company-grid">
      <?php foreach ($companies as $c): ?>
        <a class="company-card" href="<?= BASE_URL ?>/list.php?company=<?= h($c['code']) ?>">
          <div class="code"><?= h($c['code']) ?></div>
          <div class="name"><?= h($c['name']) ?></div>
          <div class="muted" style="font-size:.78rem"><?= (int)$c['n'] ?> contact<?= $c['n']==1?'':'s' ?></div>
        </a>
      <?php endforeach; ?>
    </div>
    <div style="margin-top:28px;color:#6b7280;font-size:.9rem">
      Admin? <a href="<?= BASE_URL ?>/login.php">Sign in here</a>
    </div>
  </div>
</div>
</body></html>
