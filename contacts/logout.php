<?php
require_once __DIR__ . '/includes/auth.php';
unset($_SESSION['c_admin_id']);
header('Location: '.BASE_URL.'/');
