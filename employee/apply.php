<?php
require_once __DIR__ . '/../includes/auth.php';
$emp = require_employee();

$err=null; $warn=null; $needReason=false;
$today = new DateTime('today');
$minDate = (clone $today)->modify('+1 day')->format('Y-m-d');

if ($_SERVER['REQUEST_METHOD']==='POST') {
    csrf_check();
    $date = $_POST['md_date'] ?? '';
    $reason = trim($_POST['reason_for_late'] ?? '');
    $d = DateTime::createFromFormat('Y-m-d', $date);

    if (!$d) { $err='Pick a valid date.'; }
    else {
        $dow = (int)$d->format('N'); // 1=Mon..7=Sun
        $diff = (int)$today->diff($d)->format('%r%a');

        if ($dow === 7) $err='Mothers Day must be a weekday (Monday to Saturday). Sundays are not allowed.';
        elseif ($diff <= 0) $err='You can only apply for a future date.';
        else {
            $month = $d->format('Y-m');
            $exists = fetch_one(q('SELECT id FROM applications WHERE employee_id=? AND md_month=?',[$emp['id'],$month],'is'));
            if ($exists) $err='You have already applied for Mothers Day in '.$d->format('F Y').'. Only one per month is allowed.';
            elseif ($diff < 2 && $reason==='') {
                $warn='Heads up — applying less than 2 days before the date. Your application MAY be rejected unless you provide a proper reason. Please add a brief reason below and resubmit.';
                $needReason = true;
            } else {
                q('INSERT INTO applications (employee_id,company_id,md_date,md_month,reason_for_late,created_by)
                   VALUES (?,?,?,?,?, "EMPLOYEE")',
                  [$emp['id'],$emp['company_id'],$d->format('Y-m-d'),$month, ($diff<2?$reason:null)],'iisss');
                flash('success','Application submitted to HR. You will be notified of the decision.');
                header('Location: '.BASE_URL.'/employee/dashboard.php'); exit;
            }
        }
    }
}

$pageTitle='Apply for Mothers Day';
$active='emp_apply';
include __DIR__.'/../includes/header.php';
?>
<div class="dash-logo">
  <img src="<?= BASE_URL ?>/assets/images/<?= h(strtolower($emp['company_code'])) ?>.png" alt="<?= h($emp['company_code']) ?>">
  <div class="meta">
    <div class="t"><?= h($emp['company_name']) ?></div>
    <div class="s"><?= h($emp['full_name']) ?> &middot; <?= h($emp['employee_no']) ?></div>
  </div>
</div>
<h1>Apply for Mothers Day</h1>
<div class="card" style="max-width:620px">
  <p class="muted">Choose any future weekday (Monday to Saturday). One application per calendar month.</p>
  <?php if($err): ?><div class="alert alert-error"><?= h($err) ?></div><?php endif; ?>
  <?php if($warn): ?><div class="alert alert-warn"><?= h($warn) ?></div><?php endif; ?>
  <form method="post">
    <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
    <label>Mothers Day Date</label>
    <input type="date" name="md_date" min="<?= h($minDate) ?>" value="<?= h($_POST['md_date'] ?? '') ?>" required>
    <?php if ($needReason): ?>
      <label>Reason (required because date is within 2 days)</label>
      <textarea name="reason_for_late" required><?= h($_POST['reason_for_late'] ?? '') ?></textarea>
    <?php endif; ?>
    <div style="margin-top:18px;display:flex;gap:10px">
      <button class="btn btn-primary">Submit to HR</button>
      <a class="btn btn-ghost" href="<?= BASE_URL ?>/employee/dashboard.php">Cancel</a>
    </div>
  </form>
</div>
<?php include __DIR__.'/../includes/footer.php'; ?>
