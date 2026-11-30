<?php
require_once __DIR__ . '/../../helpers.php';
require_once __DIR__ . '/../../Controllers/StockC.php';

$sess = requireStockWriter();
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !csrf_ok()) { flash('Invalid request.', 'err'); redirect('stock.php'); }
$r = (new StockC())->deleteStock((int) ($_POST['id'] ?? 0), $sess['membership_id'], $sess['org_id']);
flash($r['ok'] ? 'Stock row deleted.' : $r['error'], $r['ok'] ? 'ok' : 'err');
redirect('stock.php');
