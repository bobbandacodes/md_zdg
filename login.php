<?php
require_once __DIR__ . '/includes/auth.php';
$companyCode = strtoupper(trim($_GET['company'] ?? $_POST['company'] ?? ''));
$company = $companyCode ? fetch_one(q('SELECT * FROM companies WHERE code=?',[$companyCode],'s')) : null;
if (!$company) { header('Location: '.BASE_URL.'/'); exit; }

$err = null;
if ($_SERVER['REQUEST_METHOD']==='POST') {
    csrf_check();
    $ident = trim($_POST['identifier'] ?? '');
    $pass = $_POST['password'] ?? '';
    if (!$ident || !$pass) { $err='Enter your NRC or Employee Number and the password.'; }
    elseif (!hash_equals(EMPLOYEE_PASSWORD, $pass)) { $err='Invalid credentials.'; }
    else {
        $emp = fetch_one(q('SELECT * FROM employees WHERE company_id=? AND (nrc=? OR employee_no=?)',
            [$company['id'],$ident,strtoupper($ident)],'iss'));
        if (!$emp) {
            $err='No employee record found. Please register first.';
        } else {
            $_SESSION['emp_id']=$emp['id'];
            header('Location: '.BASE_URL.'/employee/dashboard.php'); exit;
        }
    }
}
$pageTitle='Login - '.$company['name'];
include __DIR__.'/includes/header.php';
?>
<div class="auth-wrap"><div class="auth-card">
  <img src="<?= BASE_URL ?>/assets/images/<?= h(strtolower($company['code'])) ?>.png" alt="<?= h($company['name']) ?>" style="display:block;margin:0 auto 14px;width:110px;height:110px;object-fit:contain">
  <h2 style="text-align:center"><?= h($company['name']) ?></h2>
  <p class="muted" style="text-align:center">Employee Login</p>
  <?php if($err): ?><div class="alert alert-error"><?= h($err) ?></div><?php endif; ?>
  <form method="post">
    <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
    <input type="hidden" name="company" value="<?= h($company['code']) ?>">
    <label>NRC or Employee Number</label>
    <input name="identifier" placeholder="e.g. <?= h($company['code']) ?>001 or 123456/78/1" required>
    <label>Password</label>
    <input type="password" name="password" placeholder="md12345" required>
    <p class="muted" style="font-size:.82rem;margin:6px 0 0">All employees use the shared password: <strong>md12345</strong></p>
    <div style="margin-top:18px"><button class="btn btn-primary" style="width:100%">Sign In</button></div>
  </form>
  <p class="alt">No account? <a href="<?= BASE_URL ?>/register.php?company=<?= h($company['code']) ?>">Register here</a></p>
  <p class="alt"><a href="<?= BASE_URL ?>/">Back to companies</a></p>
</div></div>
<?php include __DIR__.'/includes/footer.php'; ?>
