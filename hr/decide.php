<?php
require_once __DIR__ . '/../includes/auth.php';
$adm = require_admin(['HR','HR_OFFICER']);

$id = (int)($_GET['id'] ?? 0);
$action = $_GET['action'] ?? '';
$app = fetch_one(q('SELECT a.*, e.full_name FROM applications a JOIN employees e ON e.id=a.employee_id WHERE a.id=?',[$id],'i'));
if (!$app) { flash('error','Application not found.'); header('Location: '.BASE_URL.'/hr/applications.php'); exit; }
if ($app['status']!=='PENDING') { flash('error','Already decided.'); header('Location: '.BASE_URL.'/hr/applications.php'); exit; }
if (!in_array($action,['approve','reject'],true)) { header('Location: '.BASE_URL.'/hr/applications.php'); exit; }

if ($_SERVER['REQUEST_METHOD']==='POST') {
    csrf_check();
    $reason = trim($_POST['reason'] ?? '');
    $newStatus = $action==='approve' ? 'APPROVED' : 'REJECTED';
    if ($newStatus==='REJECTED' && $reason==='') {
        flash('error','Rejection reason is required.');
    } else {
        q('UPDATE applications SET status=?, decision_reason=?, decided_by=?, decided_at=NOW() WHERE id=?',
          [$newStatus,$reason,$adm['id'],$id],'ssii');
        flash('success', "Application {$newStatus} for {$app['full_name']}.");
        header('Location: '.BASE_URL.'/hr/applications.php'); exit;
    }
}

$pageTitle = ucfirst($action).' application';
include __DIR__.'/../includes/header.php';
?>
<h1><?= $action==='approve'?'Approve':'Reject' ?> Application</h1>
<div style="margin-bottom:20px">
  <a class="btn btn-ghost" href="<?= BASE_URL ?>/hr/applications.php">← Back to Applications</a>
</div>
<div class="card" style="max-width:560px">
  <p><strong>Employee:</strong> <?= h($app['full_name']) ?></p>
  <p><strong>Date:</strong> <?= h($app['md_date']) ?> (<?= h(date('l',strtotime($app['md_date']))) ?>)</p>
  <?php if($app['reason_for_late']): ?>
    <p><strong>Late-application reason from employee:</strong><br><?= h($app['reason_for_late']) ?></p>
  <?php endif; ?>
  <form method="post">
    <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
    <label>Reason / Note <?= $action==='reject'?'(required)':'(optional)' ?></label>
    <textarea name="reason" <?= $action==='reject'?'required':'' ?>></textarea>
    <div style="margin-top:18px;display:flex;gap:10px">
      <button class="btn <?= $action==='approve'?'btn-primary':'btn-danger' ?>"><?= ucfirst($action) ?></button>
      <a class="btn btn-ghost" href="<?= BASE_URL ?>/hr/applications.php">Cancel</a>
    </div>
  </form>
</div>
<?php include __DIR__.'/../includes/footer.php'; ?>
