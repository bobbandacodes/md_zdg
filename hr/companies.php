<?php
require_once __DIR__ . '/../includes/auth.php';
$adm = require_admin();
$rows = fetch_all_assoc(q("SELECT c.*,
    (SELECT COUNT(*) FROM employees e WHERE e.company_id=c.id) AS emp,
    (SELECT COUNT(*) FROM applications a WHERE a.company_id=c.id) AS total,
    (SELECT COUNT(*) FROM applications a WHERE a.company_id=c.id AND a.status='APPROVED') AS approved
    FROM companies c ORDER BY c.id"));
$pageTitle='Companies'; $active='hr_co';
include __DIR__.'/../includes/header.php';
?>
<h1>Companies</h1>
<div style="margin-bottom:20px">
  <a class="btn btn-ghost" href="<?= BASE_URL ?>/hr/dashboard.php">← Back to Dashboard</a>
</div>
<div class="grid grid-2">
<?php foreach($rows as $c): ?>
  <div class="card">
    <div style="display:flex;align-items:center;gap:14px;margin-bottom:10px">
      <img src="<?= BASE_URL ?>/assets/images/<?= h(strtolower($c['code'])) ?>.png" alt="<?= h($c['code']) ?>" style="width:60px;height:60px;object-fit:contain;background:#fff;border:1px solid var(--border);border-radius:10px;padding:5px">
      <div>
        <h2 style="margin:0;color:var(--red)"><?= h($c['code']) ?></h2>
        <p class="muted" style="margin:2px 0 0"><?= h($c['name']) ?></p>
      </div>
    </div>
    <div class="grid grid-3">
      <div class="stat"><div class="num"><?= (int)$c['emp'] ?></div><div class="lbl">Employees</div></div>
      <div class="stat"><div class="num"><?= (int)$c['total'] ?></div><div class="lbl">Applications</div></div>
      <div class="stat"><div class="num"><?= (int)$c['approved'] ?></div><div class="lbl">Approved</div></div>
    </div>
    <div style="margin-top:16px;display:flex;gap:8px;flex-wrap:wrap">
      <a class="btn btn-primary btn-sm" href="<?= BASE_URL ?>/hr/employees.php?company=<?= h($c['code']) ?>">View Employees</a>
      <a class="btn btn-ghost btn-sm" href="<?= BASE_URL ?>/hr/applications.php?company=<?= h($c['code']) ?>">View Records</a>
      <a class="btn btn-ghost btn-sm" href="<?= BASE_URL ?>/hr/contacts.php?company=<?= h($c['code']) ?>">Contacts</a>
      <a class="btn btn-ghost btn-sm" target="_blank" href="<?= BASE_URL ?>/hr/print.php?company=<?= h($c['code']) ?>">Print / PDF</a>
    </div>
  </div>
<?php endforeach; ?>
</div>
<?php include __DIR__.'/../includes/footer.php'; ?>
