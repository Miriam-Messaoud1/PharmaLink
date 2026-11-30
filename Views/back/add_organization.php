<?php
require_once __DIR__ . '/../../helpers.php';
require_once __DIR__ . '/../../Controllers/OrganizationC.php';

$sess = requireAdmin();
$orgC = new OrganizationC();
$errors = [];
$d = $_SERVER['REQUEST_METHOD'] === 'POST' ? $_POST : ['org_type' => 'pharmacy', 'status' => 'approved'];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_ok()) { $errors[] = 'Session expired, please try again.'; }
    else {
        $errors = $orgC->validate($_POST);
        if (!$errors) {
            $o = new Organization(null, trim($_POST['org_name']), $_POST['org_type'], trim($_POST['licence_number']),
                                  trim($_POST['city'] ?? '') ?: null, $_POST['status']);
            $orgC->addOrganization($o, $sess['membership_id']);
            flash('Organization added.');
            redirect('organizations.php');
        }
    }
}
$title = 'Add organization - PharmaLink Admin'; $currentPage = 'organizations';
require_once 'includes/head.php';
require_once 'includes/sidebar.php';
?>
    <main class="main-wrapper">
        <?php require_once 'includes/header.php'; ?>
        <div class="title-wrapper"><h2>Add an organization</h2></div>
        <?php if ($errors): ?><div class="alert alert-err"><?php foreach ($errors as $m): ?><div><?= e($m) ?></div><?php endforeach; ?></div><?php endif; ?>
        <form method="post" action="add_organization.php" class="card form-card" data-validate novalidate>
            <div class="alert alert-err js-errors" style="display:none"></div>
            <?= csrf_field() ?>
            <?php require 'org_form.inc.php'; ?>
            <button type="submit" class="btn btn-orange">Save</button>
            <a href="organizations.php" class="btn btn-outline">Cancel</a>
        </form>
<?php require_once 'includes/footer.php'; ?>
