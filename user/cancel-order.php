<?php
require_once "../includes/auth-user.php";
require_once "../config/database.php";

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: /BT3/user/orders.php");
    exit;
}

$userId  = (int)$_SESSION['user']['id'];
$orderId = isset($_POST['order_id']) ? (int)$_POST['order_id'] : 0;

if ($orderId <= 0) {
    header("Location: /BT3/user/orders.php");
    exit;
}

// Lấy đơn — phải thuộc về user này và đang pending
$sql  = "SELECT id, payment_status FROM orders WHERE id = ? AND user_id = ? AND order_status = 'pending' LIMIT 1";
$stmt = $conn->prepare($sql);
$stmt->bind_param("ii", $orderId, $userId);
$stmt->execute();
$result = $stmt->get_result();

if (!$result || $result->num_rows === 0) {
    $_SESSION['flash_error'] = 'Không thể hủy đơn hàng này.';
    header("Location: /BT3/user/order-detail.php?id=" . $orderId);
    exit;
}

$order = $result->fetch_assoc();

try {
    $conn->begin_transaction();

    // Hoàn lại stock cho từng biến thể
    $itemSql  = "SELECT variant_id, quantity FROM order_items WHERE order_id = ?";
    $itemStmt = $conn->prepare($itemSql);
    $itemStmt->bind_param("i", $orderId);
    $itemStmt->execute();
    $items = $itemStmt->get_result();

    while ($item = $items->fetch_assoc()) {
        $restoreSql  = "UPDATE product_variants SET stock = stock + ? WHERE id = ?";
        $restoreStmt = $conn->prepare($restoreSql);
        $restoreStmt->bind_param("ii", $item['quantity'], $item['variant_id']);
        $restoreStmt->execute();
    }

    // Cập nhật trạng thái đơn
    $cancelSql  = "UPDATE orders SET order_status = 'cancelled' WHERE id = ? AND user_id = ?";
    $cancelStmt = $conn->prepare($cancelSql);
    $cancelStmt->bind_param("ii", $orderId, $userId);
    $cancelStmt->execute();

    $conn->commit();

    // Nếu đã thanh toán thì cảnh báo liên hệ shop
    if ($order['payment_status'] === 'paid') {
        $_SESSION['flash_warning'] = 'Đơn hàng đã được hủy. Bạn đã thanh toán trước đó — vui lòng liên hệ shop để được hoàn tiền.';
    } else {
        $_SESSION['flash_success'] = 'Đã hủy đơn hàng thành công.';
    }

} catch (Exception $e) {
    $conn->rollback();
    $_SESSION['flash_error'] = 'Hủy đơn thất bại. Vui lòng thử lại.';
}

header("Location: /BT3/user/order-detail.php?id=" . $orderId);
exit;