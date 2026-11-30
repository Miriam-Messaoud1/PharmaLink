<?php
require_once __DIR__ . '/../../helpers.php';
require_once __DIR__ . '/../../Controllers/BatchC.php';

$sess = requireAdmin();
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !csrf_ok()) { flash('Invalid request.', 'err'); redirect('batches.php'); }
$r = (new BatchC())->deleteBatch((int) ($_POST['id'] ?? 0), $sess['membership_id']);
flash($r === true ? 'Batch deleted.' : $r, $r === true ? 'ok' : 'err');
redirect('batches.php');
