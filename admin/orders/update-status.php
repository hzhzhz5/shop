<?php
require_once "../../includes/auth-admin.php";
require_once "../../config/database.php";

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: /BT3/admin/orders/index.php");
    exit;
}

$orderId = isset($_POST['order_id']) ? (int)$_POST['order_id'] : 0;
$orderStatus = trim($_POST['order_status'] ?? 'pending');
$paymentStatus = trim($_POST['payment_status'] ?? 'unpaid');

$validOrderStatus = ['pending', 'confirmed', 'shipping', 'completed', 'cancelled'];
$validPaymentStatus = ['unpaid', 'paid'];

if ($orderId <= 0) {
    $_SESSION['flash_error'] = 'Đơn hàng không hợp lệ.';
    header("Location: /BT3/admin/orders/index.php");
    exit;
}

if (!in_array($orderStatus, $validOrderStatus, true)) {
    $orderStatus = 'pending';
}

if (!in_array($paymentStatus, $validPaymentStatus, true)) {
    $paymentStatus = 'unpaid';
}

$sql = "
    UPDATE orders
    SET order_status = ?, payment_status = ?
    WHERE id = ?
";
$stmt = $conn->prepare($sql);
$stmt->bind_param("ssi", $orderStatus, $paymentStatus, $orderId);

if ($stmt->execute()) {
    $_SESSION['flash_success'] = 'Cập nhật trạng thái đơn hàng thành công.';
} else {
    $_SESSION['flash_error'] = 'Cập nhật trạng thái thất bại.';
}

header("Location: /BT3/admin/orders/detail.php?id=" . $orderId);
exit;