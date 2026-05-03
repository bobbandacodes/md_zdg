<?php
require_once __DIR__ . '/../includes/auth.php';
$adm = require_admin();

$companyCode = strtoupper(trim($_GET['company'] ?? ''));
$status = strtoupper(trim($_GET['status'] ?? ''));
$empId = (int)($_GET['employee_id'] ?? 0);

$where = ['1=1']; $params=[]; $types='';
$header = 'All Companies';
if ($companyCode) { $where[]='c.code=?'; $params[]=$companyCode; $types.='s'; $header=$companyCode; }
if (in_array($status,['PENDING','APPROVED','REJECTED'],true)) { $where[]='a.status=?'; $params[]=$status; $types.='s'; }
if ($empId) {
    $where[]='a.employee_id=?'; $params[]=$empId; $types.='i';
    $emp = fetch_one(q('SELECT e.*, c.code AS cc FROM employees e JOIN companies c ON c.id=e.company_id WHERE e.id=?',[$empId],'i'));
    if ($emp) $header = $emp['full_name'].' ('.$emp['employee_no'].')';
}

$apps = fetch_all_assoc(q('SELECT a.*, e.full_name, e.employee_no, e.nrc, c.code AS company_code, c.name AS company_name
    FROM applications a JOIN employees e ON e.id=a.employee_id JOIN companies c ON c.id=a.company_id
    WHERE '.implode(' AND ',$where).' ORDER BY c.code, a.md_date DESC', $params, $types));

?><!doctype html>
<html><head>
<meta charset="utf-8">
<title>Mothers Day Records - <?= h($header) ?></title>
<link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css">
<style>
  body{background:#fff;padding:30px}
  .head{display:flex;justify-content:space-between;align-items:center;border-bottom:3px solid var(--red);padding-bottom:14px;margin-bottom:18px}
  .head .logo{width:50px;height:50px;border-radius:50%;background:linear-gradient(135deg,var(--blue),var(--red));color:#fff;display:flex;align-items:center;justify-content:center;font-weight:800}
  .meta{color:#555;font-size:.9rem}
  .actions{margin-bottom:14px}
</style>
</head><body>
<div class="actions no-print">
  <button class="btn btn-primary" onclick="window.print()">Print / Save as PDF</button>
  <?php if ($companyCode): ?>
    <a class="btn btn-ghost" href="<?= BASE_URL ?>/hr/companies.php">Back to Companies</a>
  <?php elseif ($empId): ?>
    <a class="btn btn-ghost" href="<?= BASE_URL ?>/hr/employees.php">Back to Employees</a>
  <?php else: ?>
    <a class="btn btn-ghost" href="<?= BASE_URL ?>/hr/applications.php">Back to Applications</a>
  <?php endif; ?>
  <span class="muted" style="margin-left:10px">Use "Save as PDF" in the print dialog.</span>
</div>

<div class="head">
  <div style="display:flex;align-items:center;gap:14px">
    <img src="<?= BASE_URL ?>/assets/images/<?= h($companyCode ? strtolower($companyCode) : 'zdg') ?>.png" alt="logo" style="width:64px;height:64px;object-fit:contain">
    <div>
      <div style="font-weight:800;font-size:1.1rem;color:var(--blue-dark)">ZAMBEZI DIAMOND Group</div>
      <div class="meta">Mothers Day Records Report</div>
    </div>
  </div>
  <div style="text-align:right">
    <div><strong>Scope:</strong> <?= h($header) ?></div>
    <?php if($status): ?><div><strong>Status:</strong> <?= h($status) ?></div><?php endif; ?>
    <div class="meta">Generated: <?= date('Y-m-d H:i') ?> by <?= h($adm['full_name']) ?></div>
  </div>
</div>

<table class="table">
  <thead><tr><th>#</th><th>Company</th><th>Employee</th><th>Emp No</th><th>NRC</th><th>Date</th><th>Day</th><th>Month</th><th>Status</th><th>Decision Note</th></tr></thead>
  <tbody>
  <?php foreach($apps as $i => $a): ?>
    <tr>
      <td><?= $i+1 ?></td>
      <td><img src="<?= BASE_URL ?>/assets/images/<?= h(strtolower($a['company_code'])) ?>.png" alt="" style="width:22px;height:22px;object-fit:contain;vertical-align:middle;margin-right:4px"><?= h($a['company_code']) ?></td>
      <td><?= h($a['full_name']) ?></td>
      <td><?= h($a['employee_no']) ?></td>
      <td><?= h($a['nrc']) ?></td>
      <td><?= h($a['md_date']) ?></td>
      <td><?= h(date('l',strtotime($a['md_date']))) ?></td>
      <td><?= h(date('F Y',strtotime($a['md_date']))) ?></td>
      <td><?= h($a['status']) ?></td>
      <td><?= h($a['decision_reason'] ?? '-') ?></td>
    </tr>
  <?php endforeach; ?>
  <?php if(!$apps): ?><tr><td colspan="10" class="muted">No records.</td></tr><?php endif; ?>
  </tbody>
</table>

<p class="meta" style="margin-top:30px">Total records: <?= count($apps) ?></p>
</body></html>
