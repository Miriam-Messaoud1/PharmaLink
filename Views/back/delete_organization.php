<?php
require_once __DIR__ . '/../../helpers.php';
require_once __DIR__ . '/../../Controllers/OrganizationC.php';

$sess = requireAdmin();
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !csrf_ok()) { flash('Invalid request.', 'err'); redirect('organizations.php'); }
$r = (new OrganizationC())->deleteOrganization((int) ($_POST['id'] ?? 0), $sess['membership_id']);
if (is_string($r)) { flash($r, 'err'); }
else { flash($r ? 'Organization deleted.' : 'Organization not found.', $r ? 'ok' : 'err'); }
redirect('organizations.php');
