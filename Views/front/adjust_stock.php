<?php
require_once __DIR__ . '/../../helpers.php';
require_once __DIR__ . '/../../Controllers/StockC.php';

$sess = requireStockWriter();
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !csrf_ok()) { flash('Invalid request.', 'err'); redirect('stock.php'); }
$delta = $_POST['delta'] ?? '';
if (!preg_match('/^-?\d{1,6}$/', $delta) || (int) $delta === 0) { flash('Enter a whole number (for example 10 or -5).', 'err'); redirect('stock.php'); }
$r = (new StockC())->adjustQuantity((int) ($_POST['id'] ?? 0), (int) $delta, $sess['membership_id'], $sess['org_id']);
flash($r['ok'] ? 'Quantity adjusted: now ' . $r['quantity'] . '.' : $r['error'], $r['ok'] ? 'ok' : 'err');
redirect('stock.php');
