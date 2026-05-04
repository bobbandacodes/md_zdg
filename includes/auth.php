<?php
if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/db.php';

function current_employee(): ?array {
    if (empty($_SESSION['emp_id'])) return null;
    $row = fetch_one(q('SELECT e.*, c.code AS company_code, c.name AS company_name
                        FROM employees e JOIN companies c ON c.id=e.company_id
                        WHERE e.id=?', [$_SESSION['emp_id']], 'i'));
    return $row;
}

function current_admin(): ?array {
    if (empty($_SESSION['admin_id'])) return null;
    return fetch_one(q('SELECT * FROM admins WHERE id=?', [$_SESSION['admin_id']], 'i'));
}

function require_employee(): array {
    $e = current_employee();
    if (!$e) { header('Location: ' . BASE_URL . '/login.php'); exit; }
    return $e;
}

function require_admin(array $allowedRoles = ['HR','HR_OFFICER','AUDITOR','READONLY']): array {
    $a = current_admin();
    if (!$a) { header('Location: ' . BASE_URL . '/hr/login.php'); exit; }
    if (!in_array($a['role'], $allowedRoles, true)) {
        http_response_code(403);
        die('Access denied for your role.');
    }
    return $a;
}

function can_decide(array $admin): bool {
    return in_array($admin['role'], ['HR','HR_OFFICER'], true);
}

function can_write(array $admin): bool {
    return in_array($admin['role'], ['HR','HR_OFFICER'], true);
}

function csrf_token(): string {
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(16));
    return $_SESSION['csrf'];
}

function csrf_check(): void {
    if (($_POST['csrf'] ?? '') !== ($_SESSION['csrf'] ?? '')) {
        http_response_code(400); die('Invalid CSRF token.');
    }
}

function flash(string $key, ?string $msg = null): ?string {
    if ($msg !== null) { $_SESSION['flash'][$key] = $msg; return null; }
    $m = $_SESSION['flash'][$key] ?? null;
    unset($_SESSION['flash'][$key]);
    return $m;
}

function h($s): string { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }

// Normalize a Zambian phone number to international digits-only (e.g. 260977123456)
function normalize_phone(string $raw): string {
    $d = preg_replace('/\D+/', '', $raw);
    if ($d === '') return '';
    if (str_starts_with($d, '00')) $d = substr($d, 2);   // 0026... -> 26...
    if (str_starts_with($d, '0'))  $d = '260' . substr($d, 1); // 0977... -> 260977...
    return $d;
}
function wa_link(string $raw): string { return 'https://wa.me/' . normalize_phone($raw); }
function tel_link(string $raw): string { return 'tel:+' . normalize_phone($raw); }
