<?php
require_once __DIR__ . '/../includes/auth.php';
$adm = require_admin(['HR']); // only HR manages admins

$err=null;
if ($_SERVER['REQUEST_METHOD']==='POST') {
    csrf_check();
    $action = $_POST['action'] ?? '';
    if ($action === 'add') {
        $u = trim($_POST['username'] ?? '');
        $n = trim($_POST['full_name'] ?? '');
        $r = $_POST['role'] ?? 'READONLY';
        $p = $_POST['password'] ?? '';
        if (!$u || !$n || !$p || !in_array($r,['HR','HR_OFFICER','AUDITOR','READONLY'],true)) $err='All fields required.';
        else {
            try {
                q('INSERT INTO admins (username,password_hash,full_name,role) VALUES (?,?,?,?)',
                  [$u, password_hash($p,PASSWORD_BCRYPT), $n, $r], 'ssss');
                flash('success','Admin added.');
                header('Location: '.BASE_URL.'/hr/admins.php'); exit;
            } catch (mysqli_sql_exception $e) { $err='Could not add: '.$e->getMessage(); }
        }
    } elseif ($action === 'delete') {
        $id = (int)$_POST['id'];
        if ($id !== (int)$adm['id']) {
            q('DELETE FROM admins WHERE id=?',[$id],'i');
            flash('success','Admin removed.');
        }
        header('Location: '.BASE_URL.'/hr/admins.php'); exit;
    } elseif ($action === 'reset_pw') {
        $id = (int)$_POST['id'];
        $p = $_POST['password'] ?? '';
        if (strlen($p)<6) $err='Password too short.';
        else {
            q('UPDATE admins SET password_hash=? WHERE id=?',[password_hash($p,PASSWORD_BCRYPT),$id],'si');
            flash('success','Password reset.');
            header('Location: '.BASE_URL.'/hr/admins.php'); exit;
        }
    }
}

$admins = fetch_all_assoc(q('SELECT * FROM admins ORDER BY role, username'));
$pageTitle='Admin Management'; $active='hr_admins';
include __DIR__.'/../includes/header.php';
?>
<h1>Admin Management</h1>
<div style="margin-bottom:20px">
  <a class="btn btn-ghost" href="<?= BASE_URL ?>/hr/dashboard.php">← Back to Dashboard</a>
</div>
<?php if($err): ?><div class="alert alert-error"><?= h($err) ?></div><?php endif; ?>

<div class="grid grid-2">
  <div class="card">
    <h2>Add New Admin</h2>
    <form method="post">
      <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
      <input type="hidden" name="action" value="add">
      <label>Username</label><input name="username" required>
      <label>Full Name</label><input name="full_name" required>
      <label>Role</label>
      <select name="role">
        <option value="HR_OFFICER">HR Officer (approve / reject)</option>
        <option value="AUDITOR">Auditor (view + print)</option>
        <option value="READONLY">Read Only</option>
        <option value="HR">HR (full access)</option>
      </select>
      <label>Initial Password</label><input type="password" name="password" required>
      <div style="margin-top:18px"><button class="btn btn-primary">Add Admin</button></div>
    </form>
    <p class="muted" style="margin-top:14px">
      Roles:<br>
      <strong>HR</strong> &mdash; full access including admin management.<br>
      <strong>HR Officer</strong> &mdash; can approve / reject and add records.<br>
      <strong>Auditor</strong> &mdash; can view and print, cannot approve.<br>
      <strong>Read Only</strong> &mdash; view only.
    </p>
  </div>

  <div class="card">
    <h2>Existing Admins</h2>
    <table class="table">
      <thead><tr><th>Username</th><th>Name</th><th>Role</th><th>Actions</th></tr></thead>
      <tbody>
      <?php foreach($admins as $a): ?>
        <tr>
          <td><?= h($a['username']) ?></td>
          <td><?= h($a['full_name']) ?></td>
          <td><span class="badge b-approved"><?= h($a['role']) ?></span></td>
          <td>
            <form method="post" style="display:inline" onsubmit="return confirm('Delete this admin?')">
              <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
              <input type="hidden" name="action" value="delete">
              <input type="hidden" name="id" value="<?= (int)$a['id'] ?>">
              <?php if ((int)$a['id'] !== (int)$adm['id']): ?>
                <button class="btn btn-sm btn-danger">Delete</button>
              <?php else: ?>
                <span class="muted">(you)</span>
              <?php endif; ?>
            </form>
            <form method="post" style="display:inline-flex;gap:6px;align-items:center;margin-left:6px">
              <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
              <input type="hidden" name="action" value="reset_pw">
              <input type="hidden" name="id" value="<?= (int)$a['id'] ?>">
              <input type="password" name="password" placeholder="new pw" style="width:120px;padding:6px 8px">
              <button class="btn btn-sm btn-ghost">Reset</button>
            </form>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
<?php include __DIR__.'/../includes/footer.php'; ?>
