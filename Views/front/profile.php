<?php
require_once __DIR__ . '/../../helpers.php';
require_once __DIR__ . '/../../Controllers/UserC.php';

$sess  = requireLogin();
$userC = new UserC();
$row   = $userC->getUserById($sess['id']);
if (!$row) { session_destroy(); redirect('login.php'); }
$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_ok()) { $errors[] = 'Session expired, please try again.'; }
    else {
        $name = trim($_POST['full_name'] ?? ''); $phone = trim($_POST['phone'] ?? '');
        if (mb_strlen($name) < 3 || mb_strlen($name) > 100) { $errors[] = 'Full name must have 3 to 100 characters.'; }
        if ($phone !== '' && !preg_match('/^\+?[0-9 ]{8,15}$/', $phone)) { $errors[] = 'Phone must contain 8 to 15 digits.'; }
        $newHash = null;
        if (($_POST['password'] ?? '') !== '') {
            if (!password_verify($_POST['current'] ?? '', $row['password_hash'])) { $errors[] = 'Current password is wrong.'; }
            elseif (strlen($_POST['password']) < 8 || !preg_match('/[A-Za-z]/', $_POST['password']) || !preg_match('/[0-9]/', $_POST['password'])) {
                $errors[] = 'New password needs at least 8 characters with letters and digits.';
            } elseif ($_POST['password'] !== ($_POST['confirm'] ?? '')) { $errors[] = 'Passwords do not match.'; }
            else { $newHash = password_hash($_POST['password'], PASSWORD_DEFAULT); }
        }
        if (!$errors) {
            $userC->updateProfile($row['id'], $name, $phone ?: null, $newHash);
            $_SESSION['user']['full_name'] = $name;
            flash('Profile updated.');
            redirect('profile.php');
        }
    }
}
$flash = flash();
$memberships = $userC->getMemberships($row['id']);
$pageTitle = 'My account - PharmaLink'; $currentPage = 'profile';
?>
<!DOCTYPE html>
<html lang="en">
<head><?php require_once 'includes/head.php'; ?></head>
<body>
<?php require_once 'includes/spinner.php'; require_once 'includes/navbar.php'; ?>
<main class="container">
    <h1 class="section-title">My account</h1>
    <?php if ($flash): ?><div class="alert alert-<?= e($flash[1]) ?>"><?= e($flash[0]) ?></div><?php endif; ?>
    <?php if ($errors): ?><div class="alert alert-err"><?php foreach ($errors as $m): ?><div><?= e($m) ?></div><?php endforeach; ?></div><?php endif; ?>
    <div class="two-cols">
        <form method="post" action="profile.php" class="card" data-validate novalidate>
            <h3>My information</h3>
            <div class="alert alert-err js-errors" style="display:none"></div>
            <?= csrf_field() ?>
            <div class="field"><label>Email</label><input type="email" value="<?= e($row['email']) ?>" disabled></div>
            <div class="field"><label for="full_name">Full name</label><input type="text" id="full_name" name="full_name" value="<?= e($_POST['full_name'] ?? $row['full_name']) ?>"></div>
            <div class="field"><label for="phone">Phone</label><input type="tel" id="phone" name="phone" value="<?= e($_POST['phone'] ?? $row['phone']) ?>"></div>
            <h3>Change password (optional)</h3>
            <div class="field"><label for="current">Current password</label><input type="password" id="current" name="current"></div>
            <div class="field"><label for="password">New password</label><input type="password" id="password" name="password"></div>
            <div class="field"><label for="confirm">Confirm new password</label><input type="password" id="confirm" name="confirm"></div>
            <button type="submit" class="btn btn-teal">Save changes</button>
        </form>
        <div class="card">
            <h3>My organizations</h3>
            <?php if (!$memberships): ?>
                <p class="muted">You are not linked to any organization yet.</p>
            <?php else: ?>
                <table>
                    <tr><th>Organization</th><th>Role</th><th>Status</th></tr>
                    <?php foreach ($memberships as $m): ?>
                        <tr><td><?= e($m['organization']) ?><br><span class="muted"><?= e($m['organization_type']) ?></span></td>
                            <td><?= e(ucfirst($m['role'])) ?></td>
                            <td><span class="badge badge-<?= badge($m['status']) ?>"><?= e($m['status']) ?></span></td></tr>
                    <?php endforeach; ?>
                </table>
            <?php endif; ?>
            <p class="muted">Member since <?= e(substr($row['created_at'], 0, 10)) ?></p>
            <h3>Close my account</h3>
            <p class="muted">Your account is deactivated and you are logged out. An administrator can reactivate it.</p>
            <form method="post" action="close_account.php">
                <?= csrf_field() ?>
                <div class="field"><label for="close_password">Confirm with your password</label><input type="password" id="close_password" name="password" required></div>
                <button type="submit" class="btn btn-danger" data-confirm="Close your account?">Close my account</button>
            </form>
        </div>
    </div>
</main>
<?php require_once 'includes/footer.php'; require_once 'includes/scripts.php'; ?>
</body>
</html>
