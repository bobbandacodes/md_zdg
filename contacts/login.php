<?php
require_once __DIR__ . '/includes/auth.php';
$err = null;
if ($_SERVER['REQUEST_METHOD']==='POST') {
    csrf_check();
    $u = trim($_POST['username'] ?? '');
    $p = $_POST['password'] ?? '';
    $a = fetch_one(q('SELECT * FROM contact_admins WHERE username=?', [$u], 's'));
    if (!$a || !password_verify($p, $a['password_hash'])) {
        $err = 'Invalid credentials.';
    } else {
        $_SESSION['c_admin_id'] = $a['id'];
        header('Location: '.BASE_URL.'/admin/');
        exit;
    }
}
$pageTitle='Admin Login';
include __DIR__.'/includes/header.php';
?>
<div class="auth-wrap"><div class="auth-card">
  <h2>Admin Login</h2>
  <p class="muted" style="text-align:center">ZDG Contacts Directory</p>
  <?php if($err): ?><div class="alert alert-error"><?= h($err) ?></div><?php endif; ?>
  <form method="post">
    <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
    <label>Username</label><input name="username" required autofocus>
    <label>Password</label><input type="password" name="password" required>
    <div style="margin-top:18px"><button class="btn btn-primary" style="width:100%">Sign In</button></div>
  </form>
  <p class="alt"><a href="<?= BASE_URL ?>/">Back to directory</a></p>
</div></div>
<?php include __DIR__.'/includes/footer.php'; ?>
