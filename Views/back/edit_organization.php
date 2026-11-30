<?php
require_once __DIR__ . '/../../helpers.php';
require_once __DIR__ . '/../../Controllers/OrganizationC.php';

$sess = requireAdmin();
$orgC = new OrganizationC();
$id  = (int) ($_GET['id'] ?? $_POST['id'] ?? 0);
$row = $orgC->getOrganizationById($id);
if (!$row) { flash('Organization not found.', 'err'); redirect('organizations.php'); }
if ($row['type'] === 'central') { flash('The central pharmacy cannot be edited.', 'err'); redirect('organizations.php'); }
$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $d = $_POST;
    if (!csrf_ok()) { $errors[] = 'Session expired, please try again.'; }
    else {
        $errors = $orgC->validate($_POST, $id);
        if (!$errors) {
            $o = new Organization($id, trim($_POST['org_name']), $_POST['org_type'], trim($_POST['licence_number']),
                                  trim($_POST['city'] ?? '') ?: null, $_POST['status']);
            $orgC->updateOrganization($o, $sess['membership_id']);
            flash('Organization updated.');
            redirect('organizations.php');
        }
    }
} else {
    $d = ['org_name' => $row['name'], 'org_type' => $row['type'], 'licence_number' => $row['licence_number'], 'city' => $row['city'], 'status' => $row['status']];
}
$title = 'Edit organization - PharmaLink Admin'; $currentPage = 'organizations';
require_once 'includes/head.php';
require_once 'includes/sidebar.php';
?>
    <main class="main-wrapper">
        <?php require_once 'includes/header.php'; ?>
        <div class="title-wrapper"><h2>Edit organization #<?= $id ?></h2></div>
        <?php if ($errors): ?><div class="alert alert-err"><?php foreach ($errors as $m): ?><div><?= e($m) ?></div><?php endforeach; ?></div><?php endif; ?>
        <form method="post" action="edit_organization.php?id=<?= $id ?>" class="card form-card" data-validate novalidate>
            <div class="alert alert-err js-errors" style="display:none"></div>
            <?= csrf_field() ?><input type="hidden" name="id" value="<?= $id ?>">
            <?php require 'org_form.inc.php'; ?>
            <button type="submit" class="btn btn-orange">Update</button>
            <a href="organizations.php" class="btn btn-outline">Cancel</a>
        </form>
<?php require_once 'includes/footer.php'; ?>
