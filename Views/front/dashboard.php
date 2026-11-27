<?php
require_once __DIR__ . '/../../helpers.php';
require_once __DIR__ . '/../../Controllers/UserC.php';
require_once __DIR__ . '/../../Controllers/OrganizationC.php';

$sess = requireLogin();
if ($sess['role'] === 'admin') { redirect('../back/dashboard.php'); }
$org = (new OrganizationC())->getOrganizationById($sess['org_id']);
if (!$org) { redirect('logout.php'); }
$pageTitle = 'My space - PharmaLink'; $currentPage = 'dashboard';
?>
<!DOCTYPE html>
<html lang="en">
<head><?php require_once 'includes/head.php'; ?></head>
<body>
<?php require_once 'includes/spinner.php'; require_once 'includes/navbar.php'; ?>
<main class="container">
    <h1 class="section-title">Welcome, <?= e($sess['full_name']) ?></h1>
    <p><span class="badge badge-teal"><?= e(ucfirst($sess['role'])) ?></span>
       <span class="badge badge-<?= badge($org['status']) ?>"><?= e($org['status']) ?></span></p>
    <div class="card" style="max-width:640px">
        <table>
            <tr><th>Organization</th><td><?= e($org['name']) ?></td></tr>
            <tr><th>Type</th><td><?= e($org['type']) ?></td></tr>
            <tr><th>Licence</th><td><?= e($org['licence_number']) ?></td></tr>
            <tr><th>City</th><td><?= e($org['city']) ?></td></tr>
            <tr><th>Registered</th><td><?= e(substr($org['created_at'], 0, 10)) ?></td></tr>
        </table>
    </div>
    <?php if ($org['status'] !== 'approved'): ?>
        <div class="alert alert-err" style="margin-top:20px">Your organization is <?= e($org['status']) ?>: ordering features unlock once the central pharmacy approves it.</div>
    <?php endif; ?>
</main>
<?php require_once 'includes/footer.php'; require_once 'includes/scripts.php'; ?>
</body>
</html>
