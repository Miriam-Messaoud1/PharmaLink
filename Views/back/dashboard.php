<?php
require_once __DIR__ . '/../../helpers.php';
require_once __DIR__ . '/../../Controllers/UserC.php';
require_once __DIR__ . '/../../Controllers/OrganizationC.php';

requireAdmin();
$u = (new UserC())->countUsers();
$o = (new OrganizationC())->counts();
$title = 'Dashboard - PharmaLink Admin'; $currentPage = 'dashboard';
require_once 'includes/head.php';
require_once 'includes/sidebar.php';
?>
    <main class="main-wrapper">
        <?php require_once 'includes/header.php'; ?>
        <div class="title-wrapper"><h2>Dashboard</h2></div>
        <div class="stats">
            <div class="card stat"><div class="label">Total users</div><div class="value"><?= (int) $u['total'] ?></div></div>
            <div class="card stat warn"><div class="label">Pending organizations</div><div class="value"><?= $o['pending'] ?></div></div>
            <div class="card stat"><div class="label">Local pharmacies</div><div class="value"><?= $o['pharmacies'] ?></div></div>
            <div class="card stat"><div class="label">Suppliers</div><div class="value"><?= $o['suppliers'] ?></div></div>
        </div>
        <a class="btn btn-orange" href="organizations.php?status=pending">Review pending organizations</a>
<?php require_once 'includes/footer.php'; ?>
