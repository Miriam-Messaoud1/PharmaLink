<?php
require_once __DIR__ . '/../../helpers.php';
require_once __DIR__ . '/../../Controllers/UserC.php';

$userC = new UserC();
$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_ok()) { $errors[] = 'Session expired, please try again.'; }
    else {
        $errors = $userC->validate($_POST, true);
        if (($_POST['password'] ?? '') !== ($_POST['confirm'] ?? '')) { $errors[] = 'Passwords do not match.'; }
        if (!in_array($_POST['org_type'] ?? '', ['pharmacy', 'supplier'], true)) { $errors[] = 'Invalid organization type.'; }
        if (trim($_POST['org_name'] ?? '') === '') { $errors[] = 'Organization name is required.'; }
        if (trim($_POST['licence_number'] ?? '') === '') { $errors[] = 'Licence number is required.'; }
        if (!$errors) {
            // role is forced to "owner" : nobody can register as admin
            $user = new User(null, trim($_POST['full_name']), trim($_POST['email']),
                             password_hash($_POST['password'], PASSWORD_DEFAULT), trim($_POST['phone'] ?? '') ?: null, 1);
            $org  = new Organization(null, trim($_POST['org_name']), $_POST['org_type'], trim($_POST['licence_number']), trim($_POST['city'] ?? '') ?: null, 'pending');
            $userC->registerOwner($user, $org);
            flash('Account created. Your organization must be approved by the central pharmacy; you can log in now.');
            redirect('login.php');
        }
    }
}
$pageTitle = 'Register - PharmaLink'; $currentPage = 'register';
?>
<!DOCTYPE html>
<html lang="en">
<head><?php require_once 'includes/head.php'; ?></head>
<body>
<?php require_once 'includes/spinner.php'; require_once 'includes/navbar.php'; ?>
<main class="container">
    <h1 class="section-title">Create an account</h1>
    <?php if ($errors): ?><div class="alert alert-err"><?php foreach ($errors as $m): ?><div><?= e($m) ?></div><?php endforeach; ?></div><?php endif; ?>
    <form method="post" action="register.php" class="card" style="max-width:560px" data-validate novalidate>
        <div class="alert alert-err js-errors" style="display:none"></div>
        <?= csrf_field() ?>
        <div class="field"><label for="full_name">Full name</label><input type="text" id="full_name" name="full_name" value="<?= e($_POST['full_name'] ?? '') ?>"></div>
        <div class="field"><label for="email">Email</label><input type="email" id="email" name="email" value="<?= e($_POST['email'] ?? '') ?>"></div>
        <div class="field"><label for="phone">Phone</label><input type="tel" id="phone" name="phone" value="<?= e($_POST['phone'] ?? '') ?>"></div>
        <div class="two-cols">
            <div class="field"><label for="password">Password</label><input type="password" id="password" name="password"></div>
            <div class="field"><label for="confirm">Confirm password</label><input type="password" id="confirm" name="confirm"></div>
        </div>
        <div class="two-cols">
            <div class="field"><label for="org_name">Organization name</label><input type="text" id="org_name" name="org_name" value="<?= e($_POST['org_name'] ?? '') ?>"></div>
            <div class="field"><label for="org_type">Organization type</label>
                <select id="org_type" name="org_type">
                    <option value="pharmacy" <?= (($_POST['org_type'] ?? '') === 'pharmacy') ? 'selected' : '' ?>>Local pharmacy</option>
                    <option value="supplier" <?= (($_POST['org_type'] ?? '') === 'supplier') ? 'selected' : '' ?>>Supplier</option>
                </select></div>
        </div>
        <div class="two-cols">
            <div class="field"><label for="licence_number">Licence number</label><input type="text" id="licence_number" name="licence_number" value="<?= e($_POST['licence_number'] ?? '') ?>"></div>
            <div class="field"><label for="city">City</label><input type="text" id="city" name="city" value="<?= e($_POST['city'] ?? '') ?>"></div>
        </div>
        <button type="submit" class="btn btn-orange">Create account</button>
        <p class="muted">Already registered? <a href="login.php">Log in</a></p>
    </form>
</main>
<?php require_once 'includes/footer.php'; require_once 'includes/scripts.php'; ?>
</body>
</html>
