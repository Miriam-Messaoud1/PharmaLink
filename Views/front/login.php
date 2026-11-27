<?php
require_once __DIR__ . '/../../helpers.php';
if (!empty($_SESSION['user'])) { redirect($_SESSION['user']['role'] === 'admin' ? '../back/dashboard.php' : 'dashboard.php'); }
require_once __DIR__ . '/../../Controllers/UserC.php';

$userC = new UserC();
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_ok()) {
        $error = 'Session expired, please try again.';
    } else {
        $res = $userC->login(trim($_POST['email'] ?? ''), $_POST['password'] ?? '');
        if ($res === null) { $error = 'Wrong email or password.'; }
        elseif (isset($res['error'])) { $error = $res['error']; }
        else {
            session_regenerate_id(true);
            $_SESSION['user'] = $res;
            redirect($res['role'] === 'admin' ? '../back/dashboard.php' : 'dashboard.php');
        }
    }
}
$flash = flash();
$pageTitle = 'Log in - PharmaLink'; $currentPage = 'login';
?>
<!DOCTYPE html>
<html lang="en">
<head><?php require_once 'includes/head.php'; ?></head>
<body>
<?php require_once 'includes/spinner.php'; require_once 'includes/navbar.php'; ?>
<main class="container">
    <h1 class="section-title">Log in</h1>
    <?php if ($flash): ?><div class="alert alert-<?= e($flash[1]) ?>"><?= e($flash[0]) ?></div><?php endif; ?>
    <?php if ($error): ?><div class="alert alert-err"><?= e($error) ?></div><?php endif; ?>
    <form method="post" action="login.php" class="card" style="max-width:460px" data-validate>
        <div class="alert alert-err js-errors" style="display:none"></div>
        <?= csrf_field() ?>
        <div class="field"><label for="email">Email</label><input type="email" id="email" name="email" value="<?= e($_POST['email'] ?? '') ?>" required></div>
        <div class="field"><label for="password">Password</label><input type="password" id="password" name="password" required></div>
        <button type="submit" class="btn btn-teal">Log in</button>
        <p class="muted">No account? <a href="register.php">Register</a></p>
    </form>
</main>
<?php require_once 'includes/footer.php'; require_once 'includes/scripts.php'; ?>
</body>
</html>
