<?php
require_once __DIR__ . '/includes/auth.php';

$code = strtoupper(trim($_GET['company'] ?? ''));
$company = $code ? fetch_one(q('SELECT * FROM contact_companies WHERE code=?', [$code], 's')) : null;
$companies = fetch_all_assoc(q('SELECT * FROM contact_companies ORDER BY sort_order, name'));

$contacts = [];
if ($company) {
    $contacts = fetch_all_assoc(q(
        'SELECT * FROM contacts WHERE company_id=? ORDER BY position_rank ASC, full_name ASC',
        [$company['id']], 'i'
    ));
}

// Group by rank for headings
$ranks = rank_options();
$grouped = [];
foreach ($contacts as $c) {
    $grouped[(int)$c['position_rank']][] = $c;
}
ksort($grouped);

$pageTitle = 'Contacts'.($company?' - '.$company['name']:'');
$active = 'home';
include __DIR__.'/includes/header.php';
?>
<div class="section-head">
  <h1>Contacts<?= $company ? ' &mdash; '.h($company['name']) : '' ?></h1>
  <form method="get" style="display:flex;gap:8px;align-items:center;margin:0">
    <label style="margin:0;font-weight:500">Company:</label>
    <select name="company" onchange="this.form.submit()" style="min-width:220px">
      <option value="">-- choose --</option>
      <?php foreach ($companies as $co): ?>
        <option value="<?= h($co['code']) ?>" <?= $company && $company['id']==$co['id']?'selected':'' ?>>
          <?= h($co['code'].' - '.$co['name']) ?>
        </option>
      <?php endforeach; ?>
    </select>
  </form>
</div>

<?php if (!$company): ?>
  <div class="card"><p class="muted">Pick a company above to see its contacts.</p></div>
<?php elseif (!$contacts): ?>
  <div class="card"><p class="muted">No contacts yet for <?= h($company['name']) ?>.</p></div>
<?php else: ?>
  <?php foreach ($grouped as $rk => $rows): ?>
    <h2 style="margin-top:22px"><?= h($ranks[$rk] ?? 'Other') ?> <span class="rank-pill"><?= count($rows) ?></span></h2>
    <div class="contact-list">
      <?php foreach ($rows as $c):
          $tel = clean_phone($c['phone']);
          $wa  = wa_phone($c['phone']);
      ?>
        <div class="contact">
          <div class="name"><?= h($c['full_name']) ?></div>
          <div class="pos"><?= h($c['position']) ?></div>
          <div class="phone"><?= h($c['phone']) ?></div>
          <?php if (!empty($c['email'])): ?><div class="muted" style="font-size:.85rem"><?= h($c['email']) ?></div><?php endif; ?>
          <?php if (!empty($c['notes'])): ?><div class="muted" style="font-size:.85rem"><?= h($c['notes']) ?></div><?php endif; ?>
          <div class="actions">
            <a class="btn btn-call" href="tel:<?= h($tel) ?>">&#128222; Call</a>
            <a class="btn btn-wa" href="https://wa.me/<?= h($wa) ?>" target="_blank" rel="noopener">&#128172; WhatsApp</a>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  <?php endforeach; ?>
<?php endif; ?>

<?php include __DIR__.'/includes/footer.php'; ?>
