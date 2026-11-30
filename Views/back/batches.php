<?php
require_once __DIR__ . '/../../helpers.php';
require_once __DIR__ . '/../../Controllers/BatchC.php';

requireAdmin();
$batchC = new BatchC();
$q = trim($_GET['q'] ?? '');
$status = in_array($_GET['status'] ?? '', ['expired', 'expiring', 'ok'], true) ? $_GET['status'] : '';
$rows = $batchC->listBatches($q, $status);
$flash = flash();
$title = 'Batches - PharmaLink Admin'; $currentPage = 'batches';
require_once 'includes/head.php';
require_once 'includes/sidebar.php';
?>
    <main class="main-wrapper">
        <?php require_once 'includes/header.php'; ?>
        <div class="title-wrapper"><h2>Batches</h2></div>
        <?php if ($flash): ?><div class="alert <?= $flash[1] === 'err' ? 'alert-err' : '' ?>"><?= e($flash[0]) ?></div><?php endif; ?>
        <form class="toolbar" method="get" action="batches.php">
            <input type="text" name="q" placeholder="Product or batch number" value="<?= e($q) ?>">
            <select name="status"><option value="">Any expiry</option>
                <?php foreach (['expiring' => 'Expiring soon', 'expired' => 'Expired', 'ok' => 'OK'] as $v => $l): ?><option value="<?= $v ?>" <?= $status === $v ? 'selected' : '' ?>><?= $l ?></option><?php endforeach; ?></select>
            <button class="btn" type="submit">Filter</button>
            <span class="spacer"></span>
            <a class="btn btn-orange" href="add_batch.php">+ Add batch</a>
        </form>
        <table>
            <tr><th>#</th><th>Product</th><th>Batch</th><th>Manufactured</th><th>Expiry</th><th>Held in stock</th><th>Actions</th></tr>
            <?php if (!$rows): ?><tr><td colspan="7" class="muted">No batch found.</td></tr><?php endif; ?>
            <?php foreach ($rows as $r): $es = expiryStatus($r['expiry_date']); ?>
                <tr>
                    <td><?= (int) $r['id'] ?></td>
                    <td><?= e($r['product']) ?><br><span class="muted"><?= e($r['dosage']) ?></span></td>
                    <td><?= e($r['batch_number']) ?></td>
                    <td><?= e($r['manufacture_date']) ?></td>
                    <td><?= e($r['expiry_date']) ?><br><span class="pill pill-<?= badge($es) ?>" style="min-width:0;padding:2px 10px"><?= $es ?><?= $es !== 'expired' ? ' (' . (int) $r['days_left'] . ' d)' : '' ?></span></td>
                    <td><?= (int) $r['total_qty'] ?> <span class="muted">in <?= (int) $r['holders'] ?> row(s)</span></td>
                    <td>
                        <a class="btn btn-outline" href="edit_batch.php?id=<?= (int) $r['id'] ?>">Edit</a>
                        <form class="inline-form" method="post" action="delete_batch.php">
                            <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $r['id'] ?>">
                            <button class="btn btn-red" type="submit" data-confirm="Delete batch <?= e($r['batch_number']) ?>?">Delete</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
        </table>
<?php require_once 'includes/footer.php'; ?>
