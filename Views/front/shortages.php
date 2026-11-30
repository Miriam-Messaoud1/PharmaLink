<?php
require_once __DIR__ . '/../../helpers.php';
require_once __DIR__ . '/../../Controllers/ShortageC.php';
require_once __DIR__ . '/../../Controllers/StockC.php';

$sess = requireLogin();
if ($sess['role'] === 'admin') { redirect('../back/shortages.php'); }
$shortC = new ShortageC();
$canWrite = (new StockC())->orgApproved($sess['org_id']);
$q = trim($_GET['q'] ?? '');
$status = in_array($_GET['status'] ?? '', ['open', 'resolved'], true) ? $_GET['status'] : '';
$rows = $shortC->listReports(['org_id' => $sess['org_id'], 'q' => $q, 'status' => $status]);
$stats = $shortC->stats($sess['org_id']);
$flash = flash();
$pageTitle = 'Shortages - PharmaLink'; $currentPage = 'shortages';
?>
<!DOCTYPE html>
<html lang="en">
<head><?php require_once 'includes/head.php'; ?></head>
<body>
<?php require_once 'includes/spinner.php'; require_once 'includes/navbar.php'; ?>
<main class="container">
    <h1 class="section-title">Shortage reports <span class="muted" style="font-size:1rem">- <?= e($sess['org_name']) ?></span></h1>
    <?php if ($flash): ?><div class="alert alert-<?= e($flash[1]) ?>"><?= e($flash[0]) ?></div><?php endif; ?>
    <?php if (!$canWrite): ?><div class="alert alert-err">Your organization is not approved yet: you cannot report a shortage until the central pharmacy approves it.</div><?php endif; ?>
    <div class="stats">
        <div class="card stat warn"><div class="label">Open</div><div class="value"><?= $stats['open'] ?></div></div>
        <div class="card stat"><div class="label">Resolved</div><div class="value"><?= $stats['resolved'] ?></div></div>
    </div>
    <p class="muted">A report closes by itself when your stock of the product reaches the quantity you asked for.</p>
    <form class="toolbar" method="get" action="shortages.php">
        <input type="text" name="q" placeholder="Product or note" value="<?= e($q) ?>">
        <select name="status" style="width:auto"><option value="">Any status</option>
            <?php foreach (['open' => 'Open', 'resolved' => 'Resolved'] as $v => $l): ?><option value="<?= $v ?>" <?= $status === $v ? 'selected' : '' ?>><?= $l ?></option><?php endforeach; ?></select>
        <button class="btn btn-teal" type="submit">Filter</button>
        <span class="spacer"></span>
        <?php if ($canWrite): ?><a class="btn btn-orange" href="add_shortage.php">+ Report a shortage</a><?php endif; ?>
    </form>
    <table>
        <tr><th>Product</th><th>Needed</th><th>Reported by</th><th>Status</th><?php if ($canWrite): ?><th>Actions</th><?php endif; ?></tr>
        <?php if (!$rows): ?><tr><td colspan="5" class="muted">No shortage report.</td></tr><?php endif; ?>
        <?php foreach ($rows as $r): ?>
            <tr>
                <td><?= e($r['product']) ?><br><span class="muted"><?= e($r['dosage']) ?></span></td>
                <td><?= $r['quantity_needed'] !== null ? (int) $r['quantity_needed'] : '<span class="muted">-</span>' ?><?php if ($r['note']): ?><br><span class="muted"><?= e($r['note']) ?></span><?php endif; ?></td>
                <td><?= e($r['reporter']) ?><br><span class="muted"><?= e($r['created_at']) ?></span></td>
                <td><span class="badge badge-<?= badge($r['status']) ?>"><?= e($r['status']) ?></span></td>
                <?php if ($canWrite): ?>
                <td>
                    <?php if ($r['status'] === 'open'): ?>
                    <a class="btn btn-outline" style="padding:5px 14px" href="edit_shortage.php?id=<?= (int) $r['id'] ?>">Edit</a>
                    <form class="inline-form" method="post" action="delete_shortage.php">
                        <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $r['id'] ?>">
                        <button class="btn btn-danger" type="submit" data-confirm="Cancel this shortage report?">Delete</button>
                    </form>
                    <?php else: ?><span class="muted">history</span><?php endif; ?>
                </td>
                <?php endif; ?>
            </tr>
        <?php endforeach; ?>
    </table>
</main>
<?php require_once 'includes/footer.php'; require_once 'includes/scripts.php'; ?>
</body>
</html>
