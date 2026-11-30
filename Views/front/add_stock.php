<?php
require_once __DIR__ . '/../../helpers.php';
require_once __DIR__ . '/../../Controllers/StockC.php';

$sess = requireStockWriter();
$stockC = new StockC();
$warehouses = $stockC->listWarehouses($sess['org_id']);
$batches = $stockC->listOpenBatches();
$errors = [];
$d = $_SERVER['REQUEST_METHOD'] === 'POST' ? $_POST : ['quantity' => '0'];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_ok()) { $errors[] = 'Session expired, please try again.'; }
    else {
        $errors = $stockC->validate($_POST, (int) $sess['org_id']);
        if (!$errors) {
            $wh = ($_POST['warehouse_id'] ?? '') === '' ? null : (int) $_POST['warehouse_id'];
            $r = $stockC->addStock(new Stock(null, $sess['org_id'], $wh, (int) $_POST['batch_id'], (int) $_POST['quantity']), $sess['membership_id']);
            if ($r['ok']) { flash('Stock added.'); redirect('stock.php'); }
            $errors[] = $r['error'];
        }
    }
}
$isEdit = false; $lockedOrgName = $sess['org_name'];
$pageTitle = 'Add stock - PharmaLink'; $currentPage = 'stock';
?>
<!DOCTYPE html>
<html lang="en">
<head><?php require_once 'includes/head.php'; ?></head>
<body>
<?php require_once 'includes/spinner.php'; require_once 'includes/navbar.php'; ?>
<main class="container">
    <h1 class="section-title">Add stock</h1>
    <?php if ($errors): ?><div class="alert alert-err"><?php foreach ($errors as $m): ?><div><?= e($m) ?></div><?php endforeach; ?></div><?php endif; ?>
    <p class="muted">The batch is not in the list? <a href="add_batch.php">Register it first</a>.</p>
    <form method="post" action="add_stock.php" class="card" style="max-width:640px" data-validate novalidate>
        <div class="alert alert-err js-errors" style="display:none"></div>
        <?= csrf_field() ?>
        <?php require __DIR__ . '/../shared/stock_fields.inc.php'; ?>
        <button type="submit" class="btn btn-teal">Save</button>
        <a href="stock.php" class="btn btn-outline">Cancel</a>
    </form>
</main>
<?php require_once 'includes/footer.php'; require_once 'includes/scripts.php'; ?>
</body>
</html>
