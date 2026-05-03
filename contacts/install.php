<?php
require_once __DIR__ . '/includes/config.php';

$out = [];
$err = null;

try {
    // Connect WITHOUT db, then create it (when local). On shared hosting the DB exists already.
    $mysqli = @new mysqli(DB_HOST, DB_USER, DB_PASS);
    if ($mysqli->connect_errno) throw new RuntimeException('Connect: '.$mysqli->connect_error);
    $mysqli->set_charset('utf8mb4');

    // Try to create DB; ignore if forbidden (shared hosting).
    @$mysqli->query("CREATE DATABASE IF NOT EXISTS `".DB_NAME."` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    if (!$mysqli->select_db(DB_NAME)) {
        throw new RuntimeException('Cannot select database `'.DB_NAME.'`. Create it in cPanel and grant the user access.');
    }
    $out[] = 'Connected to database: '.DB_NAME;

    $sql = file_get_contents(__DIR__ . '/sql/schema.sql');
    if (!$sql) throw new RuntimeException('Missing sql/schema.sql');

    if (!$mysqli->multi_query($sql)) throw new RuntimeException('Schema: '.$mysqli->error);
    do { /* drain */ if ($r = $mysqli->store_result()) $r->free(); } while ($mysqli->more_results() && $mysqli->next_result());
    $out[] = 'Schema applied.';

    // Default super admin: admin / admin@123 (rewrite hash every run so this is the source of truth)
    $hash = password_hash('admin@123', PASSWORD_DEFAULT);
    $stmt = $mysqli->prepare("INSERT INTO contact_admins (username,password_hash,full_name,is_super) VALUES ('admin',?,?,1)
                              ON DUPLICATE KEY UPDATE password_hash=VALUES(password_hash), is_super=1");
    $name = 'Super Admin';
    $stmt->bind_param('ss', $hash, $name);
    $stmt->execute();
    $out[] = 'Default super-admin set: <strong>admin</strong> / <strong>admin@123</strong> (change this immediately).';

} catch (Throwable $e) {
    $err = $e->getMessage();
}
?><!doctype html>
<html><head><meta charset="utf-8"><title>Contacts Install</title>
<link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css"></head>
<body><div class="container">
<div class="card">
  <h1>ZDG Contacts &mdash; Installer</h1>
  <?php if ($err): ?>
    <div class="alert alert-error"><?= htmlspecialchars($err) ?></div>
  <?php else: ?>
    <div class="alert alert-success">Installation completed.</div>
  <?php endif; ?>
  <ul><?php foreach ($out as $line) echo '<li>'.$line.'</li>'; ?></ul>
  <p>
    <a class="btn btn-primary" href="<?= BASE_URL ?>/">Open public directory</a>
    <a class="btn btn-ghost" href="<?= BASE_URL ?>/login.php">Admin login</a>
  </p>
  <p class="muted">After install, please <strong>delete or rename install.php</strong> on production.</p>
</div></div></body></html>
