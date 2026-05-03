<?php
require_once __DIR__ . '/includes/config.php';

mysqli_report(MYSQLI_REPORT_OFF); // we'll handle errors manually

// Connect straight to the configured database (it must already exist on shared hosting)
$mysqli = @new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
if ($mysqli->connect_errno) {
    die('<h2>Cannot connect to MySQL</h2><p>'
        . htmlspecialchars($mysqli->connect_error)
        . '</p><p>Check that the database <b>' . DB_NAME . '</b> exists and the user <b>'
        . DB_USER . '</b> is attached with ALL PRIVILEGES.</p>');
}
$mysqli->set_charset('utf8mb4');

// Load schema, strip out CREATE DATABASE / USE lines (we are already inside the DB)
$sqlRaw = file_get_contents(__DIR__ . '/sql/schema.sql');
$sqlRaw = preg_replace('/^\s*CREATE\s+DATABASE[^;]*;\s*/im', '', $sqlRaw);
$sqlRaw = preg_replace('/^\s*USE\s+[^;]*;\s*/im', '', $sqlRaw);

// Split on semicolons that end a statement
$statements = array_filter(array_map('trim', preg_split('/;\s*[\r\n]+/', $sqlRaw)));

$ok = 0; $fail = [];
foreach ($statements as $stmt) {
    if ($stmt === '' || str_starts_with(ltrim($stmt), '--')) continue;
    if (!$mysqli->query($stmt)) {
        $fail[] = $mysqli->error . ' :: ' . substr($stmt, 0, 120);
    } else {
        $ok++;
    }
}

// Force-correct the HR password (md@zdg123) regardless of what the seed put in
$hash = password_hash('md@zdg123', PASSWORD_BCRYPT);
$stmt = $mysqli->prepare("INSERT INTO admins (username,password_hash,full_name,role)
    VALUES ('hr@zdg', ?, 'HR Administrator','HR')
    ON DUPLICATE KEY UPDATE password_hash=VALUES(password_hash), role='HR'");
$stmt->bind_param('s', $hash);
$stmt->execute();

echo '<h2>Installation complete</h2>';
echo '<p>Statements executed: <b>' . $ok . '</b></p>';
if ($fail) {
    echo '<h3>Warnings (usually safe to ignore if tables already exist):</h3><pre>';
    foreach ($fail as $f) echo htmlspecialchars($f) . "\n";
    echo '</pre>';
}
echo '<p>HR login: <b>hr@zdg</b> / <b>md@zdg123</b></p>';
echo '<p style="color:#c00"><b>Important:</b> delete this <code>install.php</code> file now from File Manager.</p>';
echo '<p><a href="' . BASE_URL . '/">Go to landing page</a> &middot; <a href="' . BASE_URL . '/hr/login.php">HR Login</a></p>';
