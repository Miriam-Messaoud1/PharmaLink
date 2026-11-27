<?php
// Small helpers shared by the views (session, escaping, CSRF, access control)
ini_set('session.use_strict_mode', '1');
ini_set('session.cookie_httponly', '1');
ini_set('session.cookie_samesite', 'Lax');
session_start();
// expire the session after 30 minutes of inactivity
if (isset($_SESSION['last_activity']) && time() - $_SESSION['last_activity'] > 1800) { $_SESSION = []; session_destroy(); session_start(); }
$_SESSION['last_activity'] = time();
header('X-Frame-Options: DENY');
header('X-Content-Type-Options: nosniff');
header("Content-Security-Policy: default-src 'self'; style-src 'self' 'unsafe-inline'; img-src 'self' data:");

function e($v): string { return htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8'); }

function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) { $_SESSION['csrf'] = bin2hex(random_bytes(16)); }
    return $_SESSION['csrf'];
}
function csrf_field(): string { return '<input type="hidden" name="csrf" value="' . csrf_token() . '">'; }
function csrf_ok(): bool { return isset($_POST['csrf']) && hash_equals($_SESSION['csrf'] ?? '', $_POST['csrf']); }

function flash(?string $msg = null, string $type = 'ok')
{
    if ($msg !== null) { $_SESSION['flash'] = [$msg, $type]; return null; }
    $f = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return $f;
}

function redirect(string $url): void { header('Location: ' . $url); exit; }

function requireLogin(): array
{
    if (empty($_SESSION['user'])) { redirect('login.php'); }
    return $_SESSION['user'];
}
function requireAdmin(): array
{
    if (empty($_SESSION['user'])) { redirect('../front/login.php'); }
    if (($_SESSION['user']['role'] ?? '') !== 'admin') { http_response_code(403); die('Access denied: administrators only.'); }
    return $_SESSION['user'];
}
function badge(string $status): string
{
    $map = ['active' => 'green', 'approved' => 'green', 'pending' => 'amber', 'inactive' => 'red', 'suspended' => 'red'];
    return $map[$status] ?? 'teal';
}
