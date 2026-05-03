<?php
require_once __DIR__ . '/auth.php';
$adm = current_admin();
$active = $active ?? '';
?><!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title><?= h($pageTitle ?? APP_NAME) ?></title>
<link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css">
</head>
<body>
<header class="topbar no-print">
  <a class="brand" href="<?= BASE_URL ?>/">
    <span class="logo"><img src="<?= BASE_URL ?>/../assets/images/zdg.png" onerror="this.style.display='none'" alt="ZDG"></span>
    <span>Contacts Directory</span>
  </a>
  <nav>
    <a href="<?= BASE_URL ?>/" class="<?= $active==='home'?'active':'' ?>">Home</a>
    <?php if ($adm): ?>
      <a href="<?= BASE_URL ?>/admin/" class="<?= $active==='admin_home'?'active':'' ?>">Admin</a>
      <a href="<?= BASE_URL ?>/admin/contacts.php" class="<?= $active==='admin_contacts'?'active':'' ?>">Contacts</a>
      <a href="<?= BASE_URL ?>/admin/companies.php" class="<?= $active==='admin_companies'?'active':'' ?>">Companies</a>
      <a href="<?= BASE_URL ?>/admin/import.php" class="<?= $active==='admin_import'?'active':'' ?>">Import</a>
      <?php if ($adm['is_super']): ?>
        <a href="<?= BASE_URL ?>/admin/admins.php" class="<?= $active==='admin_admins'?'active':'' ?>">Admins</a>
      <?php endif; ?>
      <span class="who"><?= h($adm['full_name']) ?></span>
      <a href="<?= BASE_URL ?>/logout.php">Logout</a>
    <?php else: ?>
      <a href="<?= BASE_URL ?>/login.php">Admin Login</a>
    <?php endif; ?>
  </nav>
</header>
<main class="container">
<?php
foreach (['error','success','warn'] as $k) {
    $m = flash($k);
    if ($m) echo '<div class="alert alert-'.$k.'">'.h($m).'</div>';
}
