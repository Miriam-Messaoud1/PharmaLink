<?php
require_once __DIR__ . '/../../helpers.php';
require_once __DIR__ . '/../../Controllers/StockC.php';

$sess = requireAdmin();
$stockC = new StockC();
$id  = (int) ($_GET['id'] ?? $_POST['id'] ?? 0);
$row = $stockC->getStockById($id);
if (!$row) { flash('Stock row not found.', 'err'); redirect('stock.php'); }
$targets = array_filter($stockC->listWarehouses($row['organization_id']), fn($w) => (int) $w['id'] !== (int) $row['warehouse_id']);
$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_ok()) { $errors[] = 'Session expired, please try again.'; }
    elseif (!ctype_digit($_POST['quantity'] ?? '') || (int) $_POST['quantity'] < 1) { $errors[] = 'Quantity must be a whole number of at least 1.'; }
    else {
        $r = $stockC->transfer($id, (int) ($_POST['warehouse_id'] ?? 0), (int) $_POST['quantity'], $sess['membership_id']);
        if ($r['ok']) { flash('Transfer done.'); redirect('stock.php'); }
        $errors[] = $r['error'];
    }
}
$title = 'Transfer stock - PharmaLink Admin'; $currentPage = 'stock';
require_once 'includes/head.php';
require_once 'includes/sidebar.php';
?>
    <main class="main-wrapper">
        <?php require_once 'includes/header.php'; ?>
        <div class="title-wrapper"><h2>Transfer between warehouses</h2></div>
        <?php if ($errors): ?><div class="alert alert-err"><?php foreach ($errors as $m): ?><div><?= e($m) ?></div><?php endforeach; ?></div><?php endif; ?>
        <form method="post" action="transfer_stock.php?id=<?= $id ?>" class="card form-card" data-validate novalidate>
            <div class="alert alert-err js-errors" style="display:none"></div>
            <?= csrf_field() ?><input type="hidden" name="id" value="<?= $id ?>">
            <p><strong><?= e($row['product']) ?></strong> - batch <?= e($row['batch_number']) ?> - <?= e($row['organization']) ?><br>
               From: <?= $row['warehouse'] ? e($row['warehouse']) : 'shop' ?> (<?= (int) $row['quantity'] ?> available)</p>
            <?php if (!$targets): ?><div class="alert alert-err">This organization has no other warehouse to transfer to.</div><?php else: ?>
            <div class="two-cols">
                <div class="field"><label for="warehouse_id">To warehouse</label>
                    <select id="warehouse_id" name="warehouse_id">
                        <?php foreach ($targets as $w): ?><option value="<?= (int) $w['id'] ?>"><?= e($w['name']) ?></option><?php endforeach; ?>
                    </select></div>
                <div class="field"><label for="quantity">Quantity</label><input type="number" id="quantity" name="quantity" min="1" max="<?= (int) $row['quantity'] ?>" step="1" value="1"></div>
            </div>
            <button type="submit" class="btn btn-orange">Transfer</button>
            <?php endif; ?>
            <a href="stock.php" class="btn btn-outline">Cancel</a>
        </form>
<?php require_once 'includes/footer.php'; ?>
