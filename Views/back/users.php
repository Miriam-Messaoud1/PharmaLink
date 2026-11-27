<?php
require_once __DIR__ . '/../../helpers.php';
require_once __DIR__ . '/../../Controllers/UserC.php';

requireAdmin();
$userC = new UserC();
$q    = trim($_GET['q'] ?? '');
$role = $_GET['role'] ?? '';
$users = $userC->listUsers($q, in_array($role, UserC::ROLES, true) ? $role : '');
$stats = $userC->countUsers();
$flash = flash();
$title = 'Users - PharmaLink Admin'; $currentPage = 'users';
require_once 'includes/head.php';
require_once 'includes/sidebar.php';
?>
    <main class="main-wrapper">
        <?php require_once 'includes/header.php'; ?>
        <div class="title-wrapper"><h2>Users</h2></div>
        <?php if ($flash): ?><div class="alert <?= $flash[1] === 'err' ? 'alert-err' : '' ?>"><?= e($flash[0]) ?></div><?php endif; ?>

        <div class="stats" style="grid-template-columns:repeat(2,1fr);max-width:520px">
            <div class="card stat"><div class="label">Total users</div><div class="value"><?= (int) $stats['total'] ?></div></div>
            <div class="card stat"><div class="label">Active</div><div class="value"><?= (int) $stats['active'] ?></div></div>
        </div>

        <form class="toolbar" method="get" action="users.php">
            <input type="text" name="q" placeholder="Name, email or organization" value="<?= e($q) ?>">
            <select name="role">
                <option value="">All roles</option>
                <?php foreach (UserC::ROLES as $r): ?><option value="<?= $r ?>" <?= $role === $r ? 'selected' : '' ?>><?= ucfirst($r) ?></option><?php endforeach; ?>
            </select>
            <button class="btn" type="submit">Filter</button>
            <span class="spacer"></span>
            <a class="btn btn-orange" href="add_user.php">+ Add user</a>
        </form>

        <table>
            <tr><th>#</th><th>Name</th><th>Email</th><th>Organization</th><th>Role</th><th>Account</th><th>Actions</th></tr>
            <?php if (!$users): ?><tr><td colspan="7" class="muted">No user found.</td></tr><?php endif; ?>
            <?php foreach ($users as $u): ?>
                <tr>
                    <td><?= (int) $u['id'] ?></td>
                    <td><?= e($u['full_name']) ?><br><span class="muted"><?= e($u['phone']) ?></span></td>
                    <td><?= e($u['email']) ?></td>
                    <td><?= $u['organization'] ? e($u['organization']) . '<br><span class="muted">' . e($u['organization_type']) . '</span>' : '<span class="muted">-</span>' ?></td>
                    <td><?= $u['role'] ? e(ucfirst($u['role'])) . ' <span class="pill pill-' . badge($u['membership_status']) . '" style="min-width:0;padding:2px 10px">' . e($u['membership_status']) . '</span>' : '<span class="muted">-</span>' ?></td>
                    <td><span class="pill pill-<?= $u['is_active'] ? 'green' : 'red' ?>"><?= $u['is_active'] ? 'active' : 'inactive' ?></span></td>
                    <td>
                        <a class="btn" href="edit_user.php?id=<?= (int) $u['id'] ?>">Edit</a>
                        <form class="inline-form" method="post" action="toggle_user.php">
                            <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $u['id'] ?>">
                            <button class="btn btn-outline" type="submit"><?= $u['is_active'] ? 'Deactivate' : 'Activate' ?></button>
                        </form>
                        <form class="inline-form" method="post" action="delete_user.php">
                            <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $u['id'] ?>">
                            <button class="btn btn-red" type="submit" data-confirm="Delete <?= e($u['full_name']) ?> permanently?">Delete</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
        </table>
<?php require_once 'includes/footer.php'; ?>
