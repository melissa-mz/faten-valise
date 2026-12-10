<?php
require_once 'config.php';
$ajax = isset($_POST['ajax']);
function out($ok, $msg = '') {
    global $ajax;
    if ($ajax) { header('Content-Type: application/json'); echo json_encode(['ok' => $ok, 'msg' => $msg, 'count' => cart_count()]); exit; }
    header('Location: ' . ($ok ? 'cart.php' : 'shop.php')); exit;
}
$action = $_POST['action'] ?? '';
$_SESSION['cart'] = $_SESSION['cart'] ?? [];

if ($action === 'add') {
    $id = (int)($_POST['id'] ?? 0);
    $qty = max(1, (int)($_POST['qty'] ?? 1));
    $st = db()->prepare('SELECT id, stock FROM products WHERE id = ?'); $st->execute([$id]);
    $p = $st->fetch();
    if (!$p || $p['stock'] <= 0) out(false, 'Produit indisponible');
    $color = trim($_POST['color'] ?? ''); $size = trim($_POST['size'] ?? '');
    $key = $id . '|' . $color . '|' . $size;
    $cur = $_SESSION['cart'][$key]['qty'] ?? 0;
    $_SESSION['cart'][$key] = ['id' => $id, 'color' => $color, 'size' => $size, 'qty' => min($cur + $qty, (int)$p['stock'])];
    out(true);
}
if ($action === 'update') {
    $key = $_POST['key'] ?? '';
    if (isset($_SESSION['cart'][$key])) $_SESSION['cart'][$key]['qty'] = max(1, (int)$_POST['qty']);
    header('Location: cart.php'); exit;
}
if ($action === 'remove') {
    unset($_SESSION['cart'][$_POST['key'] ?? '']);
    header('Location: cart.php'); exit;
}
out(false);
