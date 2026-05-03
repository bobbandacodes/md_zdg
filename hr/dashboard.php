<?php
require_once __DIR__ . '/../includes/auth.php';
$adm = require_admin();

$counts = fetch_one(q("SELECT
    (SELECT COUNT(*) FROM employees) AS emp,
    (SELECT COUNT(*) FROM applications) AS total,
    (SELECT COUNT(*) FROM applications WHERE status='PENDING') AS pending,
    (SELECT COUNT(*) FROM applications WHERE status='APPROVED') AS approved,
    (SELECT COUNT(*) FROM applications WHERE status='REJECTED') AS rejected"));

$byCompany = fetch_all_assoc(q("SELECT c.code,c.name,
    (SELECT COUNT(*) FROM employees e WHERE e.company_id=c.id) AS emp,
    (SELECT COUNT(*) FROM applications a WHERE a.company_id=c.id AND a.status='PENDING') AS pending
    FROM companies c ORDER BY c.id"));

$pageTitle='HR Dashboard';
$active='hr_home';
include __DIR__.'/../includes/header.php';
?>
<div class="dash-logo">
  <img src="<?= BASE_URL ?>/assets/images/zdg.png" alt="ZDG">
  <div class="meta">
    <div class="t">ZAMBEZI DIAMOND Group</div>
    <div class="s">HR / Admin Console</div>
  </div>
  <div style="display:flex;gap:8px;align-items:center">
    <?php foreach (['zdl','zdc','ibs','br'] as $code): ?>
      <img src="<?= BASE_URL ?>/assets/images/<?= $code ?>.png" alt="<?= strtoupper($code) ?>" style="width:42px;height:42px;object-fit:contain;background:#fff;border:1px solid var(--border);border-radius:8px;padding:3px">
    <?php endforeach; ?>
  </div>
</div>
<h1>HR Dashboard</h1>
<div class="grid grid-3">
  <div class="stat"><div class="num"><?= (int)$counts['emp'] ?></div><div class="lbl">Total Employees</div></div>
  <div class="stat"><div class="num"><?= (int)$counts['pending'] ?></div><div class="lbl">Pending Applications</div></div>
  <div class="stat"><div class="num"><?= (int)$counts['approved'] ?></div><div class="lbl">Approved</div></div>
  <div class="stat"><div class="num"><?= (int)$counts['rejected'] ?></div><div class="lbl">Rejected</div></div>
  <div class="stat"><div class="num"><?= (int)$counts['total'] ?></div><div class="lbl">Total Applications</div></div>
</div>

<div class="card" style="margin-top:20px">
  <h2>Companies Overview</h2>
  <div class="divider"></div>
  <table class="table">
    <thead><tr><th>Code</th><th>Company</th><th>Employees</th><th>Pending</th><th>Actions</th></tr></thead>
    <tbody>
      <?php foreach ($byCompany as $c): ?>
        <tr>
          <td><strong><?= h($c['code']) ?></strong></td>
          <td><?= h($c['name']) ?></td>
          <td><?= (int)$c['emp'] ?></td>
          <td><?= (int)$c['pending'] ?></td>
          <td>
            <a class="btn btn-ghost btn-sm" href="<?= BASE_URL ?>/hr/employees.php?company=<?= h($c['code']) ?>">Employees</a>
            <a class="btn btn-ghost btn-sm" href="<?= BASE_URL ?>/hr/applications.php?company=<?= h($c['code']) ?>">Records</a>
          </td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>
<?php include __DIR__.'/../includes/footer.php'; ?>
