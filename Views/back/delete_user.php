<?php
require_once __DIR__ . '/../../helpers.php';
require_once __DIR__ . '/../../Controllers/UserC.php';

requireAdmin();
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !csrf_ok()) { flash('Invalid request.', 'err'); redirect('users.php'); }
$id = (int) ($_POST['id'] ?? 0);
if ($id === (int) $_SESSION['user']['id']) { flash('You cannot delete your own account.', 'err'); redirect('users.php'); }
$userC = new UserC();
if ($msg = $userC->lastOwnerMessage($id)) { flash($msg, 'err'); redirect('users.php'); }   // business rule : keep one owner per organization
$n = $userC->deleteUser($id);
if ($n === false) { flash('This user has history (audit log, orders...) and cannot be deleted. Deactivate the account instead.', 'err'); }
else { flash($n ? 'User deleted.' : 'User not found.', $n ? 'ok' : 'err'); }
redirect('users.php');
