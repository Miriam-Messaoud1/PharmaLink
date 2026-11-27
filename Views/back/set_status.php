<?php
require_once __DIR__ . '/../../helpers.php';
require_once __DIR__ . '/../../Controllers/OrganizationC.php';

$sess = requireAdmin();
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !csrf_ok()) { flash('Invalid request.', 'err'); redirect('organizations.php'); }
$status = $_POST['status'] ?? '';
if (!in_array($status, ['approved', 'suspended', 'pending'], true)) { flash('Invalid status.', 'err'); redirect('organizations.php'); }
(new OrganizationC())->setStatus((int) ($_POST['id'] ?? 0), $status, $sess['membership_id']);
flash('Organization status updated.');
redirect('organizations.php');
