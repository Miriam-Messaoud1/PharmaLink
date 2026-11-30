<?php
require_once __DIR__ . '/../../helpers.php';
require_once __DIR__ . '/../../Controllers/StockC.php';
require_once __DIR__ . '/../../Controllers/OrganizationC.php';

requireAdmin();
$stockC = new StockC();
$orgs = (new OrganizationC())->listOrganizations();
$products = $stockC->listProducts();
$orgId = (int) ($_GET['org_id'] ?? 0); $productId = (int) ($_GET['product_id'] ?? 0); $qty = (int) ($_GET['quantity'] ?? 0);
$result = null; $error = '';
if (isset($_GET['org_id'])) {
    if (!$orgId || !$productId || $qty < 1 || $qty > 1000000) { $error = 'Choose an organization, a product and a quantity of at least 1.'; }
    else { $result = $stockC->allocate($productId, $orgId, $qty); }
}
$title = 'FEFO preview - PharmaLink Admin'; $currentPage = 'allocate';
require_once 'includes/head.php';
require_once 'includes/sidebar.php';
?>
    <main class="main-wrapper">
        <?php require_once 'includes/header.php'; ?>
        <div class="title-wrapper"><h2>FEFO preview (first expired, first out)</h2></div>
        <p class="muted">Shows which batches would be used to deliver a quantity. Nothing is removed from stock. Expired batches are never used. This is the method the Orders module calls to build its order lines.</p>
        <form class="toolbar" method="get" action="allocate.php">
            <select name="org_id"><option value="">Organization</option>
                <?php foreach ($orgs as $o): ?><option value="<?= (int) $o['id'] ?>" <?= $orgId === (int) $o['id'] ? 'selected' : '' ?>><?= e($o['name']) ?></option><?php endforeach; ?></select>
            <select name="product_id"><option value="">Product</option>
                <?php foreach ($products as $p): ?><option value="<?= (int) $p['id'] ?>" <?= $productId === (int) $p['id'] ? 'selected' : '' ?>><?= e($p['name']) ?></option><?php endforeach; ?></select>
            <input type="number" name="quantity" min="1" placeholder="Quantity" value="<?= $qty ?: '' ?>" style="width:120px">
            <button class="btn" type="submit">Simulate</button>
        </form>
        <?php if ($error): ?><div class="alert alert-err"><?= e($error) ?></div><?php endif; ?>
        <?php if ($result): ?>
            <?php if ($result['shortfall'] > 0): ?><div class="alert alert-err">Not enough non-expired stock: <?= (int) $result['shortfall'] ?> unit(s) missing (<?= (int) $result['allocated'] ?> available).</div>
            <?php else: ?><div class="alert">Enough stock: the order would need <?= count($result['lines']) ?> order line(s).</div><?php endif; ?>
            <?php if ($result['lines']): ?>
            <table>
                <tr><th>Order line</th><th>Batch</th><th>Expiry</th><th>Warehouse</th><th>Quantity taken</th></tr>
                <?php foreach ($result['lines'] as $i => $l): ?>
                    <tr><td><?= $i + 1 ?></td><td><?= e($l['batch_number']) ?></td><td><?= e($l['expiry_date']) ?></td><td><?= $l['warehouse'] ? e($l['warehouse']) : 'shop' ?></td><td><?= (int) $l['quantity'] ?></td></tr>
                <?php endforeach; ?>
            </table>
            <?php endif; ?>
        <?php endif; ?>
<?php require_once 'includes/footer.php'; ?>
