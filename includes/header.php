<?php
require_once __DIR__ . '/auth.php';
$emp = current_employee();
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
    <span class="logo"><img src="<?= BASE_URL ?>/assets/images/zdg.png" alt="ZDG"></span>
    <span>Mothers Day System</span>
  </a>
  <nav>
    <?php if ($emp): ?>
      <a href="<?= BASE_URL ?>/employee/dashboard.php" class="<?= $active==='emp_home'?'active':'' ?>">Dashboard</a>
      <a href="<?= BASE_URL ?>/employee/apply.php" class="<?= $active==='emp_apply'?'active':'' ?>">Apply</a>
      <a href="<?= BASE_URL ?>/employee/contacts.php" class="<?= $active==='emp_contacts'?'active':'' ?>">Contacts</a>
      <span class="who"><?= h($emp['full_name']) ?> &middot; <?= h($emp['employee_no']) ?></span>
      <a href="<?= BASE_URL ?>/logout.php">Logout</a>
    <?php elseif ($adm): ?>
      <a href="<?= BASE_URL ?>/hr/dashboard.php" class="<?= $active==='hr_home'?'active':'' ?>">Dashboard</a>
      <a href="<?= BASE_URL ?>/hr/applications.php" class="<?= $active==='hr_apps'?'active':'' ?>">Applications</a>
      <a href="<?= BASE_URL ?>/hr/companies.php" class="<?= $active==='hr_co'?'active':'' ?>">Companies</a>
      <a href="<?= BASE_URL ?>/hr/employees.php" class="<?= $active==='hr_emp'?'active':'' ?>">Employees</a>
      <a href="<?= BASE_URL ?>/hr/contacts.php" class="<?= $active==='hr_contacts'?'active':'' ?>">Contacts</a>
      <?php if ($adm['role']==='HR'): ?>
        <a href="<?= BASE_URL ?>/hr/admins.php" class="<?= $active==='hr_admins'?'active':'' ?>">Admins</a>
      <?php endif; ?>
      <span class="who"><?= h($adm['full_name']) ?> &middot; <?= h($adm['role']) ?></span>
      <a href="<?= BASE_URL ?>/logout.php">Logout</a>
    <?php else: ?>
      <a href="<?= BASE_URL ?>/">Home</a>
      <a href="<?= BASE_URL ?>/hr/login.php">HR Login</a>
    <?php endif; ?>
  </nav>
</header>
<main class="container">
<?php
foreach (['error','success','warn'] as $k) {
    $m = flash($k);
    if ($m) echo '<div class="alert alert-'.$k.'">'.h($m).'</div>';
}
