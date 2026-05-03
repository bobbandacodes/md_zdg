<?php
require_once __DIR__ . '/../includes/auth.php';
$adm = require_admin(['HR','HR_OFFICER']);
$companies = fetch_all_assoc(q('SELECT * FROM companies ORDER BY id'));

/**
 * Parse rows from an uploaded file.
 * Returns array of rows (each row = numeric-indexed values).
 */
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
    if ($ext === 'xlsx') {
        return parse_xlsx($tmp);
    }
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
    $company = $cid ? fetch_one(q('SELECT * FROM companies WHERE id=?',[$cid],'i')) : null;
    if (!$company) $err='Choose a company.';
    elseif (empty($_FILES['file']['tmp_name'])) $err='Choose a file.';
    else {
        try {
            $rows = parse_rows($_FILES['file']['tmp_name'], $_FILES['file']['name']);
            // Detect header
            if ($rows && stripos(implode('|',$rows[0]), 'name') !== false) array_shift($rows);
            $added=0; $skipped=0; $errors=[];
            foreach ($rows as $i => $r) {
                $name = trim($r[0] ?? '');
                $nrc  = trim($r[1] ?? '');
                $eno  = strtoupper(trim($r[2] ?? ''));
                if (!$name && !$nrc && !$eno) continue;
                if (!$name || !$nrc || !$eno) { $errors[]='Row '.($i+2).': missing fields.'; $skipped++; continue; }
                try {
                    q('INSERT INTO employees (company_id,full_name,nrc,employee_no) VALUES (?,?,?,?)',
                        [$company['id'],$name,$nrc,$eno],'isss');
                    $added++;
                } catch (mysqli_sql_exception $e) {
                    $skipped++; $errors[]='Row '.($i+2).': '.$e->getMessage();
                }
            }
            $report = compact('added','skipped','errors');
        } catch (Throwable $e) { $err = $e->getMessage(); }
    }
}

$pageTitle='Import Employees'; $active='hr_emp';
include __DIR__.'/../includes/header.php';
?>
<h1>Import Employees</h1>
<div style="margin-bottom:20px">
  <a class="btn btn-ghost" href="<?= BASE_URL ?>/hr/employees.php">← Back to Employees</a>
</div>
<div class="card" style="max-width:720px">
  <p>Upload a <strong>.csv</strong> or <strong>.xlsx</strong> file with three columns in this order:</p>
  <ol>
    <li>Full Name</li>
    <li>NRC</li>
    <li>Employee Number (e.g. ZDG001)</li>
  </ol>
  <p class="muted">A header row is auto-detected and skipped. Duplicates by NRC or Employee Number are skipped.</p>

  <?php if($err): ?><div class="alert alert-error"><?= h($err) ?></div><?php endif; ?>
  <?php if($report): ?>
    <div class="alert alert-success">
      Added: <?= $report['added'] ?> &middot; Skipped: <?= $report['skipped'] ?>
    </div>
    <?php if($report['errors']): ?>
      <div class="alert alert-warn">
        <?php foreach(array_slice($report['errors'],0,20) as $e) echo h($e).'<br>'; ?>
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
      <a class="btn btn-ghost" href="<?= BASE_URL ?>/hr/employees.php">Back</a>
    </div>
  </form>
</div>
<?php include __DIR__.'/../includes/footer.php'; ?>
