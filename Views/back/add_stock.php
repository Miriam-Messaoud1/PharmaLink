<?php
require_once __DIR__ . '/../../helpers.php';
require_once __DIR__ . '/../../Controllers/StockC.php';
require_once __DIR__ . '/../../Controllers/OrganizationC.php';

$sess = requireAdmin();
$stockC = new StockC();
$orgs = (new OrganizationC())->listOrganizations();
$warehouses = $stockC->listWarehouses();
$batches = $stockC->listOpenBatches();
$errors = [];
$d = $_SERVER['REQUEST_METHOD'] === 'POST' ? $_POST : ['quantity' => '0'];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_ok()) { $errors[] = 'Session expired, please try again.'; }
    else {
        $orgId = (int) ($_POST['organization_id'] ?? 0);
        $okOrg = false;
        foreach ($orgs as $o) { if ((int) $o['id'] === $orgId) { $okOrg = true; } }
        if (!$okOrg) { $errors[] = 'Choose an organization.'; }
        $errors = array_merge($errors, $stockC->validate($_POST, $orgId));
        if (!$errors) {
            $wh = ($_POST['warehouse_id'] ?? '') === '' ? null : (int) $_POST['warehouse_id'];
            $r = $stockC->addStock(new Stock(null, $orgId, $wh, (int) $_POST['batch_id'], (int) $_POST['quantity']), $sess['membership_id']);
            if ($r['ok']) { flash('Stock added.'); redirect('stock.php'); }
            $errors[] = $r['error'];
        }
    }
}
$isEdit = false;
$title = 'Add stock - PharmaLink Admin'; $currentPage = 'stock';
require_once 'includes/head.php';
require_once 'includes/sidebar.php';
?>
    <main class="main-wrapper">
        <?php require_once 'includes/header.php'; ?>
        <div class="title-wrapper"><h2>Add stock</h2></div>
        <?php if ($errors): ?><div class="alert alert-err"><?php foreach ($errors as $m): ?><div><?= e($m) ?></div><?php endforeach; ?></div><?php endif; ?>
        <form method="post" action="add_stock.php" class="card form-card" data-validate data-stock novalidate>
            <div class="alert alert-err js-errors" style="display:none"></div>
            <?= csrf_field() ?>
            <?php require __DIR__ . '/../shared/stock_fields.inc.php'; ?>
            <button type="submit" class="btn btn-orange">Save</button>
            <a href="stock.php" class="btn btn-outline">Cancel</a>
        </form>
<?php require_once 'includes/footer.php'; ?>
