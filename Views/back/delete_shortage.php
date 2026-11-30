<?php
require_once __DIR__ . '/../../helpers.php';
require_once __DIR__ . '/../../Controllers/ShortageC.php';

$sess = requireAdmin();
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !csrf_ok()) { flash('Invalid request.', 'err'); redirect('shortages.php'); }
$r = (new ShortageC())->deleteReport((int) ($_POST['id'] ?? 0), $sess['membership_id']);
flash($r['ok'] ? 'Shortage report deleted.' : $r['error'], $r['ok'] ? 'ok' : 'err');
redirect('shortages.php');
