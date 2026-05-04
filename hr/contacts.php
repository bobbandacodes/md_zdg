<?php
require_once __DIR__ . '/../includes/auth.php';
$adm = require_admin();

$companies = fetch_all_assoc(q('SELECT * FROM companies ORDER BY id'));
$companyCode = strtoupper(trim($_GET['company'] ?? ''));
$selected = $companyCode ? fetch_one(q('SELECT * FROM companies WHERE code=?',[$companyCode],'s')) : null;

$err = null;

if ($_SERVER['REQUEST_METHOD']==='POST') {
    csrf_check();
    if (!can_write($adm)) { http_response_code(403); die('Your role cannot modify contacts.'); }
    $action = $_POST['action'] ?? '';

    if ($action === 'add') {
        $cid = (int)$_POST['company_id'];
        $pos = trim($_POST['position'] ?? '');
        $name = trim($_POST['name'] ?? '');
        $phone = trim($_POST['phone'] ?? '');
        if (!$cid || !$pos || !$name || !$phone) $err='All fields required.';
        elseif (normalize_phone($phone)==='') $err='Phone number must contain digits.';
        else {
            q('INSERT INTO contacts (company_id,position,name,phone) VALUES (?,?,?,?)',
              [$cid,$pos,$name,$phone],'isss');
            flash('success','Contact added.');
            $back = fetch_one(q('SELECT code FROM companies WHERE id=?',[$cid],'i'));
            header('Location: '.BASE_URL.'/hr/contacts.php?company='.($back['code'] ?? '')); exit;
        }
    } elseif ($action === 'update') {
        $id = (int)$_POST['id'];
        $pos = trim($_POST['position'] ?? '');
        $name = trim($_POST['name'] ?? '');
        $phone = trim($_POST['phone'] ?? '');
        if (!$id || !$pos || !$name || !$phone) $err='All fields required.';
        elseif (normalize_phone($phone)==='') $err='Phone number must contain digits.';
        else {
            q('UPDATE contacts SET position=?, name=?, phone=? WHERE id=?',
              [$pos,$name,$phone,$id],'sssi');
            flash('success','Contact updated.');
            header('Location: '.BASE_URL.'/hr/contacts.php?company='.urlencode($companyCode)); exit;
        }
    } elseif ($action === 'delete') {
        $id = (int)$_POST['id'];
        q('DELETE FROM contacts WHERE id=?',[$id],'i');
        flash('success','Contact removed.');
        header('Location: '.BASE_URL.'/hr/contacts.php?company='.urlencode($companyCode)); exit;
    }
}

$where='1=1'; $params=[]; $types='';
if ($selected) { $where='c.company_id=?'; $params[]=$selected['id']; $types='i'; }
$contacts = fetch_all_assoc(q("SELECT c.*, co.code AS company_code, co.name AS company_name
    FROM contacts c JOIN companies co ON co.id=c.company_id
    WHERE $where ORDER BY co.code, c.position, c.name", $params, $types));

$editId = (int)($_GET['edit'] ?? 0);
$editing = $editId ? fetch_one(q('SELECT * FROM contacts WHERE id=?',[$editId],'i')) : null;

$pageTitle='Contacts'; $active='hr_contacts';
include __DIR__.'/../includes/header.php';
?>
<h1>Contacts</h1>
<div style="margin-bottom:20px">
  <a class="btn btn-ghost" href="<?= BASE_URL ?>/hr/dashboard.php">← Back to Dashboard</a>
</div>
<?php if($err): ?><div class="alert alert-error"><?= h($err) ?></div><?php endif; ?>

<div class="card">
  <form method="get" style="display:flex;gap:12px;align-items:end;flex-wrap:wrap">
    <div style="flex:1;min-width:240px">
      <label>Filter by Company</label>
      <select name="company" onchange="this.form.submit()">
        <option value="">All Companies</option>
        <?php foreach($companies as $c): ?>
          <option value="<?= h($c['code']) ?>" <?= $companyCode===$c['code']?'selected':'' ?>><?= h($c['code'].' - '.$c['name']) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
  </form>
</div>

<?php if (can_write($adm)): ?>
<div class="card" style="margin-top:20px">
  <h2><?= $editing ? 'Edit Contact' : 'Add Contact' ?></h2>
  <form method="post" class="grid grid-2">
    <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
    <?php if ($editing): ?>
      <input type="hidden" name="action" value="update">
      <input type="hidden" name="id" value="<?= (int)$editing['id'] ?>">
    <?php else: ?>
      <input type="hidden" name="action" value="add">
    <?php endif; ?>
    <div>
      <label>Company</label>
      <?php if ($editing): ?>
        <input value="<?= h(fetch_one(q('SELECT code FROM companies WHERE id=?',[$editing['company_id']],'i'))['code']) ?>" disabled>
      <?php else: ?>
        <select name="company_id" required>
          <option value="">-- choose --</option>
          <?php foreach($companies as $c): ?>
            <option value="<?= (int)$c['id'] ?>" <?= ($selected && $selected['id']==$c['id'])?'selected':'' ?>><?= h($c['code'].' - '.$c['name']) ?></option>
          <?php endforeach; ?>
        </select>
      <?php endif; ?>
    </div>
    <div>
      <label>Position</label>
      <input name="position" required value="<?= h($editing['position'] ?? '') ?>" placeholder="e.g. HR Manager">
    </div>
    <div>
      <label>Full Name</label>
      <input name="name" required value="<?= h($editing['name'] ?? '') ?>">
    </div>
    <div>
      <label>Phone Number</label>
      <input name="phone" required value="<?= h($editing['phone'] ?? '') ?>" placeholder="0977 123 456">
    </div>
    <div style="grid-column:1/-1;display:flex;gap:10px">
      <button class="btn btn-primary"><?= $editing ? 'Save Changes' : 'Add Contact' ?></button>
      <?php if ($editing): ?>
        <a class="btn btn-ghost" href="<?= BASE_URL ?>/hr/contacts.php?company=<?= h($companyCode) ?>">Cancel</a>
      <?php endif; ?>
    </div>
  </form>
</div>
<?php endif; ?>

<div class="card" style="margin-top:20px">
  <h2>Contact Directory</h2>
  <div class="divider"></div>
  <?php if(!$contacts): ?>
    <p class="muted">No contacts yet<?= $selected ? ' for '.h($selected['name']) : '' ?>.</p>
  <?php else: ?>
    <div class="grid grid-2">
      <?php foreach($contacts as $c): ?>
        <div class="card" style="margin:0">
          <div style="display:flex;align-items:center;gap:12px;margin-bottom:10px">
            <img src="<?= BASE_URL ?>/assets/images/<?= h(strtolower($c['company_code'])) ?>.png" alt="<?= h($c['company_code']) ?>" style="width:46px;height:46px;object-fit:contain;background:#fff;border:1px solid var(--border);border-radius:8px;padding:4px">
            <div>
              <div style="font-weight:700;color:var(--blue-dark)"><?= h($c['name']) ?></div>
              <div class="muted" style="font-size:.88rem"><?= h($c['position']) ?> &middot; <?= h($c['company_code']) ?></div>
            </div>
          </div>
          <div style="font-size:1.05rem;margin:8px 0;color:var(--ink)"><?= h($c['phone']) ?></div>
          <div style="display:flex;gap:8px;flex-wrap:wrap">
            <a class="btn btn-sm btn-primary" href="<?= h(tel_link($c['phone'])) ?>">Call</a>
            <a class="btn btn-sm" style="background:#25d366;color:#fff" target="_blank" href="<?= h(wa_link($c['phone'])) ?>">WhatsApp</a>
            <?php if (can_write($adm)): ?>
              <a class="btn btn-sm btn-ghost" href="<?= BASE_URL ?>/hr/contacts.php?company=<?= h($companyCode) ?>&edit=<?= (int)$c['id'] ?>">Edit</a>
              <form method="post" style="display:inline" onsubmit="return confirm('Delete this contact?')">
                <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
                <input type="hidden" name="action" value="delete">
                <input type="hidden" name="id" value="<?= (int)$c['id'] ?>">
                <button class="btn btn-sm btn-danger">Delete</button>
              </form>
            <?php endif; ?>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</div>

<?php include __DIR__.'/../includes/footer.php'; ?>
