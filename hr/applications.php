<?php
require_once __DIR__ . '/../includes/auth.php';
$adm = require_admin();

$companyCode = strtoupper(trim($_GET['company'] ?? ''));
$status = strtoupper(trim($_GET['status'] ?? ''));
$empId = (int)($_GET['employee_id'] ?? 0);

$where = ['1=1']; $params=[]; $types='';
if ($companyCode) { $where[]='c.code=?'; $params[]=$companyCode; $types.='s'; }
if (in_array($status,['PENDING','APPROVED','REJECTED'],true)) { $where[]='a.status=?'; $params[]=$status; $types.='s'; }
if ($empId) { $where[]='a.employee_id=?'; $params[]=$empId; $types.='i'; }

$sql = 'SELECT a.*, e.full_name, e.employee_no, e.nrc, c.code AS company_code, c.name AS company_name
        FROM applications a
        JOIN employees e ON e.id=a.employee_id
        JOIN companies c ON c.id=a.company_id
        WHERE '.implode(' AND ',$where).'
        ORDER BY a.status="PENDING" DESC, a.md_date DESC';
$apps = fetch_all_assoc(q($sql,$params,$types));
$companies = fetch_all_assoc(q('SELECT * FROM companies ORDER BY id'));

$pageTitle='Applications';
$active='hr_apps';
include __DIR__.'/../includes/header.php';
?>
<h1>Mothers Day Applications</h1>
<div style="margin-bottom:20px">
  <a class="btn btn-ghost" href="<?= BASE_URL ?>/hr/dashboard.php">← Back to Dashboard</a>
</div>

<div class="card">
  <form method="get" class="grid grid-3" style="align-items:end">
    <div>
      <label>Company</label>
      <select name="company">
        <option value="">All</option>
        <?php foreach($companies as $c): ?>
          <option value="<?= h($c['code']) ?>" <?= $companyCode===$c['code']?'selected':'' ?>><?= h($c['code'].' - '.$c['name']) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div>
      <label>Status</label>
      <select name="status">
        <option value="">All</option>
        <?php foreach(['PENDING','APPROVED','REJECTED'] as $s): ?>
          <option value="<?= $s ?>" <?= $status===$s?'selected':'' ?>><?= $s ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div style="display:flex;gap:10px">
      <button class="btn btn-primary">Filter</button>
      <a class="btn btn-ghost" href="<?= BASE_URL ?>/hr/applications.php">Reset</a>
      <a class="btn btn-ghost" target="_blank" href="<?= BASE_URL ?>/hr/print.php?<?= h(http_build_query(['company'=>$companyCode,'status'=>$status,'employee_id'=>$empId])) ?>">Print / PDF</a>
    </div>
  </form>
</div>

<div class="card" style="margin-top:20px">
  <?php if (!$apps): ?>
    <p class="muted">No applications match your filters.</p>
  <?php else: ?>
    <table class="table">
      <thead><tr>
        <th>Company</th><th>Employee</th><th>Emp No</th><th>Date</th><th>Day</th><th>Month</th>
        <th>Status</th><th>Late Reason</th><th>Submitted</th><th>Action</th>
      </tr></thead>
      <tbody>
      <?php foreach($apps as $a):
        $cls=['PENDING'=>'b-pending','APPROVED'=>'b-approved','REJECTED'=>'b-rejected'][$a['status']];
      ?>
        <tr>
          <td><img src="<?= BASE_URL ?>/assets/images/<?= h(strtolower($a['company_code'])) ?>.png" alt="<?= h($a['company_code']) ?>" style="width:26px;height:26px;object-fit:contain;vertical-align:middle;margin-right:6px"><?= h($a['company_code']) ?></td>
          <td><?= h($a['full_name']) ?></td>
          <td><?= h($a['employee_no']) ?></td>
          <td><?= h($a['md_date']) ?></td>
          <td><?= h(date('l',strtotime($a['md_date']))) ?></td>
          <td><?= h(date('F Y',strtotime($a['md_date']))) ?></td>
          <td><span class="badge <?= $cls ?>"><?= h($a['status']) ?></span></td>
          <td><?= h($a['reason_for_late'] ?? '-') ?></td>
          <td><?= h($a['created_at']) ?></td>
          <td>
            <?php if ($a['status']==='PENDING' && can_decide($adm)): ?>
              <a class="btn btn-sm btn-primary" href="<?= BASE_URL ?>/hr/decide.php?id=<?= (int)$a['id'] ?>&action=approve">Approve</a>
              <a class="btn btn-sm btn-danger" href="<?= BASE_URL ?>/hr/decide.php?id=<?= (int)$a['id'] ?>&action=reject">Reject</a>
            <?php else: ?>
              <span class="muted"><?= h($a['decision_reason'] ?? '-') ?></span>
            <?php endif; ?>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  <?php endif; ?>
</div>
<?php include __DIR__.'/../includes/footer.php'; ?>
