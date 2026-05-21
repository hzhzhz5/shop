<?php
session_start();
header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode([
        'success' => false,
        'message' => 'Phương thức không hợp lệ.'
    ]);
    exit;
}

$variantId = isset($_POST['variant_id']) ? (int)$_POST['variant_id'] : 0;
$action = isset($_POST['action']) ? trim($_POST['action']) : '';

if ($variantId <= 0 || !in_array($action, ['increase', 'decrease'], true)) {
    echo json_encode([
        'success' => false,
        'message' => 'Dữ liệu không hợp lệ.'
    ]);
    exit;
}

if (!isset($_SESSION['cart'][$variantId])) {
    echo json_encode([
        'success' => false,
        'message' => 'Sản phẩm không có trong giỏ hàng.'
    ]);
    exit;
}

$item = &$_SESSION['cart'][$variantId];
$currentQty = (int)$item['qty'];
$stock = (int)$item['stock'];

if ($action === 'increase') {
    if ($currentQty >= $stock) {
        echo json_encode([
            'success' => false,
            'message' => 'Số lượng đã đạt tồn kho tối đa.'
        ]);
        exit;
    }
    $item['qty']++;
}

if ($action === 'decrease') {
    $item['qty']--;

    if ($item['qty'] <= 0) {
        unset($_SESSION['cart'][$variantId]);

        $cartCount = 0;
        $totalAmount = 0;

        foreach ($_SESSION['cart'] ?? [] as $cartItem) {
            $cartCount += (int)$cartItem['qty'];
            $totalAmount += ((float)$cartItem['price'] * (int)$cartItem['qty']);
        }

        echo json_encode([
            'success' => true,
            'removed' => true,
            'cart_count' => $cartCount,
            'total_amount' => $totalAmount
        ]);
        exit;
    }
}

$lineTotal = (float)$item['price'] * (int)$item['qty'];

$cartCount = 0;
$totalAmount = 0;

foreach ($_SESSION['cart'] as $cartItem) {
    $cartCount += (int)$cartItem['qty'];
    $totalAmount += ((float)$cartItem['price'] * (int)$cartItem['qty']);
}

echo json_encode([
    'success' => true,
    'removed' => false,
    'cart_count' => $cartCount,
    'total_amount' => $totalAmount,
    'item' => [
        'qty' => (int)$item['qty'],
        'line_total' => $lineTotal
    ]
]);
exit;