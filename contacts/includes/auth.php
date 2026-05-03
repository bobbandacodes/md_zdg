<?php
if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/db.php';

function current_admin(): ?array {
    if (empty($_SESSION['c_admin_id'])) return null;
    return fetch_one(q('SELECT * FROM contact_admins WHERE id=?', [$_SESSION['c_admin_id']], 'i'));
}

function require_admin(): array {
    $a = current_admin();
    if (!$a) { header('Location: ' . BASE_URL . '/login.php'); exit; }
    return $a;
}

function require_super(): array {
    $a = require_admin();
    if (!$a['is_super']) { http_response_code(403); die('Super-admin only.'); }
    return $a;
}

function csrf_token(): string {
    if (empty($_SESSION['c_csrf'])) $_SESSION['c_csrf'] = bin2hex(random_bytes(16));
    return $_SESSION['c_csrf'];
}

function csrf_check(): void {
    if (($_POST['csrf'] ?? '') !== ($_SESSION['c_csrf'] ?? '')) {
        http_response_code(400); die('Invalid CSRF token.');
    }
}

function flash(string $key, ?string $msg = null): ?string {
    if ($msg !== null) { $_SESSION['c_flash'][$key] = $msg; return null; }
    $m = $_SESSION['c_flash'][$key] ?? null;
    unset($_SESSION['c_flash'][$key]);
    return $m;
}

function h($s): string { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }

/**
 * Standard rank lookup: Director > MD > Branch Manager > Manager > others.
 */
function rank_options(): array {
    return [
        10 => 'Director',
        15 => 'Executive Director',
        20 => 'Managing Director',
        25 => 'General Manager',
        30 => 'Branch Manager',
        40 => 'Manager',
        50 => 'Supervisor',
        60 => 'Officer',
        70 => 'Staff',
        99 => 'Other',
    ];
}

/** Best-guess a rank from a free-text position string (used by the importer). */
function guess_rank(string $position): int {
    $p = strtolower($position);
    if (str_contains($p, 'managing director') || preg_match('/\bmd\b/', $p)) return 20;
    if (str_contains($p, 'executive director')) return 15;
    if (str_contains($p, 'director')) return 10;
    if (str_contains($p, 'general manager') || preg_match('/\bgm\b/', $p)) return 25;
    if (str_contains($p, 'branch manager')) return 30;
    if (str_contains($p, 'manager')) return 40;
    if (str_contains($p, 'supervisor')) return 50;
    if (str_contains($p, 'officer')) return 60;
    if (str_contains($p, 'staff') || str_contains($p, 'assistant') || str_contains($p, 'clerk')) return 70;
    return 99;
}

/** Strip non-digits except leading +; used so tel: and wa.me work nicely. */
function clean_phone(string $p): string {
    $p = trim($p);
    $plus = str_starts_with($p, '+') ? '+' : '';
    return $plus . preg_replace('/\D+/', '', $p);
}

/** WhatsApp wants a digits-only number (no plus, no spaces). */
function wa_phone(string $p): string {
    return preg_replace('/\D+/', '', $p);
}
