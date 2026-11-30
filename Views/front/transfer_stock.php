<?php
require_once __DIR__ . '/../../helpers.php';
require_once __DIR__ . '/../../Controllers/StockC.php';

$sess = requireStockWriter();
$stockC = new StockC();
$id  = (int) ($_GET['id'] ?? $_POST['id'] ?? 0);
$row = $stockC->getStockById($id, $sess['org_id']);
if (!$row) { flash('Stock row not found.', 'err'); redirect('stock.php'); }
$targets = array_filter($stockC->listWarehouses($sess['org_id']), fn($w) => (int) $w['id'] !== (int) $row['warehouse_id']);
$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_ok()) { $errors[] = 'Session expired, please try again.'; }
    elseif (!ctype_digit($_POST['quantity'] ?? '') || (int) $_POST['quantity'] < 1) { $errors[] = 'Quantity must be a whole number of at least 1.'; }
    else {
        $r = $stockC->transfer($id, (int) ($_POST['warehouse_id'] ?? 0), (int) $_POST['quantity'], $sess['membership_id'], $sess['org_id']);
        if ($r['ok']) { flash('Transfer done.'); redirect('stock.php'); }
        $errors[] = $r['error'];
    }
}
$pageTitle = 'Transfer stock - PharmaLink'; $currentPage = 'stock';
?>
<!DOCTYPE html>
<html lang="en">
<head><?php require_once 'includes/head.php'; ?></head>
<body>
<?php require_once 'includes/spinner.php'; require_once 'includes/navbar.php'; ?>
<main class="container">
    <h1 class="section-title">Transfer between warehouses</h1>
    <?php if ($errors): ?><div class="alert alert-err"><?php foreach ($errors as $m): ?><div><?= e($m) ?></div><?php endforeach; ?></div><?php endif; ?>
    <form method="post" action="transfer_stock.php?id=<?= $id ?>" class="card" style="max-width:640px" data-validate novalidate>
        <div class="alert alert-err js-errors" style="display:none"></div>
        <?= csrf_field() ?><input type="hidden" name="id" value="<?= $id ?>">
        <p><strong><?= e($row['product']) ?></strong> - batch <?= e($row['batch_number']) ?><br>
           From: <?= $row['warehouse'] ? e($row['warehouse']) : 'shop' ?> (<?= (int) $row['quantity'] ?> available)</p>
        <?php if (!$targets): ?><div class="alert alert-err">Your organization has no other warehouse to transfer to.</div><?php else: ?>
        <div class="two-cols">
            <div class="field"><label for="warehouse_id">To warehouse</label>
                <select id="warehouse_id" name="warehouse_id"><?php foreach ($targets as $w): ?><option value="<?= (int) $w['id'] ?>"><?= e($w['name']) ?></option><?php endforeach; ?></select></div>
            <div class="field"><label for="quantity">Quantity</label><input type="number" id="quantity" name="quantity" min="1" max="<?= (int) $row['quantity'] ?>" step="1" value="1"></div>
        </div>
        <button type="submit" class="btn btn-teal">Transfer</button>
        <?php endif; ?>
        <a href="stock.php" class="btn btn-outline">Cancel</a>
    </form>
</main>
<?php require_once 'includes/footer.php'; require_once 'includes/scripts.php'; ?>
</body>
</html>
