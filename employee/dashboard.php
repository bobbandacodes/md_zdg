<?php
require_once __DIR__ . '/../includes/auth.php';
$emp = require_employee();
$apps = fetch_all_assoc(q('SELECT * FROM applications WHERE employee_id=? ORDER BY md_date DESC',[$emp['id']],'i'));
$pageTitle='Employee Dashboard';
$active='emp_home';
include __DIR__.'/../includes/header.php';
?>
<div class="dash-logo">
  <img src="<?= BASE_URL ?>/assets/images/<?= h(strtolower($emp['company_code'])) ?>.png" alt="<?= h($emp['company_code']) ?>">
  <div class="meta">
    <div class="t"><?= h($emp['company_name']) ?></div>
    <div class="s">Employee Portal &middot; Mothers Day Applications</div>
  </div>
</div>
<h1>Welcome, <?= h($emp['full_name']) ?></h1>

<div class="grid grid-3">
  <div class="stat"><div class="num"><?= h($emp['employee_no']) ?></div><div class="lbl">Employee Number</div></div>
  <div class="stat"><div class="num"><?= h($emp['company_code']) ?></div><div class="lbl"><?= h($emp['company_name']) ?></div></div>
  <div class="stat"><div class="num"><?= count($apps) ?></div><div class="lbl">Total Applications</div></div>
</div>

<div class="card" style="margin-top:20px">
  <div style="display:flex;justify-content:space-between;align-items:center">
    <h2 style="margin:0">My Mothers Day Records</h2>
    <a class="btn btn-primary" href="<?= BASE_URL ?>/employee/apply.php">Apply for Mothers Day</a>
  </div>
  <div class="divider"></div>
  <?php if (!$apps): ?>
    <p class="muted">You have not applied for any Mothers Day yet.</p>
  <?php else: ?>
    <table class="table">
      <thead><tr><th>Month</th><th>Date</th><th>Day</th><th>Status</th><th>Decision Reason</th><th>Submitted</th></tr></thead>
      <tbody>
        <?php foreach ($apps as $a):
          $cls = ['PENDING'=>'b-pending','APPROVED'=>'b-approved','REJECTED'=>'b-rejected'][$a['status']];
        ?>
        <tr>
          <td><?= h(date('F Y', strtotime($a['md_date']))) ?></td>
          <td><?= h($a['md_date']) ?></td>
          <td><?= h(date('l', strtotime($a['md_date']))) ?></td>
          <td><span class="badge <?= $cls ?>"><?= h($a['status']) ?></span></td>
          <td><?= h($a['decision_reason'] ?? '-') ?></td>
          <td><?= h($a['created_at']) ?></td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  <?php endif; ?>
</div>
<?php include __DIR__.'/../includes/footer.php'; ?>
