<?php
require_once __DIR__ . '/../../helpers.php';
require_once __DIR__ . '/../../Controllers/ShortageC.php';

$sess = requireAdmin();
$shortC = new ShortageC();
$id = (int) ($_GET['id'] ?? $_POST['id'] ?? 0);
$row = $shortC->getReportById($id);
if (!$row) { flash('Report not found.', 'err'); redirect('shortages.php'); }
$errors = [];
$d = $row;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $d = array_merge($row, $_POST);
    if (!csrf_ok()) { $errors[] = 'Session expired, please try again.'; }
    else {
        $errors = $shortC->validate($_POST, (int) $row['organization_id'], $id, false);
        if (!$errors) {
            $qty = trim($_POST['quantity_needed'] ?? ''); $note = trim($_POST['note'] ?? '');
            $s = new Shortage($id, null, null, null, $qty === '' ? null : (int) $qty, $note === '' ? null : $note);
            $r = $shortC->updateReport($s, $sess['membership_id']);
            if ($r['ok']) { flash('Shortage report updated.'); redirect('shortages.php'); }
            $errors[] = $r['error'];
        }
    }
}
$isEdit = true; $productLabel = $row['product'] . ($row['dosage'] ? ' (' . $row['dosage'] . ')' : '') . ' - ' . $row['organization'];
$title = 'Edit shortage report - PharmaLink Admin'; $currentPage = 'shortages';
require_once 'includes/head.php';
require_once 'includes/sidebar.php';
?>
    <main class="main-wrapper">
        <?php require_once 'includes/header.php'; ?>
        <div class="title-wrapper"><h2>Edit shortage report #<?= $id ?></h2></div>
        <?php if ($errors): ?><div class="alert alert-err"><?php foreach ($errors as $m): ?><div><?= e($m) ?></div><?php endforeach; ?></div><?php endif; ?>
        <form method="post" action="edit_shortage.php?id=<?= $id ?>" class="card" style="max-width:640px" data-validate novalidate>
            <div class="alert alert-err js-errors" style="display:none"></div>
            <?= csrf_field() ?><input type="hidden" name="id" value="<?= $id ?>">
            <?php require __DIR__ . '/../shared/shortage_fields.inc.php'; ?>
            <button type="submit" class="btn btn-orange">Save</button>
            <a href="shortages.php" class="btn btn-outline">Cancel</a>
        </form>
<?php require_once 'includes/footer.php'; ?>
