<?php
require_once __DIR__ . '/../includes/auth.php';
$adm = require_admin();

if ($_SERVER['REQUEST_METHOD']==='POST') {
    csrf_check();
    $action = $_POST['action'] ?? '';
    try {
        if ($action === 'add') {
            $code = strtoupper(trim($_POST['code'] ?? ''));
            $name = trim($_POST['name'] ?? '');
            $sort = (int)($_POST['sort_order'] ?? 100);
            if (!$code || !$name) throw new RuntimeException('Code and name are required.');
            q('INSERT INTO contact_companies (code,name,sort_order) VALUES (?,?,?)', [$code,$name,$sort], 'ssi');
            flash('success', 'Company added.');
        } elseif ($action === 'update') {
            $id = (int)($_POST['id'] ?? 0);
            $code = strtoupper(trim($_POST['code'] ?? ''));
            $name = trim($_POST['name'] ?? '');
            $sort = (int)($_POST['sort_order'] ?? 100);
            if (!$id || !$code || !$name) throw new RuntimeException('Missing fields.');
            q('UPDATE contact_companies SET code=?, name=?, sort_order=? WHERE id=?',
              [$code,$name,$sort,$id], 'ssii');
            flash('success', 'Company updated.');
        } elseif ($action === 'delete') {
            $id = (int)($_POST['id'] ?? 0);
            if ($id) {
                q('DELETE FROM contact_companies WHERE id=?', [$id], 'i');
                flash('success', 'Company removed (along with its contacts).');
            }
        }
    } catch (Throwable $e) { flash('error', $e->getMessage()); }
    header('Location: '.BASE_URL.'/admin/companies.php');
    exit;
}

$rows = fetch_all_assoc(q(
    'SELECT c.*, (SELECT COUNT(*) FROM contacts WHERE company_id=c.id) n
     FROM contact_companies c ORDER BY c.sort_order, c.name'
));

$pageTitle='Companies'; $active='admin_companies';
include __DIR__.'/../includes/header.php';
?>
<h1>Companies</h1>

<div class="card" style="max-width:720px">
  <h2>Add a company</h2>
  <form method="post" style="display:grid;grid-template-columns:1fr 2fr 1fr auto;gap:10px;align-items:end">
    <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
    <input type="hidden" name="action" value="add">
    <div><label>Code</label><input name="code" required maxlength="20" placeholder="ZDG"></div>
    <div><label>Name</label><input name="name" required placeholder="Zambezi Diamond Group"></div>
    <div><label>Sort</label><input type="number" name="sort_order" value="100"></div>
    <div><button class="btn btn-primary">Add</button></div>
  </form>
</div>

<div class="card" style="overflow-x:auto">
  <h2>Existing companies</h2>
  <table class="table">
    <thead><tr><th>Code</th><th>Name</th><th>Sort</th><th>Contacts</th><th></th></tr></thead>
    <tbody>
      <?php foreach ($rows as $r): ?>
        <tr>
          <form method="post">
            <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
            <input type="hidden" name="action" value="update">
            <input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
            <td><input name="code" value="<?= h($r['code']) ?>" required maxlength="20" style="width:100px"></td>
            <td><input name="name" value="<?= h($r['name']) ?>" required></td>
            <td><input type="number" name="sort_order" value="<?= (int)$r['sort_order'] ?>" style="width:80px"></td>
            <td><?= (int)$r['n'] ?></td>
            <td style="white-space:nowrap">
              <button class="btn btn-sm btn-primary">Save</button>
          </form>
              <form method="post" style="display:inline" onsubmit="return confirm('Delete <?= h($r['code']) ?> and all its contacts?');">
                <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
                <input type="hidden" name="action" value="delete">
                <input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
                <button class="btn btn-sm btn-danger">Delete</button>
              </form>
            </td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>

<?php include __DIR__.'/../includes/footer.php'; ?>
