<?php
require_once __DIR__ . '/../includes/auth.php';
$adm = require_admin();
$companyCode = strtoupper(trim($_GET['company'] ?? ''));
$companies = fetch_all_assoc(q('SELECT * FROM companies ORDER BY id'));

$where = '1=1'; $params=[]; $types='';
if ($companyCode) { $where='c.code=?'; $params[]=$companyCode; $types.='s'; }

$emps = fetch_all_assoc(q("SELECT e.*, c.code AS company_code, c.name AS company_name,
    (SELECT COUNT(*) FROM applications a WHERE a.employee_id=e.id) AS apps
    FROM employees e JOIN companies c ON c.id=e.company_id
    WHERE $where ORDER BY c.code, e.full_name", $params, $types));

$pageTitle='Employees'; $active='hr_emp';
include __DIR__.'/../includes/header.php';
?>
<h1>Employees</h1>
<div style="margin-bottom:20px">
  <a class="btn btn-ghost" href="<?= BASE_URL ?>/hr/dashboard.php">← Back to Dashboard</a>
</div>
<div class="card">
  <form method="get" style="display:flex;gap:12px;align-items:end;flex-wrap:wrap">
    <div style="flex:1;min-width:240px">
      <label>Company</label>
      <select name="company" onchange="this.form.submit()">
        <option value="">All</option>
        <?php foreach($companies as $c): ?>
          <option value="<?= h($c['code']) ?>" <?= $companyCode===$c['code']?'selected':'' ?>><?= h($c['code'].' - '.$c['name']) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <?php if (can_write($adm)): ?>
      <a class="btn btn-primary" href="<?= BASE_URL ?>/hr/import.php">Import from Excel/CSV</a>
      <a class="btn btn-ghost" href="<?= BASE_URL ?>/hr/employee_add.php">Add Employee</a>
    <?php endif; ?>
  </form>
</div>

<div class="card" style="margin-top:20px">
  <?php if(!$emps): ?>
    <p class="muted">No employees found.</p>
  <?php else: ?>
    <table class="table">
      <thead><tr><th>Company</th><th>Employee No</th><th>Full Name</th><th>NRC</th><th>Apps</th><th>Actions</th></tr></thead>
      <tbody>
        <?php foreach($emps as $e): ?>
          <tr>
            <td><img src="<?= BASE_URL ?>/assets/images/<?= h(strtolower($e['company_code'])) ?>.png" alt="<?= h($e['company_code']) ?>" style="width:28px;height:28px;object-fit:contain;vertical-align:middle;margin-right:6px"><?= h($e['company_code']) ?></td>
            <td><?= h($e['employee_no']) ?></td>
            <td><?= h($e['full_name']) ?></td>
            <td><?= h($e['nrc']) ?></td>
            <td><?= (int)$e['apps'] ?></td>
            <td>
              <a class="btn btn-ghost btn-sm" href="<?= BASE_URL ?>/hr/applications.php?employee_id=<?= (int)$e['id'] ?>">Records</a>
              <a class="btn btn-ghost btn-sm" target="_blank" href="<?= BASE_URL ?>/hr/print.php?employee_id=<?= (int)$e['id'] ?>">Print</a>
              <?php if (can_write($adm)): ?>
                <a class="btn btn-ghost btn-sm" href="<?= BASE_URL ?>/hr/employee_add.php?for=<?= (int)$e['id'] ?>">Add Past Record</a>
              <?php endif; ?>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  <?php endif; ?>
</div>
<?php include __DIR__.'/../includes/footer.php'; ?>
