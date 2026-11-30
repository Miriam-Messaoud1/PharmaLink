<?php
require_once __DIR__ . '/../../helpers.php';
require_once __DIR__ . '/../../Controllers/UserC.php';
require_once __DIR__ . '/../../Controllers/OrganizationC.php';

requireAdmin();
$userC = new UserC();
$id  = (int) ($_GET['id'] ?? $_POST['id'] ?? 0);
$row = $userC->getUserById($id);
if (!$row) { flash('User not found.', 'err'); redirect('users.php'); }
$orgs = (new OrganizationC())->listOrganizations();
$mem  = $userC->getMembershipForUser($id);
$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $d = $_POST;
    if (!csrf_ok()) { $errors[] = 'Session expired, please try again.'; }
    else {
        $errors = $userC->validate($_POST, false, $id);
        if (!in_array($_POST['membership_status'] ?? '', ['pending', 'active', 'suspended'], true)) { $errors[] = 'Unknown membership status.'; }
        if ($id === (int) $_SESSION['user']['id'] && !isset($_POST['is_active'])) { $errors[] = 'You cannot deactivate your own account.'; }
        if (!$errors && ($msg = $userC->roleChangeMessage($id, (int) ($_POST['organization_id'] ?? 0), $_POST['role'], $_POST['membership_status'], isset($_POST['is_active'])))) { $errors[] = $msg; }
        if (!$errors) {
            $user = new User($id, trim($_POST['full_name']), trim($_POST['email']),
                             ($_POST['password'] ?? '') !== '' ? password_hash($_POST['password'], PASSWORD_DEFAULT) : null,
                             trim($_POST['phone'] ?? '') ?: null, isset($_POST['is_active']) ? 1 : 0);
            $m = new Membership(null, $id, !empty($_POST['organization_id']) ? (int) $_POST['organization_id'] : null, $_POST['role'], $_POST['membership_status']);
            if ($userC->updateUser($user, $m)) { flash('User updated.'); redirect('users.php'); }
            $errors[] = 'Could not save: this membership already exists or is referenced by other records.';
        }
    }
} else {
    $d = ['full_name' => $row['full_name'], 'email' => $row['email'], 'phone' => $row['phone'], 'is_active' => $row['is_active'],
          'organization_id' => '', 'role' => 'staff', 'membership_status' => 'active'];
    if ($mem) {
        foreach ($orgs as $o) { if ($o['name'] === $mem['organization']) { $d['organization_id'] = $o['id']; } }
        $d['role'] = $mem['role']; $d['membership_status'] = $mem['status'];
    }
}
$passwordHint = '(leave empty to keep it)';
$title = 'Edit user - PharmaLink Admin'; $currentPage = 'users';
require_once 'includes/head.php';
require_once 'includes/sidebar.php';
?>
    <main class="main-wrapper">
        <?php require_once 'includes/header.php'; ?>
        <div class="title-wrapper"><h2>Edit user #<?= $id ?></h2></div>
        <?php if ($errors): ?><div class="alert alert-err"><?php foreach ($errors as $m): ?><div><?= e($m) ?></div><?php endforeach; ?></div><?php endif; ?>
        <form method="post" action="edit_user.php?id=<?= $id ?>" class="card form-card" data-validate novalidate>
            <div class="alert alert-err js-errors" style="display:none"></div>
            <?= csrf_field() ?><input type="hidden" name="id" value="<?= $id ?>">
            <?php require 'user_form.inc.php'; ?>
            <button type="submit" class="btn btn-orange">Update</button>
            <a href="users.php" class="btn btn-outline">Cancel</a>
        </form>
<?php require_once 'includes/footer.php'; ?>
