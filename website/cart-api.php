<?php
require 'config.php';

header('Content-Type: application/json');

$action    = $_POST['action'] ?? '';
$productId = (int)($_POST['product_id'] ?? 0);
$colorId   = (int)($_POST['color_id']   ?? 0);
$colorName = trim($_POST['color_name']  ?? '');
$qty       = max(1, (int)($_POST['qty'] ?? 1));

function jsonResp(bool $ok, string $msg = ''): void {
    $cart  = $_SESSION['cart'] ?? [];
    $count = array_sum(array_column($cart, 'qty'));
    $total = 0;
    foreach ($cart as $item) $total += ($item['price'] ?? 0) * ($item['qty'] ?? 1);
    echo json_encode(['ok' => $ok, 'msg' => $msg, 'count' => $count, 'total' => $total]);
    exit;
}

if ($action === 'add' && $productId > 0) {
    $row = db()->prepare("SELECT id, name, price, photo_url, category FROM sofas WHERE id = ?");
    $row->execute([$productId]);
    $p = $row->fetch();
    if (!$p) jsonResp(false, 'Товар не найден');

    $key = cartKey($productId, $colorId);
    if (isset($_SESSION['cart'][$key])) {
        $_SESSION['cart'][$key]['qty'] += $qty;
    } else {
        $_SESSION['cart'][$key] = [
            'id'         => $productId,
            'name'       => $p['name'],
            'price'      => (int)($p['price'] ?? 0),
            'photo'      => $p['photo_url'],
            'category'   => $p['category'],
            'color_id'   => $colorId,
            'color_name' => $colorName,
            'qty'        => $qty,
        ];
    }
    jsonResp(true, 'Добавлено');
}

if ($action === 'update') {
    $key = $_POST['key'] ?? '';
    $qty = max(1, (int)($_POST['qty'] ?? 1));
    if (isset($_SESSION['cart'][$key])) {
        $_SESSION['cart'][$key]['qty'] = $qty;
    }
    jsonResp(true);
}

if ($action === 'remove') {
    $key = $_POST['key'] ?? '';
    unset($_SESSION['cart'][$key]);
    jsonResp(true);
}

if ($action === 'clear') {
    $_SESSION['cart'] = [];
    jsonResp(true);
}

jsonResp(false, 'Unknown action');
