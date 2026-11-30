<?php
require_once __DIR__ . '/../../helpers.php';
require_once __DIR__ . '/../../Controllers/StockC.php';

$sess = requireStockWriter();
$stockC = new StockC();
$id  = (int) ($_GET['id'] ?? $_POST['id'] ?? 0);
$row = $stockC->getStockById($id, $sess['org_id']);                 // only a row of MY organization
if (!$row) { flash('Stock row not found.', 'err'); redirect('stock.php'); }
$warehouses = $stockC->listWarehouses($sess['org_id']);
$errors = [];
$d = $_SERVER['REQUEST_METHOD'] === 'POST' ? $_POST : ['warehouse_id' => $row['warehouse_id'], 'quantity' => $row['quantity']];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_ok()) { $errors[] = 'Session expired, please try again.'; }
    else {
        $errors = $stockC->validate($_POST, (int) $sess['org_id'], $id, false);
        if (!$errors) {
            $wh = ($_POST['warehouse_id'] ?? '') === '' ? null : (int) $_POST['warehouse_id'];
            $r = $stockC->updateStock(new Stock($id, $sess['org_id'], $wh, $row['batch_id'], (int) $_POST['quantity']), $sess['membership_id'], $sess['org_id']);
            if ($r['ok']) { flash('Stock updated.'); redirect('stock.php'); }
            $errors[] = $r['error'];
        }
    }
}
$isEdit = true; $lockedOrgName = $sess['org_name'];
$batchLabel = $row['product'] . ' - ' . $row['batch_number'] . ' (exp. ' . $row['expiry_date'] . ')';
$pageTitle = 'Edit stock - PharmaLink'; $currentPage = 'stock';
?>
<!DOCTYPE html>
<html lang="en">
<head><?php require_once 'includes/head.php'; ?></head>
<body>
<?php require_once 'includes/spinner.php'; require_once 'includes/navbar.php'; ?>
<main class="container">
    <h1 class="section-title">Edit stock #<?= $id ?></h1>
    <?php if ($errors): ?><div class="alert alert-err"><?php foreach ($errors as $m): ?><div><?= e($m) ?></div><?php endforeach; ?></div><?php endif; ?>
    <form method="post" action="edit_stock.php?id=<?= $id ?>" class="card" style="max-width:640px" data-validate novalidate>
        <div class="alert alert-err js-errors" style="display:none"></div>
        <?= csrf_field() ?><input type="hidden" name="id" value="<?= $id ?>">
        <?php require __DIR__ . '/../shared/stock_fields.inc.php'; ?>
        <button type="submit" class="btn btn-teal">Update</button>
        <a href="stock.php" class="btn btn-outline">Cancel</a>
    </form>
</main>
<?php require_once 'includes/footer.php'; require_once 'includes/scripts.php'; ?>
</body>
</html>
