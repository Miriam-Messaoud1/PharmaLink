<?php
require_once __DIR__ . '/../../helpers.php';
require_once __DIR__ . '/../../Controllers/ShortageC.php';
require_once __DIR__ . '/../../Controllers/OrganizationC.php';

$sess = requireAdmin();
$shortC = new ShortageC();
$products = $shortC->listProducts();
$orgs = (new OrganizationC())->listAll();
$errors = [];
$d = $_SERVER['REQUEST_METHOD'] === 'POST' ? $_POST : [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_ok()) { $errors[] = 'Session expired, please try again.'; }
    else {
        $orgId = (int) ($_POST['organization_id'] ?? 0);
        $okOrg = false; foreach ($orgs as $o) { if ((int) $o['id'] === $orgId) { $okOrg = true; } }
        if (!$okOrg) { $errors[] = 'Choose a valid organization.'; }
        $errors = array_merge($errors, $shortC->validate($_POST, $okOrg ? $orgId : 0));
        if (!$errors) {
            $qty = trim($_POST['quantity_needed'] ?? '');
            $note = trim($_POST['note'] ?? '');
            $s = new Shortage(null, (int) $_POST['product_id'], $orgId, $sess['membership_id'], $qty === '' ? null : (int) $qty, $note === '' ? null : $note);
            $shortC->addReport($s, $sess['membership_id']);
            flash('Shortage report created.'); redirect('shortages.php');
        }
    }
}
$isEdit = false;
$title = 'Add shortage report - PharmaLink Admin'; $currentPage = 'shortages';
require_once 'includes/head.php';
require_once 'includes/sidebar.php';
?>
    <main class="main-wrapper">
        <?php require_once 'includes/header.php'; ?>
        <div class="title-wrapper"><h2>Add shortage report</h2></div>
        <?php if ($errors): ?><div class="alert alert-err"><?php foreach ($errors as $m): ?><div><?= e($m) ?></div><?php endforeach; ?></div><?php endif; ?>
        <form method="post" action="add_shortage.php" class="card" style="max-width:640px" data-validate novalidate>
            <div class="alert alert-err js-errors" style="display:none"></div>
            <?= csrf_field() ?>
            <?php require __DIR__ . '/../shared/shortage_fields.inc.php'; ?>
            <button type="submit" class="btn btn-orange">Save</button>
            <a href="shortages.php" class="btn btn-outline">Cancel</a>
        </form>
<?php require_once 'includes/footer.php'; ?>
