<?php
require_once __DIR__ . '/../../helpers.php';
require_once __DIR__ . '/../../Controllers/ShortageC.php';

$sess = requireShortageWriter();
$shortC = new ShortageC();
$products = $shortC->listProducts();
$errors = [];
$d = $_SERVER['REQUEST_METHOD'] === 'POST' ? $_POST : [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_ok()) { $errors[] = 'Session expired, please try again.'; }
    else {
        $errors = $shortC->validate($_POST, (int) $sess['org_id']);
        if (!$errors) {
            $qty = trim($_POST['quantity_needed'] ?? ''); $note = trim($_POST['note'] ?? '');
            $s = new Shortage(null, (int) $_POST['product_id'], (int) $sess['org_id'], (int) $sess['membership_id'], $qty === '' ? null : (int) $qty, $note === '' ? null : $note);
            $shortC->addReport($s, $sess['membership_id']);
            flash('Shortage reported. The central pharmacy will see it.'); redirect('shortages.php');
        }
    }
}
$isEdit = false;
$pageTitle = 'Report a shortage - PharmaLink'; $currentPage = 'shortages';
?>
<!DOCTYPE html>
<html lang="en">
<head><?php require_once 'includes/head.php'; ?></head>
<body>
<?php require_once 'includes/spinner.php'; require_once 'includes/navbar.php'; ?>
<main class="container">
    <h1 class="section-title">Report a shortage</h1>
    <?php if ($errors): ?><div class="alert alert-err"><?php foreach ($errors as $m): ?><div><?= e($m) ?></div><?php endforeach; ?></div><?php endif; ?>
    <form method="post" action="add_shortage.php" class="card" style="max-width:640px" data-validate novalidate>
        <div class="alert alert-err js-errors" style="display:none"></div>
        <?= csrf_field() ?>
        <?php require __DIR__ . '/../shared/shortage_fields.inc.php'; ?>
        <button type="submit" class="btn btn-teal">Send report</button>
        <a href="shortages.php" class="btn btn-outline">Cancel</a>
    </form>
</main>
<?php require_once 'includes/footer.php'; require_once 'includes/scripts.php'; ?>
</body>
</html>
