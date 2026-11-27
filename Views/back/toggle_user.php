<?php
require_once __DIR__ . '/../../helpers.php';
require_once __DIR__ . '/../../Controllers/UserC.php';

requireAdmin();
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !csrf_ok()) { flash('Invalid request.', 'err'); redirect('users.php'); }
$id = (int) ($_POST['id'] ?? 0);
if ($id === (int) $_SESSION['user']['id']) { flash('You cannot deactivate your own account.', 'err'); redirect('users.php'); }
(new UserC())->toggleActive($id);
flash('Account status changed.');
redirect('users.php');
