<?php
require_once __DIR__ . '/../../helpers.php';
require_once __DIR__ . '/../../Controllers/OrganizationC.php';

requireAdmin();
$status = $_GET['status'] ?? '';
$orgs  = (new OrganizationC())->listAll(in_array($status, ['pending', 'approved', 'suspended'], true) ? $status : '');
$flash = flash();
$title = 'Organizations - PharmaLink Admin'; $currentPage = 'organizations';
require_once 'includes/head.php';
require_once 'includes/sidebar.php';
?>
    <main class="main-wrapper">
        <?php require_once 'includes/header.php'; ?>
        <div class="title-wrapper"><h2>Pharmacies &amp; suppliers</h2></div>
        <?php if ($flash): ?><div class="alert <?= $flash[1] === 'err' ? 'alert-err' : '' ?>"><?= e($flash[0]) ?></div><?php endif; ?>
        <div class="filters">
            <a href="organizations.php" class="<?= $status === '' ? 'active' : '' ?>">All</a>
            <?php foreach (['pending', 'approved', 'suspended'] as $s): ?><a href="organizations.php?status=<?= $s ?>" class="<?= $status === $s ? 'active' : '' ?>"><?= ucfirst($s) ?></a><?php endforeach; ?>
        </div>
        <table>
            <tr><th>#</th><th>Name</th><th>Type</th><th>Licence</th><th>City</th><th>Members</th><th>Status</th><th>Action</th></tr>
            <?php if (!$orgs): ?><tr><td colspan="8" class="muted">No organization found.</td></tr><?php endif; ?>
            <?php foreach ($orgs as $o): ?>
                <tr>
                    <td><?= (int) $o['id'] ?></td><td><?= e($o['name']) ?></td><td><?= e($o['type']) ?></td>
                    <td><?= e($o['licence_number']) ?></td><td><?= e($o['city']) ?></td><td><?= (int) $o['members'] ?></td>
                    <td><span class="pill pill-<?= badge($o['status']) ?>"><?= e($o['status']) ?></span></td>
                    <td>
                        <form class="inline-form" method="post" action="set_status.php">
                            <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $o['id'] ?>">
                            <?php if ($o['status'] !== 'approved'): ?><button class="btn" name="status" value="approved">Approve</button><?php endif; ?>
                            <?php if ($o['status'] !== 'suspended'): ?><button class="btn btn-red" name="status" value="suspended">Suspend</button><?php endif; ?>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
        </table>
<?php require_once 'includes/footer.php'; ?>
