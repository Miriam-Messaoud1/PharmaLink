<?php
require_once __DIR__ . '/../../helpers.php';
require_once __DIR__ . '/../../Controllers/BatchC.php';
require_once __DIR__ . '/../../Controllers/StockC.php';

$sess = requireLogin();
if ($sess['role'] === 'admin') { redirect('../back/batches.php'); }
$canWrite = in_array($sess['role'], ['owner', 'manager'], true) && (new StockC())->orgApproved($sess['org_id']);
$q = trim($_GET['q'] ?? '');
$status = in_array($_GET['status'] ?? '', ['expired', 'expiring', 'ok'], true) ? $_GET['status'] : '';
$rows = (new BatchC())->listBatches($q, $status, 0, (int) $sess['org_id']);   // quantities = only MY organization
$flash = flash();
$pageTitle = 'Batches - PharmaLink'; $currentPage = 'batches';
?>
<!DOCTYPE html>
<html lang="en">
<head><?php require_once 'includes/head.php'; ?></head>
<body>
<?php require_once 'includes/spinner.php'; require_once 'includes/navbar.php'; ?>
<main class="container">
    <h1 class="section-title">Batches</h1>
    <?php if ($flash): ?><div class="alert alert-<?= e($flash[1]) ?>"><?= e($flash[0]) ?></div><?php endif; ?>
    <form class="toolbar" method="get" action="batches.php">
        <input type="text" name="q" placeholder="Product or batch number" value="<?= e($q) ?>">
        <select name="status" style="width:auto"><option value="">Any expiry</option>
            <?php foreach (['expiring' => 'Expiring soon', 'expired' => 'Expired', 'ok' => 'OK'] as $v => $l): ?><option value="<?= $v ?>" <?= $status === $v ? 'selected' : '' ?>><?= $l ?></option><?php endforeach; ?></select>
        <button class="btn btn-teal" type="submit">Filter</button>
        <span class="spacer"></span>
        <?php if ($canWrite): ?><a class="btn btn-orange" href="add_batch.php">+ Register a batch</a><?php endif; ?>
    </form>
    <table>
        <tr><th>Product</th><th>Batch</th><th>Manufactured</th><th>Expiry</th><th>Held by my organization</th></tr>
        <?php if (!$rows): ?><tr><td colspan="5" class="muted">No batch found.</td></tr><?php endif; ?>
        <?php foreach ($rows as $r): $es = expiryStatus($r['expiry_date']); ?>
            <tr>
                <td><?= e($r['product']) ?><br><span class="muted"><?= e($r['dosage']) ?></span></td>
                <td><?= e($r['batch_number']) ?></td>
                <td><?= e($r['manufacture_date']) ?></td>
                <td><?= e($r['expiry_date']) ?><br><span class="badge badge-<?= badge($es) ?>"><?= $es ?></span></td>
                <td><?= (int) $r['total_qty'] ?></td>
            </tr>
        <?php endforeach; ?>
    </table>
</main>
<?php require_once 'includes/footer.php'; require_once 'includes/scripts.php'; ?>
</body>
</html>
