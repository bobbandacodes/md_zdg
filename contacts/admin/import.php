<?php
require_once __DIR__ . '/../includes/auth.php';
$adm = require_admin();
$companies = fetch_all_assoc(q('SELECT * FROM contact_companies ORDER BY sort_order, name'));

function parse_rows(string $tmp, string $name): array {
    $ext = strtolower(pathinfo($name, PATHINFO_EXTENSION));
    if ($ext === 'csv' || $ext === 'txt') {
        $rows = [];
        if (($fh = fopen($tmp, 'r')) !== false) {
            while (($r = fgetcsv($fh)) !== false) $rows[] = $r;
            fclose($fh);
        }
        return $rows;
    }
    if ($ext === 'xlsx') return parse_xlsx($tmp);
    throw new RuntimeException('Unsupported file type. Use .csv or .xlsx');
}

function parse_xlsx(string $path): array {
    $zip = new ZipArchive();
    if ($zip->open($path) !== true) throw new RuntimeException('Cannot open xlsx file.');
    $shared = [];
    if (($s = $zip->getFromName('xl/sharedStrings.xml')) !== false) {
        $xml = simplexml_load_string($s);
        foreach ($xml->si as $si) {
            if (isset($si->t)) $shared[] = (string)$si->t;
            else {
                $txt = '';
                foreach ($si->r as $r) $txt .= (string)$r->t;
                $shared[] = $txt;
            }
        }
    }
    $sheet = $zip->getFromName('xl/worksheets/sheet1.xml');
    $zip->close();
    if ($sheet === false) throw new RuntimeException('No sheet1 in xlsx.');
    $xml = simplexml_load_string($sheet);
    $rows = [];
    foreach ($xml->sheetData->row as $r) {
        $row = [];
        foreach ($r->c as $c) {
            $v = (string)$c->v;
            $t = (string)$c['t'];
            if ($t === 's') $v = $shared[(int)$v] ?? '';
            elseif ($t === 'inlineStr') $v = (string)$c->is->t;
            $row[] = $v;
        }
        $rows[] = $row;
    }
    return $rows;
}

$report = null; $err=null;
if ($_SERVER['REQUEST_METHOD']==='POST') {
    csrf_check();
    $cid = (int)($_POST['company_id'] ?? 0);
    $company = $cid ? fetch_one(q('SELECT * FROM contact_companies WHERE id=?', [$cid], 'i')) : null;
    if (!$company) $err='Choose a company.';
    elseif (empty($_FILES['file']['tmp_name'])) $err='Choose a file.';
    else {
        try {
            $rows = parse_rows($_FILES['file']['tmp_name'], $_FILES['file']['name']);
            // Auto-skip header row
            if ($rows && stripos(implode('|', $rows[0]), 'name') !== false) array_shift($rows);
            $added=0; $skipped=0; $errors=[];
            foreach ($rows as $i => $r) {
                $name  = trim($r[0] ?? '');
                $pos   = trim($r[1] ?? '');
                $phone = trim($r[2] ?? '');
                $email = trim($r[3] ?? '');
                $notes = trim($r[4] ?? '');
                if (!$name && !$pos && !$phone) continue;
                if (!$name || !$pos || !$phone) {
                    $errors[] = 'Row '.($i+2).': missing name/position/phone.'; $skipped++; continue;
                }
                try {
                    $rank = guess_rank($pos);
                    q('INSERT INTO contacts (company_id,full_name,position,position_rank,phone,email,notes) VALUES (?,?,?,?,?,?,?)',
                      [$company['id'],$name,$pos,$rank,$phone,$email ?: null,$notes ?: null],
                      'ississs');
                    $added++;
                } catch (mysqli_sql_exception $e) {
                    $skipped++; $errors[]='Row '.($i+2).': '.$e->getMessage();
                }
            }
            $report = compact('added','skipped','errors');
        } catch (Throwable $e) { $err = $e->getMessage(); }
    }
}

$pageTitle='Import Contacts'; $active='admin_import';
include __DIR__.'/../includes/header.php';
?>
<h1>Import Contacts</h1>

<div class="card" style="max-width:780px">
  <p>Upload a <strong>.csv</strong> or <strong>.xlsx</strong> file with columns in this order:</p>
  <ol>
    <li>Full Name <em>(required)</em></li>
    <li>Position / Title <em>(required, e.g. "Branch Manager")</em></li>
    <li>Phone <em>(required, with country code, e.g. +260971234567)</em></li>
    <li>Email <em>(optional)</em></li>
    <li>Notes <em>(optional)</em></li>
  </ol>
  <p class="muted">A header row is auto-detected and skipped. Seniority rank is auto-detected from the position text (Director, MD, Branch Manager, Manager...). You can edit the rank afterwards from the contact form.</p>

  <?php if($err): ?><div class="alert alert-error"><?= h($err) ?></div><?php endif; ?>
  <?php if($report): ?>
    <div class="alert alert-success">
      Added: <?= $report['added'] ?> &middot; Skipped: <?= $report['skipped'] ?>
    </div>
    <?php if($report['errors']): ?>
      <div class="alert alert-warn">
        <?php foreach(array_slice($report['errors'],0,30) as $e) echo h($e).'<br>'; ?>
      </div>
    <?php endif; ?>
  <?php endif; ?>

  <form method="post" enctype="multipart/form-data">
    <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
    <label>Company</label>
    <select name="company_id" required>
      <option value="">-- choose --</option>
      <?php foreach($companies as $c): ?>
        <option value="<?= (int)$c['id'] ?>"><?= h($c['code'].' - '.$c['name']) ?></option>
      <?php endforeach; ?>
    </select>
    <label>File (.csv or .xlsx)</label>
    <input type="file" name="file" accept=".csv,.xlsx,.txt" required>
    <div style="margin-top:18px;display:flex;gap:10px">
      <button class="btn btn-primary">Upload &amp; Import</button>
      <a class="btn btn-ghost" href="<?= BASE_URL ?>/admin/contacts.php">Back</a>
    </div>
  </form>
</div>

<?php include __DIR__.'/../includes/footer.php'; ?>
