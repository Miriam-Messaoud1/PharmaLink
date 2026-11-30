<?php
require_once __DIR__ . '/../../helpers.php';
require_once __DIR__ . '/../../Controllers/StockC.php';

$sess = requireAdmin();
$stockC = new StockC();
$id  = (int) ($_GET['id'] ?? $_POST['id'] ?? 0);
$row = $stockC->getStockById($id);
if (!$row) { flash('Stock row not found.', 'err'); redirect('stock.php'); }
$warehouses = $stockC->listWarehouses($row['organization_id']);
$errors = [];
$d = $_SERVER['REQUEST_METHOD'] === 'POST' ? $_POST : ['warehouse_id' => $row['warehouse_id'], 'quantity' => $row['quantity']];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_ok()) { $errors[] = 'Session expired, please try again.'; }
    else {
        $errors = $stockC->validate($_POST, (int) $row['organization_id'], $id, false);
        if (!$errors) {
            $wh = ($_POST['warehouse_id'] ?? '') === '' ? null : (int) $_POST['warehouse_id'];
            $r = $stockC->updateStock(new Stock($id, $row['organization_id'], $wh, $row['batch_id'], (int) $_POST['quantity']), $sess['membership_id']);
            if ($r['ok']) { flash('Stock updated.'); redirect('stock.php'); }
            $errors[] = $r['error'];
        }
    }
}
$isEdit = true; $lockedOrgName = $row['organization'];
$batchLabel = $row['product'] . ' - ' . $row['batch_number'] . ' (exp. ' . $row['expiry_date'] . ')';
$title = 'Edit stock - PharmaLink Admin'; $currentPage = 'stock';
require_once 'includes/head.php';
require_once 'includes/sidebar.php';
?>
    <main class="main-wrapper">
        <?php require_once 'includes/header.php'; ?>
        <div class="title-wrapper"><h2>Edit stock #<?= $id ?></h2></div>
        <?php if ($errors): ?><div class="alert alert-err"><?php foreach ($errors as $m): ?><div><?= e($m) ?></div><?php endforeach; ?></div><?php endif; ?>
        <form method="post" action="edit_stock.php?id=<?= $id ?>" class="card form-card" data-validate novalidate>
            <div class="alert alert-err js-errors" style="display:none"></div>
            <?= csrf_field() ?><input type="hidden" name="id" value="<?= $id ?>">
            <?php require __DIR__ . '/../shared/stock_fields.inc.php'; ?>
            <button type="submit" class="btn btn-orange">Update</button>
            <a href="stock.php" class="btn btn-outline">Cancel</a>
        </form>
<?php require_once 'includes/footer.php'; ?>
