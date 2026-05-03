<?php
require_once __DIR__ . '/includes/auth.php';
$companyCode = strtoupper(trim($_GET['company'] ?? $_POST['company'] ?? ''));
$company = $companyCode ? fetch_one(q('SELECT * FROM companies WHERE code=?',[$companyCode],'s')) : null;
if (!$company) { header('Location: '.BASE_URL.'/'); exit; }

$err=null;
if ($_SERVER['REQUEST_METHOD']==='POST') {
    csrf_check();
    $name = trim($_POST['full_name'] ?? '');
    $nrc  = trim($_POST['nrc'] ?? '');
    $eno  = strtoupper(trim($_POST['employee_no'] ?? ''));

    if (!$name || !$nrc || !$eno) $err='Fill all fields.';
    elseif (!preg_match('/^'.preg_quote($company['code'],'/').'\d{3,}$/',$eno))
        $err='Employee Number must start with '.$company['code'].' followed by digits (e.g. '.$company['code'].'001).';
    else {
        // existing employee record (HR may have pre-loaded) — just claim it
        $existing = fetch_one(q('SELECT * FROM employees WHERE nrc=? OR employee_no=?',[$nrc,$eno],'ss'));
        try {
            if ($existing) {
                q('UPDATE employees SET full_name=?, company_id=? WHERE id=?',
                    [$name,$company['id'],$existing['id']],'sii');
                $_SESSION['emp_id']=$existing['id'];
            } else {
                q('INSERT INTO employees (company_id,full_name,nrc,employee_no) VALUES (?,?,?,?)',
                    [$company['id'],$name,$nrc,$eno],'isss');
                $_SESSION['emp_id']=db()->insert_id;
            }
            flash('success','Account created. Your password is md12345.');
            header('Location: '.BASE_URL.'/employee/dashboard.php'); exit;
        } catch (mysqli_sql_exception $e) {
            $err='Could not register: '.$e->getMessage();
        }
    }
}

$pageTitle='Register - '.$company['name'];
include __DIR__.'/includes/header.php';
?>
<div class="auth-wrap"><div class="auth-card">
  <img src="<?= BASE_URL ?>/assets/images/<?= h(strtolower($company['code'])) ?>.png" alt="<?= h($company['name']) ?>" style="display:block;margin:0 auto 14px;width:110px;height:110px;object-fit:contain">
  <h2 style="text-align:center">Register</h2>
  <p class="muted" style="text-align:center"><?= h($company['name']) ?></p>
  <?php if($err): ?><div class="alert alert-error"><?= h($err) ?></div><?php endif; ?>
  <form method="post">
    <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
    <input type="hidden" name="company" value="<?= h($company['code']) ?>">
    <label>Full Name</label><input name="full_name" required>
    <label>NRC Number</label><input name="nrc" placeholder="e.g. 123456/78/1" required>
    <label>Employee Number</label><input name="employee_no" placeholder="<?= h($company['code']) ?>001" required>
    <p class="muted" style="font-size:.85rem;margin:14px 0 0">Note: all employees use the shared password <strong>md12345</strong> to sign in.</p>
    <div style="margin-top:18px"><button class="btn btn-primary" style="width:100%">Create Account</button></div>
  </form>
  <p class="alt">Already registered? <a href="<?= BASE_URL ?>/login.php?company=<?= h($company['code']) ?>">Login</a></p>
</div></div>
<?php include __DIR__.'/includes/footer.php'; ?>
