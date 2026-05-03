<?php
// Auto-detect environment by hostname
$host = $_SERVER['HTTP_HOST'] ?? '';
$isLocal = (
    str_contains($host, 'localhost') ||
    str_starts_with($host, '127.') ||
    str_starts_with($host, '192.168.') ||
    PHP_SAPI === 'cli'
);

if ($isLocal) {
    // ---------- LOCAL (XAMPP) ----------
    define('DB_HOST', '127.0.0.1');
    define('DB_USER', 'root');
    define('DB_PASS', '');
    define('DB_NAME', 'zdg_contacts');
    // When running under XAMPP at /md/contacts/
    define('BASE_URL', '/md/contacts');
} else {
    // ---------- PRODUCTION (HostGator) ----------
    // Use a separate DB for the contacts subdomain.
    define('DB_HOST', 'localhost');
    define('DB_USER', 'readiams_zdguser');
    define('DB_PASS', 'zdguser_123');
    define('DB_NAME', 'readiams_zdg_contacts');
    // Subdomain points at the /contacts folder, so BASE_URL is empty
    define('BASE_URL', '');
}

define('APP_NAME', 'ZDG Contacts Directory');
