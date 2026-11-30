<?php
require_once __DIR__ . '/../../helpers.php';
require_once __DIR__ . '/../../Controllers/OrganizationC.php';

$sess = requireLogin();
if ($sess['role'] !== 'owner') { http_response_code(403); die('Access denied: only the owner can edit the organization.'); }
$orgC = new OrganizationC();
$org  = $orgC->getOrganizationById($sess['org_id']);
if (!$org) { redirect('logout.php'); }
$errors = [];
$d = $_SERVER['REQUEST_METHOD'] === 'POST' ? $_POST : ['org_name' => $org['name'], 'city' => $org['city']];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_ok()) { $errors[] = 'Session expired, please try again.'; }
    else {
        $errors = $orgC->validate($_POST, (int) $org['id'], false, false);   // name + city only
        if (!$errors) {
            $orgC->updateOwnOrganization($org['id'], trim($_POST['org_name']), trim($_POST['city'] ?? '') ?: null);
            $_SESSION['user']['org_name'] = trim($_POST['org_name']);
            flash('Organization updated.');
            redirect('dashboard.php');
        }
    }
}
$pageTitle = 'My organization - PharmaLink'; $currentPage = 'dashboard';
?>
<!DOCTYPE html>
<html lang="en">
<head><?php require_once 'includes/head.php'; ?></head>
<body>
<?php require_once 'includes/spinner.php'; require_once 'includes/navbar.php'; ?>
<main class="container">
    <h1 class="section-title">Edit my organization</h1>
    <?php if ($errors): ?><div class="alert alert-err"><?php foreach ($errors as $m): ?><div><?= e($m) ?></div><?php endforeach; ?></div><?php endif; ?>
    <form method="post" action="organization_edit.php" class="card" style="max-width:560px" data-validate novalidate>
        <div class="alert alert-err js-errors" style="display:none"></div>
        <?= csrf_field() ?>
        <div class="field"><label for="org_name">Organization name</label><input type="text" id="org_name" name="org_name" value="<?= e($d['org_name'] ?? '') ?>"></div>
        <div class="field"><label for="city">City</label><input type="text" id="city" name="city" value="<?= e($d['city'] ?? '') ?>"></div>
        <p class="muted">Type, licence number and status can only be changed by the central pharmacy.</p>
        <button type="submit" class="btn btn-teal">Save</button>
        <a href="dashboard.php" class="btn btn-outline">Cancel</a>
    </form>
</main>
<?php require_once 'includes/footer.php'; require_once 'includes/scripts.php'; ?>
</body>
</html>
