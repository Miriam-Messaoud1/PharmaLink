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
    $map = ['active' => 'green', 'approved' => 'green', 'pending' => 'amber', 'inactive' => 'red', 'suspended' => 'red',
            'ok' => 'green', 'expiring' => 'amber', 'expired' => 'red', 'open' => 'amber', 'resolved' => 'green'];
    return $map[$status] ?? 'teal';
}

// ---- Stock helpers (Stock B module) ----
// expiry status of a batch : expired / expiring (within 90 days) / ok
function expiryStatus(?string $date): string
{
    if (!$date) { return 'ok'; }
    $days = (int) floor((strtotime($date) - strtotime(date('Y-m-d'))) / 86400);
    if ($days < 0) { return 'expired'; }
    return $days <= 90 ? 'expiring' : 'ok';
}
// front office : only owners and managers of an approved organization may change stock
function requireStockWriter(): array
{
    $s = requireLogin();
    if ($s['role'] === 'admin') { redirect('../back/stock.php'); }
    if (!in_array($s['role'], ['owner', 'manager'], true)) { http_response_code(403); die('Access denied: only owners and managers can change stock.'); }
    require_once __DIR__ . '/Controllers/StockC.php';
    if (!(new StockC())->orgApproved($s['org_id'])) { flash('Your organization must be approved before you can change stock.', 'err'); redirect('stock.php'); }
    return $s;
}

// front office : any member of an APPROVED organization may file and edit its open shortage reports
function requireShortageWriter(): array
{
    $s = requireLogin();
    if ($s['role'] === 'admin') { redirect('../back/shortages.php'); }
    require_once __DIR__ . '/Controllers/StockC.php';
    if (!(new StockC())->orgApproved($s['org_id'])) { flash('Your organization must be approved before you can report a shortage.', 'err'); redirect('shortages.php'); }
    return $s;
}
