<?php
require_once __DIR__ . '/../includes/auth.php';
$emp = require_employee();

$contacts = fetch_all_assoc(q('SELECT * FROM contacts WHERE company_id=? ORDER BY position, name',
    [$emp['company_id']],'i'));

$pageTitle='Contacts'; $active='emp_contacts';
include __DIR__.'/../includes/header.php';
?>
<div class="dash-logo">
  <img src="<?= BASE_URL ?>/assets/images/<?= h(strtolower($emp['company_code'])) ?>.png" alt="<?= h($emp['company_code']) ?>">
  <div class="meta">
    <div class="t"><?= h($emp['company_name']) ?></div>
    <div class="s">Company Contacts</div>
  </div>
</div>
<h1>Contacts</h1>
<div style="margin-bottom:20px">
  <a class="btn btn-ghost" href="<?= BASE_URL ?>/employee/dashboard.php">← Back to Dashboard</a>
</div>

<?php if(!$contacts): ?>
  <div class="card"><p class="muted">No contacts have been added for your company yet. Please check back later.</p></div>
<?php else: ?>
  <div class="grid grid-2">
    <?php foreach($contacts as $c): ?>
      <div class="card" style="margin:0">
        <div style="font-weight:700;color:var(--blue-dark);font-size:1.05rem"><?= h($c['name']) ?></div>
        <div class="muted" style="margin-bottom:10px"><?= h($c['position']) ?></div>
        <div style="font-size:1.05rem;margin-bottom:12px"><?= h($c['phone']) ?></div>
        <div style="display:flex;gap:8px;flex-wrap:wrap">
          <a class="btn btn-sm btn-primary" href="<?= h(tel_link($c['phone'])) ?>">Call</a>
          <a class="btn btn-sm" style="background:#25d366;color:#fff" target="_blank" href="<?= h(wa_link($c['phone'])) ?>">WhatsApp</a>
        </div>
      </div>
    <?php endforeach; ?>
  </div>
<?php endif; ?>

<?php include __DIR__.'/../includes/footer.php'; ?>
