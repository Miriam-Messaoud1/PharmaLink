<?php
// entry point : send each visitor to his space (front login, or back office for administrators)
require_once __DIR__ . '/helpers.php';
if (!empty($_SESSION['user'])) { header('Location: Views/' . ($_SESSION['user']['role'] === 'admin' ? 'back/dashboard.php' : 'front/dashboard.php')); exit; }
header('Location: Views/front/login.php');
exit;
