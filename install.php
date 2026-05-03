<?php
require_once __DIR__ . '/includes/config.php';

$mysqli = @new mysqli(DB_HOST, DB_USER, DB_PASS);
if ($mysqli->connect_errno) die('Cannot connect to MySQL: ' . $mysqli->connect_error);

$sql = file_get_contents(__DIR__ . '/sql/schema.sql');
if (!$mysqli->multi_query($sql)) die('Schema failed: ' . $mysqli->error);
while ($mysqli->more_results() && $mysqli->next_result()) { /* drain */ }

$mysqli->select_db(DB_NAME);

// Force-correct HR password (md@zdg123)
$hash = password_hash('md@zdg123', PASSWORD_BCRYPT);
$stmt = $mysqli->prepare("INSERT INTO admins (username,password_hash,full_name,role)
    VALUES ('hr@zdg', ?, 'HR Administrator','HR')
    ON DUPLICATE KEY UPDATE password_hash=VALUES(password_hash), role='HR'");
$stmt->bind_param('s', $hash);
$stmt->execute();

echo "<h2>Installation complete</h2>";
echo "<p>Database <b>" . DB_NAME . "</b> created and seeded.</p>";
echo "<p>HR login: <b>hr@zdg</b> / <b>md@zdg123</b></p>";
echo '<p><a href="' . BASE_URL . '/">Go to landing page</a></p>';
