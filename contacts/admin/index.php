<?php
require_once __DIR__ . '/../includes/auth.php';
$adm = require_admin();

$total = (int)(fetch_one(q('SELECT COUNT(*) n FROM contacts'))['n'] ?? 0);
$companies = (int)(fetch_one(q('SELECT COUNT(*) n FROM contact_companies'))['n'] ?? 0);
$admins = (int)(fetch_one(q('SELECT COUNT(*) n FROM contact_admins'))['n'] ?? 0);
$byCompany = fetch_all_assoc(q(
    'SELECT c.code, c.name, COUNT(k.id) n
     FROM contact_companies c LEFT JOIN contacts k ON k.company_id=c.id
     GROUP BY c.id ORDER BY c.sort_order, c.name'
));

$pageTitle='Admin Dashboard'; $active='admin_home';
include __DIR__.'/../includes/header.php';
?>
<h1>Welcome, <?= h($adm['full_name']) ?></h1>

<div class="grid grid-3" style="margin:14px 0">
  <div class="stat"><div class="num"><?= $total ?></div><div class="lbl">Total Contacts</div></div>
  <div class="stat"><div class="num"><?= $companies ?></div><div class="lbl">Companies</div></div>
  <div class="stat"><div class="num"><?= $admins ?></div><div class="lbl">Admins</div></div>
</div>

<div class="card">
  <h2>Quick actions</h2>
  <div style="display:flex;gap:10px;flex-wrap:wrap">
    <a class="btn btn-primary" href="<?= BASE_URL ?>/admin/contact_form.php">+ Add Contact</a>
    <a class="btn btn-ghost" href="<?= BASE_URL ?>/admin/contacts.php">Manage Contacts</a>
    <a class="btn btn-ghost" href="<?= BASE_URL ?>/admin/import.php">Import from Excel/CSV</a>
    <a class="btn btn-ghost" href="<?= BASE_URL ?>/admin/companies.php">Companies</a>
    <?php if ($adm['is_super']): ?>
      <a class="btn btn-ghost" href="<?= BASE_URL ?>/admin/admins.php">Admins</a>
    <?php endif; ?>
  </div>
</div>

<div class="card">
  <h2>Contacts by company</h2>
  <table class="table">
    <thead><tr><th>Code</th><th>Company</th><th>Contacts</th><th></th></tr></thead>
    <tbody>
      <?php foreach ($byCompany as $r): ?>
        <tr>
          <td><strong><?= h($r['code']) ?></strong></td>
          <td><?= h($r['name']) ?></td>
          <td><?= (int)$r['n'] ?></td>
          <td><a class="btn btn-sm btn-ghost" href="<?= BASE_URL ?>/list.php?company=<?= h($r['code']) ?>">View</a></td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>

<?php include __DIR__.'/../includes/footer.php'; ?>
