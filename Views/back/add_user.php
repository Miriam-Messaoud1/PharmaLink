<?php
require_once __DIR__ . '/../../helpers.php';
require_once __DIR__ . '/../../Controllers/UserC.php';
require_once __DIR__ . '/../../Controllers/OrganizationC.php';

requireAdmin();
$userC = new UserC();
$orgs  = (new OrganizationC())->listOrganizations();
$errors = [];
$d = $_SERVER['REQUEST_METHOD'] === 'POST' ? $_POST : ['is_active' => 1, 'role' => 'staff', 'membership_status' => 'active'];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_ok()) { $errors[] = 'Session expired, please try again.'; }
    else {
        $errors = $userC->validate($_POST, true);
        if (!in_array($_POST['membership_status'] ?? '', ['pending', 'active', 'suspended'], true)) { $errors[] = 'Unknown membership status.'; }
        if (!$errors) {
            $user = new User(null, trim($_POST['full_name']), trim($_POST['email']), password_hash($_POST['password'], PASSWORD_DEFAULT),
                             trim($_POST['phone'] ?? '') ?: null, isset($_POST['is_active']) ? 1 : 0);
            $mem = !empty($_POST['organization_id'])
                ? new Membership(null, null, (int) $_POST['organization_id'], $_POST['role'], $_POST['membership_status']) : null;
            $userC->addUser($user, $mem);
            flash('User added.');
            redirect('users.php');
        }
    }
}
$passwordHint = '(8+ chars, letters and digits)';
$title = 'Add user - PharmaLink Admin'; $currentPage = 'add';
require_once 'includes/head.php';
require_once 'includes/sidebar.php';
?>
    <main class="main-wrapper">
        <?php require_once 'includes/header.php'; ?>
        <div class="title-wrapper"><h2>Add a user</h2></div>
        <?php if ($errors): ?><div class="alert alert-err"><?php foreach ($errors as $m): ?><div><?= e($m) ?></div><?php endforeach; ?></div><?php endif; ?>
        <form method="post" action="add_user.php" class="card form-card" data-validate novalidate>
            <div class="alert alert-err js-errors" style="display:none"></div>
            <?= csrf_field() ?>
            <?php require 'user_form.inc.php'; ?>
            <button type="submit" class="btn btn-orange">Save</button>
            <a href="users.php" class="btn btn-outline">Cancel</a>
        </form>
<?php require_once 'includes/footer.php'; ?>
