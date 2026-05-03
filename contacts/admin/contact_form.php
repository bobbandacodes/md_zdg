<?php
require_once __DIR__ . '/../includes/auth.php';
$adm = require_admin();
$companies = fetch_all_assoc(q('SELECT * FROM contact_companies ORDER BY sort_order, name'));
$ranks = rank_options();

$id = (int)($_GET['id'] ?? 0);
$row = $id ? fetch_one(q('SELECT * FROM contacts WHERE id=?', [$id], 'i')) : null;
if ($id && !$row) { flash('error','Contact not found.'); header('Location: '.BASE_URL.'/admin/contacts.php'); exit; }

$err = null;
if ($_SERVER['REQUEST_METHOD']==='POST') {
    csrf_check();
    $cid    = (int)($_POST['company_id'] ?? 0);
    $name   = trim($_POST['full_name'] ?? '');
    $pos    = trim($_POST['position'] ?? '');
    $rank   = (int)($_POST['position_rank'] ?? 99);
    $phone  = trim($_POST['phone'] ?? '');
    $email  = trim($_POST['email'] ?? '');
    $notes  = trim($_POST['notes'] ?? '');

    if (!$cid || !$name || !$pos || !$phone) {
        $err = 'Company, full name, position and phone are required.';
    } else {
        if (!isset($ranks[$rank])) $rank = 99;
        if ($row) {
            q('UPDATE contacts SET company_id=?, full_name=?, position=?, position_rank=?, phone=?, email=?, notes=? WHERE id=?',
              [$cid,$name,$pos,$rank,$phone,$email ?: null,$notes ?: null,$row['id']],
              'ississsi');
            flash('success','Contact updated.');
        } else {
            q('INSERT INTO contacts (company_id,full_name,position,position_rank,phone,email,notes) VALUES (?,?,?,?,?,?,?)',
              [$cid,$name,$pos,$rank,$phone,$email ?: null,$notes ?: null],
              'ississs');
            flash('success','Contact added.');
        }
        header('Location: '.BASE_URL.'/admin/contacts.php?company='.$cid);
        exit;
    }
}

$prefillCid = (int)($_GET['company'] ?? ($row['company_id'] ?? 0));

$pageTitle = $row ? 'Edit Contact' : 'Add Contact';
$active = 'admin_contacts';
include __DIR__.'/../includes/header.php';
?>
<h1><?= h($pageTitle) ?></h1>
<div style="margin-bottom:14px">
  <a class="btn btn-ghost" href="<?= BASE_URL ?>/admin/contacts.php">&larr; Back</a>
</div>
<?php if($err): ?><div class="alert alert-error"><?= h($err) ?></div><?php endif; ?>

<div class="card" style="max-width:720px">
  <form method="post">
    <input type="hidden" name="csrf" value="<?= csrf_token() ?>">

    <label>Company *</label>
    <select name="company_id" required>
      <option value="">-- choose --</option>
      <?php foreach($companies as $co): ?>
        <option value="<?= (int)$co['id'] ?>" <?= ($row['company_id'] ?? $prefillCid)==$co['id']?'selected':'' ?>>
          <?= h($co['code'].' - '.$co['name']) ?>
        </option>
      <?php endforeach; ?>
    </select>

    <label>Full Name *</label>
    <input name="full_name" value="<?= h($row['full_name'] ?? '') ?>" required>

    <label>Position / Title *</label>
    <input name="position" value="<?= h($row['position'] ?? '') ?>" required placeholder="e.g. Branch Manager">

    <label>Seniority Rank *</label>
    <select name="position_rank" required>
      <?php foreach ($ranks as $rk => $lbl): ?>
        <option value="<?= $rk ?>" <?= ($row['position_rank'] ?? 99)==$rk?'selected':'' ?>>
          <?= h($lbl) ?> (rank <?= $rk ?>)
        </option>
      <?php endforeach; ?>
    </select>
    <p class="muted" style="font-size:.85rem;margin-top:4px">Lower rank = higher seniority. Used to order the directory.</p>

    <label>Phone (with country code, e.g. +260971234567) *</label>
    <input name="phone" value="<?= h($row['phone'] ?? '') ?>" required placeholder="+260...">

    <label>Email</label>
    <input type="email" name="email" value="<?= h($row['email'] ?? '') ?>">

    <label>Notes</label>
    <textarea name="notes"><?= h($row['notes'] ?? '') ?></textarea>

    <div style="margin-top:18px;display:flex;gap:10px">
      <button class="btn btn-primary"><?= $row ? 'Update' : 'Add' ?></button>
      <a class="btn btn-ghost" href="<?= BASE_URL ?>/admin/contacts.php">Cancel</a>
    </div>
  </form>
</div>

<?php include __DIR__.'/../includes/footer.php'; ?>
