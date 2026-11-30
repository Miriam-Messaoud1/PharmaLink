<?php
require_once __DIR__ . '/../../helpers.php';
require_once __DIR__ . '/../../Controllers/StockC.php';

$sess = requireLogin();
if ($sess['role'] === 'admin') { redirect('../back/stock.php'); }
$stockC = new StockC();
$canWrite = in_array($sess['role'], ['owner', 'manager'], true) && $stockC->orgApproved($sess['org_id']);
$q      = trim($_GET['q'] ?? '');
$status = in_array($_GET['status'] ?? '', ['expired', 'expiring', 'ok'], true) ? $_GET['status'] : '';
$rows   = $stockC->listStock(['org_id' => $sess['org_id'], 'q' => $q, 'status' => $status]);
$stats  = $stockC->stats($sess['org_id']);
$flash  = flash();
$pageTitle = 'My stock - PharmaLink'; $currentPage = 'stock';
?>
<!DOCTYPE html>
<html lang="en">
<head><?php require_once 'includes/head.php'; ?></head>
<body>
<?php require_once 'includes/spinner.php'; require_once 'includes/navbar.php'; ?>
<main class="container">
    <h1 class="section-title">My stock <span class="muted" style="font-size:1rem">- <?= e($sess['org_name']) ?></span></h1>
    <?php if ($flash): ?><div class="alert alert-<?= e($flash[1]) ?>"><?= e($flash[0]) ?></div><?php endif; ?>
    <?php if (!$canWrite && in_array($sess['role'], ['owner', 'manager'], true)): ?><div class="alert alert-err">Your organization is not approved yet: stock is read-only until the central pharmacy approves it.</div><?php endif; ?>

    <div class="stats">
        <div class="card stat"><div class="label">Stock rows</div><div class="value"><?= $stats['lines'] ?></div></div>
        <div class="card stat"><div class="label">Units in stock</div><div class="value"><?= $stats['units'] ?></div></div>
        <div class="card stat warn"><div class="label">Expiring within 90 days</div><div class="value"><?= $stats['expiring'] ?></div></div>
        <div class="card stat warn"><div class="label">Expired (still in stock)</div><div class="value"><?= $stats['expired'] ?></div></div>
    </div>

    <form class="toolbar" method="get" action="stock.php">
        <input type="text" name="q" placeholder="Product, batch or warehouse" value="<?= e($q) ?>">
        <select name="status" style="width:auto"><option value="">Any expiry</option>
            <?php foreach (['expiring' => 'Expiring soon', 'expired' => 'Expired', 'ok' => 'OK'] as $v => $l): ?><option value="<?= $v ?>" <?= $status === $v ? 'selected' : '' ?>><?= $l ?></option><?php endforeach; ?></select>
        <button class="btn btn-teal" type="submit">Filter</button>
        <span class="spacer"></span>
        <a class="btn btn-outline" href="batches.php">Batches</a>
        <?php if ($canWrite): ?><a class="btn btn-orange" href="add_stock.php">+ Add stock</a><?php endif; ?>
    </form>

    <table>
        <tr><th>Product</th><th>Batch</th><th>Expiry</th><th>Warehouse</th><th>Qty</th><?php if ($canWrite): ?><th>Adjust</th><th>Actions</th><?php endif; ?></tr>
        <?php if (!$rows): ?><tr><td colspan="8" class="muted">No stock found.</td></tr><?php endif; ?>
        <?php foreach ($rows as $r): $es = expiryStatus($r['expiry_date']); ?>
            <tr>
                <td><?= e($r['product']) ?><br><span class="muted"><?= e($r['dosage']) ?></span></td>
                <td><?= e($r['batch_number']) ?></td>
                <td><?= e($r['expiry_date']) ?><br><span class="badge badge-<?= badge($es) ?>"><?= $es ?></span></td>
                <td><?= $r['warehouse'] ? e($r['warehouse']) : '<span class="muted">shop</span>' ?></td>
                <td><strong><?= (int) $r['quantity'] ?></strong></td>
                <?php if ($canWrite): ?>
                <td>
                    <form class="inline-form" method="post" action="adjust_stock.php" data-validate>
                        <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $r['id'] ?>">
                        <input type="number" name="delta" step="1" placeholder="+/-" style="width:78px;padding:5px 8px;border:1px solid #cbd5e1;border-radius:8px" required>
                        <button class="btn btn-teal" type="submit" style="padding:5px 14px">Apply</button>
                    </form>
                </td>
                <td>
                    <a class="btn btn-outline" style="padding:5px 14px" href="edit_stock.php?id=<?= (int) $r['id'] ?>">Edit</a>
                    <a class="btn btn-outline" style="padding:5px 14px" href="transfer_stock.php?id=<?= (int) $r['id'] ?>">Transfer</a>
                    <form class="inline-form" method="post" action="delete_stock.php">
                        <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $r['id'] ?>">
                        <button class="btn btn-danger" type="submit" data-confirm="Delete this stock row?">Delete</button>
                    </form>
                </td>
                <?php endif; ?>
            </tr>
        <?php endforeach; ?>
    </table>
</main>
<?php require_once 'includes/footer.php'; require_once 'includes/scripts.php'; ?>
</body>
</html>
