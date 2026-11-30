<?php
require_once __DIR__ . '/../../helpers.php';
require_once __DIR__ . '/../../Controllers/UserC.php';
require_once __DIR__ . '/../../Controllers/OrganizationC.php';

$sess = requireLogin();
if ($sess['role'] === 'admin') { redirect('../back/dashboard.php'); }
$org = (new OrganizationC())->getOrganizationById($sess['org_id']);
$team = in_array($sess['role'], ['owner', 'manager'], true) ? (new UserC())->listMembers($sess['org_id']) : [];
$flash = flash();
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
    <?php if ($flash): ?><div class="alert alert-<?= e($flash[1]) ?>"><?= e($flash[0]) ?></div><?php endif; ?>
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
    <?php if ($sess['role'] === 'owner'): ?><p><a class="btn btn-outline" href="organization_edit.php">Edit my organization</a></p><?php endif; ?>
    <?php if ($team): ?>
        <h3 class="section-title">My team</h3>
        <div class="card" style="max-width:760px">
            <table>
                <tr><th>Name</th><th>Email</th><th>Role</th><th>Account</th></tr>
                <?php foreach ($team as $t): ?>
                    <tr><td><?= e($t['full_name']) ?></td><td><?= e($t['email']) ?></td><td><?= e(ucfirst($t['role'])) ?></td>
                        <td><span class="badge badge-<?= $t['is_active'] ? 'green' : 'red' ?>"><?= $t['is_active'] ? 'active' : 'inactive' ?></span></td></tr>
                <?php endforeach; ?>
            </table>
        </div>
    <?php endif; ?>
    <?php if ($org['status'] !== 'approved'): ?>
        <div class="alert alert-err" style="margin-top:20px">Your organization is <?= e($org['status']) ?>: ordering features unlock once the central pharmacy approves it.</div>
    <?php endif; ?>
</main>
<?php require_once 'includes/footer.php'; require_once 'includes/scripts.php'; ?>
</body>
</html>
