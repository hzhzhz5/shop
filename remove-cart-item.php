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

if ($variantId <= 0) {
    echo json_encode([
        'success' => false,
        'message' => 'Biến thể không hợp lệ.'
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

unset($_SESSION['cart'][$variantId]);

$cartCount = 0;
$totalAmount = 0;

foreach ($_SESSION['cart'] ?? [] as $cartItem) {
    $cartCount += (int)$cartItem['qty'];
    $totalAmount += ((float)$cartItem['price'] * (int)$cartItem['qty']);
}

echo json_encode([
    'success' => true,
    'message' => 'Đã xóa sản phẩm khỏi giỏ hàng.',
    'cart_count' => $cartCount,
    'total_amount' => $totalAmount
]);
exit;