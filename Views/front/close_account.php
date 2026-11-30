<?php
require_once __DIR__ . '/../../helpers.php';
require_once __DIR__ . '/../../Controllers/UserC.php';

$sess = requireLogin();
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !csrf_ok()) { flash('Invalid request.', 'err'); redirect('profile.php'); }
$userC = new UserC();
$row = $userC->getUserById($sess['id']);
if (!$row || !password_verify($_POST['password'] ?? '', $row['password_hash'])) { flash('Wrong password.', 'err'); redirect('profile.php'); }
if ($msg = $userC->lastOwnerMessage($sess['id'])) { flash($msg, 'err'); redirect('profile.php'); }   // business rule : keep one owner
$userC->setActive($sess['id'], 0);
$_SESSION = [];
session_regenerate_id(true);
flash('Your account has been deactivated.');
redirect('login.php');
