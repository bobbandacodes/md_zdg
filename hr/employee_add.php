<?php
require_once __DIR__ . '/../includes/auth.php';
$adm = require_admin(['HR','HR_OFFICER']);
$companies = fetch_all_assoc(q('SELECT * FROM companies ORDER BY id'));

$forId = (int)($_GET['for'] ?? 0);
$forEmp = $forId ? fetch_one(q('SELECT e.*, c.code AS company_code FROM employees e JOIN companies c ON c.id=e.company_id WHERE e.id=?',[$forId],'i')) : null;

$err=null;
if ($_SERVER['REQUEST_METHOD']==='POST') {
    csrf_check();
    $mode = $_POST['mode'] ?? 'new_emp';
    if ($mode === 'new_emp') {
        $cid = (int)($_POST['company_id'] ?? 0);
        $name = trim($_POST['full_name'] ?? '');
        $nrc = trim($_POST['nrc'] ?? '');
        $eno = strtoupper(trim($_POST['employee_no'] ?? ''));
        if (!$cid || !$name || !$nrc || !$eno) $err='All fields required.';
        else {
            try {
                q('INSERT INTO employees (company_id,full_name,nrc,employee_no) VALUES (?,?,?,?)',
                    [$cid,$name,$nrc,$eno],'isss');
                flash('success','Employee added. They can register from the landing page using their NRC or Employee No.');
                header('Location: '.BASE_URL.'/hr/employees.php'); exit;
            } catch (mysqli_sql_exception $e) { $err='Could not add employee: '.$e->getMessage(); }
        }
    } else {
        // Past record for an existing employee
        $eid = (int)($_POST['employee_id'] ?? 0);
        $date = $_POST['md_date'] ?? '';
        $status = $_POST['status'] ?? 'APPROVED';
        $reason = trim($_POST['decision_reason'] ?? '');
        $emp = $eid ? fetch_one(q('SELECT * FROM employees WHERE id=?',[$eid],'i')) : null;
        $d = DateTime::createFromFormat('Y-m-d',$date);
        if (!$emp || !$d) $err='Choose employee and valid date.';
        else {
            $month = $d->format('Y-m');
            $exists = fetch_one(q('SELECT id FROM applications WHERE employee_id=? AND md_month=?',[$eid,$month],'is'));
            if ($exists) $err='That employee already has a record for '.$d->format('F Y').'.';
            else {
                q('INSERT INTO applications (employee_id,company_id,md_date,md_month,status,decision_reason,decided_by,decided_at,created_by)
                   VALUES (?,?,?,?,?,?,?,NOW(),"HR")',
                  [$eid,$emp['company_id'],$d->format('Y-m-d'),$month,$status,$reason,$adm['id']],
                  'iissssi');
                flash('success','Past record added.');
                header('Location: '.BASE_URL.'/hr/applications.php?employee_id='.$eid); exit;
            }
        }
    }
}

$pageTitle='Add Employee / Past Record';
include __DIR__.'/../includes/header.php';
?>
<h1><?= $forEmp ? 'Add Past Record' : 'Add Employee' ?></h1>
<div style="margin-bottom:20px">
  <a class="btn btn-ghost" href="<?= BASE_URL ?>/hr/employees.php">← Back to Employees</a>
</div>

<?php if($err): ?><div class="alert alert-error"><?= h($err) ?></div><?php endif; ?>

<?php if (!$forEmp): ?>
<div class="card" style="max-width:620px">
  <h2>New Employee</h2>
  <form method="post">
    <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
    <input type="hidden" name="mode" value="new_emp">
    <label>Company</label>
    <select name="company_id" required>
      <option value="">-- choose --</option>
      <?php foreach($companies as $c): ?>
        <option value="<?= (int)$c['id'] ?>"><?= h($c['code'].' - '.$c['name']) ?></option>
      <?php endforeach; ?>
    </select>
    <label>Full Name</label><input name="full_name" required>
    <label>NRC</label><input name="nrc" required>
    <label>Employee Number</label><input name="employee_no" required>
    <div style="margin-top:18px"><button class="btn btn-primary">Save Employee</button></div>
  </form>
</div>
<?php else: ?>
<div class="card" style="max-width:620px">
  <h2>Past Record for <?= h($forEmp['full_name']) ?> (<?= h($forEmp['employee_no']) ?>)</h2>
  <form method="post">
    <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
    <input type="hidden" name="mode" value="past">
    <input type="hidden" name="employee_id" value="<?= (int)$forEmp['id'] ?>">
    <label>Mothers Day Date</label><input type="date" name="md_date" required>
    <label>Status</label>
    <select name="status">
      <option value="APPROVED">Approved</option>
      <option value="REJECTED">Rejected</option>
    </select>
    <label>Note (optional)</label><textarea name="decision_reason"></textarea>
    <div style="margin-top:18px"><button class="btn btn-primary">Save Record</button></div>
  </form>
</div>
<?php endif; ?>
<?php include __DIR__.'/../includes/footer.php'; ?>
