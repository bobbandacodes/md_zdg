<?php
require_once __DIR__ . '/../includes/auth.php';
$adm = require_admin();

// Delete handler
if ($_SERVER['REQUEST_METHOD']==='POST' && ($_POST['action'] ?? '') === 'delete') {
    csrf_check();
    $id = (int)($_POST['id'] ?? 0);
    if ($id) {
        q('DELETE FROM contacts WHERE id=?', [$id], 'i');
        flash('success', 'Contact deleted.');
    }
    header('Location: '.BASE_URL.'/admin/contacts.php'.(isset($_GET['company'])?'?company='.urlencode($_GET['company']):''));
    exit;
}

$companies = fetch_all_assoc(q('SELECT * FROM contact_companies ORDER BY sort_order, name'));
$cid = (int)($_GET['company'] ?? 0);
$search = trim($_GET['q'] ?? '');

$where = []; $params = []; $types = '';
if ($cid)   { $where[] = 'k.company_id=?'; $params[]=$cid; $types.='i'; }
if ($search!=='') {
    $where[]='(k.full_name LIKE ? OR k.position LIKE ? OR k.phone LIKE ?)';
    $like = '%'.$search.'%';
    $params[]=$like; $params[]=$like; $params[]=$like; $types.='sss';
}
$sql = 'SELECT k.*, c.name AS company_name, c.code AS company_code
        FROM contacts k JOIN contact_companies c ON c.id=k.company_id'
       .($where ? ' WHERE '.implode(' AND ',$where) : '')
       .' ORDER BY c.sort_order, k.position_rank, k.full_name';
$rows = fetch_all_assoc(q($sql, $params, $types));

$pageTitle='Manage Contacts'; $active='admin_contacts';
include __DIR__.'/../includes/header.php';
?>
<div class="section-head">
  <h1>Manage Contacts</h1>
  <a class="btn btn-primary" href="<?= BASE_URL ?>/admin/contact_form.php<?= $cid?'?company='.$cid:'' ?>">+ Add Contact</a>
</div>

<div class="card">
  <form method="get" style="display:flex;gap:10px;flex-wrap:wrap;align-items:end">
    <div style="flex:1;min-width:200px">
      <label>Company</label>
      <select name="company">
        <option value="0">All companies</option>
        <?php foreach($companies as $co): ?>
          <option value="<?= (int)$co['id'] ?>" <?= $cid==$co['id']?'selected':'' ?>><?= h($co['code'].' - '.$co['name']) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div style="flex:2;min-width:240px">
      <label>Search (name / position / phone)</label>
      <input name="q" value="<?= h($search) ?>">
    </div>
    <div><button class="btn btn-primary">Filter</button></div>
  </form>
</div>

<div class="card" style="overflow-x:auto">
  <table class="table">
    <thead><tr>
      <th>Name</th><th>Position</th><th>Phone</th><th>Company</th><th>Rank</th><th></th>
    </tr></thead>
    <tbody>
      <?php if (!$rows): ?>
        <tr><td colspan="6" class="muted">No contacts found.</td></tr>
      <?php else: foreach ($rows as $r):
          $ranks = rank_options();
      ?>
        <tr>
          <td><?= h($r['full_name']) ?></td>
          <td><?= h($r['position']) ?></td>
          <td><?= h($r['phone']) ?></td>
          <td><?= h($r['company_code']) ?></td>
          <td><?= h($ranks[(int)$r['position_rank']] ?? 'Other') ?></td>
          <td style="white-space:nowrap">
            <a class="btn btn-sm btn-ghost" href="<?= BASE_URL ?>/admin/contact_form.php?id=<?= (int)$r['id'] ?>">Edit</a>
            <form method="post" style="display:inline" onsubmit="return confirm('Delete <?= h($r['full_name']) ?>?');">
              <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
              <input type="hidden" name="action" value="delete">
              <input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
              <button class="btn btn-sm btn-danger">Delete</button>
            </form>
          </td>
        </tr>
      <?php endforeach; endif; ?>
    </tbody>
  </table>
</div>

<?php include __DIR__.'/../includes/footer.php'; ?>
