<?php
require_once __DIR__ . '/../../helpers.php';
require_once __DIR__ . '/../../Controllers/BatchC.php';

$sess = requireAdmin();
$batchC = new BatchC();
$products = $batchC->listProducts();
$errors = [];
$d = $_SERVER['REQUEST_METHOD'] === 'POST' ? $_POST : [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_ok()) { $errors[] = 'Session expired, please try again.'; }
    else {
        $errors = $batchC->validate($_POST);
        if (!$errors) {
            $batchC->addBatch(new Batch(null, (int) $_POST['product_id'], trim($_POST['batch_number']), $_POST['manufacture_date'], $_POST['expiry_date']), $sess['membership_id']);
            flash('Batch added.');
            redirect('batches.php');
        }
    }
}
$isEdit = false;
$title = 'Add batch - PharmaLink Admin'; $currentPage = 'batches';
require_once 'includes/head.php';
require_once 'includes/sidebar.php';
?>
    <main class="main-wrapper">
        <?php require_once 'includes/header.php'; ?>
        <div class="title-wrapper"><h2>Add a batch</h2></div>
        <?php if ($errors): ?><div class="alert alert-err"><?php foreach ($errors as $m): ?><div><?= e($m) ?></div><?php endforeach; ?></div><?php endif; ?>
        <form method="post" action="add_batch.php" class="card form-card" data-validate novalidate>
            <div class="alert alert-err js-errors" style="display:none"></div>
            <?= csrf_field() ?>
            <?php require __DIR__ . '/../shared/batch_fields.inc.php'; ?>
            <button type="submit" class="btn btn-orange">Save</button>
            <a href="batches.php" class="btn btn-outline">Cancel</a>
        </form>
<?php require_once 'includes/footer.php'; ?>
