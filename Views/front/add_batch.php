<?php
require_once __DIR__ . '/../../helpers.php';
require_once __DIR__ . '/../../Controllers/BatchC.php';

$sess = requireStockWriter();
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
            flash('Batch registered. You can now add stock for it.');
            redirect('add_stock.php');
        }
    }
}
$isEdit = false;
$pageTitle = 'Register a batch - PharmaLink'; $currentPage = 'batches';
?>
<!DOCTYPE html>
<html lang="en">
<head><?php require_once 'includes/head.php'; ?></head>
<body>
<?php require_once 'includes/spinner.php'; require_once 'includes/navbar.php'; ?>
<main class="container">
    <h1 class="section-title">Register a batch</h1>
    <?php if ($errors): ?><div class="alert alert-err"><?php foreach ($errors as $m): ?><div><?= e($m) ?></div><?php endforeach; ?></div><?php endif; ?>
    <form method="post" action="add_batch.php" class="card" style="max-width:640px" data-validate novalidate>
        <div class="alert alert-err js-errors" style="display:none"></div>
        <?= csrf_field() ?>
        <?php require __DIR__ . '/../shared/batch_fields.inc.php'; ?>
        <button type="submit" class="btn btn-teal">Save</button>
        <a href="batches.php" class="btn btn-outline">Cancel</a>
    </form>
</main>
<?php require_once 'includes/footer.php'; require_once 'includes/scripts.php'; ?>
</body>
</html>
