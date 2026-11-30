<?php
require_once __DIR__ . '/../../helpers.php';
require_once __DIR__ . '/../../Controllers/BatchC.php';

$sess = requireAdmin();
$batchC = new BatchC();
$id  = (int) ($_GET['id'] ?? $_POST['id'] ?? 0);
$row = $batchC->getBatchById($id);
if (!$row) { flash('Batch not found.', 'err'); redirect('batches.php'); }
$errors = [];
$d = $_SERVER['REQUEST_METHOD'] === 'POST' ? $_POST : $row;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_ok()) { $errors[] = 'Session expired, please try again.'; }
    else {
        $post = $_POST + ['product_id' => $row['product_id']];
        $post['product_id'] = $row['product_id'];                       // the product of a batch never changes
        $errors = $batchC->validate($post, $id, false);
        if (!$errors) {
            $r = $batchC->updateBatch(new Batch($id, $row['product_id'], trim($_POST['batch_number']), $_POST['manufacture_date'], $_POST['expiry_date']), $sess['membership_id']);
            if ($r === true) { flash('Batch updated.'); redirect('batches.php'); }
            $errors[] = $r;
        }
    }
}
$isEdit = true; $productLabel = $row['product'];
$title = 'Edit batch - PharmaLink Admin'; $currentPage = 'batches';
require_once 'includes/head.php';
require_once 'includes/sidebar.php';
?>
    <main class="main-wrapper">
        <?php require_once 'includes/header.php'; ?>
        <div class="title-wrapper"><h2>Edit batch #<?= $id ?></h2></div>
        <?php if ($errors): ?><div class="alert alert-err"><?php foreach ($errors as $m): ?><div><?= e($m) ?></div><?php endforeach; ?></div><?php endif; ?>
        <form method="post" action="edit_batch.php?id=<?= $id ?>" class="card form-card" data-validate novalidate>
            <div class="alert alert-err js-errors" style="display:none"></div>
            <?= csrf_field() ?><input type="hidden" name="id" value="<?= $id ?>">
            <?php require __DIR__ . '/../shared/batch_fields.inc.php'; ?>
            <button type="submit" class="btn btn-orange">Update</button>
            <a href="batches.php" class="btn btn-outline">Cancel</a>
        </form>
<?php require_once 'includes/footer.php'; ?>
