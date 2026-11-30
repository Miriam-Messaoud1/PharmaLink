<?php
require_once __DIR__ . '/../../helpers.php';
require_once __DIR__ . '/../../Controllers/ShortageC.php';

requireAdmin();
$shortC = new ShortageC();
$q = trim($_GET['q'] ?? '');
$status = in_array($_GET['status'] ?? '', ['open', 'resolved'], true) ? $_GET['status'] : '';
$rows = $shortC->listReports(['q' => $q, 'status' => $status]);
$stats = $shortC->stats();
$flash = flash();
$title = 'Shortages - PharmaLink Admin'; $currentPage = 'shortages';
require_once 'includes/head.php';
require_once 'includes/sidebar.php';
?>
    <main class="main-wrapper">
        <?php require_once 'includes/header.php'; ?>
        <div class="title-wrapper"><h2>Shortage reports</h2></div>
        <?php if ($flash): ?><div class="alert <?= $flash[1] === 'err' ? 'alert-err' : '' ?>"><?= e($flash[0]) ?></div><?php endif; ?>
        <p class="muted">Open: <strong><?= $stats['open'] ?></strong> &middot; Resolved: <strong><?= $stats['resolved'] ?></strong> &middot; Total: <strong><?= $stats['total'] ?></strong></p>
        <form class="toolbar" method="get" action="shortages.php">
            <input type="text" name="q" placeholder="Product, organization, reporter or note" value="<?= e($q) ?>">
            <select name="status"><option value="">Any status</option>
                <?php foreach (['open' => 'Open', 'resolved' => 'Resolved'] as $v => $l): ?><option value="<?= $v ?>" <?= $status === $v ? 'selected' : '' ?>><?= $l ?></option><?php endforeach; ?></select>
            <button class="btn" type="submit">Filter</button>
            <span class="spacer"></span>
            <a class="btn btn-orange" href="add_shortage.php">+ Add report</a>
        </form>
        <table>
            <tr><th>#</th><th>Product</th><th>Organization</th><th>Needed</th><th>Available elsewhere</th><th>Reported by</th><th>Status</th><th>Actions</th></tr>
            <?php if (!$rows): ?><tr><td colspan="8" class="muted">No shortage report found.</td></tr><?php endif; ?>
            <?php foreach ($rows as $r): ?>
                <tr>
                    <td><?= (int) $r['id'] ?></td>
                    <td><?= e($r['product']) ?><br><span class="muted"><?= e($r['dosage']) ?></span></td>
                    <td><?= e($r['organization']) ?></td>
                    <td><?= $r['quantity_needed'] !== null ? (int) $r['quantity_needed'] : '<span class="muted">-</span>' ?><?php if ($r['note']): ?><br><span class="muted"><?= e($r['note']) ?></span><?php endif; ?></td>
                    <td><?= (int) $r['available_elsewhere'] ?></td>
                    <td><?= e($r['reporter']) ?><br><span class="muted"><?= e($r['created_at']) ?></span></td>
                    <td><span class="pill pill-<?= badge($r['status']) ?>" style="min-width:0;padding:2px 10px"><?= e($r['status']) ?></span><?php if ($r['resolved_at']): ?><br><span class="muted"><?= e($r['resolved_at']) ?></span><?php endif; ?></td>
                    <td>
                        <a class="btn btn-outline" href="edit_shortage.php?id=<?= (int) $r['id'] ?>">Edit</a>
                        <form class="inline-form" method="post" action="set_shortage.php">
                            <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $r['id'] ?>">
                            <input type="hidden" name="status" value="<?= $r['status'] === 'open' ? 'resolved' : 'open' ?>">
                            <button class="btn" type="submit"><?= $r['status'] === 'open' ? 'Resolve' : 'Reopen' ?></button>
                        </form>
                        <form class="inline-form" method="post" action="delete_shortage.php">
                            <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $r['id'] ?>">
                            <button class="btn btn-red" type="submit" data-confirm="Delete this shortage report?">Delete</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
        </table>
<?php require_once 'includes/footer.php'; ?>
